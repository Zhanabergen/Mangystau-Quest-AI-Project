// Обновление прогресса пользователя
function updateUserProgress() {
    fetch('api/quest-update.php?action=get_stats')
        .then(response => response.json())
        .then(data => {
            if (data.visits_count !== undefined) {
                // Обновление UI
                const visitsElement = document.querySelector('.visits-count');
                const pointsElement = document.querySelector('.points-count');
                const levelElement = document.querySelector('.level-badge');
                
                if (visitsElement) visitsElement.textContent = data.visits_count;
                if (pointsElement) pointsElement.textContent = data.total_points;
                if (levelElement) levelElement.textContent = data.current_level;
                
                // Обновление прогресс-бара
                const progressFill = document.querySelector('.progress-fill');
                if (progressFill && data.next_level_points) {
                    const totalNeeded = data.current_level === 'Explorer' ? 50 : 
                                       (data.current_level === 'Adventurer' ? 100 : 200);
                    const progress = ((data.total_points % totalNeeded) / totalNeeded) * 100;
                    progressFill.style.width = `${progress}%`;
                }
            }
        })
        .catch(error => console.error('Error:', error));
}

// Анимация при получении достижения
function showAchievementUnlocked(achievementName) {
    const modal = document.createElement('div');
    modal.className = 'achievement-modal';
    modal.innerHTML = `
        <div class="achievement-modal-content">
            <div class="achievement-modal-icon">🏆</div>
            <h3>Новое достижение!</h3>
            <p>${achievementName}</p>
        </div>
    `;
    document.body.appendChild(modal);
    
    setTimeout(() => modal.classList.add('show'), 100);
    setTimeout(() => {
        modal.classList.remove('show');
        setTimeout(() => modal.remove(), 500);
    }, 3000);
}

// Обработка чекина с анимацией
function handleCheckin(siteId, siteName) {
    const formData = new FormData();
    formData.append('action', 'checkin');
    formData.append('site_id', siteId);
    
    fetch('api/quest-update.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`+${data.points_earned} баллов за посещение ${siteName}!`, 'success');
            updateUserProgress();
            
            if (data.achievements_unlocked && data.achievements_unlocked.length > 0) {
                data.achievements_unlocked.forEach(ach => showAchievementUnlocked(ach));
            }
        } else if (data.error) {
            showNotification(data.error, 'error');
        }
    })
    .catch(error => {
        showNotification('Ошибка при отметке посещения', 'error');
    });
}

// Автоматическое обновление прогресса при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('.quest-stats')) {
        updateUserProgress();
    }
});