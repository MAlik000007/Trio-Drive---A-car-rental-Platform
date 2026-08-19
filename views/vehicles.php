<?php
// views/vehicles.php
// Vehicle Fleet Management and View Catalog

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!isLoggedIn()) {
    header("Location: ../authentication/login.php");
    exit;
}

$user_type = $_SESSION['user_type'];
$user_role = $_SESSION['user_role'] ?? '';
$db = getDBConnection();

$error = "";
$success = "";

// Ensure upload directory exists
$upload_dir = __DIR__ . '/../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Ensure default image exists in uploads/
$default_img_source = __DIR__ . '/../assets/images/default_car.png';
// Create default image placeholder if not exists
if (!file_exists($upload_dir . 'default_car.png')) {
    if (file_exists($default_img_source)) {
        copy($default_img_source, $upload_dir . 'default_car.png');
    } else {
        // Create an empty dummy file or mock text image
        file_put_contents($upload_dir . 'default_car.png', '');
    }
}

// ----------------------------------------------------
// PROCESS ACTIONS (Add, Edit, Delete, Update Mileage)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_type === 'employee') {
    $action = sanitize($_POST['action'] ?? '');
    
    // Add Vehicle
    if ($action === 'add') {
        $reg_num = sanitize($_POST['registration_number'] ?? '');
        $brand = sanitize($_POST['brand'] ?? '');
        $model = sanitize($_POST['model'] ?? '');
        $year = intval($_POST['year'] ?? 0);
        $color = sanitize($_POST['color'] ?? '');
        $fuel = sanitize($_POST['fuel_type'] ?? '');
        $trans = sanitize($_POST['transmission'] ?? '');
        $cat = sanitize($_POST['category'] ?? '');
        $seats = intval($_POST['seats'] ?? 5);
        $rate = floatval($_POST['daily_rate'] ?? 0.00);
        $mileage = intval($_POST['mileage'] ?? 0);
        $branch_id = intval($_POST['branch_id'] ?? 0);
        $insurance_id = !empty($_POST['insurance_id']) ? intval($_POST['insurance_id']) : null;
        
        // Handle file upload
        $image_name = 'default_car.png';
        if (isset($_FILES['vehicle_image']) && $_FILES['vehicle_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['vehicle_image']['tmp_name'];
            $file_orig_name = $_FILES['vehicle_image']['name'];
            $file_ext = strtolower(pathinfo($file_orig_name, PATHINFO_EXTENSION));
            
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($file_ext, $allowed_exts)) {
                $image_name = 'car_' . time() . '_' . rand(100,999) . '.' . $file_ext;
                move_uploaded_file($file_tmp, $upload_dir . $image_name);
            }
        }
        
        if (empty($reg_num) || empty($brand) || empty($model) || $year < 1886 || $rate <= 0 || $branch_id <= 0) {
            $error = "Please fill in all required fields with valid values.";
        } else {
            try {
                // Call Stored Procedure AddVehicle
                $stmt = $db->prepare("CALL AddVehicle(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $reg_num, $brand, $model, $year, $color, $fuel, $trans, $cat, $seats, $rate, $mileage, $insurance_id, $branch_id, $image_name
                ]);
                $success = "Vehicle added successfully!";
                logActivity("Add Vehicle", "Added vehicle $brand $model ($reg_num)");
            } catch (PDOException $e) {
                $error = "Failed to add vehicle: Registration number may already exist. Details: " . $e->getMessage();
            }
        }
    }
    
    // Update Mileage (Which triggers auto-maintenance if increment >= 10k since last completed service)
    if ($action === 'update_mileage') {
        $vehicle_id = intval($_POST['vehicle_id'] ?? 0);
        $new_mileage = intval($_POST['mileage'] ?? 0);
        
        if ($vehicle_id <= 0 || $new_mileage < 0) {
            $error = "Invalid mileage value.";
        } else {
            try {
                // Check if new mileage is greater than or equal to current mileage
                $stmt_curr = $db->prepare("SELECT CurrentMileage, Brand, Model FROM Vehicles WHERE VehicleID = ?");
                $stmt_curr->execute([$vehicle_id]);
                $veh = $stmt_curr->fetch();
                
                if ($veh && $new_mileage < $veh['CurrentMileage']) {
                    $error = "New mileage cannot be less than current mileage (" . $veh['CurrentMileage'] . " km).";
                } else {
                    $stmt_up = $db->prepare("UPDATE Vehicles SET CurrentMileage = ? WHERE VehicleID = ?");
                    $stmt_up->execute([$new_mileage, $vehicle_id]);
                    $success = "Vehicle mileage updated! Auto-maintenance trigger checked.";
                    logActivity("Update Mileage", "Updated mileage for vehicle ID $vehicle_id to $new_mileage km");
                }
            } catch (PDOException $e) {
                $error = "Failed to update mileage: " . $e->getMessage();
            }
        }
    }
}

// Delete Vehicle (Admin Only)
if (isset($_GET['delete']) && $user_type === 'employee' && $user_role === 'Admin') {
    $del_id = intval($_GET['delete']);
    try {
        // Check if vehicle has bookings linked to it first
        $stmt_check = $db->prepare("SELECT COUNT(*) FROM Bookings WHERE VehicleID = ?");
        $stmt_check->execute([$del_id]);
        if ($stmt_check->fetchColumn() > 0) {
            $error = "Cannot delete vehicle. It has active or past booking logs associated with it.";
        } else {
            $stmt = $db->prepare("DELETE FROM Vehicles WHERE VehicleID = ?");
            $stmt->execute([$del_id]);
            $success = "Vehicle deleted successfully.";
            logActivity("Delete Vehicle", "Deleted vehicle ID $del_id");
        }
    } catch (PDOException $e) {
        $error = "Error deleting vehicle: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// FETCH FLEET RECORDS
// ----------------------------------------------------
$vehicles = [];
try {
    $q = "SELECT v.*, b.BranchName, i.PolicyNumber, i.Provider 
          FROM Vehicles v
          LEFT JOIN Branches b ON v.BranchID = b.BranchID
          LEFT JOIN Insurance i ON v.InsuranceID = i.InsuranceID";
    $vehicles = $db->query($q)->fetchAll();
} catch (PDOException $e) {}

// Fetch branches and insurance policies for dropdown selectors
$branches = [];
$insurances = [];
if ($user_type === 'employee') {
    try {
        $branches = $db->query("SELECT BranchID, BranchName, City FROM Branches")->fetchAll();
        $insurances = $db->query("SELECT InsuranceID, Provider, PolicyNumber FROM Insurance WHERE Status = 'Active'")->fetchAll();
    } catch (PDOException $e) {}
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">
            <h2>Vehicle Fleet Catalog</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                <?= $user_type === 'employee' ? 'Manage fleet inventory, log mileages, and configure policies.' : 'Browse our premium fleet and reserve your ride.' ?>
            </p>
        </div>
        <div class="topbar-actions">
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            <?php if ($user_type === 'employee'): ?>
                <button class="btn btn-primary" onclick="openModal('addVehicleModal')">
                    <i class="fa-solid fa-plus"></i> Add Vehicle
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= $error ?></div></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div><?= $success ?></div></div>
    <?php endif; ?>

    <?php if ($user_type === 'employee'): ?>
        <!-- STAFF VIEW TABLE -->
        <section class="glass-card" data-aos="fade-up">
            <table class="datatable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Reg #</th>
                        <th>Brand & Model</th>
                        <th>Category</th>
                        <th>Daily Rate</th>
                        <th>Mileage</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicles as $veh): ?>
                        <tr>
                            <td>
                                <img src="../uploads/<?= htmlspecialchars($veh['Image'] ?? 'default_car.png') ?>" alt="Car img" style="width: 60px; height: 40px; object-fit: cover; border-radius: 6px;">
                            </td>
                            <td><strong><?= htmlspecialchars($veh['RegistrationNumber']) ?></strong></td>
                            <td><?= htmlspecialchars($veh['Brand'] . ' ' . $veh['Model']) ?> (<?= $veh['Year'] ?>)</td>
                            <td><?= htmlspecialchars($veh['Category']) ?></td>
                            <td><?= formatCurrency($veh['DailyRentalRate']) ?></td>
                            <td><?= number_format($veh['CurrentMileage']) ?> km</td>
                            <td><?= htmlspecialchars($veh['BranchName'] ?? 'No Branch') ?></td>
                            <td>
                                <span class="badge badge-<?= strtolower(str_replace(' ', '-', $veh['Status'])) ?>"><?= $veh['Status'] ?></span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn btn-secondary btn-sm" onclick="openMileageModal(<?= $veh['VehicleID'] ?>, <?= $veh['CurrentMileage'] ?>)" title="Update Mileage">
                                        <i class="fa-solid fa-gauge"></i>
                                    </button>
                                    
                                    <?php if ($user_role === 'Admin'): ?>
                                        <button class="btn btn-danger btn-sm" onclick="confirmDeletion('vehicles.php?delete=<?= $veh['VehicleID'] ?>', '<?= htmlspecialchars($veh['Brand'] . ' ' . $veh['Model']) ?>')" title="Delete Vehicle">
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
        
    <?php else: ?>
        <!-- CUSTOMER VIEW GRID -->
        <section class="vehicle-grid" data-aos="fade-up">
            <?php foreach ($vehicles as $veh): ?>
                <div class="vehicle-card">
                    <div class="vehicle-img">
                        <img src="../uploads/<?= htmlspecialchars($veh['Image'] ?? 'default_car.png') ?>" alt="<?= htmlspecialchars($veh['Brand'] . ' ' . $veh['Model']) ?>">
                        <span class="badge badge-<?= strtolower(str_replace(' ', '-', $veh['Status'])) ?> vehicle-badge"><?= $veh['Status'] ?></span>
                    </div>
                    <div class="vehicle-details">
                        <div class="vehicle-name"><?= htmlspecialchars($veh['Brand'] . ' ' . $veh['Model']) ?></div>
                        <div class="vehicle-specs">
                            <span><i class="fa-solid fa-chair"></i> <?= $veh['Seats'] ?> Seats</span>
                            <span><i class="fa-solid fa-gas-pump"></i> <?= $veh['FuelType'] ?></span>
                            <span><i class="fa-solid fa-gear"></i> <?= $veh['Transmission'] ?></span>
                        </div>
                        <div style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 15px;">
                            <i class="fa-solid fa-location-dot"></i> Branch: <?= htmlspecialchars($veh['BranchName']) ?>
                        </div>
                        <div class="vehicle-price">
                            <?= formatCurrency($veh['DailyRentalRate']) ?> <span style="font-size: 0.8rem; color: var(--text-secondary); font-weight: normal;">/ day</span>
                        </div>
                        <div class="vehicle-actions">
                            <?php if ($veh['Status'] === 'Available'): ?>
                                <a href="bookings.php?vehicle_id=<?= $veh['VehicleID'] ?>" class="btn btn-gradient">Book Now</a>
                            <?php else: ?>
                                <button class="btn btn-secondary" disabled>Unavailable</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <!-- MODAL: ADD VEHICLE -->
    <div id="addVehicleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add New Vehicle</h3>
                <button class="modal-close" onclick="closeModal('addVehicleModal')">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="registration_number">Registration Number *</label>
                        <input type="text" name="registration_number" id="registration_number" class="form-control" placeholder="ICT-LE-402" required>
                    </div>
                    <div class="form-group">
                        <label for="brand">Brand *</label>
                        <input type="text" name="brand" id="brand" class="form-control" placeholder="Honda" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="model">Model *</label>
                        <input type="text" name="model" id="model" class="form-control" placeholder="Civic" required>
                    </div>
                    <div class="form-group">
                        <label for="year">Year *</label>
                        <input type="number" name="year" id="year" class="form-control" placeholder="2023" min="1886" max="<?= date('Y') + 1 ?>" required>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label for="color">Color</label>
                        <input type="text" name="color" id="color" class="form-control" placeholder="Black">
                    </div>
                    <div class="form-group">
                        <label for="seats">Seats</label>
                        <input type="number" name="seats" id="seats" class="form-control" value="5" min="1">
                    </div>
                    <div class="form-group">
                        <label for="mileage">Mileage (km)</label>
                        <input type="number" name="mileage" id="mileage" class="form-control" value="0" min="0">
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label for="fuel_type">Fuel Type</label>
                        <select name="fuel_type" id="fuel_type" class="form-control">
                            <option value="Petrol">Petrol</option>
                            <option value="Diesel">Diesel</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="Electric">Electric</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="transmission">Transmission</label>
                        <select name="transmission" id="transmission" class="form-control">
                            <option value="Automatic">Automatic</option>
                            <option value="Manual">Manual</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select name="category" id="category" class="form-control">
                            <option value="Sedan">Sedan</option>
                            <option value="SUV">SUV</option>
                            <option value="Hatchback">Hatchback</option>
                            <option value="Luxury">Luxury</option>
                            <option value="Van">Van</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="daily_rate">Daily Rental Rate (Rs.) *</label>
                        <input type="number" name="daily_rate" id="daily_rate" class="form-control" placeholder="8500" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="branch_id">Branch Office *</label>
                        <select name="branch_id" id="branch_id" class="form-control" required>
                            <option value="">Select Branch</option>
                            <?php foreach ($branches as $br): ?>
                                <option value="<?= $br['BranchID'] ?>"><?= htmlspecialchars($br['BranchName']) ?> (<?= htmlspecialchars($br['City']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="insurance_id">Insurance Policy</label>
                        <select name="insurance_id" id="insurance_id" class="form-control">
                            <option value="">No Active Insurance</option>
                            <?php foreach ($insurances as $ins): ?>
                                <option value="<?= $ins['InsuranceID'] ?>"><?= htmlspecialchars($ins['Provider']) ?> - <?= htmlspecialchars($ins['PolicyNumber']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="vehicle_image">Vehicle Image</label>
                        <input type="file" name="vehicle_image" id="vehicle_image" class="form-control">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addVehicleModal')">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save Vehicle</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: UPDATE MILEAGE -->
    <div id="mileageModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h3 class="modal-title">Log Mileage</h3>
                <button class="modal-close" onclick="closeModal('mileageModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_mileage">
                <input type="hidden" name="vehicle_id" id="mileage_vehicle_id" value="0">
                
                <div class="form-group">
                    <label for="mileage_input">Current Mileage (km)</label>
                    <input type="number" name="mileage" id="mileage_input" class="form-control" min="0" required>
                    <small style="color: var(--text-secondary); font-size:0.75rem; margin-top:5px; display:block;">
                        Increasing by 10,000+ km since the last service triggers an automatic scheduled maintenance record.
                    </small>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('mileageModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    function openMileageModal(vehicleId, currentMileage) {
        document.getElementById('mileage_vehicle_id').value = vehicleId;
        document.getElementById('mileage_input').value = currentMileage;
        document.getElementById('mileage_input').min = currentMileage;
        openModal('mileageModal');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
