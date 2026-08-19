<?php
// includes/sidebar.php
// Glassmorphic Sidebar layout with role-based link filters

$user_type = $_SESSION['user_type'] ?? '';
$user_role = $_SESSION['user_role'] ?? '';
$user_name = $_SESSION['user_name'] ?? 'Guest';

// Helper to check active link
function isLinkActive($pageName) {
    $current_file = basename($_SERVER['PHP_SELF']);
    return ($current_file === $pageName) ? 'active' : '';
}
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo" style="display: flex; align-items: center; justify-content: center; padding: 5px 0;">
            <img src="../assets/logo.png" alt="Trio Drive Car Services" style="height: 55px; max-width: 100%; object-fit: contain;">
        </div>
    </div>
    <ul class="sidebar-menu">
        <!-- Common Dashboard -->
        <li class="sidebar-item">
            <a href="../views/dashboard.php" class="sidebar-link <?= isLinkActive('dashboard.php') ?>">
                <i class="fa-solid fa-chart-pie"></i> Dashboard
            </a>
        </li>

        <?php if ($user_type === 'employee'): ?>
            <!-- Vehicles Module -->
            <li class="sidebar-item">
                <a href="../views/vehicles.php" class="sidebar-link <?= isLinkActive('vehicles.php') ?>">
                    <i class="fa-solid fa-car"></i> Vehicles
                </a>
            </li>

            <!-- Customers Module -->
            <li class="sidebar-item">
                <a href="../views/customers.php" class="sidebar-link <?= isLinkActive('customers.php') ?>">
                    <i class="fa-solid fa-users"></i> Customers
                </a>
            </li>

            <!-- Bookings Module -->
            <li class="sidebar-item">
                <a href="../views/bookings.php" class="sidebar-link <?= isLinkActive('bookings.php') ?>">
                    <i class="fa-solid fa-calendar-check"></i> Bookings
                </a>
            </li>

            <!-- Maintenance Module -->
            <li class="sidebar-item">
                <a href="../views/maintenance.php" class="sidebar-link <?= isLinkActive('maintenance.php') ?>">
                    <i class="fa-solid fa-screwdriver-wrench"></i> Maintenance
                </a>
            </li>

            <!-- Insurance Module (Only visible/manageable for Admin/Employee) -->
            <li class="sidebar-item">
                <a href="../views/insurance.php" class="sidebar-link <?= isLinkActive('insurance.php') ?>">
                    <i class="fa-solid fa-shield-halved"></i> Insurance
                </a>
            </li>

            <!-- Branches Module -->
            <li class="sidebar-item">
                <a href="../views/branches.php" class="sidebar-link <?= isLinkActive('branches.php') ?>">
                    <i class="fa-solid fa-building-user"></i> Branches
                </a>
            </li>

            <!-- Reports (Admin Only) -->
            <?php if ($user_role === 'Admin'): ?>
                <li class="sidebar-item">
                    <a href="../reports/index.php" class="sidebar-link <?= isLinkActive('index.php') && strpos($_SERVER['PHP_SELF'], 'reports') !== false ? 'active' : '' ?>">
                        <i class="fa-solid fa-chart-line"></i> Reports
                    </a>
                </li>
            <?php endif; ?>

        <?php elseif ($user_type === 'customer'): ?>
            <!-- Customer Role Specific Navigation -->
            <li class="sidebar-item">
                <a href="../views/bookings.php" class="sidebar-link <?= isLinkActive('bookings.php') ?>">
                    <i class="fa-solid fa-calendar-days"></i> Rent a Car
                </a>
            </li>
            
            <li class="sidebar-item">
                <a href="../views/vehicles.php" class="sidebar-link <?= isLinkActive('vehicles.php') ?>">
                    <i class="fa-solid fa-car"></i> View Fleet
                </a>
            </li>
        <?php endif; ?>
    </ul>
    
    <div class="sidebar-footer">
        <a href="../authentication/logout.php" class="sidebar-link" style="color: var(--danger);">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>
