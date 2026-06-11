<?php
require_once 'api/config.php';

if (!isAuthenticated()) {
    redirect('login.html');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Обработка отправки SOS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_sos'])) {
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;
    $location_desc = $_POST['location_description'] ?? '';
    $message = $_POST['message'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO sos_requests (user_id, latitude, longitude, location_description, message, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("iddss", $user_id, $latitude, $longitude, $location_desc, $message);
    
    if ($stmt->execute()) {
        // Логирование
        $log = $conn->prepare("INSERT INTO analytics (event_type, user_id, event_data) VALUES ('sos_sent', ?, ?)");
        $event_data = json_encode(['latitude' => $latitude, 'longitude' => $longitude]);
        $log->bind_param("is", $user_id, $event_data);
        $log->execute();
        
        $_SESSION['sos_success'] = "SOS сигнал отправлен! Спасатели уведомлены. Оставайтесь на месте и ждите помощи.";
    } else {
        $_SESSION['sos_error'] = "Ошибка при отправке SOS. Пожалуйста, позвоните по номеру 112.";
    }
    
    header("Location: sos.php");
    exit;
}

// Получение истории SOS пользователя
$user_sos_history = $conn->query("SELECT * FROM sos_requests WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOS Безопасность - Mangystau Quest</title>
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
                <a href="partners.php">Скидки</a>
                <a href="dashboard.php">Мой профиль</a>
                <a href="logout.php">Выйти</a>
            </div>
            <button class="mobile-menu-btn">☰</button>
        </div>
    </nav>

    <main>
        <div class="sos-header">
            <h1>🆘 SOS Безопасность</h1>
            <p>В экстренной ситуации нажмите кнопку SOS. Спасательные службы будут немедленно уведомлены.</p>
        </div>

        <?php if (isset($_SESSION['sos_success'])): ?>
            <div class="alert-success" style="background: #d1fae5; color: #065f46;">
                🚨 <?php echo $_SESSION['sos_success']; unset($_SESSION['sos_success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['sos_error'])): ?>
            <div class="alert-error">⚠️ <?php echo $_SESSION['sos_error']; unset($_SESSION['sos_error']); ?></div>
        <?php endif; ?>

        <!-- SOS кнопка -->
        <div class="sos-button-container">
            <button id="sosMainButton" class="sos-main-button">
                <span class="sos-icon">🆘</span>
                <span class="sos-text">SOS</span>
            </button>
            <p class="sos-warning">Используйте только в экстренных ситуациях!</p>
        </div>

        <!-- Форма SOS (скрыта по умолчанию) -->
        <div id="sosForm" class="sos-form-container" style="display: none;">
            <div class="sos-form-card">
                <h2>🆘 Отправка сигнала SOS</h2>
                <p class="sos-form-warning">⚠️ ВНИМАНИЕ: Отправка ложного SOS сигнала преследуется по закону!</p>
                
                <form method="POST" id="sosFormElement">
                    <div class="form-group">
                        <label for="location_description">Опишите ваше местоположение</label>
                        <input type="text" id="location_description" name="location_description" placeholder="Например: ущелье Бозжыра, рядом с белыми скалами" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Дополнительная информация (что случилось?)</label>
                        <textarea id="message" name="message" rows="4" placeholder="Опишите ситуацию: нужна медицинская помощь, закончилась вода, поломка автомобиля и т.д." required></textarea>
                    </div>
                    
                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">
                    <input type="hidden" name="send_sos" value="1">
                    
                    <div class="sos-form-buttons">
                        <button type="submit" class="btn-sos-confirm">Отправить SOS сигнал</button>
                        <button type="button" class="btn-sos-cancel" id="cancelSos">Отмена</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Контакты экстренных служб -->
        <div class="emergency-contacts">
            <h2>📞 Экстренные контакты</h2>
            <div class="contacts-grid">
                <div class="contact-card">
                    <span class="contact-icon">🚑</span>
                    <div>
                        <strong>Скорая помощь</strong>
                        <p>103</p>
                    </div>
                </div>
                <div class="contact-card">
                    <span class="contact-icon">🚓</span>
                    <div>
                        <strong>Полиция</strong>
                        <p>102</p>
                    </div>
                </div>
                <div class="contact-card">
                    <span class="contact-icon">🔥</span>
                    <div>
                        <strong>Пожарная служба</strong>
                        <p>101</p>
                    </div>
                </div>
                <div class="contact-card">
                    <span class="contact-icon">🆘</span>
                    <div>
                        <strong>Единый номер</strong>
                        <p>112</p>
                    </div>
                </div>
                <div class="contact-card">
                    <span class="contact-icon">🏔️</span>
                    <div>
                        <strong>МЧС Мангистау</strong>
                        <p>+7 (7292) 50-00-01</p>
                    </div>
                </div>
                <div class="contact-card">
                    <span class="contact-icon">🏥</span>
                    <div>
                        <strong>Туристическая полиция</strong>
                        <p>+7 (7292) 33-33-33</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Правила безопасности -->
        <div class="safety-rules">
            <h2>🛡️ Правила безопасности в Мангистау</h2>
            <div class="rules-list">
                <div class="rule-item">✅ Всегда сообщайте близким ваш маршрут и время возвращения</div>
                <div class="rule-item">✅ Берите с собой минимум 4 литра воды на человека в день</div>
                <div class="rule-item">✅ Заряжайте телефон и берите пауэрбанк</div>
                <div class="rule-item">✅ Изучите маршрут заранее и скачайте офлайн-карты</div>
                <div class="rule-item">✅ Не путешествуйте в одиночку по отдаленным местам</div>
                <div class="rule-item">✅ Имейте при себе аптечку первой помощи</div>
                <div class="rule-item">✅ Следите за прогнозом погоды</div>
                <div class="rule-item">✅ В пустыне надевайте светлую одежду из натуральных тканей</div>
            </div>
        </div>

        <!-- История SOS (для пользователя) -->
        <?php if (!empty($user_sos_history)): ?>
        <div class="sos-history">
            <h2>📋 История ваших SOS запросов</h2>
            <div class="history-list">
                <?php foreach ($user_sos_history as $sos): ?>
                    <div class="history-item">
                        <div class="history-date"><?php echo date('d.m.Y H:i', strtotime($sos['created_at'])); ?></div>
                        <div class="history-status <?php echo $sos['status']; ?>">
                            <?php echo $sos['status'] === 'active' ? '🟡 Активен' : '✅ Решен'; ?>
                        </div>
                        <div class="history-location">📍 <?php echo h($sos['location_description']); ?></div>
                        <div class="history-message">📝 <?php echo h(substr($sos['message'], 0, 100)); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2024 Mangystau Quest AI. Все права защищены.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script>
        const sosButton = document.getElementById('sosMainButton');
        const sosForm = document.getElementById('sosForm');
        const cancelSos = document.getElementById('cancelSos');
        
        sosButton.addEventListener('click', () => {
            sosForm.style.display = 'flex';
            // Запрос геолокации
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    document.getElementById('latitude').value = position.coords.latitude;
                    document.getElementById('longitude').value = position.coords.longitude;
                });
            }
        });
        
        cancelSos.addEventListener('click', () => {
            sosForm.style.display = 'none';
        });
    </script>
</body>
</html>