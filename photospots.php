<?php
require_once 'api/config.php';
$conn = getDBConnection();

$sites = $conn->query("SELECT id, name, best_photo_time, photo_tips, description, latitude, longitude FROM tourist_sites")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Фото-точки Мангистау - Mangystau Quest</title>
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
                <a href="quest.php">Quest</a>
                <a href="photospots.php" class="active">Фото-точки</a>
                <a href="partners.php">Скидки</a>
                <?php if (isAuthenticated()): ?>
                    <a href="dashboard.php">Мой профиль</a>
                    <a href="logout.php">Выйти</a>
                <?php else: ?>
                    <a href="login.html">Войти</a>
                <?php endif; ?>
            </div>
            <button class="mobile-menu-btn">☰</button>
        </div>
    </nav>

    <main>
        <div class="photospots-header">
            <h1>📸 Лучшие фото-точки Мангистау</h1>
            <p>Советы профессиональных фотографов для создания идеальных кадров</p>
        </div>

        <div class="photospots-grid">
            <?php foreach ($sites as $site): ?>
                <div class="photospot-card">
                    <div class="photospot-header">
                        <h2><?php echo h($site['name']); ?></h2>
                        <div class="photospot-rating">
                            ⭐⭐⭐⭐⭐
                        </div>
                    </div>
                    
                    <div class="photospot-info">
                        <div class="info-row">
                            <span class="info-icon">⏰</span>
                            <strong>Лучшее время:</strong>
                            <span><?php echo h($site['best_photo_time']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-icon">🌅</span>
                            <strong>Рассвет:</strong>
                            <span>Идеален для панорамных снимков</span>
                        </div>
                        <div class="info-row">
                            <span class="info-icon">🌇</span>
                            <strong>Закат:</strong>
                            <span>Золотой час для портретов и пейзажей</span>
                        </div>
                    </div>
                    
                    <div class="photospot-tips">
                        <h3>💡 Советы для съемки:</h3>
                        <p><?php echo h($site['photo_tips']); ?></p>
                    </div>
                    
                    <div class="photospot-equipment">
                        <h3>📷 Рекомендуемое оборудование:</h3>
                        <div class="equipment-tags">
                            <span class="tag">Широкоугольный объектив</span>
                            <span class="tag">Поляризационный фильтр</span>
                            <span class="tag">Штатив</span>
                            <span class="tag">Защита от пыли</span>
                        </div>
                    </div>
                    
                    <div class="photospot-coords">
                        <small>📍 Координаты: <?php echo $site['latitude']; ?>, <?php echo $site['longitude']; ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Общие советы -->
        <div class="general-photo-tips">
            <h2>📷 Общие советы для фото в Мангистау</h2>
            <div class="tips-list">
                <div class="tip-item">
                    <span class="tip-number">1</span>
                    <div>
                        <h3>Золотой час</h3>
                        <p>Снимайте за час до заката и через час после рассвета. Свет в это время наиболее мягкий и теплый.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <span class="tip-number">2</span>
                    <div>
                        <h3>Защита техники</h3>
                        <p>Используйте защитные чехлы от пыли и песка. В пустыне песок может повредить механику объектива.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <span class="tip-number">3</span>
                    <div>
                        <h3>Композиция</h3>
                        <p>Используйте правило третей. Включайте в кадр людей для масштаба.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <span class="tip-number">4</span>
                    <div>
                        <h3>RAW формат</h3>
                        <p>Снимайте в RAW для лучшей обработки. Контрастные сцены требуют широкого динамического диапазона.</p>
                    </div>
                </div>
                <div class="tip-item">
                    <span class="tip-number">5</span>
                    <div>
                        <h3>Дрон</h3>
                        <p>При наличии дрона - обязательно берите! Вид с высоты открывает невероятные перспективы.</p>
                    </div>
                </div>
            </div>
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