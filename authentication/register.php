<?php
// authentication/register.php
// Customer Registration View calling Stored Procedure RegisterCustomer

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (isLoggedIn()) {
    header("Location: ../views/dashboard.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $cnic = sanitize($_POST['cnic'] ?? '');
    $license = sanitize($_POST['license'] ?? '');
    $license_expiry = sanitize($_POST['license_expiry'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    
    if (empty($first_name) || empty($last_name) || empty($cnic) || empty($license) || empty($license_expiry) || empty($phone) || empty($email) || empty($password) || empty($address) || empty($city)) {
        $error = "Please fill in all fields.";
    } elseif (strtotime($license_expiry) < time()) {
        $error = "Registration Denied: Driving license has already expired.";
    } else {
        try {
            $db = getDBConnection();
            
            // Check if email already exists
            $check_email = $db->prepare("SELECT 1 FROM Customers WHERE Email = ? UNION SELECT 1 FROM Employees WHERE Email = ?");
            $check_email->execute([$email, $email]);
            if ($check_email->fetch()) {
                $error = "This email address is already registered.";
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                // Call Stored Procedure
                $stmt = $db->prepare("CALL RegisterCustomer(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $first_name, $last_name, $cnic, $license, $license_expiry,
                    $phone, $email, $hashed_password, $address, $city
                ]);
                
                $success = "Registration successful! You can now log in.";
                logActivity("Registration", "New customer registered: $email");
            }
        } catch (PDOException $e) {
            $error = "Registration failed. CNIC, driving license, or email might already be in use.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Trio Drive Car Services</title>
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
            padding: 40px 20px;
            color: #E2E8F0;
        }

        .register-container {
            background: rgba(30, 41, 59, 0.65);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 40px;
            border-radius: 24px;
            width: 100%;
            max-width: 700px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
            animation: slideUp 0.8s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .register-header {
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

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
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

        .form-control {
            width: 100%;
            padding: 12px 16px;
            background: rgba(15, 23, 42, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            color: #FFF;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(6, 182, 212, 0.15);
        }

        .alerts {
            margin-bottom: 20px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #FCA5A5;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            border: 1px solid rgba(34, 197, 94, 0.2);
            color: #4ADE80;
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

        .login-prompt {
            text-align: center;
            margin-top: 25px;
            font-size: 0.85rem;
            color: #94A3B8;
        }

        .login-link {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }

        .login-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <div class="logo"><img src="../assets/logo.png" alt="Trio Drive Car Services" style="height: 65px; object-fit: contain;"></div>
            <h2 style="margin-top: 10px;">Create An Account</h2>
            <p class="subtitle">Join Trio Drive fleet and book vehicles online</p>
        </div>

        <div class="alerts">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <div><?= htmlspecialchars($success) ?></div>
                </div>
            <?php endif; ?>
        </div>

        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" name="first_name" id="first_name" class="form-control" placeholder="John" required value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Doe" required value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="cnic">CNIC / ID Card Number</label>
                    <input type="text" name="cnic" id="cnic" class="form-control" placeholder="37405-1234567-1" required value="<?= htmlspecialchars($_POST['cnic'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="+923001234567" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="license">Driving License #</label>
                    <input type="text" name="license" id="license" class="form-control" placeholder="DL-ISB-88910" required value="<?= htmlspecialchars($_POST['license'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="license_expiry">License Expiry Date</label>
                    <input type="date" name="license_expiry" id="license_expiry" class="form-control" required value="<?= htmlspecialchars($_POST['license_expiry'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="john.doe@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" name="city" id="city" class="form-control" placeholder="Islamabad" required value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="address">Full Address</label>
                    <input type="text" name="address" id="address" class="form-control" placeholder="House 123, Street 5" required value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
                </div>
            </div>

            <button type="submit" class="btn-submit">
                Register Customer Account <i class="fa-solid fa-user-plus" style="margin-left: 6px;"></i>
            </button>
        </form>

        <div class="login-prompt">
            Already have an account? <a href="login.php" class="login-link">Sign In here</a>
        </div>
    </div>
</body>
</html>
