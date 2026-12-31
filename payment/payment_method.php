<?php
// payment/payment_method.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/payment_helpers.php';

pay_require_login();

$orderId = (int)($_GET['order_id'] ?? 0);
$order = $orderId > 0 ? pay_get_order($conn, $orderId) : null;
$sidebarItems = pay_customer_sidebar('orders');

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Order Not Found | CampusEats';
    require_once __DIR__ . '/../includes/header.php';
    pay_render_styles();
    ?>
    <div class="dashboard-layout">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        <section class="dashboard-content pay-stack">
            <div class="page-heading">
                <h1>Order Not Found</h1>
                <p>We could not find the order you requested.</p>
            </div>
            <div class="alert-custom alert-danger-custom">
                Order not found. Please return to your order history and try again.
            </div>
            <a href="<?= e(url('customer/order_history.php')) ?>" class="btn-custom btn-secondary-custom">Back to Orders</a>
        </section>
    </div>
    <?php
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

// Block duplicate active payments (pending or completed).
$activePayment = pay_get_active_by_order($conn, $orderId);
if ($activePayment) {
    redirectTo('payment/payment_confirmation.php?payment_id=' . (int)$activePayment['id']);
}

if (($order['order_status'] ?? '') === 'cancelled') {
    $pageTitle = 'Order Cancelled | CampusEats';
    require_once __DIR__ . '/../includes/header.php';
    pay_render_styles();
    ?>
    <div class="dashboard-layout">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
        <section class="dashboard-content pay-stack">
            <div class="alert-custom alert-warning-custom">
                Order #<?= e((string)$orderId) ?> has been cancelled and cannot be paid.
            </div>
            <a href="<?= e(url('customer/order_details.php?order_id=' . $orderId)) ?>" class="btn-custom btn-secondary-custom">Back to Order</a>
        </section>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$totals = pay_calculate_totals($order);
$pageTitle = 'Select Payment Method | CampusEats';
require_once __DIR__ . '/../includes/header.php';
pay_render_styles();
?>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <section class="dashboard-content pay-stack">
        <div class="pay-card-header-row">
            <div class="page-heading">
                <h1>Select Payment Method</h1>
                <p>Choose how you want to pay for Order #<?= e((string)$orderId) ?>.</p>
            </div>
            <a href="<?= e(url('customer/order_details.php?order_id=' . $orderId)) ?>" class="btn-custom btn-secondary-custom">
                Back to Order
            </a>
        </div>

        <?php pay_render_order_summary($order, $totals); ?>

        <div class="pay-grid-2">
            <div class="ui-card pay-card-flex">
                <h3 class="ui-card-title">Cash on Delivery</h3>
                <p class="pay-muted pay-grow">
                    Pay <?= e(pay_money($totals['amount'])) ?> in cash when your order arrives.
                    Status starts as <strong>Pending</strong> until confirmed.
                </p>
                <a href="<?= e(url('payment/cod_payment.php?order_id=' . $orderId)) ?>"
                   class="btn-custom btn-secondary-custom pay-full">
                    Continue with Cash on Delivery
                </a>
            </div>

            <div class="ui-card pay-card-flex">
                <h3 class="ui-card-title">Online Payment (Simulated)</h3>
                <p class="pay-muted pay-grow">
                    Confirm a simulated demo payment using Telebirr, CBE, or Debit/Credit Card.
                    No real bank transaction occurs and no PIN, CVV, or card credentials are collected.
                </p>
                <a href="<?= e(url('payment/online_payment.php?order_id=' . $orderId)) ?>"
                   class="btn-custom btn-primary-custom pay-full">
                    Continue with Simulated Online Payment
                </a>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
