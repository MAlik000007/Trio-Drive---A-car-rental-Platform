-- Smart Vehicle Rental Management System Database Schema (PostgreSQL)

-- ==========================================
-- 1. Drop existing objects to allow clean setup
-- ==========================================
DROP VIEW IF EXISTS view_most_rented_vehicles CASCADE;
DROP VIEW IF EXISTS view_top_customers CASCADE;
DROP VIEW IF EXISTS view_late_return_report CASCADE;
DROP VIEW IF EXISTS view_available_vehicles CASCADE;
DROP VIEW IF EXISTS view_insurance_expiry CASCADE;
DROP VIEW IF EXISTS view_customer_rental_history CASCADE;
DROP VIEW IF EXISTS view_active_maintenance CASCADE;
DROP VIEW IF EXISTS view_monthly_revenue CASCADE;
DROP VIEW IF EXISTS view_revenue_per_vehicle CASCADE;
DROP VIEW IF EXISTS view_vehicle_utilization CASCADE;

DROP TRIGGER IF EXISTS trg_prevent_double_booking_insert ON Bookings CASCADE;
DROP TRIGGER IF EXISTS trg_prevent_double_booking_update ON Bookings CASCADE;
DROP TRIGGER IF EXISTS trg_auto_maintenance ON Vehicles CASCADE;
DROP TRIGGER IF EXISTS trg_late_return ON Bookings CASCADE;
DROP TRIGGER IF EXISTS trg_payment_after_insert ON Payments CASCADE;
DROP TRIGGER IF EXISTS trg_payment_after_update ON Payments CASCADE;
DROP TRIGGER IF EXISTS trg_insurance_after_insert ON Insurance CASCADE;
DROP TRIGGER IF EXISTS trg_insurance_after_update ON Insurance CASCADE;

DROP FUNCTION IF EXISTS fn_prevent_double_booking_insert() CASCADE;
DROP FUNCTION IF EXISTS fn_prevent_double_booking_update() CASCADE;
DROP FUNCTION IF EXISTS fn_auto_maintenance() CASCADE;
DROP FUNCTION IF EXISTS fn_late_return() CASCADE;
DROP FUNCTION IF EXISTS fn_payment_after_insert() CASCADE;
DROP FUNCTION IF EXISTS fn_payment_after_update() CASCADE;
DROP FUNCTION IF EXISTS fn_insurance_after_insert() CASCADE;
DROP FUNCTION IF EXISTS fn_insurance_after_update() CASCADE;

DROP FUNCTION IF EXISTS CalculateRentalCost(INT, INT) CASCADE;
DROP FUNCTION IF EXISTS CalculateLateFee(INT, INT) CASCADE;
DROP FUNCTION IF EXISTS VehicleAvailability(INT, DATE, DATE) CASCADE;
DROP FUNCTION IF EXISTS TotalRevenue(DATE, DATE) CASCADE;
DROP FUNCTION IF EXISTS CustomerHistory(INT) CASCADE;

DROP PROCEDURE IF EXISTS BookVehicle(INT, INT, DATE, DATE, VARCHAR, VARCHAR, DECIMAL, INT) CASCADE;
DROP PROCEDURE IF EXISTS ReturnVehicle(INT, DATE, INT) CASCADE;
DROP PROCEDURE IF EXISTS CancelBooking(INT) CASCADE;
DROP PROCEDURE IF EXISTS ScheduleMaintenance(INT, DATE, VARCHAR, DECIMAL, TEXT) CASCADE;
DROP FUNCTION IF EXISTS GenerateInvoice(INT) CASCADE;
DROP PROCEDURE IF EXISTS AddVehicle(VARCHAR, VARCHAR, VARCHAR, INT, VARCHAR, VARCHAR, VARCHAR, VARCHAR, INT, DECIMAL, INT, INT, INT, VARCHAR) CASCADE;
DROP PROCEDURE IF EXISTS RegisterCustomer(VARCHAR, VARCHAR, VARCHAR, VARCHAR, DATE, VARCHAR, VARCHAR, VARCHAR, VARCHAR, VARCHAR) CASCADE;
DROP PROCEDURE IF EXISTS ReceivePayment(INT, DECIMAL, VARCHAR, VARCHAR) CASCADE;

DROP TABLE IF EXISTS Payments CASCADE;
DROP TABLE IF EXISTS Bookings CASCADE;
DROP TABLE IF EXISTS Maintenance CASCADE;
DROP TABLE IF EXISTS Vehicles CASCADE;
DROP TABLE IF EXISTS Customers CASCADE;
DROP TABLE IF EXISTS Employees CASCADE;
DROP TABLE IF EXISTS Insurance CASCADE;
DROP TABLE IF EXISTS Branches CASCADE;

DROP TYPE IF EXISTS type_fuel CASCADE;
DROP TYPE IF EXISTS type_transmission CASCADE;
DROP TYPE IF EXISTS type_category CASCADE;
DROP TYPE IF EXISTS type_vehicle_status CASCADE;
DROP TYPE IF EXISTS type_insurance_status CASCADE;
DROP TYPE IF EXISTS type_employee_role CASCADE;
DROP TYPE IF EXISTS type_booking_status CASCADE;
DROP TYPE IF EXISTS type_payment_method CASCADE;
DROP TYPE IF EXISTS type_payment_status CASCADE;
DROP TYPE IF EXISTS type_maintenance_status CASCADE;

-- ==========================================
-- 2. Create Custom Types (ENUMs)
-- ==========================================
CREATE TYPE type_fuel AS ENUM ('Petrol', 'Diesel', 'Hybrid', 'Electric');
CREATE TYPE type_transmission AS ENUM ('Automatic', 'Manual');
CREATE TYPE type_category AS ENUM ('Sedan', 'SUV', 'Hatchback', 'Luxury', 'Van');
CREATE TYPE type_vehicle_status AS ENUM ('Available', 'Booked', 'Maintenance', 'Insurance Expiring');
CREATE TYPE type_insurance_status AS ENUM ('Active', 'Expired', 'Expiring');
CREATE TYPE type_employee_role AS ENUM ('Admin', 'Employee');
CREATE TYPE type_booking_status AS ENUM ('Pending', 'Confirmed', 'Active', 'Returned', 'Cancelled', 'Paid');
CREATE TYPE type_payment_method AS ENUM ('Cash', 'Card', 'Bank Transfer', 'Online Payment');
CREATE TYPE type_payment_status AS ENUM ('Pending', 'Paid', 'Failed');
CREATE TYPE type_maintenance_status AS ENUM ('Scheduled', 'In Progress', 'Completed', 'Cancelled');

-- ==========================================
-- 3. Create Tables
-- ==========================================

-- Branches Table
CREATE TABLE Branches (
    BranchID SERIAL PRIMARY KEY,
    BranchName VARCHAR(100) NOT NULL UNIQUE,
    Address VARCHAR(255) NOT NULL,
    City VARCHAR(100) NOT NULL,
    Phone VARCHAR(20) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insurance Table
CREATE TABLE Insurance (
    InsuranceID SERIAL PRIMARY KEY,
    Provider VARCHAR(100) NOT NULL,
    PolicyNumber VARCHAR(100) NOT NULL UNIQUE,
    CoverageType VARCHAR(100) NOT NULL,
    Premium DECIMAL(10, 2) NOT NULL CHECK (Premium >= 0),
    StartDate DATE NOT NULL,
    EndDate DATE NOT NULL,
    Status type_insurance_status NOT NULL DEFAULT 'Active',
    CONSTRAINT chk_insurance_dates CHECK (StartDate <= EndDate)
);

-- Vehicles Table
CREATE TABLE Vehicles (
    VehicleID SERIAL PRIMARY KEY,
    RegistrationNumber VARCHAR(20) NOT NULL UNIQUE,
    Brand VARCHAR(50) NOT NULL,
    Model VARCHAR(50) NOT NULL,
    Year INT NOT NULL CHECK (Year >= 1886),
    Color VARCHAR(30) NOT NULL,
    FuelType type_fuel NOT NULL,
    Transmission type_transmission NOT NULL,
    Category type_category NOT NULL,
    Seats INT NOT NULL CHECK (Seats > 0),
    DailyRentalRate DECIMAL(10, 2) NOT NULL CHECK (DailyRentalRate > 0),
    CurrentMileage INT NOT NULL DEFAULT 0 CHECK (CurrentMileage >= 0),
    Status type_vehicle_status NOT NULL DEFAULT 'Available',
    InsuranceID INT NULL,
    BranchID INT NOT NULL,
    Image VARCHAR(255) DEFAULT 'default_car.png',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (InsuranceID) REFERENCES Insurance(InsuranceID) ON DELETE SET NULL,
    FOREIGN KEY (BranchID) REFERENCES Branches(BranchID) ON DELETE RESTRICT
);

-- Customers Table
CREATE TABLE Customers (
    CustomerID SERIAL PRIMARY KEY,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL,
    CNIC VARCHAR(15) NOT NULL UNIQUE,
    DrivingLicense VARCHAR(30) NOT NULL UNIQUE,
    LicenseExpiry DATE NOT NULL,
    Phone VARCHAR(20) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NULL,
    Address VARCHAR(255) NOT NULL,
    City VARCHAR(100) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Employees Table
CREATE TABLE Employees (
    EmployeeID SERIAL PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Phone VARCHAR(20) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Role type_employee_role NOT NULL DEFAULT 'Employee',
    Password VARCHAR(255) NOT NULL,
    Salary DECIMAL(10, 2) NOT NULL CHECK (Salary >= 0),
    BranchID INT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (BranchID) REFERENCES Branches(BranchID) ON DELETE SET NULL
);

-- Bookings Table
CREATE TABLE Bookings (
    BookingID SERIAL PRIMARY KEY,
    CustomerID INT NOT NULL,
    VehicleID INT NOT NULL,
    PickupDate DATE NOT NULL,
    ReturnDate DATE NOT NULL,
    ActualReturnDate DATE NULL,
    PickupLocation VARCHAR(255) NOT NULL,
    ReturnLocation VARCHAR(255) NOT NULL,
    RentalDays INT NOT NULL CHECK (RentalDays > 0),
    BookingStatus type_booking_status NOT NULL DEFAULT 'Pending',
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
);

-- Payments Table
CREATE TABLE Payments (
    PaymentID SERIAL PRIMARY KEY,
    BookingID INT NOT NULL,
    Amount DECIMAL(10, 2) NOT NULL CHECK (Amount > 0),
    PaymentMethod type_payment_method NOT NULL,
    TransactionID VARCHAR(100) NULL UNIQUE,
    PaymentStatus type_payment_status NOT NULL DEFAULT 'Pending',
    PaymentDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (BookingID) REFERENCES Bookings(BookingID) ON DELETE CASCADE
);

-- Maintenance Table
CREATE TABLE Maintenance (
    MaintenanceID SERIAL PRIMARY KEY,
    VehicleID INT NOT NULL,
    MaintenanceDate DATE NOT NULL,
    Mileage INT NOT NULL CHECK (Mileage >= 0),
    MaintenanceType VARCHAR(100) NOT NULL,
    Cost DECIMAL(10, 2) NOT NULL CHECK (Cost >= 0),
    Status type_maintenance_status NOT NULL DEFAULT 'Scheduled',
    Remarks TEXT NULL,
    FOREIGN KEY (VehicleID) REFERENCES Vehicles(VehicleID) ON DELETE CASCADE
);

-- ==========================================
-- 4. Create Indexes
-- ==========================================
CREATE INDEX idx_vehicle_status_branch ON Vehicles (Status, BranchID);
CREATE INDEX idx_bookings_dates ON Bookings (PickupDate, ReturnDate, BookingStatus);
CREATE INDEX idx_payments_booking ON Payments (BookingID, PaymentStatus);
CREATE INDEX idx_maintenance_vehicle ON Maintenance (VehicleID, Status);
CREATE INDEX idx_customer_email ON Customers (Email);
CREATE INDEX idx_employee_email ON Employees (Email);

-- ==========================================
-- 5. Create Functions
-- ==========================================

CREATE OR REPLACE FUNCTION CalculateRentalCost(v_id INT, r_days INT)
RETURNS DECIMAL(10, 2)
LANGUAGE plpgsql
AS $$
DECLARE
    rate DECIMAL(10, 2);
BEGIN
    SELECT DailyRentalRate INTO rate FROM Vehicles WHERE VehicleID = v_id;
    RETURN COALESCE(rate, 0.00) * r_days;
END;
$$;

-- Function: CalculateLateFee
CREATE OR REPLACE FUNCTION CalculateLateFee(v_id INT, l_days INT)
RETURNS DECIMAL(10, 2)
LANGUAGE plpgsql
AS $$
DECLARE
    rate DECIMAL(10, 2);
BEGIN
    SELECT DailyRentalRate INTO rate FROM Vehicles WHERE VehicleID = v_id;
    RETURN 1.5 * COALESCE(rate, 0.00) * l_days;
END;
$$;

-- Function: VehicleAvailability
CREATE OR REPLACE FUNCTION VehicleAvailability(v_id INT, p_date DATE, r_date DATE)
RETURNS INT
LANGUAGE plpgsql
AS $$
DECLARE
    is_avail INT := 1;
    v_status type_vehicle_status;
BEGIN
    SELECT Status INTO v_status FROM Vehicles WHERE VehicleID = v_id;
    IF v_status = 'Maintenance' THEN
        RETURN 0;
    END IF;

    IF EXISTS (
        SELECT 1 FROM Bookings
        WHERE VehicleID = v_id
          AND BookingStatus NOT IN ('Cancelled', 'Returned')
          AND (p_date <= ReturnDate AND r_date >= PickupDate)
    ) THEN
        is_avail := 0;
    END IF;
    
    RETURN is_avail;
END;
$$;

-- Function: TotalRevenue
CREATE OR REPLACE FUNCTION TotalRevenue(s_date DATE, e_date DATE)
RETURNS DECIMAL(15, 2)
LANGUAGE plpgsql
AS $$
DECLARE
    rev DECIMAL(15, 2);
BEGIN
    SELECT SUM(Amount) INTO rev FROM Payments
    WHERE PaymentStatus = 'Paid'
      AND DATE(PaymentDate) BETWEEN s_date AND e_date;
    RETURN COALESCE(rev, 0.00);
END;
$$;

-- Function: CustomerHistory
CREATE OR REPLACE FUNCTION CustomerHistory(c_id INT)
RETURNS INT
LANGUAGE plpgsql
AS $$
DECLARE
    count_bookings INT;
BEGIN
    SELECT COUNT(*) INTO count_bookings FROM Bookings
    WHERE CustomerID = c_id AND BookingStatus = 'Returned';
    RETURN count_bookings;
END;
$$;

-- ==========================================
-- 6. Create Triggers (PL/pgSQL Trigger Functions)
-- ==========================================

-- Trigger 1: Prevent double booking (BEFORE INSERT)
CREATE OR REPLACE FUNCTION fn_prevent_double_booking_insert()
RETURNS TRIGGER 
LANGUAGE plpgsql
AS $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM Bookings
        WHERE VehicleID = NEW.VehicleID
          AND BookingStatus NOT IN ('Cancelled', 'Returned')
          AND (NEW.PickupDate <= ReturnDate AND NEW.ReturnDate >= PickupDate)
    ) THEN
        RAISE EXCEPTION 'Double Booking Prevented: Vehicle is already booked for these dates.'
        USING ERRCODE = '45000';
    END IF;
    
    IF (SELECT Status FROM Vehicles WHERE VehicleID = NEW.VehicleID) = 'Maintenance' THEN
        RAISE EXCEPTION 'Booking Rejected: Vehicle is currently under Maintenance.'
        USING ERRCODE = '45000';
    END IF;
    
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_prevent_double_booking_insert
BEFORE INSERT ON Bookings
FOR EACH ROW
EXECUTE FUNCTION fn_prevent_double_booking_insert();

-- Trigger 1b: Prevent double booking (BEFORE UPDATE)
CREATE OR REPLACE FUNCTION fn_prevent_double_booking_update()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF (NEW.PickupDate <> OLD.PickupDate OR NEW.ReturnDate <> OLD.ReturnDate OR NEW.VehicleID <> OLD.VehicleID) 
       AND NEW.BookingStatus NOT IN ('Cancelled', 'Returned') THEN
        IF EXISTS (
            SELECT 1 FROM Bookings
            WHERE VehicleID = NEW.VehicleID
              AND BookingID <> NEW.BookingID
              AND BookingStatus NOT IN ('Cancelled', 'Returned')
              AND (NEW.PickupDate <= ReturnDate AND NEW.ReturnDate >= PickupDate)
        ) THEN
            RAISE EXCEPTION 'Double Booking Prevented: Vehicle is already booked for these dates.'
            USING ERRCODE = '45000';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_prevent_double_booking_update
BEFORE UPDATE ON Bookings
FOR EACH ROW
EXECUTE FUNCTION fn_prevent_double_booking_update();

-- Trigger 2: Auto maintenance (AFTER UPDATE on Vehicles)
CREATE OR REPLACE FUNCTION fn_auto_maintenance()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    last_maint_mileage INT := 0;
BEGIN
    IF NEW.CurrentMileage <> OLD.CurrentMileage THEN
        SELECT COALESCE(MAX(Mileage), 0) INTO last_maint_mileage 
        FROM Maintenance 
        WHERE VehicleID = NEW.VehicleID AND Status = 'Completed';
        
        IF (NEW.CurrentMileage - last_maint_mileage) >= 10000 THEN
            IF NOT EXISTS (
                SELECT 1 FROM Maintenance 
                WHERE VehicleID = NEW.VehicleID AND Status IN ('Scheduled', 'In Progress')
            ) THEN
                INSERT INTO Maintenance (VehicleID, MaintenanceDate, Mileage, MaintenanceType, Cost, Status, Remarks)
                VALUES (NEW.VehicleID, CURRENT_DATE, NEW.CurrentMileage, 'Routine Mileage Checkup', 0.00, 'Scheduled', 'Auto-generated: Exceeded 10,000 km mileage threshold since last service.');
            END IF;
        END IF;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_auto_maintenance
AFTER UPDATE ON Vehicles
FOR EACH ROW
EXECUTE FUNCTION fn_auto_maintenance();

-- Trigger 3: Late return (BEFORE UPDATE on Bookings)
CREATE OR REPLACE FUNCTION fn_late_return()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    daily_rate DECIMAL(10,2);
    late_days INT := 0;
BEGIN
    IF NEW.ActualReturnDate IS NOT NULL AND OLD.ActualReturnDate IS NULL THEN
        IF NEW.ActualReturnDate > NEW.ReturnDate THEN
            SELECT DailyRentalRate INTO daily_rate FROM Vehicles WHERE VehicleID = NEW.VehicleID;
            late_days := NEW.ActualReturnDate - NEW.ReturnDate;
            
            NEW.LateFee := 1.5 * daily_rate * late_days;
            NEW.TotalAmount := (daily_rate * NEW.RentalDays) + NEW.LateFee - NEW.Discount;
        END IF;
        
        IF NEW.BookingStatus NOT IN ('Cancelled') THEN
            NEW.BookingStatus := 'Returned';
        END IF;
    END IF;
    
    IF NEW.PaidAmount >= NEW.TotalAmount AND NEW.TotalAmount > 0.00 AND NEW.BookingStatus NOT IN ('Cancelled', 'Returned') THEN
        NEW.BookingStatus := 'Paid';
    END IF;
    
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_late_return
BEFORE UPDATE ON Bookings
FOR EACH ROW
EXECUTE FUNCTION fn_late_return();

-- Trigger 4: Payment Status (AFTER INSERT on Payments)
CREATE OR REPLACE FUNCTION fn_payment_after_insert()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.PaymentStatus = 'Paid' THEN
        UPDATE Bookings
        SET PaidAmount = PaidAmount + NEW.Amount
        WHERE BookingID = NEW.BookingID;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_payment_after_insert
AFTER INSERT ON Payments
FOR EACH ROW
EXECUTE FUNCTION fn_payment_after_insert();

-- Trigger 4b: Payment Status (AFTER UPDATE on Payments)
CREATE OR REPLACE FUNCTION fn_payment_after_update()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    diff DECIMAL(10,2) := 0.00;
BEGIN
    IF OLD.PaymentStatus = 'Paid' AND NEW.PaymentStatus <> 'Paid' THEN
        diff := -OLD.Amount;
    ELSEIF OLD.PaymentStatus <> 'Paid' AND NEW.PaymentStatus = 'Paid' THEN
        diff := NEW.Amount;
    ELSEIF OLD.PaymentStatus = 'Paid' AND NEW.PaymentStatus = 'Paid' AND OLD.Amount <> NEW.Amount THEN
        diff := NEW.Amount - OLD.Amount;
    END IF;
    
    IF diff <> 0.00 THEN
        UPDATE Bookings
        SET PaidAmount = PaidAmount + diff
        WHERE BookingID = NEW.BookingID;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_payment_after_update
AFTER UPDATE ON Payments
FOR EACH ROW
EXECUTE FUNCTION fn_payment_after_update();

-- Trigger 5: Insurance Expiry check (AFTER INSERT on Insurance)
CREATE OR REPLACE FUNCTION fn_insurance_after_insert()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.Status = 'Active' AND NEW.EndDate <= (CURRENT_DATE + 30) THEN
        UPDATE Vehicles 
        SET Status = 'Insurance Expiring' 
        WHERE InsuranceID = NEW.InsuranceID AND Status = 'Available';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_insurance_after_insert
AFTER INSERT ON Insurance
FOR EACH ROW
EXECUTE FUNCTION fn_insurance_after_insert();

-- Trigger 5b: Insurance Expiry check (AFTER UPDATE on Insurance)
CREATE OR REPLACE FUNCTION fn_insurance_after_update()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.Status = 'Active' AND NEW.EndDate <= (CURRENT_DATE + 30) THEN
        UPDATE Vehicles 
        SET Status = 'Insurance Expiring' 
        WHERE InsuranceID = NEW.InsuranceID AND Status = 'Available';
    ELSEIF NEW.EndDate > (CURRENT_DATE + 30) THEN
        UPDATE Vehicles 
        SET Status = 'Available' 
        WHERE InsuranceID = NEW.InsuranceID AND Status = 'Insurance Expiring';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_insurance_after_update
AFTER UPDATE ON Insurance
FOR EACH ROW
EXECUTE FUNCTION fn_insurance_after_update();

-- ==========================================
-- 7. Create Stored Procedures & Functions
-- ==========================================

-- Procedure: BookVehicle
CREATE OR REPLACE PROCEDURE BookVehicle(
    p_customer_id INT,
    p_vehicle_id INT,
    p_pickup_date DATE,
    p_return_date DATE,
    p_pickup_loc VARCHAR,
    p_return_loc VARCHAR,
    p_discount DECIMAL,
    p_employee_id INT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_days INT;
    v_cost DECIMAL(10,2);
    v_total DECIMAL(10,2);
    v_lic_expiry DATE;
    v_ins_status type_insurance_status;
    v_ins_end DATE;
BEGIN
    -- 1. Check Customer Driving License expiry
    SELECT LicenseExpiry INTO v_lic_expiry FROM Customers WHERE CustomerID = p_customer_id;
    IF v_lic_expiry < CURRENT_DATE THEN
        RAISE EXCEPTION 'Booking Denied: Customer driving license is expired.'
        USING ERRCODE = '45000';
    END IF;
    
    -- 2. Check Vehicle availability
    IF VehicleAvailability(p_vehicle_id, p_pickup_date, p_return_date) = 0 THEN
        RAISE EXCEPTION 'Booking Denied: Vehicle is not available for the selected dates.'
        USING ERRCODE = '45000';
    END IF;
    
    -- 3. Check Insurance active
    SELECT i.Status, i.EndDate INTO v_ins_status, v_ins_end 
    FROM Vehicles v
    JOIN Insurance i ON v.InsuranceID = i.InsuranceID
    WHERE v.VehicleID = p_vehicle_id;
    
    IF v_ins_status <> 'Active' OR v_ins_end < CURRENT_DATE THEN
        RAISE EXCEPTION 'Booking Denied: Vehicle does not have an active insurance policy.'
        USING ERRCODE = '45000';
    END IF;
    
    -- 4. Calculate total amount
    v_days := p_return_date - p_pickup_date;
    IF v_days <= 0 THEN
        RAISE EXCEPTION 'Booking Denied: Return date must be after pickup date.'
        USING ERRCODE = '45000';
    END IF;
    
    v_cost := CalculateRentalCost(p_vehicle_id, v_days);
    v_total := v_cost - COALESCE(p_discount, 0.00);
    IF v_total < 0.00 THEN
        v_total := 0.00;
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
END;
$$;

-- Procedure: ReturnVehicle
CREATE OR REPLACE PROCEDURE ReturnVehicle(
    p_booking_id INT,
    p_actual_return_date DATE,
    p_current_mileage INT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_vehicle_id INT;
    v_old_mileage INT;
BEGIN
    SELECT VehicleID INTO v_vehicle_id FROM Bookings WHERE BookingID = p_booking_id;
    SELECT CurrentMileage INTO v_old_mileage FROM Vehicles WHERE VehicleID = v_vehicle_id;
    
    IF p_current_mileage < v_old_mileage THEN
        RAISE EXCEPTION 'Return Rejected: Entered mileage is less than the current mileage.'
        USING ERRCODE = '45000';
    END IF;
    
    -- 1. Update Booking
    UPDATE Bookings 
    SET ActualReturnDate = p_actual_return_date
    WHERE BookingID = p_booking_id;
    
    -- 2. Update Vehicle Status & Mileage
    UPDATE Vehicles 
    SET Status = 'Available', CurrentMileage = p_current_mileage 
    WHERE VehicleID = v_vehicle_id;
END;
$$;

-- Procedure: CancelBooking
CREATE OR REPLACE PROCEDURE CancelBooking(p_booking_id INT)
LANGUAGE plpgsql
AS $$
DECLARE
    v_vehicle_id INT;
BEGIN
    SELECT VehicleID INTO v_vehicle_id FROM Bookings WHERE BookingID = p_booking_id;
    
    UPDATE Bookings SET BookingStatus = 'Cancelled' WHERE BookingID = p_booking_id;
    
    UPDATE Vehicles SET Status = 'Available' WHERE VehicleID = v_vehicle_id;
END;
$$;

-- Procedure: ScheduleMaintenance
CREATE OR REPLACE PROCEDURE ScheduleMaintenance(
    p_vehicle_id INT,
    p_maint_date DATE,
    p_type VARCHAR,
    p_cost DECIMAL,
    p_remarks TEXT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_mileage INT;
BEGIN
    SELECT CurrentMileage INTO v_mileage FROM Vehicles WHERE VehicleID = p_vehicle_id;
    
    INSERT INTO Maintenance (VehicleID, MaintenanceDate, Mileage, MaintenanceType, Cost, Status, Remarks)
    VALUES (p_vehicle_id, p_maint_date, v_mileage, p_type, p_cost, 'Scheduled', p_remarks);
    
    UPDATE Vehicles SET Status = 'Maintenance' WHERE VehicleID = p_vehicle_id;
END;
$$;

-- Function: GenerateInvoice (Returns Result Set for PHP)
CREATE OR REPLACE FUNCTION GenerateInvoice(p_booking_id INT)
RETURNS TABLE (
    BookingID INT, PickupDate DATE, ReturnDate DATE, ActualReturnDate DATE, PickupLocation VARCHAR, ReturnLocation VARCHAR, 
    RentalDays INT, BookingStatus type_booking_status, TotalAmount DECIMAL, LateFee DECIMAL, Discount DECIMAL, PaidAmount DECIMAL, CreatedAt TIMESTAMP,
    FirstName VARCHAR, LastName VARCHAR, Email VARCHAR, Phone VARCHAR, CNIC VARCHAR, CustAddress VARCHAR, CustCity VARCHAR,
    RegistrationNumber VARCHAR, Brand VARCHAR, Model VARCHAR, Color VARCHAR, Category type_category, DailyRentalRate DECIMAL,
    BranchName VARCHAR, BranchAddress VARCHAR, BranchPhone VARCHAR, InvoicePayments JSON
)
LANGUAGE plpgsql
AS $$
BEGIN
    RETURN QUERY
    SELECT 
        b.BookingID, b.PickupDate, b.ReturnDate, b.ActualReturnDate, b.PickupLocation, b.ReturnLocation, 
        b.RentalDays, b.BookingStatus, b.TotalAmount, b.LateFee, b.Discount, b.PaidAmount, b.CreatedAt,
        c.FirstName, c.LastName, c.Email, c.Phone, c.CNIC, c.Address AS CustAddress, c.City AS CustCity,
        v.RegistrationNumber, v.Brand, v.Model, v.Color, v.Category, v.DailyRentalRate,
        br.BranchName, br.Address AS BranchAddress, br.Phone AS BranchPhone,
        (SELECT COALESCE(json_agg(
            json_build_object(
                'PaymentID', p.PaymentID,
                'Amount', p.Amount,
                'PaymentMethod', p.PaymentMethod,
                'TransactionID', p.TransactionID,
                'PaymentStatus', p.PaymentStatus,
                'PaymentDate', p.PaymentDate
            )
        ), '[]'::json) FROM Payments p WHERE p.BookingID = b.BookingID) AS InvoicePayments
    FROM Bookings b
    JOIN Customers c ON b.CustomerID = c.CustomerID
    JOIN Vehicles v ON b.VehicleID = v.VehicleID
    JOIN Branches br ON v.BranchID = br.BranchID
    WHERE b.BookingID = p_booking_id;
END;
$$;

-- Procedure: AddVehicle
CREATE OR REPLACE PROCEDURE AddVehicle(
    p_reg_num VARCHAR,
    p_brand VARCHAR,
    p_model VARCHAR,
    p_year INT,
    p_color VARCHAR,
    p_fuel VARCHAR,
    p_trans VARCHAR,
    p_cat VARCHAR,
    p_seats INT,
    p_rate DECIMAL,
    p_mileage INT,
    p_ins_id INT,
    p_branch_id INT,
    p_image VARCHAR
)
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO Vehicles (RegistrationNumber, Brand, Model, Year, Color, FuelType, Transmission, Category, Seats, DailyRentalRate, CurrentMileage, Status, InsuranceID, BranchID, Image)
    VALUES (p_reg_num, p_brand, p_model, p_year, p_color, p_fuel::type_fuel, p_trans::type_transmission, p_cat::type_category, p_seats, p_rate, p_mileage, 'Available', p_ins_id, p_branch_id, p_image);
END;
$$;

-- Procedure: RegisterCustomer
CREATE OR REPLACE PROCEDURE RegisterCustomer(
    p_fname VARCHAR,
    p_lname VARCHAR,
    p_cnic VARCHAR,
    p_license VARCHAR,
    p_lic_exp DATE,
    p_phone VARCHAR,
    p_email VARCHAR,
    p_password VARCHAR,
    p_address VARCHAR,
    p_city VARCHAR
)
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO Customers (FirstName, LastName, CNIC, DrivingLicense, LicenseExpiry, Phone, Email, Password, Address, City)
    VALUES (p_fname, p_lname, p_cnic, p_license, p_lic_exp, p_phone, p_email, p_password, p_address, p_city);
END;
$$;

-- Procedure: ReceivePayment
CREATE OR REPLACE PROCEDURE ReceivePayment(
    p_booking_id INT,
    p_amount DECIMAL,
    p_method VARCHAR,
    p_tx_id VARCHAR
)
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO Payments (BookingID, Amount, PaymentMethod, TransactionID, PaymentStatus)
    VALUES (p_booking_id, p_amount, p_method::type_payment_method, p_tx_id, 'Paid');
END;
$$;

-- ==========================================
-- 8. Create Views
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
GROUP BY v.VehicleID, v.RegistrationNumber, v.Brand, v.Model;

-- View 2: Revenue Per Vehicle
CREATE OR REPLACE VIEW view_revenue_per_vehicle AS
SELECT 
    v.VehicleID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    v.Category,
    COALESCE(SUM(p.Amount), 0.00) AS TotalRevenueGenerated
FROM Vehicles v
LEFT JOIN Bookings b ON v.VehicleID = b.VehicleID
LEFT JOIN Payments p ON b.BookingID = p.BookingID AND p.PaymentStatus = 'Paid'
GROUP BY v.VehicleID, v.RegistrationNumber, v.Brand, v.Model, v.Category;

-- View 3: Monthly Revenue Summary
CREATE OR REPLACE VIEW view_monthly_revenue AS
SELECT 
    TO_CHAR(PaymentDate, 'YYYY-MM') AS RevenueMonth,
    COUNT(PaymentID) AS TransactionsCount,
    SUM(Amount) AS TotalRevenue
FROM Payments
WHERE PaymentStatus = 'Paid'
GROUP BY TO_CHAR(PaymentDate, 'YYYY-MM')
ORDER BY RevenueMonth DESC;

-- View 4: Active Maintenance Logs
CREATE OR REPLACE VIEW view_active_maintenance AS
SELECT 
    m.MaintenanceID,
    v.RegistrationNumber,
    v.Brand,
    v.Model,
    m.MaintenanceDate,
    m.Mileage,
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
    (i.EndDate - CURRENT_DATE) AS DaysRemaining,
    CASE 
        WHEN i.EndDate < CURRENT_DATE THEN 'Expired'
        WHEN i.EndDate <= (CURRENT_DATE + 30) THEN 'Expiring Soon'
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
    (COALESCE(b.ActualReturnDate, CURRENT_DATE) - b.ReturnDate) AS DaysOverdue,
    b.LateFee,
    b.BookingStatus
FROM Bookings b
JOIN Customers c ON b.CustomerID = c.CustomerID
JOIN Vehicles v ON b.VehicleID = v.VehicleID
WHERE (b.ActualReturnDate > b.ReturnDate) 
   OR (b.ActualReturnDate IS NULL AND CURRENT_DATE > b.ReturnDate AND b.BookingStatus IN ('Confirmed', 'Active'));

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
GROUP BY c.CustomerID, c.FirstName, c.LastName, c.Email, c.Phone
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
GROUP BY v.VehicleID, v.RegistrationNumber, v.Brand, v.Model, v.Category;


-- ==========================================
-- 9. Seed Data Setup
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
('Jubilee Life Insurance', 'JUB-CAR-00234', 'Third-Party Liability', 15000.00, '2025-08-01', '2026-08-01', 'Active'),
('IGI General Insurance', 'IGI-POL-44589', 'Full Comprehensive', 48000.00, '2025-01-01', '2026-06-30', 'Expired');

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

-- 4. Customers Seed
INSERT INTO Customers (FirstName, LastName, CNIC, DrivingLicense, LicenseExpiry, Phone, Email, Password, Address, City) VALUES
('Ali', 'Khan', '37405-1234567-1', 'DL-ISB-88910', '2028-12-31', '+923001234567', 'ali.khan@gmail.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'House 42, Sector F-8/2', 'Islamabad'),
('Sara', 'Ahmed', '35201-9876543-2', 'DL-LHR-22345', '2029-06-15', '+923219876543', 'sara.ahmed@yahoo.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'Apartment 5B, Eden Heights, Gulberg III', 'Lahore'),
('Zain', 'Siddiqui', '42201-5566778-3', 'DL-KHI-44569', '2027-09-20', '+923335556677', 'zain.siddiqui@gmail.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'Street 3, Phase 6 Defense', 'Karachi'),
('Usman', 'Dar', '34101-3344556-7', 'DL-GRW-00912', '2028-03-10', '+923456677889', 'usman.dar@outlook.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'PMA Road, Cantt', 'Kakul'),
('Ayesha', 'Malik', '37405-7766554-4', 'DL-RWP-11220', '2026-05-01', '+923124455667', 'ayesha.malik@gmail.com', '$2y$10$AWXFCAnGPu1KoIBGV9bkeuOlr6fr09pwXh5v6aK7GX6o/Uol1Xyza', 'Plot 105, Phase 4 Bahria Town', 'Rawalpindi');

-- 5. Employees Seed
INSERT INTO Employees (Name, Phone, Email, Role, Password, Salary, BranchID) VALUES
('Administrator', '+9251555000', 'malik@gmail.com', 'Admin', '$2y$10$dsrBhCovhAFK5BHho0DpCuzyRM5faItooiZN3SraQAEtzq2O1pv5i', 150000.00, 1),
('Bilal Khan', '+92321111222', 'bilal.khan@smartrental.com', 'Employee', '$2y$10$2F5LasgB.kxcnlvYaHsciuAFzs3gkfbs6z9ndafuxmUiyz4aCMb3O', 65000.00, 1),
('Faisal Shah', '+92333444555', 'faisal.shah@smartrental.com', 'Employee', '$2y$10$2F5LasgB.kxcnlvYaHsciuAFzs3gkfbs6z9ndafuxmUiyz4aCMb3O', 60000.00, 2),
('Kanza Malik', '+92315666777', 'kanza.malik@smartrental.com', 'Employee', '$2y$10$2F5LasgB.kxcnlvYaHsciuAFzs3gkfbs6z9ndafuxmUiyz4aCMb3O', 62000.00, 3);

-- 6. Bookings Seed
INSERT INTO Bookings (CustomerID, VehicleID, PickupDate, ReturnDate, ActualReturnDate, PickupLocation, ReturnLocation, RentalDays, BookingStatus, TotalAmount, Discount, PaidAmount, CreatedBy) VALUES
(1, 1, '2026-06-01', '2026-06-05', '2026-06-05', 'Downtown Main Branch', 'Downtown Main Branch', 4, 'Returned', 34000.00, 0.00, 34000.00, 2),
(2, 5, '2026-06-10', '2026-06-12', '2026-06-12', 'Gulberg Executive Hub', 'Gulberg Executive Hub', 2, 'Returned', 13000.00, 0.00, 13000.00, 3),
(3, 3, '2026-06-15', '2026-06-20', '2026-06-22', 'Clifton Waterfront Branch', 'Clifton Waterfront Branch', 5, 'Returned', 44000.00, 0.00, 44000.00, 4),
(1, 7, '2026-07-01', '2026-07-03', '2026-07-03', 'Downtown Main Branch', 'Downtown Main Branch', 2, 'Returned', 70000.00, 0.00, 70000.00, 2),
(2, 2, '2026-07-05', '2026-07-10', NULL, 'Gulberg Executive Hub', 'Gulberg Executive Hub', 5, 'Confirmed', 110000.00, 0.00, 110000.00, 3);

-- Update Vehicle 2 status manually to booked
UPDATE Vehicles SET Status = 'Booked' WHERE VehicleID = 2;

-- 7. Payments Seed
INSERT INTO Payments (BookingID, Amount, PaymentMethod, TransactionID, PaymentStatus, PaymentDate) VALUES
(1, 34000.00, 'Card', 'TXN-9988102', 'Paid', '2026-06-01 10:15:00'),
(2, 13000.00, 'Cash', 'TXN-0012399', 'Paid', '2026-06-10 11:00:00'),
(3, 44000.00, 'Bank Transfer', 'TXN-8877112', 'Paid', '2026-06-15 14:30:00'),
(4, 70000.00, 'Online Payment', 'TXN-QR-55612', 'Paid', '2026-07-01 09:00:00');
