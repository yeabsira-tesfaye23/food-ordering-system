<?php
// payment/payment_history.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/payment_helpers.php';

pay_require_login();

$userId = pay_current_user_id();
$rows = [];
$totalPaid = 0.0;
$totalPending = 0.0;

$stmt = $conn->prepare(
    'SELECT p.id, p.order_id, p.payment_method, p.payment_status, p.amount,
            p.transaction_reference, p.paid_at, p.created_at,
            o.zone_id, o.food_total, o.delivery_fee, o.total_amount, o.order_status,
            r.restaurant_name,
            dz.name AS zone_name
     FROM payments p
     JOIN orders o ON p.order_id = o.id
     LEFT JOIN restaurants r ON o.restaurant_id = r.id
     LEFT JOIN delivery_zones dz ON o.zone_id = dz.id
     WHERE o.customer_id = ?
     ORDER BY p.created_at DESC, p.id DESC'
);
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($res && ($r = $res->fetch_assoc())) {
        $rows[] = $r;
        $st = (string)($r['payment_status'] ?? '');
        if ($st === 'completed') {
            $totalPaid += (float)$r['amount'];
        } elseif ($st === 'pending') {
            $totalPending += (float)$r['amount'];
        }
    }
    $stmt->close();
}

$pageTitle = 'Payment History | CampusEats';
$sidebarItems = pay_customer_sidebar('payments');
require_once __DIR__ . '/../includes/header.php';
pay_render_styles();
?>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <section class="dashboard-content pay-stack">
        <div class="pay-card-header-row">
            <div class="page-heading">
                <h1>My Payment History</h1>
                <p>Track all payment transactions and statuses. Online payments are simulated demo records.</p>
            </div>
            <a href="<?= e(url('customer/order_history.php')) ?>" class="btn-custom btn-secondary-custom">
                My Orders
            </a>
        </div>

        <div class="pay-stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Transactions</div>
                <div class="stat-value"><?= count($rows) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Paid</div>
                <div class="stat-value"><?= e(pay_money($totalPaid)) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= e(pay_money($totalPending)) ?></div>
            </div>
        </div>

        <?php if (empty($rows)): ?>
            <div class="ui-card">
                <p class="pay-muted">You do not have any recorded payments yet.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Order</th>
                            <th>Restaurant</th>
                            <th>Method</th>
                            <th class="pay-right">Subtotal</th>
                            <th class="pay-right">Delivery</th>
                            <th class="pay-right">Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <?php
                                $totals = pay_calculate_totals($row);
                                $sub    = $totals['subtotal'];
                                $fee    = $totals['delivery_fee'];
                                $amt    = round(max(0.0, (float)($row['amount'] ?? $totals['amount'])), 2);
                                $ref    = (string)($row['transaction_reference'] ?? '');
                            ?>
                            <tr>
                                <td class="pay-mono"><?= e($ref !== '' ? $ref : '—') ?></td>
                                <td>#<?= e((string)$row['order_id']) ?></td>
                                <td><?= e((string)($row['restaurant_name'] ?? '—')) ?></td>
                                <td><?= e(pay_method_label($row['payment_method'] ?? '', $ref)) ?></td>
                                <td class="pay-right"><?= e(pay_money($sub)) ?></td>
                                <td class="pay-right">
                                    <?= ($fee <= 0.0 && $sub >= PAY_FREE_DELIVERY_THRESHOLD)
                                        ? 'Free (' . e(pay_money(0.0)) . ')'
                                        : e(pay_money($fee)) ?>
                                    <?php if (!empty($row['zone_name'])): ?>
                                        <br><span class="pay-muted"><?= e((string)$row['zone_name']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pay-right"><strong><?= e(pay_money($amt)) ?></strong></td>
                                <td><?= pay_status_badge($row['payment_status'] ?? '') ?></td>
                                <td class="pay-muted"><?= e((string)$row['created_at']) ?></td>
                                <td>
                                    <a href="<?= e(url('payment/payment_confirmation.php?payment_id=' . (int)$row['id'])) ?>"
                                       class="btn-custom btn-secondary-custom">
                                        Receipt
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
