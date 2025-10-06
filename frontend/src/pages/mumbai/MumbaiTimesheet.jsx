import React, { useState, useEffect, useRef } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { 
  getMonthlyTimesheet,
  saveTimesheetEntry,
  submitTimesheet as submitTimesheetAPI
} from '../../services/timesheetService';
import TimePicker from '../../components/TimePicker';
import './MumbaiTimesheet.css';

const MumbaiTimesheet = () => {
  const navigate = useNavigate();
  const { employeeData, logoutEmployee } = useAuth();
  
  const [currentMonth, setCurrentMonth] = useState(() => {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
  });
  const [timesheetData, setTimesheetData] = useState([]);
  const [totalHours, setTotalHours] = useState(0);
  const [loading, setLoading] = useState(false);
  const [showTimePicker, setShowTimePicker] = useState(false);
  const [timePickerData, setTimePickerData] = useState({ date: '', field: '', currentValue: '' });
  const autoSaveTimeout = useRef(null);

  // Employee work details with defaults
  const clientName = employeeData?.client_name || 'L&T Energy Hydrocarbon (LTEH), Offshore, Mumbai, Maharashtra';
  const projectName = employeeData?.project_name || 'CRPO-160 (SPI INTOOLS & NON-SMART DRAFTING)';
  const poNumber = employeeData?.po_number || 'TBA';
  const role = employeeData?.role || 'SPI Lead';

  useEffect(() => {
    loadTimesheet();
  }, [currentMonth]);

  const loadTimesheet = async () => {
    setLoading(true);
    try {
      const result = await getMonthlyTimesheet(currentMonth);
      if (result.success) {
        setTimesheetData(result.entries || []);
        calculateTotalHours(result.entries || []);
      }
    } catch (error) {
      console.error('Error loading timesheet:', error);
    } finally {
      setLoading(false);
    }
  };

  const isRowFrozen = (date) => {
    const now = new Date();
    const currentHour = now.getHours();
    const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    
    const rowDate = new Date(date + 'T00:00:00');
    const today = new Date(todayStr + 'T00:00:00');
    
    if (rowDate < today) return true;
    if (rowDate.getTime() === today.getTime() && currentHour >= 18) return true;
    
    return false;
  };

  const formatTime12Hour = (time24) => {
    if (!time24) return '';
    const [hours, minutes] = time24.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const hour12 = hour % 12 || 12;
    return `${hour12}:${minutes} ${ampm}`;
  };

  const convertTo24Hour = (time12) => {
    if (!time12) return '';
    const [time, period] = time12.split(' ');
    const [hours, minutes] = time.split(':');
    let hour24 = parseInt(hours);
    
    if (period === 'PM' && hour24 !== 12) hour24 += 12;
    if (period === 'AM' && hour24 === 12) hour24 = 0;
    
    return `${hour24.toString().padStart(2, '0')}:${minutes}`;
  };

  const calculateHours = (startTime, endTime) => {
    if (!startTime || !endTime) return 0;
    const start = new Date(`2000-01-01T${startTime}`);
    const end = new Date(`2000-01-01T${endTime}`);
    const hours = Math.max(0, ((end - start) / 3600000) - 1);
    return hours;
  };

  const calculateTotalHours = (entries) => {
    let total = 0;
    entries.forEach(entry => {
      if (entry.start_time && entry.end_time && !entry.leave_type) {
        total += calculateHours(entry.start_time, entry.end_time);
      }
    });
    setTotalHours(total);
  };

  const updateEntry = (date, field, value) => {
    if (isRowFrozen(date)) {
      console.log('Cannot update frozen row:', date);
      return;
    }

    setTimesheetData(prev => {
      const newData = [...prev];
      let entry = newData.find(e => e.work_date === date);
      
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
        newData.push(entry);
      }
      
      entry[field] = value;
      
      // Recalculate hours if time changed
      if (field === 'start_time' || field === 'end_time') {
        entry.hours_worked = calculateHours(entry.start_time, entry.end_time);
      }
      
      calculateTotalHours(newData);
      return newData;
    });

    // Auto-save after 1 second
    if (autoSaveTimeout.current) {
      clearTimeout(autoSaveTimeout.current);
    }
    autoSaveTimeout.current = setTimeout(() => {
      saveTimesheetData();
    }, 1000);
  };

  const handleLeaveHoliday = (date, leaveType) => {
    if (isRowFrozen(date)) {
      const now = new Date();
      const rowDate = new Date(date + 'T00:00:00');
      const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
      const today = new Date(todayStr + 'T00:00:00');
      
      if (rowDate < today) {
        alert('This date has passed and cannot be edited.');
      } else if (rowDate.getTime() === today.getTime()) {
        alert("Today's timesheet is frozen after 6 PM. You can edit tomorrow's date onwards.");
      }
      return;
    }

    setTimesheetData(prev => {
      const newData = [...prev];
      let entry = newData.find(e => e.work_date === date);
      
      if (!entry) {
        entry = {
          work_date: date,
          location: '',
          quantity_assigned: '',
          quantity_completed: '',
          start_time: '',
          end_time: '',
          work_description: '',
          hours_worked: 0,
          leave_type: leaveType
        };
        newData.push(entry);
      } else {
        entry.leave_type = leaveType;
        
        if (leaveType === 'leave' || leaveType === 'holiday') {
          // Clear all fields
          entry.location = '';
          entry.quantity_assigned = '';
          entry.quantity_completed = '';
          entry.start_time = '';
          entry.end_time = '';
          entry.work_description = '';
          entry.hours_worked = 0;
        } else {
          // Reset to default location for weekdays
          const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
          const isWeekend = dayName === 'Saturday' || dayName === 'Sunday';
          if (!isWeekend) {
            entry.location = 'LTEH-Mumbai';
          }
        }
      }
      
      calculateTotalHours(newData);
      return newData;
    });

    // Save immediately
    setTimeout(() => saveTimesheetData(), 100);
  };

  const saveTimesheetData = async () => {
    try {
      const entriesToSave = timesheetData.filter(entry => 
        entry.location || entry.quantity_assigned || entry.quantity_completed || 
        entry.start_time || entry.end_time || entry.work_description || entry.leave_type
      );
      
      for (const entry of entriesToSave) {
        await saveTimesheetEntry({
          work_date: entry.work_date,
          location: entry.location || '',
          quantity_assigned: entry.quantity_assigned || '',
          quantity_completed: entry.quantity_completed || '',
          start_time: entry.start_time || '',
          end_time: entry.end_time || '',
          work_description: entry.work_description || '',
          hours_worked: entry.hours_worked || 0,
          leave_type: entry.leave_type || ''
        });
      }
    } catch (error) {
      console.error('Error saving timesheet:', error);
    }
  };

  const handleTimeClick = (date, field, currentValue) => {
    if (isRowFrozen(date)) return;
    
    const entry = timesheetData.find(e => e.work_date === date);
    if (entry && (entry.leave_type === 'leave' || entry.leave_type === 'holiday')) return;
    
    setTimePickerData({ date, field, currentValue });
    setShowTimePicker(true);
  };

  const handleTimeSelect = (time12Hour) => {
    const time24Hour = convertTo24Hour(time12Hour);
    updateEntry(timePickerData.date, timePickerData.field, time24Hour);
    setShowTimePicker(false);
  };

  const handleSubmit = async () => {
    if (!window.confirm('Are you sure you want to submit this timesheet? You will not be able to edit it after submission.')) {
      return;
    }

    try {
      const result = await submitTimesheetAPI(currentMonth);
      if (result.success) {
        alert('Timesheet submitted successfully!');
        loadTimesheet();
      } else {
        alert('Error submitting timesheet: ' + result.message);
      }
    } catch (error) {
      alert('Error submitting timesheet: ' + error.message);
    }
  };

  const generateTableRows = () => {
    const [year, month] = currentMonth.split('-');
    const daysInMonth = new Date(year, month, 0).getDate();
    const rows = [];

    for (let day = 1; day <= daysInMonth; day++) {
      const date = `${year}-${month.padStart(2, '0')}-${day.toString().padStart(2, '0')}`;
      const dayName = new Date(date).toLocaleDateString('en-US', { weekday: 'long' });
      const entry = timesheetData.find(e => e.work_date === date);
      
      const isSunday = dayName === 'Sunday';
      const isWeekend = dayName === 'Saturday' || dayName === 'Sunday';
      const isFrozen = isRowFrozen(date);
      
      const leaveType = entry?.leave_type || '';
      const isLeaveOrHoliday = leaveType === 'leave' || leaveType === 'holiday';
      
      let hours = 0;
      if (entry && entry.start_time && entry.end_time && !isLeaveOrHoliday) {
        hours = calculateHours(entry.start_time, entry.end_time);
      }
      
      const locationValue = isLeaveOrHoliday ? '' : (entry?.location || (isWeekend ? (dayName === 'Saturday' ? 'LTEH-Mumbai' : '') : 'LTEH-Mumbai'));
      const quantityAssignedValue = isLeaveOrHoliday ? '' : (entry?.quantity_assigned || '');
      const quantityCompletedValue = isLeaveOrHoliday ? '' : (entry?.quantity_completed || '');
      const startTimeValue = isLeaveOrHoliday ? '' : (entry?.start_time || '');
      const endTimeValue = isLeaveOrHoliday ? '' : (entry?.end_time || '');
      const activityValue = isLeaveOrHoliday ? '' : (entry?.work_description || '');
      
      let rowClass = '';
      if (isFrozen) {
        rowClass = 'frozen-row';
      } else if (leaveType === 'leave') {
        rowClass = 'leave-row';
      } else if (leaveType === 'holiday') {
        rowClass = 'holiday-row';
      } else if (isSunday) {
        rowClass = 'sunday';
      }
      
      const isDisabled = isSunday || isLeaveOrHoliday || isFrozen;
      
      rows.push(
        <tr key={date} className={rowClass} data-date={date}>
          <td>{day}</td>
          <td>{dayName}, {new Date(date).toLocaleDateString('en-US', { month: 'long', day: '2-digit', year: 'numeric' })}</td>
          <td>
            <input 
              type="text" 
              className="editable-input" 
              value={locationValue}
              onChange={(e) => updateEntry(date, 'location', e.target.value)}
              readOnly={isDisabled}
              style={isDisabled ? { background: '#e9ecef', cursor: 'not-allowed' } : {}}
              title={isFrozen ? 'This date is frozen and cannot be edited' : ''}
            />
          </td>
          <td>
            <textarea 
              className="editable-textarea"
              value={quantityAssignedValue}
              onChange={(e) => updateEntry(date, 'quantity_assigned', e.target.value)}
              readOnly={isDisabled}
              style={isDisabled ? { background: '#e9ecef', cursor: 'not-allowed' } : {}}
              title={isFrozen ? 'This date is frozen and cannot be edited' : ''}
            />
          </td>
          <td>
            <textarea 
              className="editable-textarea"
              value={quantityCompletedValue}
              onChange={(e) => updateEntry(date, 'quantity_completed', e.target.value)}
              readOnly={isDisabled}
              style={isDisabled ? { background: '#e9ecef', cursor: 'not-allowed' } : {}}
              title={isFrozen ? 'This date is frozen and cannot be edited' : ''}
            />
          </td>
          <td>
            <div className="time-input-wrapper">
              <input 
                type="text"
                className="editable-input time-input"
                value={startTimeValue ? formatTime12Hour(startTimeValue) : ''}
                onClick={() => handleTimeClick(date, 'start_time', startTimeValue)}
                readOnly
                style={isDisabled ? { background: '#e9ecef', cursor: 'not-allowed' } : { cursor: 'pointer' }}
                title={isFrozen ? 'This date is frozen and cannot be edited' : 'Click to select start time'}
                placeholder="Select time"
              />
              <span className="clock-icon">🕐</span>
            </div>
          </td>
          <td>
            <div className="time-input-wrapper">
              <input 
                type="text"
                className="editable-input time-input"
                value={endTimeValue ? formatTime12Hour(endTimeValue) : ''}
                onClick={() => handleTimeClick(date, 'end_time', endTimeValue)}
                readOnly
                style={isDisabled ? { background: '#e9ecef', cursor: 'not-allowed' } : { cursor: 'pointer' }}
                title={isFrozen ? 'This date is frozen and cannot be edited' : 'Click to select end time'}
                placeholder="Select time"
              />
              <span className="clock-icon">🕐</span>
            </div>
          </td>
          <td id={`hours-${date}`}>{isLeaveOrHoliday ? '0.00' : (hours > 0 ? hours.toFixed(2) : '0.00')}</td>
          <td>
            <textarea 
              className="editable-textarea"
              value={activityValue}
              onChange={(e) => updateEntry(date, 'work_description', e.target.value)}
              readOnly={isDisabled}
              style={isDisabled ? { background: '#e9ecef', cursor: 'not-allowed' } : {}}
              title={isFrozen ? 'This date is frozen and cannot be edited' : ''}
            />
          </td>
          <td>
            <select 
              className="leave-holiday-select"
              value={leaveType}
              onChange={(e) => handleLeaveHoliday(date, e.target.value)}
              disabled={isSunday || isFrozen}
              style={(isSunday || isFrozen) ? { background: '#e9ecef', cursor: 'not-allowed' } : {}}
              title={isFrozen ? 'This date is frozen and cannot be edited' : ''}
            >
              <option value="">None</option>
              <option value="leave">Leave</option>
              <option value="holiday">Holiday</option>
            </select>
          </td>
        </tr>
      );
    }
    
    return rows;
  };

  return (
    <div className="container">
      {/* Header */}
      <div className="header-section">
        <div className="header">
          SKETCHCOM Engineering & Design Pvt. Ltd. - Progress Report & Timesheet
        </div>
        <div className="report-header">
          Cutoff Date: {new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' })}
        </div>
      </div>

      {/* Project Info Section */}
      <div className="header-section project-info-section">
        <div className="info-row">
          <div className="info-label">Client Name:</div>
          <div className="info-value" style={{ gridColumn: 'span 5' }}>{clientName}</div>
        </div>
        <div className="info-row">
          <div className="info-label">Project Name:</div>
          <div className="info-value" style={{ gridColumn: 'span 5' }}>{projectName}</div>
        </div>
        <div className="info-row">
          <div className="info-label">LTEH PO Number & Date:</div>
          <div className="info-value" style={{ gridColumn: 'span 5' }}>{poNumber}</div>
        </div>
        <div className="info-row">
          <div className="info-label">Employee Name:</div>
          <div className="info-value">{employeeData?.name}</div>
          <div className="info-label">Employee ID:</div>
          <div className="info-value">{employeeData?.employee_id}</div>
          <div className="info-label">Location:</div>
          <div className="info-value">{employeeData?.location}</div>
        </div>
        <div className="info-row">
          <div className="info-label">Role:</div>
          <div className="info-value">{role}</div>
          <div className="info-label">Month:</div>
          <div className="info-value">
            <input 
              type="month"
              value={currentMonth}
              onChange={(e) => setCurrentMonth(e.target.value)}
              className="month-selector"
            />
          </div>
          <div className="info-label company-header">SKETCHCOM</div>
          <div className="info-label company-header">LTEH</div>
        </div>
      </div>

      {/* Timesheet Table */}
      <div className="table-container">
        <table className="timesheet-table">
          <thead>
            <tr>
              <th>S.No</th>
              <th>Day / Date</th>
              <th>Location</th>
              <th>Quantity Assigned</th>
              <th>Quantity Completed</th>
              <th>Start time</th>
              <th>End Time</th>
              <th>Mhrs</th>
              <th>Activity</th>
              <th>Leave/Holiday</th>
            </tr>
          </thead>
          <tbody id="timesheetTableBody">
            {loading ? (
              <tr>
                <td colSpan="10" style={{ textAlign: 'center', padding: '20px' }}>Loading...</td>
              </tr>
            ) : (
              generateTableRows()
            )}
          </tbody>
          <tfoot>
            <tr>
              <td colSpan="7" style={{ textAlign: 'right', fontWeight: 'bold', paddingRight: '10px' }}>Total Hours:</td>
              <td id="totalHours" style={{ fontWeight: 'bold' }}>{totalHours.toFixed(2)}</td>
              <td colSpan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>

      {/* Footer Actions */}
      <div className="footer-actions">
        <button className="btn-submit" onClick={handleSubmit}>Submit Timesheet</button>
        <button className="btn-logout" onClick={logoutEmployee}>Logout</button>
      </div>

      {/* Time Picker Modal */}
      {showTimePicker && (
        <TimePicker
          currentValue={timePickerData.currentValue}
          onSelect={handleTimeSelect}
          onClose={() => setShowTimePicker(false)}
        />
      )}
    </div>
  );
};

export default MumbaiTimesheet;
