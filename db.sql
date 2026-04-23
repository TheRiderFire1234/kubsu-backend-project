-- Создание базы данных
CREATE DATABASE IF NOT EXISTS drupal_support;
USE drupal_support;

-- Таблица пользователей
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    
    -- Данные из формы
    full_name VARCHAR(200),
    phone VARCHAR(20),
    birthdate DATE,
    gender ENUM('male', 'female', 'other'),
    languages TEXT, -- JSON формат
    biography TEXT,
    contract_agreed BOOLEAN DEFAULT FALSE,
    
    -- Данные для редактирования сайта (опционально)
    site_title VARCHAR(200) DEFAULT 'Поддержка сайтов на Drupal',
    footer_text VARCHAR(500) DEFAULT 'Проект ООО «Инитлаб», Краснодар, Россия.',
    
    api_token VARCHAR(255) UNIQUE,
    
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Таблица заявок из формы
CREATE TABLE IF NOT EXISTS support_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    consent_given BOOLEAN DEFAULT TRUE,
    status ENUM('new', 'in_progress', 'completed', 'cancelled') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Создание индексов для быстрого поиска
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_requests_status ON support_requests(status);
CREATE INDEX idx_requests_created ON support_requests(created_at);

-- Пример тестового пользователя (пароль: test123)
INSERT INTO users (username, email, password_hash, full_name) 
VALUES ('test', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Тестовый Пользователь')
ON DUPLICATE KEY UPDATE id=id;