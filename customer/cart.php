
<?php

session_start();

require_once "../includes/functions.php";
require_once "../config/database.php";

$conn = $con;

// CHECK LOGIN
if (!isLoggedIn()) {
    die("Please log in to view your shopping cart.");
}

$customer_id = (int) $_SESSION['user_id'];

// FIND CUSTOMER CART
$stmt = $conn->prepare(
    "SELECT id FROM carts
     WHERE customer_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$cart = $stmt->get_result()->fetch_assoc();
$stmt->close();

$cart_id = $cart ? (int)$cart['id'] : 0;


// ADD FOOD TO CART
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['food_id'])) {

    $food_id = (int)$_POST['food_id'];

    if ($food_id <= 0) {
        die("Invalid food item.");
    }

    $check = $conn->prepare(
        "SELECT id FROM food_items
         WHERE id = ? AND availability = 'available'"
    );

    $check->bind_param("i", $food_id);
    $check->execute();

    $food = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$food) {
        die("This food item is unavailable.");
    }

    if (!$cart_id) {

        $stmt = $conn->prepare(
            "INSERT INTO carts (customer_id) VALUES (?)"
        );

        $stmt->bind_param("i", $customer_id);
        $stmt->execute();

        $cart_id = $conn->insert_id;
        $stmt->close();
    }

    $stmt = $conn->prepare(
        "INSERT INTO cart_items (cart_id, food_item_id, quantity)
         VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE quantity = quantity + 1"
    );

    $stmt->bind_param("ii", $cart_id, $food_id);
    $stmt->execute();
    $stmt->close();

    header("Location: cart.php");
    exit;
}


// INCREASE OR DECREASE QUANTITY
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['change_quantity'])
) {

    $item_id = (int)$_POST['item_id'];
    $action = $_POST['change_quantity'];

    if ($cart_id > 0 && $item_id > 0) {

        if ($action === 'increase') {

            $stmt = $conn->prepare(
                "UPDATE cart_items
                 SET quantity = quantity + 1
                 WHERE id = ? AND cart_id = ?"
            );

        } elseif ($action === 'decrease') {

            $stmt = $conn->prepare(
                "UPDATE cart_items
                 SET quantity = quantity - 1
                 WHERE id = ? AND cart_id = ?
                 AND quantity > 1"
            );

        }

        if (isset($stmt)) {
            $stmt->bind_param("ii", $item_id, $cart_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    header("Location: cart.php");
    exit;
}


// REMOVE FOOD FROM CART
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['remove_item'])
) {

    $item_id = (int)$_POST['item_id'];

    if ($cart_id > 0 && $item_id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM cart_items
             WHERE id = ? AND cart_id = ?"
        );

        $stmt->bind_param("ii", $item_id, $cart_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: cart.php");
    exit;
}


// GET CART ITEMS
$cart_items = [];
$total_amount = 0;

if ($cart_id > 0) {

    $stmt = $conn->prepare(
        "SELECT
            ci.id AS cart_item_id,
            ci.quantity,
            fi.food_name,
            fi.price,
            fi.availability,
            r.restaurant_name
         FROM cart_items ci
         JOIN food_items fi ON ci.food_item_id = fi.id
         JOIN restaurants r ON fi.restaurant_id = r.id
         WHERE ci.cart_id = ?
         ORDER BY ci.added_at DESC"
    );

    $stmt->bind_param("i", $cart_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($item = $result->fetch_assoc()) {

        $item['subtotal'] =
            (float)$item['price'] * (int)$item['quantity'];

        $total_amount += $item['subtotal'];

        $cart_items[] = $item;
    }

    $stmt->close();
}


// CHECK UNAVAILABLE FOOD
$has_unavailable_item = false;

foreach ($cart_items as $item) {

    if ($item['availability'] !== 'available') {
        $has_unavailable_item = true;
        break;
    }
}


// ESCAPE OUTPUT
function cartEscape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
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
                            <th>Action</th>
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
                                    <?php echo number_format($item['price'], 2); ?>
                                </td>


                                <!-- QUANTITY BUTTONS -->
                                <td>

                                    <form method="POST"
                                          action="cart.php"
                                          style="display:inline;">

                                        <input type="hidden"
                                               name="item_id"
                                               value="<?php echo (int)$item['cart_item_id']; ?>">

                                        <button type="submit"
                                                name="change_quantity"
                                                value="decrease">
                                            −
                                        </button>

                                    </form>


                                    <strong>
                                        <?php echo (int)$item['quantity']; ?>
                                    </strong>


                                    <form method="POST"
                                          action="cart.php"
                                          style="display:inline;">

                                        <input type="hidden"
                                               name="item_id"
                                               value="<?php echo (int)$item['cart_item_id']; ?>">

                                        <button type="submit"
                                                name="change_quantity"
                                                value="increase">
                                            +
                                        </button>

                                    </form>

                                </td>


                                <td>
                                    <?php echo number_format($item['subtotal'], 2); ?>
                                </td>


                                <!-- AVAILABILITY -->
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


                                <!-- REMOVE BUTTON -->
                                <td>

                                    <form method="POST"
                                          action="cart.php"
                                          onsubmit="return confirm('Are you sure you want to remove this food?');">

                                        <input type="hidden"
                                               name="item_id"
                                               value="<?php echo (int)$item['cart_item_id']; ?>">

                                        <button type="submit"
                                                name="remove_item"
                                                value="1">
                                            Remove
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


            <!-- CART TOTAL -->
            <div class="cart-summary">

                <h2>
                    Total:
                    <?php echo number_format($total_amount, 2); ?>
                </h2>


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