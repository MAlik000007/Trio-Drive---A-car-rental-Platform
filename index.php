<?php
// index.php
// Central landing redirect router

require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    header("Location: views/dashboard.php");
} else {
    header("Location: authentication/login.php");
}
exit;
?>
