<?php
require_once 'config.php';

if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['error' => 'Требуется авторизация']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

header('Content-Type: application/json');

if ($action === 'checkin') {
    $site_id = intval($_POST['site_id'] ?? 0);
    
    if ($site_id <= 0) {
        echo json_encode(['error' => 'Неверный ID места']);
        exit;
    }
    
    $conn = getDBConnection();
    
    // Проверка, не посещал ли уже
    $check = $conn->prepare("SELECT id FROM visits WHERE user_id = ? AND site_id = ?");
    $check->bind_param("ii", $user_id, $site_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        echo json_encode(['error' => 'Вы уже посещали это место']);
        exit;
    }
    
    $points = 10;
    
    // Добавление посещения
    $stmt = $conn->prepare("INSERT INTO visits (user_id, site_id, points_earned) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $user_id, $site_id, $points);
    $stmt->execute();
    
    // Обновление популярности места
    $conn->query("UPDATE tourist_sites SET popularity_score = popularity_score + 1 WHERE id = $site_id");
    
    // Добавление баллов
    addPoints($user_id, $points, "Посещение места #$site_id");
    
    // Получение обновленных данных
    $total_points = $conn->query("SELECT total_points FROM users WHERE id = $user_id")->fetch_assoc()['total_points'];
    $level = $conn->query("SELECT level FROM users WHERE id = $user_id")->fetch_assoc()['level'];
    
    // Проверка новых достижений
    $new_achievements = [];
    $achievements_check = $conn->query("
        SELECT achievement_type, achievement_name 
        FROM achievements 
        WHERE user_id = $user_id 
        AND unlocked_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
    ");
    while ($ach = $achievements_check->fetch_assoc()) {
        $new_achievements[] = $ach['achievement_name'];
    }
    
    echo json_encode([
        'success' => true,
        'points_earned' => $points,
        'total_points' => $total_points,
        'level' => $level,
        'new_achievements' => $new_achievements,
        'message' => "Отлично! Вы получили $points баллов за посещение!"
    ]);
    
} elseif ($action === 'stats') {
    $conn = getDBConnection();
    
    $visits_count = $conn->query("SELECT COUNT(*) as count FROM visits WHERE user_id = $user_id")->fetch_assoc()['count'];
    $total_points = $conn->query("SELECT total_points FROM users WHERE id = $user_id")->fetch_assoc()['total_points'];
    $level = $conn->query("SELECT level FROM users WHERE id = $user_id")->fetch_assoc()['level'];
    
    $achievements = $conn->query("SELECT achievement_name, unlocked_at FROM achievements WHERE user_id = $user_id")->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'visits' => $visits_count,
        'points' => $total_points,
        'level' => $level,
        'achievements' => $achievements
    ]);
}
?>