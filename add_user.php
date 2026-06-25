<?php
include 'connect.php';

$username = $_POST['username'];
$password = $_POST['password'];
$cpassword = $_POST['cpassword'];
$email = $_POST['email'];

$sql = "INSERT INTO user (Uname, password, cpassword, mail) VALUES ('$username', '$password', '$cpassword', '$email')";

if ($conn->query($sql) === TRUE) {
  echo "User added successfully!";
} else {
  echo "Error: " . $conn->error;
}

$conn->close();
?>
