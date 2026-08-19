<?php
// api/check-availability.php
// API endpoint to check vehicle availability using MySQL function

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$vehicle_id = intval($_GET['vehicle_id'] ?? 0);
$pickup_date = sanitize($_GET['pickup_date'] ?? '');
$return_date = sanitize($_GET['return_date'] ?? '');

if ($vehicle_id <= 0 || empty($pickup_date) || empty($return_date)) {
    echo json_encode(['available' => false, 'message' => 'Missing parameter values.']);
    exit;
}

try {
    $db = getDBConnection();
    
    // Call the database function
    $stmt = $db->prepare("SELECT VehicleAvailability(?, ?, ?) AS IsAvailable");
    $stmt->execute([$vehicle_id, $pickup_date, $return_date]);
    $result = $stmt->fetch();
    
    $available = (intval($result['IsAvailable'] ?? 0) === 1);
    
    // Fetch rental rate to estimate price in frontend
    $rate_stmt = $db->prepare("SELECT DailyRentalRate FROM Vehicles WHERE VehicleID = ?");
    $rate_stmt->execute([$vehicle_id]);
    $vehicle = $rate_stmt->fetch();
    $rate = floatval($vehicle['DailyRentalRate'] ?? 0.00);
    
    $days = max(1, ceil((strtotime($return_date) - strtotime($pickup_date)) / 86400));
    $estimated_cost = $rate * $days;
    
    echo json_encode([
        'available' => $available,
        'rate' => $rate,
        'days' => $days,
        'estimated_cost' => $estimated_cost,
        'message' => $available ? 'Vehicle is available!' : 'Vehicle is already booked or undergoing maintenance on those dates.'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'available' => false,
        'message' => 'Error checking availability: ' . $e->getMessage()
    ]);
}
?>
