// Timesheet JavaScript Functions

// Navigation functions
function goHome() {
    window.location.href = '../index.html';
}

// Initialize the timesheet page
document.addEventListener('DOMContentLoaded', function() {
    initializeDates();
    loadSavedData();
    setupAutoSave();
});

// Initialize dates for the current week
function initializeDates() {
    const today = new Date();
    const weekEnding = new Date(today);
    
    // Calculate the upcoming Sunday (week ending)
    const daysUntilSunday = 7 - today.getDay();
    if (daysUntilSunday !== 7) {
        weekEnding.setDate(today.getDate() + daysUntilSunday);
    }
    
    // Set week ending date
    document.getElementById('weekEnding').value = formatDate(weekEnding);
    
    // Set individual day dates
    const days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    
    days.forEach((day, index) => {
        const dayDate = new Date(weekEnding);
        dayDate.setDate(weekEnding.getDate() - (6 - index));
        
        const dateInput = document.querySelector(`input[data-day="${day}"]`);
        if (dateInput) {
            dateInput.value = formatDate(dayDate);
        }
    });
}

// Format date to YYYY-MM-DD
function formatDate(date) {
    return date.toISOString().split('T')[0];
}

// Calculate hours for a specific day
function calculateHours(day) {
    const startTime = document.getElementById(`${day}-start`).value;
    const endTime = document.getElementById(`${day}-end`).value;
    const breakMinutes = parseInt(document.getElementById(`${day}-break`).value) || 0;
    
    if (startTime && endTime) {
        const start = new Date(`1970-01-01T${startTime}:00`);
        const end = new Date(`1970-01-01T${endTime}:00`);
        
        if (end <= start) {
            // Handle case where end time is next day or invalid
            document.getElementById(`${day}-total`).textContent = '0.00';
            document.getElementById(`${day}-total`).classList.add('invalid');
            return;
        }
        
        // Calculate total minutes worked
        const totalMinutes = (end - start) / (1000 * 60) - breakMinutes;
        const hours = Math.max(0, totalMinutes / 60);
        
        // Update the display
        const totalCell = document.getElementById(`${day}-total`);
        totalCell.textContent = hours.toFixed(2);
        
        // Highlight overtime (more than 8 hours)
        if (hours > 8) {
            totalCell.classList.add('overtime');
        } else {
            totalCell.classList.remove('overtime');
        }
        
        totalCell.classList.remove('invalid');
    } else {
        document.getElementById(`${day}-total`).textContent = '0.00';
        document.getElementById(`${day}-total`).classList.remove('overtime', 'invalid');
    }
    
    // Recalculate weekly total
    calculateWeeklyTotal();
    
    // Auto-save
    autoSaveTimesheet();
}

// Calculate total weekly hours
function calculateWeeklyTotal() {
    const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    let weeklyTotal = 0;
    
    days.forEach(day => {
        const dailyHours = parseFloat(document.getElementById(`${day}-total`).textContent) || 0;
        weeklyTotal += dailyHours;
    });
    
    document.getElementById('weeklyTotal').textContent = weeklyTotal.toFixed(2);
    
    // Highlight if over 40 hours
    const weeklyTotalElement = document.getElementById('weeklyTotal');
    if (weeklyTotal > 40) {
        weeklyTotalElement.classList.add('overtime');
    } else {
        weeklyTotalElement.classList.remove('overtime');
    }
}

// Save timesheet data
function saveTimesheet() {
    const timesheetData = collectTimesheetData();
    
    if (validateTimesheet(timesheetData)) {
        // Save to localStorage
        localStorage.setItem('timesheetData', JSON.stringify(timesheetData));
        
        // Show success message
        showMessage('Timesheet saved successfully!', 'success');
        
        // Here you would also send to PHP backend
        // saveToServer(timesheetData);
    } else {
        showMessage('Please fill in all required fields correctly.', 'error');
    }
}

// Submit timesheet for approval
function submitTimesheet() {
    const timesheetData = collectTimesheetData();
    
    if (validateTimesheet(timesheetData)) {
        if (confirm('Are you sure you want to submit this timesheet for approval? You won\'t be able to edit it after submission.')) {
            // Mark as submitted
            timesheetData.status = 'submitted';
            timesheetData.submittedAt = new Date().toISOString();
            
            // Save to localStorage
            localStorage.setItem('timesheetData', JSON.stringify(timesheetData));
            
            // Show success message
            showMessage('Timesheet submitted for approval successfully!', 'success');
            
            // Here you would send to PHP backend
            // submitToServer(timesheetData);
            
            // Disable form after submission
            // disableForm();
        }
    } else {
        showMessage('Please fill in all required fields correctly before submitting.', 'error');
    }
}

// Collect all timesheet data
function collectTimesheetData() {
    const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    const data = {
        employeeName: document.getElementById('employeeName').value,
        employeeId: document.getElementById('employeeId').value,
        department: document.getElementById('department').value,
        weekEnding: document.getElementById('weekEnding').value,
        days: {},
        weeklyTotal: document.getElementById('weeklyTotal').textContent
    };
    
    days.forEach(day => {
        const dateInput = document.querySelector(`input[data-day="${day}"]`);
        const projectInput = document.querySelector(`#timesheetBody tr:nth-child(${days.indexOf(day) + 1}) .project-input`);
        const commentsInput = document.querySelector(`#timesheetBody tr:nth-child(${days.indexOf(day) + 1}) .comments-input`);
        
        data.days[day] = {
            date: dateInput ? dateInput.value : '',
            startTime: document.getElementById(`${day}-start`).value,
            endTime: document.getElementById(`${day}-end`).value,
            breakMinutes: document.getElementById(`${day}-break`).value,
            totalHours: document.getElementById(`${day}-total`).textContent,
            project: projectInput ? projectInput.value : '',
            comments: commentsInput ? commentsInput.value : ''
        };
    });
    
    return data;
}

// Validate timesheet data
function validateTimesheet(data) {
    let isValid = true;
    
    // Check required employee info
    if (!data.employeeName || !data.employeeId || !data.department || !data.weekEnding) {
        isValid = false;
    }
    
    // Check if at least one day has working hours
    let hasWorkingDays = false;
    Object.values(data.days).forEach(day => {
        if (day.startTime && day.endTime) {
            hasWorkingDays = true;
        }
    });
    
    if (!hasWorkingDays) {
        isValid = false;
    }
    
    return isValid;
}

// Clear all timesheet data
function clearTimesheet() {
    if (confirm('Are you sure you want to clear all timesheet data? This action cannot be undone.')) {
        // Clear employee info
        document.getElementById('employeeName').value = '';
        document.getElementById('employeeId').value = '';
        document.getElementById('department').value = '';
        
        // Clear all time entries
        const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        days.forEach(day => {
            document.getElementById(`${day}-start`).value = '';
            document.getElementById(`${day}-end`).value = '';
            document.getElementById(`${day}-break`).value = '60';
            document.getElementById(`${day}-total`).textContent = '0.00';
        });
        
        // Clear project and comments
        document.querySelectorAll('.project-input, .comments-input').forEach(input => {
            input.value = '';
        });
        
        // Reset weekly total
        document.getElementById('weeklyTotal').textContent = '0.00';
        
        // Clear localStorage
        localStorage.removeItem('timesheetData');
        
        showMessage('Timesheet cleared successfully!', 'success');
    }
}

// Auto-save functionality
function setupAutoSave() {
    // Auto-save every 30 seconds
    setInterval(autoSaveTimesheet, 30000);
    
    // Auto-save on input changes
    document.querySelectorAll('input, select').forEach(element => {
        element.addEventListener('change', autoSaveTimesheet);
    });
}

function autoSaveTimesheet() {
    const timesheetData = collectTimesheetData();
    timesheetData.lastSaved = new Date().toISOString();
    localStorage.setItem('timesheetDraft', JSON.stringify(timesheetData));
}

// Load saved data
function loadSavedData() {
    const savedData = localStorage.getItem('timesheetDraft');
    if (savedData) {
        const data = JSON.parse(savedData);
        
        // Load employee info
        if (data.employeeName) document.getElementById('employeeName').value = data.employeeName;
        if (data.employeeId) document.getElementById('employeeId').value = data.employeeId;
        if (data.department) document.getElementById('department').value = data.department;
        if (data.weekEnding) document.getElementById('weekEnding').value = data.weekEnding;
        
        // Load time entries
        const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        days.forEach(day => {
            if (data.days && data.days[day]) {
                const dayData = data.days[day];
                
                if (dayData.startTime) document.getElementById(`${day}-start`).value = dayData.startTime;
                if (dayData.endTime) document.getElementById(`${day}-end`).value = dayData.endTime;
                if (dayData.breakMinutes) document.getElementById(`${day}-break`).value = dayData.breakMinutes;
                
                // Recalculate hours
                calculateHours(day);
                
                // Load project and comments
                const projectInput = document.querySelector(`#timesheetBody tr:nth-child(${days.indexOf(day) + 1}) .project-input`);
                const commentsInput = document.querySelector(`#timesheetBody tr:nth-child(${days.indexOf(day) + 1}) .comments-input`);
                
                if (projectInput && dayData.project) projectInput.value = dayData.project;
                if (commentsInput && dayData.comments) commentsInput.value = dayData.comments;
            }
        });
        
        showMessage('Previous draft loaded successfully!', 'info');
    }
}

// Show message to user
function showMessage(message, type = 'info') {
    // Create message element
    const messageDiv = document.createElement('div');
    messageDiv.className = `message message-${type}`;
    messageDiv.textContent = message;
    
    // Style the message
    Object.assign(messageDiv.style, {
        position: 'fixed',
        top: '20px',
        right: '20px',
        padding: '15px 20px',
        borderRadius: '8px',
        color: 'white',
        fontWeight: '600',
        zIndex: '1000',
        opacity: '0',
        transform: 'translateY(-20px)',
        transition: 'all 0.3s ease'
    });
    
    // Set background color based on type
    switch (type) {
        case 'success':
            messageDiv.style.backgroundColor = '#27ae60';
            break;
        case 'error':
            messageDiv.style.backgroundColor = '#e74c3c';
            break;
        case 'info':
            messageDiv.style.backgroundColor = '#3498db';
            break;
        default:
            messageDiv.style.backgroundColor = '#95a5a6';
    }
    
    // Add to page
    document.body.appendChild(messageDiv);
    
    // Animate in
    setTimeout(() => {
        messageDiv.style.opacity = '1';
        messageDiv.style.transform = 'translateY(0)';
    }, 100);
    
    // Remove after 5 seconds
    setTimeout(() => {
        messageDiv.style.opacity = '0';
        messageDiv.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.parentNode.removeChild(messageDiv);
            }
        }, 300);
    }, 5000);
}

// Keyboard shortcuts
document.addEventListener('keydown', function(event) {
    if (event.ctrlKey) {
        switch(event.key) {
            case 's':
                event.preventDefault();
                saveTimesheet();
                break;
            case 'Enter':
                event.preventDefault();
                submitTimesheet();
                break;
        }
    }
    
    if (event.key === 'Escape') {
        goHome();
    }
});