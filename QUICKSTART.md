# Quick Reference Guide

## Essential Files & Their Purpose

### Configuration & Bootstrap

```
appinfo/
├── info.xml              - App metadata, version, requirements
├── routes.php            - URL route definitions (24 endpoints)
└── background-jobs.xml   - Background job registration

lib/Constants.php         - App-wide constants and settings
lib/AppInfo/Application.php - Bootstrap & dependency injection
```

### Database Layer

```
lib/Db/
├── Camp.php              - Entity: Camp with share tokens
├── CampMapper.php        - Mapper: Query builder for camps
├── Registration.php      - Entity: Parent registration
├── RegistrationMapper.php - Mapper: GDPR-aware queries
├── TemplateField.php     - Entity: Form field definition
├── ParentSessionCode.php - Entity: One-time auth codes
├── PaymentStatus.php     - Entity: Payment tracking
├── AuditLog.php          - Entity: Security audit trail
└── Migration/Version000001Date20260305.php - Schema creation
```

### Business Logic (Services)

```
lib/Service/
├── PermissionService.php       - 4-role access control
├── ParentAuthService.php       - Email code generation/verification
├── TemplateEngineService.php   - Form schema validation
├── RegistrationService.php     - Camp & registration CRUD
├── AuditService.php            - Security logging
├── StatsService.php            - Analytics & reports
├── ExportService.php           - CSV/XLSX data export
├── RateLimitService.php        - Distributed rate limiting
├── BruteForceService.php       - Exponential backoff protection
├── GdprService.php             - Data export/delete/anonymize
└── NotificationService.php     - Email notifications
```

### HTTP Handlers (Controllers)

```
lib/Controller/
├── PageController.php              - Main app page
├── ApiController.php               - Template & Camp CRUD
├── PublicRegistrationController.php - Parent registration form
├── ExportController.php            - CSV/XLSX downloads
├── PaymentController.php           - Payment status updates
├── GdprController.php              - GDPR endpoints
├── CampManagementController.php    - Admin camp management
└── AdminController.php             - Admin utilities
```

### Middleware & Jobs

```
lib/Middleware/PublicRateLimitMiddleware.php  - Request rate limiting
lib/BackgroundJob/
├── CleanupParentSessionsJob.php  - 15-min cleanup
└── DataRetentionJob.php          - Daily data retention
```

---

## Common Tasks & Code Examples

### Create a Camp

```php
// In ParentAuthService
$camp = $registrationService->createCampFromTemplate(
    templateId: 1,
    campName: 'Summer Camp 2026',
    groupIds: ['teachers', 'parents'],
    capacity: 50,
    startsAt: 1719792000,  // Unix timestamp
    endsAt: 1720396800,
    initialRoles: ['teachers' => 'owner', 'parents' => 'viewer'],
    userId: 'admin'
);

// Share with parents at: /p/{$camp->getShareToken()}
```

### Submit a Registration

```php
$registration = $registrationService->submitRegistration(
    campId: 1,
    parentEmail: 'parent@example.com',
    formData: [
        'full_name' => 'John Doe',
        'age_range' => '8-10',
        'dietary_preference' => 'Vegetarian',
    ]
);

// Auto-captures consent_version and consent_timestamp
```

### Check Permissions

```php
$permissionService->canAccessCamp('user123', $campId);           // Bool
$permissionService->isOwner('user123', $campId);                 // Bool
$permissionService->isCoordinator('user123', $campId);           // Bool
$permissionService->getUserRole(...)                             // Role name
```

### Rate Limiting & Brute-Force

```php
if (!$rateLimitService->checkLimit('192.168.1.1', 'auth_request')) {
    throw new TooManyRequestsException('Rate limited');
}

if ($bruteForceService->isThrottled('user@ex.com:1')) {
    return null; // Throttled, don't process
}

$bruteForceService->recordFailedAttempt('user@ex.com:1');  // Track failure
$bruteForceService->resetAttempts('user@ex.com:1');       // Clear on success
```

### Export Data

```php
$export = $gdprService->exportParentData('parent@example.com');
// JSON includes: { email, exportDate, registrations[] }

$deletedCount = $gdprService->deleteParentData('parent@example.com');

$anonCount = $gdprService->anonymizeParentData('parent@example.com');
// Preserves: age_range, dietary_preference, allergies_exist, medical_conditions_exist
// Removes: name, email, contact info
```

### Send Email

```php
$sent = $notificationService->sendAuthCode(
    'parent@example.com',
    '123456',      // 6-digit code
    'Summer Camp 2026',
    1709736900     // Unix timestamp when expires
);

$sent = $notificationService->sendRegistrationConfirmation(
    'parent@example.com',
    'Summer Camp 2026',
    42  // registration ID
);

$notified = $notificationService->notifyCoordinators(
    ['coord1@ex.com', 'coord2@ex.com'],
    'Summer Camp 2026',
    'parent@example.com',
    42  // registration ID
);
```

### Log Audit

```php
$auditService->log(
    'gdpr_export',
    campId: null,
    registrationId: null,
    details: ['email' => 'user@ex.com']
);

$auditService->logHealthDataAccess(
    campId: 1,
    registrationId: 42,
    fields: 'medical_conditions,allergies'
);

$auditService->logExport(
    campId: 1,
    format: 'csv',
    profile: 'health'
);
```

---

## Database Queries

### Find registrations for a camp

```php
$registrations = $registrationMapper->findByCampId(1);
$submitted = array_filter($registrations, fn($r) => $r->getStatus() === 'submitted');
```

### Find registrations by parent email

```php
$registrations = $registrationMapper->findByEmail('parent@example.com');
```

### Find old registrations for cleanup

```php
$cutoff = time() - (730 * 86400); // 2 years ago
$oldRegs = $registrationMapper->findOldCompletedRegistrations($cutoff);
```

### Audit trail for a camp

```php
$logs = $auditMapper->findByCampId(1);
```

---

## Configuration & Customization

### Change Retention Periods

Edit `lib/BackgroundJob/DataRetentionJob.php`:

```php
private const REGISTRATION_RETENTION_DAYS = 730;  // Change here
private const AUDIT_LOG_RETENTION_DAYS = 365;     // Or here
```

### Adjust Rate Limits

Edit `lib/Service/RateLimitService.php`:

```php
private const LIMITS = [
    'auth_request' => ['limit' => 5, 'window' => 900],
    'auth_verify' => ['limit' => 10, 'window' => 900],
    'registration' => ['limit' => 3, 'window' => 3600],
    'default' => ['limit' => 60, 'window' => 60],
];
```

### Adjust Brute-Force Backoff

Edit `lib/Service/BruteForceService.php`:

```php
private const BACKOFF_LEVELS = [
    0 => 0,      // 1st: no wait
    1 => 60,     // 2nd: 1 min
    2 => 300,    // 3rd: 5 min
    3 => 900,    // 4th: 15 min
    4 => 3600,   // 5th: 60 min
];
```

### Email Configuration

Via Nextcloud admin settings:

- `/settings/admin` → **Basic Settings** → **Mail Settings**
- Configure SMTP host, port, auth, encryption
- Test with: `POST /api/admin/test-email`

---

## API Quick Reference

### Public Endpoints

```
GET     /p/{shareToken}                    - Show form
GET     /p/{shareToken}/schema             - Get form schema
POST    /p/{shareToken}/auth/request-code  - Request code
POST    /p/{shareToken}/auth/verify-code   - Verify code
POST    /p/{shareToken}/registrations      - Submit form
POST    /gdpr/export                       - Export data
POST    /gdpr/delete                       - Delete data
POST    /gdpr/anonymize                    - Anonymize data
```

### Admin Endpoints

```
GET     /api/admin/health                  - Health check
POST    /api/admin/test-email              - Test SMTP
GET     /api/templates                     - List templates
POST    /api/templates                     - Create template
GET     /api/camps                         - List camps
POST    /api/camps                         - Create camp
GET     /api/camps/{id}                    - Get camp
PUT     /api/camps/{id}/status             - Change status
PUT     /api/camps/{id}/settings           - Update settings
POST    /api/camps/{id}/groups             - Add group
DELETE  /api/camps/{id}/groups/{groupId}   - Remove group
POST    /api/camps/{id}/publish            - Publish camp
POST    /api/camps/{id}/close              - Close camp
DELETE  /api/camps/{id}                    - Delete camp
GET     /api/camps/{id}/registrations      - List registrations
GET     /api/camps/{id}/stats              - Get statistics
PUT     /api/camps/{id}/registrations/{id}/payment - Update payment
GET     /api/camps/{id}/exports/{profile}  - Export data
```

---

## Troubleshooting Checklist

- [ ] App enabled: `php occ app:list | grep youth`
- [ ] Database tables exist: `php occ db:list-tables | grep ytr_`
- [ ] SMTP configured: `php occ config:list system | grep mail`
- [ ] Permissions set: `ls -la lib/ | head -5` should show www-data
- [ ] No PHP errors: `tail -20 /var/www/nextcloud/data/nextcloud.log`
- [ ] Routes registered: Navigate to app and check browser console

---

## Performance Tips

1. **Enable caching**: Configure Redis for distributed cache
2. **Use database indexes**: Already included in migration
3. **Async emails**: Consider job queue for bulk operations
4. **Pagination**: APIs support offset/limit parameters
5. **Archive old data**: Don't auto-delete, consider archival
6. **Monitor rates**: Check audit logs weekly

---

## Security Checklist

- [ ] HTTPS enforced (Nextcloud config)
- [ ] Session timeout configured (24 hours default)
- [ ] Admin accounts strong passwords
- [ ] Audit logs reviewed weekly
- [ ] Data retention respected (GDPR)
- [ ] Brute-force limits monitored
- [ ] Email SMTP uses TLS/encryption

---

**For complete information, see:**

- README.md - Feature overview and usage
- DEPLOYMENT.md - Installation and operations guide
- API.md - Full API specification
- PROJECT_SUMMARY.md - Architecture and design
- CHANGELOG.md - Version history
