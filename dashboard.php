<?php
require_once 'api/config.php';

if (!isAuthenticated()) {
    redirect('login.html');
}

$user = getUserData();
$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Статистика
$total_visits = $conn->query("SELECT COUNT(*) as count FROM visits WHERE user_id = $user_id")->fetch_assoc()['count'];
$total_points = $user['total_points'];
$total_achievements = $conn->query("SELECT COUNT(*) as count FROM achievements WHERE user_id = $user_id")->fetch_assoc()['count'];

// Недавние посещения
$recent_visits = $conn->query("
    SELECT v.*, ts.name, ts.image_url, ts.id as site_id
    FROM visits v
    JOIN tourist_sites ts ON v.site_id = ts.id
    WHERE v.user_id = $user_id
    ORDER BY v.visit_date DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Достижения
$achievements = $conn->query("
    SELECT * FROM achievements 
    WHERE user_id = $user_id 
    ORDER BY unlocked_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Следующий уровень
$next_level_points = 0;
$current_level = $user['level'];
$progress_percent = 0;

if ($total_points < 100) {
    $next_level_points = 100;
    $next_level_name = 'Искатель приключений';
    $progress_percent = ($total_points / 100) * 100;
} elseif ($total_points < 300) {
    $next_level_points = 300;
    $next_level_name = 'Мастер путешествий';
    $progress_percent = (($total_points - 100) / 200) * 100;
} elseif ($total_points < 600) {
    $next_level_points = 600;
    $next_level_name = 'Легенда Мангистау';
    $progress_percent = (($total_points - 300) / 300) * 100;
} else {
    $next_level_points = $total_points;
    $next_level_name = 'Великий исследователь';
    $progress_percent = 100;
}

// Доступные скидки
$available_discounts = $conn->query("
    SELECT d.*, p.name as partner_name, p.category
    FROM discounts d
    JOIN partners p ON d.partner_id = p.id
    WHERE d.points_required <= $total_points AND d.is_active = 1
    LIMIT 3
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет | Mangystau Quest</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar-premium">
        <div class="nav-container">
            <a href="index.html" class="logo-premium">
                <i class="fas fa-mountain"></i>
                <span>Mangystau<span class="logo-accent">Quest</span></span>
            </a>
            <div class="nav-menu">
                <a href="index.html" class="nav-link">Главная</a>
                <a href="map.php" class="nav-link">Исследовать</a>
                <a href="routes.php" class="nav-link">Маршруты</a>
                <a href="ai-guide.php" class="nav-link">AI Гид</a>
                <a href="dashboard.php" class="nav-link active">Профиль</a>
                <a href="logout.php" class="nav-link logout-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Выйти</span>
                </a>
            </div>
            <button class="mobile-toggle" id="mobileToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <main>
        <div class="dashboard-premium">
            <div class="dashboard-hero">
                <div class="dashboard-hero-content">
                    <h1>Цифровой паспорт туриста</h1>
                    <p>Ваше путешествие по Мангистау в цифрах</p>
                </div>
            </div>

            <div class="dashboard-stats-grid">
                <div class="stat-card-premium">
                    <div class="stat-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $total_visits; ?></div>
                        <div class="stat-label">Посещено мест</div>
                    </div>
                </div>
                <div class="stat-card-premium">
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $total_points; ?></div>
                        <div class="stat-label">Накоплено баллов</div>
                    </div>
                </div>
                <div class="stat-card-premium">
                    <div class="stat-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $total_achievements; ?></div>
                        <div class="stat-label">Достижений</div>
                    </div>
                </div>
                <div class="stat-card-premium">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $user['level']; ?></div>
                        <div class="stat-label">Ваш уровень</div>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- Профиль -->
                <div class="dashboard-card premium">
                    <div class="card-header">
                        <h3><i class="fas fa-user-circle"></i> Профиль</h3>
                    </div>
                    <div class="profile-info">
                        <div class="profile-avatar">
                            <span><?php echo substr($user['full_name'], 0, 1); ?></span>
                        </div>
                        <div class="profile-details">
                            <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user['country']); ?></p>
                            <p><i class="fas fa-calendar"></i> С нами с <?php echo date('d.m.Y', strtotime($user['registration_date'])); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Прогресс уровня -->
                <div class="dashboard-card premium">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-simple"></i> Прогресс уровня</h3>
                    </div>
                    <div class="level-info">
                        <div class="current-level">
                            <span class="level-name"><?php echo $user['level']; ?></span>
                            <span class="level-points"><?php echo $total_points; ?> баллов</span>
                        </div>
                        <div class="progress-bar-premium">
                            <div class="progress-fill" style="width: <?php echo $progress_percent; ?>%"></div>
                        </div>
                        <div class="next-level">
                            <i class="fas fa-arrow-up"></i>
                            <span>До уровня "<?php echo $next_level_name; ?>" осталось <?php echo $next_level_points - $total_points; ?> баллов</span>
                        </div>
                    </div>
                </div>

                <!-- Достижения -->
                <div class="dashboard-card premium achievements-card">
                    <div class="card-header">
                        <h3><i class="fas fa-medal"></i> Мои достижения</h3>
                    </div>
                    <div class="achievements-list">
                        <?php if (empty($achievements)): ?>
                            <div class="empty-state">
                                <i class="fas fa-trophy"></i>
                                <p>Пока нет достижений</p>
                                <span>Посетите достопримечательности, чтобы получать награды</span>
                            </div>
                        <?php else: ?>
                            <?php foreach ($achievements as $ach): ?>
                                <div class="achievement-item-premium">
                                    <div class="achievement-icon">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    <div class="achievement-content">
                                        <h4><?php echo htmlspecialchars($ach['achievement_name']); ?></h4>
                                        <p><?php echo htmlspecialchars($ach['description'] ?? 'Отличная работа!'); ?></p>
                                        <small><i class="fas fa-clock"></i> <?php echo date('d.m.Y', strtotime($ach['unlocked_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Доступные скидки -->
                <?php if (!empty($available_discounts)): ?>
                <div class="dashboard-card premium discounts-card">
                    <div class="card-header">
                        <h3><i class="fas fa-tags"></i> Доступные скидки</h3>
                    </div>
                    <div class="discounts-list">
                        <?php foreach ($available_discounts as $discount): ?>
                            <div class="discount-item">
                                <div class="discount-percent">-<?php echo $discount['discount_percent']; ?>%</div>
                                <div class="discount-info">
                                    <h4><?php echo htmlspecialchars($discount['partner_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($discount['description']); ?></p>
                                </div>
                                <button class="discount-btn" onclick="activateDiscount(<?php echo $discount['id']; ?>, '<?php echo htmlspecialchars($discount['partner_name']); ?>')">
                                    Активировать
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Недавние посещения -->
                <div class="dashboard-card premium visits-card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock"></i> Недавние посещения</h3>
                    </div>
                    <div class="visits-list">
                        <?php if (empty($recent_visits)): ?>
                            <div class="empty-state">
                                <i class="fas fa-map"></i>
                                <p>Вы еще не посетили ни одного места</p>
                                <a href="map.php" class="btn-link">Исследовать карту →</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_visits as $visit): ?>
                                <div class="visit-item">
                                    <div class="visit-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="visit-info">
                                        <div class="visit-name"><?php echo htmlspecialchars($visit['name']); ?></div>
                                        <div class="visit-date"><?php echo date('d.m.Y, H:i', strtotime($visit['visit_date'])); ?></div>
                                    </div>
                                    <div class="visit-points">+<?php echo $visit['points_earned']; ?></div>
                                </div>
                            <?php endforeach; ?>
                            <a href="quest.php" class="btn-link">Все посещения →</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer-premium">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2024 Mangystau Quest. Все права защищены.</p>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script>
        function activateDiscount(id, partner) {
            const promocode = 'MANGYSTAU' + Math.random().toString(36).substring(2, 10).toUpperCase();
            alert(`🎉 Скидка активирована!\n\nПартнер: ${partner}\nПромокод: ${promocode}\n\nПокажите этот код на кассе. Скидка применена!`);
        }
    </script>
</body>
</html>