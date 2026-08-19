<?php
// views/maintenance.php
// Maintenance logger, schedule wizard, and history logs

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Restrict to Employees
restrictTo(['Admin', 'Employee']);

$user_type = $_SESSION['user_type'];
$user_role = $_SESSION['user_role'] ?? '';
$db = getDBConnection();

$error = "";
$success = "";

// ----------------------------------------------------
// PROCESS ACTIONS (Schedule, Complete, Delete)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    // ACTION: Schedule Maintenance
    if ($action === 'schedule') {
        $vehicle_id = intval($_POST['vehicle_id'] ?? 0);
        $maint_date = sanitize($_POST['maintenance_date'] ?? '');
        $type = sanitize($_POST['maintenance_type'] ?? '');
        $cost = floatval($_POST['cost'] ?? 0.00);
        $remarks = sanitize($_POST['remarks'] ?? '');
        
        if ($vehicle_id <= 0 || empty($maint_date) || empty($type)) {
            $error = "Scheduling Denied: Please fill in all required fields.";
        } else {
            try {
                // Call Stored Procedure ScheduleMaintenance
                $stmt = $db->prepare("CALL ScheduleMaintenance(?, ?, ?, ?, ?)");
                $stmt->execute([$vehicle_id, $maint_date, $type, $cost, $remarks]);
                
                $success = "Maintenance scheduled! Vehicle status updated to 'Maintenance'.";
                logActivity("Schedule Maintenance", "Scheduled service for vehicle ID $vehicle_id");
            } catch (PDOException $e) {
                $error = "Failed to schedule maintenance: " . $e->getMessage();
            }
        }
    }
    
    // ACTION: Complete Maintenance
    if ($action === 'complete') {
        $maint_id = intval($_POST['maintenance_id'] ?? 0);
        $cost = floatval($_POST['cost'] ?? 0.00);
        $remarks = sanitize($_POST['remarks'] ?? '');
        
        if ($maint_id <= 0 || $cost < 0) {
            $error = "Invalid parameters.";
        } else {
            try {
                $db->beginTransaction();
                
                // Get VehicleID of this maintenance record
                $stmt_m = $db->prepare("SELECT VehicleID FROM Maintenance WHERE MaintenanceID = ?");
                $stmt_m->execute([$maint_id]);
                $veh_id = $stmt_m->fetchColumn();
                
                if ($veh_id) {
                    // Update maintenance status
                    $stmt_up = $db->prepare("
                        UPDATE Maintenance 
                        SET Status = 'Completed', Cost = ?, Remarks = ? 
                        WHERE MaintenanceID = ?
                    ");
                    $stmt_up->execute([$cost, $remarks, $maint_id]);
                    
                    // Restore vehicle status back to 'Available'
                    $stmt_v = $db->prepare("UPDATE Vehicles SET Status = 'Available' WHERE VehicleID = ?");
                    $stmt_v->execute([$veh_id]);
                    
                    $db->commit();
                    $success = "Maintenance completed successfully! Vehicle is now available for rent.";
                    logActivity("Complete Maintenance", "Completed service ID $maint_id for vehicle ID $veh_id");
                } else {
                    $db->rollBack();
                    $error = "Maintenance log not found.";
                }
            } catch (PDOException $e) {
                $db->rollBack();
                $error = "Failed to complete maintenance: " . $e->getMessage();
            }
        }
    }
}

// Delete Maintenance record (Admin Only)
if (isset($_GET['delete']) && $user_role === 'Admin') {
    $del_id = intval($_GET['delete']);
    try {
        // Find vehicle linked to restore status if it was active
        $stmt_check = $db->prepare("SELECT VehicleID, Status FROM Maintenance WHERE MaintenanceID = ?");
        $stmt_check->execute([$del_id]);
        $maint = $stmt_check->fetch();
        
        if ($maint) {
            $db->beginTransaction();
            
            // Delete record
            $stmt = $db->prepare("DELETE FROM Maintenance WHERE MaintenanceID = ?");
            $stmt->execute([$del_id]);
            
            // If it was in progress/scheduled, restore vehicle status
            if ($maint['Status'] === 'Scheduled' || $maint['Status'] === 'In Progress') {
                $stmt_v = $db->prepare("UPDATE Vehicles SET Status = 'Available' WHERE VehicleID = ?");
                $stmt_v->execute([$maint['VehicleID']]);
            }
            
            $db->commit();
            $success = "Maintenance record deleted.";
            logActivity("Delete Maintenance", "Deleted service record ID $del_id");
        }
    } catch (PDOException $e) {
        $error = "Error deleting maintenance: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// FETCH RECORDS
// ----------------------------------------------------
$pending_maint = [];
$completed_maint = [];
$vehicles = [];
try {
    // 1. Pending (Scheduled/In Progress) using view_pending_maintenance
    $pending_maint = $db->query("SELECT * FROM view_pending_maintenance ORDER BY MaintenanceDate ASC")->fetchAll();
    
    // 2. Completed / Cancelled
    $completed_maint = $db->query("
        SELECT m.*, v.RegistrationNumber, v.Brand, v.Model 
        FROM Maintenance m
        JOIN Vehicles v ON m.VehicleID = v.VehicleID
        WHERE m.Status IN ('Completed', 'Cancelled')
        ORDER BY m.MaintenanceDate DESC
    ")->fetchAll();
    
    // 3. Vehicles list (All except ones currently in maintenance, so we can schedule them)
    $vehicles = $db->query("SELECT VehicleID, Brand, Model, RegistrationNumber, CurrentMileage, Status FROM Vehicles")->fetchAll();
} catch (PDOException $e) {}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">
            <h2>Vehicle Service & Maintenance</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                Track workshops service entries, schedule maintenance runs, and check auto-servicing triggers.
            </p>
        </div>
        <div class="topbar-actions">
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            <button class="btn btn-primary" onclick="openModal('scheduleModal')">
                <i class="fa-solid fa-calendar-check"></i> Schedule Service
            </button>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= $error ?></div></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div><?= $success ?></div></div>
    <?php endif; ?>

    <!-- PENDING WORKSHOP SERVICES -->
    <div class="glass-card" data-aos="fade-up">
        <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 20px;">Active & Scheduled Services (view_pending_maintenance)</h3>
        <table class="table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; background: rgba(37, 99, 235, 0.05); border-bottom: 2px solid var(--border-color);">
                    <th style="padding: 12px;">Vehicle</th>
                    <th style="padding: 12px;">Planned Date</th>
                    <th style="padding: 12px;">Scheduled Mileage</th>
                    <th style="padding: 12px;">Service Details</th>
                    <th style="padding: 12px;">Status</th>
                    <th style="padding: 12px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pending_maint)): ?>
                    <tr>
                        <td colspan="6" style="padding: 20px; text-align: center; color: var(--text-secondary);">No active workshops schedules.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pending_maint as $pm): ?>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px;">
                                <strong><?= htmlspecialchars($pm['Brand'] . ' ' . $pm['Model']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-secondary);"><?= htmlspecialchars($pm['RegistrationNumber']) ?></div>
                            </td>
                            <td style="padding: 12px;"><?= $pm['MaintenanceDate'] ?></td>
                            <td style="padding: 12px;"><?= number_format($pm['MaintenanceMileage']) ?> km</td>
                            <td style="padding: 12px;">
                                <strong><?= htmlspecialchars($pm['MaintenanceType']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-secondary);"><?= htmlspecialchars($pm['Remarks'] ?? '') ?></div>
                            </td>
                            <td style="padding: 12px;"><span class="badge badge-maintenance"><?= $pm['Status'] ?></span></td>
                            <td style="padding: 12px;">
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn btn-success btn-sm" onclick="openCompleteModal(<?= $pm['MaintenanceID'] ?>, <?= $pm['Cost'] ?>, '<?= htmlspecialchars($pm['Remarks'] ?? '') ?>')" title="Complete Service">
                                        <i class="fa-solid fa-square-check"></i> Complete
                                    </button>
                                    <?php if ($user_role === 'Admin'): ?>
                                        <button class="btn btn-danger btn-sm" onclick="confirmDeletion('maintenance.php?delete=<?= $pm['MaintenanceID'] ?>', 'this workshop log')" title="Delete Log">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- COMPLETED HISTORY LOGS -->
    <div class="glass-card" data-aos="fade-up" data-aos-delay="100">
        <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 20px;">Completed Maintenance Logs</h3>
        <table class="datatable" style="width: 100%;">
            <thead>
                <tr>
                    <th>Vehicle</th>
                    <th>Date</th>
                    <th>Mileage</th>
                    <th>Service Type</th>
                    <th>Cost</th>
                    <th>Remarks</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($completed_maint as $cm): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($cm['Brand'] . ' ' . $cm['Model']) ?></strong>
                            <div style="font-size: 0.75rem; color: var(--text-secondary);"><?= htmlspecialchars($cm['RegistrationNumber']) ?></div>
                        </td>
                        <td><?= $cm['MaintenanceDate'] ?></td>
                        <td><?= number_format($cm['Mileage']) ?> km</td>
                        <td><?= htmlspecialchars($cm['MaintenanceType']) ?></td>
                        <td><?= formatCurrency($cm['Cost']) ?></td>
                        <td><small><?= htmlspecialchars($cm['Remarks'] ?? 'Completed') ?></small></td>
                        <td><span class="badge badge-available"><?= $cm['Status'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- MODAL: SCHEDULE SERVICE -->
    <div id="scheduleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Schedule Vehicle Service</h3>
                <button class="modal-close" onclick="closeModal('scheduleModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="schedule">
                
                <div class="form-group">
                    <label for="vehicle_id">Select Vehicle *</label>
                    <select name="vehicle_id" id="vehicle_id" class="form-control" required>
                        <option value="">Choose vehicle from inventory</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= $v['VehicleID'] ?>">
                                <?= htmlspecialchars($v['Brand'] . ' ' . $v['Model']) ?> (<?= htmlspecialchars($v['RegistrationNumber']) ?>) - Current Mileage: <?= number_format($v['CurrentMileage']) ?> km [<?= $v['Status'] ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="maintenance_date">Service Schedule Date *</label>
                        <input type="date" name="maintenance_date" id="maintenance_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="cost">Estimated Cost (Rs.)</label>
                        <input type="number" name="cost" id="cost" class="form-control" value="0.00" step="0.01" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="maintenance_type">Service / Diagnosis Type *</label>
                    <input type="text" name="maintenance_type" id="maintenance_type" class="form-control" placeholder="Engine tuning, Brake pads replacement..." required>
                </div>

                <div class="form-group">
                    <label for="remarks">Remarks / Diagnostics Notes</label>
                    <textarea name="remarks" id="remarks" class="form-control" placeholder="Describe instructions or parts breakdown..." rows="3"></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('scheduleModal')">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Schedule workshop</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: COMPLETE SERVICE -->
    <div id="completeModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h3 class="modal-title">Close Workshop Ticket</h3>
                <button class="modal-close" onclick="closeModal('completeModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="complete">
                <input type="hidden" name="maintenance_id" id="complete_maintenance_id" value="0">
                
                <div class="form-group">
                    <label for="complete_cost">Actual Service Cost (Rs.) *</label>
                    <input type="number" name="cost" id="complete_cost" class="form-control" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label for="complete_remarks">Service Summary Notes *</label>
                    <textarea name="remarks" id="complete_remarks" class="form-control" placeholder="e.g. Completed engine rebuild, replaced front rotors." required rows="3"></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('completeModal')">Cancel</button>
                    <button type="submit" class="btn btn-success">Mark Completed</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    function openCompleteModal(maintId, currentCost, remarks) {
        document.getElementById('complete_maintenance_id').value = maintId;
        document.getElementById('complete_cost').value = currentCost.toFixed(2);
        document.getElementById('complete_remarks').value = remarks;
        openModal('completeModal');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
