<?php
include 'connect.php';

$sql = "SELECT * FROM user";
$result = $conn->query($sql);

echo "<h2 style='text-align:center'>All Users</h2>";
echo "<table border='1' style='margin:auto; border-collapse:collapse; width: 80%;'>";
echo "<tr><th>ID</th><th>Username</th><th>Password</th><th>Email</th></tr>";

if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row["id"] . "</td>";
    echo "<td>" . $row["Uname"] . "</td>";
    echo "<td>" . $row["password"] . "</td>";
    echo "<td>" . $row["mail"] . "</td>";
    echo "</tr>";
  }
} else {
  echo "<tr><td colspan='4' style='text-align:center'>No users found</td></tr>";
}
echo "</table>";

$conn->close();
?>
