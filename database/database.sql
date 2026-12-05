-- Creates database
CREATE DATABASE inventory_management;
USE inventory_management;
-- Creates Roles table
CREATE TABLE Roles (
    role_id INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);
-- Creates Users table
CREATE TABLE Users (
    user_id INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    -- username is not needed as this system uses email to log in
    email VARCHAR(255) NOT NULL UNIQUE, 
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_Roles
        FOREIGN KEY (role_id)
        REFERENCES roles(role_id)
);
-- Creates Categories table
CREATE TABLE Categories (
    category_id INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
-- Creates Suppliers table
CREATE TABLE Suppliers (
    supplier_id INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    supplier_name VARCHAR(100) NOT NULL,
    contact_name VARCHAR(100),
    email VARCHAR(255),
    phone VARCHAR(30),
    -- Supplier address is stored as a single field because separate address components are not required.
    address VARCHAR(255), 
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
-- Creates Products table
CREATE TABLE Products (
    product_id INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    sku VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    -- Current quantity of the product available in inventory
    quantity INT UNSIGNED NOT NULL DEFAULT 0, 
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_Categories
        FOREIGN KEY (category_id)
        REFERENCES categories(category_id),

    CONSTRAINT FK_Suppliers
        FOREIGN KEY (supplier_id)
        REFERENCES suppliers(supplier_id)
);
-- Creates Stock Movements table
CREATE TABLE Stock_Movements (
    movement_id INT UNSIGNED AUTO_INCREMENT NOT NULL PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    -- Type of stock movement:
    -- stock_in adds quantity
    -- stock_out subtracts quantity
    -- adjustment sets the current stock quantity
    movement_type ENUM('stock_in', 'stock_out', 'adjustment') NOT NULL,
    description TEXT NULL,
    previous_quantity INT UNSIGNED NOT NULL,
    -- Number of units affected by this movement
    quantity INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_Users
        FOREIGN KEY (user_id)
        REFERENCES users(user_id),

    CONSTRAINT FK_Products
        FOREIGN KEY (product_id)
        REFERENCES products(product_id)
);

-- Insert Admin, Staff, Viewer Roles into table
INSERT INTO roles (role_name)
VALUES
    ('Admin'),
    ('Staff'),
    ('Viewer');

-- Insert an admin account to initialize the system
INSERT INTO users (role_id, first_name, last_name, email, password_hash)
SELECT role_id, 'Admin', 'Account', 'admin@example.com', '$2y$12$fwHGenghxrlHUkHk5Ww0tuIjER6fZloMbef/rSBoX7mehhVkT2V6K'
FROM roles
WHERE role_name = 'Admin';


 