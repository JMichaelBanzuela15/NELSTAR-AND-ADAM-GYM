class ProgressBar {
    constructor() {
        this.progressBar = document.querySelector('.progress-bar');
        this.circleProgressBar = document.querySelector('.circle-progress-bar');
        this.levelBadge = document.querySelector('.level-badge');
        this.progressText = document.querySelector('.progress-text');
        this.caloriesText = document.querySelector('.calories-text');
        this.dailyCaloriesText = document.querySelector('.daily-calories-text');
        this.congratsText = document.querySelector('.congrats-text');
        this.userId = document.body.dataset.userId;
        this.lastUpdateDate = null;
        this.updateProgress(); // Initial update
        this.setupEventListeners();
        
        // Check for day change every minute
        setInterval(() => this.checkDayChange(), 60000);
    }

    setupEventListeners() {
        // Update progress when approved exercises are loaded
        document.addEventListener('exercisesLoaded', () => {
            this.updateProgress();
        });
    }

    checkDayChange() {
        const currentDate = new Date().toLocaleDateString();
        if (this.lastUpdateDate && this.lastUpdateDate !== currentDate) {
            // Day has changed, reset daily calories
            fetch('reset_daily_calories.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `user_id=${this.userId}`
            })
            .then(() => {
                this.updateProgress();
            })
            .catch(error => console.error('Error resetting daily calories:', error));
        }
        this.lastUpdateDate = currentDate;
    }

    updateProgress() {
        // Get user ID from the session
        fetch('get_profile.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.profile) {
                    const userId = data.profile.id;
                    return fetch('update_progress.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `user_id=${userId}`
                    });
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update points progress bar
                    const percentage = (data.points / data.next_level_points) * 100;
                    this.progressBar.style.width = `${Math.min(percentage, 100)}%`;
                    
                    // Update text displays
                    this.levelBadge.textContent = data.current_level;
                    this.progressText.textContent = `${data.points}/${data.next_level_points} points`;
                    
                    // Handle calories display with fallback for undefined values
                    const todayCalories = data.today_calories_burned || 0;
                    const totalCalories = data.calories_burned || 0;
                    
                    this.dailyCaloriesText.textContent = `Today: ${todayCalories} calories`;
                    this.caloriesText.textContent = `Total calories burned: ${totalCalories}`;
                    
                    // Update level badge class
                    this.levelBadge.className = 'level-badge ' + data.current_level.toLowerCase();
                    
                    // Show congratulatory text if daily calories burned is 100 or more
                    if (todayCalories >= 100) {
                        this.congratsText.style.display = 'block';
                    } else {
                        this.congratsText.style.display = 'none';
                    }

                    // Store current date for day change detection
                    this.lastUpdateDate = new Date().toLocaleDateString();
                }
            })
            .catch(error => console.error('Error updating progress:', error));
    }
}

// Initialize progress bar when document loads
document.addEventListener('DOMContentLoaded', () => {
    new ProgressBar();
});
