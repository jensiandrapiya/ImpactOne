<?php
/** Server-side source of truth for volunteer impact. */
function get_achievement_definitions(): array {
    return [
        'first_step' => ['title' => 'First Step', 'desc' => 'Complete 1 verified event.', 'icon' => 'bi-shoe-prints', 'points' => 50],
        'helper' => ['title' => 'Helper', 'desc' => 'Complete 5 verified events.', 'icon' => 'bi-people-fill', 'points' => 50],
        'active_volunteer' => ['title' => 'Active Volunteer', 'desc' => 'Reach 20 verified service hours.', 'icon' => 'bi-clock-fill', 'points' => 50],
        'community_champion' => ['title' => 'Community Champion', 'desc' => 'Reach 50 verified service hours.', 'icon' => 'bi-heart-fill', 'points' => 50],
        'impact_leader' => ['title' => 'Impact Leader', 'desc' => 'Reach 100 verified service hours.', 'icon' => 'bi-trophy-fill', 'points' => 50],
    ];
}
function getImpactLevel($impactScore): array {
    $score = max(0, (int) $impactScore);
    $levels = [['Beginner', 0, 100], ['Contributor', 100, 300], ['Active Volunteer', 300, 600], ['Impact Champion', 600, 1000], ['Impact Leader', 1000, null]];
    $index = 0; foreach ($levels as $i => $level) if ($score >= $level[1]) $index = $i;
    [$name, $minimum, $nextScore] = $levels[$index];
    return ['current_level' => $name, 'next_level' => $nextScore === null ? null : $levels[$index + 1][0], 'next_level_score' => $nextScore, 'progress_percentage' => $nextScore === null ? 100 : min(100, (int) round((($score - $minimum) / ($nextScore - $minimum)) * 100)), 'remaining_points' => $nextScore === null ? 0 : max(0, $nextScore - $score)];
}
function get_impact_level($score): string { return getImpactLevel($score)['current_level']; }
function get_volunteer_impact_stats(PDO $pdo, int $volunteerUserId): array {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(a.hours_credited), 0) AS hours, COUNT(DISTINCT ea.id) AS events, COUNT(DISTINCT e.category) AS categories, COUNT(DISTINCT DATE_FORMAT(e.event_date, '%Y-%m')) AS months FROM event_applications ea JOIN attendance a ON a.application_id = ea.id AND a.verified_by_ngo = 1 JOIN events e ON e.id = ea.event_id WHERE ea.volunteer_id = ? AND ea.status = 'attended'");
    $stmt->execute([$volunteerUserId]); return $stmt->fetch() ?: ['hours' => 0, 'events' => 0, 'categories' => 0, 'months' => 0];
}
function calculate_impact_score(PDO $pdo, $volunteerUserId): int {
    try { $stats = get_volunteer_impact_stats($pdo, (int) $volunteerUserId); $stmt = $pdo->prepare('SELECT badges FROM volunteers WHERE user_id = ?'); $stmt->execute([$volunteerUserId]); $badges = json_decode((string) $stmt->fetchColumn(), true); return (int) $stats['hours'] * 10 + (int) $stats['events'] * 20 + (is_array($badges) ? count(array_unique($badges)) : 0) * 50; }
    catch (Exception $e) { error_log('Impact score calculation failed: ' . $e->getMessage()); return 0; }
}
function check_and_unlock_achievements(PDO $pdo, $volunteerUserId): void {
    try {
        $stmt = $pdo->prepare('SELECT badges FROM volunteers WHERE user_id = ?'); $stmt->execute([$volunteerUserId]); $unlocked = json_decode((string) $stmt->fetchColumn(), true); $unlocked = is_array($unlocked) ? array_values(array_unique($unlocked)) : [];
        $s = get_volunteer_impact_stats($pdo, (int) $volunteerUserId);
        $conditions = ['first_step' => $s['events'] >= 1, 'helper' => $s['events'] >= 5, 'active_volunteer' => $s['hours'] >= 20, 'community_champion' => $s['hours'] >= 50, 'impact_leader' => $s['hours'] >= 100];
        $new = array_keys(array_filter($conditions, fn($met, $key) => $met && !in_array($key, $unlocked, true), ARRAY_FILTER_USE_BOTH)); if (!$new) return;
        $badgeInsert = $pdo->prepare('INSERT IGNORE INTO volunteer_badges (volunteer_id, badge_key) VALUES (?, ?)');
        foreach ($new as $key) { $badgeInsert->execute([$volunteerUserId, $key]); }
        $pdo->prepare('UPDATE volunteers SET badges = ? WHERE user_id = ?')->execute([json_encode(array_values(array_unique(array_merge($unlocked, $new)))), $volunteerUserId]);
        $definitions = get_achievement_definitions(); $notification = $pdo->prepare("INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, 'user', ?, ?)");
        foreach ($new as $key) { $notification->execute([$volunteerUserId, 'Achievement Unlocked!', 'Achievement unlocked: ' . $definitions[$key]['title'] . '. ' . $definitions[$key]['desc']]); $_SESSION['unlocked_badges_alerts'][] = $definitions[$key]; }
    } catch (Exception $e) { error_log('Achievement check failed: ' . $e->getMessage()); }
}
function notify_user(PDO $pdo, int $recipientId, string $type, string $title, string $message): void {
    $stmt = $pdo->prepare('INSERT INTO notifications (recipient_id, recipient_type, title, message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$recipientId, $type, $title, $message]);
}
function get_ngo_trust_metrics(PDO $pdo, int $ngoId): array {
    $verification = $pdo->prepare("SELECT verification_status FROM ngos WHERE id = ?"); $verification->execute([$ngoId]);
    $verified = $verification->fetchColumn() === 'verified';
    $events = $pdo->prepare("SELECT COUNT(*) FROM events WHERE ngo_id = ? AND status = 'completed'"); $events->execute([$ngoId]); $completedEvents = (int) $events->fetchColumn();
    $volunteers = $pdo->prepare("SELECT COUNT(DISTINCT ea.volunteer_id) FROM event_applications ea JOIN events e ON e.id = ea.event_id WHERE e.ngo_id = ? AND ea.status = 'attended'"); $volunteers->execute([$ngoId]); $activeVolunteers = (int) $volunteers->fetchColumn();
    $donations = $pdo->prepare("SELECT COUNT(*) FROM donations WHERE ngo_id = ? AND status = 'approved'"); $donations->execute([$ngoId]); $approvedDonations = (int) $donations->fetchColumn();
    $reviews = $pdo->prepare("SELECT COUNT(*), COALESCE(AVG(rating), 0) FROM reviews WHERE ngo_id = ?"); $reviews->execute([$ngoId]); [$reviewCount, $averageRating] = $reviews->fetch(PDO::FETCH_NUM);
    $score = ($verified ? 20 : 0) + min(20, $completedEvents * 4) + min(20, $activeVolunteers * 2) + min(20, $approvedDonations * 2) + min(20, (int) round((float) $averageRating * 4));
    return compact('score', 'completedEvents', 'activeVolunteers', 'approvedDonations', 'reviewCount', 'averageRating');
}
function update_volunteer_impact_data(PDO $pdo, $volunteerUserId): void {
    try { $score = calculate_impact_score($pdo, $volunteerUserId); $pdo->prepare('UPDATE volunteers SET impact_score = ?, impact_level = ? WHERE user_id = ?')->execute([$score, getImpactLevel($score)['current_level'], $volunteerUserId]); } catch (Exception $e) { error_log('Impact cache update failed: ' . $e->getMessage()); }
}
function issue_verified_certificate(PDO $pdo, int $volunteerUserId, int $eventId, int $hours): bool {
    $existing = $pdo->prepare('SELECT id FROM certificates WHERE volunteer_id = ? AND event_id = ?'); $existing->execute([$volunteerUserId, $eventId]);
    if ($existing->fetch()) return false;
    $certificateId = 'IMP-' . date('Y') . '-' . str_pad((string) $eventId, 4, '0', STR_PAD_LEFT) . '-' . str_pad((string) $volunteerUserId, 4, '0', STR_PAD_LEFT);
    $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    $stmt = $pdo->prepare('INSERT INTO certificates (volunteer_id, event_id, certificate_id, verification_code, hours_granted) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$volunteerUserId, $eventId, $certificateId, $code, $hours]);
    return true;
}
