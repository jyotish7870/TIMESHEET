import apiClient from './api';

// Admin Authentication
export const adminLogin = async (username, password) => {
  const formData = new FormData();
  formData.append('username', username);
  formData.append('password', password);
  
  const response = await apiClient.post('/admin_login.php', formData, {
    headers: {
      'Content-Type': 'multipart/form-data'
    }
  });
  
  return response;
};

export const adminLogout = async () => {
  const response = await apiClient.get('/admin_logout.php');
  return response;
};

// Employee Authentication
export const employeeLogin = async (username, password) => {
  const formData = new FormData();
  formData.append('username', username);
  formData.append('password', password);
  
  const response = await fetch(`${apiClient.defaults.baseURL}/employee_login.php`, {
    method: 'POST',
    body: formData,
    credentials: 'include'
  });
  
  return response;
};

export const employeeLogout = async () => {
  const response = await fetch(`${apiClient.defaults.baseURL}/employee_logout.php`, {
    credentials: 'include'
  });
  return response;
};
