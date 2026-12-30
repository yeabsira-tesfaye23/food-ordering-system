<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Food Ordering</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

   
    <header>
        <h1>Welcome to Food Ordering System</h1>

        <p>
            Order your favorite food from restaurants around Haramaya University.
        </p>
    </header>

    
    <nav>
        <a href="index.php">Home</a>
        <a href="restaurants.php">Restaurants</a>
        <a href="cart.php">My Cart</a>
        <a href="my_orders.php">My Orders</a>
    </nav>

    <main>

        <section class="restaurants-section">

            <h2>Explore Restaurants</h2>

            <p class="restaurant-description">
                Discover restaurants and explore their delicious food menus.
            </p>

            <div class="restaurant-container">

                <?php
                include("../config/database.php");

                $sql = "SELECT * FROM restaurants WHERE availability = 1";
                $result = mysqli_query($con, $sql);

                if ($result && mysqli_num_rows($result) > 0) {

                    while ($row = mysqli_fetch_assoc($result)) {

                        echo "<div class='restaurant-card'>";

                        echo "<h3>" . htmlspecialchars($row['restaurant_name']) . "</h3>";

                        echo "<p>" . htmlspecialchars($row['description']) . "</p>";

                        echo "<p>" . htmlspecialchars($row['phone']) . "</p>";

                        echo "<a href='foods.php?restaurant_id=" .
                        (int)$row['restaurant_id'] . "'>";

                        echo "View Menu";

                        echo "</a>";

                        echo "</div>";
                    }

                } else {
                    echo "<p>No restaurants available.</p>";
                }
                ?>

            </div>

        </section>


        
        <section class="categories-section">

            <h2>Food Categories</h2>

            <p class="category-description">
                Explore food by category.
            </p>

            <div class="category-container">

                <a href="foods.php?category=breakfast" class="category-card">
                    <h3>Breakfast</h3>
                </a>

                <a href="foods.php?category=lunch" class="category-card">
                    <h3>Lunch</h3>
                </a>

                <a href="foods.php?category=dinner" class="category-card">
                    <h3>Dinner</h3>
                </a>

            </div>

        </section>


        
        <section class="food-search">

            <h2>Find Your Favorite Food</h2>

            <form action="search.php" method="GET">

                <input
                    type="text"
                    name="food"
                    placeholder="Search for food..."
                >

                <button type="submit">Search</button>

            </form>

        </section>

    </main>

</body>
</html>