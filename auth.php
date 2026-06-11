<?php
require_once 'config.php';

$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $country = trim($_POST['country'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    $errors = [];
    
    // Валидация
    if (strlen($full_name) < 2) {
        $errors[] = "Имя должно содержать минимум 2 символа";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Введите корректный email адрес";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Пароль должен содержать минимум 6 символов";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Пароли не совпадают";
    }
    
    if (empty($country)) {
        $errors[] = "Выберите страну";
    }
    
    if (empty($errors)) {
        $conn = getDBConnection();
        
        // Проверка существующего email
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $errors[] = "Пользователь с таким email уже существует";
        } else {
            // Создание пользователя
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $level = 'Explorer';
            
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, country, phone, level, registration_date) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("ssssss", $full_name, $email, $password_hash, $country, $phone, $level);
            
            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['is_admin'] = false;
                
                // Логирование
                $log = $conn->prepare("INSERT INTO analytics (event_type, user_id, event_data, ip_address) VALUES ('registration', ?, ?, ?)");
                $event_data = json_encode(['email' => $email, 'country' => $country]);
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $log->bind_param("iss", $user_id, $event_data, $ip);
                $log->execute();
                
                header("Location: ../dashboard.php?success=registered");
                exit;
            } else {
                $errors[] = "Ошибка при регистрации. Попробуйте позже.";
            }
        }
    }
    
    // Если есть ошибки, возвращаем на страницу регистрации
    if (!empty($errors)) {
        $error_string = implode("|", $errors);
        header("Location: ../register.html?error=" . urlencode($error_string));
        exit;
    }
    
} elseif ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $errors = [];
    
    if (empty($email)) {
        $errors[] = "Введите email";
    }
    
    if (empty($password)) {
        $errors[] = "Введите пароль";
    }
    
    if (empty($errors)) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, full_name, email, password_hash, is_admin FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['is_admin'] = (bool)$user['is_admin'];
            
            // Обновление времени последнего входа
            $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update->bind_param("i", $user['id']);
            $update->execute();
            
            // Логирование входа
            $log = $conn->prepare("INSERT INTO analytics (event_type, user_id, ip_address) VALUES ('login', ?, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $log->bind_param("is", $user['id'], $ip);
            $log->execute();
            
            // Редирект в зависимости от роли
            if ($user['is_admin']) {
                header("Location: ../admin.php");
            } else {
                header("Location: ../dashboard.php");
            }
            exit;
        } else {
            $errors[] = "Неверный email или пароль";
        }
    }
    
    if (!empty($errors)) {
        $error_string = implode("|", $errors);
        header("Location: ../login.html?error=" . urlencode($error_string));
        exit;
    }
}
?>