<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Db\CampMapper;
use OCA\YouthTripRegistration\Service\ExportService;
use OCA\YouthTripRegistration\Service\PermissionService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

class ExportController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private CampMapper $campMapper,
		private ExportService $exportService,
		private PermissionService $permissionService,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function download(int $campId, string $profile): DataDownloadResponse|JSONResponse
	{
		try {
			$camp = $this->campMapper->findById($campId);

			// Permission check
			if (!$this->permissionService->canAccessCamp($camp)) {
				return new JSONResponse(['error' => 'Access denied'], 403);
			}

			// Validate profile
			$availableProfiles = $this->exportService->getAvailableProfiles($camp);
			if (!in_array($profile, $availableProfiles)) {
				return new JSONResponse(['error' => 'Profile not available'], 403);
			}

			// Generate export
			$format = $this->request->getParam('format', 'csv');
			if ($format === 'xlsx') {
				// For XLSX, we return JSON structure and let frontend/middleware handle library
				$data = $this->exportService->exportAsXLSX($camp, $profile);
				return new JSONResponse($data);
			} else {
				// CSV download
				$csv = $this->exportService->exportAsCSV($camp, $profile);
				$filename = 'camp_' . $camp->getId() . '_' . $profile . '_' . date('Ymd_His') . '.csv';
				return new DataDownloadResponse($csv, $filename, 'text/csv');
			}
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp not found'], 404);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}
}
