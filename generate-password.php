<?php
$password = 'Admin@123'; // Change this to your desired password
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Password: " . $password . "<br>";
echo "Hash: " . $hash . "<br>";
echo "<br>";
echo "Use this hash in your SQL INSERT statement: <br>";
echo "'" . $hash . "'";
?>