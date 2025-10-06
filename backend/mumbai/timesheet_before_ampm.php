<?php
require_once '../api/session_security.php';
require_once '../api/config.php';

// Require employee authentication with timeout and security checks
SessionSecurity::requireEmployee();

// Validate session integrity
if (!SessionSecurity::validateSession()) {
    header('Location: login.php');
    exit();
}

$employee_name = $_SESSION['employee_name'] ?? 'Employee';
$employee_username = $_SESSION['employee_username'] ?? '';
$employee_id = $_SESSION['employee_id'] ?? 0;
$employee_location = $_SESSION['employee_location'] ?? 'Mumbai';

// Fetch employee work details from database
$employee_client_name = 'L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra';
$employee_project_name = 'CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)';
$employee_po_number = 'TBA';
$employee_role = 'SPI Lead';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT client_name, project_name, po_number, role FROM employees WHERE id = ? LIMIT 1');
    $stmt->execute([$employee_id]);
    $empWork = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($empWork && $empWork['client_name']) {
        $employee_client_name = $empWork['client_name'];
        $employee_project_name = $empWork['project_name'];
        $employee_po_number = $empWork['po_number'];
        $employee_role = $empWork['role'];
    }
} catch (Exception $e) {
    // Use defaults if query fails
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKETCHCOM - Progress Report & Timesheet</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: Arial, sans-serif; 
            background: #f5f5f5; 
            font-size: 12px;
            margin: 0;
            padding: 0;
            height: 100vh;
            overflow: hidden;
        }
        
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background: white; 
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* Fixed header sections */
        .header-section {
            flex-shrink: 0;
        }
        
        /* Header Section - Professional single color */
        .header {
            background: #4a6da7;
            color: #fff;
            padding: 15px 20px;
            text-align: center;
            font-weight: 600;
            font-size: 18px;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .report-header {
            background: #34495e;
            color: #fff;
            padding: 12px 20px;
            text-align: center;
            font-size: 14px;
            font-weight: 500;
            letter-spacing: 0.3px;
        }
        
        
        /* Project Info Section */
        .project-info-section {
            background: #f8f9fa;
            border: 1px solid #333;
        }
        
        .info-row {
            display: grid;
            grid-template-columns: 180px 120px 120px 120px 180px 180px;
            border-bottom: 1px solid #333;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            background: #34495e;
            color: white;
            border-right: 1px solid #333;
            padding: 6px 8px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .info-label.company-header {
            background: #4a6da7;
            color: white;
            text-align: center;
            font-weight: bold;
            padding: 8px;
        }
        
        .info-value[colspan="5"] {
            grid-column: span 5;
            background: white;
            color: black;
        }
        
        .info-value {
            background: white;
            color: black;
            background: white;
            border-right: 1px solid #333;
            padding: 6px 8px;
            font-size: 11px;
        }
        
        .info-label:last-child,
        .info-value:last-child {
            border-right: none;
        }
        
        /* Controls Section */
        .controls {
            padding: 15px;
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            flex-shrink: 0;
        }
        
        .control-row {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .control-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        label {
            font-weight: bold;
            font-size: 12px;
        }
        
        select, input {
            padding: 6px 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        .btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        /* Table Section */
        .table-container {
            flex: 1;
            overflow-y: auto;
            overflow-x: auto;
            border: 1px solid #dee2e6;
        }
        
        .timesheet-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        
        .timesheet-table thead {
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .timesheet-table th,
        .timesheet-table td {
            border: 1px solid #333;
            padding: 8px 6px;
            text-align: center;
            vertical-align: middle;
        }
        
        .timesheet-table th {
            background: #2c3e50;
            color: white;
            font-weight: bold;
            font-size: 10px;
            height: 35px;
            vertical-align: middle;
            text-align: center;
        }
        
        /* Column width adjustments */
        .timesheet-table th:nth-child(1), .timesheet-table td:nth-child(1) { width: 40px; } /* S.No */
        .timesheet-table th:nth-child(2), .timesheet-table td:nth-child(2) { width: 120px; } /* Day/Date */
        .timesheet-table th:nth-child(3), .timesheet-table td:nth-child(3) { width: 100px; } /* Location */
        .timesheet-table th:nth-child(4), .timesheet-table td:nth-child(4) { width: 150px; } /* Quantity Assigned - increased */
        .timesheet-table th:nth-child(5), .timesheet-table td:nth-child(5) { width: 150px; } /* Quantity Completed - increased */
        .timesheet-table th:nth-child(6), .timesheet-table td:nth-child(6) { width: 80px; } /* Start time */
        .timesheet-table th:nth-child(7), .timesheet-table td:nth-child(7) { width: 80px; } /* End Time */
        .timesheet-table th:nth-child(8), .timesheet-table td:nth-child(8) { width: 50px; } /* Hrs */
        .timesheet-table th:nth-child(9), .timesheet-table td:nth-child(9) { width: 180px; } /* Activity - reduced */
        .timesheet-table th:nth-child(10), .timesheet-table td:nth-child(10) { width: 120px; } /* Leave/Holiday */
        
        /* Inline editing styles */
        .editable-input {
            width: 100%;
            border: none;
            background: transparent;
            text-align: center;
            font-size: 11px;
            padding: 2px;
        }
        
        .editable-input:focus {
            background: #fff;
            border: 1px solid #007bff;
            outline: none;
        }
        
        .time-input {
            width: 80px;
            font-size: 12px;
            padding: 4px;
            border-radius: 3px;
            cursor: pointer;
        }
        
        .time-input:focus {
            background: #fff;
            border: 2px solid #007bff;
            box-shadow: 0 0 5px rgba(0,123,255,0.3);
        }
        
        /* Custom time picker styling */
        .time-container {
            position: relative;
            display: inline-block;
        }
        
        .time-display {
            background: #f8f9fa;
            border: 1px solid #ddd;
            padding: 4px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 11px;
            min-width: 70px;
            text-align: center;
        }
        
        .time-display:hover {
            background: #e9ecef;
            border-color: #007bff;
        }
        
        .time-display.filled {
            background: #fff;
            color: #333;
            font-weight: 500;
        }
        
        /* Multi-line text inputs */
        .editable-textarea {
            width: 100%;
            border: none;
            background: transparent;
            text-align: left;
            font-size: 11px;
            padding: 2px;
            resize: none;
            min-height: 40px;
            overflow-y: auto;
            word-wrap: break-word;
        }
        
        .editable-textarea:focus {
            background: #fff;
            border: 1px solid #007bff;
            outline: none;
        }
        
        .timesheet-table .sunday {
            background: #fff3cd !important;
        }
        
        .timesheet-table .leave-row {
            background: #fff3cd !important; /* Yellow background for leave */
        }
        
        .timesheet-table .holiday-row {
            background: #d1ecf1 !important; /* Light blue background for holiday */
        }
        
        .leave-holiday-select {
            width: 100%;
            padding: 4px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .leave-holiday-select:focus {
            border-color: #007bff;
            outline: none;
        }
        
        .timesheet-table .total-row {
            background: #e9ecef;
            font-weight: bold;
        }
        
        /* Action buttons */
        .action-buttons {
            text-align: right;
            padding: 15px;
            background: #f8f9fa;
            flex-shrink: 0;
        }
        
        /* Form Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 20px;
            border-radius: 8px;
            width: 500px;
            max-width: 90%;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        
        .logout-link {
            position: absolute;
            top: 18px;
            right: 20px;
            color: #fff;
            text-decoration: none;
            background: rgba(255,255,255,0.15);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            transition: background 0.3s ease;
        }
        .logout-link:hover { background: rgba(255,255,255,0.25); }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header header-section">
            SKETCHCOM Engineering & Design Pvt. Ltd.
            <a href="logout.php" class="logout-link">Logout (<?php echo htmlspecialchars($employee_name); ?>)</a>
        </div>
        
        <div class="report-header header-section">
            PROGRESS REPORT & TIMESHEET - Cutoff - <?php echo date('d F Y'); ?>
        </div>
        
        <!-- Project Info Section -->
        <div class="project-info-section header-section">
            <div class="info-row">
                <div class="info-label">Client Name : </div>
                <div class="info-value" colspan="5"><?php echo htmlspecialchars($employee_client_name); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Project Name: </div>
                <div class="info-value" colspan="5"><?php echo htmlspecialchars($employee_project_name); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">LTEH PO Number & Date : </div>
                <div class="info-value" colspan="5"><?php echo htmlspecialchars($employee_po_number); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Total Days : </div>
                <div class="info-value" id="totalDays">30</div>
                <div class="info-label">Holidays:</div>
                <div class="info-value" id="holidaysCount">4</div>
                <div class="info-label company-header">SKETCHCOM</div>
                <div class="info-label company-header">LTEH</div>
            </div>
            <div class="info-row">
                <div class="info-label">Consumed Mhrs : </div>
                <div class="info-value" id="consumedHrs">41</div>
                <div class="info-label">Month:</div>
                <div class="info-value" id="monthDisplay"></div>
                <div class="info-label">Approved By: Subhash Kumar</div>
                <div class="info-label">Approved By:</div>
            </div>
            <div class="info-row">
                <div class="info-label"></div>
                <div class="info-value"></div>
                <div class="info-label"></div>
                <div class="info-value"></div>
                <div class="info-label">Signature</div>
                <div class="info-label">Signature</div>
            </div>
        </div>
        
        <!-- Controls -->
        <div class="controls">
            <div class="control-row">
                <div class="control-group">
                    <label for="monthSelect">Month:</label>
                    <select id="monthSelect" onchange="loadTimesheet()">
                        <option value="01">January</option>
                        <option value="02">February</option>
                        <option value="03">March</option>
                        <option value="04">April</option>
                        <option value="05">May</option>
                        <option value="06">June</option>
                        <option value="07">July</option>
                        <option value="08">August</option>
                        <option value="09" selected>September</option>
                        <option value="10">October</option>
                        <option value="11">November</option>
                        <option value="12">December</option>
                    </select>
                </div>
                <div class="control-group">
                    <label for="yearSelect">Year:</label>
                    <select id="yearSelect" onchange="loadTimesheet()">
                         <option value="2028">2028</option>
                          <option value="2027">2027</option>
                        <option value="2026">2026</option>
                        <option value="2025" selected>2025</option>
                       
                    </select>
                </div>
                <div class="control-group">
                    <!-- PDF download moved to admin section -->
                </div>
                <div class="control-group">
                    <button class="btn btn-primary" onclick="submitTimesheet()" id="submitBtn">Submit</button>
                </div>
                <div class="control-group">
                    <span id="autoSaveStatus" style="color: #28a745; font-size: 12px; font-weight: bold;"></span>
                </div>
            </div>
        </div>
        
        <!-- Timesheet Table -->
        <div class="table-container">
            <table class="timesheet-table">
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Day / Date</th>
                        <th>Location</th>
                        <th>Quantity Assigned</th>
                        <th>Quantity Completed</th>
                        <th>Start time</th>
                        <th>End Time</th>
                        <th>Hrs</th>
                        <th>Activity</th>
                        <th>Leave/Holiday</th>
                    </tr>
                </thead>
                <tbody id="timesheetTableBody">
                    <!-- Table rows will be populated by JavaScript -->
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="7"><strong>Total Hrs</strong></td>
                        <td id="totalHours"><strong>0</strong></td>
                        <td></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <script>
        let currentMonth = '2025-09';
        let timesheetData = [];
        
        // Session timeout check
        let sessionTimeout;
        function resetSessionTimeout() {
            clearTimeout(sessionTimeout);
            // Auto logout after 30 minutes of inactivity
            sessionTimeout = setTimeout(() => {
                alert('Your session has expired for security reasons. Please login again.');
                window.location.href = 'login.php';
            }, 1800000); // 30 minutes
        }
        
        // Reset timeout on user activity
        document.addEventListener('click', resetSessionTimeout);
        document.addEventListener('keypress', resetSessionTimeout);
        document.addEventListener('mousemove', resetSessionTimeout);
        
        // Initialize session timeout
        resetSessionTimeout();
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Set current month and year
            document.getElementById('monthSelect').value = '09';
            document.getElementById('yearSelect').value = '2025';
            loadTimesheet();
        });
        
        // Load timesheet for selected month
        async function loadTimesheet() {
            const month = document.getElementById('monthSelect').value;
            const year = document.getElementById('yearSelect').value;
            currentMonth = `${year}-${month}`;
            
            try {
                const response = await fetch(`get_monthly_timesheet.php?month=${currentMonth}`);
                const data = await response.json();
                
                if (data.success) {
                    // Update month display in the header
                    const month = document.getElementById('monthSelect').value;
                    const year = document.getElementById('yearSelect').value;
                    const monthDate = new Date(year, parseInt(month) - 1);
                    const monthDisplay = monthDate.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
                    document.getElementById('monthDisplay').textContent = monthDisplay;
                    
                    // Ensure numeric fields are numbers, not strings and handle leave/holiday data
                    timesheetData = (data.entries || []).map(e => {
                        const entry = {
                            ...e,
                            hours_worked: Number.parseFloat(e.hours_worked) || 0,
                            leave_type: e.leave_type || ''
                        };
                        
                        // If it's a leave or holiday entry, clear all work-related fields
                        if (entry.leave_type === 'leave' || entry.leave_type === 'holiday') {
                            entry.location = '';
                            entry.quantity_assigned = '';
                            entry.quantity_completed = '';
                            entry.start_time = '';
                            entry.end_time = '';
                            entry.work_description = '';
                            entry.hours_worked = 0;
                        }
                        
                        return entry;
                    });
                    generateTimesheetTable();
                    updateSummary();
                } else {
                    console.error('Error loading timesheet:', data.error);
                    // Generate empty table even if there's an error
                    timesheetData = [];
                    generateTimesheetTable();
                }
            } catch (error) {
                console.error('Error loading timesheet:', error);
                // Generate empty table even if there's an error
                timesheetData = [];
                generateTimesheetTable();
            }
        }
        
        // Check if row should be frozen (after 6 PM on that day)
        function isRowFrozen(date) {
            const rowDate = new Date(date);
            const now = new Date();
            
            // If the date is in the past (not today), check if it's after 6 PM on that day
            if (rowDate.toDateString() === now.toDateString()) {
                // Today - check if current time is after 6 PM (18:00)
                return now.getHours() >= 18;
            } else if (rowDate < now) {
                // Past date - always frozen
                return true;
            }
            // Future date - not frozen
            return false;
        }
        
        // Convert 24-hour time to 12-hour format with AM/PM
        function formatTime12Hour(time24) {
            if (!time24) return '';
            const [hours, minutes] = time24.split(':');
            const hour = parseInt(hours);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            const hour12 = hour % 12 || 12;
            return `${hour12}:${minutes} ${ampm}`;
        }
        
        // Generate timesheet table with inline editing
        function generateTimesheetTable() {
            const tbody = document.getElementById('timesheetTableBody');
            const [year, month] = currentMonth.split('-');
            const daysInMonth = new Date(year, month, 0).getDate();
            
            let html = '';
            let totalHours = 0;
            
            for (let day = 1; day <= daysInMonth; day++) {
                const date = `${year}-${month.padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
                const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
                const entry = timesheetData.find(e => e.work_date === date);
                
                const isSunday = dayName === 'Sunday';
                const isWeekend = dayName === 'Saturday' || dayName === 'Sunday';
                const isFrozen = isRowFrozen(date);
                
                // Check if row has data (is filled)
                const hasData = entry && (entry.location || entry.quantity_assigned || entry.quantity_completed || 
                                         entry.start_time || entry.end_time || entry.work_description);
                const shouldFreeze = isFrozen && hasData;
                
                let hours = 0;
                if (entry && entry.start_time && entry.end_time && !entry.leave_type) {
                    const start = new Date(`${date}T${entry.start_time}`);
                    const end = new Date(`${date}T${entry.end_time}`);
                    // Calculate hours and subtract 1 hour as requested
                    hours = Math.max(0, ((end - start) / (1000 * 60 * 60)) - 1);
                    totalHours += hours;
                }
                
                const locationValue = entry ? (entry.leave_type ? '' : (entry.location || '')) : (isWeekend ? (dayName === 'Saturday' ? 'LTEH-Mumbai' : '') : 'LTEH-Mumbai');
                const quantityAssignedValue = entry ? (entry.leave_type ? '' : (entry.quantity_assigned || '')) : '';
                const quantityCompletedValue = entry ? (entry.leave_type ? '' : (entry.quantity_completed || '')) : '';
                const startTimeValue = entry ? (entry.leave_type ? '' : (entry.start_time || '')) : '';
                const endTimeValue = entry ? (entry.leave_type ? '' : (entry.end_time || '')) : '';
                const activityValue = entry ? (entry.leave_type ? '' : (entry.work_description || '')) : '';
                const leaveType = entry ? entry.leave_type || '' : ''; // 'leave', 'holiday', or ''
                
                html += `
                    <tr class="${leaveType === 'leave' ? 'leave-row' : (leaveType === 'holiday' ? 'holiday-row' : (isSunday ? 'sunday' : ''))}" data-date="${date}">
                        <td>${day}</td>
                        <td>${dayName}, ${new Date(date).toLocaleDateString('en-US', { month: 'long', day: '2-digit', year: 'numeric' })}</td>
                        <td>
                            <input type="text" class="editable-input" value="${locationValue}" 
                                   onchange="updateEntry('${date}', 'location', this.value)" 
                                   ${(isSunday || leaveType === 'leave' || leaveType === 'holiday') ? 'readonly style="background:#f8f9fa;"' : ''}>
                        </td>
                        <td>
                            <textarea class="editable-textarea" 
                                      onchange="updateEntry('${date}', 'quantity_assigned', this.value)"
                                      ${(isSunday || leaveType === 'leave' || leaveType === 'holiday') ? 'readonly style="background:#f8f9fa;"' : ''}>${quantityAssignedValue}</textarea>
                        </td>
                        <td>
                            <textarea class="editable-textarea" 
                                      onchange="updateEntry('${date}', 'quantity_completed', this.value)"
                                      ${(isSunday || leaveType === 'leave' || leaveType === 'holiday') ? 'readonly style="background:#f8f9fa;"' : ''}>${quantityCompletedValue}</textarea>
                        </td>
                        <td>
                            <input type="time" class="editable-input time-input" value="${startTimeValue}" 
                                   onchange="updateEntry('${date}', 'start_time', this.value); calculateHours('${date}')"
                                   onclick="this.showPicker && this.showPicker()" 
                                   title="Click to select start time (e.g., 09:00 AM)"
                                   placeholder="Start Time"
                                   ${(isSunday || leaveType === 'leave' || leaveType === 'holiday') ? 'readonly style="background:#f8f9fa;"' : ''}>
                        </td>
                        <td>
                            <input type="time" class="editable-input time-input" value="${endTimeValue}" 
                                   onchange="updateEntry('${date}', 'end_time', this.value); calculateHours('${date}')"
                                   onclick="this.showPicker && this.showPicker()" 
                                   title="Click to select end time (e.g., 06:00 PM)"
                                   placeholder="End Time"
                                   ${(isSunday || leaveType === 'leave' || leaveType === 'holiday') ? 'readonly style="background:#f8f9fa;"' : ''}>
                        </td>
                        <td id="hours-${date}">${(leaveType === 'leave' || leaveType === 'holiday') ? '0.00' : (hours > 0 ? hours.toFixed(2) : '0.00')}</td>
                        <td>
                            <textarea class="editable-textarea" 
                                      onchange="updateEntry('${date}', 'work_description', this.value)"
                                      ${(isSunday || leaveType === 'leave' || leaveType === 'holiday') ? 'readonly style="background:#f8f9fa;"' : ''}>${activityValue}</textarea>
                        </td>
                        <td>
                            <select class="leave-holiday-select" onchange="handleLeaveHoliday('${date}', this.value)" ${isSunday ? 'disabled' : ''}>
                                <option value="">None</option>
                                <option value="leave" ${leaveType === 'leave' ? 'selected' : ''}>Leave</option>
                                <option value="holiday" ${leaveType === 'holiday' ? 'selected' : ''}>Holiday</option>
                            </select>
                        </td>
                    </tr>
                `;
            }
            
            tbody.innerHTML = html;
            document.getElementById('totalHours').innerHTML = `<strong>${totalHours.toFixed(2)}</strong>`;
        }
        
        // Update entry data
        function updateEntry(date, field, value) {
            let entry = timesheetData.find(e => e.work_date === date);
            if (!entry) {
                entry = {
                    work_date: date,
                    location: 'LTEH-Mumbai',
                    quantity_assigned: '',
                    quantity_completed: '',
                    start_time: '',
                    end_time: '',
                    work_description: '',
                    hours_worked: 0,
                    leave_type: ''
                };
                timesheetData.push(entry);
            }
            entry[field] = value;
            
            // Auto-save after a short delay (debounced)
            clearTimeout(window.autoSaveTimeout);
            window.autoSaveTimeout = setTimeout(() => {
                saveTimesheetData();
            }, 1000); // Save 1 second after the last change
        }
        
        // Handle leave/holiday selection
        function handleLeaveHoliday(date, leaveType) {
            const row = document.querySelector(`tr[data-date="${date}"]`);
            const activityTextarea = row.querySelector('td:nth-child(9) textarea');
            const quantityAssignedTextarea = row.querySelector('td:nth-child(4) textarea');
            const quantityCompletedTextarea = row.querySelector('td:nth-child(5) textarea');
            const startTimeInput = row.querySelector('input[type="time"][onchange*="start_time"]');
            const endTimeInput = row.querySelector('input[type="time"][onchange*="end_time"]');
            const locationInput = row.querySelector('input[type="text"]');
            const hoursCell = row.querySelector(`td#hours-${date}`);
            
            // Remove existing leave/holiday classes
            row.classList.remove('leave-row', 'holiday-row');
            
            // Update entry data
            updateEntry(date, 'leave_type', leaveType);
            
            if (leaveType === 'leave') {
                row.classList.add('leave-row');
                
                // Clear ALL fields for leave
                activityTextarea.value = '';
                quantityAssignedTextarea.value = '';
                quantityCompletedTextarea.value = '';
                startTimeInput.value = '';
                endTimeInput.value = '';
                locationInput.value = '';
                hoursCell.textContent = '0.00';
                
                // Update database entries to blank
                updateEntry(date, 'work_description', '');
                updateEntry(date, 'quantity_assigned', '');
                updateEntry(date, 'quantity_completed', '');
                updateEntry(date, 'start_time', '');
                updateEntry(date, 'end_time', '');
                updateEntry(date, 'location', '');
                updateEntry(date, 'hours_worked', 0);
                
                // Disable inputs
                quantityAssignedTextarea.disabled = true;
                quantityCompletedTextarea.disabled = true;
                startTimeInput.disabled = true;
                endTimeInput.disabled = true;
                locationInput.disabled = true;
                activityTextarea.disabled = true;
                
                // Add visual styling for disabled state
                quantityAssignedTextarea.style.backgroundColor = '#f8f9fa';
                quantityCompletedTextarea.style.backgroundColor = '#f8f9fa';
                startTimeInput.style.backgroundColor = '#f8f9fa';
                endTimeInput.style.backgroundColor = '#f8f9fa';
                locationInput.style.backgroundColor = '#f8f9fa';
                activityTextarea.style.backgroundColor = '#f8f9fa';
                
            } else if (leaveType === 'holiday') {
                row.classList.add('holiday-row');
                
                // Clear ALL fields for holiday
                activityTextarea.value = '';
                quantityAssignedTextarea.value = '';
                quantityCompletedTextarea.value = '';
                startTimeInput.value = '';
                endTimeInput.value = '';
                locationInput.value = '';
                hoursCell.textContent = '0.00';
                
                // Update database entries to blank
                updateEntry(date, 'work_description', '');
                updateEntry(date, 'quantity_assigned', '');
                updateEntry(date, 'quantity_completed', '');
                updateEntry(date, 'start_time', '');
                updateEntry(date, 'end_time', '');
                updateEntry(date, 'location', '');
                updateEntry(date, 'hours_worked', 0);
                
                // Disable inputs
                quantityAssignedTextarea.disabled = true;
                quantityCompletedTextarea.disabled = true;
                startTimeInput.disabled = true;
                endTimeInput.disabled = true;
                locationInput.disabled = true;
                activityTextarea.disabled = true;
                
                // Add visual styling for disabled state
                quantityAssignedTextarea.style.backgroundColor = '#f8f9fa';
                quantityCompletedTextarea.style.backgroundColor = '#f8f9fa';
                startTimeInput.style.backgroundColor = '#f8f9fa';
                endTimeInput.style.backgroundColor = '#f8f9fa';
                locationInput.style.backgroundColor = '#f8f9fa';
                activityTextarea.style.backgroundColor = '#f8f9fa';
                
            } else {
                // Re-enable all inputs when None is selected
                quantityAssignedTextarea.disabled = false;
                quantityCompletedTextarea.disabled = false;
                startTimeInput.disabled = false;
                endTimeInput.disabled = false;
                locationInput.disabled = false;
                activityTextarea.disabled = false;
                
                // Remove disabled styling
                quantityAssignedTextarea.style.backgroundColor = '';
                quantityCompletedTextarea.style.backgroundColor = '';
                startTimeInput.style.backgroundColor = '';
                endTimeInput.style.backgroundColor = '';
                locationInput.style.backgroundColor = '';
                activityTextarea.style.backgroundColor = '';
                
                // Reset location to default for weekdays
                const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
                const isWeekend = dayName === 'Saturday' || dayName === 'Sunday';
                if (!isWeekend) {
                    locationInput.value = 'LTEH-Mumbai';
                    updateEntry(date, 'location', 'LTEH-Mumbai');
                }
            }
            
            // Recalculate total hours
            updateTotalHours();
            
            // Save to database immediately
            saveTimesheetData();
        }
        
        // Save timesheet data to database
        async function saveTimesheetData() {
            try {
                const response = await fetch('save_timesheet.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        month: currentMonth,
                        entries: timesheetData
                    })
                });
                
                const result = await response.json();
                if (!result.success) {
                    console.error('Failed to save timesheet data:', result.message);
                }
            } catch (error) {
                console.error('Error saving timesheet data:', error);
            }
        }
        
        // Convert 24-hour time to 12-hour format with AM/PM
        function formatTime12Hour(time24) {
            if (!time24) return '';
            
            const [hours, minutes] = time24.split(':');
            const hour12 = parseInt(hours) % 12 || 12;
            const ampm = parseInt(hours) >= 12 ? 'PM' : 'AM';
            
            return `${hour12}:${minutes} ${ampm}`;
        }
        
        // Convert 12-hour time to 24-hour format
        function formatTime24Hour(time12) {
            if (!time12) return '';
            
            const [time, period] = time12.split(' ');
            const [hours, minutes] = time.split(':');
            let hour24 = parseInt(hours);
            
            if (period === 'PM' && hour24 !== 12) hour24 += 12;
            if (period === 'AM' && hour24 === 12) hour24 = 0;
            
            return `${hour24.toString().padStart(2, '0')}:${minutes}`;
        }
        
        // Auto-save entry to database
        async function autoSaveEntry(date) {
            const entry = timesheetData.find(e => e.work_date === date);
            if (!entry) return;
            
            // Show saving status
            const statusElement = document.getElementById('autoSaveStatus');
            statusElement.textContent = 'Saving...';
            statusElement.style.color = '#ffc107';
            
            try {
                const response = await fetch('save_timesheet_entry.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        date: entry.work_date,
                        location: entry.location || 'LTEH-Mumbai',
                        quantity_assigned: entry.quantity_assigned || '',
                        quantity_completed: entry.quantity_completed || '',
                        start_time: entry.start_time || '',
                        end_time: entry.end_time || '',
                        activity: entry.work_description || ''
                    })
                });
                
                const result = await response.json();
                if (result.success) {
                    statusElement.textContent = '✓ Auto-saved';
                    statusElement.style.color = '#28a745';
                    // Clear status after 2 seconds
                    setTimeout(() => {
                        statusElement.textContent = '';
                    }, 2000);
                    
                    // Reload timesheet data to show what was actually saved
                    await loadTimesheet();
                } else {
                    // Check for session expiry
                    if (response.status === 401 || result.error?.includes('Session') || result.error?.includes('Unauthorized')) {
                        alert('Your session has expired. Please login again.');
                        window.location.href = 'login.php';
                        return;
                    }
                    
                    statusElement.textContent = '✗ Save failed: ' + (result.error || 'Unknown error');
                    statusElement.style.color = '#dc3545';
                    console.error('Error saving entry:', result.error);
                    
                    // Show user-friendly message for common errors
                    if (result.error && result.error.includes('time')) {
                        alert('Time validation error: Please ensure times are in correct format and end time is after start time.');
                    }
                }
            } catch (error) {
                statusElement.textContent = '✗ Network error - will retry';
                statusElement.style.color = '#dc3545';
                console.error('Error saving entry:', error);
                
                // Auto-retry after 3 seconds
                setTimeout(() => {
                    statusElement.textContent = 'Retrying...';
                    statusElement.style.color = '#ffc107';
                    autoSaveEntry(date);
                }, 3000);
            }
        }
        
        // Calculate hours for a specific date (subtract 1 hour as requested)
        function calculateHours(date) {
            const entry = timesheetData.find(e => e.work_date === date);
            const hoursCell = document.getElementById(`hours-${date}`);
            
            // If it's a leave or holiday, set hours to 0
            if (entry && (entry.leave_type === 'leave' || entry.leave_type === 'holiday')) {
                entry.hours_worked = 0;
                hoursCell.textContent = '0.00';
                updateTotalHours();
                return;
            }
            
            // Calculate hours normally for non-leave/holiday entries
            if (entry && entry.start_time && entry.end_time) {
                const start = new Date(`${date}T${entry.start_time}`);
                const end = new Date(`${date}T${entry.end_time}`);
                // Calculate hours and subtract 1 hour as requested
                const hours = Math.max(0, ((end - start) / (1000 * 60 * 60)) - 1);
                entry.hours_worked = hours;
                hoursCell.textContent = hours.toFixed(2);
                updateTotalHours();
            } else {
                // No time set, show 0.00
                if (entry) entry.hours_worked = 0;
                hoursCell.textContent = '0.00';
                updateTotalHours();
            }
        }
        
        // Update total hours
        function updateTotalHours() {
            const totalHours = timesheetData.reduce((sum, entry) => {
                const val = Number.parseFloat(entry.hours_worked);
                return sum + (Number.isFinite(val) ? val : 0);
            }, 0);
            document.getElementById('totalHours').innerHTML = `<strong>${totalHours.toFixed(2)}</strong>`;
        }
        
        // Build an export container cloning header + info + table (exact UI fidelity)
        function createTimesheetExportElement(options = {}) {
            const orient = options.orientation === 'landscape' ? 'landscape' : 'portrait';
            const wrapper = document.createElement('div');
            wrapper.id = 'timesheet-export-wrapper';
            // A4 landscape dimensions for proper scaling
            wrapper.style.width = '1400px'; // Wider for landscape
            wrapper.style.margin = '0 auto';
            wrapper.style.background = '#ffffff';
            wrapper.style.color = '#000';
            wrapper.style.padding = '10px';
            wrapper.style.fontFamily = 'Arial, sans-serif';
            wrapper.style.fontSize = '12px';

            // Clone header bars
            const header = document.querySelector('.header');
            const reportHeader = document.querySelector('.report-header');
            const info = document.querySelector('.project-info-section');
            const tableContainer = document.querySelector('.table-container');

            const cloneHeader = header ? header.cloneNode(true) : null;
            const cloneReportHeader = reportHeader ? reportHeader.cloneNode(true) : null;
            const cloneInfo = info ? info.cloneNode(true) : null;
            const cloneTableContainer = tableContainer ? tableContainer.cloneNode(true) : null;

            // Remove logout from cloned header
            if (cloneHeader) {
                const logout = cloneHeader.querySelector('.logout-link');
                if (logout) logout.remove();
                wrapper.appendChild(cloneHeader);
            }
            if (cloneReportHeader) wrapper.appendChild(cloneReportHeader);
            if (cloneInfo) wrapper.appendChild(cloneInfo);
            if (cloneTableContainer) {
                // Ensure table container doesn't have scroll restrictions
                cloneTableContainer.style.overflow = 'visible';
                cloneTableContainer.style.height = 'auto';
                cloneTableContainer.style.maxHeight = 'none';
                wrapper.appendChild(cloneTableContainer);
            }

            // Enhanced styling for proper PDF export
            const style = document.createElement('style');
            style.textContent = `
                #timesheet-export-wrapper { 
                    font-family: Arial, sans-serif !important; 
                    line-height: 1.3 !important; 
                    color: #000 !important;
                    width: 1400px !important;
                }
                #timesheet-export-wrapper .header { 
                    padding: 12px !important; 
                    font-size: 16px !important; 
                    margin-bottom: 3px !important; 
                    width: 100% !important;
                }
                #timesheet-export-wrapper .report-header { 
                    padding: 8px !important; 
                    font-size: 12px !important; 
                    margin-bottom: 3px !important; 
                    width: 100% !important;
                }
                #timesheet-export-wrapper .project-info-section { 
                    margin-bottom: 6px !important; 
                    width: 100% !important;
                }
                #timesheet-export-wrapper .info-row { 
                    display: grid !important;
                    grid-template-columns: 1fr 2fr 1fr 1fr 1fr 1fr !important;
                    height: auto !important; 
                    min-height: 22px !important; 
                    width: 100% !important;
                }
                #timesheet-export-wrapper .info-label, 
                #timesheet-export-wrapper .info-value { 
                    padding: 3px 6px !important; 
                    font-size: 10px !important; 
                    line-height: 1.2 !important; 
                    border: 0.3px solid #000 !important;
                }
                #timesheet-export-wrapper .table-container { 
                    overflow: visible !important; 
                    height: auto !important; 
                    max-height: none !important; 
                    width: 100% !important;
                }
                #timesheet-export-wrapper .timesheet-table { 
                    width: 100% !important; 
                    border-collapse: collapse !important; 
                    font-size: 9px !important; 
                    border: 0.3px solid #000 !important; 
                    margin: 0 !important; 
                    table-layout: fixed !important;
                }
                #timesheet-export-wrapper .timesheet-table th, 
                #timesheet-export-wrapper .timesheet-table td { 
                    border: 0.3px solid #000 !important; 
                    padding: 3px 4px !important; 
                    vertical-align: middle !important; 
                    text-align: center !important; 
                    font-size: 9px !important; 
                    line-height: 1.2 !important; 
                    height: 18px !important; 
                    overflow: visible !important; 
                    word-wrap: break-word !important; 
                    background: #ffffff !important; 
                    color: #000000 !important; 
                    white-space: nowrap !important;
                }
                #timesheet-export-wrapper .timesheet-table th { 
                    background: #e9ecef !important; 
                    font-weight: bold !important; 
                    font-size: 9px !important; 
                    height: 24px !important; 
                    color: #000000 !important; 
                }
                #timesheet-export-wrapper .timesheet-table .sunday { 
                    background: #fff3cd !important; 
                    color: #000000 !important; 
                }
                #timesheet-export-wrapper .timesheet-table .weekend { 
                    background: #f8f9fa !important; 
                    color: #000000 !important; 
                }
                #timesheet-export-wrapper .timesheet-table .total-row { 
                    background: #e9ecef !important; 
                    font-weight: bold !important; 
                    font-size: 9px !important; 
                    color: #000000 !important; 
                }
                /* Specific column widths for proper display */
                #timesheet-export-wrapper .timesheet-table th:nth-child(1), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(1) { width: 60px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(2), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(2) { width: 200px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(3), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(3) { width: 120px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(4), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(4) { width: 150px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(5), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(5) { width: 150px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(6), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(6) { width: 90px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(7), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(7) { width: 90px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(8), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(8) { width: 60px !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(9), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(9) { width: 150px !important; text-align: left !important; }
                #timesheet-export-wrapper .timesheet-table th:nth-child(10), 
                #timesheet-export-wrapper .timesheet-table td:nth-child(10) { width: 100px !important; text-align: center !important; }
                #timesheet-export-wrapper .editable-input, 
                #timesheet-export-wrapper .editable-textarea { 
                    border: 0 !important; 
                    background: transparent !important; 
                    font-size: 9px !important; 
                    padding: 0 !important; 
                    margin: 0 !important; 
                    width: 100% !important;
                }
                #timesheet-export-wrapper input, 
                #timesheet-export-wrapper textarea { 
                    pointer-events: none !important; 
                    border: none !important; 
                    background: none !important; 
                    font-size: 9px !important; 
                    width: 100% !important;
                    color: #000 !important;
                }
            `;
            wrapper.appendChild(style);

            // Replace form inputs with their values (so export shows clean text)
            const inputs = wrapper.querySelectorAll('input, textarea');
            inputs.forEach(el => {
                const td = el.closest('td');
                if (!td) return;
                const val = (el.tagName === 'TEXTAREA') ? (el.value || el.textContent || '') : (el.value || '');
                td.textContent = val;
                td.style.color = '#000000';
                td.style.backgroundColor = '#ffffff';
            });

            return { wrapper, page: { w: 1400, h: 900 } };
        }

        // Download PDF report: Prefer html2pdf for pixel-perfect UI; fallback to jsPDF; final fallback to print
        async function downloadPDF() {
            const filename = (() => {
                const mName = new Date(currentMonth + '-01').toLocaleDateString('en-GB', { month: 'short', year: '2-digit' }).replace(' ', '-');
                return `Timesheet_${mName}.pdf`;
            })();

            // Try html2pdf first for exact DOM rendering
            try {
                if (typeof html2pdf === 'function') {
                    // Build landscape export and auto-scale to fit single page height
                    const { wrapper: exportEl, page } = createTimesheetExportElement({ orientation: 'landscape' });
                    document.body.appendChild(exportEl);
                    // Wait a tick to ensure layout
                    await new Promise(r => setTimeout(r, 50));

                    // Auto-scale content to fit within one page height
                    const fullHeight = exportEl.scrollHeight;
                    const targetHeight = page.h - 20; // more padding allowance for headers
                    let scale = 1;
                    if (fullHeight > targetHeight) {
                        scale = Math.min(1, (targetHeight / fullHeight) * 0.95); // 95% to ensure fit
                        console.log(`Scaling PDF content: ${scale.toFixed(3)} (${fullHeight}px -> ${targetHeight}px)`);
                        // Wrap inner content for transform scaling
                        const inner = document.createElement('div');
                        // Move all children into inner
                        while (exportEl.firstChild) inner.appendChild(exportEl.firstChild);
                        inner.style.transform = `scale(${scale})`;
                        inner.style.transformOrigin = 'top left';
                        inner.style.width = (100 / scale) + '%'; // compensate width
                        exportEl.appendChild(inner);
                    }
                    const opt = {
                        margin: [5, 5, 5, 5], // Smaller margins for more space
                        filename,
                        image: { type: 'jpeg', quality: 0.98 },
                        html2canvas: { 
                            scale: 3, // Balanced scale for good quality without timeout
                            useCORS: true, 
                            backgroundColor: '#ffffff', 
                            logging: false,
                            letterRendering: true,
                            allowTaint: false,
                            removeContainer: true,
                            imageTimeout: 30000, // Longer timeout
                            height: fullHeight,
                            width: 1400, // Fixed wider width
                            dpi: 300,
                            foreignObjectRendering: true,
                            onclone: function(clonedDoc) {
                                // Ensure all table cells have proper styling
                                const cells = clonedDoc.querySelectorAll('#timesheet-export-wrapper .timesheet-table td');
                                cells.forEach(cell => {
                                    const row = cell.parentElement;
                                    if (row && row.classList.contains('sunday')) {
                                        cell.style.backgroundColor = '#fff3cd'; // Yellow for Sunday
                                        cell.style.color = '#000000';
                                    } else if (row && row.classList.contains('weekend')) {
                                        cell.style.backgroundColor = '#f8f9fa'; // Light gray for Saturday
                                        cell.style.color = '#000000';
                                    } else if (!cell.classList.contains('total-row')) {
                                        cell.style.backgroundColor = '#ffffff'; // White for regular days
                                        cell.style.color = '#000000';
                                    }
                                });
                                // Ensure table displays properly
                                const table = clonedDoc.querySelector('#timesheet-export-wrapper .timesheet-table');
                                if (table) {
                                    table.style.width = '100%';
                                    table.style.tableLayout = 'fixed';
                                }
                            }
                        },
                        jsPDF: { 
                            unit: 'mm', 
                            format: [420, 297], // A3 landscape (wider than A4)
                            orientation: 'landscape',
                            compress: false
                        },
                        pagebreak: { mode: ['css', 'legacy'] }
                    };
                    await html2pdf().from(exportEl).set(opt).save();
                    exportEl.remove();
                    return;
                }
            } catch (e) {
                console.warn('html2pdf failed, trying jsPDF fallback:', e);
            }

            // jsPDF structured fallback (ensures a real PDF download if CDN available)
            try {
                const hasJsPDF = !!(window.jspdf && window.jspdf.jsPDF);
                if (!hasJsPDF) throw new Error('jsPDF not loaded');
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
                const pageWidth = doc.internal.pageSize.getWidth();
                const pageHeight = doc.internal.pageSize.getHeight();
                // Simple title to ensure non-empty PDF
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(12);
                doc.text('SKETCHCOM Engineering & Design Pvt. Ltd. - Timesheet', pageWidth/2, 12, { align: 'center' });
                // Render the textual table via autoTable if available
                if (typeof doc.autoTable === 'function' || (window.jspdf && window.jspdf.API && typeof window.jspdf.API.autoTable === 'function')) {
                    const [tYear, tMonth] = currentMonth.split('-');
                    const days = new Date(tYear, tMonth, 0).getDate();
                    const rows = [];
                    for (let d = 1; d <= days; d++) {
                        const date = `${tYear}-${tMonth.padStart(2,'0')}-${String(d).padStart(2,'0')}`;
                        const jsDate = new Date(date);
                        const dn = jsDate.toLocaleDateString('en-US', { weekday: 'long' });
                        const entry = timesheetData.find(e => e.work_date === date) || {};
                        let hours = 0;
                        if (entry.start_time && entry.end_time) {
                            const st = new Date(`${date}T${entry.start_time}`);
                            const et = new Date(`${date}T${entry.end_time}`);
                            hours = Math.max(0, ((et - st) / (1000*60*60)) - 1);
                        }
                        rows.push([
                            d,
                            `${dn}, ${jsDate.toLocaleDateString('en-US', { month:'short', day:'2-digit', year:'numeric' })}`,
                            entry.location || (dn==='Saturday' ? 'LTEH-Mumbai' : (dn==='Sunday' ? '' : 'LTEH-Mumbai')),
                            entry.quantity_assigned || '',
                            entry.quantity_completed || '',
                            entry.start_time || '',
                            entry.end_time || '',
                            hours ? hours.toFixed(2) : '0.00',
                            entry.work_description || '',
                            entry.leave_type ? (entry.leave_type === 'leave' ? 'Leave' : 'Holiday') : ''
                        ]);
                    }
                    doc.autoTable({
                        head: [['S.No','Day / Date','Location','Quantity Assigned','Quantity Completed','Start time','End Time','Mhrs','Activity','Leave/Holiday']],
                        body: rows,
                        startY: 18,
                        margin: { left: 8, right: 8 },
                        theme: 'grid',
                        styles: { fontSize: 7, cellPadding: 1.2 }
                    });
                }
                doc.save(filename);
                return;
            } catch (e2) {
                console.warn('jsPDF fallback failed, using HTML print as last resort:', e2);
            }

            // Last resort: HTML print (user can choose Save as PDF)
            const html = createProfessionalPDFContent();
            if (!html || html.trim().length === 0) {
                alert('Nothing to export. Please enter some timesheet data and try again.');
                return;
            }
            const w = window.open('', '_blank');
            w.document.open();
            w.document.write(`<!DOCTYPE html>
                <html>
                    <head>
                        <meta charset=\"utf-8\" />
                        <title>SKETCHCOM Timesheet</title>
                        <style>
                            @page { size: A4 portrait; margin: 5mm; }
                            html, body { height: 100%; }
                            body { margin: 0; font-family: Arial, sans-serif; font-size: 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                            table { page-break-inside: avoid; }
                        </style>
                    </head>
                    <body>${html}</body>
                </html>`);
            w.document.close();
            w.onload = function() { try { w.focus(); w.print(); w.close(); } catch (e) { console.error(e); } };
        }

        // Create professional PDF content matching the reference image
        function createProfessionalPDFContent() {
            console.log('Creating PDF content...');
            console.log('timesheetData available:', timesheetData.length, 'entries');
            
            const currentDate = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' });
            const monthName = new Date(currentMonth + '-01').toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
            
            // Calculate total hours from current timesheet data
            let calculatedTotalHours = 0;
            const [pdfYear, pdfMonth] = currentMonth.split('-');
            const daysInMonth = new Date(pdfYear, pdfMonth, 0).getDate();
            
            console.log('Processing month:', currentMonth, 'Days:', daysInMonth);
            
            for (let day = 1; day <= daysInMonth; day++) {
                const date = `${pdfYear}-${pdfMonth.padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
                const entry = timesheetData.find(e => e.work_date === date);
                if (entry && entry.start_time && entry.end_time) {
                    const start = new Date(`${date}T${entry.start_time}`);
                    const end = new Date(`${date}T${entry.end_time}`);
                    const hours = Math.max(0, ((end - start) / (1000 * 60 * 60)) - 1);
                    calculatedTotalHours += hours;
                }
            }
            
            console.log('Calculated total hours:', calculatedTotalHours);

            // Generate table rows
            let tableRows = '';
            const [tableYear, tableMonth] = currentMonth.split('-');
            const tableMonthDays = new Date(tableYear, tableMonth, 0).getDate();
            let totalHours = 0;

            for (let day = 1; day <= tableMonthDays; day++) {
                const date = `${tableYear}-${tableMonth.padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
                const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
                const entry = timesheetData.find(e => e.work_date === date);

                const isSunday = dayName === 'Sunday';
                const isWeekend = dayName === 'Saturday' || dayName === 'Sunday';

                let hours = 0;
                if (entry && entry.start_time && entry.end_time) {
                    const start = new Date(`${date}T${entry.start_time}`);
                    const end = new Date(`${date}T${entry.end_time}`);
                    hours = Math.max(0, ((end - start) / (1000 * 60 * 60)) - 1);
                    totalHours += hours;
                }

                const rowClass = isSunday ? 'sunday' : (isWeekend ? 'weekend' : '');
                const formattedDate = `${dayName}, ${new Date(date).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })}`;

                tableRows += `
                    <tr class="${rowClass}">
                        <td>${day}</td>
                        <td>${formattedDate}</td>
                        <td>${entry ? (entry.location || 'LTEH-Mumbai') : (isWeekend ? (dayName === 'Saturday' ? 'LTEH-Mumbai' : '') : 'LTEH-Mumbai')}</td>
                        <td>${entry ? (entry.quantity_assigned || '') : ''}</td>
                        <td>${entry ? (entry.quantity_completed || '') : ''}</td>
                        <td>${entry ? (entry.start_time || '') : ''}</td>
                        <td>${entry ? (entry.end_time || '') : ''}</td>
                        <td>${hours > 0 ? hours.toFixed(2) : '0.00'}</td>
                        <td style="text-align: left; padding-left: 3px; font-size: 6px;">${entry ? (entry.work_description || '') : ''}</td>
                        <td>${entry && entry.leave_type ? (entry.leave_type === 'leave' ? 'Leave' : 'Holiday') : ''}</td>
                    </tr>
                `;
            }

            console.log('Generated', tableMonthDays, 'table rows');

            const pdfHTML = `
                <div style="font-family: Arial, sans-serif; width: 100%;">
                    <div style="background: #2c5e7c; color: white; text-align: center; padding: 8px; font-weight: bold; font-size: 14px;">
                        SKETCHCOM Engineering & Design Pvt. Ltd.
                    </div>
                    <div style="background: #c44820; color: white; text-align: center; padding: 6px; font-size: 12px;">
                        PROGRESS REPORT & TIMESHEET - Cutoff - ${currentDate}
                    </div>
                    
                    <table style="width: 100%; border-collapse: collapse; margin: 4px 0;">
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Client Name :</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;" colspan="2">L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Project Name:</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;" colspan="2">CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">LTEH PO Number & Date :</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;">TBA</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Approved By:</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;"></td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Total Days :</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;">30</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Holidays:</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;">4</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Consumed Mhrs :</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;">${Math.round(calculatedTotalHours)}</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Month:</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;">${monthName}</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;" colspan="2"></td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">SKETCHCOM</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">LTEH</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;" colspan="2"></td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Approved By: Subhash Kumar</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Approved By:</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: white;" colspan="2"></td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Signature</td>
                            <td style="border: 1px solid #333; padding: 4px; font-size: 8px; background: #2c5e7c; color: white; font-weight: bold;">Signature</td>
                        </tr>
                    </table>
                    
                    <table style="width: 100%; border-collapse: collapse; margin-top: 4px;">
                        <thead>
                            <tr>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">S.No</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Day / Date</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Location</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Quantity Assigned</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Quantity Completed</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Start time</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">End Time</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Mhrs</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Activity</th>
                                <th style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px; background: #2c5e7c; color: white; height: 25px; font-weight: bold;">Leave/Holiday</th>
                            </tr>
                            <tr>
                                <td style="border: 1px solid #333; padding: 3px; text-align: center; font-weight: bold; background: #fff3cd; color: #000;" colspan="10">Mr. Jyotish (SPI Lead)</td>
                            </tr>
                        </thead>
                        <tbody>
                            ${tableRows}
                            <tr style="background: #2c5e7c; color: white; font-weight: bold;">
                                <td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px;" colspan="7"><strong>Total Mhrs</strong></td>
                                <td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px;"><strong>${Math.round(totalHours)}</strong></td>
                                <td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 7px;"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            `;

            console.log('Final PDF HTML length:', pdfHTML.length);
            return pdfHTML;
        }
        
        // Save all entries
        async function saveAllEntries() {
            const entriesToSave = timesheetData.filter(entry => 
                entry.start_time || entry.end_time || entry.work_description || 
                entry.quantity_assigned || entry.quantity_completed || entry.location
            );
            
            let savedCount = 0;
            let errorCount = 0;
            
            for (const entry of entriesToSave) {
                // Only save entries that have meaningful data
                if (!entry.start_time && !entry.end_time && !entry.work_description && 
                    !entry.quantity_assigned && !entry.quantity_completed) {
                    continue;
                }
                
                try {
                    const response = await fetch('save_timesheet_entry.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            date: entry.work_date,
                            location: entry.location || 'LTEH-Mumbai',
                            quantity_assigned: entry.quantity_assigned || '',
                            quantity_completed: entry.quantity_completed || '',
                            start_time: entry.start_time || '',
                            end_time: entry.end_time || '',
                            activity: entry.work_description || ''
                        })
                    });
                    
                    const result = await response.json();
                    if (result.success) {
                        savedCount++;
                    } else {
                        errorCount++;
                        console.error('Error saving entry for', entry.work_date, ':', result.error);
                    }
                } catch (error) {
                    errorCount++;
                    console.error('Error saving entry for', entry.work_date, ':', error);
                }
            }
            
            if (savedCount === 0) {
                alert('No entries to save. Please fill in some data first.');
            } else if (errorCount === 0) {
                alert(`All ${savedCount} entries saved successfully!`);
            } else {
                alert(`${savedCount} entries saved, ${errorCount} failed. Check console for details.`);
            }
        }
        
        // Submit all timesheet data
        async function submitTimesheet() {
            const submitBtn = document.getElementById('submitBtn');
            const statusElement = document.getElementById('autoSaveStatus');
            
            // Disable button during submission
            submitBtn.disabled = true;
            submitBtn.textContent = '⏳ Submitting...';
            
            statusElement.textContent = 'Submitting...';
            statusElement.style.color = '#ffc107';
            
            // Collect all data from the form inputs
            const [year, month] = currentMonth.split('-');
            const daysInMonth = new Date(year, month, 0).getDate();
            const entriesToSubmit = [];
            
            for (let day = 1; day <= daysInMonth; day++) {
                const date = `${year}-${month.padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
                const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
                const isSunday = dayName === 'Sunday';
                
                if (isSunday) continue; // Skip Sundays only
                
                // Get values from the actual form inputs
                const row = document.querySelector(`tr[data-date="${date}"]`);
                if (!row) continue;
                
                const locationInput = row.querySelector('td:nth-child(3) input');
                const qaTextarea = row.querySelector('td:nth-child(4) textarea');
                const qcTextarea = row.querySelector('td:nth-child(5) textarea');
                const startTimeInput = row.querySelector('td:nth-child(6) input');
                const endTimeInput = row.querySelector('td:nth-child(7) input');
                const activityTextarea = row.querySelector('td:nth-child(9) textarea');
                
                const location = locationInput?.value?.trim() || '';
                const quantityAssigned = qaTextarea?.value?.trim() || '';
                const quantityCompleted = qcTextarea?.value?.trim() || '';
                const startTime = startTimeInput?.value?.trim() || '';
                const endTime = endTimeInput?.value?.trim() || '';
                const activity = activityTextarea?.value?.trim() || '';
                
                // Only submit if there's some data
                if (location || quantityAssigned || quantityCompleted || startTime || endTime || activity) {
                    entriesToSubmit.push({
                        date: date,
                        location: location || 'LTEH-Mumbai',
                        quantity_assigned: quantityAssigned,
                        quantity_completed: quantityCompleted,
                        start_time: startTime,
                        end_time: endTime,
                        activity: activity
                    });
                }
            }
            
            if (entriesToSubmit.length === 0) {
                statusElement.textContent = 'No data to submit';
                statusElement.style.color = '#dc3545';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit';
                return;
            }
            
            console.log('Submitting entries:', entriesToSubmit);
            
            let savedCount = 0;
            let errorCount = 0;
            const errors = [];
            
            // Submit each entry
            for (const entry of entriesToSubmit) {
                try {
                    const response = await fetch('save_timesheet_entry.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(entry)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        savedCount++;
                        console.log(`✓ Saved entry for ${entry.date}`);
                    } else {
                        errorCount++;
                        errors.push(`${entry.date}: ${result.error || 'Unknown error'}`);
                        console.error(`✗ Failed to save ${entry.date}:`, result.error);
                    }
                    
                    // Don't show progress counter - just keep submitting message
                    
                } catch (error) {
                    errorCount++;
                    errors.push(`${entry.date}: Network error - ${error.message}`);
                    console.error(`✗ Network error saving ${entry.date}:`, error);
                }
            }
            
            // Show final result
            if (errorCount === 0) {
                statusElement.textContent = 'SUBMITTED SUCCESSFULLY';
                statusElement.style.color = '#28a745';
                
                // Clear status after 3 seconds and reload data
                setTimeout(async () => {
                    statusElement.textContent = '';
                    await loadTimesheet();
                }, 3000);
            } else {
                // Still show errors if any occurred
                let message = `⚠ Some entries failed to save\n\nSaved: ${savedCount} entries\nFailed: ${errorCount} entries\n\nErrors:\n`;
                message += errors.slice(0, 3).join('\n'); // Show first 3 errors
                if (errors.length > 3) {
                    message += `\n... and ${errors.length - 3} more errors`;
                }
                alert(message);
            }
            
            // Re-enable button
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit';
        }
        
        // Update summary information
        function updateSummary() {
            const [year, month] = currentMonth.split('-');
            const daysInMonth = new Date(year, month, 0).getDate();
            
            // Count holidays (leaves + holidays + Sundays)
            let holidayCount = 0;
            for (let day = 1; day <= daysInMonth; day++) {
                const date = `${year}-${month.padStart(2,'0')}-${day.toString().padStart(2,'0')}`;
                const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
                const entry = timesheetData.find(e => e.work_date === date);
                
                if (dayName === 'Sunday' || (entry && (entry.leave_type === 'leave' || entry.leave_type === 'holiday'))) {
                    holidayCount++;
                }
            }
            
            // Update Total Days and Holidays
            document.getElementById('totalDays').textContent = daysInMonth;
            document.getElementById('holidaysCount').textContent = holidayCount;
            
            const totalHours = timesheetData.reduce((sum, entry) => {
                const val = Number.parseFloat(entry.hours_worked);
                return sum + (Number.isFinite(val) ? val : 0);
            }, 0);
            const safeTotal = Number.isFinite(totalHours) ? totalHours : 0;
            document.getElementById('consumedHrs').textContent = Math.round(safeTotal);
            
            // Update month display
            const monthName = new Date(currentMonth + '-01').toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
            document.getElementById('monthDisplay').textContent = monthName;
        }
    </script>
    
    <!-- Add html2pdf library for PDF generation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.1/jspdf.plugin.autotable.min.js"></script>
</body>
</html>