<?php
require_once 'config.php';

if (!isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$user = getUserData($conn, $_SESSION['user_id']);
$success = '';
$error = '';

// Обработка сохранения данных
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $birthdate = $_POST['birthdate'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $languages = isset($_POST['languages']) ? json_encode($_POST['languages']) : '[]';
    $biography = $_POST['biography'] ?? '';
    $contract_agreed = isset($_POST['contract_agreed']) ? 1 : 0;
    
    if (!$conn) {
        $error = 'Ошибка подключения к базе данных';
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, birthdate = ?, gender = ?, languages = ?, biography = ?, contract_agreed = ? WHERE id = ?");
        $stmt->bind_param("sssssssi", $full_name, $phone, $birthdate, $gender, $languages, $biography, $contract_agreed, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $success = 'Данные успешно сохранены!';
            $user = getUserData($conn, $_SESSION['user_id']);
        } else {
            $error = 'Ошибка сохранения данных';
        }
    }
}

$user_languages = json_decode($user['languages'] ?? '[]', true);

// Функция для проверки выбранного языка
function isLangSelected($lang, $selected) {
    return in_array($lang, $selected);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - Поддержка сайтов на Drupal</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .account-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .account-header {
            background: linear-gradient(135deg, #1a1a3a 0%, #0f0c13 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .account-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
        }
        .btn-save {
            background: #ff6b6b;
            border: none;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-save:hover {
            background: #ff4d4d;
        }
        .btn-back {
            background: #6c757d;
            border: none;
            padding: 10px 25px;
        }
        .my-requests {
            margin-top: 30px;
        }
        .request-item {
            border-bottom: 1px solid #eee;
            padding: 15px;
        }
        .status-new { color: #ffc107; }
        .status-in_progress { color: #17a2b8; }
        .status-completed { color: #28a745; }
        .status-cancelled { color: #dc3545; }
    </style>
</head>
<body>
    <div class="account-container">
        <div class="account-header">
            <h1>👋 Личный кабинет</h1>
            <p>Добро пожаловать, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>!</p>
            <a href="index.php" class="btn btn-outline-light btn-back">← На главную</a>
            <a href="logout.php" class="btn btn-outline-light ms-2">Выйти</a>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="account-card">
            <h3>📝 Редактирование профиля</h3>
            <p class="text-muted">Заполните информацию о себе</p>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">ФИО</label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Телефон</label>
                        <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                        <small class="text-muted">Email нельзя изменить</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Дата рождения</label>
                        <input type="date" name="birthdate" class="form-control" value="<?= htmlspecialchars($user['birthdate'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Пол</label>
                        <select name="gender" class="form-select">
                            <option value="">Не указан</option>
                            <option value="male" <?= ($user['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Мужской</option>
                            <option value="female" <?= ($user['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Женский</option>
                            <option value="other" <?= ($user['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Другой</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Любимые языки программирования</label>
                        <select name="languages[]" class="form-select" multiple size="5">
                            <option value="pascal" <?= isLangSelected('pascal', $user_languages) ? 'selected' : '' ?>>Pascal</option>
                            <option value="c" <?= isLangSelected('c', $user_languages) ? 'selected' : '' ?>>C</option>
                            <option value="cpp" <?= isLangSelected('cpp', $user_languages) ? 'selected' : '' ?>>C++</option>
                            <option value="javascript" <?= isLangSelected('javascript', $user_languages) ? 'selected' : '' ?>>JavaScript</option>
                            <option value="php" <?= isLangSelected('php', $user_languages) ? 'selected' : '' ?>>PHP</option>
                            <option value="python" <?= isLangSelected('python', $user_languages) ? 'selected' : '' ?>>Python</option>
                            <option value="java" <?= isLangSelected('java', $user_languages) ? 'selected' : '' ?>>Java</option>
                        </select>
                        <small class="text-muted">Удерживайте Ctrl для выбора нескольких</small>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Биография</label>
                        <textarea name="biography" class="form-control" rows="5"><?= htmlspecialchars($user['biography'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="contract_agreed" class="form-check-input" id="contract" <?= ($user['contract_agreed'] ?? 0) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="contract">
                                Я согласен на обработку персональных данных
                            </label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-save text-white">💾 Сохранить изменения</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="account-card">
            <h3>📋 Мои заявки</h3>
            <?php
            $stmt = $conn->prepare("SELECT * FROM support_requests WHERE email = ? OR user_id = ? ORDER BY created_at DESC LIMIT 10");
            $stmt->bind_param("si", $user['email'], $_SESSION['user_id']);
            $stmt->execute();
            $requests = $stmt->get_result();
            ?>
            
            <?php if ($requests->num_rows > 0): ?>
                <?php while ($req = $requests->fetch_assoc()): ?>
                    <div class="request-item">
                        <div><strong>№<?= $req['id'] ?></strong> от <?= date('d.m.Y H:i', strtotime($req['created_at'])) ?></div>
                        <div>Сообщение: <?= htmlspecialchars(mb_substr($req['message'], 0, 100)) ?>...</div>
                        <div>Статус: <span class="status-<?= $req['status'] ?>"><?= $req['status'] ?></span></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted">У вас пока нет заявок. Оставьте заявку на главной странице!</p>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>