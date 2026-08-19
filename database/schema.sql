-- Smart Vehicle Rental Management System Database Schema
-- Normalization: 3NF compliant

CREATE DATABASE IF NOT EXISTS smart_car_rental;
USE smart_car_rental;

-- Disable foreign key checks to safely recreate tables if setup is run again
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS Payments;
DROP TABLE IF EXISTS Bookings;
DROP TABLE IF EXISTS Maintenance;
DROP TABLE IF EXISTS Vehicles;
DROP TABLE IF EXISTS Customers;
DROP TABLE IF EXISTS Employees;
DROP TABLE IF EXISTS Insurance;
DROP TABLE IF EXISTS Branches;

DROP FUNCTION IF EXISTS CalculateRentalCost;
DROP FUNCTION IF EXISTS CalculateLateFee;
DROP FUNCTION IF EXISTS VehicleAvailability;
DROP FUNCTION IF EXISTS TotalRevenue;
DROP FUNCTION IF EXISTS CustomerHistory;

DROP PROCEDURE IF EXISTS BookVehicle;
DROP PROCEDURE IF EXISTS ReturnVehicle;
DROP PROCEDURE IF EXISTS CancelBooking;
DROP PROCEDURE IF EXISTS ScheduleMaintenance;
DROP PROCEDURE IF EXISTS GenerateInvoice;
DROP PROCEDURE IF EXISTS AddVehicle;
DROP PROCEDURE IF EXISTS RegisterCustomer;
DROP PROCEDURE IF EXISTS ReceivePayment;

SET FOREIGN_KEY_CHECKS = 1;

-- ==========================================
-- 1. Branches Table
-- ==========================================
CREATE TABLE Branches (
    BranchID INT AUTO_INCREMENT PRIMARY KEY,
    BranchName VARCHAR(100) NOT NULL UNIQUE,
    Address VARCHAR(255) NOT NULL,
    City VARCHAR(100) NOT NULL,
    Phone VARCHAR(20) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- 2. Insurance Table
-- ==========================================
CREATE TABLE Insurance (
    InsuranceID INT AUTO_INCREMENT PRIMARY KEY,
    Provider VARCHAR(100) NOT NULL,
    PolicyNumber VARCHAR(100) NOT NULL UNIQUE,
    CoverageType VARCHAR(100) NOT NULL,
    Premium DECIMAL(10, 2) NOT NULL CHECK (Premium >= 0),
    StartDate DATE NOT NULL,
    EndDate DATE NOT NULL,
    Status ENUM('Active', 'Expired', 'Expiring') NOT NULL DEFAULT 'Active',
    CONSTRAINT chk_insurance_dates CHECK (StartDate <= EndDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- 3. Vehicles Table
-- ==========================================
CREATE TABLE Vehicles (
    VehicleID INT AUTO_INCREMENT PRIMARY KEY,
    RegistrationNumber VARCHAR(20) NOT NULL UNIQUE,
    Brand VARCHAR(50) NOT NULL,
    Model VARCHAR(50) NOT NULL,
    Year INT NOT NULL CHECK (Year >= 1886),
    Color VARCHAR(30) NOT NULL,
    FuelType ENUM('Petrol', 'Diesel', 'Hybrid', 'Electric') NOT NULL,
    Transmission ENUM('Automatic', 'Manual') NOT NULL,
    Category ENUM('Sedan', 'SUV', 'Hatchback', 'Luxury', 'Van') NOT NULL,
    Seats INT NOT NULL CHECK (Seats > 0),
    DailyRentalRate DECIMAL(10, 2) NOT NULL CHECK (DailyRentalRate > 0),
    CurrentMileage INT NOT NULL DEFAULT 0 CHECK (CurrentMileage >= 0),
    Status ENUM('Available', 'Booked', 'Maintenance', 'Insurance Expiring') NOT NULL DEFAULT 'Available',
    InsuranceID INT NULL,
    BranchID INT NOT NULL,
    Image VARCHAR(255) DEFAULT 'default_car.png',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (InsuranceID) REFERENCES Insurance(InsuranceID) ON DELETE SET NULL,
    FOREIGN KEY (BranchID) REFERENCES Branches(BranchID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- 4. Customers Table
-- ==========================================
CREATE TABLE Customers (
    CustomerID INT AUTO_INCREMENT PRIMARY KEY,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL,
    CNIC VARCHAR(15) NOT NULL UNIQUE,
    DrivingLicense VARCHAR(30) NOT NULL UNIQUE,
    LicenseExpiry DATE NOT NULL,
    Phone VARCHAR(20) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NULL, -- Nullable to support offline-only customers
    Address VARCHAR(255) NOT NULL,
    City VARCHAR(100) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- 5. Employees Table
-- ==========================================
CREATE TABLE Employees (
    EmployeeID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Phone VARCHAR(20) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Role ENUM('Admin', 'Employee') NOT NULL DEFAULT 'Employee',
    Password VARCHAR(255) NOT NULL,
    Salary DECIMAL(10, 2) NOT NULL CHECK (Salary >= 0),
    BranchID INT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (BranchID) REFERENCES Branches(BranchID) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- 6. Bookings Table
-- ==========================================
CREATE TABLE Bookings (
    BookingID INT AUTO_INCREMENT PRIMARY KEY,
    CustomerID INT NOT NULL,
    VehicleID INT NOT NULL,
    PickupDate DATE NOT NULL,
    ReturnDate DATE NOT NULL,
    ActualReturnDate DATE NULL,
    PickupLocation VARCHAR(255) NOT NULL,
    ReturnLocation VARCHAR(255) NOT NULL,
    RentalDays INT NOT NULL CHECK (RentalDays > 0),
    BookingStatus ENUM('Pending', 'Confirmed', 'Active', 'Returned', 'Cancelled', 'Paid') NOT NULL DEFAULT 'Pending',
    TotalAmount DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (TotalAmount >= 0),
    LateFee DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (LateFee >= 0),
    Discount DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (Discount >= 0),
    PaidAmount DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (PaidAmount >= 0),
    CreatedBy INT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_booking_dates CHECK (PickupDate <= ReturnDate),
    CONSTRAINT chk_actual_return CHECK (ActualReturnDate IS NULL OR ActualReturnDate >= PickupDate),
    FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID) ON DELETE RESTRICT,
    FOREIGN KEY (VehicleID) REFERENCES Vehicles(VehicleID) ON DELETE RESTRICT,
    FOREIGN KEY (CreatedBy) REFERENCES Employees(EmployeeID) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- 7. Payments Table
-- ==========================================
CREATE TABLE Payments (
    PaymentID INT AUTO_INCREMENT PRIMARY KEY,
    BookingID INT NOT NULL,
    Amount DECIMAL(10, 2) NOT NULL CHECK (Amount > 0),
    PaymentMethod ENUM('Cash', 'Card', 'Bank Transfer', 'Online Payment') NOT NULL,
    TransactionID VARCHAR(100) NULL UNIQUE,
    PaymentStatus ENUM('Pending', 'Paid', 'Failed') NOT NULL DEFAULT 'Pending',
    PaymentDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (BookingID) REFERENCES Bookings(BookingID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- 8. Maintenance Table
-- ==========================================
CREATE TABLE Maintenance (
    MaintenanceID INT AUTO_INCREMENT PRIMARY KEY,
    VehicleID INT NOT NULL,
    MaintenanceDate DATE NOT NULL,
    Mileage INT NOT NULL CHECK (Mileage >= 0),
    MaintenanceType VARCHAR(100) NOT NULL,
    Cost DECIMAL(10, 2) NOT NULL CHECK (Cost >= 0),
    Status ENUM('Scheduled', 'In Progress', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
    Remarks TEXT NULL,
    FOREIGN KEY (VehicleID) REFERENCES Vehicles(VehicleID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- Database Indexes for Optimization
-- ==========================================
CREATE INDEX idx_vehicle_status_branch ON Vehicles (Status, BranchID);
CREATE INDEX idx_bookings_dates ON Bookings (PickupDate, ReturnDate, BookingStatus);
CREATE INDEX idx_payments_booking ON Payments (BookingID, PaymentStatus);
CREATE INDEX idx_maintenance_vehicle ON Maintenance (VehicleID, Status);
CREATE INDEX idx_customer_email ON Customers (Email);
CREATE INDEX idx_employee_email ON Employees (Email);

-- ==========================================
-- DATABASE FUNCTIONS
-- ==========================================
DELIMITER //

-- Function: CalculateRentalCost
CREATE FUNCTION CalculateRentalCost(v_id INT, r_days INT)
RETURNS DECIMAL(10, 2)
DETERMINISTIC
BEGIN
    DECLARE rate DECIMAL(10, 2);
    SELECT DailyRentalRate INTO rate FROM Vehicles WHERE VehicleID = v_id;
    RETURN COALESCE(rate, 0.00) * r_days;
END //

-- Function: CalculateLateFee
CREATE FUNCTION CalculateLateFee(v_id INT, l_days INT)
RETURNS DECIMAL(10, 2)
DETERMINISTIC
BEGIN
    DECLARE rate DECIMAL(10, 2);
    SELECT DailyRentalRate INTO rate FROM Vehicles WHERE VehicleID = v_id;
    RETURN 1.5 * COALESCE(rate, 0.00) * l_days;
END //

-- Function: VehicleAvailability
CREATE FUNCTION VehicleAvailability(v_id INT, p_date DATE, r_date DATE)
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE is_avail INT DEFAULT 1;
    -- Check if vehicle is under maintenance or insurance expiring
    DECLARE v_status VARCHAR(30);
    SELECT Status INTO v_status FROM Vehicles WHERE VehicleID = v_id;
    
    IF v_status = 'Maintenance' THEN
        RETURN 0;
    END IF;

    -- Check overlap with existing active/confirmed bookings
    IF EXISTS (
        SELECT 1 FROM Bookings
        WHERE VehicleID = v_id
          AND BookingStatus NOT IN ('Cancelled', 'Returned')
          AND (p_date <= ReturnDate AND r_date >= PickupDate)
    ) THEN
        SET is_avail = 0;
    END IF;
    
    RETURN is_avail;
END //

-- Function: TotalRevenue
CREATE FUNCTION TotalRevenue(s_date DATE, e_date DATE)
RETURNS DECIMAL(15, 2)
DETERMINISTIC
BEGIN
    DECLARE rev DECIMAL(15, 2);
    SELECT SUM(Amount) INTO rev FROM Payments
    WHERE PaymentStatus = 'Paid'
      AND DATE(PaymentDate) BETWEEN s_date AND e_date;
    RETURN COALESCE(rev, 0.00);
END //

-- Function: CustomerHistory
CREATE FUNCTION CustomerHistory(c_id INT)
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE count_bookings INT;
    SELECT COUNT(*) INTO count_bookings FROM Bookings
    WHERE CustomerID = c_id AND BookingStatus = 'Returned';
    RETURN count_bookings;
END //

DELIMITER ;

-- ==========================================
-- DATABASE TRIGGERS
-- ==========================================
DELIMITER //

-- Trigger 1: Prevent double booking (BEFORE INSERT)
CREATE TRIGGER trg_prevent_double_booking_insert
BEFORE INSERT ON Bookings
FOR EACH ROW
BEGIN
    -- Check overlaps
    IF EXISTS (
        SELECT 1 FROM Bookings
        WHERE VehicleID = new.VehicleID
          AND BookingStatus NOT IN ('Cancelled', 'Returned')
          AND (new.PickupDate <= ReturnDate AND new.ReturnDate >= PickupDate)
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Double Booking Prevented: Vehicle is already booked for these dates.';
    END IF;
    
    -- Check vehicle status
    IF (SELECT Status FROM Vehicles WHERE VehicleID = new.VehicleID) = 'Maintenance' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Booking Rejected: Vehicle is currently under Maintenance.';
    END IF;
END //

-- Trigger 1b: Prevent double booking (BEFORE UPDATE)
CREATE TRIGGER trg_prevent_double_booking_update
BEFORE UPDATE ON Bookings
FOR EACH ROW
BEGIN
    -- Only run check if dates or status are changing and booking is not being cancelled/returned
    IF (new.PickupDate <> old.PickupDate OR new.ReturnDate <> old.ReturnDate OR new.VehicleID <> old.VehicleID) 
       AND new.BookingStatus NOT IN ('Cancelled', 'Returned') THEN
        IF EXISTS (
            SELECT 1 FROM Bookings
            WHERE VehicleID = new.VehicleID
              AND BookingID <> new.BookingID
              AND BookingStatus NOT IN ('Cancelled', 'Returned')
              AND (new.PickupDate <= ReturnDate AND new.ReturnDate >= PickupDate)
        ) THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Double Booking Prevented: Vehicle is already booked for these dates.';
        END IF;
    END IF;
END //

-- Trigger 2: Auto maintenance (AFTER UPDATE on Vehicles)
CREATE TRIGGER trg_auto_maintenance
AFTER UPDATE ON Vehicles
FOR EACH ROW
BEGIN
    DECLARE last_maint_mileage INT DEFAULT 0;
    
    -- If mileage is updated
    IF new.CurrentMileage <> old.CurrentMileage THEN
        -- Get mileage at last completed maintenance
        SELECT COALESCE(MAX(Mileage), 0) INTO last_maint_mileage 
        FROM Maintenance 
        WHERE VehicleID = new.VehicleID AND Status = 'Completed';
        
        -- Check if exceeded 10,000 km since last completed maintenance
        IF (new.CurrentMileage - last_maint_mileage) >= 10000 THEN
            -- Check if maintenance is already scheduled or in progress to prevent duplicates
            IF NOT EXISTS (
                SELECT 1 FROM Maintenance 
                WHERE VehicleID = new.VehicleID AND Status IN ('Scheduled', 'In Progress')
            ) THEN
                INSERT INTO Maintenance (VehicleID, MaintenanceDate, Mileage, MaintenanceType, Cost, Status, Remarks)
                VALUES (new.VehicleID, CURDATE(), new.CurrentMileage, 'Routine Mileage Checkup', 0.00, 'Scheduled', 'Auto-generated: Exceeded 10,000 km mileage threshold since last service.');
            END IF;
        END IF;
    END IF;
END //

-- Trigger 3: Late return (BEFORE UPDATE on Bookings)
CREATE TRIGGER trg_late_return
BEFORE UPDATE ON Bookings
FOR EACH ROW
BEGIN
    DECLARE daily_rate DECIMAL(10,2);
    DECLARE late_days INT DEFAULT 0;
    
    -- When ActualReturnDate is filled for the first time
    IF new.ActualReturnDate IS NOT NULL AND old.ActualReturnDate IS NULL THEN
        IF new.ActualReturnDate > new.ReturnDate THEN
            SELECT DailyRentalRate INTO daily_rate FROM Vehicles WHERE VehicleID = new.VehicleID;
            SET late_days = DATEDIFF(new.ActualReturnDate, new.ReturnDate);
            
            -- Formula: 1.5 * Daily Rate * Late Days
            SET new.LateFee = 1.5 * daily_rate * late_days;
            SET new.TotalAmount = (daily_rate * new.RentalDays) + new.LateFee - new.Discount;
        END IF;
        
        -- Auto-set booking status to Returned if it wasn't cancelled
        IF new.BookingStatus NOT IN ('Cancelled') THEN
            SET new.BookingStatus = 'Returned';
        END IF;
    END IF;
    
    -- Trigger 4 condition check inside BEFORE UPDATE: if PaidAmount >= TotalAmount
    IF new.PaidAmount >= new.TotalAmount AND new.TotalAmount > 0.00 AND new.BookingStatus NOT IN ('Cancelled', 'Returned') THEN
        SET new.BookingStatus = 'Paid';
    END IF;
END //

-- Trigger 4: Payment Status (AFTER INSERT on Payments)
CREATE TRIGGER trg_payment_after_insert
AFTER INSERT ON Payments
FOR EACH ROW
BEGIN
    IF new.PaymentStatus = 'Paid' THEN
        -- Increment PaidAmount on Booking
        UPDATE Bookings
        SET PaidAmount = PaidAmount + new.Amount
        WHERE BookingID = new.BookingID;
    END IF;
END //

-- Trigger 4b: Payment Status (AFTER UPDATE on Payments)
CREATE TRIGGER trg_payment_after_update
AFTER UPDATE ON Payments
FOR EACH ROW
BEGIN
    DECLARE diff DECIMAL(10,2) DEFAULT 0.00;
    
    IF old.PaymentStatus = 'Paid' AND new.PaymentStatus <> 'Paid' THEN
        SET diff = -old.Amount;
    ELSEIF old.PaymentStatus <> 'Paid' AND new.PaymentStatus = 'Paid' THEN
        SET diff = new.Amount;
    ELSEIF old.PaymentStatus = 'Paid' AND new.PaymentStatus = 'Paid' AND old.Amount <> new.Amount THEN
        SET diff = new.Amount - old.Amount;
    END IF;
    
    IF diff <> 0.00 THEN
        UPDATE Bookings
        SET PaidAmount = PaidAmount + diff
        WHERE BookingID = new.BookingID;
    END IF;
END //

-- Trigger 5: Insurance Expiry check (AFTER INSERT & AFTER UPDATE on Insurance)
CREATE TRIGGER trg_insurance_after_insert
AFTER INSERT ON Insurance
FOR EACH ROW
BEGIN
    IF new.Status = 'Active' AND new.EndDate <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN
        UPDATE Vehicles 
        SET Status = 'Insurance Expiring' 
        WHERE InsuranceID = new.InsuranceID AND Status = 'Available';
    END IF;
END //

CREATE TRIGGER trg_insurance_after_update
AFTER UPDATE ON Insurance
FOR EACH ROW
BEGIN
    IF new.Status = 'Active' AND new.EndDate <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN
        UPDATE Vehicles 
        SET Status = 'Insurance Expiring' 
        WHERE InsuranceID = new.InsuranceID AND Status = 'Available';
    ELSEIF new.EndDate > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN
        UPDATE Vehicles 
        SET Status = 'Available' 
        WHERE InsuranceID = new.InsuranceID AND Status = 'Insurance Expiring';
    END IF;
END //

DELIMITER ;

-- ==========================================
-- STORED PROCEDURES
-- ==========================================
DELIMITER //

-- Procedure: BookVehicle
CREATE PROCEDURE BookVehicle(
    IN p_customer_id INT,
    IN p_vehicle_id INT,
    IN p_pickup_date DATE,
    IN p_return_date DATE,
    IN p_pickup_loc VARCHAR(255),
    IN p_return_loc VARCHAR(255),
    IN p_discount DECIMAL(10,2),
    IN p_employee_id INT
)
BEGIN
    DECLARE v_rate DECIMAL(10,2);
    DECLARE v_days INT;
    DECLARE v_cost DECIMAL(10,2);
    DECLARE v_total DECIMAL(10,2);
    DECLARE v_lic_expiry DATE;
    DECLARE v_ins_status VARCHAR(30);
    DECLARE v_ins_end DATE;
    
    -- Start Transaction
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- 1. Check Customer Driving License expiry
    SELECT LicenseExpiry INTO v_lic_expiry FROM Customers WHERE CustomerID = p_customer_id;
    IF v_lic_expiry < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking Denied: Customer driving license is expired.';
    END IF;
    
    -- 2. Check Vehicle availability
    IF VehicleAvailability(p_vehicle_id, p_pickup_date, p_return_date) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking Denied: Vehicle is not available for the selected dates.';
    END IF;
    
    -- 3. Check Insurance active
    SELECT i.Status, i.EndDate INTO v_ins_status, v_ins_end 
    FROM Vehicles v
    JOIN Insurance i ON v.InsuranceID = i.InsuranceID
    WHERE v.VehicleID = p_vehicle_id;
    
    IF v_ins_status <> 'Active' OR v_ins_end < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking Denied: Vehicle does not have an active insurance policy.';
    END IF;
    
    -- 4. Calculate total amount
    SET v_days = DATEDIFF(p_return_date, p_pickup_date);
    IF v_days <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking Denied: Return date must be after pickup date.';
    END IF;
    
    SET v_cost = CalculateRentalCost(p_vehicle_id, v_days);
    SET v_total = v_cost - COALESCE(p_discount, 0.00);
    IF v_total < 0.00 THEN
        SET v_total = 0.00;
    END IF;
    
    -- 5. Insert Booking record
    INSERT INTO Bookings (
        CustomerID, VehicleID, PickupDate, ReturnDate, PickupLocation, ReturnLocation, 
        RentalDays, BookingStatus, TotalAmount, Discount, CreatedBy
    )
    VALUES (
        p_customer_id, p_vehicle_id, p_pickup_date, p_return_date, p_pickup_loc, p_return_loc,
        v_days, 'Confirmed', v_total, COALESCE(p_discount, 0.00), p_employee_id
    );
    
    -- 6. Update Vehicle Status
    UPDATE Vehicles SET Status = 'Booked' WHERE VehicleID = p_vehicle_id;
    
    COMMIT;
END //

-- Procedure: ReturnVehicle
CREATE PROCEDURE ReturnVehicle(
    IN p_booking_id INT,
    IN p_actual_return_date DATE,
    IN p_current_mileage INT
)
BEGIN
    DECLARE v_vehicle_id INT;
    DECLARE v_old_mileage INT;
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    -- Check booking details
    SELECT VehicleID INTO v_vehicle_id FROM Bookings WHERE BookingID = p_booking_id;
    SELECT CurrentMileage INTO v_old_mileage FROM Vehicles WHERE VehicleID = v_vehicle_id;
    
    IF p_current_mileage < v_old_mileage THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Return Rejected: Entered mileage is less than the current mileage.';
    END IF;
    
    -- 1. Update Booking (Triggers will calculate late fees and set BookingStatus = 'Returned')
    UPDATE Bookings 
    SET ActualReturnDate = p_actual_return_date
    WHERE BookingID = p_booking_id;
    
    -- 2. Update Vehicle Status & Mileage (This triggers auto maintenance if mileage logic matches)
    UPDATE Vehicles 
    SET Status = 'Available', CurrentMileage = p_current_mileage 
    WHERE VehicleID = v_vehicle_id;
    
    COMMIT;
END //

-- Procedure: CancelBooking
CREATE PROCEDURE CancelBooking(IN p_booking_id INT)
BEGIN
    DECLARE v_vehicle_id INT;
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    SELECT VehicleID INTO v_vehicle_id FROM Bookings WHERE BookingID = p_booking_id;
    
    -- Update Booking Status to Cancelled
    UPDATE Bookings SET BookingStatus = 'Cancelled' WHERE BookingID = p_booking_id;
    
    -- Make Vehicle Available again
    UPDATE Vehicles SET Status = 'Available' WHERE VehicleID = v_vehicle_id;
    
    COMMIT;
END //

-- Procedure: ScheduleMaintenance
CREATE PROCEDURE ScheduleMaintenance(
    IN p_vehicle_id INT,
    IN p_maint_date DATE,
    IN p_type VARCHAR(100),
    IN p_cost DECIMAL(10,2),
    IN p_remarks TEXT
)
BEGIN
    DECLARE v_mileage INT;
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    SELECT CurrentMileage INTO v_mileage FROM Vehicles WHERE VehicleID = p_vehicle_id;
    
    -- Insert Maintenance
    INSERT INTO Maintenance (VehicleID, MaintenanceDate, Mileage, MaintenanceType, Cost, Status, Remarks)
    VALUES (p_vehicle_id, p_maint_date, v_mileage, p_type, p_cost, 'Scheduled', p_remarks);
    
    -- Update Vehicle Status
    UPDATE Vehicles SET Status = 'Maintenance' WHERE VehicleID = p_vehicle_id;
    
    COMMIT;
END //

-- Procedure: GenerateInvoice
CREATE PROCEDURE GenerateInvoice(IN p_booking_id INT)
BEGIN
    SELECT 
        b.BookingID, b.PickupDate, b.ReturnDate, b.ActualReturnDate, b.PickupLocation, b.ReturnLocation, 
        b.RentalDays, b.BookingStatus, b.TotalAmount, b.LateFee, b.Discount, b.PaidAmount, b.CreatedAt,
        c.FirstName, c.LastName, c.Email, c.Phone, c.CNIC, c.Address AS CustAddress, c.City AS CustCity,
        v.RegistrationNumber, v.Brand, v.Model, v.Color, v.Category, v.DailyRentalRate,
        br.BranchName, br.Address AS BranchAddress, br.Phone AS BranchPhone,
        (SELECT JSON_ARRAYAGG(
            JSON_OBJECT(
                'PaymentID', p.PaymentID,
                'Amount', p.Amount,
                'PaymentMethod', p.PaymentMethod,
                'TransactionID', p.TransactionID,
                'PaymentStatus', p.PaymentStatus,
                'PaymentDate', p.PaymentDate
            )
        ) FROM Payments p WHERE p.BookingID = b.BookingID) AS InvoicePayments
    FROM Bookings b
    JOIN Customers c ON b.CustomerID = c.CustomerID
    JOIN Vehicles v ON b.VehicleID = v.VehicleID
    JOIN Branches br ON v.BranchID = br.BranchID
    WHERE b.BookingID = p_booking_id;
END //

-- Procedure: AddVehicle
CREATE PROCEDURE AddVehicle(
    IN p_reg_num VARCHAR(20),
    IN p_brand VARCHAR(50),
    IN p_model VARCHAR(50),
    IN p_year INT,
    IN p_color VARCHAR(30),
    IN p_fuel VARCHAR(20),
    IN p_trans VARCHAR(20),
    IN p_cat VARCHAR(20),
    IN p_seats INT,
    IN p_rate DECIMAL(10,2),
    IN p_mileage INT,
    IN p_ins_id INT,
    IN p_branch_id INT,
    IN p_image VARCHAR(255)
)
BEGIN
    INSERT INTO Vehicles (RegistrationNumber, Brand, Model, Year, Color, FuelType, Transmission, Category, Seats, DailyRentalRate, CurrentMileage, Status, InsuranceID, BranchID, Image)
    VALUES (p_reg_num, p_brand, p_model, p_year, p_color, p_fuel, p_trans, p_cat, p_seats, p_rate, p_mileage, 'Available', p_ins_id, p_branch_id, p_image);
END //

-- Procedure: RegisterCustomer
CREATE PROCEDURE RegisterCustomer(
    IN p_fname VARCHAR(50),
    IN p_lname VARCHAR(50),
    IN p_cnic VARCHAR(15),
    IN p_license VARCHAR(30),
    IN p_lic_exp DATE,
    IN p_phone VARCHAR(20),
    IN p_email VARCHAR(100),
    IN p_password VARCHAR(255),
    IN p_address VARCHAR(255),
    IN p_city VARCHAR(100)
)
BEGIN
    INSERT INTO Customers (FirstName, LastName, CNIC, DrivingLicense, LicenseExpiry, Phone, Email, Password, Address, City)
    VALUES (p_fname, p_lname, p_cnic, p_license, p_lic_exp, p_phone, p_email, p_password, p_address, p_city);
END //

-- Procedure: ReceivePayment
CREATE PROCEDURE ReceivePayment(
    IN p_booking_id INT,
    IN p_amount DECIMAL(10,2),
    IN p_method VARCHAR(30),
    IN p_tx_id VARCHAR(100)
)
BEGIN
    INSERT INTO Payments (BookingID, Amount, PaymentMethod, TransactionID, PaymentStatus)
    VALUES (p_booking_id, p_amount, p_method, p_tx_id, 'Paid');
END //

DELIMITER ;

-- ==========================================
-- DATABASE VIEWS
-- ==========================================

-- View 1: Vehicle Utilization (Rentals count and total rented days)
CREATE OR REPLACE VIEW view_vehicle_utilization AS
SELECT 
    v.VehicleID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    COUNT(b.BookingID) AS TotalBookings,
    COALESCE(SUM(b.RentalDays), 0) AS TotalDaysRented,
    ROUND(COALESCE(SUM(b.RentalDays), 0) * 100 / 365.0, 2) AS AnnualUtilizationRatePercent
FROM Vehicles v
LEFT JOIN Bookings b ON v.VehicleID = b.VehicleID AND b.BookingStatus NOT IN ('Cancelled')
GROUP BY v.VehicleID;

-- View 2: Revenue Per Vehicle
CREATE OR REPLACE VIEW view_revenue_per_vehicle AS
SELECT 
    v.VehicleID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    COALESCE(SUM(p.Amount), 0) AS TotalRevenue
FROM Vehicles v
LEFT JOIN Bookings b ON v.VehicleID = b.VehicleID
LEFT JOIN Payments p ON b.BookingID = p.BookingID AND p.PaymentStatus = 'Paid'
GROUP BY v.VehicleID;

-- View 3: Monthly Revenue
CREATE OR REPLACE VIEW view_monthly_revenue AS
SELECT 
    DATE_FORMAT(PaymentDate, '%Y-%m') AS RevenueMonth,
    COUNT(PaymentID) AS PaymentsCount,
    SUM(Amount) AS TotalRevenue
FROM Payments
WHERE PaymentStatus = 'Paid'
GROUP BY RevenueMonth
ORDER BY RevenueMonth DESC;

-- View 4: Pending Maintenance
CREATE OR REPLACE VIEW view_pending_maintenance AS
SELECT 
    m.MaintenanceID,
    v.VehicleID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    m.MaintenanceDate,
    m.Mileage AS MaintenanceMileage,
    v.CurrentMileage AS VehicleCurrentMileage,
    m.MaintenanceType,
    m.Cost,
    m.Status,
    m.Remarks
FROM Maintenance m
JOIN Vehicles v ON m.VehicleID = v.VehicleID
WHERE m.Status IN ('Scheduled', 'In Progress');

-- View 5: Customer Rental History
CREATE OR REPLACE VIEW view_customer_rental_history AS
SELECT 
    c.CustomerID,
    CONCAT(c.FirstName, ' ', c.LastName) AS CustomerName,
    c.Email,
    c.Phone,
    b.BookingID,
    b.PickupDate,
    b.ReturnDate,
    b.ActualReturnDate,
    v.Brand,
    v.Model,
    v.RegistrationNumber,
    b.BookingStatus,
    b.TotalAmount
FROM Customers c
JOIN Bookings b ON c.CustomerID = b.CustomerID
JOIN Vehicles v ON b.VehicleID = v.VehicleID;

-- View 6: Insurance Expiry Report
CREATE OR REPLACE VIEW view_insurance_expiry AS
SELECT 
    v.VehicleID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    i.InsuranceID,
    i.Provider,
    i.PolicyNumber,
    i.EndDate,
    DATEDIFF(i.EndDate, CURDATE()) AS DaysRemaining,
    CASE 
        WHEN i.EndDate < CURDATE() THEN 'Expired'
        WHEN i.EndDate <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Expiring Soon'
        ELSE 'Active'
    END AS ExpiringStatus
FROM Vehicles v
JOIN Insurance i ON v.InsuranceID = i.InsuranceID;

-- View 7: Available Vehicles
CREATE OR REPLACE VIEW view_available_vehicles AS
SELECT 
    v.VehicleID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    v.Year,
    v.Color,
    v.Category,
    v.DailyRentalRate,
    v.CurrentMileage,
    v.Image,
    b.BranchName,
    b.City
FROM Vehicles v
JOIN Branches b ON v.BranchID = b.BranchID
WHERE v.Status = 'Available';

-- View 8: Late Return Report (Overdue returns)
CREATE OR REPLACE VIEW view_late_return_report AS
SELECT 
    b.BookingID,
    CONCAT(c.FirstName, ' ', c.LastName) AS CustomerName,
    c.Phone,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    b.PickupDate,
    b.ReturnDate,
    b.ActualReturnDate,
    DATEDIFF(COALESCE(b.ActualReturnDate, CURDATE()), b.ReturnDate) AS DaysOverdue,
    b.LateFee,
    b.BookingStatus
FROM Bookings b
JOIN Customers c ON b.CustomerID = c.CustomerID
JOIN Vehicles v ON b.VehicleID = v.VehicleID
WHERE (b.ActualReturnDate > b.ReturnDate) 
   OR (b.ActualReturnDate IS NULL AND CURDATE() > b.ReturnDate AND b.BookingStatus IN ('Confirmed', 'Active'));

-- View 9: Top Customers (By Revenue & Bookings Count)
CREATE OR REPLACE VIEW view_top_customers AS
SELECT 
    c.CustomerID,
    CONCAT(c.FirstName, ' ', c.LastName) AS CustomerName,
    c.Email,
    c.Phone,
    COUNT(b.BookingID) AS BookingsCount,
    SUM(b.TotalAmount) AS TotalSpend
FROM Customers c
JOIN Bookings b ON c.CustomerID = b.CustomerID AND b.BookingStatus NOT IN ('Cancelled')
GROUP BY c.CustomerID
ORDER BY TotalSpend DESC;

-- View 10: Most Rented Vehicles
CREATE OR REPLACE VIEW view_most_rented_vehicles AS
SELECT 
    v.VehicleID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    v.Category,
    COUNT(b.BookingID) AS RentalsCount,
    COALESCE(SUM(b.RentalDays), 0) AS TotalDaysRented
FROM Vehicles v
LEFT JOIN Bookings b ON v.VehicleID = b.VehicleID AND b.BookingStatus NOT IN ('Cancelled')
GROUP BY v.VehicleID
ORDER BY RentalsCount DESC;

-- ==========================================
-- SEED DATA SETUP
-- ==========================================

-- 1. Branches Seed
INSERT INTO Branches (BranchName, Address, City, Phone) VALUES
('Downtown Main Branch', '124 Blue Area, Jinnah Avenue', 'Islamabad', '+9251111222'),
('Gulberg Executive Hub', 'Block H-3, Gulberg III', 'Lahore', '+9242111333'),
('Clifton Waterfront Branch', 'Marine Drive, Block 4 Clifton', 'Karachi', '+9221111444'),
('Peshawar Cantt Branch', 'Khyber Road, Peshawar Cantt', 'Peshawar', '+9291111555'),
('Saddar Commercial Center', 'Mall Road, Rawalpindi Cantt', 'Rawalpindi', '+9251555666');

-- 2. Insurance Seed
INSERT INTO Insurance (Provider, PolicyNumber, CoverageType, Premium, StartDate, EndDate, Status) VALUES
('EFU General Insurance', 'EFU-CAR-90081', 'Full Comprehensive', 45000.00, '2026-01-01', '2027-01-01', 'Active'),
('Adamjee Insurance', 'ADAM-VEH-33982', 'Collision & Liability', 35000.00, '2026-03-15', '2027-03-15', 'Active'),
('Askari General Insurance', 'ASK-INS-55610', 'Full Comprehensive', 50000.00, '2026-05-10', '2027-05-10', 'Active'),
('Jubilee Life Insurance', 'JUB-CAR-00234', 'Third-Party Liability', 15000.00, '2025-08-01', '2026-08-01', 'Active'), -- Expiring soon
('IGI General Insurance', 'IGI-POL-44589', 'Full Comprehensive', 48000.00, '2025-01-01', '2026-06-30', 'Expired'); -- Expired

-- 3. Vehicles Seed
INSERT INTO Vehicles (RegistrationNumber, Brand, Model, Year, Color, FuelType, Transmission, Category, Seats, DailyRentalRate, CurrentMileage, Status, InsuranceID, BranchID, Image) VALUES
('ICT-LE-402', 'Honda', 'Civic Oriel', 2023, 'Crystal Black', 'Petrol', 'Automatic', 'Sedan', 5, 8500.00, 15300, 'Available', 1, 1, 'default_car.png'),
('LHR-CAA-889', 'Toyota', 'Fortuner Sigma4', 2022, 'Super White', 'Diesel', 'Automatic', 'SUV', 7, 22000.00, 24600, 'Available', 2, 2, 'default_car.png'),
('KHI-BXD-102', 'Suzuki', 'Swift GLX', 2023, 'Phoenix Red', 'Petrol', 'Automatic', 'Hatchback', 5, 5500.00, 8900, 'Available', 3, 3, 'default_car.png'),
('ICT-MN-771', 'Hyundai', 'Tucson AWD', 2022, 'Graphite Gray', 'Petrol', 'Automatic', 'SUV', 5, 14000.00, 31200, 'Available', 4, 1, 'default_car.png'),
('LHR-DST-450', 'Toyota', 'Yaris ATIV', 2021, 'Silver Metallic', 'Petrol', 'Automatic', 'Sedan', 5, 6500.00, 48000, 'Available', 1, 2, 'default_car.png'),
('KHI-TR-900', 'KIA', 'Sportage AWD', 2022, 'Panthera Metal', 'Petrol', 'Automatic', 'SUV', 5, 13000.00, 21900, 'Available', 2, 3, 'default_car.png'),
('ICT-SH-112', 'Mercedes-Benz', 'C-Class C200', 2021, 'Obsidian Black', 'Petrol', 'Automatic', 'Luxury', 5, 35000.00, 12000, 'Available', 3, 1, 'default_car.png'),
('LHR-Z-8888', 'Audi', 'A6 1.8 TFSI', 2020, 'Ibis White', 'Petrol', 'Automatic', 'Luxury', 5, 45000.00, 34500, 'Available', 1, 2, 'default_car.png'),
('PES-AA-707', 'Toyota', 'Hiace Commuter', 2020, 'White', 'Diesel', 'Manual', 'Van', 15, 16000.00, 75000, 'Available', 2, 4, 'default_car.png'),
('RWP-KK-303', 'Honda', 'BR-V i-VTEC', 2021, 'Taffeta White', 'Petrol', 'Automatic', 'Van', 7, 9500.00, 42000, 'Available', 3, 5, 'default_car.png');

-- 4. Customers Seed (Passwords are pre-hashed using password_hash('password123', PASSWORD_BCRYPT))
INSERT INTO Customers (FirstName, LastName, CNIC, DrivingLicense, LicenseExpiry, Phone, Email, Password, Address, City) VALUES
('Ali', 'Khan', '37405-1234567-1', 'DL-ISB-88910', '2028-12-31', '+923001234567', 'ali.khan@gmail.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'House 42, Sector F-8/2', 'Islamabad'),
('Sara', 'Ahmed', '35201-9876543-2', 'DL-LHR-22345', '2029-06-15', '+923219876543', 'sara.ahmed@yahoo.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'Apartment 5B, Eden Heights, Gulberg III', 'Lahore'),
('Zain', 'Siddiqui', '42201-5566778-3', 'DL-KHI-44569', '2027-09-20', '+923335556677', 'zain.siddiqui@gmail.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'Street 3, Phase 6 Defense', 'Karachi'),
('Usman', 'Dar', '34101-3344556-7', 'DL-GRW-00912', '2028-03-10', '+923456677889', 'usman.dar@outlook.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'PMA Road, Cantt', 'Kakul'),
('Ayesha', 'Malik', '37405-7766554-4', 'DL-RWP-11220', '2026-05-01', '+923124455667', 'ayesha.malik@gmail.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'Plot 105, Phase 4 Bahria Town', 'Rawalpindi');

-- 5. Employees Seed (Passwords are pre-hashed for 'admin123' and 'employee123')
INSERT INTO Employees (Name, Phone, Email, Role, Password, Salary, BranchID) VALUES
('Administrator', '+9251555000', 'malik@gmail.com', 'Admin', '$2y$10$dsrBhCovhAFK5BHho0DpCuzyRM5faItooiZN3SraQAEtzq2O1pv5i', 150000.00, 1), -- admin123
('Bilal Khan', '+92321111222', 'bilal.khan@smartrental.com', 'Employee', '$2y$10$2F5LasgB.kxcnlvYaHsciuAFzs3gkfbs6z9ndafuxmUiyz4aCMb3O', 65000.00, 1),   -- employee123
('Faisal Shah', '+92333444555', 'faisal.shah@smartrental.com', 'Employee', '$2y$10$2F5LasgB.kxcnlvYaHsciuAFzs3gkfbs6z9ndafuxmUiyz4aCMb3O', 60000.00, 2), -- employee123
('Kanza Malik', '+92315666777', 'kanza.malik@smartrental.com', 'Employee', '$2y$10$2F5LasgB.kxcnlvYaHsciuAFzs3gkfbs6z9ndafuxmUiyz4aCMb3O', 62000.00, 3); -- employee123

-- 6. Bookings Seed (A few historical bookings)
INSERT INTO Bookings (CustomerID, VehicleID, PickupDate, ReturnDate, ActualReturnDate, PickupLocation, ReturnLocation, RentalDays, BookingStatus, TotalAmount, Discount, PaidAmount, CreatedBy) VALUES
(1, 1, '2026-06-01', '2026-06-05', '2026-06-05', 'Downtown Main Branch', 'Downtown Main Branch', 4, 'Returned', 34000.00, 0.00, 34000.00, 2),
(2, 5, '2026-06-10', '2026-06-12', '2026-06-12', 'Gulberg Executive Hub', 'Gulberg Executive Hub', 2, 'Returned', 13000.00, 0.00, 13000.00, 3),
(3, 3, '2026-06-15', '2026-06-20', '2026-06-22', 'Clifton Waterfront Branch', 'Clifton Waterfront Branch', 5, 'Returned', 44000.00, 0.00, 44000.00, 4),
(1, 7, '2026-07-01', '2026-07-03', '2026-07-03', 'Downtown Main Branch', 'Downtown Main Branch', 2, 'Returned', 70000.00, 0.00, 70000.00, 2),
(2, 2, '2026-07-05', '2026-07-10', NULL, 'Gulberg Executive Hub', 'Gulberg Executive Hub', 5, 'Confirmed', 110000.00, 0.00, 110000.00, 3);

-- Update Vehicle 2 status manually to booked since there is an active booking
UPDATE Vehicles SET Status = 'Booked' WHERE VehicleID = 2;

-- 7. Payments Seed
INSERT INTO Payments (BookingID, Amount, PaymentMethod, TransactionID, PaymentStatus, PaymentDate) VALUES
(1, 34000.00, 'Card', 'TXN-9988102', 'Paid', '2026-06-01 10:15:00'),
(2, 13000.00, 'Cash', 'TXN-0012399', 'Paid', '2026-06-10 11:00:00'),
(3, 44000.00, 'Bank Transfer', 'TXN-8820311', 'Paid', '2026-06-15 14:30:00'),
(4, 70000.00, 'Online Payment', 'TXN-3349012', 'Paid', '2026-07-01 09:00:00'),
(5, 110000.00, 'Card', 'TXN-7744123', 'Paid', '2026-07-05 12:45:00');

-- 8. Maintenance Seed
INSERT INTO Maintenance (VehicleID, MaintenanceDate, Mileage, MaintenanceType, Cost, Status, Remarks) VALUES
(1, '2026-05-10', 10000, 'Oil Change & Filter Service', 4500.00, 'Completed', 'Done on time. Engine tuning completed.'),
(2, '2026-04-15', 20000, 'Brake Pads & Tuning', 12500.00, 'Completed', 'Front and rear brake pads replaced.'),
(3, '2026-06-25', 8500, 'Tire Alignment', 3000.00, 'Completed', 'Rotated tires and aligned.'),
(5, '2026-06-30', 45000, 'AC Service & Filter', 8000.00, 'Completed', 'Gas recharged, filter cleaned.'),
(9, '2026-07-01', 75000, 'Engine Overhaul & Suspension', 85000.00, 'In Progress', 'Suspension parts replaced. Engine checkout ongoing.');

-- Update Vehicle 9 status manually to Maintenance since there is an active maintenance
UPDATE Vehicles SET Status = 'Maintenance' WHERE VehicleID = 9;
