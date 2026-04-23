<?php
require_once 'config.php';

// Обработка отправки формы заявки
$form_success = '';
$form_error = '';
$account_credentials = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $consent = isset($_POST['consent']) ? 1 : 0;
    $user_id = isAuthenticated() ? $_SESSION['user_id'] : null;
    
    if (empty($name) || empty($phone) || empty($email) || empty($message)) {
        $form_error = 'Пожалуйста, заполните все поля формы';
    } elseif (!$consent) {
        $form_error = 'Необходимо дать согласие на обработку персональных данных';
    } elseif (!$conn) {
        $form_error = 'Ошибка подключения к базе данных. Попробуйте позже.';
    } else {
        if ($user_id) {
            $stmt = $conn->prepare("INSERT INTO support_requests (user_id, name, phone, email, message, consent_given) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssi", $user_id, $name, $phone, $email, $message, $consent);
            
            if ($stmt->execute()) {
                $form_success = 'Заявка успешно отправлена! Мы свяжемся с вами в ближайшее время.';
                $_POST = [];
            } else {
                $form_error = 'Ошибка отправки заявки. Пожалуйста, попробуйте позже.';
            }
        } else {
            // Если пользователь не авторизован, создаем новый аккаунт и выдаем логин/пароль
            $existing_user = null;
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $result = $check->get_result();
            if ($result && $result->num_rows > 0) {
                $form_error = 'Пользователь с таким email уже существует. Пожалуйста, войдите в систему, чтобы изменить данные.';
            } else {
                $base_username = preg_replace('/[^a-z0-9_]/', '', mb_strtolower($name, 'UTF-8'));
                if ($base_username === '') {
                    $base_username = 'user';
                }
                $username = $base_username . '_' . time() . rand(100, 999);
                $password = substr(bin2hex(random_bytes(5)), 0, 10);
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $api_token = generateApiToken();
                
                $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, api_token) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $username, $email, $password_hash, $name, $phone, $api_token);
                
                if ($stmt->execute()) {
                    $new_user_id = $conn->insert_id;
                    $request = $conn->prepare("INSERT INTO support_requests (user_id, name, phone, email, message, consent_given) VALUES (?, ?, ?, ?, ?, ?)");
                    $request->bind_param("issssi", $new_user_id, $name, $phone, $email, $message, $consent);
                    
                    if ($request->execute()) {
                        $form_success = 'Заявка успешно отправлена! Ваш аккаунт создан.';
                        $account_credentials = "Логин: <strong>" . htmlspecialchars($username) . "</strong><br>Пароль: <strong>" . htmlspecialchars($password) . "</strong><br>После входа вы сможете редактировать данные формы в личном кабинете.";
                        $_POST = [];
                    } else {
                        $form_error = 'Ошибка создания заявки. Попробуйте позже.';
                    }
                } else {
                    $form_error = 'Ошибка создания аккаунта. Попробуйте позже.';
                }
            }
        }
    }
}

// Получаем данные текущего пользователя для формы
$user_form_data = [
    'full_name' => '',
    'phone' => '',
    'email' => '',
    'birthdate' => '',
    'gender' => '',
    'languages' => [],
    'biography' => '',
    'contract_agreed' => false
];

if (isAuthenticated()) {
    $user_data = getUserData($conn, $_SESSION['user_id']);
    if ($user_data) {
        $user_form_data = [
            'full_name' => $user_data['full_name'] ?? '',
            'phone' => $user_data['phone'] ?? '',
            'email' => $user_data['email'] ?? '',
            'birthdate' => $user_data['birthdate'] ?? '',
            'gender' => $user_data['gender'] ?? '',
            'languages' => json_decode($user_data['languages'] ?? '[]', true),
            'biography' => $user_data['biography'] ?? '',
            'contract_agreed' => (bool)($user_data['contract_agreed'] ?? false)
        ];
    }
}

// Функция для проверки выбранного языка (для личного кабинета)
function isLangSelected($lang, $selected) {
    return in_array($lang, $selected);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= isAuthenticated() ? 'Личный кабинет - ' : '' ?>Поддержка сайтов на Drupal</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Дополнительные стили для системы авторизации */
        .auth-buttons {
            display: flex;
            gap: 10px;
            margin-left: 20px;
        }
        .auth-btn {
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        .auth-btn.login {
            border: 2px solid #ff6b6b;
            color: #ff6b6b;
            background: transparent;
        }
        .auth-btn.login:hover {
            background: #ff6b6b;
            color: white;
        }
        .auth-btn.register {
            background: #ff6b6b;
            color: white;
            border: 2px solid #ff6b6b;
        }
        .auth-btn.register:hover {
            background: #ff4d4d;
            border-color: #ff4d4d;
        }
        .auth-btn.account {
            background: #28a745;
            color: white;
            border: 2px solid #28a745;
        }
        .auth-btn.account:hover {
            background: #218838;
            border-color: #218838;
        }
        .auth-btn.logout {
            background: #dc3545;
            color: white;
            border: 2px solid #dc3545;
        }
        .auth-btn.logout:hover {
            background: #c82333;
            border-color: #c82333;
        }
        .user-greeting {
            color: white;
            margin-right: 15px;
            font-size: 14px;
            display: flex;
            align-items: center;
        }
        .user-greeting a {
            color: #ff6b6b;
            text-decoration: none;
            margin-left: 5px;
        }
        .user-greeting a:hover {
            text-decoration: underline;
        }
        .edit-mode-alert {
            background: #ff6b6b20;
            border: 2px solid #ff6b6b;
            color: #ff6b6b;
            padding: 10px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-alert {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .error-alert {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        /* Адаптация для мобильных */
        @media (max-width: 992px) {
            .auth-buttons {
                margin-left: auto;
                margin-right: 15px;
            }
            .user-greeting {
                margin-right: 10px;
                font-size: 12px;
            }
            .auth-btn {
                padding: 6px 12px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<!-- Фоновое видео -->
<video autoplay muted loop playsinline class="video-bg">
    <source src="media/video.mp4" type="video/mp4">
    Ваш браузер не поддерживает видео.
</video>

<!-- Верхняя панель (меню) -->
<div class="top-bar">
    <div class="nav-container">
        <!-- Логотип слева -->
        <a href="#" class="logo">
            <img src="media/drupal-coder.svg" alt="Drupal-coder" class="logo-img">
        </a>

        <!-- Основное горизонтальное меню (для десктопа) -->
        <ul class="nav-menu">
            <li><a href="#" class="active">ПОДДЕРЖКА DRUPAL</a></li>
            <li>
                <a href="#">АДМИНИСТРИРОВАНИЕ</a>
                <ul class="dropdown-menu">
                    <li><a href="#">МИГРАЦИЯ</a></li>
                    <li><a href="#">БЭКАПЫ</a></li>
                    <li><a href="#">АУДИТ БЕЗОПАСНОСТИ</a></li>
                    <li><a href="#">ОПТИМИЗАЦИЯ СКОРОСТИ</a></li>
                    <li><a href="#">ПЕРЕЕЗД НА HTTPS</a></li>
                </ul>
            </li>
            <li><a href="#">ПРОДВИЖЕНИЕ</a></li>
            <li><a href="#">РЕКЛАМА</a></li>
            <li>
                <a href="#">О НАС</a>
                <ul class="dropdown-menu">
                    <li><a href="#">НАША ИСТОРИЯ</a></li>
                    <li><a href="#">КОМАНДА</a></li>
                    <li><a href="#">ОТЗЫВЫ</a></li>
                    <li><a href="#">ПОРТФОЛИО</a></li>
                </ul>
            </li>
            <li><a href="#">ПРОЕКТЫ</a></li>
            <li><a href="#">КОНТАКТЫ</a></li>
        </ul>

        <!-- Кнопки авторизации -->
        <div class="auth-buttons">
            <?php if (isAuthenticated()): ?>
                <span class="user-greeting">
                    👋 Привет, <a href="account.php"><?= htmlspecialchars($_SESSION['username']) ?></a>
                </span>
                <a href="logout.php" class="auth-btn logout">Выйти</a>
            <?php else: ?>
                <a href="login.php" class="auth-btn login">Войти</a>
            <?php endif; ?>
        </div>

        <!-- Кнопка вызова мобильного меню -->
        <button class="mobile-menu-toggle" aria-label="Открыть меню">
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
        </button>

        <!-- Мобильное выпадающее меню -->
        <nav class="mobile-nav-menu">
            <ul>
                <li><a href="#" class="active">ПОДДЕРЖКА DRUPAL</a></li>
                <li>
                    <button class="dropdown-toggle">АДМИНИСТРИРОВАНИЕ ▼</button>
                    <ul class="dropdown-submenu">
                        <li><a href="#">МИГРАЦИЯ</a></li>
                        <li><a href="#">БЭКАПЫ</a></li>
                        <li><a href="#">АУДИТ БЕЗОПАСНОСТИ</a></li>
                        <li><a href="#">ОПТИМИЗАЦИЯ СКОРОСТИ</a></li>
                        <li><a href="#">ПЕРЕЕЗД НА HTTPS</a></li>
                    </ul>
                </li>
                <li><a href="#">ПРОДВИЖЕНИЕ</a></li>
                <li><a href="#">РЕКЛАМА</a></li>
                <li>
                    <button class="dropdown-toggle">О НАС ▼</button>
                    <ul class="dropdown-submenu">
                        <li><a href="#">НАША ИСТОРИЯ</a></li>
                        <li><a href="#">КОМАНДА</a></li>
                        <li><a href="#">ОТЗЫВЫ</a></li>
                        <li><a href="#">ПОРТФОЛИО</a></li>
                    </ul>
                </li>
                <li><a href="#">ПРОЕКТЫ</a></li>
                <li><a href="#">КОНТАКТЫ</a></li>
            </ul>
        </nav>
    </div>
</div>

<!-- Основной контент шапки -->
<div class="main-content">
    <div class="hero-text">
        <h1>Поддержка сайтов на Drupal</h1>
        <p>Сопровождение и поддержка сайтов на CMS Drupal любых версий и запущенности</p>
        <a href="#" class="btn">ТАРИФЫ</a>
    </div>

    <div class="stats">
        <div class="stat-item">
            <div class="stat-number">
                #1
                <img src="media/cup.png" alt="Кубок" class="trophy-icon">
            </div>
            <div class="stat-desc">Drupal-разработчик в России по версии Рейтинга Рунета</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">3+</div>
            <div class="stat-desc">средний опыт специалистов более 3 лет</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">14</div>
            <div class="stat-desc">лет опыта в сфере Drupal</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">50+</div>
            <div class="stat-desc">модулей и тем в формате DrupalGive</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">90 000+</div>
            <div class="stat-desc">часов поддержки сайтов на Drupal</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">300+</div>
            <div class="stat-desc">Проектов на поддержке</div>
        </div>
    </div>
</div>

<!-- Блок ниже шапки -->
<section class="services-section">
    <h2>13 лет совершенствуем компетенции в Друпал поддержке!</h2>
    <p>Разрабатываем и оптимизируем модули, расширяем функциональность сайтов, обновляем дизайн</p>

    <div class="services-grid">
        <div class="service-item">
            <img src="media/competency-1.svg" alt="Добавление информации" class="service-icon">
            <div class="service-title">Добавление информации на сайт, создание новых разделов</div>
        </div>
        <div class="service-item">
            <img src="media/competency-2.svg" alt="Разработка модулей" class="service-icon">
            <div class="service-title">Разработка и оптимизация модулей сайта</div>
        </div>
        <div class="service-item">
            <img src="media/competency-3.svg" alt="Интеграция CRM" class="service-icon">
            <div class="service-title">Интеграция с CRM, 1С, платежными системами, любыми веб-сервисами</div>
        </div>
        <div class="service-item">
            <img src="media/competency-4.svg" alt="Доработки" class="service-icon">
            <div class="service-title">Любые доработки функционала и дизайна</div>
        </div>
        <div class="service-item">
            <img src="media/competency-5.svg" alt="Аудит безопасности" class="service-icon">
            <div class="service-title">Аудит и мониторинг безопасности Drupal сайтов</div>
        </div>
        <div class="service-item">
            <img src="media/competency-6.svg" alt="Миграция" class="service-icon">
            <div class="service-title">Миграция, импорт контента и апгрейд Drupal</div>
        </div>
        <div class="service-item">
            <img src="media/competency-7.svg" alt="Оптимизация" class="service-icon">
            <div class="service-title">Оптимизация и ускорение Drupal-сайтов</div>
        </div>
        <div class="service-item">
            <img src="media/competency-8.svg" alt="Веб-маркетинг" class="service-icon">
            <div class="service-title">Веб-маркетинг, консультации и работы по SEO</div>
        </div>
    </div>
</section>

<!-- Блок: Поддержка от Drupal-coder -->
<section class="support-section">
    <h2>Поддержка от Drupal-coder</h2>

    <div class="support-grid">
        <div class="support-card">
            <div class="card-number">01.</div>
            <div class="card-title">Постановка задачи по Email</div>
            <div class="card-desc">Удобная и привычная модель постановки задач, при которой задачи фиксируются и никогда не теряются.</div>
            <img src="media/support1.svg" alt="Галочка" class="card-icon">
        </div>
        <div class="support-card">
            <div class="card-number">02.</div>
            <div class="card-title">Система Helpdesk – отчетность, прозрачность</div>
            <div class="card-desc">Возможность посмотреть все заявки в работе и отработанные часы в личном кабинете через браузер.</div>
            <img src="media/support2.svg" alt="Стрелка" class="card-icon">
        </div>
        <div class="support-card">
            <div class="card-number">03.</div>
            <div class="card-title">Расширенная техническая поддержка</div>
            <div class="card-desc">Возможность организации расширенной техподдержки с 6:00 до 22:00 без выходных.</div>
            <img src="media/support3.svg" alt="Круг" class="card-icon">
        </div>
        <div class="support-card">
            <div class="card-number">04.</div>
            <div class="card-title">Персональный менеджер проекта</div>
            <div class="card-desc">Ваш менеджер проекта всегда в курсе текущего состояния проекта и в любой момент готов ответить на любые вопросы.</div>
            <img src="media/support4.svg" alt="Пользователь" class="card-icon">
        </div>
        <div class="support-card bottom-card">
            <div class="card-number">05.</div>
            <div class="card-title">Удобные способы оплаты</div>
            <div class="card-desc">Безналичный расчет по договору или электронные деньги: WebMoney, Яндекс.Деньги, Paypal.</div>
            <img src="media/support5.svg" alt="Деньги" class="card-icon">
        </div>
        <div class="support-card bottom-card">
            <div class="card-number">06.</div>
            <div class="card-title">Работаем с SLA и NDA</div>
            <div class="card-desc">Работа в рамках соглашений о конфиденциальности и об уровне качества работ.</div>
            <img src="media/support6.svg" alt="Документ" class="card-icon">
        </div>
        <div class="support-card bottom-card">
            <div class="card-number">07.</div>
            <div class="card-title">Штатные специалисты</div>
            <div class="card-desc">Надежные штатные специалисты, никаких фрилансеров.</div>
            <img src="media/support7.svg" alt="Команда" class="card-icon">
        </div>
        <div class="support-card bottom-card">
            <div class="card-number">08.</div>
            <div class="card-title">Удобные каналы связи</div>
            <div class="card-desc">Консультации по телефону, скайпу, в мессенджерах.</div>
            <img src="media/support8.svg" alt="Чат" class="card-icon">
        </div>
    </div>
</section>

<!-- Блок "Экспертиза в Drupal" -->
<section class="expertise-section">
    <div class="expertise-content">
        <div class="expertise-image">
            <img src="media/laptop.png" alt="Дашборд Drupal">
        </div>
        <div class="expertise-text">
            <h2>Экспертиза в Drupal, опыт 14 лет!</h2>
            <div class="expertise-list">
                <div class="expertise-item">
                    <p>Только системный подход — контроль версий, резервирование и тестирование!</p>
                </div>
                <div class="expertise-item">
                    <p>Только Drupal сайты, не берем на поддержку сайты на других CMS!</p>
                </div>
                <div class="expertise-item">
                    <p>Участвуем в разработке ядра Drupal и модулей на Drupal.org, разрабатываем свои модули Drupal</p>
                </div>
                <div class="expertise-item">
                    <p>Поддерживаем сайты на Drupal 5, 6, 7 и 8</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Блок "Тарифы" -->
<section class="pricing-section">
    <div class="pricing-bg"></div>
    <div class="pricing-content">
        <h2 class="pricing-title">Тарифы</h2>
        <div class="pricing-cards">
            <div class="pricing-card">
                <h3 class="pricing-card-title">Стартовый</h3>
                <ul class="pricing-features">
                    <li>Консультации и работы по SEO</li>
                    <li>Услуги дизайнера</li>
                    <li>Неиспользованные оплаченные часы переносятся на следующий месяц</li>
                    <li>Предоплата от 6 000 рублей в месяц</li>
                </ul>
                <a href="#" class="pricing-btn">СВЯЖИТЕСЬ С НАМИ!</a>
            </div>
            <div class="pricing-card pricing-card-highlight">
                <h3 class="pricing-card-title">Бизнес</h3>
                <ul class="pricing-features">
                    <li>Консультации и работы по SEO</li>
                    <li>Услуги дизайнера</li>
                    <li>Высокое время реакции — до 2 рабочих дней</li>
                    <li>Неиспользованные оплаченные часы не переносятся</li>
                    <li>Предоплата от 30 000 рублей в месяц</li>
                </ul>
                <a href="#" class="pricing-btn pricing-btn-highlight">СВЯЖИТЕСЬ С НАМИ!</a>
            </div>
            <div class="pricing-card">
                <h3 class="pricing-card-title">VIP</h3>
                <ul class="pricing-features">
                    <li>Консультации и работы по SEO</li>
                    <li>Услуги дизайнера</li>
                    <li>Максимальное время реакции — в день обращения</li>
                    <li>Неиспользованные оплаченные часы не переносятся</li>
                    <li>Предоплата от 270 000 рублей в месяц</li>
                </ul>
                <a href="#" class="pricing-btn">СВЯЖИТЕСЬ С НАМИ!</a>
            </div>
        </div>
        <div class="pricing-footer">
            <p>Вам не подходят наши тарифы? Оставьте заявку и мы предложим вам индивидуальные условия!</p>
            <a href="#" class="pricing-footer-link">ПОЛУЧИТЬ ИНДИВИДУАЛЬНЫЙ ТАРИФ</a>
        </div>
    </div>
</section>

<!-- Блок "Наши профессиональные разработчики" -->
<section class="developers-section">
    <div class="developers-content">
        <h2 class="developers-title">Наши профессиональные разработчики выполняют быстро любые задачи</h2>
        <div class="developers-cards">
            <div class="developers-card">
                <img src="media/competency-20.svg" alt="Настройка событий CA" class="developers-icon">
                <div class="developers-time">от 1ч</div>
                <div class="developers-desc">Настройка событий CA в интернет-магазине</div>
            </div>
            <div class="developers-card">
                <img src="media/competency-21.svg" alt="Разработка мобильной версии" class="developers-icon">
                <div class="developers-time">от 20ч</div>
                <div class="developers-desc">Разработка мобильной версии сайта</div>
            </div>
            <div class="developers-card">
                <img src="media/competency-22.svg" alt="Интеграция модуля оплаты" class="developers-icon">
                <div class="developers-time">от 8ч</div>
                <div class="developers-desc">Интеграция модуля оплаты</div>
            </div>
        </div>
    </div>
</section>

<!-- Блок "Команда" -->
<section class="team-section">
    <div class="team-content">
        <h2 class="team-title">Команда</h2>
        <div class="team-grid">
            <div class="team-member">
                <img src="media/IMG_2472_0.jpg" alt="Сергей Синица" class="team-photo">
                <div class="team-name">Сергей Синица</div>
                <div class="team-role">Руководитель отдела веб-разработки, канд. техн. наук, заместитель директора</div>
            </div>
            <div class="team-member">
                <img src="media/IMG_2539_0.jpg" alt="Роман Арабеков" class="team-photo">
                <div class="team-name">Роман Арабеков</div>
                <div class="team-role">Руководитель отдела DevOPS, директор</div>
            </div>
            <div class="team-member">
                <img src="media/IMG_2474_1.jpg" alt="Алексей Синица" class="team-photo">
                <div class="team-name">Алексей Синица</div>
                <div class="team-role">Руководитель отдела поддержки сайтов</div>
            </div>
            <div class="team-member">
                <img src="media/IMG_2522_0.jpg" alt="Дарья Бочкарева" class="team-photo">
                <div class="team-name">Дарья Бочкарева</div>
                <div class="team-role">Руководитель отдела продвижения, контекстной рекламы и контент-поддержки сайтов</div>
            </div>
            <div class="team-member">
                <img src="media/IMG_9971_16.jpg" alt="Ирина Торкунова" class="team-photo">
                <div class="team-name">Ирина Торкунова</div>
                <div class="team-role">Менеджер по работе с клиентами</div>
            </div>
        </div>
        <a href="#" class="team-btn">ВСЯ КОМАНДА</a>
    </div>
</section>

<!-- Блок "Последние кейсы" -->
<section class="cases-section">
    <div class="cases-content">
        <h2 class="cases-title">Последние кейсы</h2>
        <div class="cases-grid">
            <div class="case-card">
                <img src="media/it.jpg" alt="Настройка кэширования данных" class="case-image">
                <div class="case-text">
                    <div class="case-date">04.09.2020</div>
                    <div class="case-title">Настройка кэширования данных. Апгрейд сервера. Ускорение работы сайта в 30 раз</div>
                    <div class="case-desc">Влияние скорости загрузки страниц сайта на отказы и конверсии. Кейс ускорения...</div>
                </div>
            </div>
            <div class="case-card">
                <img src="media/diagram.jpg" alt="Использование отчетов Ecommerce" class="case-image">
                <div class="case-text">
                    <div class="case-date">22.08.2019</div>
                    <div class="case-title">Использование отчетов Ecommerce в Яндекс.Метрике</div>
                    <div class="case-desc">Как правильно настроить отчеты Ecommerce в Яндекс.Метрике для интернет-магазина...</div>
                </div>
            </div>
            <div class="case-card">
                <img src="media/conversy.jpg" alt="Повышение конверсии страницы" class="case-image">
                <div class="case-text">
                    <div class="case-date">24.09.2020</div>
                    <div class="case-title">Повышение конверсии страницы с формой заявки с применением A/B-тестирования</div>
                    <div class="case-desc">Как мы увеличили конверсию формы заявки на 64% с помощью A/B-тестирования...</div>
                </div>
            </div>
            <div class="case-card">
                <img src="media/clock.jpg" alt="Drupal 7: ускорение времени генерации" class="case-image">
                <div class="case-text">
                    <div class="case-date">23.09.2019</div>
                    <div class="case-title">Drupal 7: ускорение времени генерации страниц интернет-магазина на 32%</div>
                    <div class="case-desc">Как мы ускорили загрузку страниц интернет-магазина на Drupal 7 на 32%...</div>
                </div>
            </div>
            <div class="case-card">
                <img src="media/logo.webp" alt="Обмен товарами и заказами" class="case-image">
                <div class="case-text">
                    <div class="case-date">22.08.2019</div>
                    <div class="case-title">Обмен товарами и заказами интернет-магазинов на Drupal 7 с 1С: Предприятие, МойСклад, Класс365</div>
                    <div class="case-desc">Опубликован релиз модуля...</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Блок "Отзывы" -->
<section class="reviews-section">
    <div class="reviews-content">
        <h2 class="reviews-title">Отзывы</h2>
        <div class="review-slider">
            <div class="review-item active">
                <div class="review-logo">
                    <img src="media/logo_0.png" alt="CIEL" class="review-logo-img">
                </div>
                <div class="review-text">
                    Долгие поиски единственного и неповторимого мастера на многоградный сайт www.cielparfum.com, который был собран крайне некомпетентными программистами и раз в месяц стабильно грозил погибнуть, привели меня на сайт и, в итоге, в работу из Drupal-coder. И вот уже практически полгода как не проходит и дня, чтобы я не подивилась и не порадовалась своему везению! Понимаю все, что не работало - от поиска до отображения меню. Провели редизайн - не отходя от желаемого, но со своими существенными и качественными дополнениями. Осуществили ряд проектов - конкурсы, тесты и тд. А уж мелкие починки и доработки - не счеты! И главное - все качественно и быстро (не взирая на не самый "быстрый" тариф). Есть вопросы - замечательный Алексей всегда подскажет, поддержит, отремонтирует или просто сделает с нуля. Есть задача для реализации - замечательный Сергей обсудит и предложит идеальный вариант. Есть проблема - замечательные Надежда и Роман починят, поправят, сделают! Ребята доказали, что эта CMS - мощная и грамотная система управления. Надеюсь, что наше сотрудничество затянется надолго! Спасибо!
                </div>
                <div class="review-author">
                    С уважением, Наталья Сушкова руководитель Отдела веб-проектов Группы компаний «Си Эль парфюм» <a href="http://www.cielparfum.com/" target="_blank">http://www.cielparfum.com/</a>
                </div>
            </div>
            <div class="review-item">
                <div class="review-logo">
                    <img src="media/logo_1.png" alt="Логотип компании" class="review-logo-img">
                </div>
                <div class="review-text">
                    Отличная команда профессионалов! Все работы выполняются качественно и в срок. Рекомендую!
                </div>
                <div class="review-author">
                    Иван Петров, генеральный директор компании "ТехноСервис"
                </div>
            </div>
            <div class="review-item">
                <div class="review-logo">
                    <img src="media/logo_2.png" alt="Логотип компании" class="review-logo-img">
                </div>
                <div class="review-text">
                    Благодарим за оперативную поддержку нашего сайта. Все проблемы решаются быстро и профессионально.
                </div>
                <div class="review-author">
                    Елена Смирнова, руководитель отдела маркетинга "Альфа-Групп"
                </div>
            </div>
        </div>

        <div class="review-controls">
            <button class="review-prev">‹</button>
            <div class="review-counter">01 / 03</div>
            <button class="review-next">›</button>
        </div>
    </div>
</section>

<!-- Блок "С нами работают" -->
<section class="clients-section">
    <div class="clients-content">
        <h2 class="clients-title">С нами работают</h2>
        <p class="clients-desc">Десятки компаний доверяют нам самое ценное, что у них есть в интернете — свои сайты. Мы делаем всё, чтобы наше сотрудничество было долгим.</p>
        <div class="clients-grid">
            <div class="client-logo"><img src="media/ad.png" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/bp.jfif" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/ch.jfif" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/chiz.jfif" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/nvidia.png" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/pin.png" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/psm.jfif" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/ros.png" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/sams.png" alt="Логотип клиента" class="client-img"></div>
            <div class="client-logo"><img src="media/1c.png" alt="Логотип клиента" class="client-img"></div>
        </div>
    </div>
</section>

<!-- Блок "FAQ" -->
<section class="faq-section">
    <div class="faq-content">
        <h2 class="faq-title">FAQ</h2>
        <div class="faq-list">
            <div class="faq-item active">
                <div class="faq-question">1. Кто непосредственно занимается поддержкой?</div>
                <div class="faq-answer">
                    Сайты поддерживают штатные сотрудники ООО «Инитлаб», г. Краснодар, прошедшие специальное обучение и имеющие опыт работы с Drupal от 4 до 15 лет: 8 web-разработчиков, 2 специалиста по SEO, 4 системных администратора.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">2. Как организована работа поддержки?</div>
                <div class="faq-answer">
                    Работа организована через систему Helpdesk, где все заявки фиксируются, распределяются и отслеживаются.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">3. Что происходит, когда отработаны все предоплаченные часы за месяц?</div>
                <div class="faq-answer">
                    Если часы закончились, мы уведомляем вас и предлагаем оплатить дополнительные часы или перейти на другой тариф.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">4. Что происходит, когда не отработаны все предоплаченные часы за месяц?</div>
                <div class="faq-answer">
                    Неиспользованные часы переносятся на следующий месяц (кроме тарифа «Бизнес»).
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">5. Как происходит оценка и согласование планируемого времени на выполнение заявок?</div>
                <div class="faq-answer">
                    Время оценивается специалистом и согласовывается с вами перед началом работы.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">6. Сколько программистов выделяется на проект?</div>
                <div class="faq-answer">
                    Обычно один основной разработчик, но при необходимости подключаются другие специалисты.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">7. Как подать заявку на внесение изменений на сайте?</div>
                <div class="faq-answer">
                    Через email или личный кабинет в системе Helpdesk.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">8. Как подать заявку на добавление пользователя, изменение настроек веб-сервера и других задач по администрированию?</div>
                <div class="faq-answer">
                    Через email или личный кабинет в системе Helpdesk.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">9. В течение какого времени начинается работа по заявке?</div>
                <div class="faq-answer">
                    В зависимости от тарифа — от 1 часа до 2 рабочих дней.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">10. В какое время работает поддержка?</div>
                <div class="faq-answer">
                    Расширенная техподдержка с 6:00 до 22:00 без выходных.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">11. Подходят ли услуги поддержки, если необходимо произвести обновление ядра Drupal или модулей?</div>
                <div class="faq-answer">
                    Да, мы выполняем обновления ядра и модулей с тестированием.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question">12. Можно ли пообщаться со специалистом голосом или в мессенджере?</div>
                <div class="faq-answer">
                    Да, консультации по телефону, скайпу, в мессенджерах.
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Форма внизу -->
<section class="contact-form-section">
    <div class="contact-form-content">
        <div class="contact-form-left">
            <h2>Оставить заявку на поддержку сайта</h2>
            <p>Срочно нужна поддержка сайта? Ваша команда не успевает справиться самостоятельно или придуманный подход к поддержке не справляется с работой? Тогда вам точно к нам! Просто оставьте заявку и наш менеджер с вами свяжется!</p>
            <div class="contact-info">
                <div class="contact-item">
                    <span class="contact-icon">📞</span>
                    <span class="contact-text">8 800 222-26-73</span>
                </div>
                <div class="contact-item">
                    <span class="contact-icon">✉️</span>
                    <span class="contact-text">info@drupal-coder.ru</span>
                </div>
            </div>
        </div>
        
        <div class="contact-form-right">
            <?php if (isAuthenticated()): ?>
                <div class="edit-mode-alert">
                    ✏️ Вы вошли как <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>. 
                    Данные для формы автоматически подставлены из вашего профиля.
                    <a href="account.php" style="color: #ff6b6b;">Перейти в личный кабинет →</a>
                </div>
            <?php endif; ?>
            
            <?php if ($form_success): ?>
                <div class="success-alert"><?= htmlspecialchars($form_success) ?></div>
            <?php endif; ?>
            
            <?php if ($account_credentials): ?>
                <div class="success-alert"><?= $account_credentials ?></div>
            <?php endif; ?>
            
            <?php if ($form_error): ?>
                <div class="error-alert"><?= htmlspecialchars($form_error) ?></div>
            <?php endif; ?>
            
            <form method="POST" class="contact-form">
                <div class="form-group">
                    <input type="text" id="name" name="name" placeholder="Ваше имя" 
                           value="<?= htmlspecialchars($_POST['name'] ?? $user_form_data['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <input type="tel" id="phone" name="phone" placeholder="Телефон" 
                           value="<?= htmlspecialchars($_POST['phone'] ?? $user_form_data['phone']) ?>"
                           oninput="this.value=this.value.replace(/[^\d+]/g,'')" required>
                </div>
                <div class="form-group">
                    <input type="email" id="email" name="email" placeholder="E-mail" 
                           value="<?= htmlspecialchars($_POST['email'] ?? $user_form_data['email']) ?>" required>
                </div>
                <div class="form-group">
                    <textarea id="message" name="message" placeholder="Ваш комментарий" rows="5" required><?= htmlspecialchars($_POST['message'] ?? $user_form_data['biography']) ?></textarea>
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="consent" name="consent" <?= isset($_POST['consent']) || $user_form_data['contract_agreed'] ? 'checked' : '' ?> required>
                        Отправляя заявку, я даю согласие на обработку своих персональных данных
                    </label>
                </div>
                <div class="form-group">
                    <div class="captcha">
                        <div class="g-recaptcha" data-sitekey="your_recaptcha_site_key"></div>
                    </div>
                </div>
                <button type="submit" name="submit_request" class="form-submit">СВЯЖИТЕСЬ С НАМИ</button>
            </form>
        </div>
    </div>
</section>

<!-- Подвал -->
<footer class="footer">
    <div class="footer-content">
        <p>Проект ООО «Инитлаб», Краснодар, Россия.</p>
        <p>Drupal является зарегистрированной торговой маркой Dries Buytaert.</p>
        <div class="social-icons">
            <a href="#" class="social-icon">f</a>
            <a href="#" class="social-icon">w</a>
            <a href="#" class="social-icon">y</a>
        </div>
    </div>
</footer>

<script src="script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>