import React from 'react';
import { useNavigate } from 'react-router-dom';
import './Home.css';

const Home = () => {
  const navigate = useNavigate();

  const navigateToAdmin = () => {
    navigate('/admin/login');
  };

  const navigateToMumbai = () => {
    navigate('/mumbai/login');
  };

  return (
    <>
      {/* Header Section */}
      <header>
        <div className="header-container"></div>
      </header>

      {/* Main Content Section */}
      <main className="main-content">
        <div className="button-container">
          <button className="office-btn" onClick={navigateToAdmin}>
            Admin
          </button>
          <button className="office-btn" onClick={navigateToMumbai}>
            Mumbai Office
          </button>
        </div>
      </main>

      {/* Footer Section */}
      <footer>
        <div className="footer-content">
          <div className="company-info">
            <div className="company-logo">
              <img src="/images/image/logo.png" alt="SKETCHCOM Logo" />
            </div>
            <div className="company-details">
              <h2>SKETCHCOM Engineering & Design Pvt. Ltd.</h2>
              <p>Faridabad – Mumbai – Bangalore – Dubai (UAE)</p>
              <p>www.sketchconsultant.in | info@sketchconsultant.co.in</p>
              <p>Mobile / WhatsApp: +91-9711079859</p>
            </div>
          </div>
          <div className="project-title">
            <h1>HOME</h1>
          </div>
          <div className="certifications">
            <div className="cert-logos">
              <img src="/images/image/msme.png" alt="MSME" />
              <img src="/images/image/iso27001.jfif" alt="ISO 27001" />
              <img src="/images/image/cmmi.jfif" alt="CMMI" />
            </div>
          </div>
        </div>
      </footer>
    </>
  );
};

export default Home;
