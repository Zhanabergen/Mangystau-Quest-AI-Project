// Инициализация карты
let map;
let markers = [];

function initMap() {
    // Центр Мангистау
    const center = [43.65, 51.15];
    
    map = L.map('map').setView(center, 8);
    
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a> &copy; CartoDB',
        subdomains: 'abcd',
        maxZoom: 19
    }).addTo(map);
    
    // Добавление маркеров
    if (typeof sitesData !== 'undefined') {
        sitesData.forEach(site => {
            const isVisited = visitedSites && visitedSites.includes(site.id);
            
            const marker = L.marker([site.latitude, site.longitude])
                .addTo(map)
                .bindPopup(`
                    <div class="map-popup">
                        <h4>${site.name}</h4>
                        <p>${site.description.substring(0, 100)}...</p>
                        ${isVisited ? '<span class="visited-badge">✅ Посещено</span>' : ''}
                        <button onclick="showRoute(${site.latitude}, ${site.longitude}, '${site.name}')">🧭 Маршрут</button>
                    </div>
                `);
            
            markers.push(marker);
        });
    }
}

// Построение маршрута
function showRoute(lat, lng, name) {
    const userConfirmed = confirm(`Построить маршрут до "${name}"?`);
    if (userConfirmed) {
        // Открываем навигацию в Google Maps
        const url = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
        window.open(url, '_blank');
    }
}

// Чекин в месте
function checkinSite(siteId) {
    fetch('api/quest-update.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=checkin&site_id=${siteId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showNotification(data.error, 'error');
        }
    })
    .catch(error => {
        showNotification('Ошибка при отметке посещения', 'error');
    });
}

// Обработка кликов по кнопкам чекина
document.querySelectorAll('.btn-checkin').forEach(btn => {
    btn.addEventListener('click', function() {
        const siteId = this.dataset.siteId;
        if (siteId) {
            checkinSite(siteId);
        }
    });
});

// Обработка кнопок маршрута
document.querySelectorAll('.btn-route').forEach(btn => {
    btn.addEventListener('click', function() {
        const lat = this.dataset.lat;
        const lng = this.dataset.lng;
        const name = this.dataset.name;
        showRoute(lat, lng, name);
    });
});

// Инициализация карты после загрузки страницы
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('map')) {
        initMap();
    }
});