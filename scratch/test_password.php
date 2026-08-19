<?php
$hash = '$2y$10$K42W4Qp4b3p4i8k5V9i7IeX3mKk1iY9vX1.e2hGjT392G062U533C';
$password = 'admin123';
if (password_verify($password, $hash)) {
    echo "Password matches!\n";
} else {
    echo "Password does NOT match!\n";
}
// Let's also generate a fresh hash for 'admin123'
echo "Fresh hash for 'admin123': " . password_hash('admin123', PASSWORD_BCRYPT) . "\n";
?>
