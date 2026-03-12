-- Create database if not exists
CREATE DATABASE IF NOT EXISTS ulayapay;
USE ulayapay;

-- =====================================================
-- FIRST: Create tables that don't have foreign key dependencies
-- =====================================================

-- USERS TABLE (Core user information)
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    country VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    
    -- Email verification
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    verification_token_expiry DATETIME,
    
    -- Password reset
    reset_token VARCHAR(255),
    reset_token_expiry DATETIME,
    
    -- Account status
    status ENUM('active', 'suspended', 'inactive') DEFAULT 'active',
    
    -- Login tracking
    login_attempts INT DEFAULT 0,
    last_login_attempt DATETIME,
    last_login DATETIME,
    
    -- Two factor authentication
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    two_factor_secret VARCHAR(255),
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for performance
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_verification_token (verification_token),
    INDEX idx_reset_token (reset_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ADMINS TABLE (Must come before exchange_rates since exchange_rates references it)
CREATE TABLE IF NOT EXISTS admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(100),
    role ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin',
    status ENUM('active', 'inactive') DEFAULT 'active',
    avatar VARCHAR(255),
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SUPPORTED CURRENCIES TABLE
CREATE TABLE IF NOT EXISTS supported_currencies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(10) UNIQUE NOT NULL,
    name VARCHAR(50) NOT NULL,
    symbol VARCHAR(10),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SECOND: Create tables that reference users or admins
-- =====================================================

-- WALLETS TABLE (References users)
CREATE TABLE IF NOT EXISTS wallets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    currency VARCHAR(10) NOT NULL,
    balance DECIMAL(15, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_currency (user_id, currency),
    INDEX idx_user_wallets (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- EXCHANGE RATES TABLE (References admins)
CREATE TABLE IF NOT EXISTS exchange_rates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    from_currency VARCHAR(10) NOT NULL,
    to_currency VARCHAR(10) NOT NULL,
    rate DECIMAL(10, 4) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    
    UNIQUE KEY unique_currency_pair (from_currency, to_currency),
    FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL,
    
    INDEX idx_currency_pair (from_currency, to_currency)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- REMEMBER TOKENS TABLE (References users)
CREATE TABLE IF NOT EXISTS remember_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_token (token),
    INDEX idx_expires (expires_at),
    INDEX idx_user_token (user_id, token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- USER LOGS TABLE (References users)
CREATE TABLE IF NOT EXISTS user_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    details JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_user_logs (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NOTIFICATIONS TABLE (References users)
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_user_notifications (user_id),
    INDEX idx_read_status (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- THIRD: Create tables that reference multiple tables
-- =====================================================

-- TRANSACTIONS TABLE (References users)
CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    type ENUM('send', 'receive', 'deposit', 'withdrawal', 'exchange') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    recipient_id INT,
    recipient_account VARCHAR(100),
    payment_method VARCHAR(50),
    status ENUM('pending', 'completed', 'failed', 'cancelled', 'reversed') DEFAULT 'pending',
    description TEXT,
    exchange_rate DECIMAL(10, 4),
    target_currency VARCHAR(10),
    converted_amount DECIMAL(15, 2),
    fee DECIMAL(15, 2) DEFAULT 0.00,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_user_transactions (user_id),
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ADMIN LOGS TABLE (References admins)
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    
    INDEX idx_admin_logs (admin_id),
    INDEX idx_admin_action (action),
    INDEX idx_admin_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INSERT DEFAULT DATA (After all tables are created)
-- =====================================================

-- Insert supported currencies
INSERT IGNORE INTO supported_currencies (code, name, symbol) VALUES
('MWK', 'Malawi Kwacha', 'MK'),
('USD', 'US Dollar', '$'),
('ZAR', 'South African Rand', 'R'),
('KES', 'Kenyan Shilling', 'KSh'),
('TZS', 'Tanzanian Shilling', 'TSh'),
('UGX', 'Ugandan Shilling', 'USh'),
('GBP', 'British Pound', '£'),
('EUR', 'Euro', '€');

-- Insert default admin user (password: Admin@123)
-- You need to generate a proper hash for 'Admin@123'
INSERT IGNORE INTO admins (username, password, email, name, role) VALUES 
('admin', '$2y$10$YourHashedPasswordHere', 'admin@ulayapay.com', 'System Administrator', 'super_admin');

-- Insert default exchange rates (Now that admins table exists)
INSERT IGNORE INTO exchange_rates (from_currency, to_currency, rate, updated_by) VALUES
('MWK', 'USD', 0.00098, 1),
('USD', 'MWK', 1020.50, 1),
('MWK', 'ZAR', 0.018, 1),
('ZAR', 'MWK', 55.50, 1),
('USD', 'ZAR', 18.75, 1),
('ZAR', 'USD', 0.053, 1),
('MWK', 'KES', 0.075, 1),
('KES', 'MWK', 13.33, 1),
('USD', 'KES', 128.50, 1),
('KES', 'USD', 0.0078, 1),
('MWK', 'TZS', 1.45, 1),
('TZS', 'MWK', 0.69, 1),
('USD', 'TZS', 2300.00, 1),
('TZS', 'USD', 0.00043, 1);

-- Create a test user (password: Test@123)
-- You need to generate a proper hash for 'Test@123'
INSERT IGNORE INTO users (first_name, last_name, email, phone_number, country, password, email_verified, status) VALUES 
('Test', 'User', 'test@example.com', '+265991234567', 'Malawi', '$2y$10$YourHashedPasswordHere', 1, 'active');

-- =====================================================
-- CREATE TRIGGERS (After tables are created)
-- =====================================================

DELIMITER //

-- Trigger to automatically create wallets for new users
CREATE TRIGGER IF NOT EXISTS after_user_insert
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT INTO wallets (user_id, currency, balance) VALUES 
    (NEW.id, 'MWK', 0.00),
    (NEW.id, 'USD', 0.00);
END//

-- Trigger to log user updates
CREATE TRIGGER IF NOT EXISTS after_user_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status OR OLD.email_verified != NEW.email_verified THEN
        INSERT INTO user_logs (user_id, action, details) VALUES 
        (NEW.id, 'profile_update', JSON_OBJECT(
            'old_status', OLD.status,
            'new_status', NEW.status,
            'old_verified', OLD.email_verified,
            'new_verified', NEW.email_verified
        ));
    END IF;
END//

DELIMITER ;

-- =====================================================
-- CREATE VIEWS
-- =====================================================

-- View for user transaction summary
CREATE OR REPLACE VIEW user_transaction_summary AS
SELECT 
    u.id AS user_id,
    u.first_name,
    u.last_name,
    u.email,
    COUNT(t.id) AS total_transactions,
    SUM(CASE WHEN t.type = 'send' AND t.status = 'completed' THEN t.amount ELSE 0 END) AS total_sent,
    SUM(CASE WHEN t.type = 'receive' AND t.status = 'completed' THEN t.amount ELSE 0 END) AS total_received,
    SUM(CASE WHEN t.type = 'deposit' AND t.status = 'completed' THEN t.amount ELSE 0 END) AS total_deposited,
    SUM(CASE WHEN t.type = 'withdrawal' AND t.status = 'completed' THEN t.amount ELSE 0 END) AS total_withdrawn,
    MAX(t.created_at) AS last_transaction_date
FROM users u
LEFT JOIN transactions t ON u.id = t.user_id
GROUP BY u.id;

-- View for daily transaction volume
CREATE OR REPLACE VIEW daily_transaction_volume AS
SELECT 
    DATE(created_at) AS transaction_date,
    type,
    COUNT(*) AS transaction_count,
    SUM(amount) AS total_amount,
    AVG(amount) AS average_amount
FROM transactions
WHERE status = 'completed'
GROUP BY DATE(created_at), type;

-- =====================================================
-- CREATE INDEXES FOR PERFORMANCE
-- =====================================================

-- Additional indexes for better query performance
CREATE INDEX idx_transactions_composite ON transactions(user_id, status, created_at);
CREATE INDEX idx_users_composite ON users(status, email_verified);
CREATE INDEX idx_wallets_balance ON wallets(user_id, balance);

-- =====================================================
-- INSERT SAMPLE DATA (Optional - for testing)
-- =====================================================

-- Insert sample users (only if you want test data)
INSERT IGNORE INTO users (first_name, last_name, email, phone_number, country, password, email_verified, status) VALUES
('John', 'Doe', 'john.doe@example.com', '+265991234568', 'Malawi', '$2y$10$YourHashedPasswordHere', 1, 'active'),
('Jane', 'Smith', 'jane.smith@example.com', '+265991234569', 'Malawi', '$2y$10$YourHashedPasswordHere', 1, 'active'),
('Peter', 'Jones', 'peter.jones@example.com', '+27711234567', 'South Africa', '$2y$10$YourHashedPasswordHere', 1, 'active');

-- Insert sample transactions (adjust IDs based on your actual user IDs)
INSERT IGNORE INTO transactions (transaction_id, user_id, type, amount, currency, status, description) VALUES
('TXN' || UNIX_TIMESTAMP() || '001', 2, 'deposit', 50000.00, 'MWK', 'completed', 'Initial deposit'),
('TXN' || UNIX_TIMESTAMP() || '002', 2, 'send', 10000.00, 'MWK', 'completed', 'Payment to John'),
('TXN' || UNIX_TIMESTAMP() || '003', 3, 'receive', 10000.00, 'MWK', 'completed', 'Payment from Jane');

-- Update wallet balances for sample users
UPDATE wallets SET balance = 50000.00 WHERE user_id = 2 AND currency = 'MWK';
UPDATE wallets SET balance = 40000.00 WHERE user_id = 2 AND currency = 'MWK' AND id != (SELECT id FROM (SELECT id FROM wallets WHERE user_id = 2 AND currency = 'MWK' LIMIT 1) AS temp);
UPDATE wallets SET balance = 10000.00 WHERE user_id = 3 AND currency = 'MWK';