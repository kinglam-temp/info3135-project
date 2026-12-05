# Inventory Management System

## Description
An inventory management system developed for INFO 3135. The system allows users to manage products, categories, suppliers, and inventory stock movements through a web interface.

## Technologies
- PHP 8.x
- MariaDB
- HTML
- CSS
- JavaScript
- Bootstrap

## Requirements
- XAMPP or an equivalent local development environment
- PHP 8.x
- MariaDB or MySQL
- Web browser

## Installation and Setup

1. Install and start XAMPP.
2. Place the project folder inside the `htdocs` directory.
3. Start Apache and MySQL through the XAMPP Control Panel.
4. Open phpMyAdmin.
5. Import the provided SQL script from the `database` folder to create the database, tables, default roles, and initial administrator account.
6. Update the database connection settings in the project configuration file if necessary.
7. Open the application in your browser:

   `http://localhost/info3135-project/`

## Default Administrator Account

| Field | Value |
|---|---|
| Email | admin@example.com |
| Password | Admin123! |

Security Notice: The default administrator credentials are provided for initial setup and demonstration purposes only. Change the administrator password immediately after your first login. Do not reuse these credentials in other applications.

## Database Configuration

1. Navigate to the project's configuration directory.
2. Create a file named `db_config.php`.
3. Add the following database configuration, adjusting the values to match your local environment:

```php
<?php
$host = "localhost";
$dbname = "inventory_management";
$username = "root";
$password = "";

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
```

4. Save the file and ensure the application can access it.

## Features
- User registration and authentication
- Role-based access control (Admin, Staff, Viewer)
- Category management
- Supplier management
- Product management
- Inventory stock movement tracking

## Project Documentation
Additional technical documentation and database information can be found in the `documentation` folder.

## Notes
This project was developed as an academic assignment. Some planned features may not be implemented.