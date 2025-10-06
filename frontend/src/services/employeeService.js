import apiClient from './api';

// Get all employees
export const getEmployees = async () => {
  const response = await apiClient.get('/get_employees.php');
  return response.data;
};

// Get employee details
export const getEmployeeDetails = async (employeeId) => {
  const response = await apiClient.get(`/get_employee_details.php?id=${employeeId}`);
  return response.data;
};

// Create new employee
export const createEmployee = async (employeeData) => {
  const response = await apiClient.post('/create_employee.php', employeeData);
  return response.data;
};

// Delete employee
export const deleteEmployee = async (employeeId) => {
  const response = await apiClient.post('/delete_employee.php', { employee_id: employeeId });
  return response.data;
};

// Reset employee password
export const resetEmployeePassword = async (employeeId) => {
  const response = await apiClient.post('/reset_password.php', { employee_id: employeeId });
  return response.data;
};

// Get work assignment
export const getWorkAssignment = async (employeeId) => {
  const response = await apiClient.get(`/get_work_assignment.php?employee_id=${employeeId}`);
  return response.data;
};

// Save work assignment
export const saveWorkAssignment = async (assignmentData) => {
  const response = await apiClient.post('/save_work_assignment.php', assignmentData);
  return response.data;
};
