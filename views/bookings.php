<?php
// views/bookings.php
// Booking wizard, pickup, return checkouts, and payment capture

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!isLoggedIn()) {
    header("Location: ../authentication/login.php");
    exit;
}

$user_type = $_SESSION['user_type'];
$user_role = $_SESSION['user_role'] ?? '';
$user_id = $_SESSION['user_id'];
$db = getDBConnection();

$error = "";
$success = "";

// ----------------------------------------------------
// POST REQUEST HANDLER (Book, Return, Pay, Cancel)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    // ACTION: Create Booking
    if ($action === 'create') {
        $customer_id = ($user_type === 'customer') ? $user_id : intval($_POST['customer_id'] ?? 0);
        $vehicle_id = intval($_POST['vehicle_id'] ?? 0);
        $pickup_date = sanitize($_POST['pickup_date'] ?? '');
        $return_date = sanitize($_POST['return_date'] ?? '');
        $pickup_loc = sanitize($_POST['pickup_location'] ?? 'Main Office');
        $return_loc = sanitize($_POST['return_location'] ?? 'Main Office');
        $discount = floatval($_POST['discount'] ?? 0.00);
        $employee_id = ($user_type === 'employee') ? $user_id : null;
        
        if ($customer_id <= 0 || $vehicle_id <= 0 || empty($pickup_date) || empty($return_date)) {
            $error = "Booking Denied: Please fill in all required fields.";
        } else {
            try {
                // Call BookVehicle Stored Procedure which executes validation checks & starts a transaction
                $stmt = $db->prepare("CALL BookVehicle(?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $customer_id, $vehicle_id, $pickup_date, $return_date,
                    $pickup_loc, $return_loc, $discount, $employee_id
                ]);
                
                $success = "Booking reserved successfully!";
                logActivity("Create Booking", "Customer $customer_id booked vehicle $vehicle_id from $pickup_date to $return_date");
            } catch (PDOException $e) {
                // Parse procedure signal errors
                $error = $e->getMessage();
            }
        }
    }
    
    // ACTION: Return Vehicle
    if ($action === 'return' && $user_type === 'employee') {
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $actual_return_date = sanitize($_POST['actual_return_date'] ?? '');
        $current_mileage = intval($_POST['current_mileage'] ?? 0);
        
        if ($booking_id <= 0 || empty($actual_return_date) || $current_mileage <= 0) {
            $error = "Return Denied: Please fill in all fields with valid values.";
        } else {
            try {
                // Call ReturnVehicle Stored Procedure which logs late returns and auto-maintenance
                $stmt = $db->prepare("CALL ReturnVehicle(?, ?, ?)");
                $stmt->execute([$booking_id, $actual_return_date, $current_mileage]);
                
                $success = "Vehicle return checkout completed! Overdue fees and maintenance triggers updated.";
                logActivity("Return Vehicle", "Processed return for Booking ID $booking_id");
            } catch (PDOException $e) {
                $error = $e->getMessage();
            }
        }
    }

    // ACTION: Process Payment
    if ($action === 'payment') {
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0.00);
        $method = sanitize($_POST['payment_method'] ?? 'Cash');
        $tx_id = sanitize($_POST['transaction_id'] ?? '');
        
        if ($booking_id <= 0 || $amount <= 0.00) {
            $error = "Payment Denied: Invalid amount value.";
        } else {
            try {
                if (empty($tx_id)) {
                    $tx_id = 'TXN-' . strtoupper(bin2hex(random_bytes(4)));
                }
                
                // Call ReceivePayment Stored Procedure
                $stmt = $db->prepare("CALL ReceivePayment(?, ?, ?, ?)");
                $stmt->execute([$booking_id, $amount, $method, $tx_id]);
                
                $success = "Payment received! Updated booking status.";
                logActivity("Log Payment", "Received payment of $amount for Booking ID $booking_id via $method");
            } catch (PDOException $e) {
                $error = "Payment logging failed: " . $e->getMessage();
            }
        }
    }
}

// ACTION: Cancel Booking (via GET request)
if (isset($_GET['cancel'])) {
    $cancel_id = intval($_GET['cancel']);
    try {
        // Retrieve Booking
        $stmt_check = $db->prepare("SELECT CustomerID, BookingStatus FROM Bookings WHERE BookingID = ?");
        $stmt_check->execute([$cancel_id]);
        $booking = $stmt_check->fetch();
        
        if ($booking) {
            // Customer can only cancel their own bookings
            if ($user_type === 'customer' && $booking['CustomerID'] !== $user_id) {
                $error = "Unauthorized cancellation attempt.";
            } elseif ($booking['BookingStatus'] === 'Cancelled' || $booking['BookingStatus'] === 'Returned') {
                $error = "Cannot cancel a booking that is already returned or cancelled.";
            } else {
                // Call Stored Procedure CancelBooking
                $stmt = $db->prepare("CALL CancelBooking(?)");
                $stmt->execute([$cancel_id]);
                $success = "Booking has been successfully cancelled.";
                logActivity("Cancel Booking", "Cancelled booking ID $cancel_id");
            }
        }
    } catch (PDOException $e) {
        $error = "Cancellation failed: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// FETCH RECORDS FOR LISTINGS
// ----------------------------------------------------
$bookings = [];
try {
    if ($user_type === 'employee') {
        // Fetch all bookings
        $q = "SELECT b.*, CONCAT(c.FirstName, ' ', c.LastName) AS CustomerName, c.Phone AS CustomerPhone,
                     v.Brand, v.Model, v.RegistrationNumber
              FROM Bookings b
              JOIN Customers c ON b.CustomerID = c.CustomerID
              JOIN Vehicles v ON b.VehicleID = v.VehicleID
              ORDER BY b.CreatedAt DESC";
        $bookings = $db->query($q)->fetchAll();
    } else {
        // Fetch bookings specific to this customer
        $stmt = $db->prepare("
            SELECT b.*, v.Brand, v.Model, v.RegistrationNumber
            FROM Bookings b
            JOIN Vehicles v ON b.VehicleID = v.VehicleID
            WHERE b.CustomerID = ?
            ORDER BY b.CreatedAt DESC
        ");
        $stmt->execute([$user_id]);
        $bookings = $stmt->fetchAll();
    }
} catch (PDOException $e) {}

// Fetch lists for forms (dropdown selectors)
$customers = [];
$vehicles = [];
try {
    // Only available vehicles can be booked
    $vehicles = $db->query("SELECT VehicleID, Brand, Model, RegistrationNumber, DailyRentalRate FROM Vehicles WHERE Status = 'Available'")->fetchAll();
    if ($user_type === 'employee') {
        $customers = $db->query("SELECT CustomerID, FirstName, LastName, DrivingLicense FROM Customers WHERE LicenseExpiry >= CURRENT_DATE")->fetchAll();
    }
} catch (PDOException $e) {}

// If a vehicle_id was passed in URL (Customer clicked "Book Now" from Fleet Catalog)
$preselected_vehicle_id = intval($_GET['vehicle_id'] ?? 0);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">
            <h2>Rental Bookings Management</h2>
            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                <?= $user_type === 'employee' ? 'Log new bookings, manage active checkouts, process returns, and log payment receipts.' : 'Create bookings and view your billing receipts.' ?>
            </p>
        </div>
        <div class="topbar-actions">
            <button id="theme-toggle-btn" class="theme-toggle-btn" title="Toggle Light/Dark Theme">
                <i class="fa-solid <?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
            </button>
            <button class="btn btn-primary" onclick="openBookingModal()">
                <i class="fa-solid fa-calendar-plus"></i> New Booking
            </button>
        </div>
    </header>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><div><?= htmlspecialchars($error) ?></div></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div><?= htmlspecialchars($success) ?></div></div>
    <?php endif; ?>

    <!-- BOOKINGS DATATABLE -->
    <section class="glass-card" data-aos="fade-up">
        <table class="datatable" style="width: 100%;">
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <?= $user_type === 'employee' ? '<th>Customer</th>' : '' ?>
                    <th>Vehicle</th>
                    <th>Pickup Date</th>
                    <th>Return Date</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $bk): ?>
                    <tr>
                        <td>#<?= $bk['BookingID'] ?></td>
                        <?php if ($user_type === 'employee'): ?>
                            <td>
                                <div><strong><?= htmlspecialchars($bk['CustomerName']) ?></strong></div>
                                <small class="text-secondary"><?= htmlspecialchars($bk['CustomerPhone']) ?></small>
                            </td>
                        <?php endif; ?>
                        <td>
                            <div><strong><?= htmlspecialchars($bk['Brand'] . ' ' . $bk['Model']) ?></strong></div>
                            <small class="text-secondary"><?= htmlspecialchars($bk['RegistrationNumber']) ?></small>
                        </td>
                        <td><?= $bk['PickupDate'] ?></td>
                        <td>
                            <div><?= $bk['ReturnDate'] ?></div>
                            <?php if ($bk['ActualReturnDate']): ?>
                                <small style="color: var(--text-secondary);">Returned: <?= $bk['ActualReturnDate'] ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><?= formatCurrency($bk['TotalAmount']) ?></div>
                            <?php if ($bk['LateFee'] > 0): ?>
                                <small style="color: var(--danger);">Late Fee: <?= formatCurrency($bk['LateFee']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= formatCurrency($bk['PaidAmount']) ?></td>
                        <td>
                            <span class="badge badge-<?= strtolower($bk['BookingStatus']) ?>"><?= $bk['BookingStatus'] ?></span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <a href="invoice.php?id=<?= $bk['BookingID'] ?>" class="btn btn-secondary btn-sm" title="Invoice Print View">
                                    <i class="fa-solid fa-file-invoice"></i> Invoice
                                </a>
                                
                                <?php if ($bk['BookingStatus'] !== 'Cancelled' && $bk['BookingStatus'] !== 'Returned'): ?>
                                    
                                    <?php if ($user_type === 'employee'): ?>
                                        <button class="btn btn-success btn-sm" onclick="openReturnModal(<?= $bk['BookingID'] ?>, '<?= $bk['ReturnDate'] ?>')" title="Process Return Checkout">
                                            <i class="fa-solid fa-car-arrow-right"></i> Return
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($bk['PaidAmount'] < $bk['TotalAmount']): ?>
                                        <button class="btn btn-gradient btn-sm" onclick="openPaymentModal(<?= $bk['BookingID'] ?>, <?= $bk['TotalAmount'] - $bk['PaidAmount'] ?>)" title="Capture Payment">
                                            <i class="fa-solid fa-wallet"></i> Pay
                                        </button>
                                    <?php endif; ?>

                                    <button class="btn btn-danger btn-sm" onclick="confirmCancel('bookings.php?cancel=<?= $bk['BookingID'] ?>')" title="Cancel Booking">
                                        <i class="fa-solid fa-ban"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- MODAL: CREATE BOOKING -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Log New Rental Booking</h3>
                <button class="modal-close" onclick="closeModal('bookingModal')">&times;</button>
            </div>
            <form method="POST" id="bookingForm">
                <input type="hidden" name="action" value="create">
                
                <?php if ($user_type === 'employee'): ?>
                    <div class="form-group">
                        <label for="customer_id">Select Customer *</label>
                        <select name="customer_id" id="customer_id" class="form-control" required>
                            <option value="">Select Customer profile (Driving license verified)</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['CustomerID'] ?>"><?= htmlspecialchars($c['FirstName'] . ' ' . $c['LastName']) ?> (Lic: <?= htmlspecialchars($c['DrivingLicense']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="vehicle_id">Select Vehicle *</label>
                    <select name="vehicle_id" id="vehicle_id" class="form-control" required onchange="checkAvailability()">
                        <option value="">Select Available Vehicle</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= $v['VehicleID'] ?>" data-rate="<?= $v['DailyRentalRate'] ?>" <?= ($preselected_vehicle_id === $v['VehicleID']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['Brand'] . ' ' . $v['Model']) ?> (Rate: <?= formatCurrency($v['DailyRentalRate']) ?>/day)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="pickup_date">Pickup Date *</label>
                        <input type="date" name="pickup_date" id="pickup_date" class="form-control" min="<?= date('Y-m-d') ?>" required onchange="checkAvailability()">
                    </div>
                    <div class="form-group">
                        <label for="return_date">Return Date *</label>
                        <input type="date" name="return_date" id="return_date" class="form-control" min="<?= date('Y-m-d') ?>" required onchange="checkAvailability()">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="pickup_location">Pickup Location</label>
                        <input type="text" name="pickup_location" id="pickup_location" class="form-control" value="Main Branch Office">
                    </div>
                    <div class="form-group">
                        <label for="return_location">Return Location</label>
                        <input type="text" name="return_location" id="return_location" class="form-control" value="Main Branch Office">
                    </div>
                </div>

                <?php if ($user_type === 'employee'): ?>
                    <div class="form-group" style="max-width: 50%;">
                        <label for="discount">Discount Amount (Rs.)</label>
                        <input type="number" name="discount" id="discount" class="form-control" value="0.00" step="0.01" min="0" oninput="calculateEstimates()">
                    </div>
                <?php endif; ?>

                <!-- ESTIMATES DISPLAY (Glass container) -->
                <div id="availabilityAlert" class="alert" style="display: none; margin-bottom: 20px;"></div>
                
                <div style="background: rgba(37, 99, 235, 0.05); border: 1px dashed var(--border-color); padding: 16px; border-radius: 12px; margin-bottom: 20px; display: none;" id="estimatesContainer">
                    <h5 style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-secondary); margin-bottom: 10px;">Billing Estimate</h5>
                    <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 6px;">
                        <span>Rental Cost (<span id="calcDays">0</span> days):</span>
                        <strong id="calcBaseCost">Rs. 0.00</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 6px; color: var(--danger);" id="calcDiscountRow">
                        <span>Discount:</span>
                        <strong id="calcDiscount">Rs. 0.00</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 1.05rem; font-weight: 600; border-top: 1px solid var(--border-color); padding-top: 10px; margin-top: 10px;">
                        <span>Estimated Total:</span>
                        <strong style="color: var(--primary);" id="calcGrandTotal">Rs. 0.00</strong>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('bookingModal')">Cancel</button>
                    <button type="submit" class="btn btn-gradient" id="submitBookingBtn" disabled>Process Reservation</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: RETURN VEHICLE -->
    <div id="returnModal" class="modal">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h3 class="modal-title">Process Return Checkout</h3>
                <button class="modal-close" onclick="closeModal('returnModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="return">
                <input type="hidden" name="booking_id" id="return_booking_id" value="0">
                
                <div class="form-group">
                    <label for="actual_return_date">Actual Return Date *</label>
                    <input type="date" name="actual_return_date" id="actual_return_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label for="current_mileage">Current Odometer Mileage (km) *</label>
                    <input type="number" name="current_mileage" id="current_mileage" class="form-control" placeholder="Enter vehicle mileage reading" required min="1">
                    <small style="color: var(--text-secondary); display: block; margin-top: 5px;">
                        Must be higher than vehicle's mileage check-out reading. Triggers late fees if dates exceed return limit.
                    </small>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('returnModal')">Cancel</button>
                    <button type="submit" class="btn btn-success">Checkout Return</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: LOG PAYMENT -->
    <div id="paymentModal" class="modal">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h3 class="modal-title">Record Payment Receipt</h3>
                <button class="modal-close" onclick="closeModal('paymentModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="payment">
                <input type="hidden" name="booking_id" id="payment_booking_id" value="0">
                
                <div class="form-group">
                    <label for="amount">Payment Amount (Rs.) *</label>
                    <input type="number" name="amount" id="payment_amount" class="form-control" step="0.01" min="0.01" required>
                </div>

                <div class="form-group">
                    <label for="payment_method">Payment Method *</label>
                    <select name="payment_method" id="payment_method" class="form-control" required>
                        <option value="Cash">Cash</option>
                        <option value="Card">Credit/Debit Card</option>
                        <option value="Bank Transfer">Bank Wire Transfer</option>
                        <option value="Online Payment">Online Payment Gateway</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="transaction_id">Transaction / Reference ID (Optional)</label>
                    <input type="text" name="transaction_id" id="transaction_id" class="form-control" placeholder="TXN-XXXXXX">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('paymentModal')">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Post Payment</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    function openBookingModal() {
        document.getElementById('bookingForm').reset();
        document.getElementById('availabilityAlert').style.display = 'none';
        document.getElementById('estimatesContainer').style.display = 'none';
        document.getElementById('submitBookingBtn').disabled = true;
        openModal('bookingModal');
        
        // Handle preselection if any
        <?php if ($preselected_vehicle_id > 0): ?>
            document.getElementById('vehicle_id').value = '<?= $preselected_vehicle_id ?>';
            checkAvailability();
        <?php endif; ?>
    }

    function openReturnModal(bookingId, returnDate) {
        document.getElementById('return_booking_id').value = bookingId;
        // Fetch current vehicle mileage reading to set as min
        openModal('returnModal');
    }

    function openPaymentModal(bookingId, balanceAmount) {
        document.getElementById('payment_booking_id').value = bookingId;
        document.getElementById('payment_amount').value = balanceAmount.toFixed(2);
        document.getElementById('payment_amount').max = balanceAmount.toFixed(2);
        openModal('paymentModal');
    }

    function confirmCancel(url) {
        Swal.fire({
            title: 'Cancel Booking?',
            text: 'Are you sure you want to cancel this booking? This will restore vehicle availability.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            cancelButtonColor: '#64748B',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    }

    // Ajax check availability
    function checkAvailability() {
        const vehicleId = document.getElementById('vehicle_id').value;
        const pickupDate = document.getElementById('pickup_date').value;
        const returnDate = document.getElementById('return_date').value;
        
        if (!vehicleId || !pickupDate || !returnDate) {
            document.getElementById('availabilityAlert').style.display = 'none';
            document.getElementById('estimatesContainer').style.display = 'none';
            document.getElementById('submitBookingBtn').disabled = true;
            return;
        }

        // Validate dates
        if (new Date(returnDate) <= new Date(pickupDate)) {
            const alert = document.getElementById('availabilityAlert');
            alert.className = 'alert alert-danger';
            alert.innerHTML = '<i class="fa-solid fa-circle-xmark"></i><div>Return Date must be after Pickup Date.</div>';
            alert.style.display = 'flex';
            document.getElementById('estimatesContainer').style.display = 'none';
            document.getElementById('submitBookingBtn').disabled = true;
            return;
        }

        $.ajax({
            url: '../api/check-availability.php',
            method: 'GET',
            data: {
                vehicle_id: vehicleId,
                pickup_date: pickupDate,
                return_date: returnDate
            },
            success: function(response) {
                const alert = document.getElementById('availabilityAlert');
                alert.style.display = 'flex';
                
                if (response.available) {
                    alert.className = 'alert alert-success';
                    alert.innerHTML = `<i class="fa-solid fa-circle-check"></i><div>${response.message}</div>`;
                    document.getElementById('submitBookingBtn').disabled = false;
                    
                    // Show billing estimates
                    calculateEstimates();
                } else {
                    alert.className = 'alert alert-danger';
                    alert.innerHTML = `<i class="fa-solid fa-circle-xmark"></i><div>${response.message}</div>`;
                    document.getElementById('submitBookingBtn').disabled = true;
                    document.getElementById('estimatesContainer').style.display = 'none';
                }
            }
        });
    }

    function calculateEstimates() {
        const select = document.getElementById('vehicle_id');
        const rate = parseFloat(select.options[select.selectedIndex].getAttribute('data-rate'));
        const pickupDate = document.getElementById('pickup_date').value;
        const returnDate = document.getElementById('return_date').value;
        
        if (!rate || !pickupDate || !returnDate) return;

        const diffTime = Math.abs(new Date(returnDate) - new Date(pickupDate));
        const diffDays = Math.max(1, ceilDays(diffTime / (1000 * 60 * 60 * 24)));
        
        const baseCost = rate * diffDays;
        
        let discount = 0;
        const discountInput = document.getElementById('discount');
        if (discountInput) {
            discount = parseFloat(discountInput.value) || 0;
        }
        
        const grandTotal = Math.max(0, baseCost - discount);
        
        document.getElementById('calcDays').innerText = diffDays;
        document.getElementById('calcBaseCost').innerText = formatPKR(baseCost);
        document.getElementById('calcDiscount').innerText = formatPKR(discount);
        document.getElementById('calcGrandTotal').innerText = formatPKR(grandTotal);
        
        document.getElementById('estimatesContainer').style.display = 'block';
    }

    function ceilDays(val) {
        return Math.ceil(val);
    }

    function formatPKR(val) {
        return 'Rs. ' + val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
