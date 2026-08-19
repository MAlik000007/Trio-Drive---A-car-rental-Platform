<?php
// api/payment-handler.php
// API endpoint to process customer/staff payments via Stored Procedure ReceivePayment

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0.00);
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $transaction_id = sanitize($_POST['transaction_id'] ?? '');
    
    if ($booking_id <= 0 || $amount <= 0.00 || empty($payment_method)) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters. Please verify input.']);
        exit;
    }
    
    if (empty($transaction_id)) {
        $transaction_id = 'TXN-' . strtoupper(bin2hex(random_bytes(4)));
    }
    
    try {
        $db = getDBConnection();
        
        // Check if booking exists
        $check_stmt = $db->prepare("SELECT TotalAmount, PaidAmount FROM Bookings WHERE BookingID = ?");
        $check_stmt->execute([$booking_id]);
        $booking = $check_stmt->fetch();
        
        if (!$booking) {
            echo json_encode(['success' => false, 'message' => 'Booking ID not found.']);
            exit;
        }
        
        // Execute procedure
        $stmt = $db->prepare("CALL ReceivePayment(?, ?, ?, ?)");
        $stmt->execute([$booking_id, $amount, $payment_method, $transaction_id]);
        
        logActivity("Payment Received", "Booking ID $booking_id: amount $amount via $payment_method (TxID: $transaction_id)");
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment processed successfully!',
            'transaction_id' => $transaction_id
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to process payment: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
