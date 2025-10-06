import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { 
  getEmployees, 
  createEmployee, 
  deleteEmployee,
  getEmployeeDetails 
} from '../../services/employeeService';
import { downloadBulkPDF } from '../../services/timesheetService';
import { generateBulkPDF } from '../../utils/pdfGenerator';
import './AdminPanel.css';

const AdminPanel = () => {
  const [employees, setEmployees] = useState([]);
  const [selectedEmployee, setSelectedEmployee] = useState(null);
  const [formData, setFormData] = useState({
    name: '',
    employee_id: '',
    location: 'Mumbai',
    client_name: '',
    project_name: '',
    po_number: '',
    role: ''
  });
  const [bulkMonth, setBulkMonth] = useState(new Date().toISOString().slice(0, 7));
  const [selectedEmployeeIds, setSelectedEmployeeIds] = useState(new Set());
  const [notification, setNotification] = useState({ show: false, message: '', type: '' });
  const [loading, setLoading] = useState(false);
  
  const navigate = useNavigate();
  const { logoutAdmin } = useAuth();

  useEffect(() => {
    loadEmployees();
  }, []);

  const loadEmployees = async () => {
    try {
      const result = await getEmployees();
      if (result.success) {
        setEmployees(result.employees);
      }
    } catch (error) {
      console.error('Error loading employees:', error);
    }
  };

  const showAlert = (message, type = 'success') => {
    setNotification({ show: true, message, type });
    const alertEl = document.getElementById('add-alert');
    if (alertEl) {
      alertEl.style.display = 'block';
      setTimeout(() => {
        alertEl.style.display = 'none';
      }, 5000);
    }
  };

  const handleInputChange = (e) => {
    const { id, value } = e.target;
    const fieldName = id.replace('emp', '').toLowerCase();
    const key = fieldName === 'name' ? 'name' : 
                fieldName === 'id' ? 'employee_id' :
                fieldName === 'location' ? 'location' :
                fieldName === 'clientname' ? 'client_name' :
                fieldName === 'projectname' ? 'project_name' :
                fieldName === 'ponumber' ? 'po_number' :
                fieldName === 'role' ? 'role' : fieldName;
    setFormData(prev => ({ ...prev, [key]: value }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    
    if (!formData.name || !formData.employee_id) {
      showAlert('Please fill all required fields', 'error');
      return;
    }

    setLoading(true);
    try {
      const result = await createEmployee(formData);
      
      if (result.success) {
        const message = `Employee created successfully!\n\nUsername: ${result.employee.username}\nPassword: ${result.employee.password}\n\nPlease save these credentials!`;
        showAlert(message, 'success');
        
        // Reset form
        setFormData({
          name: '',
          employee_id: '',
          location: 'Mumbai',
          client_name: '',
          project_name: '',
          po_number: '',
          role: ''
        });
        
        // Reload employees
        loadEmployees();
      } else {
        showAlert('Error: ' + result.error, 'error');
      }
    } catch (error) {
      showAlert('Error: ' + error.message, 'error');
    } finally {
      setLoading(false);
    }
  };

  const handleEmployeeSelect = async (e) => {
    const employeeId = e.target.value;
    
    if (!employeeId) {
      setSelectedEmployee(null);
      document.getElementById('employeeDetails').style.display = 'none';
      return;
    }

    try {
      const result = await getEmployeeDetails(employeeId);
      if (result.success) {
        setSelectedEmployee(result.employee);
        displayEmployeeDetails(result.employee);
      } else {
        const employee = employees.find(emp => emp.id == employeeId);
        if (employee) {
          setSelectedEmployee(employee);
          displayEmployeeDetails(employee);
        }
      }
    } catch (error) {
      const employee = employees.find(emp => emp.id == employeeId);
      if (employee) {
        setSelectedEmployee(employee);
        displayEmployeeDetails(employee);
      }
    }
  };

  const displayEmployeeDetails = (employee) => {
    const detailsDiv = document.getElementById('employeeDetails');
    const infoDiv = document.getElementById('employeeInfo');
    
    const passwordDisplay = employee.password || 'No password available';
    
    infoDiv.innerHTML = `
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
        <div><strong>Name:</strong> ${employee.name}</div>
        <div><strong>Employee ID:</strong> ${employee.employee_id}</div>
        <div><strong>Username:</strong> ${employee.username}</div>
        <div><strong>Location:</strong> ${employee.location}</div>
        <div style="grid-column: 1 / -1;"><strong>Password:</strong> <span style="background: #fff3cd; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-weight: bold;">${passwordDisplay}</span></div>
        <div><strong>Client Name:</strong> ${employee.client_name || 'N/A'}</div>
        <div><strong>Project Name:</strong> ${employee.project_name || 'N/A'}</div>
        <div><strong>PO Number:</strong> ${employee.po_number || 'TBA'}</div>
        <div><strong>Role:</strong> ${employee.role || 'SPI Lead'}</div>
        <div><strong>Created:</strong> ${new Date(employee.created_at).toLocaleDateString()}</div>
      </div>
    `;
    
    detailsDiv.style.display = 'block';
  };

  const handleDelete = async () => {
    if (!selectedEmployee) return;
    
    if (!window.confirm(`Are you sure you want to delete employee "${selectedEmployee.name}"?`)) {
      return;
    }

    try {
      const result = await deleteEmployee(selectedEmployee.id);
      if (result.success) {
        alert('Employee deleted successfully!');
        document.getElementById('employeeDetails').style.display = 'none';
        document.getElementById('employeeDropdown').value = '';
        setSelectedEmployee(null);
        loadEmployees();
      } else {
        alert('Error deleting employee: ' + result.error);
      }
    } catch (error) {
      alert('Error deleting employee: ' + error.message);
    }
  };

  const openTimesheet = () => {
    if (selectedEmployee) {
      navigate('/admin/timesheet/' + selectedEmployee.id);
    }
  };

  const toggleEmployeeSelection = (employeeId) => {
    setSelectedEmployeeIds(prev => {
      const newSet = new Set(prev);
      if (newSet.has(employeeId)) {
        newSet.delete(employeeId);
      } else {
        newSet.add(employeeId);
      }
      return newSet;
    });
  };

  const selectAllEmployees = () => {
    setSelectedEmployeeIds(new Set(employees.map(emp => emp.id)));
  };

  const deselectAllEmployees = () => {
    setSelectedEmployeeIds(new Set());
  };

  const handleBulkDownload = async () => {
    if (selectedEmployeeIds.size === 0) {
      alert('Please select at least one employee');
      return;
    }

    const employeeIdsArray = Array.from(selectedEmployeeIds);
    const month = bulkMonth;
    
    const btn = document.getElementById('bulkDownloadBtn');
    const originalText = btn.textContent;
    btn.textContent = '⏳ Generating PDF...';
    btn.disabled = true;

    try {
      const response = await downloadBulkPDF(employeeIdsArray, month);
      
      if (!response.success) {
        throw new Error(response.error || 'Failed to fetch employee data');
      }

      // Ensure employees array exists and is iterable
      if (!response.employees || !Array.isArray(response.employees)) {
        throw new Error('Invalid response format: employees data is missing or not an array');
      }

      if (response.employees.length === 0) {
        throw new Error('No timesheet data found for selected employees');
      }

      await generateBulkPDF(response.employees, month);
      
      btn.textContent = originalText;
      btn.disabled = false;
    } catch (error) {
      alert('Error generating PDF: ' + error.message);
      btn.textContent = originalText;
      btn.disabled = false;
      console.error('PDF Generation Error:', error);
    }
  };

  return (
    <div className="admin-panel">
      {/* Header */}
      <div className="header">
        <h1>Admin Panel - Employee Management</h1>
        <div className="header-links">
          <a href="/">Home</a>
          <a href="#" onClick={logoutAdmin}>Logout</a>
        </div>
      </div>

  <div className="admin-container">
        {/* Add Employee Form */}
        <div className="card">
          <h2>Add New Employee</h2>
          <div id="add-alert" className="alert"></div>
          <form id="addEmployeeForm" onSubmit={handleSubmit}>
            <div className="form-group">
              <label htmlFor="empName">Employee Name</label>
              <input 
                type="text" 
                id="empName" 
                placeholder="Enter full name" 
                required
                value={formData.name}
                onChange={handleInputChange}
              />
            </div>
            <div className="form-group">
              <label htmlFor="empId">Employee ID</label>
              <input 
                type="text" 
                id="empId" 
                placeholder="Enter unique ID" 
                required
                value={formData.employee_id}
                onChange={handleInputChange}
              />
            </div>
            <div className="form-group">
              <label htmlFor="empLocation">Location</label>
              <select 
                id="empLocation" 
                disabled
                value={formData.location}
                onChange={handleInputChange}
              >
                <option value="Mumbai">Mumbai</option>
              </select>
            </div>
            <div className="form-group">
              <label htmlFor="empClientName">Client Name</label>
              <input 
                type="text" 
                id="empClientName" 
                placeholder="Enter client name"
                value={formData.client_name}
                onChange={handleInputChange}
              />
            </div>
            <div className="form-group">
              <label htmlFor="empProjectName">Project Name</label>
              <input 
                type="text" 
                id="empProjectName" 
                placeholder="Enter project name"
                value={formData.project_name}
                onChange={handleInputChange}
              />
            </div>
            <div className="form-group">
              <label htmlFor="empPONumber">PO Number & Date</label>
              <input 
                type="text" 
                id="empPONumber" 
                placeholder="Enter PO number"
                value={formData.po_number}
                onChange={handleInputChange}
              />
            </div>
            <div className="form-group">
              <label htmlFor="empRole">Role/Designation</label>
              <input 
                type="text" 
                id="empRole" 
                placeholder="Enter role"
                value={formData.role}
                onChange={handleInputChange}
              />
            </div>
            <button type="submit" className="btn" disabled={loading}>
              {loading ? 'Creating...' : 'Create Employee'}
            </button>
          </form>
        </div>

        {/* Select Employee */}
        <div className="card">
          <h2>Select Employee</h2>
          <div className="form-group">
            <label htmlFor="employeeDropdown">Search and Select Employee</label>
            <select 
              id="employeeDropdown" 
              onChange={handleEmployeeSelect}
              style={{ width: '100%', padding: '10px', border: '2px solid #e9ecef', borderRadius: '5px' }}
            >
              <option value="">-- Select Employee --</option>
              {employees.map(emp => (
                <option key={emp.id} value={emp.id}>
                  {emp.name} (ID: {emp.employee_id})
                </option>
              ))}
            </select>
          </div>
          <div 
            id="employeeDetails" 
            style={{ 
              display: 'none', 
              marginTop: '20px', 
              padding: '20px', 
              background: '#f8f9fa', 
              borderRadius: '8px', 
              borderLeft: '4px solid #c44820' 
            }}
          >
            <h3 style={{ margin: '0 0 15px 0', color: '#c44820' }}>Employee Details</h3>
            <div id="employeeInfo"></div>
            <div style={{ marginTop: '15px' }}>
              <button 
                onClick={openTimesheet}
                style={{ 
                  background: '#333', 
                  color: 'white', 
                  border: 'none', 
                  padding: '10px 20px', 
                  borderRadius: '5px', 
                  marginRight: '10px', 
                  cursor: 'pointer' 
                }}
              >
                Open Timesheet
              </button>
              <button 
                onClick={handleDelete}
                style={{ 
                  background: '#dc3545', 
                  color: 'white', 
                  border: 'none', 
                  padding: '10px 20px', 
                  borderRadius: '5px', 
                  cursor: 'pointer' 
                }}
              >
                Delete
              </button>
            </div>
          </div>
        </div>

        {/* Bulk PDF Download */}
        <div className="card bulk-download-section">
          <h2>Download Bulk PDF</h2>
          <div className="form-group">
            <label htmlFor="bulkMonth">Select Month</label>
            <input 
              type="month" 
              id="bulkMonth" 
              className="month-selector" 
              value={bulkMonth}
              onChange={(e) => setBulkMonth(e.target.value)}
            />
          </div>
          <div className="form-group">
            <label>Select Employees</label>
            <div style={{ marginBottom: '10px' }}>
              <button 
                type="button" 
                className="btn-select-all" 
                onClick={selectAllEmployees}
              >
                Select All
              </button>
              <button 
                type="button" 
                className="btn-select-all" 
                onClick={deselectAllEmployees}
                style={{ background: '#6c757d', marginLeft: '10px' }}
              >
                Deselect All
              </button>
            </div>
            <div className="employee-checkbox-list">
              {employees.length === 0 ? (
                <p style={{ color: '#999', textAlign: 'center' }}>No employees found</p>
              ) : (
                employees.map(emp => (
                  <div key={emp.id} className="employee-checkbox-item">
                    <label>
                      <span>{emp.name} (ID: {emp.employee_id}) - {emp.location}</span>
                      <input 
                        type="checkbox" 
                        className="employee-checkbox" 
                        value={emp.id}
                        checked={selectedEmployeeIds.has(emp.id)}
                        onChange={() => toggleEmployeeSelection(emp.id)}
                      />
                    </label>
                  </div>
                ))
              )}
            </div>
          </div>
          <div className="bulk-actions">
            <button 
              type="button" 
              id="bulkDownloadBtn"
              className="btn-download" 
              onClick={handleBulkDownload}
              disabled={selectedEmployeeIds.size === 0}
            >
              Download PDF
            </button>
            <span style={{ alignSelf: 'center', color: '#666', fontWeight: 'bold' }}>
              {selectedEmployeeIds.size} employee{selectedEmployeeIds.size !== 1 ? 's' : ''} selected
            </span>
          </div>
        </div>
      </div>
    </div>
  );
};

export default AdminPanel;

/**
 * Implementation Notes:
 * 
 * 1. Styles: Use inline styles or create a separate CSS module
 *    Original uses /assets/css/panel.css
 * 
 * 2. PDF Generation: Port the generateBulkPDF and generateEmployeePage 
 *    functions from original panel.php (lines 500-900)
 *    - Use jsPDF and jspdf-autotable
 *    - Match exact table layout and styling
 *    - Include company header with logo
 *    - Calculate hours and totals
 * 
 * 3. Employee Management:
 *    - Form validation
 *    - Success/error alerts
 *    - Confirmation dialogs for delete
 * 
 * 4. State Management:
 *    - Keep employee list in sync
 *    - Handle loading states
 *    - Error handling
 */
