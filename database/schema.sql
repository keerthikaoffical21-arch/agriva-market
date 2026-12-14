-- ==========================================================
-- AGRIVA Agricultural Marketplace Database Schema
-- Compatible with MySQL 5.7+ / 8.0+ / MariaDB 10.4+
-- ==========================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS settlements;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS delivery_assignments;
DROP TABLE IF EXISTS deliveries;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS farmer_orders;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product_daily_availability;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS staff_permissions;
DROP TABLE IF EXISTS staff;
DROP TABLE IF EXISTS delivery_partners;
DROP TABLE IF EXISTS farms;
DROP TABLE IF EXISTS farmers;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS system_settings;

-- 1. Roles & Permissions
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    display_name_en VARCHAR(100) NOT NULL,
    display_name_ta VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) NOT NULL UNIQUE,
    name_en VARCHAR(150) NOT NULL,
    name_ta VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users (Authentication & Shared Identity)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    role_id INT NOT NULL,
    status ENUM('active', 'pending_approval', 'suspended', 'rejected') DEFAULT 'active',
    preferred_language ENUM('en', 'ta') DEFAULT 'en',
    avatar_url VARCHAR(255) DEFAULT NULL,
    last_login_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Customers
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    default_address TEXT,
    city VARCHAR(100) DEFAULT 'Chennai',
    state VARCHAR(100) DEFAULT 'Tamil Nadu',
    pincode VARCHAR(10) DEFAULT '600001',
    latitude DECIMAL(10, 8) DEFAULT 13.08270000,
    longitude DECIMAL(11, 8) DEFAULT 80.27070000,
    wallet_balance DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Farmers & Farms
CREATE TABLE farmers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    farmer_code VARCHAR(30) UNIQUE,
    id_proof_number VARCHAR(100),
    verification_status ENUM('unverified', 'pending', 'verified', 'rejected') DEFAULT 'pending',
    bank_account_holder VARCHAR(150),
    bank_account_number VARCHAR(50),
    bank_ifsc VARCHAR(20),
    bank_name VARCHAR(100),
    upi_id VARCHAR(100),
    total_earnings DECIMAL(12, 2) DEFAULT 0.00,
    rating DECIMAL(3, 2) DEFAULT 5.00,
    reviews_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE farms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    farm_name VARCHAR(200) NOT NULL,
    farm_name_ta VARCHAR(200),
    about_story TEXT,
    about_story_ta TEXT,
    address TEXT NOT NULL,
    village VARCHAR(100),
    district VARCHAR(100) NOT NULL,
    state VARCHAR(100) DEFAULT 'Tamil Nadu',
    pincode VARCHAR(10) NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    farm_size_acres DECIMAL(6, 2),
    is_organic_certified BOOLEAN DEFAULT FALSE,
    organic_cert_number VARCHAR(100),
    pickup_instructions TEXT,
    banner_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Delivery Partners
CREATE TABLE delivery_partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    partner_code VARCHAR(30) UNIQUE,
    vehicle_type ENUM('two_wheeler', 'auto_van', 'mini_truck', 'electric_scooter') DEFAULT 'two_wheeler',
    vehicle_number VARCHAR(30),
    driving_license_number VARCHAR(50),
    is_online BOOLEAN DEFAULT FALSE,
    is_fulltime BOOLEAN DEFAULT TRUE,
    priority_score DECIMAL(5, 2) DEFAULT 10.00,
    current_latitude DECIMAL(10, 8) DEFAULT 13.0827,
    current_longitude DECIMAL(11, 8) DEFAULT 80.2707,
    last_location_update DATETIME DEFAULT NULL,
    active_deliveries_count INT DEFAULT 0,
    max_concurrent_orders INT DEFAULT 3,
    total_trips_completed INT DEFAULT 0,
    rating DECIMAL(3, 2) DEFAULT 5.00,
    verification_status ENUM('pending', 'verified', 'suspended') DEFAULT 'verified',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Staff & Department Permissions
CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    staff_code VARCHAR(30) UNIQUE,
    department ENUM('operations', 'farmer_verification', 'finance', 'delivery_ops', 'general') DEFAULT 'operations',
    job_title VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE staff_permissions (
    staff_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (staff_id, permission_id),
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Product Categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) NOT NULL UNIQUE,
    name_en VARCHAR(100) NOT NULL,
    name_ta VARCHAR(100) NOT NULL,
    description_en VARCHAR(255),
    description_ta VARCHAR(255),
    icon VARCHAR(50) DEFAULT 'leaf',
    image_url VARCHAR(255),
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    category_id INT NOT NULL,
    title_en VARCHAR(200) NOT NULL,
    title_ta VARCHAR(200) NOT NULL,
    description_en TEXT,
    description_ta TEXT,
    unit ENUM('kg', 'gram', 'bunch', 'piece', 'box', 'liter', 'dozen') DEFAULT 'kg',
    unit_value VARCHAR(50) DEFAULT '1 kg',
    base_price DECIMAL(10, 2) NOT NULL,
    image_url VARCHAR(255),
    gallery_images JSON,
    is_organic BOOLEAN DEFAULT FALSE,
    harvest_freshness_hours INT DEFAULT 24,
    shelf_life_days INT DEFAULT 3,
    storage_type ENUM('ambient', 'cool_dry', 'refrigerated') DEFAULT 'ambient',
    min_order_qty INT DEFAULT 1,
    max_order_qty INT DEFAULT 50,
    status ENUM('active', 'inactive', 'archived') DEFAULT 'active',
    rating DECIMAL(3, 2) DEFAULT 5.00,
    reviews_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Daily Product Availability & Dynamic Pricing
CREATE TABLE product_daily_availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    availability_date DATE NOT NULL,
    daily_price DECIMAL(10, 2) NOT NULL,
    available_qty DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    remaining_qty DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    is_available BOOLEAN DEFAULT TRUE,
    harvest_time_notes VARCHAR(150) DEFAULT 'Harvested Fresh Today',
    harvest_time_notes_ta VARCHAR(150) DEFAULT 'இன்று புதியதாக அறுவடை செய்யப்பட்டது',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_prod_date (product_id, availability_date),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Orders (Master Level)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    fulfillment_type ENUM('self_pickup', 'home_delivery') NOT NULL,
    delivery_address TEXT,
    delivery_city VARCHAR(100),
    delivery_pincode VARCHAR(10),
    delivery_latitude DECIMAL(10, 8),
    delivery_longitude DECIMAL(11, 8),
    delivery_instructions TEXT,
    total_products_amount DECIMAL(10, 2) NOT NULL,
    delivery_fee DECIMAL(10, 2) DEFAULT 0.00,
    platform_fee DECIMAL(10, 2) DEFAULT 10.00,
    tax_amount DECIMAL(10, 2) DEFAULT 0.00,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('online_card_upi', 'cash_on_delivery', 'direct_farmer_pickup') NOT NULL,
    payment_status ENUM('pending', 'initiated', 'verification_pending', 'paid', 'failed', 'cancelled', 'refunded') DEFAULT 'pending',
    order_status ENUM('placed', 'confirmed', 'ready_for_dispatch', 'out_for_delivery', 'ready_for_pickup', 'completed', 'cancelled') DEFAULT 'placed',
    cancellation_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Farmer Orders (Child Level for Multi-Farmer Order Splits)
CREATE TABLE farmer_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sub_order_number VARCHAR(60) NOT NULL UNIQUE,
    order_id INT NOT NULL,
    farmer_id INT NOT NULL,
    subtotal_products DECIMAL(10, 2) NOT NULL,
    agriva_commission_pct DECIMAL(5, 2) DEFAULT 5.00,
    agriva_commission_amount DECIMAL(10, 2) DEFAULT 0.00,
    farmer_net_earnings DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'accepted', 'rejected', 'packed', 'ready_for_pickup', 'dispatched', 'completed', 'cancelled') DEFAULT 'pending',
    pickup_pin VARCHAR(6) DEFAULT NULL,
    scheduled_pickup_time DATETIME DEFAULT NULL,
    packed_at DATETIME DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    rejection_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (farmer_id) REFERENCES farmers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Order Items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_title_en VARCHAR(200) NOT NULL,
    product_title_ta VARCHAR(200) NOT NULL,
    unit VARCHAR(50) NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    quantity DECIMAL(10, 2) NOT NULL,
    item_subtotal DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_order_id) REFERENCES farmer_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Deliveries & Fair Partner Dispatch
CREATE TABLE deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    delivery_partner_id INT DEFAULT NULL,
    delivery_status ENUM('searching_partner', 'assigned', 'partner_accepted', 'going_to_farm', 'picked_up_from_farm', 'out_for_delivery', 'delivered', 'failed', 'cancelled') DEFAULT 'searching_partner',
    estimated_distance_km DECIMAL(6, 2) DEFAULT 5.0,
    partner_fee_payout DECIMAL(10, 2) DEFAULT 40.00,
    delivery_handover_otp VARCHAR(6) NOT NULL,
    assigned_at DATETIME DEFAULT NULL,
    accepted_at DATETIME DEFAULT NULL,
    picked_up_at DATETIME DEFAULT NULL,
    delivered_at DATETIME DEFAULT NULL,
    proof_image VARCHAR(255) DEFAULT NULL,
    customer_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_partner_id) REFERENCES delivery_partners(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE delivery_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_id INT NOT NULL,
    delivery_partner_id INT NOT NULL,
    status ENUM('offered', 'accepted', 'rejected', 'expired', 'cancelled') DEFAULT 'offered',
    offer_expires_at DATETIME NOT NULL,
    responded_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_partner_id) REFERENCES delivery_partners(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Payments & Financial Ledger
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    transaction_reference VARCHAR(100) UNIQUE,
    payment_channel ENUM('upi_qr', 'gateway_simulated', 'cash_on_delivery', 'direct_farmer_cash_upi', 'card', 'netbanking') NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'upi_qr',
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'INR',
    status ENUM('pending', 'initiated', 'verification_pending', 'paid', 'failed', 'cancelled', 'refunded') DEFAULT 'pending',
    verification_status ENUM('unverified', 'pending_verification', 'verified', 'rejected') DEFAULT 'unverified',
    utr_number VARCHAR(100) DEFAULT NULL,
    payer_name VARCHAR(150) DEFAULT NULL,
    payer_vpa VARCHAR(100) DEFAULT NULL,
    gateway_order_id VARCHAR(100) DEFAULT NULL,
    gateway_payment_id VARCHAR(100) DEFAULT NULL,
    gateway_response JSON DEFAULT NULL,
    verified_by_user_id INT DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    admin_notes TEXT DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settlements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_order_id INT NOT NULL UNIQUE,
    farmer_id INT NOT NULL,
    gross_amount DECIMAL(10, 2) NOT NULL,
    platform_commission DECIMAL(10, 2) NOT NULL,
    net_payout DECIMAL(10, 2) NOT NULL,
    payout_method ENUM('bank_transfer', 'upi', 'direct_customer_cash') NOT NULL,
    payout_reference VARCHAR(100),
    status ENUM('eligible_pending', 'processing', 'settled', 'held_dispute', 'cancelled') DEFAULT 'eligible_pending',
    settled_at DATETIME DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_order_id) REFERENCES farmer_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (farmer_id) REFERENCES farmers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Reviews & Ratings
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    customer_id INT NOT NULL,
    farmer_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment_en TEXT,
    comment_ta TEXT,
    is_verified_purchase BOOLEAN DEFAULT TRUE,
    farmer_reply TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (farmer_id) REFERENCES farmers(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Notifications (In-App Bilingual Broadcasts)
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title_en VARCHAR(200) NOT NULL,
    title_ta VARCHAR(200) NOT NULL,
    message_en TEXT NOT NULL,
    message_ta TEXT NOT NULL,
    action_link VARCHAR(255) DEFAULT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Audit Logs (Security, Financial & Administrative Trails)
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action_type VARCHAR(100) NOT NULL,
    entity_name VARCHAR(100) NOT NULL,
    entity_id INT DEFAULT NULL,
    details_json JSON DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Platform Settings
CREATE TABLE system_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indexes
CREATE INDEX idx_products_category ON products(category_id, status);
CREATE INDEX idx_products_farmer ON products(farmer_id, status);
CREATE INDEX idx_daily_avail_date ON product_daily_availability(availability_date, is_available);
CREATE INDEX idx_orders_customer ON orders(customer_id, created_at);
CREATE INDEX idx_farmer_orders_farmer ON farmer_orders(farmer_id, status);
CREATE INDEX idx_deliveries_status ON deliveries(delivery_status, delivery_partner_id);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

SET FOREIGN_KEY_CHECKS = 1;
