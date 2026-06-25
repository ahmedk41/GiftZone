<?php
include 'connect.php';

$username = $_POST['username'];

$sql = "DELETE FROM user WHERE Uname='$username'";

if ($conn->query($sql) === TRUE) {
  echo "User deleted successfully!";
} else {
  echo "Error: " . $conn->error;
}

$conn->close();
?>
