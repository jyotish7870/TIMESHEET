# 🚀 Quick Deployment Reference

## SSH Connection Details

Fill in your Hostinger SSH details here for quick reference:

```
Username: _____________________ (e.g., u123456789)
Server: _______________________ (e.g., srv123.hostinger.com)
Port: 65002
```

**Quick Connect:**
```bash
ssh -p 65002 USERNAME@SERVER
```

---

## Database Credentials

Fill in after creating database in Hostinger:

```
DB_HOST: localhost
DB_NAME: _____________________
DB_USER: _____________________
DB_PASSWORD: _________________
```

---

## GitHub Repository

```
Repository: https://github.com/jyotish7870/TIMESHEET
Username: jyotish7870
Email: jyotishkr7870716740@gmail.com
```

---

## Common Commands

### Deploy Latest Changes:
```bash
ssh -p 65002 USERNAME@SERVER
cd ~/public_html
./deploy.sh
```

### View Error Logs:
```bash
ssh -p 65002 USERNAME@SERVER
tail -f ~/logs/error_log
```

### View Webhook Logs:
```bash
ssh -p 65002 USERNAME@SERVER
tail -f ~/public_html/logs/webhook.log
```

### Test Database Connection:
```bash
ssh -p 65002 USERNAME@SERVER
cd ~/public_html/backend/api
php config.php
```

### Manual Git Pull:
```bash
ssh -p 65002 USERNAME@SERVER
cd ~/public_html
git pull origin main
```

---

## Production URLs

Update with your actual domain:

```
Homepage: https://________________
Admin Panel: https://________________/admin
Mumbai Office: https://________________/mumbai
API Endpoint: https://________________/backend/api/
```

---

## Webhook Configuration

**Webhook URL:**
```
https://yourdomain.com/backend/api/webhook.php
```

**Secret Key:** (generate with `openssl rand -hex 32`)
```
_____________________________________________
```

Save this in both:
1. `backend/api/webhook.php` (on server)
2. GitHub → Settings → Webhooks

---

## File Locations on Server

```
Project Root: ~/public_html/
Config File: ~/public_html/backend/api/config.php
Deploy Script: ~/public_html/deploy.sh
Webhook: ~/public_html/backend/api/webhook.php
Error Log: ~/logs/error_log
Webhook Log: ~/public_html/logs/webhook.log
```

---

## Emergency Contacts

```
Hostinger Support: Live chat in hPanel
Developer: jyotishkr7870716740@gmail.com
GitHub Issues: https://github.com/jyotish7870/TIMESHEET/issues
```

---

## Checklist After Each Deployment

- [ ] Test admin login
- [ ] Test employee login
- [ ] Check browser console for errors
- [ ] Check server error logs
- [ ] Test PDF download
- [ ] Test timesheet save
- [ ] Verify database updates

---

## Backup Commands

### Backup Database:
```bash
ssh -p 65002 USERNAME@SERVER
mysqldump -u DB_USER -p DB_NAME > backup_$(date +%Y%m%d).sql
```

### Backup Files:
```bash
ssh -p 65002 USERNAME@SERVER
cd ~/public_html
tar -czf backup_$(date +%Y%m%d).tar.gz backend frontend
```

---

**Print this page and keep it handy during deployment!**
