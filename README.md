
# Inventory & Order Management System

A web-based Inventory and Order Management System developed using PHP and MySQL. This system helps businesses manage products, stock levels, suppliers, customers, and orders through a user-friendly dashboard.

The system provides separate Admin and Staff access with role-based permissions to support secure and organized inventory operations.

## Project Overview

This project was developed as a portfolio project to demonstrate practical skills in web development, database management, backend development, API development, and system security.


## Features

### Admin Features
- Admin login and authentication
- Create and manage Admin accounts
- Create and manage Staff accounts
- Manage products, categories, and suppliers
- Manage customers and orders
- Monitor inventory and stock movements
- View dashboard statistics and charts
- Generate sales reports
- Export sales reports as CSV and PDF

### Staff Features
- Secure Staff login
- View and manage products
- Manage customers and orders
- Record stock in and stock out transactions
- Monitor inventory levels
- View notifications and sales reports

### Additional Features
- Role-based access control
- Secure password hashing
- Low-stock notifications
- Real-time email delivery for welcome messages
- REST API for product management
- CSRF protection for selected forms
- Responsive dashboard interface


## Technologies Used

### Frontend
- HTML5
- CSS3
- JavaScript
- Chart.js

### Backend
- PHP
- MySQL

### Libraries & Tools
- PHPMailer – Email functionality
- Dompdf – PDF report generation
- Composer – PHP dependency management
- XAMPP – Local development environment
- phpMyAdmin – Database management
- Postman – API testing
- Git & GitHub – Version control
- Visual Studio Code – Code editor

## Installation & Setup

### Prerequisites
Make sure the following tools are installed:

- XAMPP
- PHP 8.2 or later
- Composer
- Git

### 1. Clone the Repository

```bash
git clone https://github.com/tileeshiyatharushia-byte/Inventory-Management-System.git
```

### 2. Move the Project

Move the downloaded project folder into the XAMPP `htdocs` directory.

### 3. Start XAMPP

Start the following services from XAMPP Control Panel:

- Apache
- MySQL

### 4. Create the Database

1. Open phpMyAdmin.
2. Import the SQL file located at `database/inventory_management_db.sql`.
3. The SQL file contains the database table structures.

### 5. Configure Database Connection

Open `config/db.php` and update the database connection settings according to your local MySQL configuration.

### 6. Install PHP Dependencies

Open a terminal inside the project folder and run:

```bash
composer install
```


### 7. Configure Email Settings

1. Navigate to the `config` folder.
2. Copy `mail.example.php`.
3. Rename the copied file to `mail.php`.
4. Open `mail.php`.
5. Add your own Gmail address and Google App Password.

The `mail.php` file is excluded from Git using `.gitignore` to protect email credentials.

Never upload actual Gmail credentials or App Passwords to GitHub.


### 8. Run the Application

Open the following URL in your browser:

```text
http://localhost/inventory-management-system/
```
### 8. Run the Application

1. Start Apache and MySQL from XAMPP Control Panel.
2. Open your browser.
3. Navigate to:

   http://localhost/inventory-management-system/

4. The application will redirect to the Login Page.
5. Log in using an existing Admin or Staff account.

## Screenshots

### Admin Dashboard
![Admin Dashboard](screenshots/admin-dashboard.png)

### Products Management
![Products Management](screenshots/products.png)

### Inventory Management
![Inventory Management](screenshots/inventory.png)

### Orders Management
![Orders Management](screenshots/orders.png)

### Sales Reports
![Sales Reports](screenshots/sales-reports.png)