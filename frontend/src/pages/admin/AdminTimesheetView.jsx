import React, { useState, useEffect } from 'react';
import { useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { getTimesheetData } from '../../services/timesheetService';
import { getEmployeeDetails } from '../../services/employeeService';
import { generateSinglePDF } from '../../utils/pdfGenerator';
import './AdminTimesheetView.css';

const AdminTimesheetView = () => {
  const { employeeId } = useParams();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const { logoutAdmin } = useAuth();
  
  const [employee, setEmployee] = useState(null);
  const [timesheetData, setTimesheetData] = useState([]);
  const [currentMonth, setCurrentMonth] = useState(
    searchParams.get('month') || new Date().toISOString().slice(0, 7)
  );
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    loadData();
  }, [employeeId, currentMonth]);

  const loadData = async () => {
    setLoading(true);
    setError(null);
    
    try {
      // Load employee details
      const empResult = await getEmployeeDetails(employeeId);
      if (empResult.success) {
        setEmployee(empResult.employee);
      } else {
        throw new Error('Failed to load employee details');
      }

      // Load timesheet data
      const tsResult = await getTimesheetData(employeeId, currentMonth);
      if (tsResult.success) {
        setTimesheetData(tsResult.entries || []);
      } else {
        throw new Error('Failed to load timesheet data');
      }
    } catch (err) {
      console.error('Error loading data:', err);
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  const handleDownloadPDF = async () => {
    if (!employee) return;
    
    try {
      await generateSinglePDF(employee, timesheetData, currentMonth);
    } catch (error) {
      alert('Error generating PDF: ' + error.message);
      console.error('PDF Error:', error);
    }
  };

  const handleMonthChange = (e) => {
    setCurrentMonth(e.target.value);
  };

  const calculateTotalHours = () => {
    return timesheetData.reduce((total, entry) => {
      if (entry.start_time && entry.end_time) {
        const start = new Date(`2000-01-01T${entry.start_time}`);
        const end = new Date(`2000-01-01T${entry.end_time}`);
        const hours = Math.max(0, (end - start) / 3600000 - 1);
        return total + hours;
      }
      return total;
    }, 0);
  };

  const getDaysInMonth = (yearMonth) => {
    const [year, month] = yearMonth.split('-');
    return new Date(year, month, 0).getDate();
  };

  const getEntryForDate = (date) => {
    return timesheetData.find(entry => entry.work_date === date);
  };

  const formatDate = (dateStr) => {
    const date = new Date(dateStr + 'T00:00:00');
    return date.toLocaleDateString('en-US', { 
      weekday: 'long', 
      year: 'numeric', 
      month: 'long', 
      day: '2-digit' 
    });
  };

  if (loading) {
    return (
      <div className="admin-timesheet-view">
        <div className="header">
          <h1>Admin - Timesheet View</h1>
          <div className="header-links">
            <a href="#" onClick={() => navigate('/admin/panel')}>Back to Panel</a>
            <a href="#" onClick={logoutAdmin}>Logout</a>
          </div>
        </div>
        <div className="loading-container">
          <p>Loading timesheet data...</p>
        </div>
      </div>
    );
  }

  if (error) {
    return (
      <div className="admin-timesheet-view">
        <div className="header">
          <h1>Admin - Timesheet View</h1>
          <div className="header-links">
            <a href="#" onClick={() => navigate('/admin/panel')}>Back to Panel</a>
            <a href="#" onClick={logoutAdmin}>Logout</a>
          </div>
        </div>
        <div className="error-container">
          <p className="error-message">Error: {error}</p>
          <button onClick={loadData} className="btn-retry">Retry</button>
        </div>
      </div>
    );
  }

  const [year, month] = currentMonth.split('-');
  const daysInMonth = getDaysInMonth(currentMonth);
  const totalHours = calculateTotalHours();

  return (
    <div className="admin-timesheet-view">
      <div className="header">
        <h1>Admin - Timesheet View</h1>
        <div className="header-links">
          <a href="#" onClick={() => navigate('/admin/panel')}>Back to Panel</a>
          <a href="#" onClick={logoutAdmin}>Logout</a>
        </div>
      </div>

      <div className="timesheet-container">
        <div className="timesheet-header-card">
          <div className="employee-info">
            <h2>{employee?.name || 'Unknown Employee'}</h2>
            <div className="employee-meta">
              <span><strong>Employee ID:</strong> {employee?.employee_id}</span>
              <span><strong>Location:</strong> {employee?.location}</span>
              <span><strong>Role:</strong> {employee?.role || 'N/A'}</span>
            </div>
            <div className="employee-meta">
              <span><strong>Client:</strong> {employee?.client_name || 'N/A'}</span>
              <span><strong>Project:</strong> {employee?.project_name || 'N/A'}</span>
            </div>
          </div>
          
          <div className="timesheet-controls">
            <div className="form-group">
              <label htmlFor="monthSelector">Select Month:</label>
              <input 
                type="month" 
                id="monthSelector"
                value={currentMonth}
                onChange={handleMonthChange}
                className="month-input"
              />
            </div>
            <button onClick={handleDownloadPDF} className="btn-download-pdf">
              📄 Download PDF
            </button>
          </div>
        </div>

        <div className="timesheet-summary">
          <div className="summary-item">
            <span className="summary-label">Total Days:</span>
            <span className="summary-value">{daysInMonth}</span>
          </div>
          <div className="summary-item">
            <span className="summary-label">Days Logged:</span>
            <span className="summary-value">{timesheetData.length}</span>
          </div>
          <div className="summary-item">
            <span className="summary-label">Total Hours:</span>
            <span className="summary-value">{totalHours.toFixed(2)}</span>
          </div>
        </div>

        <div className="timesheet-table-container">
          <table className="timesheet-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Day</th>
                <th>Location</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Hours</th>
                <th>Work Description</th>
                <th>Leave/Holiday</th>
              </tr>
            </thead>
            <tbody>
              {Array.from({ length: daysInMonth }, (_, i) => {
                const day = i + 1;
                const dateStr = `${year}-${month.padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                const entry = getEntryForDate(dateStr);
                const date = new Date(dateStr + 'T00:00:00');
                const weekday = date.toLocaleDateString('en-US', { weekday: 'long' });
                
                let hours = 0;
                if (entry?.start_time && entry?.end_time) {
                  const start = new Date(`2000-01-01T${entry.start_time}`);
                  const end = new Date(`2000-01-01T${entry.end_time}`);
                  hours = Math.max(0, (end - start) / 3600000 - 1);
                }

                const isWeekend = weekday === 'Saturday' || weekday === 'Sunday';
                const isLeave = entry?.leave_type === 'leave';
                const isHoliday = entry?.leave_type === 'holiday';
                const rowClass = isWeekend || isLeave || isHoliday ? 'weekend-row' : '';

                return (
                  <tr key={dateStr} className={rowClass}>
                    <td>{date.toLocaleDateString('en-GB')}</td>
                    <td>{weekday}</td>
                    <td>{entry?.location || (isWeekend ? '' : 'LTEH-Mumbai')}</td>
                    <td>{entry?.start_time || '-'}</td>
                    <td>{entry?.end_time || '-'}</td>
                    <td>{hours > 0 ? hours.toFixed(2) : '0.00'}</td>
                    <td className="description-cell">{entry?.work_description || '-'}</td>
                    <td>{isLeave ? 'Leave' : isHoliday ? 'Holiday' : '-'}</td>
                  </tr>
                );
              })}
            </tbody>
            <tfoot>
              <tr>
                <td colSpan="5" style={{ textAlign: 'right', fontWeight: 'bold' }}>Total Hours:</td>
                <td style={{ fontWeight: 'bold' }}>{totalHours.toFixed(2)}</td>
                <td colSpan="2"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  );
};

export default AdminTimesheetView;
