-- Создание базы данных
CREATE DATABASE IF NOT EXISTS mangystau_quest;
USE mangystau_quest;

-- Таблица пользователей (расширенная)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    country VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    avatar VARCHAR(255) DEFAULT '/assets/default-avatar.png',
    total_points INT DEFAULT 0,
    level VARCHAR(50) DEFAULT 'Новичок',
    level_progress INT DEFAULT 0,
    registration_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME,
    is_admin BOOLEAN DEFAULT FALSE,
    preferences JSON,
    emergency_contact VARCHAR(20),
    emergency_name VARCHAR(100)
);

-- Таблица достопримечательностей (расширенная)
CREATE TABLE tourist_sites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    name_kz VARCHAR(100),
    short_description VARCHAR(200),
    full_description TEXT,
    history TEXT,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    image_url VARCHAR(255),
    gallery_images JSON,
    best_photo_time VARCHAR(100),
    photo_tips TEXT,
    best_season VARCHAR(100),
    difficulty ENUM('Легкая', 'Средняя', 'Сложная') DEFAULT 'Средняя',
    duration_hours INT DEFAULT 2,
    entrance_fee INT DEFAULT 0,
    opening_hours VARCHAR(100),
    contact_phone VARCHAR(20),
    popularity_score INT DEFAULT 0,
    rating DECIMAL(2,1) DEFAULT 0,
    reviews_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Таблица отзывов
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    site_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    photos JSON,
    visit_date DATE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (site_id) REFERENCES tourist_sites(id) ON DELETE CASCADE
);

-- Таблица посещений
CREATE TABLE visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    site_id INT NOT NULL,
    visit_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    points_earned INT DEFAULT 10,
    checkin_time TIME,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (site_id) REFERENCES tourist_sites(id) ON DELETE CASCADE
);

-- Таблица достижений
CREATE TABLE achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    achievement_type VARCHAR(50) NOT NULL,
    achievement_name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(10),
    points_required INT,
    unlocked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Таблица SOS запросов
CREATE TABLE sos_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    location_description TEXT,
    message TEXT,
    sos_type ENUM('medical', 'car', 'lost', 'weather', 'other') DEFAULT 'other',
    status ENUM('active', 'resolved', 'cancelled') DEFAULT 'active',
    resolved_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Таблица партнеров
CREATE TABLE partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    logo_url VARCHAR(255),
    description TEXT,
    address TEXT,
    phone VARCHAR(20),
    website VARCHAR(255),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    rating DECIMAL(2,1) DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE
);

-- Таблица скидок
CREATE TABLE discounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partner_id INT NOT NULL,
    discount_percent INT NOT NULL,
    points_required INT NOT NULL,
    description TEXT,
    promo_code VARCHAR(50),
    valid_from DATE,
    valid_until DATE,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE CASCADE
);

-- Таблица маршрутов
CREATE TABLE routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    name_kz VARCHAR(100),
    description TEXT,
    duration_days INT,
    difficulty ENUM('Легкий', 'Средний', 'Сложный') DEFAULT 'Средний',
    total_distance_km DECIMAL(8,2),
    cover_image VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Таблица связи маршрутов и мест
CREATE TABLE route_sites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    route_id INT NOT NULL,
    site_id INT NOT NULL,
    day_number INT,
    order_number INT,
    stay_hours INT DEFAULT 2,
    notes TEXT,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE,
    FOREIGN KEY (site_id) REFERENCES tourist_sites(id) ON DELETE CASCADE
);

-- Таблица уведомлений
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200),
    message TEXT,
    type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Таблица аналитики
CREATE TABLE analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    user_id INT,
    event_data JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Вставка достопримечательностей
INSERT INTO tourist_sites (name, name_kz, short_description, full_description, history, latitude, longitude, best_photo_time, photo_tips, best_season, difficulty, duration_hours, rating, popularity_score) VALUES
('Бозжыра', 'Бозжыра', 'Уникальный каньон с белыми скалами мелового периода', 'Бозжыра - одно из самых впечатляющих мест Мангистау. Белые скалы, образовавшиеся миллионы лет назад, создают инопланетный ландшафт. Каньон протянулся на несколько километров, а высота скал достигает 150 метров.', 'Миллионы лет назад здесь было дно древнего океана Тетис. В меловых отложениях до сих пор находят окаменелости морских обитателей.', 44.5333, 52.0167, 'Рассвет (5:30-6:30) и закат (18:00-19:00)', 'Используйте широкоугольный объектив. Лучший свет - первые часы после восхода. Для панорам используйте штатив.', 'Май-Октябрь', 'Средняя', 3, 4.9, 245),
('Бекет-Ата', 'Бекет-Ата', 'Подземная мечеть XVIII века, духовный центр Мангистау', 'Уникальный памятник архитектуры, высеченный в скале. Мечеть состоит из нескольких залов, включая молельный зал с куполом. Акустика внутри создает особую атмосферу.', 'Построена учеником знаменитого суфия Бекет-Ата в XVIII веке. Место паломничества верующих со всего Казахстана и соседних стран.', 43.3500, 54.0833, 'Полдень (12:00-14:00)', 'Для съемки интерьеров используйте штатив. Естественный свет из купола создает мистическую атмосферу.', 'Апрель-Октябрь', 'Легкая', 2, 4.8, 189),
('Шакпак-Ата', 'Шакпақ-Ата', 'Древний некрополь и подземная мечеть IX-X века', 'Архитектурный комплекс включает подземную мечеть, кельи для медитаций и древние захоронения. Скала испещрена высеченными комнатами и коридорами.', 'Назван в честь суфийского проповедника Шакпак-Ата. Археологи находят здесь артефакты, которым более 1000 лет.', 44.0167, 52.0000, 'Закат (18:00-19:30)', 'Красивые тени на каменных стенах в вечернее время. Игра света и тени создает драматичные кадры.', 'Май-Сентябрь', 'Средняя', 2, 4.7, 156),
('Каспийское побережье', 'Каспий теңізі', 'Песчаные пляжи и лазурная вода Каспийского моря', 'Побережье Каспия в Мангистау славится чистой водой и живописными пляжами. Здесь можно купаться, загорать, рыбачить и заниматься водными видами спорта.', 'Каспий - крупнейший замкнутый водоем на Земле. В этих местах сохранилась уникальная экосистема с редкими видами рыб и птиц.', 43.6500, 51.1500, 'Рассвет и закат', 'Панорамные снимки с использованием поляризационного фильтра для убирания бликов с воды.', 'Июнь-Сентябрь', 'Легкая', 4, 4.6, 210);

-- Вставка маршрутов
INSERT INTO routes (name, name_kz, description, duration_days, difficulty, total_distance_km) VALUES
('Духовное наследие', 'Рухани мұра', 'Путешествие по подземным мечетям и святым местам Мангистау', 3, 'Средний', 450),
('Природные сокровища', 'Табиғи қазыналар', 'Посещение каньонов, ущелий и уникальных ландшафтов', 4, 'Сложный', 580),
('Экспресс-тур', 'Экспресс-тур', 'Главные достопримечательности за 2 дня', 2, 'Легкий', 300);

-- Вставка партнеров
INSERT INTO partners (name, category, description, address, phone, rating) VALUES
('Grand Nur Plaza', 'Отель', 'Премиальный отель в центре Актау с видом на Каспийское море', '12 микрорайон, Актау', '+7 (7292) 50-00-01', 4.8),
('Caspian Riviera', 'Ресторан', 'Ресторан высокой кухни с видом на море', 'Набережная, Актау', '+7 (7292) 50-00-02', 4.7),
('Mangystau Tours', 'Туроператор', 'Организация экскурсий по всему Мангистау', 'Проспект Нурсултана Назарбаева, 123', '+7 (7292) 50-00-03', 4.9);

-- Вставка скидок
INSERT INTO discounts (partner_id, discount_percent, points_required, description, valid_until) VALUES
(1, 15, 100, 'Скидка 15% на проживание в номерах категории "Стандарт" и выше', '2025-12-31'),
(2, 20, 80, 'Скидка 20% на комплексные обеды и ужины', '2025-12-31'),
(3, 25, 150, 'Скидка 25% на индивидуальные туры длительностью от 3 дней', '2025-12-31');

-- Вставка достижений
INSERT INTO achievements (id, achievement_type, achievement_name, description, icon, points_required) VALUES
(1, 'Explorer', 'Исследователь', 'Посетите 3 достопримечательности', '🧭', 30),
(2, 'Adventurer', 'Искатель приключений', 'Посетите 7 достопримечательностей', '🗺️', 70),
(3, 'Legend', 'Легенда Мангистау', 'Посетите все достопримечательности', '👑', 200),
(4, 'Photographer', 'Мастер фотографии', 'Сделайте 50 фото в фото-точках', '📸', 50),
(5, 'Saver', 'Экономный турист', 'Используйте 3 скидки от партнеров', '💰', 60);