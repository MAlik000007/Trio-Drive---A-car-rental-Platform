<?php
// reports/index.php
// Enterprise Reporting Center with views-mapping and interactive filters

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Restricted to Admins only
restrictTo(['Admin']);

$db = getDBConnection();

// Fetch report metrics using database views
$monthly_revenue = [];
$vehicle_revenue = [];
$utilization = [];
$late_returns = [];
$top_customers = [];
$available_fleet = [];

try {
    // 1. Monthly Revenue (view_monthly_revenue)
    $monthly_revenue = $db->query("SELECT * FROM view_monthly_revenue")->fetchAll();
    
    // 2. Revenue per Vehicle (view_revenue_per_vehicle)
    $vehicle_revenue = $db->query("SELECT * FROM view_revenue_per_vehicle ORDER BY TotalRevenueGenerated DESC")->fetchAll();
    
    // 3. Vehicle Utilization (view_vehicle_utilization)
    $utilization = $db->query("SELECT * FROM view_vehicle_utilization ORDER BY TotalBookings DESC")->fetchAll();
    
    // 4. Overdue and Late Returns (view_late_return_report)
    $late_returns = $db->query("SELECT * FROM view_late_return_report ORDER BY DaysOverdue DESC")->fetchAll();
    
    // 5. Top Customers (view_top_customers)
    $top_customers = $db->query("SELECT * FROM view_top_customers LIMIT 10")->fetchAll();
    
    // 6. Available Vehicles (view_available_vehicles)
    $available_fleet = $db->query("SELECT * FROM view_available_vehicles")->fetchAll();
} catch (PDOException $e) {
    setFlash('danger', 'Reports Query Error: ' . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="topbar print-btn-group">
        <div class="topbar-title">
            <h2>Management Reporting Center</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                View system performance dashboards, fleet statistics, and download custom logs.
            </p>
        </div>
        <div class="topbar-actions">
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            <button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Print Reports</button>
        </div>
    </header>

    <?= displayFlash() ?>

    <!-- REPORT SELECTION TABS -->
    <div class="glass-card print-btn-group" style="padding: 12px; margin-bottom: 24px;">
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button class="btn btn-secondary btn-sm active-tab" onclick="switchReportTab('revenue')"><i class="fa-solid fa-money-bill-trend-up"></i> Revenue Streams</button>
            <button class="btn btn-secondary btn-sm" onclick="switchReportTab('utilization')"><i class="fa-solid fa-gauge-simple-high"></i> Fleet Utilization</button>
            <button class="btn btn-secondary btn-sm" onclick="switchReportTab('overdue')"><i class="fa-solid fa-clock-rotate-left"></i> Late Returns</button>
            <button class="btn btn-secondary btn-sm" onclick="switchReportTab('customers')"><i class="fa-solid fa-star"></i> Customer Loyalty</button>
            <button class="btn btn-secondary btn-sm" onclick="switchReportTab('available')"><i class="fa-solid fa-car-side"></i> Available Fleet</button>
        </div>
    </div>

    <!-- 1. REVENUE REPORT -->
    <div id="report_revenue" class="report-section active-report">
        <div class="grid-2">
            <!-- Monthly Revenue Table -->
            <div class="glass-card" data-aos="fade-up">
                <h3 style="font-size: 1.05rem; font-weight:600; margin-bottom:15px;">Monthly Revenue breakdown</h3>
                <table class="datatable" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Transactions</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthly_revenue as $mon): ?>
                            <tr>
                                <td><strong><?= $mon['RevenueMonth'] ?></strong></td>
                                <td><?= $mon['TransactionsCount'] ?> receipts</td>
                                <td style="color: var(--success); font-weight:600;"><?= formatCurrency($mon['TotalRevenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Revenue per vehicle -->
            <div class="glass-card" data-aos="fade-up" data-aos-delay="100">
                <h3 style="font-size: 1.05rem; font-weight:600; margin-bottom:15px;">Revenue Generated Per Vehicle</h3>
                <table class="datatable" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Registration</th>
                            <th>Vehicle details</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vehicle_revenue as $vr): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($vr['RegistrationNumber']) ?></code></td>
                                <td><?= htmlspecialchars($vr['Brand'] . ' ' . $vr['Model']) ?></td>
                                <td style="color: var(--primary); font-weight:600;"><?= formatCurrency($vr['TotalRevenueGenerated']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. UTILIZATION REPORT -->
    <div id="report_utilization" class="report-section" style="display: none;">
        <div class="glass-card" data-aos="fade-up">
            <h3 style="font-size: 1.05rem; font-weight:600; margin-bottom:15px;">Vehicle Fleet Utilization Metrics</h3>
            <table class="datatable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Registration</th>
                        <th>Vehicle Name</th>
                        <th>Bookings counts</th>
                        <th>Rented days</th>
                        <th>Estimated Utilization Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilization as $ut): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($ut['RegistrationNumber']) ?></code></td>
                            <td><?= htmlspecialchars($ut['Brand'] . ' ' . $ut['Model']) ?></td>
                            <td><?= $ut['TotalBookings'] ?> reservations</td>
                            <td><?= $ut['TotalDaysRented'] ?> days</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="background: rgba(37,99,235,0.1); width: 100px; height: 8px; border-radius:10px; overflow:hidden;">
                                        <div style="background: var(--primary); width: <?= min(100, $ut['AnnualUtilizationRatePercent']) ?>%; height: 100%;"></div>
                                    </div>
                                    <strong><?= $ut['AnnualUtilizationRatePercent'] ?>%</strong>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. OVERDUE/LATE RETURNS -->
    <div id="report_overdue" class="report-section" style="display: none;">
        <div class="glass-card" data-aos="fade-up">
            <h3 style="font-size: 1.05rem; font-weight:600; margin-bottom:15px;">Overdue & Late Return Logs</h3>
            <table class="datatable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Customer</th>
                        <th>Vehicle Reg</th>
                        <th>Scheduled Return</th>
                        <th>Days Late</th>
                        <th>Late Fee</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($late_returns as $lr): ?>
                        <tr>
                            <td>#<?= $lr['BookingID'] ?></td>
                            <td>
                                <div><strong><?= htmlspecialchars($lr['CustomerName']) ?></strong></div>
                                <small class="text-secondary"><?= htmlspecialchars($lr['Phone']) ?></small>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($lr['Brand'] . ' ' . $lr['Model']) ?></div>
                                <code><?= htmlspecialchars($lr['RegistrationNumber']) ?></code>
                            </td>
                            <td><?= $lr['ReturnDate'] ?></td>
                            <td style="color: var(--danger); font-weight: 500;"><?= $lr['DaysOverdue'] ?> days late</td>
                            <td style="color: var(--danger); font-weight: 600;"><?= formatCurrency($lr['LateFee']) ?></td>
                            <td><span class="badge badge-<?= strtolower($lr['BookingStatus']) ?>"><?= $lr['BookingStatus'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. CUSTOMER LOYALTY -->
    <div id="report_customers" class="report-section" style="display: none;">
        <div class="glass-card" data-aos="fade-up">
            <h3 style="font-size: 1.05rem; font-weight:600; margin-bottom:15px;">Top Customers (By Bookings & Revenue)</h3>
            <table class="datatable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Customer Profile</th>
                        <th>Email / Contact</th>
                        <th>Reservations Count</th>
                        <th>Total Billing Paid</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; foreach ($top_customers as $tc): ?>
                        <tr>
                            <td><strong><?= $rank++ ?></strong></td>
                            <td><strong><?= htmlspecialchars($tc['CustomerName']) ?></strong></td>
                            <td>
                                <div><?= htmlspecialchars($tc['Email']) ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($tc['Phone']) ?></small>
                            </td>
                            <td><?= $tc['BookingsCount'] ?> reservations</td>
                            <td style="color: var(--success); font-weight:600;"><?= formatCurrency($tc['TotalSpend']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. AVAILABLE FLEET -->
    <div id="report_available" class="report-section" style="display: none;">
        <div class="glass-card" data-aos="fade-up">
            <h3 style="font-size: 1.05rem; font-weight:600; margin-bottom:15px;">Currently Available Fleet Inventory</h3>
            <table class="datatable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Registration</th>
                        <th>Brand & Model</th>
                        <th>Category</th>
                        <th>Year</th>
                        <th>Current mileage</th>
                        <th>Rental rate</th>
                        <th>Location Branch</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($available_fleet as $af): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($af['RegistrationNumber']) ?></code></td>
                            <td><strong><?= htmlspecialchars($af['Brand'] . ' ' . $af['Model']) ?></strong> (<?= htmlspecialchars($af['Color']) ?>)</td>
                            <td><?= htmlspecialchars($af['Category']) ?></td>
                            <td><?= $af['Year'] ?></td>
                            <td><?= number_format($af['CurrentMileage']) ?> km</td>
                            <td style="color: var(--primary); font-weight:600;"><?= formatCurrency($af['DailyRentalRate']) ?>/day</td>
                            <td><?= htmlspecialchars($af['BranchName']) ?> (<?= htmlspecialchars($af['City']) ?>)</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
    function switchReportTab(reportId) {
        // Hide all sections
        const sections = document.querySelectorAll('.report-section');
        sections.forEach(sec => sec.style.display = 'none');
        
        // Show target section
        document.getElementById(`report_${reportId}`).style.display = 'block';
        
        // Update active tab buttons styling
        const buttons = document.querySelectorAll('.print-btn-group .btn-sm');
        buttons.forEach(btn => btn.classList.remove('active-tab'));
        
        // Set styling helper
        event.currentTarget.classList.add('active-tab');
    }
</script>

<style>
    /* Styling for active tab inside reports selection */
    .active-tab {
        background: var(--primary) !important;
        color: white !important;
        border-color: var(--primary) !important;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
