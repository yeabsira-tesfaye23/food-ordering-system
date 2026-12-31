<?php
session_start();

require_once "../config/database.php";
$conn = $con;

// Check whether the student is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$customer_id = (int) $_SESSION['user_id'];

// Get only the logged-in student's orders
$sql = "SELECT 
            o.id,
            o.total_amount,
            o.order_status,
            o.created_at,
            o.delivery_address,
            r.restaurant_name,
            p.payment_method
        FROM orders o
        LEFT JOIN restaurants r ON o.restaurant_id = r.id
        LEFT JOIN payments p ON o.id = p.order_id
        WHERE o.customer_id = ?
        ORDER BY o.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Query preparation failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            background: #f5f5f5;
        }

        .order-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        h1 {
            color: #333;
        }

        .status {
            font-weight: bold;
            color: green;
        }
    </style>
</head>

<body>

<h1>My Orders</h1>

<?php if (mysqli_num_rows($result) > 0): ?>

    <?php while ($order = mysqli_fetch_assoc($result)): ?>

        <div class="order-card">

            <h2>Order #<?php echo (int)$order['id']; ?></h2>

            <p>
                <strong>Restaurant:</strong>
                <?php echo htmlspecialchars($order['restaurant_name'] ?? 'Not available'); ?>
            </p>

            <p>
                <strong>Total:</strong>
                <?php echo htmlspecialchars($order['total_amount']); ?> ETB
            </p>

            <p>
                <strong>Payment:</strong>
                <?php echo htmlspecialchars($order['payment_method'] ?? 'Not recorded'); ?>
            </p>

            <p>
                <strong>Status:</strong>
                <span class="status">
                    <?php echo htmlspecialchars($order['order_status']); ?>
                </span>
            </p>

            <p>
                <strong>Delivery Address:</strong>
                <?php echo htmlspecialchars($order['delivery_address'] ?? 'Not available'); ?>
            </p>

            <p>
                <strong>Date:</strong>
                <?php echo htmlspecialchars($order['created_at']); ?>
            </p>

            <h3>Ordered Foods</h3>

            <?php
            $order_id = (int)$order['id'];

            $item_sql = "SELECT 
                            oi.quantity,
                            oi.subtotal,
                            fi.food_name
                         FROM order_items oi
                         JOIN food_items fi ON oi.food_item_id = fi.id
                         WHERE oi.order_id = ?";

            $item_stmt = mysqli_prepare($conn, $item_sql);

            mysqli_stmt_bind_param($item_stmt, "i", $order_id);
            mysqli_stmt_execute($item_stmt);

            $items = mysqli_stmt_get_result($item_stmt);

            while ($item = mysqli_fetch_assoc($items)):
            ?>

                <p>
                    <?php echo htmlspecialchars($item['food_name']); ?>
                    - Quantity: <?php echo (int)$item['quantity']; ?>
                    - Subtotal: <?php echo htmlspecialchars($item['subtotal']); ?> ETB
                </p>

            <?php endwhile; ?>

            <?php mysqli_stmt_close($item_stmt); ?>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p>You have not placed any orders yet.</p>

<?php endif; ?>

<a href="index.php">Back to Home</a>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>