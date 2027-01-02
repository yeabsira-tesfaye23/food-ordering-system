<?php

require_once "../config/database.php";

$conn = $con;

$category = $_GET['category'] ?? '';
$restaurant_id = (int)($_GET['restaurant_id'] ?? 0);

$restaurant = null;

// Get restaurant information
if ($restaurant_id > 0) {

    $restaurant_sql = "SELECT id, restaurant_name FROM restaurants WHERE id = ?";

    $restaurant_stmt = mysqli_prepare($conn, $restaurant_sql);

    if (!$restaurant_stmt) {
        error_log("Restaurant query failed: " . mysqli_error($conn));
        die("Unable to load restaurant information.");
    }

    mysqli_stmt_bind_param($restaurant_stmt, "i", $restaurant_id);
    mysqli_stmt_execute($restaurant_stmt);

    $restaurant_result = mysqli_stmt_get_result($restaurant_stmt);
    $restaurant = mysqli_fetch_assoc($restaurant_result);

    mysqli_stmt_close($restaurant_stmt);
}

// Get available food items
$sql = "SELECT food_items.*
        FROM food_items
        JOIN categories
        ON food_items.category_id = categories.id
        WHERE food_items.availability = 'available'";

if ($category !== '') {
    $sql .= " AND LOWER(categories.category_name) = ?";
}

if ($restaurant_id > 0) {
    $sql .= " AND food_items.restaurant_id = ?";
}

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("Food query preparation failed: " . mysqli_error($conn));
    die("Unable to load food items. Please try again later.");
}

if ($category !== '' && $restaurant_id > 0) {
    mysqli_stmt_bind_param($stmt, "si", $category, $restaurant_id);
} elseif ($category !== '') {
    mysqli_stmt_bind_param($stmt, "s", $category);
} elseif ($restaurant_id > 0) {
    mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
}

if (!mysqli_stmt_execute($stmt)) {
    error_log("Food query execution failed: " . mysqli_stmt_error($stmt));
    die("Unable to load food items. Please try again later.");
}

$result = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Restaurant Menu</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <h1>
        <?php
        if ($restaurant) {
            echo htmlspecialchars($restaurant['restaurant_name']) . " Menu";
        } else {
            echo "Available Foods";
        }
        ?>
    </h1>

    <div style="display:flex; flex-wrap:wrap; gap:20px;">

        <?php

        if (mysqli_num_rows($result) > 0) {

            while ($row = mysqli_fetch_assoc($result)) {

        ?>

                <div class="food-card">

                    <?php if (!empty($row['image'])): ?>

                        <img
                            src="../assets/images/<?php echo htmlspecialchars($row['image']); ?>"
                            alt="<?php echo htmlspecialchars($row['food_name']); ?>"
                            style=width:100%;height:180px;object-fit:cover;border_radius:8px;"
                        >

                    <?php endif; ?>

                    <h2>
                        <?php echo htmlspecialchars($row['food_name']); ?>
                    </h2>

                    <p>
                        <?php echo htmlspecialchars($row['description'] ?? ''); ?>
                    </p>

                    <p>
                        Price:
                        <?php echo htmlspecialchars($row['price']); ?> ETB
                    </p>

                    <form action="cart.php" method="POST">

                        <input
                            type="hidden"
                            name="food_id"
                            value="<?php echo (int)$row['id']; ?>"
                        >

                        <button type="submit">
                            Add to Cart
                        </button>

                    </form>

                </div>

        <?php
            }

        } else {

            echo "<p>No available food items found.</p>";

        }

        ?>

    </div>

    <br>

    <a href="restaurants.php">Back to Restaurants</a>

    <br><br>

    <a href="cart.php">View My Cart</a>

    <br><br>

    <a href="order_history.php">My Orders</a>

    <?php
    mysqli_stmt_close($stmt);
    ?>

</body>

</html>
