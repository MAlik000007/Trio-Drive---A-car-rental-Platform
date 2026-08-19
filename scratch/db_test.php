<?php
// scratch/db_test.php
// Automated Verification Script for Advanced Database Components

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: text/plain');

echo "========================================================\n";
echo "DATABASE VERIFICATION SUITE - SMART CAR RENTAL SYSTEM\n";
echo "========================================================\n\n";

$db = getDBConnection();
if (!$db) {
    echo "[-] Database connection failed. Please run setup.php first.\n";
    exit;
}

$tests_passed = 0;
$tests_failed = 0;

function assertTest($name, $condition, $info = "") {
    global $tests_passed, $tests_failed;
    if ($condition) {
        echo "[+] PASSED: $name\n";
        if ($info) echo "    Details: $info\n";
        $tests_passed++;
    } else {
        echo "[-] FAILED: $name\n";
        if ($info) echo "    Error: $info\n";
        $tests_failed++;
    }
}

// ---------------------------------------------------------
// TEST 1: Basic View Querying
// ---------------------------------------------------------
echo "--- Test 1: Views Integrity check ---\n";
try {
    $res = $db->query("SELECT COUNT(*) FROM view_available_vehicles")->fetchColumn();
    assertTest("Query view_available_vehicles", true, "Available vehicles count: $res");
    
    $res2 = $db->query("SELECT COUNT(*) FROM view_insurance_expiry")->fetchColumn();
    assertTest("Query view_insurance_expiry", true, "Insurance expiration logs count: $res2");
    
    $res3 = $db->query("SELECT COUNT(*) FROM view_top_customers")->fetchColumn();
    assertTest("Query view_top_customers", true, "Top customer rankings count: $res3");
} catch (Exception $e) {
    assertTest("Query views failed", false, $e->getMessage());
}
echo "\n";

// ---------------------------------------------------------
// TEST 2: Scalar functions check
// ---------------------------------------------------------
echo "--- Test 2: Database Functions ---\n";
try {
    // CalculateRentalCost
    $stmt_cost = $db->query("SELECT CalculateRentalCost(1, 5) AS Cost");
    $cost = $stmt_cost->fetchColumn();
    assertTest("CalculateRentalCost for Vehicle 1 (5 days)", $cost == 42500, "Base cost calculated: $cost (Expected: 42500)");
    
    // CalculateLateFee
    $stmt_fee = $db->query("SELECT CalculateLateFee(1, 2) AS LateFee");
    $fee = $stmt_fee->fetchColumn();
    assertTest("CalculateLateFee for Vehicle 1 (2 days)", $fee == 25500, "Late penalty fee: $fee (Expected 1.5 * 8500 * 2 = 25500)");
    
    // VehicleAvailability
    $stmt_avail1 = $db->prepare("SELECT VehicleAvailability(1, '2026-08-01', '2026-08-05') AS Avail");
    $stmt_avail1->execute();
    $avail1 = $stmt_avail1->fetchColumn();
    assertTest("VehicleAvailability check (Free dates)", $avail1 == 1, "Vehicle 1 is available.");
} catch (Exception $e) {
    assertTest("Functions execution failed", false, $e->getMessage());
}
echo "\n";

// ---------------------------------------------------------
// TEST 3: Trigger 1 (Double Booking Prevention)
// ---------------------------------------------------------
echo "--- Test 3: Trigger 1 (Double Booking Prevention) ---\n";
try {
    // Try to book vehicle 2 on overlapping dates (Vehicle 2 is booked 2026-07-05 to 2026-07-10 in seed data)
    $stmt_book = $db->prepare("CALL BookVehicle(1, 2, '2026-07-06', '2026-07-08', 'Main', 'Main', 0.00, 2)");
    $stmt_book->execute();
    
    assertTest("Trigger 1 Overlap Booking", false, "Overlapping booking was accepted when it should have failed.");
} catch (PDOException $e) {
    $overlap_error_caught = (strpos($e->getMessage(), 'Double Booking Prevented') !== false || strpos($e->getMessage(), 'Booking Denied') !== false);
    assertTest("Trigger 1 Overlap Booking (Must fail)", $overlap_error_caught, "Double booking was correctly blocked. Message: " . $e->getMessage());
}
echo "\n";

// ---------------------------------------------------------
// TEST 4: Trigger 3 (Late Return fee calculation)
// ---------------------------------------------------------
echo "--- Test 4: Trigger 3 (Late Returns Calculator) ---\n";
try {
    // Create a new fresh booking to avoid messing with seed data
    // Daily rate for vehicle 3 is 5500
    // Book for 2 days (cost 11000)
    $db->exec("INSERT INTO Bookings (CustomerID, VehicleID, PickupDate, ReturnDate, PickupLocation, ReturnLocation, RentalDays, BookingStatus, TotalAmount, CreatedBy)
               VALUES (1, 3, '2026-07-15', '2026-07-17', 'Main', 'Main', 2, 'Confirmed', 11000.00, 2)");
    $booking_id = $db->lastInsertId();
    
    // Process return with 2 late days: ReturnDate 2026-07-17, ActualReturnDate 2026-07-19
    // Expected late fee: 1.5 * 5500 * 2 = 16500
    // Expected total: 11000 + 16500 = 27500
    $stmt_ret = $db->prepare("CALL ReturnVehicle(?, '2026-07-19', 9500)");
    $stmt_ret->execute([$booking_id]);
    
    // Check results
    $stmt_check = $db->prepare("SELECT TotalAmount, LateFee, BookingStatus FROM Bookings WHERE BookingID = ?");
    $stmt_check->execute([$booking_id]);
    $booking = $stmt_check->fetch();
    
    assertTest("Late Fee calculation check", $booking['LateFee'] == 16500, "Calculated late fee: " . $booking['LateFee'] . " (Expected: 16500)");
    assertTest("Total Amount update check", $booking['TotalAmount'] == 27500, "Updated Total Amount: " . $booking['TotalAmount'] . " (Expected: 27500)");
    assertTest("Status changed to Returned check", $booking['BookingStatus'] === 'Returned', "Booking status: " . $booking['BookingStatus']);
} catch (Exception $e) {
    assertTest("Late return test failed", false, $e->getMessage());
}
echo "\n";

// ---------------------------------------------------------
// TEST 5: Trigger 4 (Payment Auto-paid status)
// ---------------------------------------------------------
echo "--- Test 5: Trigger 4 (Payment auto Paid status) ---\n";
try {
    // Create new booking with total cost 15000
    $db->exec("INSERT INTO Bookings (CustomerID, VehicleID, PickupDate, ReturnDate, PickupLocation, ReturnLocation, RentalDays, BookingStatus, TotalAmount, CreatedBy)
               VALUES (1, 5, '2026-07-20', '2026-07-22', 'Main', 'Main', 2, 'Confirmed', 13000.00, 2)");
    $booking_id2 = $db->lastInsertId();
    
    // Log payment matching full total amount
    $stmt_pay = $db->prepare("CALL ReceivePayment(?, 13000.00, 'Card', 'TX-TEST-990')");
    $stmt_pay->execute([$booking_id2]);
    
    // Verify booking status changed to Paid automatically
    $stmt_check2 = $db->prepare("SELECT BookingStatus, PaidAmount FROM Bookings WHERE BookingID = ?");
    $stmt_check2->execute([$booking_id2]);
    $booking2 = $stmt_check2->fetch();
    
    assertTest("Paid Amount incremented check", $booking2['PaidAmount'] == 13000, "PaidAmount: " . $booking2['PaidAmount']);
    assertTest("BookingStatus auto-toggle to Paid check", $booking2['BookingStatus'] === 'Paid', "Status: " . $booking2['BookingStatus'] . " (Expected: Paid)");
} catch (Exception $e) {
    assertTest("Payment status check failed", false, $e->getMessage());
}
echo "\n";

// ---------------------------------------------------------
// TEST 6: Trigger 2 (Auto Maintenance Service Generator)
// ---------------------------------------------------------
echo "--- Test 6: Trigger 2 (Auto Maintenance) ---\n";
try {
    // Current Mileage of Vehicle 1 is 15300
    // Last completed maintenance mileage is 10000 (diff is 5300)
    // If we update CurrentMileage of Vehicle 1 to 20100, diff becomes 10100 (which exceeds 10,000 km threshold)
    // This should trigger an automatic Scheduled Maintenance insert
    $db->exec("UPDATE Vehicles SET CurrentMileage = 20100 WHERE VehicleID = 1");
    
    // Check if new maintenance record with status 'Scheduled' and type 'Routine Mileage Checkup' exists
    $stmt_maint = $db->prepare("
        SELECT COUNT(*) FROM Maintenance 
        WHERE VehicleID = 1 
          AND Status = 'Scheduled' 
          AND MaintenanceType = 'Routine Mileage Checkup'
    ");
    $stmt_maint->execute();
    $count = $stmt_maint->fetchColumn();
    
    assertTest("Auto-Maintenance Trigger check", $count > 0, "Maintenance records generated: $count");
} catch (Exception $e) {
    assertTest("Auto-maintenance test failed", false, $e->getMessage());
}
echo "\n";

echo "========================================================\n";
echo "VERIFICATION SUMMARY\n";
echo "========================================================\n";
echo "Tests Passed: $tests_passed\n";
echo "Tests Failed: $tests_failed\n";
if ($tests_failed === 0) {
    echo "Result: ALL DATABASE CORE COMPONENTS ARE FUNCTIONAL & STABLE!\n";
} else {
    echo "Result: THERE ARE PENDING DB ISSUES TO DEBUG.\n";
}
echo "========================================================\n";
?>
