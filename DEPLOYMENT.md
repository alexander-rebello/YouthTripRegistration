# Deployment & Verification Guide

## Pre-Deployment Checklist

- [ ] Nextcloud 31 or higher installed
- [ ] PHP 8.2 or higher
- [ ] Database configured (MySQL/MariaDB recommended)
- [ ] SMTP mail server configured
- [ ] `/var/www/nextcloud/apps/` directory writable
- [ ] PHP extensions: `json`, `pdo`, `pdo_mysql` (or pdo_sqlite)

## Installation Steps

### 1. Copy Application Files

```bash
# As root or using sudo
cd /var/www/nextcloud/apps
git clone https://github.com/yourusername/youthtripregistration.git
# OR
cp -r yourtripregistration /var/www/nextcloud/apps/

# Set proper permissions
chown -R www-data:www-data /var/www/nextcloud/apps/youthtripregistration
```

### 2. Enable Application

```bash
cd /var/www/nextcloud
sudo -u www-data php occ app:enable youthtripregistration
```

Output should show: `Youth Trip Registration enabled`

### 3. Run Database Migrations

```bash
sudo -u www-data php occ migrations:migrate youthtripregistration
```

This creates 8 database tables with proper indexes.

### 4. Verify File Permissions

```bash
# File permissions should be:
# - App directory: 755 (rwxr-xr-x)
# - Files: 644 (rw-r--r--)
# - Directories: 755

find /var/www/nextcloud/apps/youthtripregistration -type d -exec chmod 755 {} \;
find /var/www/nextcloud/apps/youthtripregistration -type f -exec chmod 644 {} \;
chmod 644 /var/www/nextcloud/apps/youthtripregistration/appinfo/info.xml
```

## Post-Installation Verification

### 1. Check Application Status

```bash
sudo -u www-data php occ app:list | grep youth
```

Should output:

```
  - youthtripregistration (1.0.0)
```

### 2. Verify Database Tables

```bash
# MySQL/MariaDB
mysql -u nextcloud -p nextcloud -e "SHOW TABLES LIKE 'ytr_%';"

# Should show 8 tables:
# ytr_camps
# ytr_camp_templates
# ytr_template_fields
# ytr_registrations
# ytr_parent_session_codes
# ytr_payment_statuses
# ytr_audit_logs
# ytr_audit_log_mappers
```

### 3. Test API Endpoint

```bash
# Health check (requires admin token)
curl -X GET http://nextcloud.local/ocs/v2.php/apps/youthtripregistration/api/admin/health \
  -H "OCS-APIRequest: true" \
  -u admin:password

# Expected response:
# {
#   "status": "healthy",
#   "timestamp": "2026-03-05T10:00:00Z",
#   "version": "1.0.0"
# }
```

### 4. Test Email Configuration

```bash
# Send test email
curl -X POST http://nextcloud.local/ocs/v2.php/apps/youthtripregistration/api/admin/test-email \
  -H "OCS-APIRequest: true" \
  -u admin:password \
  -d "recipientEmail=test@example.com"

# Check logs if email fails
tail -f /var/www/nextcloud/data/nextcloud.log | grep youthtripregistration
```

## Configuration

### Email Settings

Mail configuration is inherited from Nextcloud settings in `/var/www/nextcloud/config/config.php`:

```php
'mail_from_address' => 'noreply',
'mail_domain' => 'example.com',
'mail_smtpmode' => 'smtp',
'mail_smtphost' => 'mail.example.com',
'mail_smtpport' => 587,
'mail_smtpauth' => true,
'mail_smtpauthtype' => 'LOGIN',
'mail_smtpname' => 'smtp_user',
'mail_smtppassword' => 'smtp_password',
'mail_smtptimeout' => 10,
```

Verify mail settings work:

```bash
sudo -u www-data php occ config:list system | grep mail
```

### Data Retention Policies

Edit `lib/BackgroundJob/DataRetentionJob.php`:

```php
// Change retention periods (in days)
private const REGISTRATION_RETENTION_DAYS = 730;  // 2 years
private const AUDIT_LOG_RETENTION_DAYS = 365;     // 1 year
```

### Rate Limiting Thresholds

Edit `lib/Service/RateLimitService.php`:

```php
private const LIMITS = [
    'auth_request' => ['limit' => 5, 'window' => 900],      // 5 per 15 min
    'auth_verify' => ['limit' => 10, 'window' => 900],      // 10 per 15 min
    'registration' => ['limit' => 3, 'window' => 3600],     // 3 per hour
    'default' => ['limit' => 60, 'window' => 60],           // 60 per minute
];
```

### Brute-Force Protection Levels

Edit `lib/Service/BruteForceService.php`:

```php
private const BACKOFF_LEVELS = [
    0 => 0,      // First attempt: no delay
    1 => 60,     // After 1st failure: 1 minute
    2 => 300,    // After 2nd failure: 5 minutes
    3 => 900,    // After 3rd failure: 15 minutes
    4 => 3600,   // After 4th failure: 60 minutes
];
```

## Troubleshooting

### Application Not Appearing in Admin Panel

```bash
# Check for errors
sudo -u www-data php occ app:check-code youthtripregistration

# Verify app is enabled
sudo -u www-data php occ app:list | grep youth

# Re-enable if needed
sudo -u www-data php occ app:disable youthtripregistration
sudo -u www-data php occ app:enable youthtripregistration
```

### Database Migration Failed

```bash
# Check migration status
sudo -u www-data php occ migrations:status youthtripregistration

# If stuck, check error
tail -100 /var/www/nextcloud/data/nextcloud.log | grep -i youth

# Reset to start (USE WITH CAUTION)
sudo -u www-data php occ migrations:execute --target=0 youthtripregistration
sudo -u www-data php occ migrations:migrate youthtripregistration
```

### Email Not Sending

1. **Verify SMTP Configuration**:

   ```bash
   sudo -u www-data php occ config:list system | grep -i mail
   ```

2. **Test Mail Settings**:

   ```bash
   # Use Nextcloud mail test
   # In NC Admin > Settings > Basic Settings, scroll down to "Send mail"
   # Enter test email and click "Send test email"
   ```

3. **Check Logs**:

   ```bash
   tail -50 /var/www/nextcloud/data/nextcloud.log | grep -i mail
   ```

4. **Firewall Issues**:
   ```bash
   # Test SMTP connectivity
   nc -zv mail.example.com 587
   ```

### High CPU Usage / Performance Issues

1. **Check Background Jobs**:

   ```bash
   sudo -u www-data php occ background:queue:status
   ```

2. **Verify Cron Setup**:

   ```bash
   sudo -u www-data crontab -l | grep nextcloud
   # Should show: */5 * * * * /path/to/nextcloud/occ background:queue:execute
   ```

3. **Check Cache Configuration**:
   - Verify APCu or Redis is configured for distributed cache
   - In `/var/www/nextcloud/config/config.php`:
   ```php
   'memcache.distributed' => '\\OC\\Memcache\\Redis',
   'memcache.locking' => '\\OC\\Memcache\\Redis',
   ```

### Database Lock Issues

```bash
# If migrations are stuck
sudo -u www-data php occ migration:lock-clear --force
```

## Upgrading

### Backup First

```bash
# Backup database
mysqldump -u nextcloud -p nextcloud > /tmp/nextcloud_backup_$(date +%s).sql

# Backup app directory
cp -r /var/www/nextcloud/apps/youthtripregistration /tmp/youthtripregistration_backup_$(date +%s)
```

### Upgrade Steps

```bash
# Stop cron (if running)
sudo systemctl stop cron

# Pull new version
cd /var/www/nextcloud/apps/youthtripregistration
git pull

# Run migrations
sudo -u www-data php occ migrations:migrate youthtripregistration

# Verify
sudo -u www-data php occ app:check-code youthtripregistration

# Clear cache
sudo -u www-data php occ maintenance:mimetype:update-db
sudo -u www-data php occ maintenance:filecache:clear-previous-versions

# Start cron
sudo systemctl start cron
```

## Security Best Practices

1. **Always use HTTPS** in production (configure `overwrite.cli.url`)
2. **Keep Nextcloud updated** with latest security patches
3. **Configure fail2ban** for brute-force protection
4. **Regular backups** of database and app files
5. **Monitor audit logs** regularly:
   ```bash
   tail -f /var/www/nextcloud/data/nextcloud.log | grep youthtripregistration
   ```
6. **Rotate session tokens** by adjusting TTL:
   - `PARENT_SESSION_TTL_SECONDS` in Constants.php (default: 24 hours)
7. **Review GDPR compliance** regularly:
   - Ensure data retention policies are met
   - Audit deletion requests in logs

## Load Testing

For testing under load:

```bash
# Example: 100 concurrent requests to /p/{shareToken}
ab -n 1000 -c 100 http://nextcloud.local/apps/youthtripregistration/p/test_token_here

# Verify rate limiting kicks in
# Should see HTTP 429 (Too Many Requests) responses
```

## Monitoring

### Key Metrics to Monitor

1. **Response Times**:

   ```bash
   tail -f /var/www/nextcloud/data/nextcloud.log | grep "GET.*youthtripregistration"
   ```

2. **Failed Verifications**:

   ```sql
   SELECT COUNT(*) FROM ytr_audit_logs WHERE action LIKE 'brute_force%';
   ```

3. **GDPR Requests**:

   ```sql
   SELECT action, COUNT(*) FROM ytr_audit_logs
   WHERE action LIKE 'gdpr_%'
   GROUP BY action;
   ```

4. **Email Failures**:
   ```bash
   grep -i "mail\|email\|notification" /var/www/nextcloud/data/nextcloud.log | tail -20
   ```

## Version History

- **v1.0.0** (2026-03-05) - Initial release
  - Core registration flow
  - GDPR compliance
  - Brute-force protection
  - Email notifications

---

**Support**: For issues, check logs and PHP `error_log` configuration
