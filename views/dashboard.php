<?php
// views/dashboard.php
// Adaptive Dashboard View with Chart.js statistics widgets

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Restrict access to logged-in users
if (!isLoggedIn()) {
    header("Location: ../authentication/login.php");
    exit;
}

$user_type = $_SESSION['user_type'];
$user_role = $_SESSION['user_role'] ?? '';
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Connect to DB to load stats
$db = getDBConnection();

// Initialize count placeholders
$total_vehicles = 0;
$avail_vehicles = 0;
$booked_vehicles = 0;
$total_customers = 0;
$today_revenue = 0.00;
$monthly_revenue = 0.00;
$pending_payments = 0;
$maint_requests = 0;

$customer_bookings = [];
$customer_stats = [
    'active_bookings' => 0,
    'total_spent' => 0.00,
    'unpaid_balance' => 0.00
];

if ($user_type === 'employee') {
    // Admin & Staff statistics
    try {
        // Vehicles
        $total_vehicles = $db->query("SELECT COUNT(*) FROM Vehicles")->fetchColumn();
        $avail_vehicles = $db->query("SELECT COUNT(*) FROM Vehicles WHERE Status = 'Available'")->fetchColumn();
        $booked_vehicles = $db->query("SELECT COUNT(*) FROM Vehicles WHERE Status = 'Booked'")->fetchColumn();
        
        // Customers
        $total_customers = $db->query("SELECT COUNT(*) FROM Customers")->fetchColumn();
        
        // Stored function for Today's Revenue
        $stmt_today = $db->query("SELECT TotalRevenue(CURRENT_DATE, CURRENT_DATE) AS Rev");
        $today_revenue = $stmt_today->fetchColumn();
        
        // Stored function for Monthly Revenue (current month)
        $month_start = date('Y-m-01');
        $month_end = date('Y-m-t');
        $stmt_month = $db->prepare("SELECT TotalRevenue(?, ?) AS Rev");
        $stmt_month->execute([$month_start, $month_end]);
        $monthly_revenue = $stmt_month->fetchColumn();
        
        // Pending Payments
        $pending_payments = $db->query("SELECT COUNT(*) FROM Bookings WHERE BookingStatus IN ('Pending', 'Confirmed', 'Active') AND PaidAmount < TotalAmount")->fetchColumn();
        
        // Maintenance Requests
        $maint_requests = $db->query("SELECT COUNT(*) FROM Maintenance WHERE Status IN ('Scheduled', 'In Progress')")->fetchColumn();
    } catch (PDOException $e) {
        // Fallbacks if db connection is lost
    }
} else {
    // Customer Dashboard stats
    try {
        // Active bookings
        $stmt_cust_active = $db->prepare("SELECT COUNT(*) FROM Bookings WHERE CustomerID = ? AND BookingStatus IN ('Pending', 'Confirmed', 'Active')");
        $stmt_cust_active->execute([$user_id]);
        $customer_stats['active_bookings'] = $stmt_cust_active->fetchColumn();
        
        // Total spent
        $stmt_cust_spent = $db->prepare("SELECT SUM(PaidAmount) FROM Bookings WHERE CustomerID = ?");
        $stmt_cust_spent->execute([$user_id]);
        $customer_stats['total_spent'] = $stmt_cust_spent->fetchColumn() ?? 0.00;
        
        // Unpaid balance
        $stmt_cust_unpaid = $db->prepare("SELECT SUM(TotalAmount - PaidAmount) FROM Bookings WHERE CustomerID = ? AND BookingStatus NOT IN ('Cancelled')");
        $stmt_cust_unpaid->execute([$user_id]);
        $customer_stats['unpaid_balance'] = $stmt_cust_unpaid->fetchColumn() ?? 0.00;
        
        // Booking History
        $stmt_history = $db->prepare("
            SELECT b.*, v.Brand, v.Model, v.RegistrationNumber 
            FROM Bookings b
            JOIN Vehicles v ON b.VehicleID = v.VehicleID
            WHERE b.CustomerID = ?
            ORDER BY b.CreatedAt DESC
            LIMIT 5
        ");
        $stmt_history->execute([$user_id]);
        $customer_bookings = $stmt_history->fetchAll();
    } catch (PDOException $e) {
        //
    }
}

// Fetch activities for staff
$recent_activities = [];
if ($user_type === 'employee') {
    try {
        $stmt_act = $db->query("
            SELECT b.BookingID, CONCAT(c.FirstName, ' ', c.LastName) AS CustomerName, v.Brand, v.Model, b.TotalAmount, b.BookingStatus, b.CreatedAt
            FROM Bookings b
            JOIN Customers c ON b.CustomerID = c.CustomerID
            JOIN Vehicles v ON b.VehicleID = v.VehicleID
            ORDER BY b.CreatedAt DESC
            LIMIT 5
        ");
        $recent_activities = $stmt_act->fetchAll();
    } catch (PDOException $e) {}
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <!-- Topbar Navigation -->
    <header class="topbar">
        <div class="topbar-title">
            <h2>Welcome back, <?= htmlspecialchars($user_name) ?>!</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                <?= $user_type === 'employee' ? ($user_role . ' portal access') : 'Manage your car rentals online' ?>
            </p>
        </div>
        <div class="topbar-actions">
            <!-- Theme toggle button -->
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            
            <!-- Profile display -->
            <div class="profile-pill">
                <img src="../assets/images/default_car.png" alt="Profile Icon">
                <div>
                    <span class="profile-name"><?= htmlspecialchars($user_name) ?></span>
                    <span class="profile-role"><?= htmlspecialchars($user_type === 'employee' ? $user_role : 'Customer') ?></span>
                </div>
            </div>
        </div>
    </header>

    <?= displayFlash() ?>

    <?php if ($user_type === 'employee'): ?>
        <!-- STAFF STATS GRID -->
        <section class="stats-grid" data-aos="fade-up">
            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Total Vehicles</h3>
                    <p><?= $total_vehicles ?></p>
                </div>
                <div class="stat-icon primary"><i class="fa-solid fa-car-rear"></i></div>
            </div>
            
            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Available Fleet</h3>
                    <p><?= $avail_vehicles ?></p>
                </div>
                <div class="stat-icon success"><i class="fa-solid fa-circle-check"></i></div>
            </div>

            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Active Rentals</h3>
                    <p><?= $booked_vehicles ?></p>
                </div>
                <div class="stat-icon accent"><i class="fa-solid fa-key"></i></div>
            </div>

            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Registered Customers</h3>
                    <p><?= $total_customers ?></p>
                </div>
                <div class="stat-icon primary"><i class="fa-solid fa-users"></i></div>
            </div>

            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Today's Revenue</h3>
                    <p><?= formatCurrency($today_revenue) ?></p>
                </div>
                <div class="stat-icon success"><i class="fa-solid fa-sack-dollar"></i></div>
            </div>

            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Monthly Revenue</h3>
                    <p><?= formatCurrency($monthly_revenue) ?></p>
                </div>
                <div class="stat-icon accent"><i class="fa-solid fa-chart-simple"></i></div>
            </div>

            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Pending Payments</h3>
                    <p><?= $pending_payments ?></p>
                </div>
                <div class="stat-icon warning"><i class="fa-solid fa-receipt"></i></div>
            </div>

            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Service Requests</h3>
                    <p><?= $maint_requests ?></p>
                </div>
                <div class="stat-icon danger"><i class="fa-solid fa-screwdriver-wrench"></i></div>
            </div>
        </section>

        <!-- CHARTS & ACTIVITIES SECTION -->
        <section class="dashboard-layout" data-aos="fade-up" data-aos-delay="100">
            <!-- Chart Widgets -->
            <div class="glass-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-size: 1.1rem; font-weight: 600;">System Analytics Summary</h3>
                    <i class="fa-solid fa-chart-line text-secondary"></i>
                </div>
                
                <div class="grid-2">
                    <div style="height: 250px; position: relative;">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                    <div style="height: 250px; position: relative;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
                <div class="grid-2" style="margin-top: 24px;">
                    <div style="height: 250px; position: relative;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                    <div style="height: 250px; position: relative;">
                        <canvas id="topCarsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent bookings logs -->
            <div class="glass-card">
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 20px;">Latest Booking Logs</h3>
                <ul class="activity-list">
                    <?php if (empty($recent_activities)): ?>
                        <li class="activity-item">No recent activity found.</li>
                    <?php else: ?>
                        <?php foreach ($recent_activities as $act): ?>
                            <li class="activity-item">
                                <div class="activity-icon">
                                    <i class="fa-solid fa-file-invoice-dollar"></i>
                                </div>
                                <div class="activity-details">
                                    <p>
                                        <strong><?= htmlspecialchars($act['CustomerName']) ?></strong> rented 
                                        <strong><?= htmlspecialchars($act['Brand'] . ' ' . $act['Model']) ?></strong>
                                    </p>
                                    <span style="display: block; margin-top: 3px;">
                                        Value: <?= formatCurrency($act['TotalAmount']) ?> | 
                                        Status: <span class="badge badge-<?= strtolower($act['BookingStatus']) ?>"><?= $act['BookingStatus'] ?></span>
                                    </span>
                                    <span><?= date('M d, Y h:i A', strtotime($act['CreatedAt'])) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </section>

    <?php else: ?>
        <!-- CUSTOMER STATS GRID -->
        <section class="stats-grid" data-aos="fade-up">
            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Active Rentals</h3>
                    <p><?= $customer_stats['active_bookings'] ?></p>
                </div>
                <div class="stat-icon primary"><i class="fa-solid fa-key"></i></div>
            </div>
            
            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Total Paid Rent</h3>
                    <p><?= formatCurrency($customer_stats['total_spent']) ?></p>
                </div>
                <div class="stat-icon success"><i class="fa-solid fa-circle-check"></i></div>
            </div>

            <div class="glass-card stat-card">
                <div class="stat-info">
                    <h3>Unpaid Balance</h3>
                    <p><?= formatCurrency($customer_stats['unpaid_balance']) ?></p>
                </div>
                <div class="stat-icon danger"><i class="fa-solid fa-receipt"></i></div>
            </div>
        </section>

        <!-- CUSTOMER BOOKING HISTORY -->
        <section class="glass-card" data-aos="fade-up" data-aos-delay="100">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="font-size: 1.1rem; font-weight: 600;">Recent Rentals & Status</h3>
                <a href="../views/bookings.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Booking</a>
            </div>

            <table class="table" style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; background: rgba(37, 99, 235, 0.05); border-bottom: 2px solid var(--border-color);">
                        <th style="padding: 12px;">Booking ID</th>
                        <th style="padding: 12px;">Vehicle</th>
                        <th style="padding: 12px;">Pickup Date</th>
                        <th style="padding: 12px;">Return Date</th>
                        <th style="padding: 12px;">Amount</th>
                        <th style="padding: 12px;">Balance</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customer_bookings)): ?>
                        <tr>
                            <td colspan="8" style="padding: 20px; text-align: center; color: var(--text-secondary);">No bookings found yet. Click 'New Booking' to reserve a vehicle.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customer_bookings as $booking): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px;">#<?= $booking['BookingID'] ?></td>
                                <td style="padding: 12px;"><strong><?= htmlspecialchars($booking['Brand'] . ' ' . $booking['Model']) ?></strong> (<?= htmlspecialchars($booking['RegistrationNumber']) ?>)</td>
                                <td style="padding: 12px;"><?= $booking['PickupDate'] ?></td>
                                <td style="padding: 12px;"><?= $booking['ReturnDate'] ?></td>
                                <td style="padding: 12px;"><?= formatCurrency($booking['TotalAmount']) ?></td>
                                <td style="padding: 12px;"><?= formatCurrency($booking['TotalAmount'] - $booking['PaidAmount']) ?></td>
                                <td style="padding: 12px;">
                                    <span class="badge badge-<?= strtolower($booking['BookingStatus']) ?>"><?= $booking['BookingStatus'] ?></span>
                                </td>
                                <td style="padding: 12px;">
                                    <a href="invoice.php?id=<?= $booking['BookingID'] ?>" class="btn btn-secondary btn-sm" style="padding: 4px 8px;"><i class="fa-solid fa-file-invoice"></i> View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<!-- Chart Loading Scripts -->
<?php if ($user_type === 'employee'): ?>
<script>
$(document).ready(function() {
    $.ajax({
        url: '../api/charts-data.php',
        method: 'GET',
        success: function(data) {
            if (data.error) {
                console.error(data.message);
                return;
            }
            
            // 1. Monthly Bookings Count Chart
            new Chart(document.getElementById('monthlyChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: data.months,
                    datasets: [{
                        label: 'Bookings',
                        data: data.bookings,
                        backgroundColor: 'rgba(37, 99, 235, 0.7)',
                        borderColor: '#2563EB',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Bookings per Month', color: '#888' }
                    },
                    scales: {
                        y: { ticks: { precision: 0 } }
                    }
                }
            });

            // 2. Vehicle Categories doughnut Chart
            new Chart(document.getElementById('categoryChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: data.categories,
                    datasets: [{
                        data: data.category_counts,
                        backgroundColor: [
                            '#2563EB', '#06B6D4', '#22C55E', '#F59E0B', '#EF4444'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, text: 'Fleet Breakdown by Category', color: '#888' },
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } }
                    }
                }
            });

            // 3. Monthly Revenue Line Chart
            new Chart(document.getElementById('revenueChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: data.months,
                    datasets: [{
                        label: 'Revenue',
                        data: data.revenues,
                        borderColor: '#22C55E',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Revenue Growth', color: '#888' }
                    }
                }
            });

            // 4. Most Rented Vehicles Horizontal Bar Chart
            new Chart(document.getElementById('topCarsChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: data.top_cars,
                    datasets: [{
                        label: 'Rentals Count',
                        data: data.top_rentals,
                        backgroundColor: 'rgba(6, 182, 212, 0.7)',
                        borderColor: '#06B6D4',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Top Performing Vehicles', color: '#888' }
                    }
                }
            });
        }
    });
});
</script>
<?php endif; ?>
