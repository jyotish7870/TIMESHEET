# Hostinger Deployment Guide with GitHub Integration

This guide will help you deploy your timesheet application to Hostinger with automatic deployment from GitHub using SSH.

## 🎯 Overview

We'll set up:
1. SSH access to Hostinger
2. Git repository on Hostinger server
3. Automatic deployment on `git push`
4. Production database configuration
5. Frontend build process

---

## 📋 Prerequisites

- ✅ Hostinger account with SSH enabled
- ✅ GitHub repository: https://github.com/jyotish7870/TIMESHEET
- ✅ Domain/subdomain pointed to Hostinger
- ✅ MySQL database created on Hostinger

---

## 🔐 Step 1: Set Up SSH Access to Hostinger

### 1.1 Generate SSH Key (if you don't have one)

Open PowerShell and run:
```powershell
ssh-keygen -t rsa -b 4096 -C "jyotishkr7870716740@gmail.com"
```

Press Enter to accept default location (`C:\Users\YourName\.ssh\id_rsa`)

### 1.2 Copy Your Public Key

```powershell
cat ~/.ssh/id_rsa.pub
```

Copy the entire output (starts with `ssh-rsa`)

### 1.3 Add SSH Key to Hostinger

1. Login to **Hostinger Control Panel** (hPanel)
2. Go to **Advanced** → **SSH Access**
3. Click **Manage SSH Keys**
4. Click **Add New SSH Key**
5. Paste your public key
6. Save

### 1.4 Get Your Hostinger SSH Details

In Hostinger hPanel → SSH Access, you'll find:
- **Username**: (e.g., u123456789)
- **Server**: (e.g., srv123.hostinger.com or your IP)
- **Port**: 65002 (default for Hostinger)

### 1.5 Test SSH Connection

```powershell
ssh -p 65002 u123456789@srv123.hostinger.com
```

Replace with your actual username and server. If successful, you'll see the server prompt.

---

## 🗄️ Step 2: Set Up Database on Hostinger

### 2.1 Create MySQL Database

1. Go to **Databases** → **MySQL Databases**
2. Click **Create New Database**
   - Database Name: `timesheet` (or your choice)
   - Note the full database name (e.g., `u123456789_timesheet`)
3. Create a database user:
   - Username: `timesheet_user`
   - Password: (generate strong password)
4. Add user to database with **ALL PRIVILEGES**

### 2.2 Import Database

1. Open **phpMyAdmin** from Hostinger hPanel
2. Select your database
3. Click **Import** tab
4. Upload `backend/sketchcom_timesheet.sql` from your project
5. Click **Go** to import

### 2.3 Note Your Database Credentials

```
DB_HOST: localhost
DB_NAME: u123456789_timesheet (your full database name)
DB_USER: u123456789_timesheet_user (your full username)
DB_PASSWORD: your_password
```

---

## 🚀 Step 3: Deploy to Hostinger via SSH

### 3.1 Connect to Hostinger

```powershell
ssh -p 65002 u123456789@srv123.hostinger.com
```

### 3.2 Navigate to Your Domain Directory

```bash
cd public_html
# Or if you have a subdomain:
# cd domains/timesheet.yourdomain.com/public_html
```

### 3.3 Clone Your GitHub Repository

```bash
git clone https://github.com/jyotish7870/TIMESHEET.git .
```

**Note**: The `.` at the end clones into current directory (public_html)

If you get authentication error, use HTTPS with token:
```bash
git clone https://YOUR_GITHUB_TOKEN@github.com/jyotish7870/TIMESHEET.git .
```

To create a GitHub token:
1. GitHub → Settings → Developer Settings → Personal Access Tokens → Tokens (classic)
2. Generate new token with `repo` scope
3. Copy the token

---

## ⚙️ Step 4: Configure Production Environment

### 4.1 Update Backend Configuration

```bash
cd backend/api
nano config.php
```

Or use the file manager if you prefer. Update with your Hostinger database details:

```php
<?php
// config.php - Production Configuration

$host = 'localhost';
$dbname = 'u123456789_timesheet';  // Your full database name
$username = 'u123456789_timesheet_user';  // Your full username
$password = 'YOUR_STRONG_PASSWORD';  // Your database password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die(json_encode(['success' => false, 'error' => 'Database connection failed']));
}
?>
```

### 4.2 Run Database Migration

Open in browser:
```
https://yourdomain.com/backend/migrate_database.php
```

This will add the required columns to the timesheets table.

### 4.3 Create .htaccess for Pretty URLs

In `public_html/.htaccess`:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    
    # Redirect to index.html for React Router
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} !^/backend/
    RewriteRule ^(.*)$ /index.html [L]
</IfModule>
```

---

## 🏗️ Step 5: Build and Deploy Frontend

### 5.1 Install Node.js on Hostinger (if not available)

Check if Node.js is installed:
```bash
node -v
npm -v
```

If not installed, Hostinger usually provides Node.js in **Advanced** → **Node.js** section in hPanel.

### 5.2 Build Frontend on Your Local Machine

On your local computer:
```powershell
cd c:\xampp\htdocs\timesheet-react\frontend
npm install
npm run build
```

This creates the `dist` folder with optimized production files.

### 5.3 Update Frontend Environment

Create `frontend/.env.production`:
```env
VITE_API_PATH=/backend/api
```

Rebuild:
```powershell
npm run build
```

### 5.4 Upload Frontend Build to Hostinger

**Option A: Using SCP (Recommended)**
```powershell
scp -P 65002 -r frontend/dist/* u123456789@srv123.hostinger.com:~/public_html/
```

**Option B: Using Git (Simpler)**

1. Commit the built files:
```powershell
# In your local project
git add frontend/dist
git commit -m "Add production build"
git push origin main
```

2. On Hostinger server, pull the changes:
```bash
cd ~/public_html
git pull origin main
```

3. Copy dist files to root:
```bash
cp -r frontend/dist/* .
```

---

## 🔄 Step 6: Set Up Automatic Deployment

### 6.1 Create Deployment Script on Hostinger

Connect via SSH and create a deploy script:

```bash
cd ~/public_html
nano deploy.sh
```

Add this content:
```bash
#!/bin/bash

echo "🚀 Starting deployment..."

# Navigate to project directory
cd ~/public_html

# Pull latest changes from GitHub
echo "📥 Pulling latest code from GitHub..."
git pull origin main

# Install/update Node.js dependencies (if needed)
# cd frontend
# npm install
# npm run build
# cp -r dist/* ../
# cd ..

# Copy backend files
echo "📋 Updating backend..."
# Backend files are already updated via git pull

# Set proper permissions
echo "🔐 Setting permissions..."
chmod -R 755 .
find . -type f -name "*.php" -exec chmod 644 {} \;

echo "✅ Deployment complete!"
echo "🌐 Visit your website to verify"
```

Save and make executable:
```bash
chmod +x deploy.sh
```

### 6.2 Test the Deployment Script

```bash
./deploy.sh
```

### 6.3 Set Up GitHub Webhook (Optional - Advanced)

For fully automatic deployment on push:

1. Create a webhook endpoint in your backend:

Create `backend/api/webhook.php`:
```php
<?php
// webhook.php - GitHub Webhook Handler

$secret = 'YOUR_WEBHOOK_SECRET'; // Create a strong secret

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';

// Verify signature
$expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);
if (!hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Unauthorized');
}

// Execute deployment script
$output = shell_exec('cd ~/public_html && ./deploy.sh 2>&1');
echo $output;
?>
```

2. In GitHub repository → Settings → Webhooks → Add webhook:
   - Payload URL: `https://yourdomain.com/backend/api/webhook.php`
   - Content type: `application/json`
   - Secret: (your secret from above)
   - Events: Just the push event
   - Active: ✓

Now every `git push` will automatically deploy to Hostinger!

---

## 📝 Step 7: Simplified Deployment Workflow

### For Future Updates:

**Method 1: Manual SSH Deployment**
```powershell
# On local machine - make changes and push
git add .
git commit -m "Your changes"
git push origin main

# On Hostinger - pull changes
ssh -p 65002 u123456789@srv123.hostinger.com
cd ~/public_html
./deploy.sh
```

**Method 2: With Webhook (Automatic)**
```powershell
# Just push to GitHub - webhook handles deployment automatically
git add .
git commit -m "Your changes"
git push origin main
# Done! Changes deploy automatically
```

**Method 3: Frontend Build + Deploy**
```powershell
# When you change frontend code
cd frontend
npm run build
git add dist
git commit -m "Update frontend build"
git push origin main

# Then SSH and deploy
ssh -p 65002 u123456789@srv123.hostinger.com
cd ~/public_html
./deploy.sh
cp -r frontend/dist/* .
```

---

## 🔧 Step 8: Important Configuration

### 8.1 Update Session Security for Production

Edit `backend/api/session_security.php`:

Change:
```php
$allowedOrigins = [
    'http://localhost:3000',
    'http://localhost:3001',
    'http://localhost:5173'
];
```

To:
```php
$allowedOrigins = [
    'https://yourdomain.com',
    'https://www.yourdomain.com'
];
```

### 8.2 Secure config.php

Make sure `config.php` is not accessible via browser:

In `backend/api/.htaccess`:
```apache
<Files "config.php">
    Order Allow,Deny
    Deny from all
</Files>
```

### 8.3 Set Proper File Permissions

```bash
# On Hostinger
cd ~/public_html
chmod -R 755 .
find . -type f -name "*.php" -exec chmod 644 {} \;
chmod 600 backend/api/config.php
```

---

## 📱 Step 9: Test Your Production Site

1. **Test Admin Login**: `https://yourdomain.com/admin`
2. **Test Mumbai Login**: `https://yourdomain.com/mumbai`
3. **Test Database**: Create employee, add timesheet entry
4. **Test PDF Download**: Download timesheet PDF
5. **Check Browser Console**: Look for any errors

---

## 🐛 Troubleshooting

### Issue: 500 Internal Server Error
- Check error logs: `tail -f ~/logs/error_log`
- Check PHP version (required: 7.4+)
- Verify database credentials in `config.php`

### Issue: Database Connection Failed
- Verify database name includes prefix (e.g., `u123456789_timesheet`)
- Check username has access to database
- Run: `php backend/api/config.php` to test connection

### Issue: React Router 404 Errors
- Ensure `.htaccess` is configured correctly
- Check mod_rewrite is enabled on server

### Issue: CORS Errors
- Update `session_security.php` with production domain
- Check `Access-Control-Allow-Origin` headers

### Issue: Git Pull Authentication Failed
- Use GitHub Personal Access Token
- Or add deploy key in GitHub → Settings → Deploy Keys

---

## ✅ Quick Reference Commands

### Connect to Hostinger:
```bash
ssh -p 65002 u123456789@srv123.hostinger.com
```

### Deploy Latest Changes:
```bash
cd ~/public_html
./deploy.sh
```

### View Logs:
```bash
tail -f ~/logs/error_log
tail -f ~/logs/access_log
```

### Check PHP Version:
```bash
php -v
```

### Test Database Connection:
```bash
php backend/api/config.php
```

---

## 🎉 You're Done!

Your timesheet application is now deployed on Hostinger with GitHub integration!

**Production URLs:**
- Admin Panel: `https://yourdomain.com/admin`
- Mumbai Office: `https://yourdomain.com/mumbai`
- API Endpoint: `https://yourdomain.com/backend/api/`

**Deployment Process:**
1. Make changes locally
2. Commit and push to GitHub
3. SSH to Hostinger and run `./deploy.sh`
4. (Or use webhook for automatic deployment)

---

## 📧 Support

If you face any issues:
- Hostinger Support: Live chat in hPanel
- GitHub Issues: https://github.com/jyotish7870/TIMESHEET/issues
- Email: jyotishkr7870716740@gmail.com

---

**Last Updated**: January 2025
