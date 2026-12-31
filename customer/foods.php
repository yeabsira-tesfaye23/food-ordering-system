<?php

require_once "../config/database.php";
$conn=$con;
$category = $_GET['category'] ?? '';
$restaurant_id = (int)($_GET['restaurant_id'] ?? 0);

$restaurant = null;

// Get restaurant information
if ($restaurant_id > 0) {
    $restaurant_sql = "SELECT id, restaurant_name FROM restaurants WHERE id = ?";
    $restaurant_stmt = mysqli_prepare($conn, $restaurant_sql);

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

if ($category !== '' && $restaurant_id > 0) {
    mysqli_stmt_bind_param($stmt, "si", $category, $restaurant_id);
} elseif ($category !== '') {
    mysqli_stmt_bind_param($stmt, "s", $category);
} elseif ($restaurant_id > 0) {
    mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
}

mysqli_stmt_execute($stmt);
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

        echo "<div style='width:250px; padding:20px; background:white; border-radius:10px; text-align:center;'>";

        echo "<h2>" . htmlspecialchars($row['food_name']) . "</h2>";

        echo "<p>Price: " . htmlspecialchars($row['price']) . " ETB</p>";

        echo "<p>" . htmlspecialchars($row['description']) . "</p>";

        if (!empty($row['image'])) {
            echo "<img src='../../../assets/images/" . htmlspecialchars($row['image']) . "' style='width:150px; height:120px; object-fit:cover;'>";
        }

        echo "<form action='cart.php' method='POST'>";
        echo "<input type='hidden' name='food_id' value='" . (int)$row['id'] . "'>";
        echo "<button type='submit'>Add to Cart</button>";
        echo "</form>";

        echo "</div>";
    }

} else {
    echo "<p>No food items found.</p>";
}

mysqli_stmt_close($stmt);
?>

</div>

<br>

<a href="restaurants.php">Back to Restaurants</a>

</body>
</html>