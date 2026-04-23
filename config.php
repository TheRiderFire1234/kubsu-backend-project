<?php
session_start();

// Параметры подключения к БД
$db_host = 'localhost';
$db_user = 'root';        // Для XAMPP/WAMP - root
$db_pass = '';            // Для XAMPP/WAMP - пустая строка
$db_name = 'drupal_support';

// Подключение к БД
if (class_exists('mysqli')) {
    try {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    } catch (Exception $e) {
        $conn = null;
        error_log("Database connection failed: " . $e->getMessage());
    }
} else {
    $conn = null;
    error_log("mysqli extension not loaded");
}

// Установка кодировки
if ($conn) {
    $conn->set_charset("utf8mb4");
}

// Функция для проверки авторизации
function isAuthenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
}

// Функция для получения данных пользователя по токену
function getUserByToken($conn, $token) {
    if (!$conn) return null;
    $stmt = $conn->prepare("SELECT * FROM users WHERE api_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Функция для генерации API токена
function generateApiToken() {
    return bin2hex(random_bytes(32));
}

// Функция для получения данных пользователя по ID
function getUserData($conn, $user_id) {
    if (!$conn) return null;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}
?>