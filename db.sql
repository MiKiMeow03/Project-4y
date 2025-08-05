-- สร้างฐานข้อมูล
CREATE DATABASE IF NOT EXISTS db_restaurant CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE db_restaurant;

-- ตารางลูกค้า
CREATE TABLE IF NOT EXISTS customers (
    cus_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตารางผู้ใช้ระบบ (สำหรับ admin และ customer)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'customer') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตารางหมวดหมู่อาหาร
CREATE TABLE IF NOT EXISTS categories (
    cat_id INT AUTO_INCREMENT PRIMARY KEY,
    cat_name VARCHAR(100) NOT NULL,
    cat_description TEXT
);

-- ตารางสินค้า/เมนูอาหาร
CREATE TABLE IF NOT EXISTS products (
    pro_id INT AUTO_INCREMENT PRIMARY KEY,
    pro_name VARCHAR(200) NOT NULL,
    pro_description TEXT,
    pro_price DECIMAL(10,2) NOT NULL,
    pro_image VARCHAR(255),
    cat_id INT,
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cat_id) REFERENCES categories(cat_id)
);

-- ตารางการจองอาหารล่วงหน้า
CREATE TABLE IF NOT EXISTS pre_orders (
    pre_id INT AUTO_INCREMENT PRIMARY KEY,
    cus_id INT NOT NULL,
    pre_datetime DATETIME NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cus_id) REFERENCES customers(cus_id)
);

-- ตารางรายละเอียดการจองอาหาร
CREATE TABLE IF NOT EXISTS pre_order_details (
    detail_id INT AUTO_INCREMENT PRIMARY KEY,
    pre_id INT NOT NULL,
    pro_id INT NOT NULL,
    quantity INT NOT NULL,
    price_per_unit DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pre_id) REFERENCES pre_orders(pre_id),
    FOREIGN KEY (pro_id) REFERENCES products(pro_id)
);

-- ตารางคำสั่งซื้อ (สำหรับรับที่ร้าน)
CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    order_type ENUM('pickup', 'delivery') DEFAULT 'pickup',
    status ENUM('pending', 'preparing', 'ready', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตารางรายละเอียดคำสั่งซื้อ
CREATE TABLE IF NOT EXISTS order_details (
    detail_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    pro_id INT NOT NULL,
    quantity INT NOT NULL,
    price_per_unit DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (pro_id) REFERENCES products(pro_id)
);

-- เพิ่มข้อมูลตัวอย่าง
INSERT INTO categories (cat_name, cat_description) VALUES
('อาหารจานหลัก', 'เมนูอาหารจานหลักต่างๆ'),
('เครื่องดื่ม', 'เครื่องดื่มเย็นและร้อน'),
('ของหวาน', 'ของหวานและขนมต่างๆ');

INSERT INTO products (pro_name, pro_description, pro_price, cat_id, pro_image) VALUES
('ข้าวผัดกุ้ง', 'ข้าวผัดกุ้งสด ใส่ไข่ ผักรวม', 120.00, 1, 'khao-pad-kung.jpg'),
('ผัดไทย', 'ผัดไทยแท้ รสชาติต้นตำรับ', 80.00, 1, 'pad-thai.jpg'),
('ต้มยำกุ้ง', 'ต้มยำกุ้งน้ำข้น รสจัดจ้าน', 150.00, 1, 'tom-yum-kung.jpg'),
('น้ำเปล่า', 'น้ำดื่มบริสุทธิ์', 10.00, 2, 'water.jpg'),
('โค้ก', 'เครื่องดื่มอัดลม', 25.00, 2, 'coke.jpg'),
('ไอศกรีมวานิลลา', 'ไอศกรีมรสวานิลลาเข้มข้น', 45.00, 3, 'ice-cream.jpg');

INSERT INTO customers (first_name, last_name, email, phone, password) VALUES
('เพชรลดา', 'พรมลี', 'petchrada@email.com', '0812345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@restaurant.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('customer1', 'customer@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');