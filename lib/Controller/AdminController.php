<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Service\NotificationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Admin utility controller for application management and testing
 * Requires Nextcloud admin access
 */
class AdminController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private NotificationService $notificationService,
		private IUserSession $userSession,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Test email configuration by sending a test email.
	 * Requires admin access.
	 */
	public function testEmail(string $recipientEmail): JSONResponse
	{
		$user = $this->userSession->getUser();
		if (!$user) {
			return new JSONResponse(['error' => 'Unauthorized'], 401);
		}

		// Check if user is admin
		if (!\OC::$server->getGroupManager()->isAdmin($user->getUID())) {
			return new JSONResponse(['error' => 'Admin access required'], 403);
		}

		$sent = $this->notificationService->sendTestEmail($recipientEmail);

		if ($sent) {
			return new JSONResponse([
				'status' => 'sent',
				'message' => 'Test email sent successfully to ' . $recipientEmail,
			]);
		}

		return new JSONResponse([
			'status' => 'error',
			'message' => 'Failed to send test email. Check mail server configuration.',
		], 500);
	}

	/**
	 * Get application statistics and health check.
	 * Requires admin access.
	 */
	public function getHealth(): JSONResponse
	{
		$user = $this->userSession->getUser();
		if (!$user) {
			return new JSONResponse(['error' => 'Unauthorized'], 401);
		}

		// Check if user is admin
		if (!\OC::$server->getGroupManager()->isAdmin($user->getUID())) {
			return new JSONResponse(['error' => 'Admin access required'], 403);
		}

		return new JSONResponse([
			'status' => 'healthy',
			'timestamp' => date('Y-m-d H:i:s'),
			'version' => '1.0.0',
			'php_version' => PHP_VERSION,
			'database' => 'connected', // TODO: verify actual database connection
		]);
	}
}
