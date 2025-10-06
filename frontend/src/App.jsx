import React from 'react';
import { BrowserRouter as Router, Routes, Route } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import { ProtectedRoute } from './components/ProtectedRoute';

// Pages
import Home from './pages/Home';
import AdminLogin from './pages/admin/AdminLogin';
import AdminPanel from './pages/admin/AdminPanel';
import AdminTimesheetView from './pages/admin/AdminTimesheetView';
import MumbaiLogin from './pages/mumbai/MumbaiLogin';
import MumbaiTimesheet from './pages/mumbai/MumbaiTimesheet';

function App() {
  return (
    <AuthProvider>
      <Router future={{ v7_relativeSplatPath: true }}>
        <Routes>
          <Route path="/" element={<Home />} />
          
          {/* Admin Routes */}
          <Route path="/admin/login" element={<AdminLogin />} />
          <Route 
            path="/admin/panel" 
            element={
              <ProtectedRoute requireAdmin>
                <AdminPanel />
              </ProtectedRoute>
            } 
          />
          <Route 
            path="/admin/timesheet/:employeeId" 
            element={
              <ProtectedRoute requireAdmin>
                <AdminTimesheetView />
              </ProtectedRoute>
            } 
          />
          
          {/* Mumbai Office Routes */}
          <Route path="/mumbai/login" element={<MumbaiLogin />} />
          <Route 
            path="/mumbai/timesheet" 
            element={
              <ProtectedRoute requireEmployee>
                <MumbaiTimesheet />
              </ProtectedRoute>
            } 
          />
        </Routes>
      </Router>
    </AuthProvider>
  );
}

export default App;
