<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once '../api/config.php';

try {
    $pdo = getDBConnection();

    // Fetch Mumbai employees and their timesheet rows
    $stmt = $pdo->prepare(
        "SELECT 
            e.id AS employee_id,
            e.name AS employee_name,
            e.employee_id AS emp_id,
            t.work_date,
            t.start_time,
            t.end_time,
            t.work_description,
            t.location,
            t.quantity_assigned,
            t.quantity_completed,
            CASE 
                WHEN t.start_time IS NOT NULL AND t.end_time IS NOT NULL THEN 
                    GREATEST(0, TIMESTAMPDIFF(MINUTE,
                        STR_TO_DATE(t.start_time, '%H:%i'),
                        STR_TO_DATE(t.end_time, '%H:%i')
                    ) / 60.0 - 1)
                ELSE 0
            END AS hours_worked
        FROM employees e
        LEFT JOIN timesheets t ON e.id = t.employee_id
        WHERE e.location = 'Mumbai'
        ORDER BY e.name, t.work_date DESC"
    );
    $stmt->execute();
    $timesheetData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Distinct employee list for dropdown
    $employees = [];
    foreach ($timesheetData as $row) {
        if (!isset($employees[$row['employee_id']])) {
            $employees[$row['employee_id']] = [
                'name' => $row['employee_name'],
                'emp_id' => $row['emp_id'],
            ];
        }
    }
} catch (Exception $e) {
    $timesheetData = [];
    $employees = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mumbai Office Timesheets</title>
    <style>
        /* Base */
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body { margin: 0; padding: 0; background: linear-gradient(135deg, #d2522c 0%, #c44820 100%); font-family: Arial, Helvetica, sans-serif; color: #1f2937; }
        a { color: #fff; text-decoration: none; }
        a:hover { text-decoration: underline; }

        /* Header */
        .header { background: rgba(255,255,255,0.1); padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { color: #fff; margin: 0; font-size: 32px; font-weight: 800; }
        .header-links a { color: #fff; margin-left: 15px; padding: 8px 15px; background: rgba(255,255,255,0.2); border-radius: 5px; font-weight: 600; }
        .header-links a:hover { background: rgba(255,255,255,0.3); }

        /* Layout */
        .container { max-width: 1100px; margin: 20px auto; padding: 0 20px; }

        /* Filters */
        .filters { background: #f9fafb; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 1px solid #e5e7eb; display: flex; gap: 20px; align-items: end; }
        .filter-group { flex: 1; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #4a5568; }
        .filter-group select, .filter-group input { width: 100%; padding: 10px; border: 1px solid #e5e7eb; background: #fff; color: #1f2937; border-radius: 6px; font-size: 14px; transition: all 0.2s; }
        .filter-group select:focus, .filter-group input:focus { border-color: #4a90e2; outline: none; }
        .btn { background: #4a90e2; color: #fff; border: none; padding: 12px 18px; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; box-shadow: 0 4px 12px rgba(74,144,226,0.15); transition: all 0.2s; }
        .btn:hover { background: #357abd; transform: translateY(-1px); box-shadow: 0 6px 15px rgba(74,144,226,0.2); }

        /* Table */
        .timesheet-table { background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 12px 28px rgba(0,0,0,0.12); border: 1px solid #e5e7eb; }
        .table-header { background: #4a90e2; color: #fff; padding: 16px 20px; font-size: 18px; font-weight: 700; }
        .table-wrapper { max-height: 60vh; overflow: auto; scrollbar-color: #cbd5e1 #f8fafc; scrollbar-width: thin; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #5c9ce6; color: #fff; padding: 12px 8px; text-align: center; font-weight: 600; position: sticky; top: 0; z-index: 10; border: 1px solid #4a90e2; }
        td { padding: 12px 10px; border: 1px solid #e5e7eb; text-align: center; color: #333; }
        td.description { text-align: left; max-width: 200px; word-wrap: break-word; }
        tr:hover { background: #f8fafd; }
        .weekend { background: #f9fafb; }
        .no-data { color: #6c757d; font-style: italic; }

        /* Header summary chips */
        .summary-inline { display: grid; grid-template-columns: repeat(3, minmax(140px, 1fr)); gap: 10px; margin-top: 8px; font-size: 12px; }
        .summary-chip { background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); border-radius: 6px; padding: 8px 10px; text-align: center; }
        .summary-chip .num { font-weight: 800; font-size: 16px; display: block; }
        .summary-chip .lbl { opacity: 0.9; font-size: 12px; }
    </style>
    <script src="https://unpkg.com/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js"></script>
</head>
<body>
    <div class="header">
        <h1>Mumbai Office Timesheets</h1>
        <div class="header-links">
            <a href="panel.php">Employee Management</a>
            <a href="../index.html">Home</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="filters">
            <div class="filter-group">
                <label for="employee">Select Employee:</label>
                <select id="employee" onchange="loadTimesheet()">
                    <option value="">-- Select Employee --</option>
                    <?php foreach ($employees as $emp_id => $emp_data): ?>
                        <option value="<?= $emp_id ?>"><?= htmlspecialchars($emp_data['name']) ?> (<?= htmlspecialchars($emp_data['emp_id']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="month">Month:</label>
                <input type="month" id="month" value="<?= date('Y-m') ?>" onchange="loadTimesheet()">
            </div>
            <button class="btn" onclick="downloadPDF()">Download PDF</button>
        </div>

        <div class="timesheet-table">
            <div class="table-header">
                <div>Employee Timesheet</div>
                <div class="summary-inline" id="headerSummary" style="display: none;">
                    <div class="summary-chip">
                        <span class="num" id="totalDaysHeader">0</span>
                        <span class="lbl">Total Days</span>
                    </div>
                    <div class="summary-chip">
                        <span class="num" id="workedDaysHeader">0</span>
                        <span class="lbl">Worked Days</span>
                    </div>
                    <div class="summary-chip">
                        <span class="num" id="totalHoursHeader">0.0</span>
                        <span class="lbl">Total Manhours</span>
                    </div>
                </div>
            </div>
            <div class="table-wrapper">
                <div id="timesheetContent">
                    <p class="no-data" style="text-align: center; padding: 40px; color: #6c757d;">Select an employee and month to view timesheet</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentTimesheetData = [];

        function showNoEmployeeSelected() {
            document.getElementById('timesheetContent').innerHTML = `<p class="no-data" style="text-align: center; padding: 40px; color: #6c757d;">Please select an employee and month to view timesheet</p>`;
            document.getElementById('headerSummary').style.display = 'none';
        }

        function loadTimesheet() {
            const employeeId = document.getElementById('employee').value;
            const month = document.getElementById('month').value;
            if (!employeeId || !month) { showNoEmployeeSelected(); return; }

            fetch(`get_timesheet_data.php?employee_id=${employeeId}&month=${month}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        currentTimesheetData = data.data;
                        renderMonthlyTimesheet(data.data, data.employee_name, data.employee_id, month);
                        updateSummary(data.data);
                    } else {
                        document.getElementById('timesheetContent').innerHTML = `<p class=\"no-data\" style=\"text-align: center; padding: 40px; color: #dc3545;\">Error: ${data.message}</p>`;
                        document.getElementById('headerSummary').style.display = 'none';
                    }
                })
                .catch(() => {
                    document.getElementById('timesheetContent').innerHTML = `<p class=\"no-data\" style=\"text-align: center; padding: 40px; color: #dc3545;\">Failed to load timesheet data</p>`;
                    document.getElementById('headerSummary').style.display = 'none';
                });
        }

        function renderMonthlyTimesheet(data, employeeName, employeeId, month) {
            const monthDate = new Date(month + '-01');
            const year = monthDate.getFullYear();
            const monthNum = monthDate.getMonth();
            const daysInMonth = new Date(year, monthNum + 1, 0).getDate();

            let html = `
                <table>
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Day / Date</th>
                            <th>Location</th>
                            <th>Quantity Assigned</th>
                            <th>Quantity Completed</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Hours</th>
                            <th>Activity</th>
                            <th>Leave/Holiday</th>
                        </tr>
                    </thead>
                    <tbody>`;

            const dataMap = {};
            data.forEach(entry => { const d = new Date(entry.work_date).getDate(); dataMap[d] = entry; });

            for (let day = 1; day <= daysInMonth; day++) {
                const currentDate = new Date(year, monthNum, day);
                const isWeekend = [0,6].includes(currentDate.getDay());
                const dayName = currentDate.toLocaleDateString('en-US', { weekday: 'long' });
                const entry = dataMap[day] || {};
                
                const timeIn = entry.start_time || '';
                const timeOut = entry.end_time || '';
                const activity = entry.work_description || '';
                const location = entry.location || (isWeekend ? (dayName === 'Saturday' ? 'LTEH-Mumbai' : '') : 'LTEH-Mumbai');
                const quantityAssigned = entry.quantity_assigned || '';
                const quantityCompleted = entry.quantity_completed || '';
                const leaveType = entry.leave_type || '';
                const leaveDisplay = leaveType === 'leave' ? 'Leave' : (leaveType === 'holiday' ? 'Holiday' : '');
                const manhours = entry.hours_worked ? parseFloat(entry.hours_worked).toFixed(2) : '0.00';
                const formattedDate = `${dayName}, ${currentDate.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })}`;

                html += `
                    <tr class="${isWeekend ? 'weekend' : ''}">
                        <td>${day}</td>
                        <td>${formattedDate}</td>
                        <td>${location}</td>
                        <td class="description">${quantityAssigned}</td>
                        <td class="description">${quantityCompleted}</td>
                        <td>${timeIn}</td>
                        <td>${timeOut}</td>
                        <td>${manhours}</td>
                        <td class="description">${activity}</td>
                        <td>${leaveDisplay}</td>
                    </tr>`;
            }

            html += `</tbody></table>`;
            document.getElementById('timesheetContent').innerHTML = html;
            document.getElementById('headerSummary').style.display = 'grid';
        }

        function updateSummary(data) {
            const m = new Date(document.getElementById('month').value + '-01');
            const daysInMonth = new Date(m.getFullYear(), m.getMonth() + 1, 0).getDate();
            const workedDays = data.filter(e => e.start_time && e.end_time).length;
            const totalHours = data.reduce((s, e) => s + (parseFloat(e.hours_worked) || 0), 0);
            document.getElementById('totalDaysHeader').textContent = daysInMonth;
            document.getElementById('workedDaysHeader').textContent = workedDays;
            document.getElementById('totalHoursHeader').textContent = totalHours.toFixed(1);
        }

        function downloadPDF() {
            if (!currentTimesheetData.length) { 
                alert('Please select an employee and month first'); 
                return; 
            }

            const employeeSelect = document.getElementById('employee');
            const monthInput = document.getElementById('month');
            const employeeName = employeeSelect.options[employeeSelect.selectedIndex].text.split(' (')[0];

            // Simple print window approach
            const printWindow = window.open('', '_blank');
            const currentTableHtml = document.getElementById('timesheetContent').innerHTML;
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="utf-8">
                    <title>Timesheet - ${employeeName}</title>
                    <style>
                        @page { size: A3 landscape; margin: 10mm; }
                        body { margin: 0; font-family: Arial, sans-serif; font-size: 12px; }
                        .header { background: #2c5e7c; color: white; text-align: center; padding: 10px; margin-bottom: 10px; }
                        .subheader { background: #c44820; color: white; text-align: center; padding: 8px; margin-bottom: 15px; }
                        table { width: 100%; border-collapse: collapse; font-size: 10px; }
                        th, td { border: 1px solid #333; padding: 4px; text-align: center; }
                        th { background: #2c5e7c; color: white; font-weight: bold; }
                        .weekend { background: #fff3cd !important; }
                        .description { text-align: left; }
                        @media print {
                            body { print-color-adjust: exact; }
                        }
                    </style>
                </head>
                <body>
                    <div class="header">SKETCHCOM Engineering & Design Pvt. Ltd.</div>
                    <div class="subheader">PROGRESS REPORT & TIMESHEET - ${employeeName}</div>
                    ${currentTableHtml}
                    <script>
                        window.onload = function() {
                            window.print();
                            setTimeout(() => window.close(), 1000);
                        }
                    </script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }

        // Initial state
        showNoEmployeeSelected();
    </script>
</body>
</html>