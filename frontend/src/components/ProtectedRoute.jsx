import React from 'react';
import { Navigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export const ProtectedRoute = ({ children, requireAdmin = false, requireEmployee = false }) => {
  const { isAdmin, isEmployee } = useAuth();

  if (requireAdmin && !isAdmin) {
    return <Navigate to="/admin/login" replace />;
  }

  if (requireEmployee && !isEmployee) {
    return <Navigate to="/mumbai/login" replace />;
  }

  return children;
};
