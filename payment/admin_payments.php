<?php
// payment/admin_payments.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/payment_helpers.php';

pay_require_login();

$sidebarItems = pay_admin_sidebar('payments');

if (!pay_is_admin()) {
    http_response_code(403);
    $pageTitle = 'Access Denied | CampusEats';
    require_once __DIR__ . '/../includes/header.php';
    pay_render_styles();
    echo '<div class="dashboard-layout">';
    require_once __DIR__ . '/../includes/sidebar.php';
    echo '<section class="dashboard-content"><div class="alert-custom alert-danger-custom">Administrator access required.</div></section></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$allowedStatuses = ['pending', 'completed', 'failed'];
$allowedMethods  = ['cash_on_delivery', 'online'];
$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'], $_POST['new_status'])) {
    if (!pay_verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        $flashError = 'Invalid session token. Please refresh and try again.';
    } else {
        $paymentId = (int)$_POST['payment_id'];
        $newStatus = strtolower(trim((string)$_POST['new_status']));

        if ($paymentId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
            $flashError = 'Invalid payment ID or status.';
        } else {
            if ($newStatus === 'completed') {
                $stmt = $conn->prepare('UPDATE payments SET payment_status = ?, paid_at = COALESCE(paid_at, NOW()) WHERE id = ?');
            } else {
                $stmt = $conn->prepare('UPDATE payments SET payment_status = ?, paid_at = NULL WHERE id = ?');
            }

            if ($stmt) {
                $stmt->bind_param('si', $newStatus, $paymentId);
                if ($stmt->execute()) {
                    $flashSuccess = 'Payment #' . $paymentId . ' updated to ' . ucfirst($newStatus) . '.';
                } else {
                    $flashError = 'Failed to update payment status.';
                }
                $stmt->close();
            } else {
                $flashError = 'Database error preparing update.';
            }
        }
    }
}

$filterStatus = strtolower(trim((string)($_GET['status'] ?? '')));
$filterMethod = strtolower(trim((string)($_GET['method'] ?? '')));

$where  = [];
$params = [];
$types  = '';
$queryParts = [];

if (in_array($filterStatus, $allowedStatuses, true)) {
    $where[]  = 'p.payment_status = ?';
    $params[] = $filterStatus;
    $types   .= 's';
    $queryParts['status'] = $filterStatus;
} else {
    $filterStatus = '';
}

if (in_array($filterMethod, $allowedMethods, true)) {
    $where[]  = 'p.payment_method = ?';
    $params[] = $filterMethod;
    $types   .= 's';
    $queryParts['method'] = $filterMethod;
} else {
    $filterMethod = '';
}

$formAction = url('payment/admin_payments.php') . (!empty($queryParts) ? '?' . http_build_query($queryParts) : '');

$sql = 'SELECT p.id, p.order_id, p.payment_method, p.payment_status, p.amount,
               p.transaction_reference, p.paid_at, p.created_at,
               o.customer_id, u.full_name AS customer_name, r.restaurant_name
        FROM payments p
        JOIN orders o ON p.order_id = o.id
        LEFT JOIN users u ON o.customer_id = u.id
        LEFT JOIN restaurants r ON o.restaurant_id = r.id';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.created_at DESC, p.id DESC';

$rows = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($res && ($r = $res->fetch_assoc())) {
        $rows[] = $r;
    }
    $stmt->close();
}

$metrics = ['completed_sum' => 0.0, 'pending_sum' => 0.0, 'failed_count' => 0, 'total_count' => 0];
$mRes = $conn->query('SELECT payment_status, amount FROM payments');
if ($mRes) {
    while ($m = $mRes->fetch_assoc()) {
        $metrics['total_count']++;
        $st = (string)($m['payment_status'] ?? '');
        if ($st === 'completed') {
            $metrics['completed_sum'] += (float)$m['amount'];
        } elseif ($st === 'pending') {
            $metrics['pending_sum'] += (float)$m['amount'];
        } elseif ($st === 'failed') {
            $metrics['failed_count']++;
        }
    }
}

$pageTitle = 'Payment Records | CampusEats';
require_once __DIR__ . '/../includes/header.php';
pay_render_styles();
?>
<style>
.table-custom.pay-admin-table th,
.table-custom.pay-admin-table td {
    padding: 0.5rem 0.45rem;
    font-size: 0.8rem;
    vertical-align: middle;
    white-space: normal;
}
.table-custom.pay-admin-table .pay-mono {
    font-size: 0.72rem;
    white-space: nowrap;
}
.table-custom.pay-admin-table .pay-right {
    white-space: nowrap;
}
.table-custom.pay-admin-table .pay-inline-form {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 0.35rem;
    min-width: 120px;
}
.table-custom.pay-admin-table .pay-inline-form .form-control-custom {
    width: 100%;
    padding: 0.3rem 0.45rem;
    font-size: 0.78rem;
}
.table-custom.pay-admin-table .pay-row-btns {
    display: flex;
    gap: 0.3rem;
}
.table-custom.pay-admin-table .pay-row-btns .btn-custom {
    flex: 1;
    padding: 0.28rem 0.45rem;
    font-size: 0.75rem;
    text-align: center;
    white-space: nowrap;
}
</style>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <section class="dashboard-content pay-stack">
        <div class="page-heading">
            <h1>Payment Records</h1>
            <p>Monitor all customer transactions and update payment statuses. Online payments are simulated demo records.</p>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="alert-custom alert-success-custom"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="alert-custom alert-danger-custom"><?= e($flashError) ?></div>
        <?php endif; ?>

        <div class="pay-stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Records</div>
                <div class="stat-value"><?= (int)$metrics['total_count'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Completed Total</div>
                <div class="stat-value"><?= e(pay_money($metrics['completed_sum'])) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending Total</div>
                <div class="stat-value"><?= e(pay_money($metrics['pending_sum'])) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Failed Attempts</div>
                <div class="stat-value"><?= (int)$metrics['failed_count'] ?></div>
            </div>
        </div>

        <form method="get" action="<?= e(url('payment/admin_payments.php')) ?>" class="pay-filter-row">
            <div class="form-group">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-control-custom">
                    <option value="">All Statuses</option>
                    <?php foreach ($allowedStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
                            <?= e(ucfirst($st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="method" class="form-label">Method</label>
                <select id="method" name="method" class="form-control-custom">
                    <option value="">All Methods</option>
                    <option value="cash_on_delivery" <?= $filterMethod === 'cash_on_delivery' ? 'selected' : '' ?>>Cash on Delivery</option>
                    <option value="online" <?= $filterMethod === 'online' ? 'selected' : '' ?>>Online Payment (Simulated)</option>
                </select>
            </div>
            <div class="pay-actions">
                <button type="submit" class="btn-custom btn-primary-custom">Apply</button>
                <a href="<?= e(url('payment/admin_payments.php')) ?>" class="btn-custom btn-secondary-custom">Reset</a>
            </div>
        </form>

        <?php if (empty($rows)): ?>
            <div class="ui-card">
                <p class="pay-muted">No payment records match this filter.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table-custom pay-admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Reference</th>
                            <th>Method</th>
                            <th class="pay-right">Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php $ref = (string)($r['transaction_reference'] ?? ''); ?>
                            <tr>
                                <td>#<?= e((string)$r['id']) ?></td>
                                <td>#<?= e((string)$r['order_id']) ?></td>
                                <td><?= e((string)($r['customer_name'] ?? ('User #' . $r['customer_id']))) ?></td>
                                <td class="pay-mono"><?= e($ref !== '' ? $ref : '—') ?></td>
                                <td><?= e(pay_method_label($r['payment_method'] ?? '', $ref)) ?></td>
                                <td class="pay-right"><strong><?= e(pay_money((float)$r['amount'])) ?></strong></td>
                                <td><?= pay_status_badge($r['payment_status'] ?? '') ?></td>
                                <td class="pay-muted"><?= e((string)$r['created_at']) ?></td>
                                <td>
                                    <form method="post" action="<?= e($formAction) ?>" class="pay-inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(pay_csrf_token()) ?>">
                                        <input type="hidden" name="payment_id" value="<?= e((string)$r['id']) ?>">
                                        <select name="new_status" class="form-control-custom">
                                            <?php foreach ($allowedStatuses as $st): ?>
                                                <option value="<?= e($st) ?>" <?= ($r['payment_status'] ?? '') === $st ? 'selected' : '' ?>>
                                                    <?= e(ucfirst($st)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="pay-row-btns">
                                            <button type="submit" class="btn-custom btn-primary-custom">Save</button>
                                            <a href="<?= e(url('payment/payment_confirmation.php?payment_id=' . (int)$r['id'])) ?>"
                                               class="btn-custom btn-secondary-custom">
                                                View
                                            </a>
                                        </div>
                                    </form>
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
