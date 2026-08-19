<?php
// database/setup.php
// Interactive Database Installation & Reset Wizard

require_once __DIR__ . '/../config/db.php';

$message = "";
$status = "info"; // info, success, error

if (isset($_POST['install']) || (php_sapi_name() === 'cli')) {
    try {
        // Connect to default template database first
        $pdo_init = new PDO("pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=postgres", DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // 1. Create Database if not exists
        $stmt_check = $pdo_init->prepare("SELECT 1 FROM pg_database WHERE datname = :dbname");
        $stmt_check->execute([':dbname' => DB_NAME]);
        if (!$stmt_check->fetch()) {
            $pdo_init->exec("CREATE DATABASE " . DB_NAME);
        }
        
        // Connect to the specific database
        $pdo_db = new PDO("pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // 2. Read and execute postgresql_schema.sql
        $schema_path = __DIR__ . '/postgresql_schema.sql';
        if (!file_exists($schema_path)) {
            throw new Exception("postgresql_schema.sql file not found at: " . $schema_path);
        }
        
        $sql = file_get_contents($schema_path);
        
        // Execute the entire schema script in one transaction/call
        $pdo_db->exec($sql);
        
        $message = "PostgreSQL Database '" . DB_NAME . "' has been successfully initialized/reset! All tables, triggers, procedures, views, functions, and seed data have been loaded.";
        $status = "success";
    } catch (Exception $e) {
        $message = "Database installation failed: " . $e->getMessage();
        $status = "danger";
    }
    
    if (php_sapi_name() === 'cli') {
        echo "=== Setup Result ===\nStatus: $status\nMessage: $message\n";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup Wizard - Trio Drive Car Services</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563EB;
            --secondary: #0F172A;
            --accent: #06B6D4;
            --success: #22C55E;
            --warning: #F59E0B;
            --danger: #EF4444;
            --bg: #F8FAFC;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #E2E8F0;
        }

        .setup-container {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 40px;
            border-radius: 24px;
            width: 100%;
            max-width: 550px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            text-align: center;
            animation: fadeIn 0.8s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo {
            font-size: 3rem;
            color: var(--accent);
            margin-bottom: 20px;
            background: linear-gradient(to right, #06B6D4, #2563EB);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        h1 {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #FFF;
        }

        p {
            font-size: 0.95rem;
            color: #94A3B8;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 0.9rem;
            text-align: left;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            border: 1px solid transparent;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #4ADE80;
            border-color: rgba(34, 197, 94, 0.2);
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #FCA5A5;
            border-color: rgba(239, 68, 68, 0.2);
        }

        .btn-install {
            background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
            color: white;
            border: none;
            padding: 14px 28px;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 12px;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        }

        .btn-install:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-install:active {
            transform: translateY(0);
        }

        .btn-login {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: white;
            padding: 14px 28px;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 12px;
            cursor: pointer;
            width: 100%;
            margin-top: 15px;
            transition: all 0.3s ease;
            display: block;
            text-decoration: none;
        }

        .btn-login:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: white;
        }

        .footer-note {
            margin-top: 25px;
            font-size: 0.8rem;
            color: #64748B;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="logo"><i class="fa-solid fa-car-tunnel"></i></div>
        <h1>Trio Drive Car Services Setup</h1>
        <p>Welcome to the database initialization wizard. Click below to install or reset the PostgreSQL database schema and inject sample data.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $status ?>">
                <i class="fa-solid <?= $status === 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?>" style="margin-top: 3px;"></i>
                <div><?= htmlspecialchars($message) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST">
            <button type="submit" name="install" class="btn-install">
                <i class="fa-solid fa-database" style="margin-right: 8px;"></i>
                Initialize/Reset Database
            </button>
        </form>

        <?php if ($status === 'success'): ?>
            <a href="../authentication/login.php" class="btn-login">
                <i class="fa-solid fa-right-to-bracket" style="margin-right: 8px;"></i>
                Go to Login Page
            </a>
        <?php endif; ?>

        <div class="footer-note">
            Trio Drive Car Services © <?= date('Y') ?>
        </div>
    </div>
</body>
</html>
