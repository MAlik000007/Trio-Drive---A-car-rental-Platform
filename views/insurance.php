<?php
// views/insurance.php
// Insurance Policy Management Dashboard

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
// PROCESS ACTIONS (Add policy, Renew policy)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    // Add Policy
    if ($action === 'add') {
        $provider = sanitize($_POST['provider'] ?? '');
        $policy_num = sanitize($_POST['policy_number'] ?? '');
        $coverage = sanitize($_POST['coverage_type'] ?? '');
        $premium = floatval($_POST['premium'] ?? 0.00);
        $start_date = sanitize($_POST['start_date'] ?? '');
        $end_date = sanitize($_POST['end_date'] ?? '');
        
        if (empty($provider) || empty($policy_num) || empty($coverage) || empty($start_date) || empty($end_date) || $premium <= 0) {
            $error = "Policy Denied: Please fill in all fields with valid values.";
        } elseif (strtotime($end_date) < strtotime($start_date)) {
            $error = "Policy Denied: End date cannot be before start date.";
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO Insurance (Provider, PolicyNumber, CoverageType, Premium, StartDate, EndDate, Status)
                    VALUES (?, ?, ?, ?, ?, ?, 'Active')
                ");
                $stmt->execute([$provider, $policy_num, $coverage, $premium, $start_date, $end_date]);
                
                $success = "Insurance policy recorded! Auto-expiry checks completed.";
                logActivity("Add Insurance", "Added policy $policy_num with provider $provider");
            } catch (PDOException $e) {
                $error = "Failed to add policy: Policy number must be unique. Details: " . $e->getMessage();
            }
        }
    }
    
    // Renew Policy
    if ($action === 'renew') {
        $policy_id = intval($_POST['insurance_id'] ?? 0);
        $start_date = sanitize($_POST['start_date'] ?? '');
        $end_date = sanitize($_POST['end_date'] ?? '');
        $premium = floatval($_POST['premium'] ?? 0.00);
        
        if ($policy_id <= 0 || empty($start_date) || empty($end_date) || $premium <= 0) {
            $error = "Renewal Denied: Please fill in all fields.";
        } elseif (strtotime($end_date) < strtotime($start_date)) {
            $error = "Renewal Denied: End date cannot be before start date.";
        } else {
            try {
                $stmt = $db->prepare("
                    UPDATE Insurance 
                    SET StartDate = ?, EndDate = ?, Premium = ?, Status = 'Active' 
                    WHERE InsuranceID = ?
                ");
                $stmt->execute([$start_date, $end_date, $premium, $policy_id]);
                
                $success = "Insurance policy renewed! Expiring vehicle flags cleared.";
                logActivity("Renew Insurance", "Renewed policy ID $policy_id to end date $end_date");
            } catch (PDOException $e) {
                $error = "Failed to renew policy: " . $e->getMessage();
            }
        }
    }
}

// ----------------------------------------------------
// FETCH RECORDS
// ----------------------------------------------------
$policies = [];
try {
    // Read from view_insurance_expiry to catch remaining days and status flags
    $policies = $db->query("SELECT * FROM view_insurance_expiry ORDER BY EndDate ASC")->fetchAll();
} catch (PDOException $e) {}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">
            <h2>Vehicle Insurance Policies</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                Track coverage, check expiry lists (view_insurance_expiry), and renew policies to clear expiring flags.
            </p>
        </div>
        <div class="topbar-actions">
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            <button class="btn btn-primary" onclick="openModal('addPolicyModal')">
                <i class="fa-solid fa-file-shield"></i> Add Policy
            </button>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= $error ?></div></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div><?= $success ?></div></div>
    <?php endif; ?>

    <!-- POLICIES LIST -->
    <section class="glass-card" data-aos="fade-up">
        <table class="datatable" style="width: 100%;">
            <thead>
                <tr>
                    <th>Provider</th>
                    <th>Policy Number</th>
                    <th>Coverage Details</th>
                    <th>End Date</th>
                    <th>Days Left</th>
                    <th>Vehicle Placed</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($policies as $pol): ?>
                    <?php 
                        $status_label = $pol['ExpiringStatus']; // Expired, Expiring Soon, Active
                        $badge_class = 'available';
                        if ($status_label === 'Expired') $badge_class = 'insurance-exp';
                        if ($status_label === 'Expiring Soon') $badge_class = 'pending';
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($pol['Provider']) ?></strong></td>
                        <td><code><?= htmlspecialchars($pol['PolicyNumber']) ?></code></td>
                        <td>
                            <!-- Get premium from database -->
                            <?php 
                                $stmt_detail = $db->prepare("SELECT CoverageType, Premium, StartDate FROM Insurance WHERE InsuranceID = ?");
                                $stmt_detail->execute([$pol['InsuranceID']]);
                                $details = $stmt_detail->fetch();
                            ?>
                            <div><?= htmlspecialchars($details['CoverageType'] ?? 'General') ?></div>
                            <small class="text-secondary">Premium: <?= formatCurrency($details['Premium'] ?? 0.00) ?></small>
                        </td>
                        <td><?= $pol['EndDate'] ?></td>
                        <td>
                            <?php if ($pol['DaysRemaining'] < 0): ?>
                                <span style="color: var(--danger); font-weight: 500;">Overdue by <?= abs($pol['DaysRemaining']) ?> days</span>
                            <?php else: ?>
                                <span><?= $pol['DaysRemaining'] ?> days remaining</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($pol['Brand'] . ' ' . $pol['Model']) ?></strong>
                            <div style="font-size: 0.75rem; color: var(--text-secondary);"><?= htmlspecialchars($pol['RegistrationNumber']) ?></div>
                        </td>
                        <td><span class="badge badge-<?= $badge_class ?>"><?= $status_label ?></span></td>
                        <td>
                            <button class="btn btn-secondary btn-sm" onclick="openRenewModal(<?= $pol['InsuranceID'] ?>, '<?= htmlspecialchars($pol['Provider']) ?>', '<?= htmlspecialchars($pol['PolicyNumber']) ?>', <?= $details['Premium'] ?? 0.00 ?>)" title="Renew Policy">
                                <i class="fa-solid fa-arrows-rotate"></i> Renew
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- MODAL: ADD POLICY -->
    <div id="addPolicyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Record Insurance Policy</h3>
                <button class="modal-close" onclick="closeModal('addPolicyModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="grid-2">
                    <div class="form-group">
                        <label for="provider">Insurance Provider *</label>
                        <input type="text" name="provider" id="provider" class="form-control" placeholder="Adamjee General Insurance" required>
                    </div>
                    <div class="form-group">
                        <label for="policy_number">Policy Number *</label>
                        <input type="text" name="policy_number" id="policy_number" class="form-control" placeholder="ADAM-VEH-33982" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="coverage_type">Coverage Description *</label>
                        <input type="text" name="coverage_type" id="coverage_type" class="form-control" placeholder="Comprehensive Third-Party" required>
                    </div>
                    <div class="form-group">
                        <label for="premium">Yearly Premium (Rs.) *</label>
                        <input type="number" name="premium" id="premium" class="form-control" placeholder="35000.00" step="0.01" min="0" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="start_date">Policy Start Date *</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="end_date">Policy End Date *</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addPolicyModal')">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save Policy</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: RENEW POLICY -->
    <div id="renewModal" class="modal">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h3 class="modal-title">Renew Policy</h3>
                <button class="modal-close" onclick="closeModal('renewModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="renew">
                <input type="hidden" name="insurance_id" id="renew_insurance_id" value="0">
                
                <div class="form-group">
                    <label>Provider & Policy</label>
                    <div style="font-weight: 500; font-size: 0.95rem; margin-top: 5px;" id="renew_provider_text"></div>
                </div>

                <div class="form-group">
                    <label for="renew_premium">New Premium Cost (Rs.) *</label>
                    <input type="number" name="premium" id="renew_premium" class="form-control" step="0.01" min="0" required>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="renew_start_date">Start Date *</label>
                        <input type="date" name="start_date" id="renew_start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="renew_end_date">End Date *</label>
                        <input type="date" name="end_date" id="renew_end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('renewModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Renew Policy</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    function openRenewModal(id, provider, policyNumber, premium) {
        document.getElementById('renew_insurance_id').value = id;
        document.getElementById('renew_provider_text').innerText = `${provider} (${policyNumber})`;
        document.getElementById('renew_premium').value = premium.toFixed(2);
        openModal('renewModal');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
