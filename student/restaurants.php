<?php

include("../config/database.php");

$sql = "SELECT * FROM restaurants WHERE availability = 1";

$result = mysqli_query($con, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurants</title>
</head>

<body>

<h1>Available Restaurants</h1>

<?php

while ($row = mysqli_fetch_assoc($result)) {

    echo "<h2>" . htmlspecialchars($row['restaurant_name']) . "</h2>";

    echo "<p>" . htmlspecialchars($row['description']) . "</p>";

    echo "<p>Address: " . htmlspecialchars($row['adress']) . "</p>";

    echo "<a href='foods.php?restaurant_id=" . $row['restaurant_id'] . "'>View Foods</a>";

    echo "<hr>";
}

?>

<a href="index.php">Back to Home</a>

</body>
</html>