<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

return [
	'routes' => [
		// Internal application entry
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

		// Admin utilities
		['name' => 'admin#testEmail', 'url' => '/api/admin/test-email', 'verb' => 'POST'],
		['name' => 'admin#getHealth', 'url' => '/api/admin/health', 'verb' => 'GET'],

		// Internal APIs: templates, camps, registrations, stats
		['name' => 'api#listTemplates', 'url' => '/api/templates', 'verb' => 'GET'],
		['name' => 'api#createTemplate', 'url' => '/api/templates', 'verb' => 'POST'],
		['name' => 'api#listCamps', 'url' => '/api/camps', 'verb' => 'GET'],
		['name' => 'api#createCamp', 'url' => '/api/camps', 'verb' => 'POST'],
		['name' => 'api#listRegistrations', 'url' => '/api/camps/{campId}/registrations', 'verb' => 'GET'],
		['name' => 'api#getStats', 'url' => '/api/camps/{campId}/stats', 'verb' => 'GET'],

		// Camp management endpoints
		['name' => 'campManagement#getCamp', 'url' => '/api/camps/{campId}', 'verb' => 'GET'],
		['name' => 'campManagement#updateStatus', 'url' => '/api/camps/{campId}/status', 'verb' => 'PUT'],
		['name' => 'campManagement#updateSettings', 'url' => '/api/camps/{campId}/settings', 'verb' => 'PUT'],
		['name' => 'campManagement#addGroup', 'url' => '/api/camps/{campId}/groups', 'verb' => 'POST'],
		['name' => 'campManagement#removeGroup', 'url' => '/api/camps/{campId}/groups/{groupId}', 'verb' => 'DELETE'],
		['name' => 'campManagement#publishCamp', 'url' => '/api/camps/{campId}/publish', 'verb' => 'POST'],
		['name' => 'campManagement#closeCamp', 'url' => '/api/camps/{campId}/close', 'verb' => 'POST'],
		['name' => 'campManagement#deleteCamp', 'url' => '/api/camps/{campId}', 'verb' => 'DELETE'],

		// Internal APIs: exports and payments
		['name' => 'export#download', 'url' => '/api/camps/{campId}/exports/{profile}', 'verb' => 'GET'],
		['name' => 'payment#updateStatus', 'url' => '/api/camps/{campId}/registrations/{registrationId}/payment', 'verb' => 'PUT'],
	],
	'public' => [
		// Public share and parent auth/session routes
		['name' => 'publicRegistration#showEntry', 'url' => '/p/{shareToken}', 'verb' => 'GET'],
		['name' => 'publicRegistration#getTemplateSchema', 'url' => '/p/{shareToken}/schema', 'verb' => 'GET'],
		['name' => 'publicRegistration#requestCode', 'url' => '/p/{shareToken}/auth/request-code', 'verb' => 'POST'],
		['name' => 'publicRegistration#verifyCode', 'url' => '/p/{shareToken}/auth/verify-code', 'verb' => 'POST'],
		['name' => 'publicRegistration#submitRegistration', 'url' => '/p/{shareToken}/registrations', 'verb' => 'POST'],

		// GDPR endpoints (require session token)
		['name' => 'gdpr#exportData', 'url' => '/gdpr/export', 'verb' => 'POST'],
		['name' => 'gdpr#requestDeletion', 'url' => '/gdpr/delete', 'verb' => 'POST'],
		['name' => 'gdpr#requestAnonymization', 'url' => '/gdpr/anonymize', 'verb' => 'POST'],
	],
];
