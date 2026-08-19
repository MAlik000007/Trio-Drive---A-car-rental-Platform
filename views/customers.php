<?php
// views/customers.php
// Customer Relationship Management View

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Staff only access
restrictTo(['Admin', 'Employee']);

$user_type = $_SESSION['user_type'];
$user_role = $_SESSION['user_role'] ?? '';
$db = getDBConnection();

$error = "";
$success = "";

// ----------------------------------------------------
// PROCESS ACTIONS (Add, Edit, Delete)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    // Add / Edit Customer
    if ($action === 'add' || $action === 'edit') {
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $cnic = sanitize($_POST['cnic'] ?? '');
        $license = sanitize($_POST['driving_license'] ?? '');
        $lic_expiry = sanitize($_POST['license_expiry'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        
        if (empty($first_name) || empty($last_name) || empty($cnic) || empty($license) || empty($lic_expiry) || empty($phone) || empty($email)) {
            $error = "Please fill in all required fields.";
        } else {
            try {
                if ($action === 'add') {
                    $password = $_POST['password'] ?? 'customer123';
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    
                    // Call Stored Procedure RegisterCustomer
                    $stmt = $db->prepare("CALL RegisterCustomer(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $first_name, $last_name, $cnic, $license, $lic_expiry,
                        $phone, $email, $hashed_password, $address, $city
                    ]);
                    $success = "Customer registered successfully!";
                    logActivity("Customer Registered", "Added customer $first_name $last_name ($email)");
                } else {
                    $cust_id = intval($_POST['customer_id'] ?? 0);
                    $stmt = $db->prepare("
                        UPDATE Customers 
                        SET FirstName = ?, LastName = ?, CNIC = ?, DrivingLicense = ?, LicenseExpiry = ?, Phone = ?, Email = ?, Address = ?, City = ?
                        WHERE CustomerID = ?
                    ");
                    $stmt->execute([
                        $first_name, $last_name, $cnic, $license, $lic_expiry,
                        $phone, $email, $address, $city, $cust_id
                    ]);
                    $success = "Customer details updated!";
                    logActivity("Customer Updated", "Updated customer ID $cust_id");
                }
            } catch (PDOException $e) {
                $error = "Failed to save customer details. CNIC, driving license, or email might already be in use.";
            }
        }
    }
}

// Delete Customer (Admin Only)
if (isset($_GET['delete']) && $user_role === 'Admin') {
    $del_id = intval($_GET['delete']);
    try {
        // Check if customer has bookings
        $check_stmt = $db->prepare("SELECT COUNT(*) FROM Bookings WHERE CustomerID = ?");
        $check_stmt->execute([$del_id]);
        if ($check_stmt->fetchColumn() > 0) {
            $error = "Cannot delete customer. Active or past booking logs are linked to this profile.";
        } else {
            $stmt = $db->prepare("DELETE FROM Customers WHERE CustomerID = ?");
            $stmt->execute([$del_id]);
            $success = "Customer deleted successfully.";
            logActivity("Delete Customer", "Deleted customer ID $del_id");
        }
    } catch (PDOException $e) {
        $error = "Error deleting customer: " . $e->getMessage();
    }
}

// Fetch all customers
$customers = [];
try {
    $customers = $db->query("SELECT * FROM Customers ORDER BY CreatedAt DESC")->fetchAll();
} catch (PDOException $e) {}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">
            <h2>Customer Relationship Directory</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                Manage profiles, validate driving licenses, and view customer booking logs.
            </p>
        </div>
        <div class="topbar-actions">
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fa-solid fa-user-plus"></i> Add Customer
            </button>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= $error ?></div></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div><?= $success ?></div></div>
    <?php endif; ?>

    <!-- CUSTOMERS DATATABLE -->
    <section class="glass-card" data-aos="fade-up">
        <table class="datatable" style="width: 100%;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>CNIC</th>
                    <th>License Info</th>
                    <th>Contact</th>
                    <th>Location</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $cust): ?>
                    <?php 
                        $expiry_time = strtotime($cust['LicenseExpiry']);
                        $is_expired = ($expiry_time < time());
                        $expiring_soon = (!$is_expired && $expiry_time <= strtotime('+30 days'));
                    ?>
                    <tr>
                        <td>#<?= $cust['CustomerID'] ?></td>
                        <td><strong><?= htmlspecialchars($cust['FirstName'] . ' ' . $cust['LastName']) ?></strong></td>
                        <td><?= htmlspecialchars($cust['CNIC']) ?></td>
                        <td>
                            <div>#<?= htmlspecialchars($cust['DrivingLicense']) ?></div>
                            <small>
                                Expiry: 
                                <?php if ($is_expired): ?>
                                    <span class="badge badge-insurance-exp" style="font-size: 0.7rem; padding: 2px 6px;">Expired</span>
                                <?php elseif ($expiring_soon): ?>
                                    <span class="badge badge-pending" style="font-size: 0.7rem; padding: 2px 6px;">Expiring Soon</span>
                                <?php else: ?>
                                    <span style="color: var(--success);"><?= $cust['LicenseExpiry'] ?></span>
                                <?php endif; ?>
                            </small>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($cust['Phone']) ?></div>
                            <small class="text-secondary"><?= htmlspecialchars($cust['Email']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($cust['City']) ?></td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button class="btn btn-secondary btn-sm" onclick="viewHistory(<?= $cust['CustomerID'] ?>, '<?= htmlspecialchars($cust['FirstName'] . ' ' . $cust['LastName']) ?>')" title="Rental History">
                                    <i class="fa-solid fa-history"></i>
                                </button>
                                <button class="btn btn-primary btn-sm" onclick="openEditModal(<?= htmlspecialchars(json_encode($cust)) ?>)" title="Edit Profile">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <?php if ($user_role === 'Admin'): ?>
                                    <button class="btn btn-danger btn-sm" onclick="confirmDeletion('customers.php?delete=<?= $cust['CustomerID'] ?>', '<?= htmlspecialchars($cust['FirstName'] . ' ' . $cust['LastName']) ?>')" title="Delete Customer">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- MODAL: ADD/EDIT CUSTOMER -->
    <div id="customerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Register New Customer</h3>
                <button class="modal-close" onclick="closeModal('customerModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="customer_id" id="customer_id" value="0">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" name="first_name" id="first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" name="last_name" id="last_name" class="form-control" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="cnic">CNIC / ID Card *</label>
                        <input type="text" name="cnic" id="cnic" class="form-control" placeholder="37405-1234567-1" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="text" name="phone" id="phone" class="form-control" placeholder="+923001234567" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="driving_license">Driving License # *</label>
                        <input type="text" name="driving_license" id="driving_license" class="form-control" placeholder="DL-ISB-88910" required>
                    </div>
                    <div class="form-group">
                        <label for="license_expiry">License Expiry Date *</label>
                        <input type="date" name="license_expiry" id="license_expiry" class="form-control" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    <div class="form-group" id="passwordGroup">
                        <label for="password">Password (Optional - default is customer123)</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="customer123">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" name="city" id="city" class="form-control" placeholder="Islamabad">
                    </div>
                    <div class="form-group">
                        <label for="address">Street Address</label>
                        <input type="text" name="address" id="address" class="form-control" placeholder="House 123, Block 2">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('customerModal')">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save Customer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: RENTAL HISTORY -->
    <div id="historyModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h3 class="modal-title">Rental Logs: <span id="historyCustomerName"></span></h3>
                <button class="modal-close" onclick="closeModal('historyModal')">&times;</button>
            </div>
            <div id="historyContent" style="max-height: 400px; overflow-y: auto; margin-top: 15px;">
                <!-- Dynamically loaded by JS -->
                <p style="text-align: center; color: var(--text-secondary);">Querying rental logs...</p>
            </div>
            <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('historyModal')">Close</button>
            </div>
        </div>
    </div>
</main>

<script>
    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Register New Customer';
        document.getElementById('formAction').value = 'add';
        document.getElementById('customer_id').value = '0';
        document.getElementById('first_name').value = '';
        document.getElementById('last_name').value = '';
        document.getElementById('cnic').value = '';
        document.getElementById('driving_license').value = '';
        document.getElementById('license_expiry').value = '';
        document.getElementById('phone').value = '';
        document.getElementById('email').value = '';
        document.getElementById('passwordGroup').style.display = 'block';
        document.getElementById('city').value = '';
        document.getElementById('address').value = '';
        openModal('customerModal');
    }

    function openEditModal(cust) {
        document.getElementById('modalTitle').innerText = 'Edit Customer Details';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('customer_id').value = cust.CustomerID;
        document.getElementById('first_name').value = cust.FirstName;
        document.getElementById('last_name').value = cust.LastName;
        document.getElementById('cnic').value = cust.CNIC;
        document.getElementById('driving_license').value = cust.DrivingLicense;
        document.getElementById('license_expiry').value = cust.LicenseExpiry;
        document.getElementById('phone').value = cust.Phone;
        document.getElementById('email').value = cust.Email;
        document.getElementById('passwordGroup').style.display = 'none';
        document.getElementById('city').value = cust.City;
        document.getElementById('address').value = cust.Address;
        openModal('customerModal');
    }

    function viewHistory(customerId, customerName) {
        document.getElementById('historyCustomerName').innerText = customerName;
        document.getElementById('historyContent').innerHTML = '<p style="text-align: center; color: var(--text-secondary);">Querying rental logs...</p>';
        openModal('historyModal');
        
        // Fetch via AJAX query on view_customer_rental_history
        $.ajax({
            url: '../api/charts-data.php', // reuse or fetch details directly
            method: 'GET',
            success: function() {
                // To keep it encapsulated, fetch directly via a mini query
                $.post('customers.php', { fetch_history: 1, customer_id: customerId }, function(response) {
                    document.getElementById('historyContent').innerHTML = response;
                });
            }
        });
    }
</script>

<?php 
// Mini backend handler for history AJAX request
if (isset($_POST['fetch_history'])) {
    ob_clean();
    $cust_id = intval($_POST['customer_id']);
    try {
        $stmt_h = $db->prepare("
            SELECT * FROM view_customer_rental_history 
            WHERE CustomerID = ? 
            ORDER BY BookingID DESC
        ");
        $stmt_h->execute([$cust_id]);
        $history = $stmt_h->fetchAll();
        
        if (empty($history)) {
            echo '<p style="text-align: center; color: var(--text-secondary); padding: 20px;">No rental records found for this customer.</p>';
        } else {
            echo '<table class="table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; background: rgba(37, 99, 235, 0.05); border-bottom: 2px solid var(--border-color);">
                        <th style="padding: 10px;">Booking ID</th>
                        <th style="padding: 10px;">Vehicle</th>
                        <th style="padding: 10px;">Period</th>
                        <th style="padding: 10px;">Total Cost</th>
                        <th style="padding: 10px;">Status</th>
                    </tr>
                </thead>
                <tbody>';
            foreach ($history as $row) {
                $status_class = strtolower($row['BookingStatus']);
                $ret_date = $row['ActualReturnDate'] ?? 'Not Returned Yet';
                echo '<tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 10px;">#' . $row['BookingID'] . '</td>
                    <td style="padding: 10px;">' . htmlspecialchars($row['Brand'] . ' ' . $row['Model'] . ' (' . $row['RegistrationNumber'] . ')') . '</td>
                    <td style="padding: 10px;">
                        <div>Pickup: ' . $row['PickupDate'] . '</div>
                        <div style="font-size: 0.75rem; color: var(--text-secondary);">Return: ' . $row['ReturnDate'] . '</div>
                        <div style="font-size: 0.75rem; color: var(--text-secondary);">Returned: ' . $ret_date . '</div>
                    </td>
                    <td style="padding: 10px;">' . formatCurrency($row['TotalAmount']) . '</td>
                    <td style="padding: 10px;"><span class="badge badge-' . $status_class . '">' . $row['BookingStatus'] . '</span></td>
                </tr>';
            }
            echo '</tbody></table>';
        }
    } catch (PDOException $e) {
        echo 'Error fetching logs: ' . $e->getMessage();
    }
    exit;
}
?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
