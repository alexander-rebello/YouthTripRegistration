## Plan: Youth Camp Registration App

Build a Nextcloud 31+ app in `YouthTripRegistration` using patterns from `forms`, but redesigned for youth-camp operations: internal management for authenticated Nextcloud users, secure public parent access via share-link plus email code (no Nextcloud account), strict group-scoped visibility, customizable registration templates/fields, health-data handling, exports, payment checkboxes, and actionable stats. Deliver in verifiable phases: foundation architecture, secure parent flow, builder + submissions, operations/dashboard/exports, and hardening.

**Steps**
1. Phase 0 - Architecture Baseline and Scaffold
1. Define app identifier, namespace, and package baseline for NC 31+; scaffold `appinfo`, `lib`, `templates`, `css`, `js/src`, `l10n`, `tests` in `YouthTripRegistration` using `forms` as structural reference.
1. Implement bootstrap wiring in `Application.php`: service registration, event listeners, middleware, capabilities, and navigation entries for authenticated users.
1. Configure routes split into authenticated internal routes and public share routes; reserve explicit route families for template management, camp management, parent auth, submissions, exports, stats, and payments.
1. Add initial migrations and core constants/enums for statuses, permissions, field types, and limits.
1. Phase 1 - Domain Model and Permissions Core (*depends on Phase 0*)
1. Implement DB entities + mappers for camp domain: `Camp`, `CampTemplate`, `TemplateField`, `Registration`, `Participant`, `ParentIdentity`, `ParentSessionCode`, `PaymentStatus`, `AuditLog`, plus optional `RegistrationEvent` for timeline/status transitions.
1. Use existing Nextcloud groups directly for visibility boundaries: map each camp to one or more NC group IDs; implement `PermissionService` that intersects current user groups with camp groups.
1. Add staff-facing role overlays per camp (owner/coordinator/viewer/finance) without replacing NC groups, so visibility remains group-scoped while actions are role-scoped.
1. Add field-level access flags for sensitive data (`health`, `internal_notes`) so only allowed roles can view/export those fields.
1. Phase 2 - Public Parent Access and Pseudo Login (*depends on Phase 1*)
1. Implement public share controller flow: open link -> enter parent email -> send one-time code -> verify code -> temporary parent session token -> access own registrations only.
1. Use short-lived, hashed one-time codes with attempt/rate limits and expiration; bind codes to camp + parent identity context and store only hashed values.
1. Implement parent session lifecycle (issue, refresh, revoke, expiry), including resend-code and edit-session restrictions.
1. Ensure no Nextcloud account creation path is used for parents; parent identity is app-local only.
1. Phase 3 - Template Builder and Dynamic Registration Engine (*depends on Phase 1; parent submission UI can proceed in parallel after basic schema is stable*)
1. Implement internal template builder UI for NC users: create/edit reusable templates with configurable field types (text, textarea, select, multiselect, checkbox, radio, date, number, file, consent, address, phone, emergency contact, health blocks).
1. Implement validation schema per field (required, min/max, regex, allowed options, conditional visibility rules) and immutable snapshots of template versions used by each camp.
1. Implement camp creation from template with camp metadata (location, packing list, dates, capacity, deadlines, group assignment).
1. Implement public registration UI driven by template snapshot; support save-and-continue within valid parent session.
1. Phase 4 - Operations: Staff Views, Exports, Payments, Stats (*depends on Phases 2 and 3*)
1. Build internal camp dashboard: registrations list, filters, status funnel, per-group views, and role-aware columns.
1. Add payment checkbox workflow for authenticated staff in permitted roles (`paid`, `partial`, `waived`, notes, timestamped actor attribution).
1. Implement export service with role-aware export profiles: general participant list, medical list (restricted), emergency contact sheet, and camp summary (CSV/XLSX/PDF as requested).
1. Build stats module with useful operational metrics: registrations over time, age distribution, capacity utilization, dietary/allergy counts, payment completion rates.
1. Add audit trail surfaces for sensitive actions (health field view/export, payment changes, status changes).
1. Phase 5 - GDPR/Security Hardening and Reliability (*depends on all previous phases*)
1. Implement GDPR controls: retention policy per data category, parent data access/export request path, delete/anonymize workflows, consent timestamp/version capture.
1. Add middleware/rate-limiting for public endpoints, brute-force protection for code verification, and strict permission checks for every read/write path.
1. Add background jobs for code/session cleanup, reminder emails, and periodic data retention tasks.
1. Add notification hooks and activity entries for important events (new registration, nearing capacity, payment updates).
1. Phase 6 - Testing and Release Readiness (*parallelize unit coverage while features are built; full integration/e2e depends on feature completion*)
1. Unit-test services (permissions, code verification, dynamic validation, payment transitions, export filters).
1. Integration-test API/controller flows for public and authenticated routes, especially group scoping and restricted exports.
1. Add end-to-end smoke flows: template creation -> camp publish -> parent registration -> staff review -> payment update -> export.
1. Validate NC 31+ compatibility, translation scaffolding, and upgrade-safe migration sequence.

**Relevant files**
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\appinfo\info.xml` - app metadata, dependencies, background jobs, navigation/capabilities registration.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\appinfo\routes.php` - authenticated and public route map.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\AppInfo\Application.php` - DI/bootstrap, middleware/listener/service registration.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Constants.php` - shared enums/limits/permission keys.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\Camp.php` - camp aggregate root entity.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\CampMapper.php` - camp query logic, including group-scoped selectors.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\CampTemplate.php` - template metadata/versioning.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\TemplateField.php` - dynamic field definitions/configuration.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\Registration.php` - registration submission record.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\ParentIdentity.php` - parent identity model independent of NC users.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\ParentSessionCode.php` - hashed email-code login records with TTL/attempt counters.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\PaymentStatus.php` - manual payment tracking state.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Db\AuditLog.php` - sensitive action logging.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Service\PermissionService.php` - NC group intersection and role checks.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Service\ParentAuthService.php` - email code issuance/verification/session handling.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Service\TemplateEngineService.php` - dynamic schema rendering and validation.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Service\RegistrationService.php` - submission orchestration and business rules.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Service\ExportService.php` - role-aware CSV/XLSX/PDF exports.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Service\StatsService.php` - aggregated analytics endpoints.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Controller\PageController.php` - internal page entry points for authenticated users.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Controller\PublicRegistrationController.php` - public share + parent flows.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Controller\ApiController.php` - authenticated APIs for templates/camps/registrations/stats.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Controller\ExportController.php` - controlled export endpoints.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Controller\PaymentController.php` - manual payment update endpoints.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Middleware\CampAccessMiddleware.php` - camp/group enforcement.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Middleware\PublicRateLimitMiddleware.php` - public abuse protection.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\Migration\Version*` - schema evolution.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\BackgroundJob\CleanupParentSessionsJob.php` - token/code/session cleanup.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\lib\BackgroundJob\RetentionEnforcementJob.php` - GDPR retention processing.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\templates\main.php` - authenticated app mount.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\templates\public.php` - public registration mount.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\src\views\TemplateBuilderView.vue` - customizable template builder UI.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\src\views\PublicRegistrationView.vue` - parent registration flow UI.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\src\views\CampDashboardView.vue` - staff operations view.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\src\components\stats\*.vue` - operational analytics widgets.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\tests\Unit\` - service-level unit tests.
- `c:\Users\Alex\Documents\Projects\YouthTripRegistration\tests\Integration\` - controller/API integration tests.
- `c:\Users\Alex\Downloads\forms\lib\AppInfo\Application.php` - reference bootstrap/event/middleware pattern.
- `c:\Users\Alex\Downloads\forms\lib\Controller\ApiController.php` - reference for route attributes, API style, and permissions.
- `c:\Users\Alex\Downloads\forms\lib\Db\` - reference entity/mapper conventions.
- `c:\Users\Alex\Downloads\forms\lib\Service\SubmissionService.php` - reference export and submission orchestration patterns.
- `c:\Users\Alex\Downloads\developer_manual\digging_deeper\publicpage.rst` - public route/auth controller guidance.
- `c:\Users\Alex\Downloads\developer_manual\digging_deeper\email.rst` - mailer usage for code delivery.
- `c:\Users\Alex\Downloads\developer_manual\prologue\security.rst` - security requirements and safe patterns.
- `c:\Users\Alex\Downloads\developer_manual\basics\storage\database.rst` - mapper/query patterns.

**Verification**
1. Validate architecture completeness by tracing one end-to-end scenario document: create template -> create camp -> assign groups -> publish link -> parent email-code login -> submit with health data -> staff group-restricted view -> mark payment -> export CSV/XLSX/PDF.
2. Run migration tests against supported DB engines used in NC 31+ target environments; verify rollback/upgrade path between schema versions.
3. Execute automated tests for permission boundaries: user outside camp groups cannot list/view/update any camp registration or stats.
4. Execute security tests on public endpoints: brute-force code attempts, expired code reuse, replay attempts, and rate-limit enforcement.
5. Validate export authorization matrix so restricted roles cannot obtain health exports or full PII where not allowed.
6. Validate GDPR flows: data access export, delete/anonymize, retention expiration, and consent version/timestamp traceability.
7. Manually verify UI on desktop/mobile for parent flow and staff dashboard, including accessibility, validation messaging, and localization fallback.

**Decisions**
- Target platform: Nextcloud `31+`.
- MVP scope includes: customizable template builder, public share links, email-code parent pseudo-login, health data capture, manual payment status checkboxes, CSV/XLSX/PDF exports, and advanced stats dashboard.
- Privacy baseline: GDPR-first implementation.
- Parent access model: email code only for MVP (no parent password in v1).
- Group model: use existing Nextcloud groups directly for visibility; add app roles only for action granularity inside visible camps.
- Included in plan: strict group scoping, role-aware exports, audit logs, background cleanup jobs, retention controls.
- Explicitly excluded from MVP: external payment gateway integrations, SSO for parents, non-email MFA.

**Further Considerations**
1. Recommendation: introduce a near-term v1.1 option for "email code + persistent magic-link session" to reduce parent friction while keeping account-less access.
2. Recommendation: consider splitting health data into a dedicated encrypted table/service early (even in MVP) to simplify future compliance audits.
3. Recommendation: define a one-page operational policy now (who may view health data, who may export, retention duration) so implementation permissions match organizational practice from day one.
