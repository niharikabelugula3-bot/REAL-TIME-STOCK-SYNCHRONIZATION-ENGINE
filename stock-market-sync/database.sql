CREATE DATABASE IF NOT EXISTS stock_sync_engine;
USE stock_sync_engine;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert a default admin user (password is 'password123')
INSERT INTO users (username, email, password) VALUES ('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi') ON DUPLICATE KEY UPDATE username=username;

CREATE TABLE IF NOT EXISTS stocks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    symbol VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    current_price DECIMAL(10, 2) NOT NULL,
    price_change DECIMAL(10, 2) DEFAULT 0.00,
    market_status ENUM('OPEN', 'CLOSED') DEFAULT 'OPEN',
    cheapest_seller VARCHAR(100) NOT NULL,
    stores_available INT NOT NULL,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample stock data
INSERT INTO stocks (symbol, name, current_price, price_change, market_status, cheapest_seller, stores_available) VALUES
('SMART', 'Smartphones (Electronics)', 14999.00, 150.50, 'OPEN', 'Reliance Digital', 45),
('LAP', 'Laptops (Electronics)', 45500.00, -500.25, 'OPEN', 'Croma', 22),
('DRL', 'Power Drills (Hardware)', 3200.50, 45.00, 'OPEN', 'Hardware Pro', 14),
('CBL', 'Copper Cables (Hardware)', 850.00, -12.50, 'OPEN', 'BuildMart', 55),
('SHRT', 'Cotton Shirts (Clothes)', 1299.00, 50.00, 'OPEN', 'Reliance Trends', 120),
('JN', 'Denim Jeans (Clothes)', 2499.00, 120.75, 'OPEN', 'Pantaloons', 85)
ON DUPLICATE KEY UPDATE name=name;
