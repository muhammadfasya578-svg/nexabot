# NexaBot SaaS Platform - Deployment & Setup Guide

## Phase 1: Prerequisites

### System Requirements
- PHP 8.4+
- MySQL 8.0+
- Redis 6.0+
- Node.js LTS
- Docker & Docker Compose

### Environment Configuration
Create `.env` file:
```env
APP_NAME=NexaBot
APP_ENV=production
APP_DEBUG=false
APP_URL=https://nexabot.app

# Database
DB_CONNECTION=mysql
DB_HOST=mariadb
DB_PORT=3306
DB_DATABASE=nexabot
DB_USERNAME=nexabot
DB_PASSWORD=<secure_password>

# Redis
REDIS_HOST=redis
REDIS_PORT=6379

# Google OAuth
GOOGLE_CLIENT_ID=<your_google_client_id>
GOOGLE_CLIENT_SECRET=<your_google_client_secret>

# Midtrans Payment
MIDTRANS_SERVER_KEY=<your_midtrans_server_key>
MIDTRANS_CLIENT_KEY=<your_midtrans_client_key>
MIDTRANS_IS_PRODUCTION=true

# Evolution API (WhatsApp)
EVOLUTION_API_URL=http://evolution-api:3333
EVOLUTION_API_KEY=<your_evolution_api_key>
EVOLUTION_MOCK=false

# AI - Gemini
SERVICES_GEMINI_API_KEY=<your_gemini_api_key>
SERVICES_GEMINI_MODEL=gemini-1.5-flash

# Queue
QUEUE_CONNECTION=redis

# Cache
CACHE_DRIVER=redis

# Mail
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=465
MAIL_USERNAME=<your_username>
MAIL_PASSWORD=<your_password>
```

---

## Phase 2: Installation

### 1. Clone & Install Dependencies
```bash
cd /home/blehkenzz/Docker/nexabot

# Install Composer dependencies
composer install --no-dev --optimize-autoloader

# Install Node dependencies
npm install --legacy-peer-deps

# Generate app key
php artisan key:generate

# Build frontend assets
npm run build
```

### 2. Run Migrations & Seeders
```bash
# Create all database tables
php artisan migrate --force

# Seed initial data (packages, etc.)
php artisan db:seed --class=PackageSeeder

# Create storage symlink for file uploads
php artisan storage:link --force
```

### 3. Set Permissions
```bash
# Set proper ownership
sudo chown -R www-data:www-data storage bootstrap

# Set permissions
chmod -R 755 storage bootstrap
chmod -R 775 storage bootstrap/cache
```

---

## Phase 3: Configuration

### 1. Laravel Configuration
```bash
# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Optimize autoloader
composer dump-autoload --optimize
```

### 2. Queue Setup
```bash
# Start queue worker
php artisan queue:work --timeout=60 --tries=3 --queue=default,broadcasts,automations
```

### 3. Scheduler Setup (in crontab)
```bash
* * * * * cd /home/blehkenzz/Docker/nexabot && php artisan schedule:run >> /dev/null 2>&1
```

---

## Phase 4: Docker Deployment

### docker-compose.yml Structure
```yaml
version: '3.8'

services:
  app:
    build: .
    ports:
      - "80:8000"
    environment:
      - APP_ENV=production
    volumes:
      - ./storage:/var/www/storage
      - ./bootstrap/cache:/var/www/bootstrap/cache
    depends_on:
      - mariadb
      - redis
    networks:
      - nexabot

  mariadb:
    image: mariadb:11
    environment:
      MYSQL_DATABASE: nexabot
      MYSQL_USER: nexabot
      MYSQL_PASSWORD: <secure_password>
      MYSQL_ROOT_PASSWORD: <root_password>
    volumes:
      - mariadb_data:/var/lib/mysql
    networks:
      - nexabot

  redis:
    image: redis:7-alpine
    networks:
      - nexabot

  nginx:
    image: nginx:alpine
    ports:
      - "8080:80"
    volumes:
      - ./public:/var/www/public
      - ./docker/nginx.conf:/etc/nginx/conf.d/default.conf
    depends_on:
      - app
    networks:
      - nexabot

volumes:
  mariadb_data:

networks:
  nexabot:
```

### Start Services
```bash
docker-compose up -d
docker-compose exec app php artisan migrate --force
docker-compose exec app php artisan db:seed --class=PackageSeeder
```

---

## Phase 5: Production Checklist

- [ ] All migrations run successfully
- [ ] APP_DEBUG=false in production
- [ ] All secrets configured in .env
- [ ] Database backups configured
- [ ] Redis persistence enabled
- [ ] Queue workers running
- [ ] Scheduler configured
- [ ] SSL/TLS certificates installed
- [ ] Firewall rules configured
- [ ] CDN setup for static assets
- [ ] Email service configured
- [ ] Payment gateway active
- [ ] Monitoring & logging setup
- [ ] Backup strategy implemented
- [ ] Disaster recovery plan

---

## Phase 6: SSL/TLS Setup

### Using Let's Encrypt with Certbot
```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-nginx

# Generate certificate
sudo certbot certonly --nginx -d nexabot.app

# Auto-renewal
sudo systemctl enable certbot.timer
sudo systemctl start certbot.timer
```

### Nginx Configuration
```nginx
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name nexabot.app;

    ssl_certificate /etc/letsencrypt/live/nexabot.app/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/nexabot.app/privkey.pem;

    root /var/www/public;
    index index.php;

    location ~ \.php$ {
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

---

## Phase 7: Monitoring & Logging

### Application Logging
```bash
# View logs
tail -f storage/logs/laravel.log

# Clear old logs
php artisan logs:clear
```

### Queue Monitoring
```bash
# Monitor queue
php artisan queue:monitor

# Retry failed jobs
php artisan queue:retry all
```

### Health Checks
```bash
# Setup health check endpoint
# GET /health should return 200 OK

# Automated monitoring
# Set up external monitoring service (e.g., Uptime Kuma)
```

---

## Phase 8: Database Backup Strategy

### Automated Backups
```bash
#!/bin/bash
# backup.sh

BACKUP_DIR="/var/backups/nexabot"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

# Database backup
mysqldump -u nexabot -p<password> nexabot > $BACKUP_DIR/nexabot_$TIMESTAMP.sql

# Compress
gzip $BACKUP_DIR/nexabot_$TIMESTAMP.sql

# Upload to S3 (optional)
aws s3 cp $BACKUP_DIR/nexabot_$TIMESTAMP.sql.gz s3://nexabot-backups/

# Keep only last 30 days
find $BACKUP_DIR -mtime +30 -delete
```

Cron job:
```bash
0 2 * * * /bin/bash /opt/backup.sh >> /var/log/nexabot-backup.log 2>&1
```

---

## Phase 9: Security Hardening

### Database Security
```bash
# Change default MySQL password
mysql -u root -p
ALTER USER 'nexabot'@'localhost' IDENTIFIED BY '<new_secure_password>';
FLUSH PRIVILEGES;
```

### File Permissions
```bash
# Only www-data should access storage
chmod 750 storage
chmod 750 bootstrap/cache

# Restrict sensitive files
chmod 640 .env
chmod 640 database/seeders/*
```

### Firewall Rules
```bash
# UFW (Ubuntu)
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp      # SSH
sudo ufw allow 80/tcp      # HTTP
sudo ufw allow 443/tcp     # HTTPS
sudo ufw enable
```

### Rate Limiting
Configure in `config/throttle.php`:
- API: 1000 requests per hour
- Login: 5 attempts per minute
- Password reset: 3 attempts per hour

---

## Phase 10: Performance Optimization

### Caching Strategy
```php
// Cache frequently accessed data
Cache::remember('user.packages', 3600, function () {
    return Package::all();
});

// Cache database queries
Cache::remember('active.subscriptions', 1800, function () {
    return Subscription::where('status', 'active')->get();
});
```

### Database Optimization
```sql
-- Add indexes for frequently queried columns
CREATE INDEX idx_user_id ON subscriptions(user_id);
CREATE INDEX idx_status ON subscriptions(status);
CREATE INDEX idx_created_at ON messages(created_at);
```

### Asset Optimization
```bash
# Minify CSS and JS
npm run build --production

# Gzip compression in Nginx
gzip on;
gzip_types text/plain application/json text/css text/javascript;
```

---

## Phase 11: Monitoring Stack

### Recommended Tools
- **Error Tracking**: Sentry
- **Uptime Monitoring**: Uptime Kuma / Pingdom
- **Performance**: New Relic / Datadog
- **Logs**: ELK Stack / CloudWatch
- **Metrics**: Prometheus + Grafana

---

## Quick Troubleshooting

### Queue Issues
```bash
# Check queue status
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Clear queue
php artisan queue:flush
```

### Cache Issues
```bash
# Clear all cache
php artisan cache:clear

# Clear specific cache
php artisan cache:forget key-name
```

### Database Issues
```bash
# Check migrations status
php artisan migrate:status

# Reset database (development only!)
php artisan migrate:refresh --seed
```

---

## Support & Maintenance

### Regular Updates
- Update dependencies monthly: `composer update`
- Monitor security advisories: `composer audit`
- Update Laravel versions on schedule

### Performance Review
- Monthly query performance analysis
- Weekly log review for errors
- Monthly backup restoration test

