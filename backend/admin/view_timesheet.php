<!-- <!-- <?php
require_once '../api/session_security.php';

// Debug session info
error_log("Session status: " . session_status());
error_log("Admin logged in: " . (isset($_SESSION['admin_logged_in']) ? ($_SESSION['admin_logged_in'] ? 'true' : 'false') : 'not set'));
error_log("Admin username: " . (isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'not set'));

// Require admin authentication with timeout and security checks
SessionSecurity::requireAdmin();

// Validate session integrity
if (!SessionSecurity::validateSession()) {
    error_log("Session validation failed, redirecting to login");
    header('Location: login.php');
    exit;
}

require_once '../api/config.php';

$employeeId = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
if ($employeeId <= 0) {
    echo 'Invalid employee.';
    exit;
}

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

try {
    $pdo = getDBConnection();

    $empStmt = $pdo->prepare('SELECT id, name, employee_id, location FROM employees WHERE id = ? LIMIT 1');
    $empStmt->execute([$employeeId]);
    $employee = $empStmt->fetch(PDO::FETCH_ASSOC);
    if (!$employee) { echo 'Employee not found.'; exit; }

    $startDate = $month . '-01';
    $endDate = date('Y-m-t', strtotime($startDate));

    $tsStmt = $pdo->prepare('SELECT work_date, start_time, end_time, work_description, location, quantity_assigned, quantity_completed,
                             COALESCE(leave_type, \'\') as leave_type,
                             CASE WHEN start_time IS NOT NULL AND end_time IS NOT NULL
                                  THEN GREATEST(0, TIMESTAMPDIFF(MINUTE, STR_TO_DATE(start_time, "%H:%i"), STR_TO_DATE(end_time, "%H:%i"))/60.0 - 1)
                                  ELSE 0 END AS hours_worked
                             FROM timesheets WHERE employee_id = ? AND work_date BETWEEN ? AND ? ORDER BY work_date ASC');
    $tsStmt->execute([$employeeId, $startDate, $endDate]);
    $entries = $tsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $entries = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Timesheet - <?= htmlspecialchars($employee['name']) ?></title>
  <link rel="stylesheet" href="../assets/css/timesheet.css" />
  <script src="https://unpkg.com/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js"></script>
  <!-- jsPDF (vector PDF) and autoTable for precise single-page export -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
  <style>
    body{margin:0;padding:0;background:linear-gradient(135deg,#d2522c 0%,#c44820 100%);font-family:Arial,Helvetica,sans-serif;min-height:100vh}
    .page{max-width:95%;margin:20px auto;background:#fff;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.12);overflow:hidden}
    .topbar{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;background:#084298;color:#fff}
    .topbar h1{margin:0;font-size:18px;font-weight:500}
    .controls{display:flex;gap:10px;align-items:center}
    .controls input[type="month"]{padding:6px 10px;border:1px solid #e5e7eb;border-radius:4px;font-size:14px}
    .btn{background:#0d6efd;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;font-weight:500;font-size:14px;text-decoration:none;display:inline-flex;align-items:center;transition:all 0.2s}
    .btn:hover{background:#0b5ed7;transform:translateY(-1px)}
    .back-btn{background:#0d6efd;margin-right:15px}
    .employee-name{font-weight:500;margin-right:15px;color:#fff}
    input[type="month"]{background:#fff}
    .table-wrap{max-height:85vh;overflow:auto}
    table{width:100%;border-collapse:collapse;font-size:14px;table-layout:fixed}
    th{background:#084298;color:#fff;padding:16px 8px;border:1px solid #073579;position:sticky;top:0;font-weight:500}
    td{padding:16px 8px;border:1px solid #e5e7eb;text-align:center;vertical-align:top;line-height:1.5}
    /* Column widths */
    th:nth-child(1),td:nth-child(1){width:50px} /* S.No */
    th:nth-child(2),td:nth-child(2){width:180px} /* Day/Date */
    th:nth-child(3),td:nth-child(3){width:120px} /* Location */
    th:nth-child(4),td:nth-child(4){width:200px} /* Quantity Assigned */
    th:nth-child(5),td:nth-child(5){width:200px} /* Quantity Completed */
    th:nth-child(6),td:nth-child(6){width:100px} /* Start Time */
    th:nth-child(7),td:nth-child(7){width:100px} /* End Time */
    th:nth-child(8),td:nth-child(8){width:80px} /* Hours */
    th:nth-child(9),td:nth-child(9){width:300px} /* Activity */
    th:nth-child(10),td:nth-child(10){width:100px} /* Leave/Holiday */
    td.description{text-align:left;white-space:pre-wrap;word-wrap:break-word}
    .sunday{background:#fff3cd}
    tr:hover{background:#f8f9fa}
  </style>
</head>
<body>
  <div class="page" id="timesheetPage">
    <div class="topbar">
      <div style="display: flex; align-items: center;">
        <a href="panel.php" class="btn back-btn">â† Back to Admin Panel</a>
        <span class="employee-name"><?= htmlspecialchars($employee['name']) ?> (<?= htmlspecialchars($employee['employee_id']) ?>) â€” <?= htmlspecialchars($employee['location']) ?></span>
      </div>
      <div class="controls">
        <input type="month" id="month" value="<?= htmlspecialchars($month) ?>" onchange="reloadMonth()" />
        <button class="btn" onclick="downloadPDF()">Download PDF</button>
      </div>
    </div>
    <div class="table-wrap" id="tableWrap">
      <?php
        $map = [];
        foreach ($entries as $e) { $d = (int)date('j', strtotime($e['work_date'])); $map[$d] = $e; }
        $y = (int)date('Y', strtotime($startDate));
        $m = (int)date('n', strtotime($startDate));
        $days = (int)date('t', strtotime($startDate));
        echo '<table><thead><tr><th>S.No</th><th>Day / Date</th><th>Location</th><th>Quantity Assigned</th><th>Quantity Completed</th><th>Start Time</th><th>End Time</th><th>Hours</th><th>Activity</th><th>Leave/Holiday</th></tr></thead><tbody>';
        for ($d=1; $d <= $days; $d++) {
            $currentDate = sprintf('%04d-%02d-%02d', $y, $m, $d);
            $dow = date('w', strtotime($currentDate));
            $isSunday = ($dow == 0);
            $dayName = date('l', strtotime($currentDate));
            $row = $map[$d] ?? null;
            $ti = $row['start_time'] ?? '';
            $to = $row['end_time'] ?? '';
            $act = $row['work_description'] ?? '';
            $loc = $row['location'] ?? ($isSunday ? '' : 'LTEH-Mumbai');
            $qa = $row['quantity_assigned'] ?? '';
            $qc = $row['quantity_completed'] ?? '';
      $leave = $row['leave_type'] ?? '';
      $leaveDisplay = $leave === 'leave' ? 'Leave' : ($leave === 'holiday' ? 'Holiday' : '');
            $hrs = isset($row['hours_worked']) ? number_format((float)$row['hours_worked'], 2) : '0.00';
            $formattedDate = $dayName . ', ' . date('M d, Y', strtotime($currentDate));
      // If this row is leave or holiday, mark it with the same yellow bg as Sunday
      $leaveRowClass = ($leave === 'leave' || $leave === 'holiday') ? ' class="sunday"' : '';
      echo '<tr'.($isSunday?' class="sunday"':'').$leaveRowClass.'>'
        . '<td>'.$d.'</td>'
        . '<td>'.$formattedDate.'</td>'
        . '<td>'.htmlspecialchars($loc).'</td>'
        . '<td class="description">'.htmlspecialchars($qa).'</td>'
        . '<td class="description">'.htmlspecialchars($qc).'</td>'
        . '<td>'.$ti.'</td>'
        . '<td>'.$to.'</td>'
        . '<td>'.$hrs.'</td>'
        . '<td class="description">'.htmlspecialchars($act).'</td>'
        . '<td'.(($leave === 'leave' || $leave === 'holiday') ? ' class="sunday"' : '').'>'.$leaveDisplay.'</td>'
        . '</tr>';
        }
        echo '</tbody></table>';
      ?>
    </div>
  </div>

  <script>
    // Timesheet data for PDF generation
    const timesheetData = <?= json_encode(array_map(function($e) {
        return [
            'work_date' => $e['work_date'],
            'start_time' => $e['start_time'] ?? '',
            'end_time' => $e['end_time'] ?? '',
            'work_description' => $e['work_description'] ?? '',
            'hours_worked' => $e['hours_worked'] ?? 0,
            'location' => $e['location'] ?? 'LTEH-Mumbai',
            'quantity_assigned' => $e['quantity_assigned'] ?? '',
            'quantity_completed' => $e['quantity_completed'] ?? '',
            'leave_type' => $e['leave_type'] ?? ''
        ];
    }, $entries)) ?>;
    const currentMonth = '<?= $month ?>';
    const employeeName = '<?= htmlspecialchars($employee['name'], ENT_QUOTES) ?>';
    const employeeId = '<?= htmlspecialchars($employee['employee_id'], ENT_QUOTES) ?>';

    function reloadMonth(){
      const m = document.getElementById('month').value;
      const url = new URL(window.location.href);
      url.searchParams.set('month', m);
      window.location.href = url.toString();
    }

  // Vector, single-page A3 landscape PDF (larger canvas so header + table fit)
  function downloadPDF() {
    if (typeof window.jspdf === 'undefined') {
      alert('PDF engine not loaded yet. Please wait a moment and try again.');
      return;
    }
    const { jsPDF } = window.jspdf;
    // Use A3 landscape to provide more horizontal and vertical space
    const doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a3' });
    const pageWidth = doc.internal.pageSize.getWidth();   // 842pt
    const pageHeight = doc.internal.pageSize.getHeight();  // 595pt
    const left = 18; // consistent padding
    let y = 18;

    // HEADER BAR 1 (Company)
    doc.setFillColor(47,79,79); // Dark Slate Gray
    doc.rect(left, y, pageWidth - left*2, 25, 'F');
    doc.setTextColor(255); doc.setFontSize(16); doc.setFont('helvetica','bold');
    doc.text('SKETCHCOM Engineering & Design Pvt. Ltd.', pageWidth/2, y + 17, { align: 'center' });
    y += 30;

    // HEADER BAR 2 (Report Title)
    const cutoff = "30 September 2025";
    doc.setFillColor(47,79,79); // Dark Slate Gray
    doc.rect(left, y, pageWidth - left*2, 20, 'F');
    doc.setFontSize(12); doc.setFont('helvetica','bold');
    doc.text('PROGRESS REPORT & TIMESHEET - Cutoff - ' + cutoff, pageWidth/2, y + 14, { align: 'center' });
    y += 25;

    // MONTH & TOTALS CALC
    const [yr, mo] = currentMonth.split('-');
    const monthName = new Date(currentMonth + '-01').toLocaleDateString('en-GB', { month:'short', year:'2-digit'});
    // Build daily rows & compute total before drawing info table so we know consumed mhrs.
    const daysInMonth = new Date(yr, mo, 0).getDate();
  let totalHours = 0;
    const bodyRows = [];
    const weekendFill = { r:255,g:243,b:205 }; // for Sunday highlight to mimic screenshot (yellowish)
    const weekendRowIndices = new Set();

    for(let day=1; day<=daysInMonth; day++) {
      const dateStr = `${yr}-${mo.padStart(2,'0')}-${String(day).padStart(2,'0')}`;
      const dObj = new Date(dateStr);
      const weekday = dObj.toLocaleDateString('en-US', { weekday:'long'});
      const entry = timesheetData.find(e => e.work_date === dateStr) || {}; 
      let hours = 0;
      if (entry.start_time && entry.end_time) {
        const start = new Date(dateStr + 'T' + entry.start_time);
        const end   = new Date(dateStr + 'T' + entry.end_time);
        hours = Math.max(0, ((end - start) / 3600000) - 1);
        // ensure numeric
        hours = Number(hours) || 0;
        totalHours += hours;
      }
      const leaveType = entry.leave_type === 'leave' ? 'Leave' : (entry.leave_type === 'holiday' ? 'Holiday' : '');
      const row = [
        String(day),
        `${weekday}, ${dObj.toLocaleDateString('en-US',{ month:'long', day:'2-digit', year:'numeric'})}`,
        entry.location || (weekday==='Saturday' ? 'LTEH-Mumbai' : (weekday==='Sunday' ? '' : 'LTEH-Mumbai')),
        entry.quantity_assigned || '',
        entry.quantity_completed || '',
        entry.start_time || '',
        entry.end_time || '',
        hours ? hours.toFixed(2) : '0.00',
        entry.work_description || '',
        leaveType
      ];
  bodyRows.push(row);
    // Highlight weekends (Sat+Sun) like screenshot (only Sunday colored there, adapt both if needed)
    if (weekday === 'Sunday') weekendRowIndices.add(bodyRows.length-1);
    // Also highlight leave/holiday rows with same yellow bg in PDF
    if (entry.leave_type === 'leave' || entry.leave_type === 'holiday') weekendRowIndices.add(bodyRows.length-1);
    }

    // INFO TABLE (drawn manually for pixel control)
  // Use slightly smaller base font for the info block so content fits on one A3 page
  doc.setDrawColor(0); doc.setTextColor(0); doc.setFontSize(8.5); doc.setFont('helvetica','bold');
    const infoLeft = left; const infoWidth = pageWidth - left*2; const colW = infoWidth/4; const rowH = 20;
    function cell(txt,row,col,opts={}) {
      const x = infoLeft + col*colW; const cy = y + row*rowH; 
      doc.rect(x, cy, colW, rowH, 'S');
      doc.setFont('helvetica', opts.bold?'bold':'normal');
      doc.text(txt, x+4, cy+13, { baseline:'alphabetic' });
    }
    cell('Client Name :',0,0,{bold:true});
    doc.setFont('helvetica','normal'); doc.text('L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra', infoLeft+colW+4, y+13, { maxWidth: colW*2-8 });
    doc.rect(infoLeft+colW, y, colW*2, rowH, 'S');
    doc.setFillColor(255,255,255); doc.rect(infoLeft+colW*3, y, colW, rowH, 'F');
    doc.setFont('helvetica','bold');
    cell('Project Name:',1,0,{bold:true});
    doc.setFont('helvetica','normal'); doc.text('CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)', infoLeft+colW+4, y+rowH+13, { maxWidth: colW*2-8 });
    doc.rect(infoLeft+colW, y+rowH, colW*2, rowH, 'S');
    doc.setFillColor(255,255,255); doc.rect(infoLeft+colW*3, y+rowH, colW, rowH, 'F');
    doc.setFont('helvetica','bold');
    cell('LTEH PO Number & Date :',2,0,{bold:true});
    doc.setFont('helvetica','normal'); doc.text('TBA', infoLeft+colW+4, y+rowH*2+13);
    doc.rect(infoLeft+colW, y+rowH*2, colW, rowH, 'S');
    cell('Approved By:',2,2,{bold:true});
    doc.setFillColor(255,255,255); doc.rect(infoLeft+colW*3, y+rowH*2, colW, rowH, 'F');
    cell('Total Days :',3,0,{bold:true});
    doc.setFont('helvetica','normal'); doc.text(String(daysInMonth), infoLeft+colW+4, y+rowH*3+13);
    doc.rect(infoLeft+colW, y+rowH*3, colW, rowH, 'S');
    doc.setFont('helvetica','bold'); doc.text('Holidays:', infoLeft+colW*2+4, y+rowH*3+13);
    doc.rect(infoLeft+colW*2, y+rowH*3, colW, rowH, 'S');
    doc.setFont('helvetica','normal'); doc.text('4', infoLeft+colW*3+4, y+rowH*3+13);
    doc.rect(infoLeft+colW*3, y+rowH*3, colW, rowH, 'S');
    doc.setFont('helvetica','bold'); cell('Consumed Mhrs :',4,0,{bold:true});
    doc.setFont('helvetica','normal'); doc.text(String(Math.round(totalHours)), infoLeft+colW+4, y+rowH*4+13);
    doc.rect(infoLeft+colW, y+rowH*4, colW, rowH, 'S');
    doc.setFont('helvetica','bold'); doc.text('Month:', infoLeft+colW*2+4, y+rowH*4+13);
    doc.rect(infoLeft+colW*2, y+rowH*4, colW, rowH, 'S');
    doc.setFont('helvetica','normal'); doc.text(monthName, infoLeft+colW*3+4, y+rowH*4+13);
    doc.rect(infoLeft+colW*3, y+rowH*4, colW, rowH, 'S');
    // Approval rows
    doc.rect(infoLeft, y+rowH*5, colW*2, rowH, 'S');
  doc.setFont('helvetica','bold'); doc.text('SKETCHCOM', infoLeft+colW*2+4, y+rowH*5+13);
    doc.rect(infoLeft+colW*2, y+rowH*5, colW, rowH, 'S');
    doc.text('LTEH', infoLeft+colW*3+4, y+rowH*5+13);
    doc.rect(infoLeft+colW*3, y+rowH*5, colW, rowH, 'S');
    doc.text('Approved By: Subhash Kumar', infoLeft+colW*2+4, y+rowH*6+13);
    doc.rect(infoLeft, y+rowH*6, colW*2, rowH, 'S');
    doc.rect(infoLeft+colW*2, y+rowH*6, colW, rowH, 'S');
    doc.rect(infoLeft+colW*3, y+rowH*6, colW, rowH, 'S');
    doc.text('Signature', infoLeft+colW*2+4, y+rowH*7+13);
    doc.rect(infoLeft, y+rowH*7, colW*2, rowH, 'S');
    doc.rect(infoLeft+colW*2, y+rowH*7, colW, rowH, 'S');
    doc.rect(infoLeft+colW*3, y+rowH*7, colW, rowH, 'S');

  y += rowH*8 + 10; // move below info block

    // TABLE (autoTable)
    const head = [[
      'S.No','Day / Date','Location','Quantity Assigned','Quantity Completed','Start time','End Time','Hrs','Activity','Leave/Holiday'
    ], [ employeeName + ' (' + employeeId + ')', '', '', '', '', '', '', '', '', '' ]];

  // make sure totalHours is numeric before using toFixed
  totalHours = Number(totalHours) || 0;

  // Adjusted autoTable options for A3 single-page fit: slightly smaller font, tighter cell padding
  doc.autoTable({
      startY: y + 8,
      head: head,
      body: bodyRows.concat([[ '','', '', '', '', '', 'Total Hrs', (typeof totalHours === 'number' ? totalHours.toFixed(2) : String(totalHours)), '', '' ]]),
      theme: 'grid',
      styles: { 
        fontSize: 8, 
        cellPadding: 2.5, 
        halign: 'center', 
        valign: 'middle', 
        lineWidth: 0.25,
        minCellHeight: 16
      },
      columnStyles: {
        0: { cellWidth: 36 }, // S.No (slightly wider for numbers)
        1: { cellWidth: 180 }, // Day/Date (wider so the header shows better)
        2: { cellWidth: 130 }, // Location
        3: { cellWidth: 130 }, // Quantity Assigned
        4: { cellWidth: 130 }, // Quantity Completed
        5: { cellWidth: 72 }, // Start Time
        6: { cellWidth: 72 }, // End Time
        7: { cellWidth: 56 }, // Hours
        8: { cellWidth: 240 }, // Activity (still wide but slightly reduced to accommodate others)
        9: { cellWidth: 88 } // Leave/Holiday
      },
      headStyles: { 
        fillColor: [65,105,225], 
        textColor: 255, 
        fontStyle: 'bold', 
        lineWidth: 0.25,
        fontSize: 9
      },
      bodyStyles: { textColor: 0 },
      didParseCell: function(data) {
        if (data.section === 'head' && data.row.index === 1) {
          // merged row style for employee name - make white bg with bold black text per request
          data.cell.colSpan = 10;
          data.cell.styles.fillColor = [255,255,255];
          data.cell.styles.textColor = 0;
          data.cell.styles.halign = 'center';
          data.cell.styles.fontSize = 10;
          data.cell.styles.fontStyle = 'bold';
          data.cell.styles.cellPadding = 4;
        }
        if (data.section === 'body') {
          // Weekend coloring (Sunday) based on set
          const rowIdx = data.row.index;
          if (weekendRowIndices.has(rowIdx)) {
            data.cell.styles.fillColor = [255,243,205];
          }
          // Text wrapping for long content
          if (data.column.index === 3 || data.column.index === 4 || data.column.index === 8) {
            const text = data.cell.text;
            if (typeof text === 'string' && text.length > 60) {
              data.cell.styles.minCellHeight = 20;
            }
          }
        }
      },
      willDrawCell: function(data) {
        // Bold total row
        if (data.section === 'body' && data.row.index === bodyRows.length) {
          data.cell.styles.fillColor = [65,105,225];
          data.cell.styles.textColor = 255;
          data.cell.styles.fontStyle = 'bold';
          data.cell.styles.fontSize = 9;
        }
      },
      margin: { top: y, left: left, right: left, bottom: 12 },
      pageBreak: 'avoid',
      showHead: 'everyPage'
    });

    const fileName = 'Timesheet_' + employeeName.replace(/[^\w\s]/g,'') + '_' + currentMonth + '.pdf';
    doc.save(fileName);
  }

    function createProfessionalPDFContent() {
        const currentDate = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' });
        const monthName = new Date(currentMonth + '-01').toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
        
        // Calculate total hours
  let totalHours = 0;
        const [year, month] = currentMonth.split('-');
        const daysInMonth = new Date(year, month, 0).getDate();
        
        // Generate table rows for the month
        let tableRows = '';
        for (let day = 1; day <= daysInMonth; day++) {
            const date = year + '-' + month.padStart(2, '0') + '-' + day.toString().padStart(2, '0');
            const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
            const entry = timesheetData.find(e => e.work_date === date);
            
            const isWeekend = dayName === 'Saturday' || dayName === 'Sunday';
            const formattedDate = dayName + ', ' + new Date(date).toLocaleDateString('en-US', { month: 'long', day: '2-digit', year: 'numeric' });
            
      let hours = 0;
            if (entry && entry.start_time && entry.end_time) {
                const start = new Date(date + 'T' + entry.start_time);
                const end = new Date(date + 'T' + entry.end_time);
        hours = Math.max(0, ((end - start) / (1000 * 60 * 60)) - 1);
        hours = Number(hours) || 0;
        totalHours += hours;
            }

            const location = entry ? (entry.location || 'LTEH-Mumbai') : (isWeekend ? (dayName === 'Saturday' ? 'LTEH-Mumbai' : '') : 'LTEH-Mumbai');
            const quantityAssigned = entry ? (entry.quantity_assigned || '') : '';
            const quantityCompleted = entry ? (entry.quantity_completed || '') : '';
            const startTime = entry ? (entry.start_time || '') : '';
            const endTime = entry ? (entry.end_time || '') : '';
            const activity = entry ? (entry.work_description || '') : '';
            const leaveType = entry && entry.leave_type ? (entry.leave_type === 'leave' ? 'Leave' : 'Holiday') : '';

            const weekendStyle = isWeekend ? 'background-color: #fff3cd;' : '';

            tableRows += '<tr style="' + weekendStyle + '">' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + day + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + formattedDate + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + location + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + quantityAssigned + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + quantityCompleted + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + startTime + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + endTime + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + (hours > 0 ? hours.toFixed(2) : '0.00') + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: left; font-size: 8px;">' + activity + '</td>' +
                '<td style="border: 1px solid #333; padding: 3px; text-align: center; font-size: 8px;">' + leaveType + '</td>' +
                '</tr>';
        }

        return '<div style="font-family: Arial, sans-serif; width: 100%; font-size: 10px;">' +
            '<div style="background: #2c5e7c; color: white; text-align: center; padding: 10px; font-weight: bold; font-size: 16px; margin-bottom: 5px;">' +
            'SKETCHCOM Engineering &amp; Design Pvt. Ltd.' +
            '</div>' +
            '<div style="background: #c44820; color: white; text-align: center; padding: 8px; font-size: 14px; margin-bottom: 10px;">' +
            'PROGRESS REPORT &amp; TIMESHEET - Cutoff - ' + currentDate +
            '</div>' +
            '<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9px;">' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold; width: 20%;">Client Name :</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white; width: 40%;" colspan="2">L&amp;T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white; width: 40%;"></td>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Project Name:</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;" colspan="2">CRPO-160 (SPI INTOOLS &amp; NON-SMART DRAFTING)</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;"></td>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">LTEH PO Number &amp; Date :</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;">TBA</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Approved By:</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;"></td>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Total Days :</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;">30</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Holidays:</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;">4</td>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Consumed Mhrs :</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;">' + Math.round(totalHours) + '</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Month:</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;">' + monthName + '</td>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;" colspan="2"></td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">SKETCHCOM</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">LTEH</td>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;" colspan="2"></td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Approved By: Subhash Kumar</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Approved By:</td>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 5px; background: white;" colspan="2"></td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Signature</td>' +
            '<td style="border: 1px solid #333; padding: 5px; background: #2c5e7c; color: white; font-weight: bold;">Signature</td>' +
            '</tr>' +
            '</table>' +
            '<table style="width: 100%; border-collapse: collapse; font-size: 8px;">' +
            '<thead>' +
            '<tr>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">S.No</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Day / Date</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Location</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Quantity Assigned</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Quantity Completed</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Start time</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">End Time</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Hrs</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Activity</th>' +
            '<th style="border: 1px solid #333; padding: 4px; background: #2c5e7c; color: white; font-weight: bold;">Leave/Holiday</th>' +
            '</tr>' +
            '<tr>' +
            '<td style="border: 1px solid #333; padding: 4px; background: #fff3cd; color: #000; font-weight: bold; font-size: 9px;" colspan="10">' + employeeName + ' (' + employeeId + ')</td>' +
            '</tr>' +
            '</thead>' +
            '<tbody>' +
            tableRows +
            '<tr style="background: #2c5e7c; color: white; font-weight: bold;">' +
            '<td style="border: 1px solid #333; padding: 4px; font-size: 9px;" colspan="7">Total Hrs</td>' +
            '<td style="border: 1px solid #333; padding: 4px; font-size: 9px;">' + (typeof totalHours === 'number' ? totalHours.toFixed(2) : String(totalHours)) + '</td>' +
            '<td style="border: 1px solid #333; padding: 4px;" colspan="2"></td>' +
            '</tr>' +
            '</tbody>' +
            '</table>' +
            '</div>';
    }
  </script>
</body>
</html> 
