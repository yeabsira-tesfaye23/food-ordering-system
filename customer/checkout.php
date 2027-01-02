
<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/database.php";
$conn=$con;
// STEP 1: Check customer login
if (!isLoggedIn()) {
    die("Please log in before checking out.");
}

$customer_id = (int) $_SESSION['user_id'];

// STEP 2: Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// STEP 3: Find customer's shopping cart
$stmt = $conn->prepare(
    "SELECT id FROM carts
     WHERE customer_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to access your shopping cart.");
}

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$cart = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cart) {
    die("Your shopping cart is empty.");
}

$cart_id = (int) $cart['id'];

// STEP 4: Retrieve cart items
$stmt = $conn->prepare(
    "SELECT
        ci.quantity,
        fi.food_name,
        fi.price,
        fi.availability,
        r.restaurant_name
     FROM cart_items ci
     JOIN food_items fi ON ci.food_item_id = fi.id
     JOIN restaurants r ON fi.restaurant_id = r.id
     WHERE ci.cart_id = ?"
);

if (!$stmt) {
    die("Unable to retrieve your cart items.");
}

$stmt->bind_param("i", $cart_id);
$stmt->execute();

$result = $stmt->get_result();

$cart_items = [];
$total_amount = 0;
$restaurant_name = null;
$has_unavailable_item = false;

while ($item = $result->fetch_assoc()) {

    $subtotal = (float) $item['price'] * (int) $item['quantity'];

    $item['subtotal'] = $subtotal;

    $cart_items[] = $item;

    $total_amount += $subtotal;

    $restaurant_name = $item['restaurant_name'];

    if ($item['availability'] !== 'available') {
        $has_unavailable_item = true;
    }
}

$stmt->close();

if (empty($cart_items)) {
    die("Your shopping cart is empty.");
}

function checkoutEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<?php require_once "../includes/header.php"; ?>

<div class="container">

    <div class="page-heading">
        <h1>Checkout</h1>
        <p>Review your order and provide your delivery address.</p>
    </div>

    <div class="checkout-layout">

        <section class="checkout-main">

            <div class="card">

                <h2>Order Summary</h2>

                <p>
                    Restaurant:
                    <strong>
                        <?php echo checkoutEscape($restaurant_name); ?>
                    </strong>
                </p>

                <div class="table-responsive">

                    <table class="table">

                        <thead>
                            <tr>
                                <th>Food</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($cart_items as $item): ?>

                                <tr>
                                    <td>
                                        <?php echo checkoutEscape($item['food_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo number_format((float) $item['price'], 2); ?>
                                    </td>

                                    <td>
                                        <?php echo (int) $item['quantity']; ?>
                                    </td>

                                    <td>
                                        <?php echo number_format($item['subtotal'], 2); ?>
                                    </td>
                                </tr>

                                <?php if ($item['availability'] !== 'available'): ?>
                                    <tr>
                                        <td colspan="4">
                                            <strong>
                                                This food item is currently unavailable.
                                            </strong>
                                        </td>
                                    </tr>
                                <?php endif; ?>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <h3>
                    Total:
                    <?php echo number_format($total_amount, 2); ?>
                </h3>

            </div>

            <div class="card">

                <h2>Delivery Information</h2>

                <?php if ($has_unavailable_item): ?>

                    <p>
                        Your cart contains unavailable food.
                        Please remove unavailable items before ordering.
                    </p>

                <?php else: ?>

                    <form action="place_order.php" method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo checkoutEscape($_SESSION['csrf_token']); ?>"
                        >

                        <div class="form-group">

                            <label for="delivery_address">
                                Delivery Address
                            </label>

                            <textarea
                                id="delivery_address"
                                name="delivery_address"
                                rows="4"
                                maxlength="500"
                                placeholder="Enter your complete delivery address..."
                                required
                            ></textarea>

                        </div>

                        <button type="submit" class="btn btn-primary">
                            Place Order
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </section>

    </div>

</div>

<?php require_once "../includes/footer.php"; ?>
