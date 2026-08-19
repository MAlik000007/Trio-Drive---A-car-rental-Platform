<?php
require_once __DIR__ . '/../config/db.php';
$db = getDBConnection();
$stmt = $db->query("SELECT EmployeeID, Name, Email, Role FROM Employees WHERE Role = 'Admin'");
$admin = $stmt->fetch();
echo "--- Admin Account in Database ---\n";
print_r($admin);
?>
