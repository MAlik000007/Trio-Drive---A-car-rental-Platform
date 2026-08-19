<?php
// views/branches.php
// Branch Office Management View

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Restricted to staff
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
    
    // Add / Edit Branch
    if ($action === 'add' || $action === 'edit') {
        $name = sanitize($_POST['branch_name'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        
        if (empty($name) || empty($address) || empty($city) || empty($phone)) {
            $error = "Please fill in all fields.";
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $db->prepare("INSERT INTO Branches (BranchName, Address, City, Phone) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $address, $city, $phone]);
                    $success = "Branch added successfully!";
                    logActivity("Add Branch", "Added branch: $name in $city");
                } else {
                    $branch_id = intval($_POST['branch_id'] ?? 0);
                    $stmt = $db->prepare("UPDATE Branches SET BranchName = ?, Address = ?, City = ?, Phone = ? WHERE BranchID = ?");
                    $stmt->execute([$name, $address, $city, $phone, $branch_id]);
                    $success = "Branch details updated!";
                    logActivity("Update Branch", "Updated branch ID $branch_id");
                }
            } catch (PDOException $e) {
                $error = "Failed to save branch: Branch name must be unique. Details: " . $e->getMessage();
            }
        }
    }
}

// Delete Branch (Admin Only)
if (isset($_GET['delete']) && $user_role === 'Admin') {
    $del_id = intval($_GET['delete']);
    try {
        // Check if branch has vehicles or employees
        $check_v = $db->prepare("SELECT COUNT(*) FROM Vehicles WHERE BranchID = ?");
        $check_v->execute([$del_id]);
        
        $check_e = $db->prepare("SELECT COUNT(*) FROM Employees WHERE BranchID = ?");
        $check_e->execute([$del_id]);
        
        if ($check_v->fetchColumn() > 0 || $check_e->fetchColumn() > 0) {
            $error = "Cannot delete branch. It has active vehicles or employees assigned to it.";
        } else {
            $stmt = $db->prepare("DELETE FROM Branches WHERE BranchID = ?");
            $stmt->execute([$del_id]);
            $success = "Branch deleted successfully.";
            logActivity("Delete Branch", "Deleted branch ID $del_id");
        }
    } catch (PDOException $e) {
        $error = "Error deleting branch: " . $e->getMessage();
    }
}

// Fetch all branches
$branches = [];
try {
    $branches = $db->query("
        SELECT b.*, 
               (SELECT COUNT(*) FROM Vehicles v WHERE v.BranchID = b.BranchID) AS VehiclesCount,
               (SELECT COUNT(*) FROM Employees e WHERE e.BranchID = b.BranchID) AS EmployeesCount
        FROM Branches b
        ORDER BY b.CreatedAt DESC
    ")->fetchAll();
} catch (PDOException $e) {}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">
            <h2>Rental Branch Offices</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                Configure operational outlets, contact lines, and view fleet/staff densities.
            </p>
        </div>
        <div class="topbar-actions">
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fa-solid fa-square-plus"></i> Add Branch
            </button>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= $error ?></div></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div><?= $success ?></div></div>
    <?php endif; ?>

    <!-- BRANCHES LIST -->
    <section class="glass-card" data-aos="fade-up">
        <table class="datatable" style="width: 100%;">
            <thead>
                <tr>
                    <th>Branch ID</th>
                    <th>Branch Name</th>
                    <th>Full Address</th>
                    <th>City</th>
                    <th>Phone</th>
                    <th>Fleet Size</th>
                    <th>Staff count</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($branches as $br): ?>
                    <tr>
                        <td>#<?= $br['BranchID'] ?></td>
                        <td><strong><?= htmlspecialchars($br['BranchName']) ?></strong></td>
                        <td><?= htmlspecialchars($br['Address']) ?></td>
                        <td><?= htmlspecialchars($br['City']) ?></td>
                        <td><?= htmlspecialchars($br['Phone']) ?></td>
                        <td><span class="badge badge-booked"><?= $br['VehiclesCount'] ?> Vehicles</span></td>
                        <td><span class="badge badge-active"><?= $br['EmployeesCount'] ?> Employees</span></td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button class="btn btn-primary btn-sm" onclick="openEditModal(<?= htmlspecialchars(json_encode($br)) ?>)" title="Edit Details">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <?php if ($user_role === 'Admin'): ?>
                                    <button class="btn btn-danger btn-sm" onclick="confirmDeletion('branches.php?delete=<?= $br['BranchID'] ?>', '<?= htmlspecialchars($br['BranchName']) ?>')" title="Delete Branch">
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

    <!-- MODAL: ADD/EDIT BRANCH -->
    <div id="branchModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Add Outlet Branch</h3>
                <button class="modal-close" onclick="closeModal('branchModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="branch_id" id="branch_id" value="0">
                
                <div class="form-group">
                    <label for="branch_name">Branch Title *</label>
                    <input type="text" name="branch_name" id="branch_name" class="form-control" placeholder="Downtown Main Hub" required>
                </div>

                <div class="form-group">
                    <label for="address">Street Address *</label>
                    <input type="text" name="address" id="address" class="form-control" placeholder="124 Blue Area, Jinnah Avenue" required>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="city">City *</label>
                        <input type="text" name="city" id="city" class="form-control" placeholder="Islamabad" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Line *</label>
                        <input type="text" name="phone" id="phone" class="form-control" placeholder="+9251111222" required>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('branchModal')">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save Outlet</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Add Outlet Branch';
        document.getElementById('formAction').value = 'add';
        document.getElementById('branch_id').value = '0';
        document.getElementById('branch_name').value = '';
        document.getElementById('address').value = '';
        document.getElementById('city').value = '';
        document.getElementById('phone').value = '';
        openModal('branchModal');
    }

    function openEditModal(br) {
        document.getElementById('modalTitle').innerText = 'Edit Outlet Details';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('branch_id').value = br.BranchID;
        document.getElementById('branch_name').value = br.BranchName;
        document.getElementById('address').value = br.Address;
        document.getElementById('city').value = br.City;
        document.getElementById('phone').value = br.Phone;
        openModal('branchModal');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
