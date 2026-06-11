<?php
require_once 'api/config.php';

if (!isAuthenticated()) {
    redirect('login.html');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Обработка чекина
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkin_site'])) {
    $site_id = intval($_POST['site_id']);
    
    // Проверка, не посещал ли уже
    $check = $conn->prepare("SELECT id FROM visits WHERE user_id = ? AND site_id = ?");
    $check->bind_param("ii", $user_id, $site_id);
    $check->execute();
    
    if ($check->get_result()->num_rows === 0) {
        $points = 10;
        
        // Добавление посещения
        $stmt = $conn->prepare("INSERT INTO visits (user_id, site_id, points_earned) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $user_id, $site_id, $points);
        $stmt->execute();
        
        // Обновление баллов
        $conn->query("UPDATE users SET total_points = total_points + $points WHERE id = $user_id");
        
        // Получение общего количества баллов
        $total_points = $conn->query("SELECT total_points FROM users WHERE id = $user_id")->fetch_assoc()['total_points'];
        
        // Проверка достижений
        $new_achievements = [];
        
        if ($total_points >= 50) {
            $check_ach = $conn->query("SELECT id FROM achievements WHERE user_id = $user_id AND achievement_type = 'Explorer'");
            if ($check_ach->num_rows === 0) {
                $conn->query("INSERT INTO achievements (user_id, achievement_type, achievement_name, description) VALUES ($user_id, 'Explorer', 'Explorer', 'Первое достижение! Посещено 5 мест')");
                $new_achievements[] = 'Explorer';
            }
        }
        
        if ($total_points >= 100) {
            $check_ach = $conn->query("SELECT id FROM achievements WHERE user_id = $user_id AND achievement_type = 'Adventurer'");
            if ($check_ach->num_rows === 0) {
                $conn->query("INSERT INTO achievements (user_id, achievement_type, achievement_name, description) VALUES ($user_id, 'Adventurer', 'Adventurer', '100 баллов! Вы настоящий исследователь')");
                $new_achievements[] = 'Adventurer';
            }
        }
        
        if ($total_points >= 200) {
            $check_ach = $conn->query("SELECT id FROM achievements WHERE user_id = $user_id AND achievement_type = 'Legend'");
            if ($check_ach->num_rows === 0) {
                $conn->query("INSERT INTO achievements (user_id, achievement_type, achievement_name, description) VALUES ($user_id, 'Legend', 'Legend of Mangystau', 'Легенда Мангистау! 200 баллов')");
                $new_achievements[] = 'Legend of Mangystau';
            }
        }
        
        // Обновление уровня
        $level = 'Explorer';
        if ($total_points >= 200) $level = 'Legend of Mangystau';
        elseif ($total_points >= 100) $level = 'Adventurer';
        $conn->query("UPDATE users SET level = '$level' WHERE id = $user_id");
        
        $_SESSION['quest_success'] = "Вы получили $points баллов! " . (!empty($new_achievements) ? "Новое достижение: " . implode(', ', $new_achievements) : "");
    } else {
        $_SESSION['quest_error'] = "Вы уже посещали это место";
    }
    
    header("Location: quest.php");
    exit;
}

// Получение данных пользователя
$user = getUserData();
$visits = $conn->query("
    SELECT v.*, ts.name as site_name, ts.image_url 
    FROM visits v 
    JOIN tourist_sites ts ON v.site_id = ts.id 
    WHERE v.user_id = $user_id 
    ORDER BY v.visit_date DESC
")->fetch_all(MYSQLI_ASSOC);

$achievements = $conn->query("SELECT * FROM achievements WHERE user_id = $user_id ORDER BY unlocked_at DESC")->fetch_all(MYSQLI_ASSOC);

$all_sites = $conn->query("SELECT * FROM tourist_sites")->fetch_all(MYSQLI_ASSOC);
$visited_ids = array_column($visits, 'site_id');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mangystau Quest - Исследуй и получай награды</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.html" class="logo">🏜️ Mangystau Quest AI</a>
            <div class="nav-links">
                <a href="index.html">Главная</a>
                <a href="map.php">Карта</a>
                <a href="ai-guide.php">AI Guide</a>
                <a href="quest.php" class="active">Quest</a>
                <a href="partners.php">Скидки</a>
                <a href="dashboard.php">Мой профиль</a>
                <a href="logout.php">Выйти</a>
            </div>
            <button class="mobile-menu-btn">☰</button>
        </div>
    </nav>

    <main>
        <div class="quest-header">
            <h1>🏆 Mangystau Quest</h1>
            <p>Исследуйте достопримечательности, получайте баллы и открывайте достижения</p>
        </div>

        <?php if (isset($_SESSION['quest_success'])): ?>
            <div class="alert-success">✨ <?php echo $_SESSION['quest_success']; unset($_SESSION['quest_success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['quest_error'])): ?>
            <div class="alert-error">⚠️ <?php echo $_SESSION['quest_error']; unset($_SESSION['quest_error']); ?></div>
        <?php endif; ?>

        <div class="quest-stats">
            <div class="stat-card">
                <div class="stat-value"><?php echo $user['total_points']; ?></div>
                <div class="stat-label">Всего баллов</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($visits); ?></div>
                <div class="stat-label">Посещено мест</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $user['level']; ?></div>
                <div class="stat-label">Ваш уровень</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($achievements); ?></div>
                <div class="stat-label">Достижений</div>
            </div>
        </div>

        <!-- Достижения -->
        <div class="achievements-showcase">
            <h2>🏅 Ваши достижения</h2>
            <?php if (empty($achievements)): ?>
                <p class="empty-state">Пока нет достижений. Посетите 5 мест чтобы получить "Explorer"!</p>
            <?php else: ?>
                <div class="achievements-grid">
                    <?php foreach ($achievements as $achievement): ?>
                        <div class="achievement-badge">
                            <div class="badge-icon">🏅</div>
                            <div class="badge-name"><?php echo h($achievement['achievement_name']); ?></div>
                            <div class="badge-desc"><?php echo h($achievement['description'] ?? 'Отличная работа!'); ?></div>
                            <div class="badge-date"><?php echo date('d.m.Y', strtotime($achievement['unlocked_at'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Список мест для посещения -->
        <div class="quest-sites">
            <h2>📍 Отметьте посещенные места</h2>
            <div class="quest-sites-grid">
                <?php foreach ($all_sites as $site): ?>
                    <div class="quest-site-card <?php echo in_array($site['id'], $visited_ids) ? 'completed' : ''; ?>">
                        <div class="site-status">
                            <?php if (in_array($site['id'], $visited_ids)): ?>
                                <span class="status-completed">✅ Посещено</span>
                            <?php else: ?>
                                <span class="status-pending">⏳ Не посещено</span>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo h($site['name']); ?></h3>
                        <p><?php echo h(substr($site['description'], 0, 100)); ?>...</p>
                        <div class="quest-points">+10 баллов</div>
                        <?php if (!in_array($site['id'], $visited_ids)): ?>
                            <form method="POST" class="checkin-form">
                                <input type="hidden" name="site_id" value="<?php echo $site['id']; ?>">
                                <button type="submit" name="checkin_site" class="btn-checkin-quest">📍 Отметить посещение</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Прогресс до следующего уровня -->
        <div class="level-progress-card">
            <h3>📈 Прогресс до следующего уровня</h3>
            <?php
            $current_points = $user['total_points'];
            $next_level_points = 0;
            $next_level_name = '';
            
            if ($current_points < 50) {
                $next_level_points = 50;
                $next_level_name = 'Adventurer';
                $progress = ($current_points / 50) * 100;
            } elseif ($current_points < 100) {
                $next_level_points = 100;
                $next_level_name = 'Adventurer';
                $progress = (($current_points - 50) / 50) * 100;
            } elseif ($current_points < 200) {
                $next_level_points = 200;
                $next_level_name = 'Legend of Mangystau';
                $progress = (($current_points - 100) / 100) * 100;
            } else {
                $progress = 100;
                $next_level_name = 'Максимальный уровень';
            }
            ?>
            <div class="progress-container">
                <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
            </div>
            <p><?php echo $current_points; ?> / <?php echo $next_level_points; ?> баллов до уровня "<?php echo $next_level_name; ?>"</p>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2024 Mangystau Quest AI. Все права защищены.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>