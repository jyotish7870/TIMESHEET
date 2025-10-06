# SKETCHCOM Timesheet Management System

A comprehensive timesheet management system built with React and PHP, designed for managing employee work hours, locations, and assignments.

## 🚀 Features

### Admin Panel
- **Employee Management**: Create and manage employee accounts
- **Work Assignment**: Assign work locations and quantities to employees
- **Timesheet Viewing**: View and manage employee timesheets
- **Bulk PDF Export**: Download multiple employee timesheets as PDF
- **Dashboard**: Overview of all employees and their work status

### Employee Portal (Mumbai Office)
- **Daily Timesheet**: Log daily work hours with start/end times
- **Work Details**: Track location, assigned/completed quantities
- **Leave Management**: Record leave types (Sick, Casual, Paid)
- **Auto-save**: Automatic saving of timesheet entries
- **Monthly View**: View entire month's timesheet data
- **PDF Export**: Download individual timesheet as PDF

## 🛠️ Tech Stack

### Frontend
- **React 18+** - UI framework
- **Vite 6.3.6** - Build tool and dev server
- **React Router v6** - Client-side routing
- **Axios** - HTTP client
- **jsPDF + jspdf-autotable** - PDF generation

### Backend
- **PHP 8.2.12** - Server-side language
- **PDO/MySQL** - Database interaction
- **Apache 2.4.58** - Web server
- **Session-based Authentication** - Secure login system

### Database
- **MySQL** - Relational database
- **Database Name**: sketchcom_timesheet

## 📋 Prerequisites

- **XAMPP** (Apache + MySQL + PHP)
- **Node.js** (v16 or higher)
- **npm** or **yarn**
- Web browser (Chrome, Firefox, Edge)

## ⚙️ Installation

### 1. Clone the Repository
```bash
git clone https://github.com/jyotish7870/TIMESHEET.git
cd TIMESHEET
```

### 2. Database Setup
1. Start XAMPP (Apache + MySQL)
2. Open phpMyAdmin: `http://localhost/phpmyadmin`
3. Create database: `sketchcom_timesheet`
4. Import SQL file: `backend/sketchcom_timesheet.sql`
5. Run database migration: `http://localhost/timesheet-react/backend/migrate_database.php`

### 3. Backend Configuration
1. Navigate to `backend/api/`
2. Copy `config.php.example` to `config.php` (if exists)
3. Update database credentials in `config.php`:
```php
$host = 'localhost';
$dbname = 'sketchcom_timesheet';
$username = 'root';
$password = ''; // Your MySQL password
```

### 4. Frontend Setup
```bash
cd frontend
npm install
```

### 5. Environment Configuration
Create `frontend/.env`:
```env
VITE_API_PATH=/timesheet-react/backend/api
```

## 🚀 Running the Application

### Start Backend (XAMPP)
1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL**
3. Verify backend: `http://localhost/timesheet-react/backend/api/`

### Start Frontend
```bash
cd frontend
npm run dev
```
Access frontend at: `http://localhost:3001` (or the port shown in terminal)

## 👤 Default Login Credentials

### Admin Panel
- **URL**: `http://localhost:3001/admin`
- **Username**: `jyotish`
- **Password**: (Set in database)

### Mumbai Office (Employee)
- **URL**: `http://localhost:3001/mumbai`
- Login with employee credentials created by admin

## 📁 Project Structure

```
timesheet-react/
├── frontend/
│   ├── src/
│   │   ├── components/      # Reusable React components
│   │   ├── context/         # React Context (AuthContext)
│   │   ├── pages/           # Page components
│   │   │   ├── admin/       # Admin panel pages
│   │   │   └── mumbai/      # Employee timesheet pages
│   │   ├── services/        # API service functions
│   │   └── utils/           # Utility functions (PDF generator)
│   ├── public/              # Static assets
│   └── package.json
│
├── backend/
│   ├── api/                 # API endpoints
│   │   ├── admin_login.php
│   │   ├── employee_login.php
│   │   ├── save_timesheet_entry.php
│   │   ├── get_monthly_timesheet.php
│   │   └── ...
│   ├── admin/               # Admin panel PHP pages
│   ├── mumbai/              # Employee portal PHP pages
│   └── assets/              # CSS, JS, images
│
└── README.md
```

## 🔧 Database Schema

### Main Tables
- **admins**: Admin user accounts
- **employees**: Employee information and credentials
- **timesheets**: Daily timesheet entries
- **work_assignments**: Work location and quantity assignments

### Key Fields in Timesheets
- `date`, `start_time`, `end_time`, `hours_worked`
- `location`, `quantity_assigned`, `quantity_completed`
- `work_description`, `leave_type`
- `submitted_at` (timestamp)

## 🔐 Security Features

- Session-based authentication
- Password hashing (PHP `password_hash()`)
- CORS configuration for local development
- Protected admin routes
- SQL injection prevention (PDO prepared statements)

## 📄 API Endpoints

### Admin APIs
- `POST /api/admin_login.php` - Admin login
- `GET /api/get_employees.php` - Get all employees
- `POST /api/create_employee.php` - Create new employee
- `GET /api/download_bulk_pdf.php` - Get timesheet data for PDF

### Employee APIs
- `POST /api/employee_login.php` - Employee login
- `POST /api/save_timesheet_entry.php` - Save timesheet row
- `GET /api/get_monthly_timesheet.php` - Get month's timesheet
- `POST /api/submit_timesheet.php` - Submit timesheet

### Work Assignment APIs
- `GET /api/get_work_assignment.php` - Get employee's work assignment
- `POST /api/save_work_assignment.php` - Save work assignment

## 🐛 Troubleshooting

### Database Connection Issues
- Verify MySQL is running in XAMPP
- Check credentials in `backend/api/config.php`
- Ensure database `sketchcom_timesheet` exists

### Frontend Not Connecting to Backend
- Check Vite proxy configuration in `vite.config.js`
- Verify Apache is running on port 80
- Check `.env` file has correct `VITE_API_PATH`

### Timesheet Not Saving
- Run database migration: `backend/migrate_database.php`
- Check browser console for errors
- Verify session is active (check Network tab)

## 📦 Deployment

### Production Build
```bash
cd frontend
npm run build
```
Upload `frontend/dist/` folder to production server.

### Backend Deployment
1. Upload `backend/` folder to server
2. Update `config.php` with production database credentials
3. Import SQL file to production database
4. Run migration script on production

## 🤝 Contributing

1. Fork the repository
2. Create feature branch: `git checkout -b feature-name`
3. Commit changes: `git commit -m 'Add feature'`
4. Push to branch: `git push origin feature-name`
5. Submit pull request

## 👨‍💻 Developer

**Jyotish Kumar**
- GitHub: [@jyotish7870](https://github.com/jyotish7870)
- Email: jyotishkr7870716740@gmail.com

## 📝 License

This project is private and proprietary.

## 🔄 Version History

- **v1.0.0** - Initial release
  - Admin panel with employee management
  - Mumbai office timesheet system
  - PDF export functionality
  - Work assignment tracking

---

**Last Updated**: January 2025
