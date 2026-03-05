# Youth Trip Registration for Nextcloud

A comprehensive Nextcloud application for managing youth camp registrations with dynamic form templates, parent authentication, GDPR compliance, and admin management features.

## Features

### Core Functionality

- **Dynamic Form Templates**: Create customizable registration forms with 14+ field types
- **Parent Registration Flow**: Email-based code verification with brute-force protection
- **Camp Management**: Create, publish, and manage multiple youth camps
- **Role-Based Access Control**: Owner, Coordinator, Finance, Viewer roles with group-based permissions
- **Flexible Registration Fields**: Text, number, dropdown, checkbox, file upload, date, time, and more
- **Conditional Field Visibility**: Show/hide fields based on other field values
- **Multi-Level Data Access**: Public, Health, Internal Notes access levels

### Admin Features

- **Dashboard**: View statistics, registration counts, and payment status
- **Status Tracking**: Track registrations through submitted → reviewed → completed workflow
- **Export Options**: CSV and XLSX exports with role-based filtering
- **Payment Management**: Track payment status (unpaid, partial, paid, waived)
- **Group Management**: Assign Nextcloud groups to camps with role delegation
- **Audit Logging**: Track all sensitive actions (health data access, exports, deletions)

### Parent Features

- **Email Verification**: Secure 6-digit one-time code verification (15-min TTL)
- **Form Submission**: Submit registration data with automatic validation
- **Confirmation Emails**: Receive confirmation upon successful registration
- **GDPR Rights**:
  - Export personal data
  - Request data deletion
  - Request data anonymization

### Security Features

- **Rate Limiting**:
  - Auth requests: 5 per 15 minutes
  - Auth verification: 10 per 15 minutes
  - Registration submission: 3 per hour
- **Brute-Force Protection**:
  - Exponential backoff: 1min → 5min → 15min → 60min → blocked
  - Tracks failed attempts per email+camp
  - Automatic reset after successful verification
- **Consent Tracking**: Version control for GDPR compliance
- **Data Retention**: Automatic cleanup (2-year registrations, 1-year audit logs)

## Installation

1. Clone or extract the app to: `/var/www/nextcloud/apps/youthtripregistration/`

2. Enable the app:

   ```bash
   sudo -u www-data php occ app:enable youthtripregistration
   ```

3. Run migrations:

   ```bash
   sudo -u www-data php occ migrations:execute youthtripregistration
   ```

4. Configure email (Nextcloud mail settings):
   - Make sure Nextcloud SMTP is configured in `config/config.php`
   - Test email: `POST /api/admin/test-email`

## API Endpoints

### Admin Endpoints (Requires NC Admin)

#### Utility

- `GET /api/admin/health` - Application health check
- `POST /api/admin/test-email` - Send test email

#### Templates

- `GET /api/templates` - List all templates
- `POST /api/templates` - Create new template

#### Camps

- `GET /api/camps` - List user's accessible camps
- `POST /api/camps` - Create new camp
- `GET /api/camps/{campId}` - Get camp details
- `PUT /api/camps/{campId}/status` - Update camp status
- `PUT /api/camps/{campId}/settings` - Update camp settings
- `POST /api/camps/{campId}/groups` - Add group to camp
- `DELETE /api/camps/{campId}/groups/{groupId}` - Remove group
- `POST /api/camps/{campId}/publish` - Publish camp
- `POST /api/camps/{campId}/close` - Close registrations
- `DELETE /api/camps/{campId}` - Delete camp

#### Registrations

- `GET /api/camps/{campId}/registrations` - List registrations
- `GET /api/camps/{campId}/stats` - Get camp statistics
- `PUT /api/camps/{campId}/registrations/{registrationId}/payment` - Update payment status

#### Exports

- `GET /api/camps/{campId}/exports/{profile}` - Export data (CSV/XLSX)
  - Profiles: `summary`, `detailed`, `health`, `finance`

### Public Endpoints (No Authentication)

#### Registration Form

- `GET /p/{shareToken}` - View registration form page
- `GET /p/{shareToken}/schema` - Get form schema (JSON)

#### Parent Authentication

- `POST /p/{shareToken}/auth/request-code` - Request verification code
  - Sends code via email
  - Parameters: `email`
  - Returns: `expiresAt` (Unix timestamp)

- `POST /p/{shareToken}/auth/verify-code` - Verify code and get session token
  - Parameters: `email`, `code`
  - Returns: `sessionToken` (64-char alphanumeric)

#### Registration Submission

- `POST /p/{shareToken}/registrations` - Submit registration
  - Parameters: `parentEmail`, `formData` (object)
  - Requires: Valid form data matching template schema
  - Returns: `registrationId`

### GDPR Endpoints

- `POST /gdpr/export` - Export personal data
  - Parameters: `email`, `sessionToken`
  - Returns: All registrations and metadata as JSON

- `POST /gdpr/delete` - Delete personal data
  - Parameters: `email`, `sessionToken`
  - Returns: Count of deleted registrations

- `POST /gdpr/anonymize` - Anonymize personal data
  - Parameters: `email`, `sessionToken`
  - Preserves: Age range, dietary preferences, allergies, medical conditions
  - Removes: Name, email, contact information

## Database Schema

### Tables

- **ytr_camps** - Camp metadata, dates, capacity, share tokens
- **ytr_camp_templates** - Template definitions for registration forms
- **ytr_template_fields** - Form field definitions (type, validation, access level)
- **ytr_registrations** - Parent registration submissions, status, consent tracking
- **ytr_parent_session_codes** - One-time verification codes with attempt tracking
- **ytr_payment_statuses** - Payment tracking per registration
- **ytr_audit_logs** - Audit trail of sensitive actions
- **ytr_audit_log_mapper** - Query support for audit logs

### Key Design Decisions

- **Timestamps**: Unix seconds (integer) for compatibility
- **JSON Columns**: Form data stored as JSON for flexibility
- **Immutable Records**: Once submitted, registration data is immutable for audit
- **Hashed Codes**: One-time codes are stored hashed (SHA256)
- **Consent Versioning**: Track which consent version was accepted when

## Configuration

### Constants (lib/Constants.php)

```php
// Authentication
MAX_PARENT_CODE_ATTEMPTS = 5
PARENT_CODE_TTL_SECONDS = 900 (15 minutes)
PARENT_SESSION_TTL_SECONDS = 86400 (24 hours)

// GDPR
CURRENT_CONSENT_VERSION = 1
DATA_RETENTION_DAYS = 730 (2 years)
```

### Email Configuration

Configuration is handled via Nextcloud system settings:

1. Navigate to **Admin Settings** → **Basic Settings**
2. Configure:
   - Mail server host
   - Port (usually 587 for TLS or 25)
   - Encryption (TLS recommended)
   - Authentication (if required)
   - From address (used as app sender)

Test email endpoint: `POST /api/admin/test-email`

## Development

### File Structure

```
lib/
  ├── AppInfo/
  │   ├── Application.php          - Bootstrap & middleware registration
  │   └── info.xml                 - App metadata
  ├── Controller/                  - HTTP request handlers
  ├── Db/                          - Entity classes & mappers
  ├── Middleware/                  - Request/response hooks
  ├── Service/                     - Business logic
  │   ├── RateLimitService.php     - Distributed cache rate limiting
  │   ├── BruteForceService.php    - Exponential backoff protection
  │   ├── GdprService.php          - Data export/delete/anonymize
  │   ├── NotificationService.php  - Email sending
  │   └── ...
  ├── BackgroundJob/               - Async tasks
  │   ├── CleanupParentSessionsJob.php  - 15-min cleanup
  │   └── DataRetentionJob.php          - Daily data cleanup
  ├── Migration/                   - Database schema
  └── Constants.php                - App-wide constants
```

### Creating a New Template

```bash
POST /api/templates
Content-Type: application/json

{
  "name": "Youth Camp 2026",
  "description": "Standard registration form",
  "fields": [
    {
      "name": "full_name",
      "display_name": "Full Name",
      "type": "text",
      "required": true,
      "access_level": "public"
    },
    {
      "name": "dietary_preference",
      "display_name": "Dietary Preference",
      "type": "dropdown",
      "options": ["No restrictions", "Vegetarian", "Vegan", "Gluten-free"],
      "required": true,
      "access_level": "public"
    }
  ]
}
```

### Creating a Camp from Template

```bash
POST /api/camps
Content-Type: application/json

{
  "templateId": 1,
  "campName": "Summer Camp 2026",
  "groupIds": ["teachers", "parents"],
  "capacity": 50,
  "startsAt": 1719792000,
  "endsAt": 1720396800,
  "initialRoles": {
    "teachers": "owner",
    "parents": "viewer"
  }
}
```

## Performance Considerations

- **Rate Limiting**: Uses distributed cache (NC ICacheFactory) for fast checks
- **Audit Logs**: Automatically cleaned after 1 year (configurable)
- **Registrations**: Auto-deleted after 2 years (configurable)
- **Bulk Export**: Use CSV for large datasets (more efficient than XLSX)

## Troubleshooting

### Email Not Sending

1. Check Nextcloud mail configuration: `sudo -u www-data php occ config:list system | grep mail`
2. Test email endpoint: `POST /api/admin/test-email?recipientEmail=yourmail@example.com`
3. Check app logs: `tail -f /var/www/nextcloud/data/nextcloud.log`

### Database Migration Failed

```bash
# Check migration status
sudo -u www-data php occ migrations:status youthtripregistration

# Reset migration (last resort)
sudo -u www-data php occ migrations:migrate --target=0 youthtripregistration
```

### Rate Limiting Too Strict

Adjust in `lib/Service/RateLimitService.php`:

```php
private const BACKOFF_LEVELS = [
    0 => 0,      // First attempt: no delay
    1 => 60,     // After 1st failure: 1 minute (adjust here)
    2 => 300,    // After 2nd failure: 5 minutes
    3 => 900,    // After 3rd failure: 15 minutes
    4 => 3600,   // After 4th failure: 60 minutes
];
```

## License

AGPL-3.0-or-later - See LICENSE file

## Support

For issues, feature requests, or documentation: [GitHub Issues]

---

**Last Updated**: March 5, 2026  
**Version**: 1.0.0  
**Nextcloud**: 31+  
**PHP**: 8.2+
