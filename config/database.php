<?php
$host="localhost";
$username="root";
$password="";
$database="food_ordering_system";
$con=mysqli_connect($host,$username,$password,$database);
if(!$con){
    die("connection faild: " . mysqli_connect_error());
}

?>