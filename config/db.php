<?php
// config/db.php
// Database connection details using PDO

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_car_rental');

$pdo = null;

function createDBConnection() {
    // 1. Try MySQL (default for XAMPP)
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        // MySQL failed, try PostgreSQL fallback
    }

    // 2. Try PostgreSQL
    try {
        $pdo = new PDO("pgsql:host=localhost;port=5432;dbname=" . DB_NAME, "postgres", "malik", [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, array('CaseNormalizerPDOStatement'));
        return $pdo;
    } catch (PDOException $e) {
        return null;
    }
}

try {
    $pdo = createDBConnection();
} catch (Exception $e) {
    $pdo = null;
}

/**
 * Get DB Connection PDO Instance
 * @return PDO
 */
function getDBConnection() {
    global $pdo;
    if ($pdo === null) {
        $pdo = createDBConnection();
    }
    return $pdo;
}

/**
 * Custom PDOStatement to automatically map lowercase PostgreSQL keys
 * back to CamelCase keys expected by the application code.
 */
class CaseNormalizerPDOStatement extends PDOStatement {
    private function normalizeRow($row) {
        if (!is_array($row)) return $row;
        static $mapping = [
            'bookingid' => 'BookingID',
            'customerid' => 'CustomerID',
            'vehicleid' => 'VehicleID',
            'pickupdate' => 'PickupDate',
            'returndate' => 'ReturnDate',
            'actualreturndate' => 'ActualReturnDate',
            'pickuplocation' => 'PickupLocation',
            'returnlocation' => 'ReturnLocation',
            'rentaldays' => 'RentalDays',
            'bookingstatus' => 'BookingStatus',
            'totalamount' => 'TotalAmount',
            'latefee' => 'LateFee',
            'discount' => 'Discount',
            'paidamount' => 'PaidAmount',
            'createdby' => 'CreatedBy',
            'createdat' => 'CreatedAt',
            'updatedat' => 'UpdatedAt',
            'monthlabel' => 'MonthLabel',
            'revenueamount' => 'RevenueAmount',
            'vehiclecount' => 'VehicleCount',
            'carname' => 'CarName',
            'branchid' => 'BranchID',
            'branchname' => 'BranchName',
            'address' => 'Address',
            'city' => 'City',
            'phone' => 'Phone',
            'insuranceid' => 'InsuranceID',
            'provider' => 'Provider',
            'policynumber' => 'PolicyNumber',
            'coveragetype' => 'CoverageType',
            'premium' => 'Premium',
            'startdate' => 'StartDate',
            'enddate' => 'EndDate',
            'status' => 'Status',
            'registrationnumber' => 'RegistrationNumber',
            'brand' => 'Brand',
            'model' => 'Model',
            'year' => 'Year',
            'color' => 'Color',
            'fueltype' => 'FuelType',
            'transmission' => 'Transmission',
            'category' => 'Category',
            'seats' => 'Seats',
            'dailyrentalrate' => 'DailyRentalRate',
            'currentmileage' => 'CurrentMileage',
            'image' => 'Image',
            'firstname' => 'FirstName',
            'lastname' => 'LastName',
            'customername' => 'CustomerName',
            'customerphone' => 'CustomerPhone',
            'cnic' => 'CNIC',
            'drivinglicense' => 'DrivingLicense',
            'licenseexpiry' => 'LicenseExpiry',
            'email' => 'Email',
            'password' => 'Password',
            'employeeid' => 'EmployeeID',
            'role' => 'Role',
            'name' => 'Name',
            'salary' => 'Salary',
            'maintenanceid' => 'MaintenanceID',
            'maintenancedate' => 'MaintenanceDate',
            'mileage' => 'Mileage',
            'maintenancetype' => 'MaintenanceType',
            'cost' => 'Cost',
            'remarks' => 'Remarks',
            'paymentid' => 'PaymentID',
            'amount' => 'Amount',
            'paymentmethod' => 'PaymentMethod',
            'transactionid' => 'TransactionID',
            'paymentstatus' => 'PaymentStatus',
            'paymentdate' => 'PaymentDate',
            'invoicepayments' => 'InvoicePayments',
            'custaddress' => 'CustAddress',
            'custcity' => 'CustCity',
            'branchaddress' => 'BranchAddress',
            'branchphone' => 'BranchPhone',
            'totalbookings' => 'TotalBookings',
            'totaldaysrented' => 'TotalDaysRented',
            'annualutilizationratepercent' => 'AnnualUtilizationRatePercent',
            'totalrevenuegenerated' => 'TotalRevenueGenerated',
            'revenuemonth' => 'RevenueMonth',
            'transactionscount' => 'TransactionsCount',
            'totalrevenue' => 'TotalRevenue',
            'daysremaining' => 'DaysRemaining',
            'expiringstatus' => 'ExpiringStatus',
            'daysoverdue' => 'DaysOverdue',
            'bookingscount' => 'BookingsCount',
            'vehiclescount' => 'VehiclesCount',
            'employeescount' => 'EmployeesCount',
            'totalspend' => 'TotalSpend',
            'rentalscount' => 'RentalsCount'
        ];
        
        $newRow = [];
        foreach ($row as $key => $value) {
            $normalizedKey = isset($mapping[$key]) ? $mapping[$key] : $key;
            $newRow[$normalizedKey] = $value;
            if ($normalizedKey !== $key) {
                $newRow[$key] = $value;
            }
        }
        return $newRow;
    }

    public function fetch($mode = null, $cursor_orientation = PDO::FETCH_ORI_NEXT, $cursor_offset = 0) {
        $row = parent::fetch($mode ?? PDO::FETCH_ASSOC, $cursor_orientation, $cursor_offset);
        return $this->normalizeRow($row);
    }

    public function fetchAll($mode = null, ...$args) {
        $fetchMode = $mode ?? PDO::FETCH_ASSOC;
        $rows = parent::fetchAll($fetchMode, ...$args);
        if (is_array($rows) && $fetchMode === PDO::FETCH_ASSOC) {
            foreach ($rows as &$row) {
                $row = $this->normalizeRow($row);
            }
        }
        return $rows;
    }
}
?>
