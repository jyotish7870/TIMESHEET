import jsPDF from 'jspdf';
import 'jspdf-autotable';

/**
 * PDF Generator Utilities
 * 
 * Port of PDF generation logic from admin/panel.php
 * 
 * Functions:
 * 1. generateBulkPDF(employeesData, month) - Generate multi-page PDF for multiple employees
 * 2. generateEmployeePage(doc, employee, timesheetData, month) - Generate single employee page
 * 3. generateSinglePDF(employee, timesheetData, month) - Generate PDF for single employee
 */

/**
 * Generate bulk PDF for multiple employees
 * @param {Array} employeesData - Array of {employee, entries}
 * @param {string} month - YYYY-MM format
 */
export const generateBulkPDF = async (employeesData, month) => {
  // Use the imported constructor directly; window.jspdf may be undefined in bundlers
  const doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a3' });
  
  let isFirstPage = true;
  
  for (const empData of employeesData) {
    if (!isFirstPage) doc.addPage();
    isFirstPage = false;
    generateEmployeePage(doc, empData.employee, empData.entries, month);
  }
  
  // Generate filename
  const employeeNames = employeesData.map(e => e.employee.name).join(', ');
  const downloadDate = new Date().toLocaleDateString('en-GB').replace(/\//g, '-');
  const shortNames = employeeNames.length > 50 ? employeeNames.substring(0, 50) + '...' : employeeNames;
  const fileName = `Timesheet_${shortNames}_${downloadDate}.pdf`;
  
  doc.save(fileName);
};

/**
 * Generate a single employee's timesheet page
 * @param {jsPDF} doc - jsPDF document instance
 * @param {Object} employee - Employee data
 * @param {Array} timesheetData - Timesheet entries
 * @param {string} month - YYYY-MM format
 */
export const generateEmployeePage = (doc, employee, timesheetData, currentMonth) => {
  const pageWidth = doc.internal.pageSize.getWidth();
  const left = 18;
  let y = 18;

  // Employee details with defaults
  const employeeName = employee.name;
  const employeeId = employee.employee_id;
  const clientName = employee.client_name || 'L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra';
  const projectName = employee.project_name || 'CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)';
  const poNumber = employee.po_number || 'TBA';
  const role = employee.role || 'SPI Lead';

  // Parse month and generate table data
  const [yr, mo] = currentMonth.split('-');
  const monthName = new Date(currentMonth + '-01').toLocaleDateString('en-GB', { month: 'short', year: '2-digit' });
  const daysInMonth = new Date(yr, mo, 0).getDate();
  
  let totalHours = 0;
  const bodyRows = [];
  const weekendRowIndices = new Set();

  // Generate rows for each day of the month
  for (let day = 1; day <= daysInMonth; day++) {
    const dateStr = `${yr}-${mo.padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    const dObj = new Date(dateStr);
    const weekday = dObj.toLocaleDateString('en-US', { weekday: 'long' });
    
    const entry = timesheetData.find(e => e.work_date === dateStr) || {};
    
    let hours = 0;
    if (entry.start_time && entry.end_time) {
      const start = new Date(dateStr + 'T' + entry.start_time);
      const end = new Date(dateStr + 'T' + entry.end_time);
      hours = Math.max(0, ((end - start) / 3600000) - 1);
      totalHours += hours;
    }
    
    const leaveType = entry.leave_type === 'leave' ? 'Leave' : 
                      (entry.leave_type === 'holiday' ? 'Holiday' : '');
    
    bodyRows.push([
      String(day),
      `${weekday}, ${dObj.toLocaleDateString('en-US', { month: 'long', day: '2-digit', year: 'numeric' })}`,
      entry.location || (weekday === 'Saturday' ? 'LTEH-Mumbai' : (weekday === 'Sunday' ? '' : 'LTEH-Mumbai')),
      entry.quantity_assigned || '',
      entry.quantity_completed || '',
      entry.start_time || '',
      entry.end_time || '',
      hours ? hours.toFixed(2) : '0.00',
      entry.work_description || '',
      leaveType
    ]);
    
    if (weekday === 'Sunday' || leaveType) {
      weekendRowIndices.add(bodyRows.length - 1);
    }
  }

  // ========== PDF HEADER - EXACT MATCH TO ORIGINAL ==========
  
  // Main header bar - Dark Blue
  doc.setFillColor(52, 73, 94); // #34495e
  doc.rect(left, y, pageWidth - left * 2, 45, 'F');
  
  // Add circular logo (try to load from assets)
  try {
    const logoX = left + 20;
    const logoY = y + 7;
    const logoSize = 32;
    
    // White circle background
    doc.setFillColor(255, 255, 255);
    doc.circle(logoX + logoSize / 2, logoY + logoSize / 2, logoSize / 2, 'F');
    
    // Try to add logo image (will work if logo is properly imported)
    // If logo fails to load, the catch will create a fallback
    doc.addImage('../assets/images/image/logo.png', 'PNG', logoX + 2, logoY + 2, logoSize - 4, logoSize - 4);
  } catch (e) {
    // Fallback: Circle with "S"
    const logoX = left + 20;
    const logoY = y + 7;
    const logoSize = 32;
    doc.setFillColor(255, 255, 255);
    doc.circle(logoX + logoSize / 2, logoY + logoSize / 2, logoSize / 2, 'F');
    doc.setTextColor(52, 73, 94);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(18);
    doc.text('S', logoX + logoSize / 2, logoY + logoSize / 2 + 4, { align: 'center' });
  }
  
  // Company name
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(18);
  doc.text('SKETCHCOM Engineering & Design Pvt. Ltd.', left + 70, y + 18);
  
  // Location details
  doc.setFontSize(9);
  doc.setFont('helvetica', 'normal');
  doc.setTextColor(220, 220, 220);
  doc.text('Faridabad – Mumbai – Bangalore – Dubai (UAE)', left + 70, y + 32);
  
  y += 45;

  // Second header bar - Medium Blue
  doc.setFillColor(74, 109, 167); // #4a6da7
  doc.rect(left, y, pageWidth - left * 2, 28, 'F');
  
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(14);
  const cutoffDate = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' });
  doc.text('PROGRESS REPORT & TIMESHEET', pageWidth / 2, y + 12, { align: 'center' });
  
  doc.setFontSize(9);
  doc.setFont('helvetica', 'normal');
  doc.text('Cutoff Date: ' + cutoffDate, pageWidth / 2, y + 21, { align: 'center' });
  
  y += 30;

  // ========== INFO TABLE ==========
  doc.setDrawColor(51, 51, 51);
  doc.setLineWidth(0.5);
  doc.setFontSize(9);
  
  const infoLeft = left;
  const infoWidth = pageWidth - left * 2;
  const labelWidth = 150;
  const valueWidth = infoWidth - labelWidth;
  const rowH = 18;

  // Calculate holidays
  let holidayCount = 0;
  for (let i = 0; i < bodyRows.length; i++) {
    const r = bodyRows[i];
    const leave = r[9];
    const dayDesc = r[1];
    if (leave === 'Holiday' || leave === 'Leave' || dayDesc.startsWith('Sunday,')) {
      holidayCount++;
    }
  }

  // Row 1: Client Name
  doc.setFillColor(52, 73, 94);
  doc.rect(infoLeft, y, labelWidth, rowH, 'FD');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.text('Client Name :', infoLeft + 5, y + 12);
  doc.setFillColor(255, 255, 255);
  doc.rect(infoLeft + labelWidth, y, valueWidth, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'normal');
  doc.text(clientName, infoLeft + labelWidth + 5, y + 12, { maxWidth: valueWidth - 8 });
  y += rowH;

  // Row 2: Project Name
  doc.setFillColor(52, 73, 94);
  doc.rect(infoLeft, y, labelWidth, rowH, 'FD');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.text('Project Name:', infoLeft + 5, y + 12);
  doc.setFillColor(255, 255, 255);
  doc.rect(infoLeft + labelWidth, y, valueWidth, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'normal');
  doc.text(projectName, infoLeft + labelWidth + 5, y + 12, { maxWidth: valueWidth - 8 });
  y += rowH;

  // Row 3: PO Number
  doc.setFillColor(52, 73, 94);
  doc.rect(infoLeft, y, labelWidth, rowH, 'FD');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.text('LTEH PO Number & Date :', infoLeft + 5, y + 12);
  doc.setFillColor(255, 255, 255);
  doc.rect(infoLeft + labelWidth, y, valueWidth, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'normal');
  doc.text(poNumber, infoLeft + labelWidth + 5, y + 12);
  y += rowH;

  // Complex multi-column rows
  const colW = infoWidth / 3;
  const innerLabelW = 110;
  const rightSubW = colW / 2;
  const midLeft = infoLeft + colW;
  const rightLeft = infoLeft + 2 * colW;

  // Row 4: Total Days | Holidays | SKETCHCOM | LTEH
  doc.setFillColor(52, 73, 94);
  doc.rect(infoLeft, y, innerLabelW, rowH, 'FD');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.text('Total Days :', infoLeft + 5, y + 12);
  doc.setFillColor(255, 255, 255);
  doc.rect(infoLeft + innerLabelW, y, colW - innerLabelW, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'normal');
  doc.text(String(daysInMonth), infoLeft + innerLabelW + 5, y + 12);

  doc.setFillColor(52, 73, 94);
  doc.rect(midLeft, y, innerLabelW, rowH, 'FD');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.text('Holidays :', midLeft + 5, y + 12);
  doc.setFillColor(255, 255, 255);
  doc.rect(midLeft + innerLabelW, y, colW - innerLabelW, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'normal');
  doc.text(String(holidayCount), midLeft + innerLabelW + 5, y + 12);

  doc.setFillColor(255, 255, 255);
  doc.rect(rightLeft, y, rightSubW, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'bold');
  doc.text('SKETCHCOM', rightLeft + (rightSubW / 2), y + 12, { align: 'center' });

  doc.setFillColor(255, 255, 255);
  doc.rect(rightLeft + rightSubW, y, rightSubW, rowH, 'FD');
  doc.text('LTEH', rightLeft + rightSubW + (rightSubW / 2), y + 12, { align: 'center' });
  y += rowH;

  // Row 5: Consumed Mhrs | Month | Approved By sections
  doc.setFillColor(52, 73, 94);
  doc.rect(infoLeft, y, innerLabelW, rowH, 'FD');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.text('Consumed Mhrs :', infoLeft + 5, y + 12);
  doc.setFillColor(255, 255, 255);
  doc.rect(infoLeft + innerLabelW, y, colW - innerLabelW, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'normal');
  doc.text(String(Math.round(totalHours)), infoLeft + innerLabelW + 5, y + 12);

  doc.setFillColor(52, 73, 94);
  doc.rect(midLeft, y, innerLabelW, rowH, 'FD');
  doc.setTextColor(255, 255, 255);
  doc.setFont('helvetica', 'bold');
  doc.text('Month :', midLeft + 5, y + 12);
  doc.setFillColor(255, 255, 255);
  doc.rect(midLeft + innerLabelW, y, colW - innerLabelW, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'normal');
  doc.text(monthName, midLeft + innerLabelW + 5, y + 12);

  doc.setFillColor(255, 255, 255);
  doc.rect(rightLeft, y, rightSubW, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(7);
  doc.text('Approved By:', rightLeft + (rightSubW / 2), y + 7, { align: 'center' });
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(8);
  doc.text('Subhash Kumar', rightLeft + (rightSubW / 2), y + 14, { align: 'center' });
  doc.setFontSize(9);

  doc.setFillColor(255, 255, 255);
  doc.rect(rightLeft + rightSubW, y, rightSubW, rowH, 'FD');
  doc.setFont('helvetica', 'bold');
  doc.text('Approved By:', rightLeft + rightSubW + (rightSubW / 2), y + 12, { align: 'center' });
  y += rowH;

  // Row 6: Signature sections
  doc.setFillColor(255, 255, 255);
  doc.rect(infoLeft, y, colW, rowH, 'FD');
  doc.setFillColor(255, 255, 255);
  doc.rect(midLeft, y, colW, rowH, 'FD');
  doc.setFillColor(255, 255, 255);
  doc.rect(rightLeft, y, rightSubW, rowH, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFont('helvetica', 'bold');
  doc.text('Signature', rightLeft + (rightSubW / 2), y + 12, { align: 'center' });
  doc.setFillColor(255, 255, 255);
  doc.rect(rightLeft + rightSubW, y, rightSubW, rowH, 'FD');
  doc.text('Signature', rightLeft + rightSubW + (rightSubW / 2), y + 12, { align: 'center' });
  y += rowH + 10;

  // Employee name row with yellow background
  doc.setFillColor(255, 243, 205);
  doc.rect(left, y, pageWidth - left * 2, 18, 'FD');
  doc.setTextColor(0, 0, 0);
  doc.setFontSize(11);
  doc.setFont('helvetica', 'bold');
  doc.text('Mr. ' + employeeName + ' (' + role + ')', pageWidth / 2, y + 12, { align: 'center' });
  y += 20;

  // ========== TIMESHEET TABLE ==========
  doc.autoTable({
    startY: y,
    head: [['S.No', 'Day / Date', 'Location', 'Quantity Assigned', 'Quantity Completed', 'Start time', 'End Time', 'Mhrs', 'Activity', 'Leave/Holiday']],
    body: bodyRows.concat([
      [{ content: `Total Hrs: ${totalHours.toFixed(2)}`, colSpan: 10, styles: { halign: 'center', fontStyle: 'bold', textColor: [0, 0, 0] } }]
    ]),
    theme: 'grid',
    styles: { fontSize: 8, cellPadding: 2.5, halign: 'center', valign: 'middle', lineWidth: 0.25, minCellHeight: 16 },
    columnStyles: {
      0: { cellWidth: 36 },
      1: { cellWidth: 180 },
      2: { cellWidth: 130 },
      3: { cellWidth: 130 },
      4: { cellWidth: 130 },
      5: { cellWidth: 72 },
      6: { cellWidth: 72 },
      7: { cellWidth: 56 },
      8: { cellWidth: 240 },
      9: { cellWidth: 88 }
    },
    headStyles: { fillColor: [47, 79, 79], textColor: 255, fontStyle: 'bold', lineWidth: 0.25, fontSize: 9 },
    bodyStyles: { textColor: 0 },
    didParseCell: function (data) {
      if (data.section === 'body') {
        if (weekendRowIndices.has(data.row.index)) {
          data.cell.styles.fillColor = [255, 243, 205];
        }
        if ([3, 4, 8].includes(data.column.index) && data.cell.text[0] && data.cell.text[0].length > 60) {
          data.cell.styles.minCellHeight = 20;
        }
      }
    },
    willDrawCell: function (data) {
      if (data.section === 'body' && data.row.index === bodyRows.length) {
        data.cell.styles.fillColor = [47, 79, 79];
        data.cell.styles.textColor = 255;
        data.cell.styles.fontStyle = 'bold';
        data.cell.styles.fontSize = 9;
      }
    },
    margin: { top: y, left: left, right: left, bottom: 12 },
    pageBreak: 'avoid',
    showHead: 'everyPage'
  });
};

/**
 * Generate PDF for single employee (used in employee view)
 * @param {Object} employee - Employee data
 * @param {Array} timesheetData - Timesheet entries
 * @param {string} month - YYYY-MM format
 */
export const generateSinglePDF = (employee, timesheetData, month) => {
  const doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a3' });
  
  generateEmployeePage(doc, employee, timesheetData, month);
  
  const monthName = new Date(month + '-01').toLocaleDateString('en-GB', { month: 'short', year: '2-digit' });
  const fileName = `Timesheet_${employee.name}_${monthName}.pdf`;
  
  doc.save(fileName);
};

/**
 * Format time to 12-hour format
 * @param {string} time24 - Time in 24-hour format (HH:MM)
 * @returns {string} Time in 12-hour format (HH:MM AM/PM)
 */
export const formatTime12Hour = (time24) => {
  if (!time24) return '';
  
  const [hours, minutes] = time24.split(':');
  const hour = parseInt(hours);
  const ampm = hour >= 12 ? 'PM' : 'AM';
  const hour12 = hour % 12 || 12;
  
  return `${hour12}:${minutes} ${ampm}`;
};

/**
 * Convert 12-hour time to 24-hour format
 * @param {string} time12 - Time in 12-hour format
 * @returns {string} Time in 24-hour format
 */
export const formatTime24Hour = (time12) => {
  if (!time12) return '';
  
  const [time, period] = time12.split(' ');
  const [hours, minutes] = time.split(':');
  let hour24 = parseInt(hours);
  
  if (period === 'PM' && hour24 !== 12) hour24 += 12;
  if (period === 'AM' && hour24 === 12) hour24 = 0;
  
  return `${hour24.toString().padStart(2, '0')}:${minutes}`;
};

/**
 * Calculate hours worked
 * @param {string} startTime - Start time in 24-hour format
 * @param {string} endTime - End time in 24-hour format
 * @returns {number} Hours worked (minus 1 hour break)
 */
export const calculateHours = (startTime, endTime) => {
  if (!startTime || !endTime) return 0;
  
  const [startHour, startMin] = startTime.split(':').map(Number);
  const [endHour, endMin] = endTime.split(':').map(Number);
  
  const startMinutes = startHour * 60 + startMin;
  const endMinutes = endHour * 60 + endMin;
  
  const diffMinutes = endMinutes - startMinutes;
  const hours = (diffMinutes / 60) - 1; // Subtract 1 hour for break
  
  return Math.max(0, hours);
};

/**
 * Check if a date's timesheet row should be frozen
 * @param {string} date - Date in YYYY-MM-DD format
 * @returns {boolean} True if row should be frozen
 */
export const isRowFrozen = (date) => {
  const now = new Date();
  const currentHour = now.getHours();
  
  const todayStr = now.getFullYear() + '-' + 
                  String(now.getMonth() + 1).padStart(2, '0') + '-' + 
                  String(now.getDate()).padStart(2, '0');
  
  const rowDate = new Date(date + 'T00:00:00');
  const today = new Date(todayStr + 'T00:00:00');
  
  // If row date is before today, freeze it
  if (rowDate < today) {
    return true;
  }
  
  // If row date is today AND it's after 6 PM (18:00), freeze it
  if (rowDate.getTime() === today.getTime() && currentHour >= 18) {
    return true;
  }
  
  return false;
};

/**
 * Get days in month
 * @param {number} year
 * @param {number} month - 1-12
 * @returns {number} Number of days in month
 */
export const getDaysInMonth = (year, month) => {
  return new Date(year, month, 0).getDate();
};
