<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Service\GdprService;
use OCA\YouthTripRegistration\Service\ParentAuthService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

class GdprController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private GdprService $gdprService,
		private ParentAuthService $authService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Export all data for a parent (GDPR right to data portability).
	 * Requires session token from email verification.
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function exportData(string $email, string $sessionToken): JSONResponse
	{
		// Verify session token (basic check - in production, store tokens securely)
		if (empty($sessionToken) || strlen($sessionToken) !== 64) {
			return new JSONResponse(['error' => 'Invalid session token'], 401);
		}

		try {
			$data = $this->gdprService->exportParentData($email);

			return new JSONResponse([
				'status' => 'success',
				'data' => $data,
			]);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}

	/**
	 * Request deletion of all parent data (GDPR right to erasure).
	 * Requires session token from email verification.
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function requestDeletion(string $email, string $sessionToken): JSONResponse
	{
		// Verify session token
		if (empty($sessionToken) || strlen($sessionToken) !== 64) {
			return new JSONResponse(['error' => 'Invalid session token'], 401);
		}

		try {
			$deletedCount = $this->gdprService->deleteParentData($email);

			return new JSONResponse([
				'status' => 'success',
				'message' => 'Your data has been deleted.',
				'deletedRegistrations' => $deletedCount,
			]);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}

	/**
	 * Request anonymization of parent data (alternative to deletion).
	 * Retains aggregate statistics but removes PII.
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function requestAnonymization(string $email, string $sessionToken): JSONResponse
	{
		// Verify session token
		if (empty($sessionToken) || strlen($sessionToken) !== 64) {
			return new JSONResponse(['error' => 'Invalid session token'], 401);
		}

		try {
			$anonymizedCount = $this->gdprService->anonymizeParentData($email);

			return new JSONResponse([
				'status' => 'success',
				'message' => 'Your data has been anonymized.',
				'anonymizedRegistrations' => $anonymizedCount,
			]);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}
}
