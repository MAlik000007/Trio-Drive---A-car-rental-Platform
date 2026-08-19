<?php
// api/charts-data.php
// API endpoint providing statistical JSON datasets for Chart.js widgets

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $db = getDBConnection();
    
    // 1. Monthly Revenue & Bookings (Last 6 months)
    $monthly_stmt = $db->query("
        SELECT 
            TO_CHAR(b.PickupDate, 'Mon YYYY') AS MonthLabel,
            COUNT(b.BookingID) AS BookingsCount,
            SUM(b.TotalAmount) AS RevenueAmount
        FROM Bookings b
        WHERE b.BookingStatus NOT IN ('Cancelled')
        GROUP BY TO_CHAR(b.PickupDate, 'YYYY-MM'), TO_CHAR(b.PickupDate, 'Mon YYYY')
        ORDER BY TO_CHAR(b.PickupDate, 'YYYY-MM') ASC
        LIMIT 6
    ");
    $monthly_data = $monthly_stmt->fetchAll();
    
    $months = [];
    $bookings = [];
    $revenues = [];
    
    foreach ($monthly_data as $row) {
        $months[] = $row['MonthLabel'];
        $bookings[] = intval($row['BookingsCount']);
        $revenues[] = floatval($row['RevenueAmount']);
    }
    
    // If empty, fill with default values
    if (empty($months)) {
        $months = ['No Data'];
        $bookings = [0];
        $revenues = [0.0];
    }
    
    // 2. Vehicle Categories Distribution
    $category_stmt = $db->query("
        SELECT Category, COUNT(*) AS VehicleCount 
        FROM Vehicles 
        GROUP BY Category
    ");
    $category_data = $category_stmt->fetchAll();
    
    $categories = [];
    $cat_counts = [];
    foreach ($category_data as $row) {
        $categories[] = $row['Category'];
        $cat_counts[] = intval($row['VehicleCount']);
    }
    
    // 3. Top Rented Vehicles
    $top_veh_stmt = $db->query("
        SELECT CONCAT(Brand, ' ', Model) AS CarName, RentalsCount 
        FROM view_most_rented_vehicles 
        LIMIT 5
    ");
    $top_veh_data = $top_veh_stmt->fetchAll();
    
    $top_cars = [];
    $top_rentals = [];
    foreach ($top_veh_data as $row) {
        $top_cars[] = $row['CarName'];
        $top_rentals[] = intval($row['RentalsCount']);
    }
    
    echo json_encode([
        'months' => $months,
        'bookings' => $bookings,
        'revenues' => $revenues,
        'categories' => $categories,
        'category_counts' => $cat_counts,
        'top_cars' => $top_cars,
        'top_rentals' => $top_rentals
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}
?>
