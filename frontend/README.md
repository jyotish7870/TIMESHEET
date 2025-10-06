# Mumbai Timesheet - React Frontend

This is the React frontend conversion of the Mumbai Timesheet application. The PHP backend and CSS files remain unchanged.

## Project Structure

```
react-app/
├── src/
│   ├── components/          # Reusable React components
│   │   └── ProtectedRoute.jsx
│   ├── context/             # React context for state management
│   │   └── AuthContext.jsx
│   ├── pages/               # Page components
│   │   ├── Home.jsx
│   │   ├── admin/
│   │   │   ├── AdminLogin.jsx
│   │   │   └── AdminPanel.jsx (TODO)
│   │   └── mumbai/
│   │       ├── MumbaiLogin.jsx (TODO)
│   │       └── MumbaiTimesheet.jsx (TODO)
│   ├── services/            # API service layer
│   │   ├── api.js
│   │   ├── authService.js
│   │   ├── employeeService.js
│   │   └── timesheetService.js
│   ├── utils/               # Utility functions
│   │   └── pdfGenerator.js (TODO)
│   ├── App.jsx              # Main app component with routing
│   ├── main.jsx             # React entry point
│   └── index.css            # Global styles
├── public/                  # Static assets
├── .env                     # Environment variables
├── vite.config.js           # Vite configuration
└── package.json             # Dependencies

```

## Setup Instructions

### 1. Install Dependencies

```bash
cd react-app
npm install
```

### 2. Configure Environment

Edit `.env` file to match your PHP backend location:

```env
VITE_API_BASE_URL=http://localhost
VITE_API_PATH=/Mumbai-timesheet
```

### 3. Run Development Server

```bash
npm run dev
```

The React app will run on `http://localhost:3000` and proxy API requests to your PHP backend.

### 4. Build for Production

```bash
npm run build
```

The built files will be in the `dist/` directory.

## Integration with PHP Backend

### Backend Requirements

- Keep all PHP files in their original locations:
  - `/api/` - API endpoints
  - `/admin/` - Admin PHP files
  - `/mumbai/` - Mumbai office PHP files
  - `/assets/` - Images and CSS files

### Session Management

The React app uses `withCredentials: true` for axios requests to maintain PHP sessions.

### Asset Paths

Make sure assets are accessible at:
- `/assets/images/image/logo.png`
- `/assets/images/image/msme.png`
- `/assets/images/image/iso27001.jfif`
- `/assets/images/image/cmmi.jfif`
- `/assets/css/style.css` (for Home page)

## Components Overview

### 1. Home.jsx ✅
- Landing page with Admin and Mumbai Office buttons
- Uses existing style.css from assets

### 2. AdminLogin.jsx ✅
- Admin login form
- Connects to `/admin/login.php`
- Inline styles matching original design

### 3. AdminPanel.jsx (TODO)
- Employee management
- Bulk PDF download
- Connects to existing PHP APIs

### 4. MumbaiLogin.jsx (TODO)
- Employee login for Mumbai office
- Connects to `/mumbai/login.php`

### 5. MumbaiTimesheet.jsx (TODO)
- Complex timesheet table with inline editing
- Time picker component
- Auto-save functionality
- PDF export

## Key Features

### Authentication
- Context-based auth state management
- Protected routes for admin and employee areas
- Session timeout (30 minutes of inactivity)
- Automatic logout on session expiry

### API Layer
- Centralized axios configuration
- Automatic session handling
- Request/response interceptors
- Error handling

### Routing
- React Router v6
- Protected routes
- Navigation between sections

## TODO - Components to Complete

### 1. AdminPanel.jsx
Create the admin panel component with:
- Employee list and management
- Add/edit/delete employees
- View timesheet for employees
- Bulk PDF download feature
- Uses existing CSS from `/assets/css/panel.css` or inline styles

### 2. MumbaiLogin.jsx
Create Mumbai office login:
- Similar structure to AdminLogin
- Different color scheme (orange/red theme)
- Connects to `/mumbai/login.php`

### 3. MumbaiTimesheet.jsx
The most complex component - timesheet table with:
- Month/year selection
- Dynamic table generation
- Inline editing for all fields
- Custom time picker (12-hour format with AM/PM)
- Auto-save on change
- Hours calculation
- Leave/holiday marking
- Row freezing after 6 PM
- Sunday highlighting
- Submit functionality
- All inline styles from original PHP file

### 4. PDF Generation Utility
Create `src/utils/pdfGenerator.js`:
- Export jsPDF and html2pdf functions
- Bulk PDF generation for admin
- Single timesheet PDF for employees
- Exact layout matching from original design

### 5. Additional Components

**TimePickerModal.jsx**
- Custom time picker UI
- 12-hour format with AM/PM
- Hours (1-12) and minutes (0-59) selection

**Footer.jsx**
- Reusable footer component
- Company info and certifications

## Development Notes

### Working with PHP Backend

1. **CORS**: Ensure your PHP backend allows requests from `http://localhost:3000`
2. **Sessions**: PHP sessions are maintained through cookies with `withCredentials`
3. **File Uploads**: Use FormData for any file upload features
4. **Redirects**: PHP redirects won't work - handle in React navigation

### Styling Strategy

Two approaches are used:
1. **External CSS**: Link to existing CSS files (e.g., Home page uses `style.css`)
2. **Inline Styles**: Complex components use inline styles (converted from PHP inline styles)

### PDF Generation

The app uses two libraries:
- **jsPDF**: For programmatic PDF generation
- **html2pdf.js**: For converting HTML to PDF (better for complex layouts)

Load these from CDN or npm packages.

## Testing Checklist

- [ ] Home page navigation
- [ ] Admin login with valid/invalid credentials
- [ ] Admin panel loads employee list
- [ ] Create new employee
- [ ] View employee timesheet
- [ ] Delete employee
- [ ] Bulk PDF download
- [ ] Mumbai login with valid/invalid credentials
- [ ] Timesheet loads current month
- [ ] Change month/year
- [ ] Edit timesheet entries
- [ ] Time picker works correctly
- [ ] Auto-save functionality
- [ ] Hours calculation
- [ ] Leave/holiday marking
- [ ] Row freezing at 6 PM
- [ ] Submit timesheet
- [ ] Session timeout
- [ ] Logout functionality

## Deployment

### For Production

1. Build the React app:
   ```bash
   npm run build
   ```

2. Copy `dist/` contents to your web server

3. Configure your web server:
   - Serve React app from root or subdirectory
   - Proxy `/api`, `/admin`, `/mumbai` to PHP backend
   - Fallback to `index.html` for client-side routing

### Apache .htaccess Example

```apache
<IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteBase /
  RewriteRule ^index\.html$ - [L]
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteCond %{REQUEST_FILENAME} !-l
  RewriteRule . /index.html [L]
</IfModule>
```

### Nginx Example

```nginx
location / {
  try_files $uri $uri/ /index.html;
}

location /api {
  # Proxy to PHP backend
}
```

## Support

For issues or questions, refer to the original PHP implementation or React documentation.

## License

Same as the original Mumbai Timesheet application.
