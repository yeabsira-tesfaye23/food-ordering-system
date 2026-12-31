<?php
// payment/payment_confirmation.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/payment_helpers.php';

pay_require_login();

$paymentId = (int)($_GET['payment_id'] ?? 0);
$orderId   = (int)($_GET['order_id'] ?? 0);
$ref       = trim((string)($_GET['ref'] ?? ''));

$baseSql =
    'SELECT p.id, p.order_id, p.payment_method, p.payment_status, p.amount,
            p.transaction_reference, p.paid_at, p.created_at,
            o.customer_id, o.zone_id, o.food_total, o.delivery_fee,
            o.total_amount, o.delivery_address,
            r.restaurant_name, u.full_name AS customer_name,
            dz.name AS zone_name
     FROM payments p
     JOIN orders o ON p.order_id = o.id
     LEFT JOIN restaurants r ON o.restaurant_id = r.id
     LEFT JOIN users u ON o.customer_id = u.id
     LEFT JOIN delivery_zones dz ON o.zone_id = dz.id ';

$payment = null;
$stmt = null;

if ($paymentId > 0) {
    $stmt = $conn->prepare($baseSql . 'WHERE p.id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $paymentId);
    }
} elseif ($orderId > 0) {
    $stmt = $conn->prepare($baseSql . 'WHERE p.order_id = ? ORDER BY p.id DESC LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $orderId);
    }
} elseif ($ref !== '') {
    $stmt = $conn->prepare($baseSql . 'WHERE p.transaction_reference = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $ref);
    }
}

if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    $payment = $res ? $res->fetch_assoc() : null;
    $stmt->close();
}

$sidebarItems = pay_is_admin() ? pay_admin_sidebar('payments') : pay_customer_sidebar('payments');

if (!$payment) {
    http_response_code(404);
    $pageTitle = 'Payment Not Found | CampusEats';
    require_once __DIR__ . '/../includes/header.php';
    pay_render_styles();
    ?>
    <div class="dashboard-layout">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        <section class="dashboard-content pay-stack">
            <div class="alert-custom alert-warning-custom">
                Payment record not found.
            </div>
            <a href="<?= e(url(pay_is_admin() ? 'payment/admin_payments.php' : 'payment/payment_history.php')) ?>"
               class="btn-custom btn-secondary-custom">
                <?= pay_is_admin() ? 'Back to Admin Records' : 'View Payment History' ?>
            </a>
        </section>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

if ((int)$payment['customer_id'] !== pay_current_user_id() && !pay_is_admin()) {
    http_response_code(403);
    $pageTitle = 'Access Denied | CampusEats';
    require_once __DIR__ . '/../includes/header.php';
    pay_render_styles();
    echo '<div class="dashboard-layout">';
    require_once __DIR__ . '/../includes/sidebar.php';
    echo '<section class="dashboard-content"><div class="alert-custom alert-danger-custom">You do not have permission to view this receipt.</div></section></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$orderTotals  = pay_calculate_totals($payment);
$foodSubtotal = $orderTotals['subtotal'];
$deliveryFee  = $orderTotals['delivery_fee'];
$totalAmount  = round(max(0.0, (float)($payment['amount'] ?? $orderTotals['amount'])), 2);
$isOnline     = strtolower(trim((string)($payment['payment_method'] ?? ''))) === 'online';
$txRef        = (string)($payment['transaction_reference'] ?? '');
$maskedLabel  = (string)($_SESSION['pay_masked_account'][$txRef] ?? '');

$pageTitle = 'Payment Confirmation | CampusEats';
require_once __DIR__ . '/../includes/header.php';
pay_render_styles();
?>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <section class="dashboard-content pay-stack">
        <div class="page-heading no-print">
            <h1>Payment Confirmation</h1>
            <p>Printable receipt for Order #<?= e((string)$payment['order_id']) ?>.</p>
        </div>

        <div class="ui-card pay-stack">
            <div class="pay-card-header-row">
                <div>
                    <h3 class="ui-card-title" style="margin-bottom: 0.25rem;">CampusEats Payment Receipt</h3>
                    <div class="pay-muted">Haramaya University Food Ordering System</div>
                </div>
                <div class="pay-actions">
                    <?= pay_status_badge($payment['payment_status'] ?? '') ?>
                </div>
            </div>

            <?php if ($isOnline): ?>
                <div class="alert-custom alert-warning-custom">
                    <strong>Simulated Transaction (Demo Only):</strong> This online payment is a simulated record and not a real bank, Telebirr, or card payment. No real money was charged and no banking credentials were collected.
                </div>
            <?php endif; ?>

            <div class="pay-meta-grid">
                <div>
                    <div class="pay-meta-label">Transaction Reference</div>
                    <div class="pay-meta-value pay-mono"><?= e($txRef !== '' ? $txRef : '—') ?></div>
                </div>
                <div>
                    <div class="pay-meta-label">Order Number</div>
                    <div class="pay-meta-value">#<?= e((string)$payment['order_id']) ?></div>
                </div>
                <div>
                    <div class="pay-meta-label">Payment Method</div>
                    <div class="pay-meta-value"><?= e(pay_method_label($payment['payment_method'] ?? '', $txRef)) ?></div>
                </div>
                <div>
                    <div class="pay-meta-label">Date Recorded</div>
                    <div class="pay-meta-value"><?= e((string)$payment['created_at']) ?></div>
                </div>
                <?php if (!empty($payment['customer_name'])): ?>
                <div>
                    <div class="pay-meta-label">Customer</div>
                    <div class="pay-meta-value"><?= e((string)$payment['customer_name']) ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($payment['restaurant_name'])): ?>
                <div>
                    <div class="pay-meta-label">Restaurant</div>
                    <div class="pay-meta-value"><?= e((string)$payment['restaurant_name']) ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($payment['zone_name'])): ?>
                <div>
                    <div class="pay-meta-label">Delivery Zone</div>
                    <div class="pay-meta-value"><?= e((string)$payment['zone_name']) ?></div>
                </div>
                <?php endif; ?>
                <?php if ($maskedLabel !== ''): ?>
                <div>
                    <div class="pay-meta-label"><?= $isOnline ? 'Simulation Note' : 'Account Used' ?></div>
                    <div class="pay-meta-value"><?= e($maskedLabel) ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($payment['paid_at'])): ?>
                <div>
                    <div class="pay-meta-label">Paid At</div>
                    <div class="pay-meta-value"><?= e((string)$payment['paid_at']) ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($payment['delivery_address'])): ?>
                <div style="grid-column: 1 / -1;">
                    <div class="pay-meta-label">Delivery Address</div>
                    <div class="pay-meta-value"><?= e((string)$payment['delivery_address']) ?></div>
                </div>
                <?php endif; ?>
            </div>

            <div class="pay-summary-box">
                <div class="pay-summary-row">
                    <span>Food Subtotal</span>
                    <span><?= e(pay_money($foodSubtotal)) ?></span>
                </div>
                <div class="pay-summary-row">
                    <span>Delivery Fee</span>
                    <span>
                        <?= ($deliveryFee <= 0.0 && $foodSubtotal >= PAY_FREE_DELIVERY_THRESHOLD)
                            ? 'Free (' . e(pay_money(0.0)) . ')'
                            : e(pay_money($deliveryFee)) ?>
                    </span>
                </div>
                <div class="pay-summary-row pay-summary-total">
                    <span>Total Amount</span>
                    <span><?= e(pay_money($totalAmount)) ?></span>
                </div>
            </div>

            <div class="pay-actions no-print">
                <button type="button" onclick="window.print()" class="btn-custom btn-primary-custom">
                    Print Receipt
                </button>
                <a href="<?= e(url(pay_is_admin() ? 'payment/admin_payments.php' : 'payment/payment_history.php')) ?>"
                   class="btn-custom btn-secondary-custom">
                    <?= pay_is_admin() ? 'Back to Admin Records' : 'Payment History' ?>
                </a>
                <?php if (!pay_is_admin()): ?>
                    <a href="<?= e(url('customer/order_details.php?order_id=' . (int)$payment['order_id'])) ?>"
                       class="btn-custom btn-secondary-custom">
                        View Order
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
