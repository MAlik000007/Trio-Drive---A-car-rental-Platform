<?php
$passwords = ["malik", "root", "postgres", "admin"];
foreach ($passwords as $p) {
    try {
        $dsn = "pgsql:host=localhost;port=5432;dbname=postgres";
        $pdo = new PDO($dsn, "postgres", $p, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 2
        ]);
        echo "SUCCESS: Connection established with password: '$p'\n";
        exit(0);
    } catch (PDOException $e) {
        echo "FAILED: Password '$p' - " . $e->getMessage() . "\n";
    }
}
echo "ALL PASSWORDS FAILED\n";
exit(1);
?>
