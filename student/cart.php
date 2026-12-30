<?php

session_start();

include("../config/database.php");


if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}


if (isset($_POST['change_quantity'])) {

    $food_id = (int) $_POST['food_id'];
    $change = (int) $_POST['change_quantity'];

    if (isset($_SESSION['cart'][$food_id])) {

        $_SESSION['cart'][$food_id] += $change;

        if ($_SESSION['cart'][$food_id] <= 0) {
            unset($_SESSION['cart'][$food_id]);
        }
    }
}


elseif (isset($_POST['remove_food'])) {

    $food_id = (int) $_POST['remove_food'];

    unset($_SESSION['cart'][$food_id]);
}


elseif (isset($_POST['food_id'])) {

    $food_id = (int) $_POST['food_id'];

    if ($food_id > 0) {

        if (isset($_SESSION['cart'][$food_id])) {
            $_SESSION['cart'][$food_id]++;
        } else {
            $_SESSION['cart'][$food_id] = 1;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Shopping Cart</title>

</head>

<body>

    <h1>My Shopping Cart</h1>

    <?php

    $total = 0;

    if (empty($_SESSION['cart'])) {

        echo "<p>Your cart is empty.</p>";

    } else {

        foreach ($_SESSION['cart'] as $food_id => $quantity) {

            $sql = "SELECT * FROM food_items WHERE food_id = ?";

            $stmt = mysqli_prepare($con, $sql);

            mysqli_stmt_bind_param($stmt, "i", $food_id);

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            $food = mysqli_fetch_assoc($result);

            if ($food) {

                $subtotal = $food['price'] * $quantity;

                $total += $subtotal;

                echo "<h2>" . htmlspecialchars($food['food_name']) . "</h2>";

                echo "<p>Price: " . $food['price'] . " ETB</p>";

                // Plus and minus buttons
                echo "<form method='POST' action='cart.php'>";

                echo "<input type='hidden' name='food_id' value='" . $food_id . "'>";

                echo "<button type='submit' name='change_quantity' value='-1'>-</button>";

                echo " " . $quantity . " ";

                echo "<button type='submit' name='change_quantity' value='1'>+</button>";

                echo "</form>";

                echo "<p>Subtotal: " . $subtotal . " ETB</p>";

                // Remove button
                echo "<form method='POST' action='cart.php'>";

                echo "<input type='hidden' name='remove_food' value='" . $food_id . "'>";

                echo "<button type='submit'>Remove</button>";

                echo "</form>";

                echo "<hr>";
            }

            mysqli_stmt_close($stmt);
        }

        echo "<h2>Total: " . $total . " ETB</h2>";

    }

    ?>

    <br>

    <a href="foods.php">Continue Shopping</a>
<br><br>
<a href="checkout.php">Proceed to Checkout</a>
</body>

</html>