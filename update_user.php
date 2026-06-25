<?php
include 'connect.php';

$username = $_POST['username'];
$newpassword = $_POST['newpassword'];

$sql = "UPDATE user SET password='$newpassword' WHERE Uname='$username'";

if ($conn->query($sql) === TRUE) {
  echo "Password updated successfully!";
} else {
  echo "Error: " . $conn->error;
}

$conn->close();
?>
