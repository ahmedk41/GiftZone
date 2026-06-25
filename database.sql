-- ================================================
-- GiftZone - Digital Gift Cards & E-Cards Platform
-- Database Schema
-- ================================================

CREATE DATABASE IF NOT EXISTS giftzone_db;
USE giftzone_db;

-- ------------------------------------------------
-- Users Table
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    is_active TINYINT(1) DEFAULT 1,
    login_attempts INT DEFAULT 0,
    last_login_attempt DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------
-- Categories Table
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    icon VARCHAR(50) DEFAULT 'fa-gift',
    color VARCHAR(7) DEFAULT '#6C63FF',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------
-- Gift Cards Table
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS gift_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    category_id INT NOT NULL,
    image_url VARCHAR(500) DEFAULT 'assets/images/default-card.png',
    price DECIMAL(10,3) NOT NULL,
    original_price DECIMAL(10,3) DEFAULT NULL,
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    currency VARCHAR(3) DEFAULT 'KWD',
    stock INT DEFAULT 100,
    is_featured TINYINT(1) DEFAULT 0,
    status ENUM('active', 'inactive', 'out_of_stock') DEFAULT 'active',
    delivery_type ENUM('email', 'sms', 'both') DEFAULT 'email',
    terms_conditions TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------
-- Orders Table
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(20) NOT NULL UNIQUE,
    total_amount DECIMAL(10,3) NOT NULL,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT 'stripe',
    transaction_id VARCHAR(255) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_status (payment_status),
    INDEX idx_order_number (order_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------
-- Order Items Table
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    gift_card_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,3) NOT NULL,
    recipient_name VARCHAR(100) DEFAULT NULL,
    recipient_email VARCHAR(100) DEFAULT NULL,
    personal_message TEXT DEFAULT NULL,
    delivery_status ENUM('pending', 'sent', 'delivered') DEFAULT 'pending',
    card_code VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (gift_card_id) REFERENCES gift_cards(id) ON DELETE CASCADE,
    INDEX idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------
-- Shopping Cart Table
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    gift_card_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    recipient_name VARCHAR(100) DEFAULT NULL,
    recipient_email VARCHAR(100) DEFAULT NULL,
    personal_message TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (gift_card_id) REFERENCES gift_cards(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, gift_card_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================
-- SEED DATA
-- ================================================

-- Admin user (password: Admin@123)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@giftzone.kw', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin', 'admin');

-- Categories
INSERT INTO categories (name, slug, description, icon, color, sort_order) VALUES
('Gaming', 'gaming', 'Gaming gift cards for PlayStation, Xbox, Steam, and more', 'fa-gamepad', '#6C63FF', 1),
('Shopping', 'shopping', 'Gift cards for popular retail and online stores', 'fa-shopping-bag', '#FF6B6B', 2),
('Entertainment', 'entertainment', 'Streaming, music, and entertainment services', 'fa-film', '#4ECDC4', 3),
('Dining', 'dining', 'Restaurant and food delivery gift cards', 'fa-utensils', '#FFE66D', 4),
('Travel', 'travel', 'Airlines, hotels, and travel experience gift cards', 'fa-plane', '#45B7D1', 5),
('Telecom', 'telecom', 'Mobile recharge and telecom service cards', 'fa-mobile-alt', '#96CEB4', 6);

-- Gift Cards
INSERT INTO gift_cards (title, slug, description, category_id, image_url, price, original_price, discount_percentage, stock, is_featured, delivery_type) VALUES
-- Gaming
('PlayStation Store Card', 'playstation-store-card', 'Redeem on PlayStation Store for games, DLC, movies, and more. Works on PS4 and PS5.', 1, 'assets/images/cards/playstation.png', 10.000, 10.000, 0, 200, 1, 'email'),
('Xbox Game Pass Ultimate', 'xbox-game-pass', 'Access hundreds of games on Xbox and PC. Includes Xbox Live Gold.', 1, 'assets/images/cards/xbox.png', 15.000, 15.000, 0, 150, 1, 'email'),
('Steam Wallet Card', 'steam-wallet-card', 'Add funds to your Steam Wallet for games, software, and in-game items.', 1, 'assets/images/cards/steam.png', 10.000, 12.000, 16.67, 180, 0, 'email'),
('Nintendo eShop Card', 'nintendo-eshop-card', 'Purchase games and content from the Nintendo eShop for Switch.', 1, 'assets/images/cards/nintendo.png', 10.000, 10.000, 0, 100, 0, 'email'),

-- Shopping
('Amazon Gift Card', 'amazon-gift-card', 'Shop millions of items on Amazon. Perfect for any occasion.', 2, 'assets/images/cards/amazon.png', 10.000, 10.000, 0, 300, 1, 'email'),
('Noon Gift Card', 'noon-gift-card', 'Shop electronics, fashion, and more on noon.com.', 2, 'assets/images/cards/noon.png', 10.000, 10.000, 0, 200, 0, 'email'),
('SHEIN Gift Card', 'shein-gift-card', 'Trendy fashion and accessories at unbeatable prices.', 2, 'assets/images/cards/shein.png', 5.000, 5.000, 0, 250, 0, 'email'),

-- Entertainment
('Netflix Gift Card', 'netflix-gift-card', 'Stream movies, TV shows, and Netflix Originals. Gift the joy of entertainment.', 3, 'assets/images/cards/netflix.png', 10.000, 10.000, 0, 200, 1, 'email'),
('Spotify Premium Card', 'spotify-premium-card', 'Ad-free music streaming with offline downloads and unlimited skips.', 3, 'assets/images/cards/spotify.png', 5.000, 6.000, 16.67, 180, 1, 'email'),
('Apple iTunes Card', 'apple-itunes-card', 'Apps, games, music, movies, and iCloud storage on the App Store.', 3, 'assets/images/cards/itunes.png', 10.000, 10.000, 0, 150, 0, 'email'),

-- Dining
('Talabat Gift Card', 'talabat-gift-card', 'Order food from your favorite restaurants delivered to your door.', 4, 'assets/images/cards/talabat.png', 5.000, 5.000, 0, 200, 0, 'email'),
('Carriage Gift Card', 'carriage-gift-card', 'Food delivery from the best restaurants in Kuwait.', 4, 'assets/images/cards/carriage.png', 5.000, 5.000, 0, 150, 0, 'email'),

-- Travel
('Booking.com Gift Card', 'booking-gift-card', 'Book hotels, apartments, and vacation rentals worldwide.', 5, 'assets/images/cards/booking.png', 25.000, 30.000, 16.67, 80, 1, 'email'),
('Airbnb Gift Card', 'airbnb-gift-card', 'Unique stays and experiences around the world.', 5, 'assets/images/cards/airbnb.png', 25.000, 25.000, 0, 60, 0, 'email'),

-- Telecom
('Zain Recharge Card', 'zain-recharge-card', 'Recharge your Zain Kuwait mobile line instantly.', 6, 'assets/images/cards/zain.png', 3.000, 3.000, 0, 500, 0, 'both'),
('Ooredoo Recharge Card', 'ooredoo-recharge-card', 'Top up your Ooredoo Kuwait mobile account.', 6, 'assets/images/cards/ooredoo.png', 3.000, 3.000, 0, 500, 0, 'both'),
('STC Recharge Card', 'stc-recharge-card', 'Recharge your STC Kuwait mobile line.', 6, 'assets/images/cards/stc.png', 3.000, 3.000, 0, 500, 0, 'both');
