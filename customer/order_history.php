<?php
session_start();
require_once"../config/db.php";
if (!isset($_SESSION['user_id'])){
  die("Please log in to view ur order history.");
}
$customer_id=$_SESSION['user_id'];
$stmt = $conn->prepare(
    "SELECT orders.id,
            restaurants.restaurant_name,
            orders.total_amount,
            orders.order_status,
            orders.created_at
     FROM orders
     JOIN restaurants
     ON orders.restaurant_id = restaurants.id
     WHERE orders.customer_id = ?
     ORDER BY orders.created_at DESC"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$stmt->close();
if($result->num_rows==0){
    echo "You have not placed any orders yet.";
}
else{
    echo "<h2>My Order History</h2>";
    while($order=$result->fetch_assoc()){
        echo "<div>";
             echo "<h3>Order #" . $order['id'] . "</h3>";
        echo "Restaurant: " . htmlspecialchars($order['restaurant_name']) . "<br>";
        echo "Total: " . number_format($order['total_amount'], 2) . " ETB<br>";
        echo "Status: " . htmlspecialchars($order['order_status']) . "<br>";
        echo "Date: " . htmlspecialchars($order['created_at']) . "<br>";
        echo "</div><hr>";
    }
}

?>
    
