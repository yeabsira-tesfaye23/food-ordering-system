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

$totals = pay_calculate_totals($order);
$errors = [];
$selectedProvider = strtolower(trim((string)($_POST['provider'] ?? 'telebirr')));
if (!in_array($selectedProvider, ['telebirr', 'cbe', 'card'], true)) {
    $selectedProvider = 'telebirr';
}

// Keep only non-sensitive inputs on validation errors (never repopulate PIN, card digits, or CVV).
$telebirrPhone = trim((string)($_POST['telebirr_phone'] ?? ''));
$cbeAccount    = trim((string)($_POST['cbe_account'] ?? ''));
$cbeHolder     = trim((string)($_POST['cbe_holder'] ?? ''));
$cardHolder    = trim((string)($_POST['card_holder'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!pay_verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    }

    $maskedLabel = '';

    if ($selectedProvider === 'telebirr') {
        $phone = preg_replace('/\s+/', '', $telebirrPhone) ?? '';
        $pin   = (string)($_POST['telebirr_pin'] ?? '');
        if (!preg_match('/^(09|07)\d{8}$/', $phone)) {
            $errors[] = 'Enter a valid 10-digit Ethiopian phone number starting with 09 or 07.';
        }
        if (!preg_match('/^\d{4,6}$/', $pin)) {
            $errors[] = 'Enter a 4 to 6 digit PIN.';
        }
        if (empty($errors)) {
            $maskedLabel = 'Telebirr ' . substr($phone, 0, 2) . '****' . substr($phone, -4);
        }
    } elseif ($selectedProvider === 'cbe') {
        $acct = preg_replace('/[\s-]+/', '', $cbeAccount) ?? '';
        $pin  = (string)($_POST['cbe_pin'] ?? '');
        if (!preg_match('/^1000\d{9}$/', $acct)) {
            $errors[] = 'Enter a valid 13-digit CBE account number starting with 1000.';
        }

        if (strlen($cbeHolder) < 3) {
            $errors[] = 'Enter the account holder name.';
        }
        if (!preg_match('/^\d{4,6}$/', $pin)) {
            $errors[] = 'Enter a 4 to 6 digit PIN.';
        }
        if (empty($errors)) {
            $maskedLabel = 'CBE ****' . substr($acct, -4) . ' — ' . substr($cbeHolder, 0, 40);
        }
    } elseif ($selectedProvider === 'card') {
        $digits = preg_replace('/[\s-]+/', '', (string)($_POST['card_number'] ?? '')) ?? '';
        $expiry = trim((string)($_POST['card_expiry'] ?? ''));
        $cvv    = trim((string)($_POST['card_cvv'] ?? ''));

        if (strlen($cardHolder) < 3) {
            $errors[] = 'Enter the cardholder name.';
        }
        if (!preg_match('/^\d{16}$/', $digits)) {
            $errors[] = 'Enter a 16-digit card number.';
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $m)) {
            $errors[] = 'Enter expiry in MM/YY format.';
        } else {
            $expMonth = (int)$m[1];
            $expYear  = (int)$m[2];
            $curYear  = (int)date('y');
            $curMonth = (int)date('n');
            if ($expYear < $curYear || ($expYear === $curYear && $expMonth < $curMonth)) {
                $errors[] = 'Card expiry date cannot be in the past.';
            }
        }
        if (!preg_match('/^\d{3,4}$/', $cvv)) {
            $errors[] = 'Enter a 3 or 4 digit CVV.';
        }
        if (empty($errors)) {
            $maskedLabel = 'Card ****' . substr($digits, -4);
        }
    }

    if (empty($errors)) {
        $inTx = false;
        try {
            $conn->begin_transaction();
            $inTx = true;

            $lockStmt = $conn->prepare('SELECT total_amount, order_status FROM orders WHERE id = ? FOR UPDATE');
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

                // Keep only the masked label in session for the receipt (no secrets stored in MySQL).
                $_SESSION['pay_masked_account'][$txRef] = $maskedLabel;
                redirectTo('payment/payment_confirmation.php?payment_id=' . $paymentId);
            }
        } catch (Throwable $e) {
            if ($inTx) {
                $conn->rollback();
            }
            $errors[] = 'Payment could not be completed. Please try again.';
        }
    }
}

$pageTitle = 'Online Payment | CampusEats';
require_once __DIR__ . '/../includes/header.php';
pay_render_styles();
?>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <section class="dashboard-content pay-stack">
        <div class="pay-card-header-row">
            <div class="page-heading">
                <h1>Online Payment</h1>
                <p>Complete online payment for Order #<?= e((string)$orderId) ?>.</p>
            </div>
            <a href="<?= e(url('payment/payment_method.php?order_id=' . $orderId)) ?>" class="btn-custom btn-secondary-custom">
                Change Method
            </a>
        </div>

        <div class="alert-custom alert-warning-custom">
            No real payment is processed; do not enter real bank PINs or card details.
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
            <h3 class="ui-card-title">Choose Online Provider</h3>
            <form method="post" action="<?= e(url('payment/online_payment.php?order_id=' . $orderId)) ?>" id="onlinePaymentForm">
                <input type="hidden" name="csrf_token" value="<?= e(pay_csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= e((string)$orderId) ?>">

                <div class="pay-method-tabs" role="radiogroup" aria-label="Online payment provider">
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

                <!-- Telebirr -->
                <div class="pay-section" data-method="telebirr">
                    <div class="form-group">
                        <label for="telebirr_phone" class="form-label">Telebirr Phone Number</label>
                        <input type="tel" class="form-control-custom" id="telebirr_phone" name="telebirr_phone"
                               value="<?= e($telebirrPhone) ?>" placeholder="0912345678" maxlength="10" required>
                    </div>
                    <div class="form-group">
                        <label for="telebirr_pin" class="form-label">PIN (4–6 digits)</label>
                        <input type="password" class="form-control-custom" id="telebirr_pin" name="telebirr_pin"
                               inputmode="numeric" maxlength="6" placeholder="1234" required>
                    </div>
                </div>

                <!-- CBE -->
                <div class="pay-section pay-hidden" data-method="cbe">
                    <div class="form-group">
                        <label for="cbe_account" class="form-label">CBE Account Number</label>
                        <input type="text" class="form-control-custom" id="cbe_account" name="cbe_account"
                               value="<?= e($cbeAccount) ?>" placeholder="1000123456789" maxlength="16" required>
                    </div>
                    <div class="form-group">
                        <label for="cbe_holder" class="form-label">Account Holder Name</label>
                        <input type="text" class="form-control-custom" id="cbe_holder" name="cbe_holder"
                               value="<?= e($cbeHolder) ?>" placeholder="Full name" required>
                    </div>
                    <div class="form-group">
                        <label for="cbe_pin" class="form-label">PIN (4–6 digits)</label>
                        <input type="password" class="form-control-custom" id="cbe_pin" name="cbe_pin"
                               inputmode="numeric" maxlength="6" placeholder="1234" required>
                    </div>
                </div>

                <!-- Card -->
                <div class="pay-section pay-hidden" data-method="card">
                    <div class="form-group">
                        <label for="card_holder" class="form-label">Cardholder Name</label>
                        <input type="text" class="form-control-custom" id="card_holder" name="card_holder"
                               value="<?= e($cardHolder) ?>" placeholder="Name on card" required>
                    </div>
                    <div class="form-group">
                        <label for="card_number" class="form-label">Card Number</label>
                        <input type="text" class="form-control-custom" id="card_number" name="card_number"
                               placeholder="4111 1111 1111 1111" maxlength="19" required>
                    </div>
                    <div class="pay-grid-2">
                        <div class="form-group">
                            <label for="card_expiry" class="form-label">Expiry (MM/YY)</label>
                            <input type="text" class="form-control-custom" id="card_expiry" name="card_expiry"
                                   placeholder="12/28" maxlength="5" required>
                        </div>
                        <div class="form-group">
                            <label for="card_cvv" class="form-label">CVV</label>
                            <input type="password" class="form-control-custom" id="card_cvv" name="card_cvv"
                                   inputmode="numeric" maxlength="4" placeholder="123" required>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-custom btn-primary-custom pay-full" style="margin-top: 0.75rem;">
                    Pay Now (<?= e(pay_money($totals['amount'])) ?>)
                </button>
            </form>
        </div>
    </section>
</div>

<script>
(function () {
    const radios = document.querySelectorAll('input[name="provider"]');
    const sections = document.querySelectorAll('.pay-section');

    function syncMethod() {
        const checked = document.querySelector('input[name="provider"]:checked');
        const active = checked ? checked.value : 'telebirr';
        sections.forEach(function (sec) {
            const isMatch = sec.getAttribute('data-method') === active;
            sec.classList.toggle('pay-hidden', !isMatch);
            sec.querySelectorAll('input').forEach(function (input) {
                input.disabled = !isMatch;
            });
        });
    }

    radios.forEach(function (r) { r.addEventListener('change', syncMethod); });
    syncMethod();
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
