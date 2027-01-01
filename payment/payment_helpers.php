<?php
// payment/payment_helpers.php
// Shared helpers for Group Elite Payment Management (Member 6: Yitbarek Zeleke, 3364/17)
// Reads final totals (including delivery) directly from orders.total_amount.

require_once __DIR__ . '/../includes/functions.php';

if (!defined('PAY_CURRENCY')) {
    define('PAY_CURRENCY', 'ETB');
}
if (!defined('PAY_FREE_DELIVERY_THRESHOLD')) {
    define('PAY_FREE_DELIVERY_THRESHOLD', 1000.00);
}

function pay_money(float $amount): string
{
    return number_format($amount, 2) . ' ' . PAY_CURRENCY;
}

// Shared helper for ordering/delivery fee calculation (free delivery from 1,000 ETB food total).
// Payment pages do NOT add this on top of orders.total_amount.
function pay_compute_delivery_fee(float $foodTotal, float $zoneFee): float
{
    if ($foodTotal >= PAY_FREE_DELIVERY_THRESHOLD) {
        return 0.00;
    }
    return round(max(0.0, $zoneFee), 2);
}

function pay_generate_ref(string $paymentMethod, string $onlineProvider = ''): string
{
    $rand = strtoupper(bin2hex(random_bytes(4)));
    $date = date('Ymd');

    if ($paymentMethod === 'cash_on_delivery') {
        return 'COD-' . $date . '-' . $rand;
    }

    $provider = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $onlineProvider) ?? '');
    if ($provider === '') {
        $provider = 'ONLINE';
    }
    return 'ONL-' . $provider . '-' . $date . '-' . $rand;
}

function pay_current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function pay_is_admin(): bool
{
    return strtolower(trim((string)(currentUserRole() ?? ''))) === 'admin';
}

function pay_require_login(): void
{
    if (!isLoggedIn() || pay_current_user_id() <= 0) {
        http_response_code(401);
        $pageTitle = 'Sign In Required | CampusEats';
        require_once __DIR__ . '/../includes/header.php';
        pay_render_styles();
        echo '<div class="page-heading"><h1>Sign In Required</h1><p>Please sign in to access payment pages.</p></div>';
        echo '<div class="alert-custom alert-warning-custom">';
        echo 'You must be logged in with your CampusEats account to view or complete payments.';
        echo '</div>';
        echo '<div class="pay-actions" style="margin-top: 1rem;">';
        echo '<a href="' . e(url('index.php')) . '" class="btn-custom btn-primary-custom">Back to Home</a>';
        echo '</div>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }
}

function pay_csrf_token(): string
{
    if (empty($_SESSION['pay_csrf_token'])) {
        $_SESSION['pay_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['pay_csrf_token'];
}

function pay_verify_csrf(string $token): bool
{
    $stored = (string)($_SESSION['pay_csrf_token'] ?? '');
    return $stored !== '' && hash_equals($stored, $token);
}

function pay_get_order(mysqli $conn, int $orderId): ?array
{
    $stmt = $conn->prepare(
        'SELECT o.id, o.customer_id, o.restaurant_id,
                o.zone_id, o.food_total, o.delivery_fee, o.total_amount,
                o.delivery_address, o.order_status, o.created_at,
                r.restaurant_name,
                dz.name AS zone_name
         FROM orders o
         LEFT JOIN restaurants r ON o.restaurant_id = r.id
         LEFT JOIN delivery_zones dz ON o.zone_id = dz.id
         WHERE o.id = ?
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

function pay_get_active_by_order(mysqli $conn, int $orderId, bool $forUpdate = false): ?array
{
    $sql = "SELECT * FROM payments
            WHERE order_id = ? AND payment_status IN ('pending', 'completed')
            ORDER BY id DESC
            LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '');

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

// orders.total_amount stores the final payable amount (food_total + delivery_fee).
// Do not independently add a delivery fee here.
function pay_calculate_totals(array $order): array
{
    $totalAmount = round(max(0.0, (float)($order['total_amount'] ?? 0.0)), 2);
    $foodTotal   = round(max(0.0, (float)($order['food_total'] ?? 0.0)), 2);
    $deliveryFee = round(max(0.0, (float)($order['delivery_fee'] ?? 0.0)), 2);

    // Fallback for legacy orders created before food_total was populated.
    if ($foodTotal == 0.0 && $deliveryFee == 0.0 && $totalAmount > 0.0) {
        $foodTotal = $totalAmount;
    }

    return [
        'subtotal'     => $foodTotal,
        'delivery_fee' => $deliveryFee,
        'amount'       => $totalAmount,
    ];
}

function pay_method_label(?string $method, ?string $ref = null): string
{
    $key = strtolower(trim((string)($method ?? '')));
    if ($key === 'cash_on_delivery') {
        return 'Cash on Delivery';
    }

    if ($key === 'online') {
        $upperRef = strtoupper(trim((string)($ref ?? '')));
        if (str_starts_with($upperRef, 'ONL-TELEBIRR-')) {
            return 'Telebirr (Simulated)';
        }
        if (str_starts_with($upperRef, 'ONL-CBE-')) {
            return 'CBE (Simulated)';
        }
        if (str_starts_with($upperRef, 'ONL-CARD-')) {
            return 'Debit / Credit Card (Simulated)';
        }
        return 'Online Payment (Simulated)';
    }

    return ucfirst($key !== '' ? $key : 'Unknown');
}

function pay_status_badge(?string $status): string
{
    $key = strtolower(trim((string)($status ?? '')));
    $classes = [
        'completed' => 'status-success',
        'pending'   => 'status-warning',
        'failed'    => 'status-danger',
    ];
    $cls = $classes[$key] ?? 'status-neutral';
    $label = ucfirst($key !== '' ? $key : 'Unknown');
    return '<span class="status ' . $cls . '">' . e($label) . '</span>';
}

function pay_customer_sidebar(string $active): array
{
    return [
        ['label' => 'Home',            'url' => 'index.php',                   'active' => false],
        ['label' => 'My Orders',       'url' => 'customer/order_history.php',  'active' => $active === 'orders'],
        ['label' => 'Payment History', 'url' => 'payment/payment_history.php', 'active' => $active === 'payments'],
    ];
}

function pay_admin_sidebar(string $active): array
{
    return [
        ['label' => 'Home',            'url' => 'index.php',                  'active' => false],
        ['label' => 'Payment Records', 'url' => 'payment/admin_payments.php', 'active' => $active === 'payments'],
    ];
}

function pay_render_styles(): void
{
    ?>
    <style>
        .pay-stack > * + * {
            margin-top: 1.25rem;
        }
        .pay-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        .pay-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .pay-card-flex {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .pay-card-flex .pay-grow {
            flex: 1 1 auto;
        }
        .pay-card-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .pay-muted {
            color: var(--color-text);
            opacity: 0.76;
            font-size: 0.92rem;
        }
        .pay-summary-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.45rem 0;
            color: var(--color-text);
        }
        .pay-summary-total {
            border-top: 1px solid var(--color-border);
            margin-top: 0.4rem;
            padding-top: 0.75rem;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .pay-summary-box {
            background: var(--color-surface);
            color: var(--color-text);
            border: 1px solid var(--color-border);
            border-radius: 10px;
            padding: 1rem 1.25rem;
        }
        .pay-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            padding: 1rem 0;
            border-top: 1px solid var(--color-border);
            border-bottom: 1px solid var(--color-border);
        }
        .pay-meta-label {
            font-size: 0.82rem;
            opacity: 0.72;
            margin-bottom: 0.2rem;
        }
        .pay-meta-value {
            font-weight: 600;
            word-break: break-word;
        }
        .pay-method-tabs {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.65rem;
            margin-bottom: 1.25rem;
        }
        .pay-method-option {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.75rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            background: var(--color-surface);
            color: var(--color-text);
            cursor: pointer;
            font-weight: 600;
        }
        .pay-method-option:has(input:checked) {
            outline: 2px solid currentColor;
            outline-offset: -2px;
        }
        .pay-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            align-items: center;
        }
        .pay-filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.85rem;
            align-items: flex-end;
            margin-bottom: 1.25rem;
        }
        .pay-filter-row .form-group {
            margin-bottom: 0;
            min-width: 170px;
        }
        .pay-inline-form {
            display: flex;
            gap: 0.4rem;
            align-items: center;
            flex-wrap: nowrap;
        }
        .pay-inline-form .form-control-custom {
            width: auto;
            min-width: 120px;
            padding: 0.35rem 0.5rem;
        }
        .pay-hidden {
            display: none !important;
        }
        .pay-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.86rem;
        }
        .pay-right {
            text-align: right;
        }
        .pay-full {
            width: 100%;
            text-align: center;
            justify-content: center;
        }
        .pay-error-list {
            margin: 0;
            padding-left: 1.2rem;
        }
        @media (max-width: 768px) {
            .pay-grid-2,
            .pay-meta-grid,
            .pay-method-tabs {
                grid-template-columns: 1fr;
            }
            .pay-inline-form {
                flex-wrap: wrap;
            }
        }
        @media print {
            header, nav, footer, aside, .sidebar, .navbar, .no-print {
                display: none !important;
            }
            .dashboard-layout {
                display: block !important;
            }
            .ui-card {
                border: 1px solid var(--color-border) !important;
                box-shadow: none !important;
            }
        }
    </style>
    <?php
}

function pay_render_order_summary(array $order, array $totals): void
{
    $orderId = (int)($order['id'] ?? 0);
    ?>
    <div class="ui-card">
        <h3 class="ui-card-title">Order #<?= e((string)$orderId) ?> — Payment Summary</h3>
        <?php if (!empty($order['restaurant_name'])): ?>
            <div class="pay-summary-row">
                <span>Restaurant</span>
                <span><?= e((string)$order['restaurant_name']) ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($order['delivery_address'])): ?>
            <div class="pay-summary-row">
                <span>Delivery Address</span>
                <span><?= e((string)$order['delivery_address']) ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($order['zone_name'])): ?>
            <div class="pay-summary-row">
                <span>Delivery Zone</span>
                <span><?= e((string)$order['zone_name']) ?></span>
            </div>
        <?php endif; ?>
        <div class="pay-summary-row">
            <span>Food Subtotal</span>
            <span><?= e(pay_money($totals['subtotal'])) ?></span>
        </div>
        <div class="pay-summary-row">
            <span>Delivery Fee</span>
            <span>
                <?= ($totals['delivery_fee'] <= 0.0 && $totals['subtotal'] >= PAY_FREE_DELIVERY_THRESHOLD)
                    ? 'Free (' . e(pay_money(0.0)) . ')'
                    : e(pay_money($totals['delivery_fee'])) ?>
            </span>
        </div>
        <div class="pay-summary-row pay-summary-total">
            <span>Total Amount</span>
            <span><?= e(pay_money($totals['amount'])) ?></span>
        </div>
    </div>
    <?php
}
