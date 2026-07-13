-- ============================================
-- AKURE DELIGHT EATERY - cPanel-ready schema
-- Import target: a DB you've already created
-- via cPanel > MySQL Databases (e.g. irisserv_eatery)
-- ============================================

-- -----------------------------------------------
-- USERS (customers)
-- -----------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    address TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- ADMIN USERS
-- -----------------------------------------------
CREATE TABLE admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin','manager','cashier') DEFAULT 'cashier',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- MENU CATEGORIES
-- -----------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- MENU ITEMS
-- -----------------------------------------------
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(300),
    is_available TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    prep_time INT DEFAULT 15 COMMENT 'minutes',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- INVENTORY
-- -----------------------------------------------
CREATE TABLE inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(200) NOT NULL,
    quantity DECIMAL(10,2) DEFAULT 0,
    unit VARCHAR(50),
    reorder_level DECIMAL(10,2) DEFAULT 0,
    cost_per_unit DECIMAL(10,2) DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- ORDERS
-- -----------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    user_id INT,
    customer_name VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_email VARCHAR(150),
    delivery_address TEXT,
    order_type ENUM('dine_in','takeaway','delivery') DEFAULT 'dine_in',
    table_number VARCHAR(10),
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','card','transfer') DEFAULT 'cash',
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
    status ENUM('pending','confirmed','preparing','ready','delivered','cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- ORDER ITEMS
-- -----------------------------------------------
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    item_name VARCHAR(200) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- RESERVATIONS
-- -----------------------------------------------
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_email VARCHAR(150),
    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    party_size INT NOT NULL,
    table_preference VARCHAR(100),
    special_requests TEXT,
    status ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- REVIEWS
-- -----------------------------------------------
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    order_id INT,
    customer_name VARCHAR(150) NOT NULL,
    rating TINYINT(1) NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    is_approved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- GALLERY
-- -----------------------------------------------
CREATE TABLE gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200),
    image VARCHAR(300) NOT NULL,
    category VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- PROMO CODES
-- -----------------------------------------------
CREATE TABLE promo_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    discount_type ENUM('percentage','fixed') DEFAULT 'fixed',
    discount_value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_uses INT DEFAULT 100,
    used_count INT DEFAULT 0,
    expires_at DATE,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- SETTINGS
-- -----------------------------------------------
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SEED DATA
-- ============================================

-- Default admin
-- IMPORTANT: This hash is the public default. Log in once,
-- then change the password from the admin panel immediately.
INSERT INTO admin_users (full_name, email, password, role) VALUES
('Super Admin', 'admin@akureeatery.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- Categories
INSERT INTO categories (name, slug, description, icon, display_order) VALUES
('Bakery', 'bakery', 'Fresh-baked bread, pastries, cakes and more', 'bi-basket', 1),
('Foods & Drinks', 'foods-drinks', 'Delicious Nigerian and continental meals with refreshing drinks', 'bi-cup-hot', 2),
('Shawarma', 'shawarma', 'Authentic Middle Eastern shawarma wraps', 'bi-egg-fried', 3),
('Pizza', 'pizza', 'Wood-fired pizzas with fresh toppings', 'bi-circle', 4);

-- Bakery items
INSERT INTO menu_items (category_id, name, description, price, is_featured, prep_time) VALUES
(1, 'Agege Bread', 'Soft and fluffy Nigerian agege bread, freshly baked', 800.00, 1, 10),
(1, 'Croissant', 'Buttery flaky French croissant', 1200.00, 0, 5),
(1, 'Chocolate Cake (Slice)', 'Rich moist chocolate layer cake', 1500.00, 1, 5),
(1, 'Meat Pie', 'Golden crispy pastry filled with seasoned minced meat', 700.00, 1, 10),
(1, 'Chin Chin', 'Crunchy sweet Nigerian chin chin snack (300g)', 1000.00, 0, 5),
(1, 'Doughnuts (4pcs)', 'Soft glazed ring doughnuts', 1200.00, 0, 10),
(1, 'Coconut Bread', 'Soft bread with sweet coconut filling', 1000.00, 0, 10),
(1, 'Birthday Cake (6")', 'Custom decorated celebration cake', 15000.00, 0, 1440),
(1, 'Bread Roll', 'Soft dinner rolls, pack of 6', 1500.00, 0, 10),
(1, 'Puff Puff (6pcs)', 'Classic fried Nigerian puff puff', 600.00, 1, 10);

-- Foods & Drinks items
INSERT INTO menu_items (category_id, name, description, price, is_featured, prep_time) VALUES
(2, 'Jollof Rice + Chicken', 'Party-style jollof rice served with grilled chicken', 2500.00, 1, 25),
(2, 'Fried Rice + Chicken', 'Vegetable fried rice with grilled chicken', 2500.00, 1, 25),
(2, 'Egusi Soup + Eba', 'Melon seed soup with stockfish, served with eba', 2800.00, 0, 30),
(2, 'Pepper Soup (Catfish)', 'Spicy Nigerian catfish pepper soup', 3000.00, 1, 20),
(2, 'Pounded Yam + Egusi', 'Smooth pounded yam with rich egusi soup', 3000.00, 0, 20),
(2, 'Fried Plantain (Dodo)', 'Sweet ripe fried plantain', 800.00, 0, 10),
(2, 'Moi Moi', 'Steamed bean pudding with egg and fish', 700.00, 0, 10),
(2, 'Noodles + Egg', 'Spicy stir-fried noodles with fried egg', 1200.00, 0, 15),
(2, 'Coca-Cola (50cl)', 'Ice-cold Coca-Cola', 400.00, 0, 2),
(2, 'Malt Drink', 'Refreshing Malta Guinness', 450.00, 0, 2),
(2, 'Zobo Drink (50cl)', 'Chilled homemade zobo with ginger', 500.00, 1, 2),
(2, 'Chapman', 'Nigerian classic cocktail mocktail with ice', 800.00, 1, 5),
(2, 'Fruit Juice (Hollandia)', 'Mixed fruit juice 500ml', 600.00, 0, 2),
(2, 'Water (75cl)', 'Chilled table water', 200.00, 0, 1);

-- Shawarma items
INSERT INTO menu_items (category_id, name, description, price, is_featured, prep_time) VALUES
(3, 'Chicken Shawarma (Small)', 'Classic chicken shawarma with garlic sauce and veggies', 1800.00, 1, 10),
(3, 'Chicken Shawarma (Large)', 'Large chicken shawarma, double wrap', 2800.00, 1, 12),
(3, 'Beef Shawarma (Small)', 'Seasoned beef shawarma with coleslaw', 2000.00, 0, 10),
(3, 'Beef Shawarma (Large)', 'Large beef shawarma, fully loaded', 3000.00, 1, 12),
(3, 'Mixed Shawarma (Large)', 'Chicken and beef mixed shawarma', 3500.00, 0, 12),
(3, 'Grilled Chicken Wrap', 'Grilled chicken fillet in tortilla with salad', 2200.00, 0, 12),
(3, 'Club Sandwich', 'Triple-decker chicken club sandwich', 2000.00, 0, 10),
(3, 'Hotdog', 'Pork sausage in soft bun with ketchup and mustard', 1200.00, 0, 8),
(3, 'Shawarma + Drink Combo', 'Large shawarma + any chilled drink', 3500.00, 1, 12);

-- Pizza items
INSERT INTO menu_items (category_id, name, description, price, is_featured, prep_time) VALUES
(4, 'Margherita (Medium 10")', 'Classic tomato sauce, mozzarella and fresh basil', 4500.00, 0, 20),
(4, 'Pepperoni (Medium 10")', 'Loaded pepperoni with mozzarella cheese', 5500.00, 1, 20),
(4, 'Chicken Supreme (Medium 10")', 'Grilled chicken, peppers, onions and cheese', 5500.00, 1, 20),
(4, 'BBQ Chicken (Medium 10")', 'BBQ sauce base, chicken strips and cheese', 5800.00, 0, 22),
(4, 'Veggie Delight (Medium 10")', 'Mixed vegetables, mushrooms and cheese', 4800.00, 0, 20),
(4, 'Meat Lovers (Large 12")', 'Beef, chicken, pepperoni and sausage', 8500.00, 1, 25),
(4, 'Pepperoni (Large 12")', 'Extra large loaded pepperoni pizza', 7500.00, 0, 25),
(4, 'Chicken Supreme (Large 12")', 'Large chicken pizza with all toppings', 7500.00, 0, 25),
(4, 'Pizza + Drink Combo', 'Medium pizza + 2 chilled drinks', 7000.00, 1, 22);

-- Promo codes
INSERT INTO promo_codes (code, discount_type, discount_value, min_order, max_uses, expires_at) VALUES
('WELCOME10', 'percentage', 10, 2000.00, 500, '2026-12-31'),
('AKURE500', 'fixed', 500, 3000.00, 200, '2026-12-31');

-- Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('eatery_name', 'Akure Delight Eatery'),
('tagline', 'Taste the Best of Akure'),
('address', '12 Oyemekun Road, Akure, Ondo State'),
('phone', '08012345678'),
('phone2', '08098765432'),
('email', 'info@akureeatery.com'),
('opening_time', '07:00'),
('closing_time', '22:00'),
('delivery_fee', '500'),
('min_delivery_order', '1500'),
('facebook', 'https://facebook.com/akureeatery'),
('instagram', 'https://instagram.com/akureeatery'),
('whatsapp', '2348012345678'),
('currency', '₦'),
('tables_count', '20');