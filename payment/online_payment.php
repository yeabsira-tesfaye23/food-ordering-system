<?php
// payment/online_payment.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/payment_helpers.php';

pay_require_login();

$orderId = (int)($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
$order = $orderId > 0 ? pay_get_order($conn, $orderId) : null;
$sidebarItems = pay_customer_sidebar('orders');

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Order Not Found | CampusEats';
    require_once __DIR__ . '/../includes/header.php';
    pay_render_styles();
    echo '<div class="dashboard-layout">';
    require_once __DIR__ . '/../includes/sidebar.php';
    echo '<section class="dashboard-content"><div class="alert-custom alert-danger-custom">Order not found.</div></section></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

if ((int)$order['customer_id'] !== pay_current_user_id() && !pay_is_admin()) {
    http_response_code(403);
    $pageTitle = 'Access Denied | CampusEats';
    require_once __DIR__ . '/../includes/header.php';
    pay_render_styles();
    echo '<div class="dashboard-layout">';
    require_once __DIR__ . '/../includes/sidebar.php';
    echo '<section class="dashboard-content"><div class="alert-custom alert-danger-custom">You do not have permission to pay for this order.</div></section></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$activePayment = pay_get_active_by_order($conn, $orderId);
if ($activePayment) {
    redirectTo('payment/payment_confirmation.php?payment_id=' . (int)$activePayment['id']);
}

if (($order['order_status'] ?? '') === 'cancelled') {
    redirectTo('payment/payment_method.php?order_id=' . $orderId);
}

$providerOptions = [
    'telebirr' => 'Telebirr (Simulated)',
    'cbe'      => 'CBE (Simulated)',
    'card'     => 'Debit / Credit Card (Simulated)',
];

$totals = pay_calculate_totals($order);
$errors = [];

$rawProvider = strtolower(trim((string)($_POST['provider'] ?? 'telebirr')));
$selectedProvider = array_key_exists($rawProvider, $providerOptions) ? $rawProvider : 'telebirr';
$confirmSimulation = ((string)($_POST['confirm_simulation'] ?? '')) === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!pay_verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    }

    if (!array_key_exists($rawProvider, $providerOptions)) {
        $errors[] = 'Please select a valid simulated payment provider.';
    }

    if (!$confirmSimulation) {
        $errors[] = 'Please confirm that you understand this is a simulated payment transaction.';
    }

    if (empty($errors)) {
        $simLabel = $providerOptions[$selectedProvider] . ' — No real banking credentials collected';

        $inTx = false;
        try {
            $conn->begin_transaction();
            $inTx = true;

            $lockStmt = $conn->prepare('SELECT zone_id, food_total, delivery_fee, total_amount, order_status FROM orders WHERE id = ? FOR UPDATE');
            if (!$lockStmt) {
                throw new RuntimeException('Could not lock order.');
            }
            $lockStmt->bind_param('i', $orderId);
            $lockStmt->execute();
            $lockedOrder = $lockStmt->get_result()->fetch_assoc();
            $lockStmt->close();

            if (!$lockedOrder || ($lockedOrder['order_status'] ?? '') === 'cancelled') {
                $conn->rollback();
                $inTx = false;
                $errors[] = 'This order is no longer eligible for payment.';
            } else {
                $existing = pay_get_active_by_order($conn, $orderId, true);
                if ($existing) {
                    $conn->commit();
                    $inTx = false;
                    redirectTo('payment/payment_confirmation.php?payment_id=' . (int)$existing['id']);
                }

                $totals = pay_calculate_totals($lockedOrder);
                $txRef  = pay_generate_ref('online', $selectedProvider);

                $stmt = $conn->prepare(
                    "INSERT INTO payments
                        (order_id, payment_method, payment_status, amount, transaction_reference, paid_at)
                     VALUES (?, 'online', 'completed', ?, ?, NOW())"
                );
                if (!$stmt) {
                    throw new RuntimeException('Could not prepare payment insert.');
                }
                $stmt->bind_param('ids', $orderId, $totals['amount'], $txRef);
                $stmt->execute();
                $paymentId = (int)$conn->insert_id;
                $stmt->close();

                $conn->commit();
                $inTx = false;

                // Store only a non-sensitive simulation note in session for the receipt view.
                $_SESSION['pay_masked_account'][$txRef] = $simLabel;
                redirectTo('payment/payment_confirmation.php?payment_id=' . $paymentId);
            }
        } catch (Throwable $e) {
            if ($inTx) {
                $conn->rollback();
            }
            $errors[] = 'Simulated payment could not be completed. Please try again.';
        }
    }
}

$pageTitle = 'Simulated Online Payment | CampusEats';
require_once __DIR__ . '/../includes/header.php';
pay_render_styles();
?>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <section class="dashboard-content pay-stack">
        <div class="pay-card-header-row">
            <div class="page-heading">
                <h1>Simulated Online Payment</h1>
                <p>Confirm a simulated demo payment for Order #<?= e((string)$orderId) ?>. No real bank transaction occurs.</p>
            </div>
            <a href="<?= e(url('payment/payment_method.php?order_id=' . $orderId)) ?>" class="btn-custom btn-secondary-custom">
                Change Method
            </a>
        </div>

        <div class="alert-custom alert-warning-custom">
            <strong>Simulated Transaction (Demo Only):</strong> This is not a real bank, Telebirr, or card payment. No PIN, CVV, card number, or banking credentials are collected, and no real money is charged.
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert-custom alert-danger-custom">
                <ul class="pay-error-list">
                    <?php foreach ($errors as $msg): ?>
                        <li><?= e($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php pay_render_order_summary($order, $totals); ?>

        <div class="ui-card">
            <h3 class="ui-card-title">Select Simulated Provider &amp; Confirm</h3>
            <form method="post" action="<?= e(url('payment/online_payment.php?order_id=' . $orderId)) ?>" id="onlinePaymentForm">
                <input type="hidden" name="csrf_token" value="<?= e(pay_csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= e((string)$orderId) ?>">

                <div class="pay-method-tabs" role="radiogroup" aria-label="Simulated online payment provider">
                    <label class="pay-method-option">
                        <input type="radio" name="provider" value="telebirr" <?= $selectedProvider === 'telebirr' ? 'checked' : '' ?>>
                        <span>Telebirr</span>
                    </label>
                    <label class="pay-method-option">
                        <input type="radio" name="provider" value="cbe" <?= $selectedProvider === 'cbe' ? 'checked' : '' ?>>
                        <span>CBE</span>
                    </label>
                    <label class="pay-method-option">
                        <input type="radio" name="provider" value="card" <?= $selectedProvider === 'card' ? 'checked' : '' ?>>
                        <span>Card</span>
                    </label>
                </div>

                <div class="pay-summary-box">
                    <div class="pay-summary-row">
                        <span>Transaction Type</span>
                        <strong>Simulated Online Payment (Not a real bank charge)</strong>
                    </div>
                    <div class="pay-summary-row">
                        <span>Selected Provider</span>
                        <span id="simProviderLabel"><?= e($providerOptions[$selectedProvider]) ?></span>
                    </div>
                    <div class="pay-summary-row">
                        <span>Credentials Required</span>
                        <span>None — no real banking credentials are collected
</span>
                    </div>
                    <div class="pay-summary-row">
                        <span>Amount to Record</span>
                        <strong><?= e(pay_money($totals['amount'])) ?></strong>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label class="pay-muted" style="display: flex; align-items: flex-start; gap: 0.55rem; cursor: pointer; opacity: 1;">
                        <input type="checkbox" name="confirm_simulation" value="1"
                               <?= $confirmSimulation ? 'checked' : '' ?> required style="margin-top: 0.2rem;">
                        <span>I confirm that this is a <strong>simulated online payment</strong> for demo/testing purposes only and not a real bank, mobile-money, or card transaction.</span>
                    </label>
                </div>

                <button type="submit" class="btn-custom btn-primary-custom pay-full" style="margin-top: 0.75rem;">
                    Confirm Simulated Payment (<?= e(pay_money($totals['amount'])) ?>)
                </button>
            </form>
        </div>
    </section>
</div>

<script>
(function () {
    const labels = {
        telebirr: 'Telebirr (Simulated)',
        cbe: 'CBE (Simulated)',
        card: 'Debit / Credit Card (Simulated)'
    };
    const radios = document.querySelectorAll('input[name="provider"]');
    const labelEl = document.getElementById('simProviderLabel');

    function syncLabel() {
        const checked = document.querySelector('input[name="provider"]:checked');
        const active = checked && labels[checked.value] ? checked.value : 'telebirr';
        if (labelEl) {
            labelEl.textContent = labels[active];
        }
    }

    radios.forEach(function (r) { r.addEventListener('change', syncLabel); });
    syncLabel();
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
