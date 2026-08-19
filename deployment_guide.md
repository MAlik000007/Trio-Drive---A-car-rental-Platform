# Smart Vehicle Rental Management System - Deployment Guide

This document details the configuration, deployment, and testing steps for the **Smart Vehicle Rental Management System** on XAMPP.

---

## 1. Directory Structure Setup

Copy the entire `Car Rental` project folder from its current location to your XAMPP web root:
- **Source**: `e:\Car Rental`
- **Destination**: `E:\Documents\xamp\htdocs\Car Rental`

Ensure the folder structure inside `htdocs\Car Rental` matches the following layout:
```
Car Rental/
├── config/
│   └── db.php                  # Database connection settings using PDO
├── database/
│   ├── schema.sql              # SQL Schema (3NF) containing tables, triggers, SP, views, and seed data
│   └── setup.php               # Database Installation & Reset Wizard (Web UI)
├── includes/
│   ├── helpers.php             # Core helpers, validation routines, CSRF tokens
│   ├── header.php              # UI Header template
│   ├── sidebar.php             # Dynamic sidebar navigation (RBAC)
│   └── footer.php              # JS assets, plugins, and animation hooks
├── authentication/
│   ├── login.php               # Glassmorphic Login Controller
│   ├── register.php            # Customer self-registration form
│   ├── logout.php              # Terminate active sessions
│   └── forgot-password.php     # Password recovery view
├── views/
│   ├── dashboard.php           # Unified Admin/Employee/Customer statistics and charts
│   ├── vehicles.php            # Fleet listings, CRUD, mileage logs, image uploads
│   ├── customers.php           # Customer database, details popup, license checks
│   ├── bookings.php            # Rental wizard, pickup returns, payment logs
│   ├── maintenance.php         # Workshop scheduling and repairs tracking
│   ├── insurance.php           # Policy details and expiry check
│   ├── branches.php            # Branch outlet listings
│   └── invoice.php             # Digital receipt layout, print formats, QR Code
├── reports/
│   └── index.php               # Analytics reports dashboard (exportable)
├── api/
│   ├── check-availability.php  # JSON Endpoint for overlapping date validation
│   ├── charts-data.php         # JSON Endpoint providing datasets to Chart.js
│   └── payment-handler.php     # JSON Endpoint for booking payment capture
├── assets/
│   ├── css/
│   │   └── style.css           # Premium Glassmorphic stylesheet
│   └── js/
│       └── main.js             # Theme controllers, AJAX event handlers, SweetAlert hooks
├── scratch/
│   └── db_test.php             # Automated database validation script
└── uploads/                    # Vehicle uploads storage folder
```

---

## 2. Server Configuration & Database Setup

1. **Launch XAMPP Control Panel**:
   - Start the **Apache** service.
   - Start the **MySQL** service.

2. **Initialize Database**:
   - Open your web browser and navigate to:
     [http://localhost/Car%20Rental/database/setup.php](http://localhost/Car%20Rental/database/setup.php)
   - Click the **Initialize/Reset Database** button.
   - The setup wizard will automatically create the database `smart_car_rental`, configure all normalization keys, compile the triggers, compile the stored procedures, inject the scalar functions, construct the views, and seed dummy data.

---

## 3. Verify Database Integrity (Automated Suite)

To ensure that the advanced database triggers, constraints, functions, and views are running optimally:
- Navigate to: [http://localhost/Car%20Rental/scratch/db_test.php](http://localhost/Car%20Rental/scratch/db_test.php)
- This testing script executes automated checks:
  1. Checks date overlap block controls (**Trigger 1**: double booking block).
  2. Increments odometer mileage to test auto-maintenance schedules (**Trigger 2**: auto-maintenance check).
  3. Records returns to verify late fee penalties (**Trigger 3**: late return calculation).
  4. Records payments to check auto-paid toggle controls (**Trigger 4**: auto-Paid status).
  5. Validates queries on all **10 database views** (utilization, revenues, expirations, loyalty).

---

## 4. Default Seed Logins

Use these pre-configured user credentials to log in and inspect the dynamic interface:

### 1. Administrator (Admin role)
- **Email**: `malik@gmail.com`
- **Password**: `admin123`
- *Permissions*: Full control, manage fleet, branches, employees, view all reports, back up databases.

### 2. Bilal Khan (Employee role)
- **Email**: `bilal.khan@smartrental.com`
- **Password**: `employee123`
- *Permissions*: Create bookings, process returns, update mileage. Cannot delete records.

### 3. Ali Khan (Customer role)
- **Email**: `ali.khan@gmail.com`
- **Password**: `password123`
- *Permissions*: View available vehicles, book cars, view history logs, download receipts.
