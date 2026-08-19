<?php
// authentication/login.php
// Hashed security authentications logic

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (isLoggedIn()) {
    header("Location: ../views/dashboard.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $login_type = sanitize($_POST['login_type'] ?? 'customer'); // customer or employee
    
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            $db = getDBConnection();
            
            if ($login_type === 'employee') {
                // Search inside Employees
                $stmt = $db->prepare("SELECT * FROM Employees WHERE Email = :email LIMIT 1");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['Password'])) {
                    // Start Session
                    $_SESSION['user_id'] = $user['EmployeeID'];
                    $_SESSION['user_type'] = 'employee';
                    $_SESSION['user_role'] = $user['Role']; // 'Admin' or 'Employee'
                    $_SESSION['user_name'] = $user['Name'];
                    $_SESSION['branch_id'] = $user['BranchID'];
                    
                    logActivity("Login Successful", "Employee logged in: " . $user['Email']);
                    header("Location: ../views/dashboard.php");
                    exit;
                }
            } else {
                // Search inside Customers
                $stmt = $db->prepare("SELECT * FROM Customers WHERE Email = :email LIMIT 1");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();
                
                if ($user && $user['Password'] !== null && password_verify($password, $user['Password'])) {
                    // Start Session
                    $_SESSION['user_id'] = $user['CustomerID'];
                    $_SESSION['user_type'] = 'customer';
                    $_SESSION['user_role'] = 'Customer';
                    $_SESSION['user_name'] = $user['FirstName'] . ' ' . $user['LastName'];
                    
                    logActivity("Login Successful", "Customer logged in: " . $user['Email']);
                    header("Location: ../views/dashboard.php");
                    exit;
                }
            }
            
            $error = "Invalid Email or Password.";
            logActivity("Login Failure", "Failed attempt for email: $email as $login_type");
        } catch (PDOException $e) {
            $error = "Connection failed. Please configure the database.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Trio Drive Car Services</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563EB;
            --secondary: #0F172A;
            --accent: #06B6D4;
            --danger: #EF4444;
            --success: #22C55E;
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

        .login-container {
            background: rgba(30, 41, 59, 0.65);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 40px;
            border-radius: 24px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
            animation: slideUp 0.8s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            font-size: 2.5rem;
            color: var(--accent);
            margin-bottom: 12px;
            background: linear-gradient(to right, #06B6D4, #2563EB);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        h2 {
            font-size: 1.6rem;
            font-weight: 600;
            color: #FFF;
            margin-bottom: 6px;
        }

        .subtitle {
            font-size: 0.85rem;
            color: #94A3B8;
        }

        /* Tabs for login type selection */
        .type-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: rgba(15, 23, 42, 0.5);
            padding: 4px;
            border-radius: 12px;
            margin-bottom: 25px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .tab-btn {
            background: transparent;
            border: none;
            padding: 10px;
            color: #94A3B8;
            font-size: 0.9rem;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
            color: white;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        label {
            display: block;
            font-size: 0.8rem;
            color: #94A3B8;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748B;
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px 14px 48px;
            background: rgba(15, 23, 42, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            color: #FFF;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(6, 182, 212, 0.15);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            margin-bottom: 25px;
        }

        .forgot-link {
            color: var(--accent);
            text-decoration: none;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: #22D3EE;
        }

        .error-alert {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #FCA5A5;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
            color: white;
            border: none;
            padding: 14px;
            font-size: 1rem;
            font-weight: 500;
            border-radius: 12px;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .register-prompt {
            text-align: center;
            margin-top: 25px;
            font-size: 0.85rem;
            color: #94A3B8;
        }

        .register-link {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }

        .register-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo"><img src="../assets/logo.png" alt="Trio Drive Car Services" style="height: 75px; object-fit: contain;"></div>
            <h2 style="margin-top: 10px;">Trio Drive</h2>
            <p class="subtitle">Access your vehicle management platform</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error-alert">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <div class="type-tabs">
            <button type="button" class="tab-btn active" onclick="setLoginType('customer')">Customer</button>
            <button type="button" class="tab-btn" onclick="setLoginType('employee')">Staff Portal</button>
        </div>

        <form method="POST">
            <input type="hidden" name="login_type" id="login_type" value="customer">
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                </div>
            </div>

            <div class="form-options">
                <label style="display: flex; align-items: center; gap: 8px; color: #94A3B8; text-transform: none; font-size: 0.85rem; font-weight: normal; cursor: pointer;">
                    <input type="checkbox" style="accent-color: var(--accent);"> Remember me
                </label>
                <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
            </div>

            <button type="submit" class="btn-submit">
                Sign In <i class="fa-solid fa-arrow-right-to-bracket" style="margin-left: 6px;"></i>
            </button>
        </form>

        <div class="register-prompt" id="register_prompt">
            Don't have an account? <a href="register.php" class="register-link">Register here</a>
        </div>
    </div>

    <script>
        function setLoginType(type) {
            document.getElementById('login_type').value = type;
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            
            if (type === 'customer') {
                buttons[0].classList.add('active');
                document.getElementById('register_prompt').style.display = 'block';
            } else {
                buttons[1].classList.add('active');
                document.getElementById('register_prompt').style.display = 'none';
            }
        }
    </script>
</body>
</html>
