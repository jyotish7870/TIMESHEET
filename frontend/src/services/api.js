import axios from 'axios';

const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost';
const API_PATH = import.meta.env.VITE_API_PATH || '/timesheet-react/backend/api';

const apiClient = axios.create({
  baseURL: `${API_BASE_URL}${API_PATH}`,
  headers: {
    'Content-Type': 'application/json',
  },
  withCredentials: true, // Important for session cookies
});

// Request interceptor
apiClient.interceptors.request.use(
  (config) => {
    console.log('API Request:', config.method?.toUpperCase(), config.baseURL + config.url);
    return config;
  },
  (error) => {
    console.error('API Request Error:', error);
    return Promise.reject(error);
  }
);

// Response interceptor
apiClient.interceptors.response.use(
  (response) => {
    console.log('API Response:', response.status, response.config.url);
    return response;
  },
  (error) => {
    console.error('API Error:', error.response?.status, error.config?.url, error.message);
    if (error.response?.status === 401) {
      // Session expired or unauthorized
      console.warn('Session expired, redirecting to login');
      // Don't redirect immediately, let the user see the error
      // window.location.href = '/login';
    }
    return Promise.reject(error);
  }
);

export default apiClient;
