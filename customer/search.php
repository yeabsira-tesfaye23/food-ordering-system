<?php

include("../config/database.php");

$food = "";

if (isset($_GET['food'])) {

    $food = trim($_GET['food']);

}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Food</title>
</head>

<body>

<h1>Search Results</h1>

<form action="search.php" method="GET">

    <input type="text" name="food"
    placeholder="Search food..."
    value="<?php echo htmlspecialchars($food); ?>">

    <button type="submit">Search</button>

</form>

<?php

if ($food != "") {

   $sql = "SELECT food_items.*, restaurants.restaurant_name
        FROM food_items
        JOIN restaurants
        ON food_items.restaurant_id = restaurants.restaurant_id
        WHERE food_items.food_name LIKE ?";

    $stmt = mysqli_prepare($con, $sql);

    $search = "%" . $food . "%";

    mysqli_stmt_bind_param($stmt, "s", $search);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {

        while ($row = mysqli_fetch_assoc($result)) {

            echo "<h2>" . htmlspecialchars($row['food_name']) . "</h2>";
            echo "<p>Restaurant: " . htmlspecialchars($row['restaurant_name']) . "</p>";

            echo "<p>Price: " . $row['price'] . " ETB</p>";

            echo "<p>" . htmlspecialchars($row['description']) . "</p>";

            echo "<form action='cart.php' method='POST'>";

            echo "<input type='hidden' name='food_id' value='" . $row['food_id'] . "'>";

            echo "<button type='submit'>Add to Cart</button>";

            echo "</form>";

            echo "<hr>";
        }

    } else {

        echo "<p>No food found.</p>";

    }

    mysqli_stmt_close($stmt);

} else {

    echo "<p>Please enter a food name.</p>";

}

?>

<a href="index.php">Back to Home</a>

</body>
</html>