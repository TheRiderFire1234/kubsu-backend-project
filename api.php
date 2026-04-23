<?php
require_once 'config.php';

header('Content-Type: application/json');

// Проверяем метод
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

// Получаем Content-Type
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$data = null;

if (strpos($contentType, 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true);
} elseif (strpos($contentType, 'application/xml') !== false) {
    $xml = simplexml_load_string(file_get_contents('php://input'));
    $data = json_decode(json_encode($xml), true);
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Unsupported content type. Use application/json or application/xml']);
    exit;
}

if (!$data || !is_array($data)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid data format']);
    exit;
}

// Проверяем авторизацию через Bearer token
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token = null;
if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
    $token = trim($matches[1]);
}

$user = null;
if ($token) {
    $user = getUserByToken($conn, $token);
}
$isAuthenticated = $user !== null;

// Извлекаем данные формы
$name = trim($data['name'] ?? '');
$phone = trim($data['phone'] ?? '');
$email = trim($data['email'] ?? '');
$message = trim($data['message'] ?? '');
$consent = isset($data['consent']) && $data['consent'];

// Данные пользователя
$full_name = trim($data['full_name'] ?? '');
$birthdate = trim($data['birthdate'] ?? '');
$gender = trim($data['gender'] ?? '');
$languages = is_array($data['languages'] ?? null) ? $data['languages'] : [];
$biography = trim($data['biography'] ?? '');
$contract_agreed = isset($data['contract_agreed']) && $data['contract_agreed'];

// Валидация
$errors = [];
if (empty($name) || empty($phone) || empty($email) || empty($message)) {
    $errors[] = 'Все поля формы обязательны для заполнения';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Введите корректный email';
}
if (!preg_match('/^[+\d]+$/', $phone)) {
    $errors[] = 'Телефон должен содержать только цифры и знак +';
}
if (!$consent) {
    $errors[] = 'Необходимо дать согласие на обработку персональных данных';
}

// Дополнительная валидация для пользовательских данных
if (!empty($full_name) && strlen($full_name) < 2) {
    $errors[] = 'Полное имя должно содержать минимум 2 символа';
}
if (!empty($birthdate) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)) {
    $errors[] = 'Дата рождения должна быть в формате ГГГГ-ММ-ДД';
}
if (!empty($gender) && !in_array($gender, ['male', 'female', 'other'])) {
    $errors[] = 'Пол должен быть male, female или other';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'errors' => $errors]);
    exit;
}

if (!$conn) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection error']);
    exit;
}

if ($isAuthenticated) {
    // Для авторизованных пользователей: обновляем данные и создаем заявку
    $lang_json = json_encode($languages);
    
    $stmt = $conn->prepare("UPDATE users SET full_name=?, phone=?, email=?, birthdate=?, gender=?, languages=?, biography=?, contract_agreed=? WHERE id=?");
    $stmt->bind_param("ssssssssi", $full_name, $phone, $email, $birthdate, $gender, $lang_json, $biography, $contract_agreed, $user['id']);
    
    if ($stmt->execute()) {
        // Создаем заявку
        $stmt = $conn->prepare("INSERT INTO support_requests (user_id, name, phone, email, message, consent_given) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssi", $user['id'], $name, $phone, $email, $message, $consent);
        
        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Данные обновлены и заявка отправлена'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Ошибка создания заявки']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Ошибка обновления данных']);
    }
} else {
    // Для неавторизованных пользователей: создаем пользователя и заявку
    // Генерируем логин и пароль
    $username = 'user_' . time() . '_' . rand(1000, 9999);
    $password = bin2hex(random_bytes(8));
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $api_token = generateApiToken();
    $lang_json = json_encode($languages);
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, birthdate, gender, languages, biography, contract_agreed, api_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssis", $username, $email, $password_hash, $full_name, $phone, $birthdate, $gender, $lang_json, $biography, $contract_agreed, $api_token);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Создаем заявку
        $stmt = $conn->prepare("INSERT INTO support_requests (user_id, name, phone, email, message, consent_given) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssi", $user_id, $name, $phone, $email, $message, $consent);
        
        if ($stmt->execute()) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $profile_url = $protocol . '://' . $host . '/account.php';
            echo json_encode([
                'status' => 'success',
                'login' => $username,
                'password' => $password,
                'profile_url' => $profile_url,
                'api_token' => $api_token
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Ошибка создания заявки']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Ошибка создания пользователя']);
    }
}
?>