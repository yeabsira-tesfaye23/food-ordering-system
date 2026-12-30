<?php

include("../config/database.php");

$category = $_GET['category'] ?? '';
$restaurant_id = $_GET['restaurant_id'] ?? '';

$restaurant = null;


if ($restaurant_id != '') {

    $restaurant_id = (int)$restaurant_id;

    $restaurant_sql = "SELECT restaurant_name
                       FROM restaurants
                       WHERE restaurant_id = ?";

    $restaurant_stmt = mysqli_prepare($con, $restaurant_sql);

    mysqli_stmt_bind_param($restaurant_stmt, "i", $restaurant_id);

    mysqli_stmt_execute($restaurant_stmt);

    $restaurant_result = mysqli_stmt_get_result($restaurant_stmt);

    $restaurant = mysqli_fetch_assoc($restaurant_result);

    mysqli_stmt_close($restaurant_stmt);

    if (!$restaurant) {
        die("Restaurant not found.");
    }
}



$sql = "SELECT food_items.*
        FROM food_items
        JOIN categories
        ON food_items.category_id = categories.category_id
        WHERE food_items.availability = 1";

if ($category != '') {
    $sql .= " AND LOWER(categories.category_name) = ?";
}

if ($restaurant_id != '') {
    $sql .= " AND food_items.restaurant_id = ?";
}

$stmt = mysqli_prepare($con, $sql);

if ($category != '' && $restaurant_id != '') {

    mysqli_stmt_bind_param($stmt, "si", $category, $restaurant_id);

} elseif ($category != '') {

    mysqli_stmt_bind_param($stmt, "s", $category);

} elseif ($restaurant_id != '') {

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

    <?php if ($restaurant): ?>

        <h1 style="text-align: center;">
            <?php echo htmlspecialchars($restaurant['restaurant_name']); ?> Menu
        </h1>

    <?php else: ?>

        <h1>Available Foods</h1>

    <?php endif; ?>


    <div style="display: flex; flex-direction: row; flex-wrap: wrap; gap: 20px; justify-content: center;">

        <?php

        if (mysqli_num_rows($result) > 0) {

            while ($row = mysqli_fetch_assoc($result)) {

               echo "<div style=width:250px; padding:20px; background:white; border-radius:10px; text-align:center;'>";

                echo "<h2>" . htmlspecialchars($row['food_name']) . "</h2>";

                echo "<p>Price: " . htmlspecialchars($row['price']) . " ETB</p>";

                echo "<p>" . htmlspecialchars($row['description']) . "</p>";

                if (!empty($row['image'])) {

                   echo "<img src='../assets/images/" .
                   htmlspecialchars($row['image']) .
                   "' style='width:200px; height:150px; object-fit:cover; border-radius:8px;' alt='Food image'>";

                }

                echo "<form action='cart.php' method='POST'>";

                echo "<input type='hidden' name='food_id' value='" .
                (int)$row['food_id'] . "'>";

                echo "<button type='submit'>Add to Cart</button>";

                echo "</form>";

                echo "</div>";

            }
            

        } else {

            echo "<p>No foods available.</p>";

        }

        mysqli_stmt_close($stmt);

        ?>

    </div>

    <br>

    <a href="index.php">Back to Home</a>

</body>
</html>