-- Create Database
CREATE DATABASE IF NOT EXISTS taskrabbit_platform;
USE taskrabbit_platform;

-- Admin Table
CREATE TABLE admin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    reset_token VARCHAR(255) NULL,
    reset_expiry DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users Table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NULL,
    password VARCHAR(255) NOT NULL,
    address TEXT NULL,
    city VARCHAR(50) NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    status ENUM('active', 'blocked') DEFAULT 'active',
    dark_mode TINYINT(1) DEFAULT 0,
    email_notifications TINYINT(1) DEFAULT 1,
    sms_notifications TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- User Saved Addresses
CREATE TABLE user_addresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    label VARCHAR(100) NULL,
    address TEXT NOT NULL,
    city VARCHAR(50) NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Categories Table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    icon VARCHAR(100) NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services Table
CREATE TABLE services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10, 2) NOT NULL,
    duration VARCHAR(50) NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Workers Table
CREATE TABLE workers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    address TEXT NULL,
    city VARCHAR(50) NULL,
    skills TEXT NULL,
    id_proof VARCHAR(255) NULL,
    profile_photo VARCHAR(255) NULL,
    status ENUM('pending', 'approved', 'rejected', 'blocked') DEFAULT 'pending',
    availability ENUM('available', 'busy', 'offline') DEFAULT 'available',
    dark_mode TINYINT(1) DEFAULT 0,
    email_notifications TINYINT(1) DEFAULT 1,
    sms_notifications TINYINT(1) DEFAULT 0,
    job_alerts TINYINT(1) DEFAULT 1,
    total_earnings DECIMAL(10, 2) DEFAULT 0.00,
    rating DECIMAL(2,1) DEFAULT 0.0,
    experience_years INT DEFAULT 0,
    reset_token VARCHAR(255) NULL,
    reset_expiry DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings Table
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    worker_id INT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    scheduled_date DATE NULL,
    scheduled_time TIME NULL,
    address TEXT NOT NULL,
    city VARCHAR(50) NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    phone VARCHAR(20) NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    booking_fee DECIMAL(10, 2) DEFAULT 0.00,
    discount_amount DECIMAL(10, 2) DEFAULT 0.00,
    tip_amount DECIMAL(10, 2) DEFAULT 0.00,
    estimated_cost DECIMAL(10, 2) DEFAULT 0.00,
    status ENUM('pending', 'confirmed', 'assigned', 'scheduled', 'arrived', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid') DEFAULT 'pending',
    payment_ref VARCHAR(255) NULL,
    coupon_code VARCHAR(50) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE SET NULL
);

-- Site Settings Table
CREATE TABLE site_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Notifications Table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    worker_id INT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT 'general',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Offers Table
CREATE TABLE offers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(10, 2) NOT NULL,
    min_order_amount DECIMAL(10, 2) DEFAULT 0.00,
    max_discount_amount DECIMAL(10, 2) NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    target_audience ENUM('all_users', 'specific_users') DEFAULT 'all_users',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Offer Users Mapping
CREATE TABLE offer_users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    offer_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_offer_user (offer_id, user_id)
);

-- Coupons Table
CREATE TABLE coupons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    offer_id INT NOT NULL,
    code VARCHAR(50) UNIQUE NOT NULL,
    usage_limit INT NULL,
    used_count INT DEFAULT 0,
    per_user_limit INT DEFAULT 1,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Coupon Usage Table
CREATE TABLE coupon_usages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    coupon_id INT NOT NULL,
    user_id INT NOT NULL,
    booking_id INT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('auto_assign_recommended_worker', '1'),
('booking_fee_percent', '10'),
('worker_session_timeout_minutes', '10'),
('platform_name', 'TaskRabbit'),
('support_email', 'support@example.com'),
('support_phone', '');

-- Insert Default Admin
INSERT INTO admin (username, email, password)
VALUES ('admin', 'admin@taskrabbit.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Default password: password

-- Insert Sample Categories
INSERT INTO categories (name, description, icon, status) VALUES
('Home Cleaning', 'Professional home cleaning services', 'fas fa-broom', 'active'),
('Handyman', 'General repairs and maintenance', 'fas fa-tools', 'active'),
('Moving & Packing', 'Moving assistance and packing services', 'fas fa-truck-moving', 'active'),
('Assembly', 'Furniture and equipment assembly', 'fas fa-screwdriver', 'active'),
('Plumbing', 'Plumbing repairs and installations', 'fas fa-wrench', 'active'),
('Electrical', 'Electrical work and repairs', 'fas fa-bolt', 'active'),
('Painting', 'Interior and exterior painting', 'fas fa-paint-roller', 'active'),
('Gardening', 'Lawn care and gardening services', 'fas fa-leaf', 'active');

-- Insert Sample Services
INSERT INTO services (category_id, name, description, price, duration, status) VALUES
(1, 'Deep House Cleaning', 'Complete deep cleaning of your entire home', 89.99, '3-4 hours', 'active'),
(1, 'Apartment Cleaning', 'Standard cleaning for apartments', 59.99, '2-3 hours', 'active'),
(2, 'General Repairs', 'Fix minor issues around your home', 49.99, '1-2 hours', 'active'),
(2, 'TV Mounting', 'Professional TV mounting service', 79.99, '1 hour', 'active'),
(3, 'Small Move (1 Bedroom)', 'Moving assistance for small apartments', 199.99, '4-6 hours', 'active'),
(3, 'Packing Service', 'Professional packing of your belongings', 149.99, '3-4 hours', 'active'),
(4, 'IKEA Furniture Assembly', 'Assembly of IKEA furniture items', 69.99, '2-3 hours', 'active'),
(4, 'General Furniture Assembly', 'Assembly of any furniture', 59.99, '1-2 hours', 'active'),
(5, 'Leak Repair', 'Fix leaking faucets and pipes', 89.99, '1-2 hours', 'active'),
(5, 'Drain Cleaning', 'Clear clogged drains', 79.99, '1 hour', 'active'),
(6, 'Light Fixture Installation', 'Install new light fixtures', 69.99, '1 hour', 'active'),
(6, 'Outlet/Switch Repair', 'Fix electrical outlets and switches', 59.99, '1 hour', 'active'),
(7, 'Room Painting', 'Paint a single room', 199.99, '4-6 hours', 'active'),
(7, 'Exterior House Painting', 'Paint exterior of house', 499.99, '2-3 days', 'active'),
(8, 'Lawn Mowing', 'Mow and edge your lawn', 49.99, '1-2 hours', 'active'),
(8, 'Garden Maintenance', 'Complete garden care', 89.99, '2-3 hours', 'active');

-- Insert Sample Users
INSERT INTO users (full_name, email, phone, password, address, city, status) VALUES
('John Doe', 'john@example.com', '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '123 Main St', 'Mumbai', 'active'),
('Jane Smith', 'jane@example.com', '9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '456 Park Ave', 'Delhi', 'active');

-- Insert Sample Workers
INSERT INTO workers (full_name, email, phone, password, address, city, skills, status, availability, rating, experience_years) VALUES
('Mike Johnson', 'mike@worker.com', '9876543220', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '789 Worker St', 'Mumbai', 'Home Cleaning, Handyman', 'approved', 'available', 4.5, 5),
('Sarah Williams', 'sarah@worker.com', '9876543221', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '321 Service Rd', 'Mumbai', 'Plumbing, Electrical', 'approved', 'available', 4.8, 7),
('John Smith', 'john@worker.com', '9876543222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '456 Labor Ln', 'Delhi', 'Painting, Carpentry', 'approved', 'available', 4.2, 3),
('Emma Davis', 'emma@worker.com', '9876543223', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '789 Trade St', 'Mumbai', 'Gardening, Moving', 'approved', 'available', 4.6, 4);

-- Urban Company UI Defaults
INSERT INTO site_settings (setting_key, setting_value) VALUES
('hero_title', 'Home services at your doorstep'),
('hero_subtitle', 'Trusted professionals for cleaning, repairs, and more. Book instantly or schedule ahead.'),
('primary_color', '#10B981'),
('secondary_color', '#059669'),
('hero_images', '[]'),
('enable_categories', '1'),
('enable_services', '1'),
('enable_how_it_works', '1'),
('cta_become_worker_text', 'Become a Worker'),
('trust_workers', '10000'),
('trust_jobs', '50000'),
('trust_rating', '4.8')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);



