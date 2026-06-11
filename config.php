<?php
// Конфигурация базы данных
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mangystau_quest');

// Настройки
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Запуск сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Подключение к БД
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($conn->connect_error) {
                throw new Exception("Connection failed: " . $conn->connect_error);
            }
            
            $conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            error_log($e->getMessage());
            die("Ошибка подключения к базе данных. Пожалуйста, проверьте настройки.");
        }
    }
    
    return $conn;
}

// Проверка авторизации
function isAuthenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Проверка администратора
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

// Получение данных пользователя
function getUserData($user_id = null) {
    if ($user_id === null) {
        if (!isAuthenticated()) return null;
        $user_id = $_SESSION['user_id'];
    }
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, full_name, email, country, phone, total_points, level, avatar, registration_date, last_login, is_admin FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// Редирект
function redirect($url) {
    header("Location: $url");
    exit;
}

// Безопасный вывод
function h($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Добавление баллов пользователю
function addPoints($user_id, $points, $reason) {
    $conn = getDBConnection();
    $conn->query("UPDATE users SET total_points = total_points + $points WHERE id = $user_id");
    
    // Логирование
    $log = $conn->prepare("INSERT INTO analytics (event_type, user_id, event_data) VALUES ('points_earned', ?, ?)");
    $event_data = json_encode(['points' => $points, 'reason' => $reason]);
    $log->bind_param("is", $user_id, $event_data);
    $log->execute();
    
    // Проверка достижений
    $total = $conn->query("SELECT total_points FROM users WHERE id = $user_id")->fetch_assoc()['total_points'];
    
    $achievements = [
        30 => ['Explorer', 'Исследователь'],
        70 => ['Adventurer', 'Искатель приключений'],
        150 => ['Master', 'Мастер путешествий'],
        300 => ['Legend', 'Легенда Мангистау']
    ];
    
    foreach ($achievements as $need => $ach) {
        if ($total >= $need) {
            $check = $conn->query("SELECT id FROM achievements WHERE user_id = $user_id AND achievement_type = '{$ach[0]}'");
            if ($check->num_rows === 0) {
                $conn->query("INSERT INTO achievements (user_id, achievement_type, achievement_name, description) VALUES ($user_id, '{$ach[0]}', '{$ach[1]}', 'Достигнуто $need баллов')");
            }
        }
    }
    
    // Обновление уровня
    $level = 'Новичок';
    if ($total >= 300) $level = 'Легенда Мангистау';
    elseif ($total >= 150) $level = 'Мастер путешествий';
    elseif ($total >= 70) $level = 'Искатель приключений';
    elseif ($total >= 30) $level = 'Исследователь';
    
    $conn->query("UPDATE users SET level = '$level' WHERE id = $user_id");
}
?>