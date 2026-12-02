<?php
/**
 * ImpactOne — Donor Donate Now
 * Donation form for money or item donation
 */
require_once __DIR__ . '/../config/app.php';
require_donor();

$userId = $_SESSION['user_id'];
$campaignId = isset($_GET['campaign_id']) ? intval($_GET['campaign_id']) : null;

// Fetch campaign details if specified
$campaign = null;
if ($campaignId) {
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, n.org_name, n.id as ngo_id
            FROM campaigns c
            JOIN ngos n ON c.ngo_id = n.id
            WHERE c.id = ? AND c.status = 'active'
        ");
        $stmt->execute([$campaignId]);
        $campaign = $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error fetching campaign: " . $e->getMessage());
    }
}

// Fetch all NGOs for direct donation
try {
    $ngosStmt = $pdo->query("SELECT id, org_name, city FROM ngos WHERE verification_status = 'verified' ORDER BY org_name");
    $ngos = $ngosStmt->fetchAll();
} catch (Exception $e) {
    error_log("Error fetching NGOs: " . $e->getMessage());
    $ngos = [];
}

// Handle donation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        set_flash_message('error', 'Invalid security token');
    } else {
        try {
            $donationType = $_POST['donation_type'] ?? '';
            $campaignIdInput = !empty($_POST['campaign_id']) ? intval($_POST['campaign_id']) : null;
            $ngoId = intval($_POST['ngo_id'] ?? 0);
            $amountInput = trim($_POST['amount'] ?? '');
            $amount = $donationType === 'money' && is_numeric($amountInput) ? (float) $amountInput : 0;
            $itemDetails = $donationType !== 'money' ? sanitize_input($_POST['item_details']) : null;
            $message = sanitize_input($_POST['message'] ?? '');
            $validDonationTypes = ['money', 'food', 'clothes', 'books', 'school_kits', 'medicines', 'other'];

            if (!in_array($donationType, $validDonationTypes, true)) {
                throw new RuntimeException('Please select a valid donation type.');
            }
            if ($donationType === 'money' && ($amount < 100 || $amount > 10000000)) {
                throw new RuntimeException('Money donations must be between ₹100 and ₹1,00,00,000.');
            }
            if ($donationType !== 'money' && empty($itemDetails)) {
                throw new RuntimeException('Please provide the item details.');
            }
            $paymentMethod = $donationType === 'money' ? ($_POST['payment_method'] ?? '') : 'in_kind';
            $transactionId = null;

            if ($donationType === 'money' && $paymentMethod !== 'UPI_SIMULATION') {
                throw new RuntimeException('Please choose UPI Simulation for this academic demo.');
            }

            // Re-check destination details on the server; do not trust hidden form fields.
            if ($campaignIdInput) {
                $campaignCheck = $pdo->prepare('SELECT ngo_id FROM campaigns WHERE id = ? AND status = \'active\'');
                $campaignCheck->execute([$campaignIdInput]);
                $campaignTarget = $campaignCheck->fetch();
                if (!$campaignTarget) {
                    throw new RuntimeException('This campaign is no longer available for donations.');
                }
                $ngoId = (int) $campaignTarget['ngo_id'];
            } else {
                $ngoCheck = $pdo->prepare("SELECT id FROM ngos WHERE id = ? AND verification_status = 'verified'");
                $ngoCheck->execute([$ngoId]);
                if (!$ngoCheck->fetch()) {
                    throw new RuntimeException('Please select a valid verified NGO.');
                }
            }
            
            // Money donations must be explicitly simulated on a separate, one-time confirmation page.
            if ($donationType === 'money') {
                $token = bin2hex(random_bytes(24));
                $_SESSION['upi_drafts'][$token] = [
                    'donor_id' => $userId, 'ngo_id' => $ngoId, 'campaign_id' => $campaignIdInput,
                    'amount' => $amount, 'message' => $message, 'created_at' => time()
                ];
                header('Location: upi-simulation.php?token=' . rawurlencode($token));
                exit;
            }

            // In-kind donations continue through the existing pending-review workflow.
            $receiptNo = 'IMP-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
            
            $stmt = $pdo->prepare("
                INSERT INTO donations (donor_id, ngo_id, campaign_id, receipt_no, donation_type, amount, payment_method, transaction_id, details, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$userId, $ngoId, $campaignIdInput, $receiptNo, $donationType, $amount, $paymentMethod, $transactionId, $itemDetails ?: $message]);
            notify_user($pdo, $ngoId, 'ngo', 'New in-kind donation', 'A new donation ' . $receiptNo . ' is awaiting your review.');
            
            log_activity($pdo, $userId, 'user', 'Donation Made', "Donation: $receiptNo, Type: $donationType");
            set_flash_message('success', 'Donation submitted successfully. It is pending NGO review.');
            // A donor should be able to view their acknowledgement immediately, even
            // while the NGO is reviewing the donation.
            header('Location: receipts.php?receipt=' . rawurlencode($receiptNo));
            exit;
        } catch (Exception $e) {
            error_log("Donation error: " . $e->getMessage());
            set_flash_message('error', 'Failed to submit donation');
        }
    }
}

$pageTitle = 'ImpactOne | Donate Now';
$pageStyles = <<<'CSS'
    .form-label {
        font-weight: 500;
    }
CSS;
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex align-items-center mb-4">
                <a href="active-campaigns.php" class="btn btn-outline-secondary me-3">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <h2 class="h4 mb-0 fw-bold">Make a Donation</h2>
                    <p class="text-muted mb-0 small">Support NGOs and campaigns with money or in-kind donations</p>
                </div>
            </div>
            
            <?php if ($campaign): ?>
                <div class="alert alert-info mb-4">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-info-circle-fill fs-4 me-3"></i>
                        <div>
                            <strong>Donating to:</strong> <?php echo htmlspecialchars($campaign['title']); ?>
                            <br>
                            <small class="text-muted">by <?php echo htmlspecialchars($campaign['org_name']); ?></small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card-custom p-4">
                <form method="POST">
                    <?php csrf_field(); ?>
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Donation Type *</label>
                            <select name="donation_type" class="form-select" required onchange="toggleDonationFields()">
                                <option value="money" selected>Money</option>
                                <option value="food">Food Items</option>
                                <option value="clothes">Clothes</option>
                                <option value="books">Books</option>
                                <option value="school_kits">School Kits</option>
                                <option value="medicines">Medicines</option>
                                <option value="other">Other Items</option>
                            </select>
                        </div>
                        
                        <?php if (!$campaign): ?>
                            <div class="col-12">
                                <label class="form-label">Select NGO *</label>
                                <select name="ngo_id" class="form-select" required>
                                    <option value="">Select NGO</option>
                                    <?php foreach ($ngos as $ngo): ?>
                                        <option value="<?php echo $ngo['id']; ?>"><?php echo htmlspecialchars($ngo['org_name']); ?> (<?php echo htmlspecialchars($ngo['city']); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Select Campaign (Optional)</label>
                                <select name="campaign_id" class="form-select">
                                    <option value="">Direct Donation (No specific campaign)</option>
                                    <?php
                                    $activeCampaigns = $pdo->query("SELECT id, title FROM campaigns WHERE status = 'active' ORDER BY title")->fetchAll();
                                    foreach ($activeCampaigns as $camp):
                                    ?>
                                        <option value="<?php echo $camp['id']; ?>" <?php echo $campaign && $campaign['id'] == $camp['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($camp['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="ngo_id" value="<?php echo $campaign['ngo_id']; ?>">
                            <input type="hidden" name="campaign_id" value="<?php echo $campaign['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="col-12" id="amountField" style="display: none;">
                            <label class="form-label">Amount (₹) *</label>
                            <input type="number" name="amount" class="form-control" min="100" step="100">
                            <small class="text-muted">Minimum donation: ₹100</small>
                        </div>

                        <div class="col-12" id="paymentMethodField" style="display: none;">
                            <label class="form-label">Payment Method *</label>
                            <select name="payment_method" class="form-select">
                                <option value="UPI_SIMULATION">UPI Simulation (Academic Demo)</option>
                            </select>
                            <small class="text-warning-emphasis"><i class="bi bi-info-circle me-1"></i>Demo Payment Only — No real money will be transferred.</small>
                        </div>
                        
                        <div class="col-12" id="itemDetailsField" style="display: none;">
                            <label class="form-label">Item Details *</label>
                            <textarea name="item_details" class="form-control" rows="4" placeholder="Describe items, quantities, sizes, etc."></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Message to NGO (Optional)</label>
                            <textarea name="message" class="form-control" rows="2" placeholder="Add a personal message with your donation"></textarea>
                        </div>
                        
                        <div class="col-12">
                            <div class="alert alert-warning small">
                                <i class="bi bi-shield-check me-2"></i>
                                All donations are reviewed by the NGO before approval. UPI Simulation does not transfer real money.
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-heart-fill me-2"></i>Submit Donation
                            </button>
                            <a href="active-campaigns.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDonationFields() {
    const donationType = document.querySelector('select[name="donation_type"]').value;
    const amountField = document.getElementById('amountField');
    const itemDetailsField = document.getElementById('itemDetailsField');
    const paymentMethodField = document.getElementById('paymentMethodField');
    
    if (donationType === 'money') {
        amountField.style.display = 'block';
        itemDetailsField.style.display = 'none';
        paymentMethodField.style.display = 'block';
    } else if (donationType) {
        amountField.style.display = 'none';
        itemDetailsField.style.display = 'block';
        paymentMethodField.style.display = 'none';
    } else {
        amountField.style.display = 'none';
        itemDetailsField.style.display = 'none';
        paymentMethodField.style.display = 'none';
    }
}

// Keep the primary money-donation flow visible when the page first opens.
toggleDonationFields();
</script>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
