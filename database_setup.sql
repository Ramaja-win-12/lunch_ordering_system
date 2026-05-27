-- =====================================================
-- CREATE DATABASE
-- =====================================================
CREATE DATABASE IF NOT EXISTS lunch_ordering_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE lunch_ordering_system;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone_number INT NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('employee', 'student', 'admin') DEFAULT 'employee',
    department VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- MENU TABLE
-- =====================================================
CREATE TABLE menu (
    id INT PRIMARY KEY AUTO_INCREMENT,
    menu_name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) DEFAULT 0.00,
    menu_date DATE NOT NULL,
    day ENUM('monday','tuesday','wednesday','thursday','friday','saturday','sunday'),
    meal_type ENUM('breakfast','lunch','dinner') DEFAULT 'lunch',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX(menu_date),
    INDEX(day),
    INDEX(meal_type)
) ENGINE=InnoDB;

-- =====================================================
-- ORDERS TABLE (NO QUANTITY)
-- One user = one menu order
-- =====================================================
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    menu_id INT NOT NULL,
    menu_name VARCHAR(100) NOT NULL, -- Store menu name for easier reporting
    order_status ENUM('pending','completed','cancelled') DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_menu
        FOREIGN KEY (menu_id)
        REFERENCES menu(id)
        ON DELETE CASCADE,

    INDEX(order_status),
    INDEX(order_date)
) ENGINE=InnoDB;

-- =====================================================
-- SAMPLE MENUS (THIS WEEK)
-- =====================================================
INSERT INTO menu (menu_name, description, price, menu_date, day, meal_type) VALUES
('Eggs & Toast', 'Scrambled eggs with buttered toast', 3.50, CURDATE(), 'monday', 'breakfast'),
('Grilled Chicken', 'Grilled chicken with rice and vegetables', 6.00, CURDATE(), 'monday', 'lunch'),
('Beef Stew', 'Beef stew with potatoes and carrots', 5.50, CURDATE(), 'monday', 'dinner'),

('Pancakes', 'Fluffy pancakes with syrup and butter', 3.00, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'tuesday', 'breakfast'),
('Fish & Chips', 'Fried fish with potato chips and coleslaw', 6.50, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'tuesday', 'lunch'),
('Pasta Carbonara', 'Creamy pasta with eggs and bacon', 5.80, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'tuesday', 'dinner');

-- =====================================================
-- ADMIN USER
-- Password: admin123  (Generate real hash using password_hash)
-- =====================================================
INSERT INTO users (username, email, phone_number, password, role)
VALUES ('admin', 'admin@example.com', 1234567890, '$2y$10$examplehashxxxxxxxxxxxxxxxxxxxxxxxx', 'admin');

-- =====================================================




-- =====================================================
INSERT INTO orders (user_id,username, menu_id, order_status)
VALUES
(2, 1, 'pending'),
(2, 2, 'completed');