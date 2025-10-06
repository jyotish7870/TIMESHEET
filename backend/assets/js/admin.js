// Admin Dashboard JavaScript Functions

// Navigation functions
function goHome() {
    window.location.href = '../index.html';
}

function logout() {
    window.location.href = 'logout.php';
}

// Dashboard navigation functions
function viewEmployees() {
    window.location.href = 'employees.php';
}

function viewTimesheets() {
    window.location.href = 'timesheets.php';
}

function generateReports() {
    window.location.href = 'reports.php';
}

function systemSettings() {
    window.location.href = 'settings.php';
}

// Load dashboard data
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardStats();
    loadRecentActivity();
});

// Load dashboard statistics
async function loadDashboardStats() {
    try {
        // Simulate API call - replace with actual PHP endpoint
        const stats = await fetchDashboardStats();
        
        document.getElementById('totalEmployees').textContent = stats.totalEmployees || '0';
        document.getElementById('activeTimesheets').textContent = stats.activeTimesheets || '0';
        document.getElementById('pendingApprovals').textContent = stats.pendingApprovals || '0';
        document.getElementById('totalHours').textContent = stats.totalHours || '0';
        
        // Animate numbers
        animateNumbers();
    } catch (error) {
        console.error('Error loading dashboard stats:', error);
        // Set default values on error
        setDefaultStats();
    }
}

// Simulate API call for dashboard stats
async function fetchDashboardStats() {
    // This would be replaced with actual PHP API call
    // For now, return mock data
    return new Promise(resolve => {
        setTimeout(() => {
            resolve({
                totalEmployees: 25,
                activeTimesheets: 18,
                pendingApprovals: 7,
                totalHours: 1840
            });
        }, 1000);
    });
}

// Set default stats if API fails
function setDefaultStats() {
    document.getElementById('totalEmployees').textContent = '25';
    document.getElementById('activeTimesheets').textContent = '18';
    document.getElementById('pendingApprovals').textContent = '7';
    document.getElementById('totalHours').textContent = '1840';
    animateNumbers();
}

// Animate number counting
function animateNumbers() {
    const numbers = document.querySelectorAll('.stat-number');
    
    numbers.forEach(number => {
        const target = parseInt(number.textContent);
        let current = 0;
        const increment = target / 50;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                number.textContent = target;
                clearInterval(timer);
            } else {
                number.textContent = Math.floor(current);
            }
        }, 30);
    });
}

// Load recent activity
async function loadRecentActivity() {
    try {
        const activities = await fetchRecentActivity();
        displayRecentActivity(activities);
    } catch (error) {
        console.error('Error loading recent activity:', error);
        // Keep default activities on error
    }
}

// Simulate API call for recent activity
async function fetchRecentActivity() {
    // This would be replaced with actual PHP API call
    return new Promise(resolve => {
        setTimeout(() => {
            resolve([
                {
                    time: '2 hours ago',
                    description: 'John Doe submitted timesheet for week ending 20/09/2025'
                },
                {
                    time: '4 hours ago',
                    description: 'Sarah Smith updated her timesheet'
                },
                {
                    time: '1 day ago',
                    description: 'New employee Mike Johnson was added to the system'
                },
                {
                    time: '2 days ago',
                    description: 'Weekly report generated for Mumbai Office'
                },
                {
                    time: '3 days ago',
                    description: 'Admin approved 15 pending timesheets'
                }
            ]);
        }, 800);
    });
}

// Display recent activity
function displayRecentActivity(activities) {
    const activityList = document.getElementById('activityList');
    
    if (activities && activities.length > 0) {
        activityList.innerHTML = '';
        
        activities.forEach(activity => {
            const activityItem = document.createElement('div');
            activityItem.className = 'activity-item';
            
            activityItem.innerHTML = `
                <span class="activity-time">${activity.time}</span>
                <span class="activity-desc">${activity.description}</span>
            `;
            
            activityList.appendChild(activityItem);
        });
    }
}

// Add keyboard shortcuts
document.addEventListener('keydown', function(event) {
    if (event.ctrlKey) {
        switch(event.key) {
            case '1':
                event.preventDefault();
                viewEmployees();
                break;
            case '2':
                event.preventDefault();
                viewTimesheets();
                break;
            case '3':
                event.preventDefault();
                generateReports();
                break;
            case '4':
                event.preventDefault();
                systemSettings();
                break;
        }
    }
    
    if (event.key === 'Escape') {
        goHome();
    }
});

// Refresh dashboard data every 5 minutes
setInterval(() => {
    loadDashboardStats();
    loadRecentActivity();
}, 300000); // 5 minutes

// Add hover effects to navigation cards
document.querySelectorAll('.nav-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-5px) scale(1.02)';
    });
    
    card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) scale(1)';
    });
});