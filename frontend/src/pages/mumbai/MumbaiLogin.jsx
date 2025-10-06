import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { employeeLogin } from '../../services/authService';

const MumbaiLogin = () => {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const navigate = useNavigate();
  const { loginEmployee, isEmployee } = useAuth();

  useEffect(() => {
    if (isEmployee) {
      navigate('/mumbai/timesheet');
    }
  }, [isEmployee, navigate]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);

    try {
      const response = await employeeLogin(username, password);
      
      if (response.ok) {
        loginEmployee({ username });
        navigate('/mumbai/timesheet');
      } else {
        setError('Invalid username or password for Mumbai office');
      }
    } catch (err) {
      console.error('Login error:', err);
      setError('Login error. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  const togglePassword = () => {
    setShowPassword(!showPassword);
  };

  return (
    <>
      <style>{`
        body { 
          background: linear-gradient(135deg, #d2522c 0%, #c44820 100%); 
          min-height: 100vh;
        }
        
        .login-wrapper { 
          min-height: 100vh; 
          display: flex; 
          align-items: center; 
          justify-content: center; 
          padding: 20px; 
        }
        
        .login-card {
          background: #fff; 
          width: 520px; 
          max-width: 95%; 
          border-radius: 10px; 
          box-shadow: 0 10px 30px rgba(0,0,0,.2);
          padding: 28px 28px 22px;
        }
        
        .login-card h1 { 
          text-align: center; 
          margin-bottom: 24px; 
          font-size: 32px; 
          color: #c44820;
        }
        
        .form-group { 
          margin-bottom: 18px; 
        }
        
        label { 
          display: block; 
          margin-bottom: 8px; 
          font-weight: 600; 
          color: #2c3e50; 
        }
        
        .input-row { 
          display: flex; 
          gap: 10px; 
          align-items: center; 
        }
        
        input[type=text], input[type=password] {
          width: 100%; 
          padding: 12px; 
          border: 2px solid #e9ecef; 
          border-radius: 6px; 
          font-size: 15px;
          transition: all 0.3s ease;
        }
        
        input[type=text]:focus, input[type=password]:focus {
          outline: none;
          border-color: #c44820;
          box-shadow: 0 0 0 3px rgba(196, 72, 32, 0.1);
        }
        
        .toggle-btn { 
          padding: 10px 14px; 
          border: 1px solid #ddd; 
          background: #f4f4f4; 
          border-radius: 6px; 
          cursor: pointer;
          transition: all 0.3s ease;
          white-space: nowrap;
        }
        
        .toggle-btn:hover {
          background: #e9ecef;
        }
        
        .login-btn {
          width: 100%; 
          background: #c44820; 
          color: #fff; 
          border: none; 
          padding: 12px 16px; 
          border-radius: 6px; 
          font-size: 16px; 
          font-weight: 600; 
          cursor: pointer;
          transition: all 0.3s ease;
        }
        
        .login-btn:hover { 
          background: #a83c1c; 
          transform: translateY(-2px);
        }
        
        .login-btn:active {
          transform: translateY(0);
        }
        
        .login-btn:disabled {
          background: #6c757d;
          cursor: not-allowed;
          opacity: 0.6;
          transform: none;
        }
        
        .error { 
          color: #e74c3c; 
          margin-bottom: 10px; 
          font-weight: 600; 
          text-align: center; 
          padding: 12px;
          background: #ffebee;
          border-radius: 6px;
          border-left: 4px solid #e74c3c;
        }
        
        .footer-links { 
          text-align: center; 
          margin-top: 10px; 
        }
        
        .footer-links a { 
          color: #2c3e50; 
          text-decoration: none;
          cursor: pointer;
          transition: color 0.3s ease;
        }
        
        .footer-links a:hover {
          color: #c44820;
        }
      `}</style>

      <div className="login-wrapper">
        <form className="login-card" onSubmit={handleSubmit}>
          <h1>Mumbai Office Login</h1>
          
          {error && <div className="error">{error}</div>}
          
          <div className="form-group">
            <label htmlFor="username">Username</label>
            <input 
              type="text" 
              id="username" 
              value={username}
              onChange={(e) => setUsername(e.target.value)}
              placeholder="Enter username" 
              required
              autoComplete="username"
            />
          </div>
          
          <div className="form-group">
            <label htmlFor="password">Password</label>
            <div className="input-row">
              <input 
                type={showPassword ? "text" : "password"}
                id="password" 
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Enter password" 
                required
                autoComplete="current-password"
              />
              <button 
                type="button" 
                className="toggle-btn" 
                onClick={togglePassword}
              >
                {showPassword ? 'Hide' : 'Show'}
              </button>
            </div>
          </div>
          
          <button type="submit" className="login-btn" disabled={loading}>
            {loading ? 'Logging in...' : 'Login'}
          </button>
          
          <div className="footer-links">
            <a onClick={() => navigate('/')}>← Back to Home</a>
          </div>
        </form>
      </div>
    </>
  );
};

export default MumbaiLogin;
