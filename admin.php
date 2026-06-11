<?php
require_once 'api/config.php';

if (!isAuthenticated() || !isAdmin()) {
    redirect('login.html');
}

$conn = getDBConnection();

// Получение аналитических данных
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 0")->fetch_assoc()['count'];
$total_users_all = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$recent_registrations = $conn->query("SELECT COUNT(*) as count FROM users WHERE registration_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND is_admin = 0")->fetch_assoc()['count'];
$active_sos = $conn->query("SELECT COUNT(*) as count FROM sos_requests WHERE status = 'active'")->fetch_assoc()['count'];
$total_visits = $conn->query("SELECT COUNT(*) as count FROM visits")->fetch_assoc()['count'];
$total_points_given = $conn->query("SELECT SUM(points_earned) as total FROM visits")->fetch_assoc()['total'] ?? 0;

// Самые популярные места
$popular_sites = $conn->query("
    SELECT ts.name, COUNT(v.id) as visit_count, ts.popularity_score
    FROM tourist_sites ts
    LEFT JOIN visits v ON ts.id = v.site_id
    GROUP BY ts.id
    ORDER BY visit_count DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Статистика по странам
$countries_stats = $conn->query("
    SELECT country, COUNT(*) as count
    FROM users
    WHERE country IS NOT NULL AND country != '' AND is_admin = 0
    GROUP BY country
    ORDER BY count DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Статистика по достижениям
$achievements_stats = $conn->query("
    SELECT achievement_type, COUNT(*) as count
    FROM achievements
    GROUP BY achievement_type
")->fetch_all(MYSQLI_ASSOC);

// Последние SOS запросы
$recent_sos = $conn->query("
    SELECT s.*, u.full_name, u.email, u.phone
    FROM sos_requests s
    JOIN users u ON s.user_id = u.id
    ORDER BY s.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Ежедневная статистика посещений за последние 7 дней
$daily_visits = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $count = $conn->query("SELECT COUNT(*) as count FROM visits WHERE DATE(visit_date) = '$date'")->fetch_assoc()['count'];
    $daily_visits[] = ['date' => $date, 'count' => $count];
}

// Активные пользователи сегодня
$active_today = $conn->query("SELECT COUNT(DISTINCT user_id) as count FROM visits WHERE DATE(visit_date) = CURDATE()")->fetch_assoc()['count'];

// Лучшие пользователи по баллам
$top_users = $conn->query("
    SELECT full_name, total_points, level
    FROM users
    WHERE is_admin = 0
    ORDER BY total_points DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель аналитики - Акимат Мангистау</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar admin-nav">
        <div class="nav-container">
            <a href="index.html" class="logo">🏛️ Mangystau Quest - Админ панель</a>
            <div class="nav-links">
                <a href="admin.php" class="active">Дашборд</a>
                <a href="index.html">На сайт</a>
                <a href="logout.php">Выйти</a>
            </div>
            <button class="mobile-menu-btn">☰</button>
        </div>
    </nav>

    <main class="admin-dashboard">
        <div class="admin-header">
            <h1>📊 Панель аналитики Акимата Мангистау</h1>
            <p>Актуальные данные о туристической активности в регионе</p>
            <div class="last-update">Обновлено: <?php echo date('d.m.Y H:i:s'); ?></div>
        </div>

        <!-- Основные KPI -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon">👥</div>
                <div class="kpi-value"><?php echo $total_users; ?></div>
                <div class="kpi-label">Всего туристов</div>
                <div class="kpi-trend up">+<?php echo $recent_registrations; ?> за месяц</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon">📍</div>
                <div class="kpi-value"><?php echo $total_visits; ?></div>
                <div class="kpi-label">Всего посещений</div>
                <div class="kpi-trend">🎯 <?php echo $active_today; ?> сегодня</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon">🆘</div>
                <div class="kpi-value"><?php echo $active_sos; ?></div>
                <div class="kpi-label">Активных SOS</div>
                <div class="kpi-trend danger">Требуют внимания</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon">⭐</div>
                <div class="kpi-value"><?php echo $total_points_given; ?></div>
                <div class="kpi-label">Начислено баллов</div>
                <div class="kpi-trend up">Мотивация туристов</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon">🌍</div>
                <div class="kpi-value"><?php echo count($countries_stats); ?></div>
                <div class="kpi-label">Стран туристов</div>
                <div class="kpi-trend">Международный охват</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon">🏆</div>
                <div class="kpi-value"><?php echo array_sum(array_column($achievements_stats, 'count')); ?></div>
                <div class="kpi-label">Всего достижений</div>
                <div class="kpi-trend up">Геймификация работает</div>
            </div>
        </div>

        <!-- Графики -->
        <div class="charts-grid">
            <div class="chart-card">
                <h3>📈 Посещаемость по дням</h3>
                <canvas id="visitsChart" width="400" height="200"></canvas>
            </div>
            <div class="chart-card">
                <h3>🏆 Популярные достопримечательности</h3>
                <canvas id="popularSitesChart" width="400" height="200"></canvas>
            </div>
        </div>

        <div class="stats-grid">
            <!-- Популярные места -->
            <div class="stats-card">
                <h3>🔥 Топ-5 мест по посещаемости</h3>
                <div class="ranking-list">
                    <?php foreach ($popular_sites as $index => $site): ?>
                        <div class="ranking-item">
                            <div class="ranking-number"><?php echo $index + 1; ?></div>
                            <div class="ranking-name"><?php echo h($site['name']); ?></div>
                            <div class="ranking-value"><?php echo $site['visit_count']; ?> посещений</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Статистика по странам -->
            <div class="stats-card">
                <h3>🌍 Страны туристов</h3>
                <div class="countries-list">
                    <?php foreach ($countries_stats as $country): ?>
                        <div class="country-item">
                            <span class="country-name"><?php echo h($country['country']); ?></span>
                            <div class="country-bar">
                                <div class="country-fill" style="width: <?php echo ($country['count'] / $total_users) * 100; ?>%"></div>
                            </div>
                            <span class="country-count"><?php echo $country['count']; ?> чел.</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Достижения -->
            <div class="stats-card">
                <h3>🏅 Статистика достижений</h3>
                <div class="achievements-stats">
                    <?php foreach ($achievements_stats as $ach): ?>
                        <div class="ach-stat">
                            <span class="ach-name">
                                <?php 
                                $icons = ['Explorer' => '🌱', 'Adventurer' => '⚔️', 'Legend' => '👑'];
                                echo $icons[$ach['achievement_type']] ?? '🏅';
                                ?> <?php echo h($ach['achievement_type']); ?>
                            </span>
                            <span class="ach-count"><?php echo $ach['count']; ?> чел.</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Последние SOS -->
            <div class="stats-card">
                <h3>🆘 Последние SOS запросы</h3>
                <?php if (empty($recent_sos)): ?>
                    <p class="empty-state">Нет активных SOS запросов</p>
                <?php else: ?>
                    <div class="sos-list">
                        <?php foreach ($recent_sos as $sos): ?>
                            <div class="sos-item <?php echo $sos['status']; ?>">
                                <div class="sos-user">👤 <?php echo h($sos['full_name']); ?></div>
                                <div class="sos-time">⏰ <?php echo date('d.m H:i', strtotime($sos['created_at'])); ?></div>
                                <div class="sos-location">📍 <?php echo h($sos['location_description']); ?></div>
                                <div class="sos-message">📝 <?php echo h(substr($sos['message'], 0, 60)); ?></div>
                                <div class="sos-status-badge <?php echo $sos['status']; ?>">
                                    <?php echo $sos['status'] === 'active' ? 'АКТИВЕН' : 'РЕШЕН'; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Топ пользователей -->
        <div class="stats-card full-width">
            <h3>🏆 Топ-10 активных туристов</h3>
            <div class="top-users-table">
                <table>
                    <thead>
                        <tr><th>Место</th><th>Имя</th><th>Баллы</th><th>Уровень</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_users as $index => $user): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo h($user['full_name']); ?></td>
                                <td><?php echo $user['total_points']; ?></td>
                                <td><?php echo h($user['level']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Выводы и рекомендации -->
        <div class="insights-card">
            <h3>💡 Аналитические выводы</h3>
            <div class="insights-list">
                <div class="insight-item">
                    <span class="insight-icon">📊</span>
                    <p><strong>Общая активность:</strong> Зафиксировано <?php echo $total_visits; ?> посещений достопримечательностей.</p>
                </div>
                <div class="insight-item">
                    <span class="insight-icon">🔥</span>
                    <p><strong>Самое популярное место:</strong> <?php echo !empty($popular_sites) ? h($popular_sites[0]['name']) : 'Нет данных'; ?> с <?php echo !empty($popular_sites) ? $popular_sites[0]['visit_count'] : 0; ?> посещениями.</p>
                </div>
                <div class="insight-item">
                    <span class="insight-icon">🌍</span>
                    <p><strong>Основные страны туристов:</strong> <?php echo !empty($countries_stats) ? h($countries_stats[0]['country']) : 'Нет данных'; ?> (<?php echo !empty($countries_stats) ? $countries_stats[0]['count'] : 0; ?> туристов)</p>
                </div>
                <div class="insight-item">
                    <span class="insight-icon">🆘</span>
                    <p><strong>Безопасность:</strong> <?php echo $active_sos; ?> активных SOS запросов требуют внимания спасательных служб.</p>
                </div>
                <div class="insight-item">
                    <span class="insight-icon">📈</span>
                    <p><strong>Рекомендация:</strong> Увеличить информационную поддержку для туристов из <?php 
                        if (!empty($countries_stats) && $countries_stats[0]['country'] !== 'Казахстан') {
                            echo h($countries_stats[0]['country']);
                        } else {
                            echo 'международных туристов';
                        }
                    ?> для дальнейшего роста турпотока.</p>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2024 Mangystau Quest AI - Панель аналитики Акимата Мангистау</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script>
        // График посещений
        const visitsCtx = document.getElementById('visitsChart').getContext('2d');
        new Chart(visitsCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($daily_visits, 'date')); ?>,
                datasets: [{
                    label: 'Посещений',
                    data: <?php echo json_encode(array_column($daily_visits, 'count')); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });

        // График популярных мест
        const popularCtx = document.getElementById('popularSitesChart').getContext('2d');
        new Chart(popularCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($popular_sites, 'name')); ?>,
                datasets: [{
                    label: 'Количество посещений',
                    data: <?php echo json_encode(array_column($popular_sites, 'visit_count')); ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });
    </script>
</body>
</html>