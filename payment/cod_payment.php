<?php
// payment/cod_payment.php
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

$totals = pay_calculate_totals($order);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!pay_verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Invalid session token. Please refresh the page and try again.';
    } else {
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
                $error = 'This order is no longer eligible for payment.';
            } else {
                $existing = pay_get_active_by_order($conn, $orderId, true);
                if ($existing) {
                    $conn->commit();
                    $inTx = false;
                    redirectTo('payment/payment_confirmation.php?payment_id=' . (int)$existing['id']);
                }

                $totals = pay_calculate_totals($lockedOrder);
                $txRef  = pay_generate_ref('cash_on_delivery');

                $stmt = $conn->prepare(
                    "INSERT INTO payments
                        (order_id, payment_method, payment_status, amount, transaction_reference, paid_at)
                     VALUES (?, 'cash_on_delivery', 'pending', ?, ?, NULL)"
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
                redirectTo('payment/payment_confirmation.php?payment_id=' . $paymentId);
            }
        } catch (Throwable $e) {
            if ($inTx) {
                $conn->rollback();
            }
            $error = 'Could not record payment. Please try again.';
        }
    }
}

$pageTitle = 'Cash on Delivery | CampusEats';
require_once __DIR__ . '/../includes/header.php';
pay_render_styles();
?>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <section class="dashboard-content pay-stack">
        <div class="pay-card-header-row">
            <div class="page-heading">
                <h1>Cash on Delivery</h1>
                <p>Confirm payment upon delivery for Order #<?= e((string)$orderId) ?>.</p>
            </div>
            <a href="<?= e(url('payment/payment_method.php?order_id=' . $orderId)) ?>" class="btn-custom btn-secondary-custom">
                Change Method
            </a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert-custom alert-danger-custom"><?= e($error) ?></div>
        <?php endif; ?>

        <?php pay_render_order_summary($order, $totals); ?>

        <div class="ui-card pay-stack">
            <h3 class="ui-card-title">Confirm Cash Payment</h3>
            <p class="pay-muted">
                Confirming below records your payment as <strong>Pending</strong>.
                Please keep <strong><?= e(pay_money($totals['amount'])) ?></strong> in cash ready when your order arrives at
                <strong><?= e((string)$order['delivery_address']) ?></strong>.
            </p>

            <form method="post" action="<?= e(url('payment/cod_payment.php?order_id=' . $orderId)) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(pay_csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= e((string)$orderId) ?>">

                <button type="submit" class="btn-custom btn-primary-custom pay-full">
                    Confirm Cash on Delivery (<?= e(pay_money($totals['amount'])) ?>)
                </button>
            </form>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
