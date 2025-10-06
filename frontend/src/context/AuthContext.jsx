import React, { createContext, useState, useContext, useEffect, useCallback } from 'react';
import { adminLogout, employeeLogout } from '../services/authService';

const AuthContext = createContext(null);

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};

export const AuthProvider = ({ children }) => {
  const [adminUser, setAdminUser] = useState(null);
  const [employeeUser, setEmployeeUser] = useState(null);
  const [sessionTimeout, setSessionTimeout] = useState(null);

  // Session timeout handler (30 minutes of inactivity)
  const resetSessionTimeout = useCallback(() => {
    if (sessionTimeout) {
      clearTimeout(sessionTimeout);
    }

    const timeout = setTimeout(() => {
      alert('Your session has expired for security reasons. Please login again.');
      if (adminUser) {
        logoutAdmin();
      } else if (employeeUser) {
        logoutEmployee();
      }
    }, 1800000); // 30 minutes

    setSessionTimeout(timeout);
  }, [adminUser, employeeUser, sessionTimeout]);

  // Reset timeout on user activity
  useEffect(() => {
    const events = ['click', 'keypress', 'mousemove', 'scroll'];
    
    events.forEach(event => {
      document.addEventListener(event, resetSessionTimeout);
    });

    return () => {
      events.forEach(event => {
        document.removeEventListener(event, resetSessionTimeout);
      });
      if (sessionTimeout) {
        clearTimeout(sessionTimeout);
      }
    };
  }, [resetSessionTimeout]);

  const loginAdmin = useCallback((userData) => {
    setAdminUser(userData);
    setEmployeeUser(null);
    resetSessionTimeout();
  }, [resetSessionTimeout]);

  const loginEmployee = useCallback((userData) => {
    setEmployeeUser(userData);
    setAdminUser(null);
    resetSessionTimeout();
  }, [resetSessionTimeout]);

  const logoutAdmin = useCallback(async () => {
    try {
      await adminLogout();
    } catch (error) {
      console.error('Logout error:', error);
    }
    setAdminUser(null);
    if (sessionTimeout) {
      clearTimeout(sessionTimeout);
    }
    window.location.href = '/';
  }, [sessionTimeout]);

  const logoutEmployee = useCallback(async () => {
    try {
      await employeeLogout();
    } catch (error) {
      console.error('Logout error:', error);
    }
    setEmployeeUser(null);
    if (sessionTimeout) {
      clearTimeout(sessionTimeout);
    }
    window.location.href = '/';
  }, [sessionTimeout]);

  const value = {
    adminUser,
    employeeUser,
    loginAdmin,
    loginEmployee,
    logoutAdmin,
    logoutEmployee,
    isAdmin: !!adminUser,
    isEmployee: !!employeeUser,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};
