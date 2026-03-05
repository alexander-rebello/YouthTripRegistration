<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration;

final class Constants
{
	public const APP_ID = 'youthtripregistration';

	public const CAMP_STATUS_DRAFT = 'draft';
	public const CAMP_STATUS_PUBLISHED = 'published';
	public const CAMP_STATUS_CLOSED = 'closed';

	public const REGISTRATION_STATUS_PENDING = 'pending';
	public const REGISTRATION_STATUS_SUBMITTED = 'submitted';
	public const REGISTRATION_STATUS_REVIEWED = 'reviewed';

	public const PAYMENT_STATUS_UNPAID = 'unpaid';
	public const PAYMENT_STATUS_PARTIAL = 'partial';
	public const PAYMENT_STATUS_PAID = 'paid';
	public const PAYMENT_STATUS_WAIVED = 'waived';

	public const ROLE_OWNER = 'owner';
	public const ROLE_COORDINATOR = 'coordinator';
	public const ROLE_VIEWER = 'viewer';
	public const ROLE_FINANCE = 'finance';

	public const FIELD_ACCESS_PUBLIC = 'public';
	public const FIELD_ACCESS_HEALTH = 'health';
	public const FIELD_ACCESS_INTERNAL_NOTES = 'internal_notes';

	public const MAX_PARENT_CODE_ATTEMPTS = 5;
	public const PARENT_CODE_TTL_SECONDS = 900;
	public const PARENT_SESSION_TTL_SECONDS = 86400;

	// GDPR & Consent
	public const CURRENT_CONSENT_VERSION = 1;
	public const DATA_RETENTION_DAYS = 730; // 2 years
}
