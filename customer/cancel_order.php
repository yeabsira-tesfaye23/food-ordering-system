
<?php
require_once "../includes/functions.php";
require_once "../config/database.php";
$conn=$con;
// STEP 1: Check customer login
if (!isLoggedIn()) {
    die("Please log in before cancelling an order.");
}

$customer_id = (int)$_SESSION['user_id'];

// STEP 2: Validate order ID
$order_id = $_GET['order_id'] ?? null;

if (!$order_id || !filter_var($order_id, FILTER_VALIDATE_INT) || $order_id <= 0) {
    die("Invalid order ID.");
}

$order_id = (int)$order_id;

// STEP 3: Retrieve the customer's order
$stmt = $conn->prepare(
    "SELECT id, order_status
     FROM orders
     WHERE id = ? AND customer_id = ?"
);

if (!$stmt) {
    die("Database error. Please try again later.");
}

$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found or you do not have permission to cancel it.");
}

// STEP 4: Only pending orders can be cancelled
if ($order['order_status'] !== 'pending') {
    die("This order cannot be cancelled because it is already being processed.");
}

// STEP 5: Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success_message = "";
$error_message = "";

// STEP 6: Process cancellation through POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error_message = "Invalid request. Please refresh the page and try again.";

    } else {

        // Update only if the order is still pending
        $stmt = $conn->prepare(
            "UPDATE orders
             SET order_status = 'cancelled'
             WHERE id = ?
               AND customer_id = ?
               AND order_status = 'pending'"
        );

        if (!$stmt) {
            $error_message = "Database error. Please try again.";
        } else {

            $stmt->bind_param("ii", $order_id, $customer_id);

            if ($stmt->execute() && $stmt->affected_rows === 1) {
                $success_message = "Your order has been cancelled successfully.";
            } else {
                $error_message = "The order could not be cancelled. It may already have been updated.";
            }

            $stmt->close();
        }
    }
}

// STEP 7: Load shared frontend
$pageTitle = "Cancel Order | CampusEats";

require_once "../includes/header.php";
?>

<div class="page-heading">
    <p class="text-muted-custom mb-2">CUSTOMER ACCOUNT</p>
    <h1>Cancel Order #<?= $order_id ?></h1>
    <p>Review your cancellation request.</p>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">

        <div class="ui-card text-center py-5">

            <?php if ($success_message): ?>

                <div style="font-size: 48px;">✓</div>

                <h3 class="ui-card-title mt-3">
                    Order Cancelled
                </h3>

                <div class="alert alert-success mt-3">
                    <?= e($success_message) ?>
                </div>

                <a href="order_history.php"
                   class="btn-custom btn-primary-custom mt-3">
                    Return to My Orders
                </a>

            <?php else: ?>

                <div style="font-size: 48px;">⚠️</div>

                <h3 class="ui-card-title mt-3">
                    Are you sure?
                </h3>

                <p class="text-muted-custom">
                    You are about to cancel order #<?= $order_id ?>.
                    This action cannot be undone through this page.
                </p>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger mt-3">
                        <?= e($error_message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST"
                      action="cancel_order.php?order_id=<?= $order_id ?>"
                      class="mt-4">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <button type="submit"
                            class="btn-custom btn-primary-custom">
                        Yes, Cancel Order
                    </button>

                    <a href="order_details.php?order_id=<?= $order_id ?>"
                       class="btn-custom btn-secondary-custom ms-2">
                        Keep My Order
                    </a>

                </form>

            <?php endif; ?>

        </div>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
