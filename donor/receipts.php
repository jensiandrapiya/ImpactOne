<?php
/**
 * ImpactOne — Donor Receipts
 * View donation receipts and in-kind donation certificates
 */
require_once __DIR__ . '/../config/app.php';
require_donor();

$userId = $_SESSION['user_id'];

// Every donation receives an immediate acknowledgement. The document visibly
// shows whether the NGO has approved it, so pending donations cannot be
// mistaken for completed ones.
try {
    $stmt = $pdo->prepare("
        SELECT d.*, c.title as campaign_title, n.org_name, n.address, n.city
        FROM donations d
        LEFT JOIN campaigns c ON d.campaign_id = c.id
        LEFT JOIN ngos n ON d.ngo_id = n.id
        WHERE d.donor_id = ?
        ORDER BY d.created_at DESC
    ");
    $stmt->execute([$userId]);
    $donations = $stmt->fetchAll();
    
    // Fetch user details for receipt
    $userStmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();
    
} catch (Exception $e) {
    error_log("Error fetching receipts: " . $e->getMessage());
    $donations = [];
    $user = [];
}

// Handle single receipt view
$singleReceipt = null;
if (isset($_GET['receipt'])) {
    $receiptNo = sanitize_input($_GET['receipt']);
    foreach ($donations as $donation) {
        if ($donation['receipt_no'] === $receiptNo) {
            $singleReceipt = $donation;
            break;
        }
    }
}

$documentTitle = 'Donation Receipt';
$documentSubtitle = 'Official donation receipt';
$documentIcon = 'receipt';
if ($singleReceipt) {
    if ($singleReceipt['donation_type'] !== 'money') {
        $documentTitle = 'Item Donation Certificate';
        $documentSubtitle = $singleReceipt['status'] === 'approved'
            ? 'Approved in-kind donation certificate'
            : 'In-kind donation acknowledgement';
        $documentIcon = 'award';
    } elseif ($singleReceipt['status'] !== 'approved') {
        $documentTitle = 'Donation Submission Receipt';
        $documentSubtitle = 'Donation acknowledgement awaiting NGO review';
    }
}

$pageTitle = 'ImpactOne | Donation Receipts';
$pageStyles = '
    .receipt-card {
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        padding: 2rem;
        background: var(--color-white);
        max-width: 600px;
        margin: 0 auto;
    }
    .receipt-header {
        border-bottom: 2px solid #4E3629;
        padding-bottom: 1rem;
        margin-bottom: 1.5rem;
    }
    .receipt-logo {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 1.5rem;
        font-weight: 700;
        color: #4E3629;
    }
    .receipt-logo img {
        width: 48px;
        height: 48px;
        object-fit: contain;
    }
    .receipt-total {
        background: #2F1F17;
        color: #FFF9F1 !important;
        padding: 1rem;
        border-radius: 0.5rem;
        margin-top: 1.5rem;
    }
    .receipt-total .text-muted {
        color: #F6D8BD !important;
    }
    @media print {
        .no-print { display: none !important; }
        .receipt-card { border: none; box-shadow: none; }
    }
';
?>
<?php include __DIR__ . '/../includes/dashboard-header.php'; ?>

<div class="container-fluid py-4">
    <?php if ($singleReceipt): ?>
        <!-- Single Receipt View -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center mb-4 no-print">
                    <a href="receipts.php" class="btn btn-outline-secondary me-3">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <div>
                        <h2 class="h4 mb-0 fw-bold"><?php echo htmlspecialchars($documentTitle); ?> #<?php echo htmlspecialchars($singleReceipt['receipt_no']); ?></h2>
                        <p class="text-muted mb-0 small"><?php echo htmlspecialchars($documentSubtitle); ?></p>
                    </div>
                </div>
                
                <div class="receipt-card" id="receiptToPrint">
                    <div class="receipt-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="receipt-logo">
                                <img src="../assets/images/logo.png" alt="ImpactOne logo">
                                <span>ImpactOne</span>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold"><?php echo htmlspecialchars($documentTitle); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($singleReceipt['receipt_no']); ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-6">
                            <small class="text-muted">Donor</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($user['name']); ?></div>
                            <small><?php echo htmlspecialchars($user['email']); ?></small>
                        </div>
                        <div class="col-6 text-end">
                            <small class="text-muted">Date</small>
                            <div class="fw-bold"><?php echo date('M d, Y', strtotime($singleReceipt['created_at'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <small class="text-muted">Donated To</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($singleReceipt['org_name']); ?></div>
                        <?php if ($singleReceipt['campaign_title']): ?>
                            <small>Campaign: <?php echo htmlspecialchars($singleReceipt['campaign_title']); ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <small class="text-muted">Donation Type</small>
                        <div class="fw-bold"><?php echo ucfirst($singleReceipt['donation_type']); ?></div>
                    </div>

                    <?php if ($singleReceipt['donation_type'] === 'money'): ?>
                    <div class="mb-4"><small class="text-muted">Payment Method</small><div class="fw-bold">UPI Simulation</div><?php if ($singleReceipt['transaction_id']): ?><small class="text-muted">Transaction ID: <code><?php echo htmlspecialchars($singleReceipt['transaction_id']); ?></code></small><?php endif; ?><div class="small text-warning-emphasis mt-1">Demo Payment Only — No real money was transferred.</div></div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <small class="text-muted">Review Status</small>
                        <div>
                            <span class="badge bg-<?php echo $singleReceipt['status'] === 'approved' ? 'success' : ($singleReceipt['status'] === 'rejected' ? 'danger' : 'warning text-dark'); ?>">
                                <?php echo ucfirst($singleReceipt['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($singleReceipt['donation_type'] === 'money'): ?>
                        <div class="receipt-total">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Total Amount</span>
                                <span class="fw-bold fs-4">₹<?php echo number_format($singleReceipt['amount']); ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="receipt-total">
                            <small class="text-muted">Item Details</small>
                            <div><?php echo nl2br(htmlspecialchars($singleReceipt['details'] ?? 'N/A')); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4 pt-4 border-top">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">NGO Address</small>
                                <div class="small"><?php echo htmlspecialchars($singleReceipt['address'] ?? 'N/A'); ?></div>
                                <div class="small"><?php echo htmlspecialchars($singleReceipt['city'] ?? 'N/A'); ?></div>
                            </div>
                            <div class="col-6 text-end">
                                <small class="text-muted">Verified By</small>
                                <div class="fw-bold">ImpactOne Platform</div>
                                <small class="text-muted">www.impactone.org</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 text-center">
                        <small class="text-muted">
                            <?php echo $singleReceipt['status'] === 'approved'
                                    ? 'This document is generated electronically and is valid without a physical signature.'
                                : 'This is a submission acknowledgement, not a payment receipt. An official receipt becomes available after NGO verification.'; ?>
                        </small>
                    </div>
                </div>
                
                <?php if ($singleReceipt['status'] === 'approved'): ?>
                <div class="text-center mt-4 no-print">
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="bi bi-printer me-2"></i>Print Receipt
                    </button>
                    <button onclick="downloadReceipt()" class="btn btn-outline-secondary ms-2">
                        <i class="bi bi-download me-2"></i>Download PDF
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <!-- Receipts List -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="h4 fw-bold mb-0">Donation Receipts</h2>
                <p class="text-muted mb-0 small">View receipts for money donations and certificates for item donations</p>
            </div>
        </div>
        
        <?php if (empty($donations)): ?>
            <div class="card-custom p-5 text-center">
                <i class="bi bi-receipt-cutoff fs-1 text-muted mb-3"></i>
                <h5 class="fw-bold mb-2">No Donation Documents Available</h5>
                <p class="text-muted mb-4">Your receipt or item donation certificate will appear here after you make a donation</p>
                <a href="donation-history.php" class="btn btn-primary">View Donation History</a>
            </div>
        <?php else: ?>
            <div class="card-custom">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Document No</th>
                                <th>Campaign/NGO</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donations as $donation): ?>
                                <tr>
                                    <td>
                                        <code class="small"><?php echo htmlspecialchars($donation['receipt_no']); ?></code>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?php echo htmlspecialchars($donation['campaign_title'] ?: 'Direct Donation'); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($donation['org_name']); ?></div>
                                    </td>
                                    <td><?php echo ucfirst($donation['donation_type']); ?></td>
                                    <td>
                                        <?php if ($donation['donation_type'] === 'money'): ?>
                                            <strong>₹<?php echo number_format($donation['amount']); ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted small">Items</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted small"><?php echo date('M d, Y', strtotime($donation['created_at'])); ?></td>
                                    <td>
                                        <a href="receipts.php?receipt=<?php echo rawurlencode($donation['receipt_no']); ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> View <?php echo $donation['donation_type'] === 'money' ? 'Receipt' : 'Certificate'; ?>
                                        </a>
                                        <?php if ($donation['status'] === 'approved'): ?>
                                            <a href="donation-certificate.php?receipt=<?php echo rawurlencode($donation['receipt_no']); ?>" class="btn btn-sm btn-outline-success ms-1">
                                                <i class="bi bi-award"></i> Certificate
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
function downloadReceipt() {
    const receiptContent = document.getElementById('receiptToPrint').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <base href="${window.location.href}">
            <title>Receipt - <?php echo $singleReceipt['receipt_no'] ?? ''; ?></title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; }
                .receipt-card { border: 1px solid #ccc; padding: 20px; max-width: 600px; margin: 0 auto; }
                .receipt-header { border-bottom: 2px solid #4E3629; padding-bottom: 15px; margin-bottom: 20px; }
                .receipt-logo { display: flex; align-items: center; gap: 12px; font-size: 24px; font-weight: bold; color: #4E3629; }
                .receipt-logo img { width: 48px; height: 48px; object-fit: contain; }
                .receipt-total { background: #2F1F17; color: #FFF9F1 !important; padding: 15px; border-radius: 8px; margin-top: 20px; }
                .receipt-total .text-muted { color: #F6D8BD !important; }
                .text-muted { color: #666; }
                .fw-bold { font-weight: bold; }
            </style>
        </head>
        <body>${receiptContent}</body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}
</script>

<?php include __DIR__ . '/../includes/dashboard-footer.php'; ?>
