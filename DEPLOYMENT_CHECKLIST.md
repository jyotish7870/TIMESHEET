# Hostinger Deployment Checklist

Follow these steps in order to deploy your timesheet application to Hostinger with GitHub integration.

## ✅ Pre-Deployment Checklist

- [ ] Hostinger account active with SSH enabled
- [ ] Domain/subdomain configured and pointing to Hostinger
- [ ] GitHub repository pushed: https://github.com/jyotish7870/TIMESHEET
- [ ] SSH key generated on your computer
- [ ] Backup of local database (just in case)

---

## 📝 Step-by-Step Deployment

### 1️⃣ SSH Setup (5 minutes)

**On Your Computer:**
```powershell
# Generate SSH key (if you don't have one)
ssh-keygen -t rsa -b 4096 -C "jyotishkr7870716740@gmail.com"

# View your public key
cat ~/.ssh/id_rsa.pub
```

**Copy the entire output** (starts with `ssh-rsa`)

**In Hostinger hPanel:**
- [ ] Go to Advanced → SSH Access
- [ ] Click "Manage SSH Keys"
- [ ] Click "Add New SSH Key"
- [ ] Paste your public key
- [ ] Save

**Note your SSH details from hPanel:**
- Username: `____________` (e.g., u123456789)
- Server: `____________` (e.g., srv123.hostinger.com)
- Port: `65002` (default)

**Test connection:**
```powershell
ssh -p 65002 YOUR_USERNAME@YOUR_SERVER
```
- [ ] SSH connection successful

---

### 2️⃣ Database Setup (10 minutes)

**In Hostinger hPanel → Databases:**
- [ ] Create new MySQL database
  - Database name: `timesheet` (or your choice)
  - Note the full name with prefix: `________________`

- [ ] Create database user
  - Username: `timesheet_user`
  - Password: `________________` (save this!)
  
- [ ] Add user to database with ALL PRIVILEGES

**Import Database:**
- [ ] Open phpMyAdmin from hPanel
- [ ] Select your database
- [ ] Import → Choose file → Upload `backend/sketchcom_timesheet.sql`
- [ ] Click Go
- [ ] Import successful ✓

**Save your credentials:**
```
DB_HOST: localhost
DB_NAME: u123456789_timesheet (your full name)
DB_USER: u123456789_timesheet_user (your full name)
DB_PASSWORD: ___________________
```

---

### 3️⃣ Deploy Code to Hostinger (10 minutes)

**Connect via SSH:**
```powershell
ssh -p 65002 YOUR_USERNAME@YOUR_SERVER
```

**Clone repository:**
```bash
cd public_html
# Or: cd domains/yourdomain.com/public_html

# Clone your repository
git clone https://github.com/jyotish7870/TIMESHEET.git .
```

**If you get authentication error:**
1. Go to GitHub → Settings → Developer Settings → Personal Access Tokens
2. Generate new token (classic) with `repo` scope
3. Copy the token
4. Use: `git clone https://YOUR_TOKEN@github.com/jyotish7870/TIMESHEET.git .`

- [ ] Repository cloned successfully

**Upload deploy script:**
```bash
# The deploy.sh file should already be in the repo
chmod +x deploy.sh
```
- [ ] Deploy script ready

---

### 4️⃣ Configure Production Environment (15 minutes)

**Update Backend Config:**
```bash
cd backend/api
nano config.php
# Or use File Manager in hPanel
```

**Copy from `config.production.php` and update:**
```php
$host = 'localhost';
$dbname = 'u123456789_timesheet';  // YOUR database name
$username = 'u123456789_timesheet_user';  // YOUR username
$password = 'YOUR_DATABASE_PASSWORD';  // YOUR password
```

- [ ] config.php updated with production credentials

**Secure the config file:**
```bash
chmod 600 config.php
```

**Test database connection:**
```bash
php config.php
```
- [ ] Database connection test passed ✓

**Run Migration:**
Open in browser: `https://yourdomain.com/backend/migrate_database.php`
- [ ] Migration completed (columns added)

---

### 5️⃣ Build Frontend (10 minutes)

**On Your Local Computer:**
```powershell
cd c:\xampp\htdocs\timesheet-react\frontend

# Create production environment file
# Create: .env.production with content:
VITE_API_PATH=/backend/api

# Build
npm install
npm run build
```
- [ ] Build completed (dist folder created)

**Upload to Hostinger:**

**Option A - Via SCP:**
```powershell
scp -P 65002 -r dist/* YOUR_USERNAME@YOUR_SERVER:~/public_html/
```

**Option B - Via Git (Simpler):**
```powershell
# Add dist to git (update .gitignore first)
git add -f frontend/dist
git commit -m "Add production build"
git push origin main
```

Then on Hostinger:
```bash
cd ~/public_html
git pull origin main
cp -r frontend/dist/* .
```

- [ ] Frontend deployed

---

### 6️⃣ Configure Production URLs (5 minutes)

**Update CORS Settings:**
```bash
nano backend/api/session_security.php
```

Find and update:
```php
$allowedOrigins = [
    'https://yourdomain.com',
    'https://www.yourdomain.com'
];
```
- [ ] CORS configured

**Create .htaccess for React Router:**
Create/update `public_html/.htaccess`:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} !^/backend/
    RewriteRule ^(.*)$ /index.html [L]
</IfModule>
```
- [ ] .htaccess configured

---

### 7️⃣ Set Up Auto-Deployment (Optional - 10 minutes)

**Upload webhook handler:**
```bash
cd ~/public_html/backend/api
nano webhook.php
```

Copy content from `webhook.php` in your repo and update:
```php
$secret = 'GENERATE_A_STRONG_SECRET_HERE';
```

Generate secret:
```bash
openssl rand -hex 32
```
- [ ] webhook.php uploaded with secret

**Configure GitHub Webhook:**
1. Go to: https://github.com/jyotish7870/TIMESHEET/settings/hooks
2. Click "Add webhook"
3. Fill in:
   - Payload URL: `https://yourdomain.com/backend/api/webhook.php`
   - Content type: `application/json`
   - Secret: (paste your secret from above)
   - Events: Just the push event
   - Active: ✓
4. Add webhook

- [ ] GitHub webhook configured

**Test webhook:**
```powershell
# On your computer - make a test change
git commit --allow-empty -m "Test webhook"
git push origin main
```

Check webhook delivery in GitHub and logs on server:
```bash
tail -f ~/public_html/logs/webhook.log
```
- [ ] Webhook working

---

### 8️⃣ Test Your Production Site (15 minutes)

**Open in browser:**
- [ ] Homepage loads: `https://yourdomain.com`
- [ ] Admin login works: `https://yourdomain.com/admin`
- [ ] Mumbai login works: `https://yourdomain.com/mumbai`

**Test Admin Features:**
- [ ] Create new employee
- [ ] Assign work location
- [ ] View employee list
- [ ] Download PDF

**Test Employee Features:**
- [ ] Login as employee
- [ ] Add timesheet entry
- [ ] Save and verify data persists
- [ ] Download timesheet PDF

**Check Browser Console:**
- [ ] No CORS errors
- [ ] No API errors
- [ ] All requests return 200 OK

**Check Server Logs:**
```bash
ssh -p 65002 YOUR_USERNAME@YOUR_SERVER
tail -f ~/logs/error_log
```
- [ ] No PHP errors
- [ ] No database errors

---

## 🎉 Deployment Complete!

**Your Production URLs:**
- 🏠 Homepage: `https://yourdomain.com`
- 👔 Admin Panel: `https://yourdomain.com/admin`
- 🏢 Mumbai Office: `https://yourdomain.com/mumbai`

---

## 🔄 Future Deployment Workflow

### Manual Deployment:
```powershell
# 1. Make changes and push
git add .
git commit -m "Your changes"
git push origin main

# 2. SSH and deploy
ssh -p 65002 YOUR_USERNAME@YOUR_SERVER
cd ~/public_html
./deploy.sh
```

### Automatic Deployment (if webhook configured):
```powershell
# Just push - webhook handles the rest!
git add .
git commit -m "Your changes"
git push origin main
# ✨ Automatically deployed!
```

---

## 📞 Troubleshooting

**Database connection fails:**
- Verify credentials in `backend/api/config.php`
- Check database name has prefix
- Test: `php backend/api/config.php`

**500 Internal Server Error:**
- Check: `tail -f ~/logs/error_log`
- Verify PHP version: `php -v` (need 7.4+)

**CORS errors:**
- Update `backend/api/session_security.php`
- Add your domain to `$allowedOrigins`

**React routes show 404:**
- Check `.htaccess` in public_html
- Verify mod_rewrite enabled

**Webhook not working:**
- Check webhook.log: `tail -f ~/public_html/logs/webhook.log`
- Verify secret matches in both webhook.php and GitHub
- Check GitHub webhook delivery status

---

## 📚 Reference Files

- **Full Guide**: `HOSTINGER_DEPLOYMENT.md`
- **Deploy Script**: `deploy.sh`
- **Config Template**: `backend/api/config.production.php`
- **Webhook Handler**: `webhook.php`

---

**Need Help?**
- Hostinger Support: Live chat in hPanel
- Email: jyotishkr7870716740@gmail.com
- GitHub: https://github.com/jyotish7870/TIMESHEET

---

**Created**: January 2025
**Last Updated**: January 2025
