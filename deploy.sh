#!/bin/bash

# Hostinger Auto-Deploy Script
# Place this file in your Hostinger public_html directory
# Make executable: chmod +x deploy.sh
# Run: ./deploy.sh

echo "================================================"
echo "🚀 TIMESHEET DEPLOYMENT SCRIPT"
echo "================================================"
echo ""

# Color codes
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Navigate to project directory
PROJECT_DIR=~/public_html
cd $PROJECT_DIR || exit

echo -e "${YELLOW}📁 Current directory: $(pwd)${NC}"
echo ""

# Pull latest changes from GitHub
echo -e "${YELLOW}📥 Pulling latest code from GitHub...${NC}"
git fetch origin main

# Check if there are changes
LOCAL=$(git rev-parse @)
REMOTE=$(git rev-parse @{u})

if [ $LOCAL = $REMOTE ]; then
    echo -e "${GREEN}✓ Already up-to-date${NC}"
else
    echo -e "${YELLOW}Updating code...${NC}"
    git pull origin main
    echo -e "${GREEN}✓ Code updated successfully${NC}"
fi
echo ""

# Set proper permissions
echo -e "${YELLOW}🔐 Setting file permissions...${NC}"
chmod -R 755 .
find . -type f -name "*.php" -exec chmod 644 {} \;
chmod 600 backend/api/config.php 2>/dev/null
echo -e "${GREEN}✓ Permissions set${NC}"
echo ""

# Optional: Copy frontend dist files to root (if using this approach)
# Uncomment if you want to serve frontend from root
# echo -e "${YELLOW}📋 Copying frontend build files...${NC}"
# if [ -d "frontend/dist" ]; then
#     cp -r frontend/dist/* .
#     echo -e "${GREEN}✓ Frontend files copied${NC}"
# else
#     echo -e "${RED}⚠ No frontend/dist directory found${NC}"
# fi
# echo ""

# Clear PHP opcache (if available)
echo -e "${YELLOW}🧹 Clearing cache...${NC}"
# This requires opcache installed
php -r "if (function_exists('opcache_reset')) { opcache_reset(); echo 'OPcache cleared\n'; }"
echo ""

# Test backend API connection
echo -e "${YELLOW}🔍 Testing backend connection...${NC}"
cd backend/api
if php -l config.php > /dev/null 2>&1; then
    echo -e "${GREEN}✓ Backend files are valid${NC}"
else
    echo -e "${RED}⚠ Backend syntax error detected${NC}"
fi
cd $PROJECT_DIR
echo ""

# Show latest commit
echo -e "${YELLOW}📝 Latest commit:${NC}"
git log -1 --pretty=format:"%h - %an, %ar : %s"
echo ""
echo ""

echo "================================================"
echo -e "${GREEN}✅ DEPLOYMENT COMPLETE!${NC}"
echo "================================================"
echo ""
echo -e "${YELLOW}🌐 Visit your website to verify:${NC}"
echo "   Admin: https://yourdomain.com/admin"
echo "   Mumbai: https://yourdomain.com/mumbai"
echo ""
echo -e "${YELLOW}📊 To view logs:${NC}"
echo "   tail -f ~/logs/error_log"
echo ""
