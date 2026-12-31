
<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/db.php";

// STEP 1: Check customer login
if (!isLoggedIn()) {
    die("Please log in to view your shopping cart.");
}

$customer_id = (int) $_SESSION['user_id'];

// STEP 2: Find customer's cart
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

$cart_items = [];
$total_amount = 0;

if ($cart) {

    $cart_id = (int) $cart['id'];

    // STEP 3: Retrieve cart items
    $stmt = $conn->prepare(
        "SELECT
            ci.id AS cart_item_id,
            ci.quantity,
            fi.id AS food_item_id,
            fi.food_name,
            fi.price,
            fi.image,
            fi.availability,
            r.restaurant_name
         FROM cart_items ci
         JOIN food_items fi ON ci.food_item_id = fi.id
         JOIN restaurants r ON fi.restaurant_id = r.id
         WHERE ci.cart_id = ?
         ORDER BY ci.added_at DESC"
    );

    if (!$stmt) {
        die("Unable to retrieve cart items.");
    }

    $stmt->bind_param("i", $cart_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($item = $result->fetch_assoc()) {

        $item['subtotal'] =
            (float) $item['price'] * (int) $item['quantity'];

        $total_amount += $item['subtotal'];

        $cart_items[] = $item;
    }

    $stmt->close();
}

function cartEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<?php require_once "../includes/header.php"; ?>

<div class="container">

    <div class="page-heading">
        <h1>Shopping Cart</h1>
        <p>Review the food items you selected before checkout.</p>
    </div>

    <?php if (empty($cart_items)): ?>

        <div class="card">

            <h2>Your cart is empty</h2>

            <p>
                You have not added any food items to your shopping cart yet.
            </p>

            <a href="../index.php" class="btn btn-primary">
                Browse Food
            </a>

        </div>

    <?php else: ?>

        <div class="card">

            <div class="table-responsive">

                <table class="table">

                    <thead>
                        <tr>
                            <th>Food Item</th>
                            <th>Restaurant</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Availability</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($cart_items as $item): ?>

                            <tr>

                                <td>
                                    <?php echo cartEscape($item['food_name']); ?>
                                </td>

                                <td>
                                    <?php echo cartEscape($item['restaurant_name']); ?>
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

                                <td>
                                    <?php if ($item['availability'] === 'available'): ?>

                                        <span class="badge badge-success">
                                            Available
                                        </span>

                                    <?php else: ?>

                                        <span class="badge badge-danger">
                                            Unavailable
                                        </span>

                                    <?php endif; ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="cart-summary">

                <h2>
                    Total:
                    <?php echo number_format($total_amount, 2); ?>
                </h2>

                <?php

                $has_unavailable_item = false;

                foreach ($cart_items as $item) {
                    if ($item['availability'] !== 'available') {
                        $has_unavailable_item = true;
                        break;
                    }
                }

                ?>

                <?php if ($has_unavailable_item): ?>

                    <p>
                        Remove unavailable food items before proceeding.
                    </p>

                <?php else: ?>

                    <a href="checkout.php" class="btn btn-primary">
                        Proceed to Checkout
                    </a>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php require_once "../includes/footer.php"; ?>
