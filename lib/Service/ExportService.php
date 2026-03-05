<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Db\Camp;
use OCA\YouthTripRegistration\Db\RegistrationMapper;

class ExportService
{
	private RegistrationMapper $registrationMapper;
	private PermissionService $permissionService;
	private AuditService $auditService;

	public function __construct(
		RegistrationMapper $registrationMapper,
		PermissionService $permissionService,
		AuditService $auditService,
	) {
		$this->registrationMapper = $registrationMapper;
		$this->permissionService = $permissionService;
		$this->auditService = $auditService;
	}

	/**
	 * Export camp registrations as CSV.
	 *
	 * @param Camp $camp
	 * @param string $profile Export profile: 'general' (basic only), 'health' (includes health fields), 'contact_sheet' (contact details)
	 * @return string CSV content
	 * @throws \Exception if user lacks export permission
	 */
	public function exportAsCSV(Camp $camp, string $profile = 'general'): string
	{
		if (!$this->permissionService->canExportHealthData($camp) && $profile !== 'general') {
			throw new \Exception('Insufficient permissions for this export profile');
		}

		$registrations = $this->registrationMapper->findByCampId($camp->getId());

		// Log export
		$this->auditService->logExport($camp->getId(), 'csv', $profile);

		// Prepare headers based on profile
		$headers = $this->getHeadersForProfile($profile);

		// Build CSV data
		$rows = [];
		foreach ($registrations as $registration) {
			$formData = json_decode($registration->getFormData() ?? '{}', true);
			$rows[] = $this->extractRowData($formData, $headers, $profile);
		}

		// Generate CSV content
		return $this->generateCSV($headers, $rows);
	}

	/**
	 * Export camp registrations as XLSX (JSON representation - actual binary would need library).
	 *
	 * @param Camp $camp
	 * @param string $profile Export profile
	 * @return array JSON-serializable data for XLSX generation
	 */
	public function exportAsXLSX(Camp $camp, string $profile = 'general'): array
	{
		if (!$this->permissionService->canExportHealthData($camp) && $profile !== 'general') {
			throw new \Exception('Insufficient permissions for this export profile');
		}

		$registrations = $this->registrationMapper->findByCampId($camp->getId());

		// Log export
		$this->auditService->logExport($camp->getId(), 'xlsx', $profile);

		// Prepare headers
		$headers = $this->getHeadersForProfile($profile);

		// Build row data
		$rows = [];
		foreach ($registrations as $registration) {
			$formData = json_decode($registration->getFormData() ?? '{}', true);
			$rows[] = $this->extractRowData($formData, $headers, $profile);
		}

		// Return data structure for XLSX library (e.g., PhpSpreadsheet)
		return [
			'campName' => $camp->getName(),
			'exportDate' => date('Y-m-d H:i:s'),
			'headers' => $headers,
			'data' => $rows,
		];
	}

	/**
	 * Get column headers for a profile.
	 *
	 * @param string $profile
	 * @return array Column headers
	 */
	private function getHeadersForProfile(string $profile): array
	{
		$baseHeaders = [
			'registrationId' => 'Registration ID',
			'parentEmail' => 'Parent Email',
			'status' => 'Status',
			'submittedAt' => 'Submitted',
		];

		switch ($profile) {
			case 'contact_sheet':
				return array_merge($baseHeaders, [
					'parentName' => 'Parent Name',
					'parentPhone' => 'Phone',
					'address' => 'Address',
					'emergencyContact' => 'Emergency Contact',
				]);
			case 'health':
				return array_merge($baseHeaders, [
					'parentName' => 'Parent Name',
					'healthInfo' => 'Health Info',
					'dietary' => 'Dietary Requirements',
					'medications' => 'Medications',
					'emergencyContact' => 'Emergency Contact',
				]);
			case 'general':
			default:
				return array_merge($baseHeaders, [
					'parentName' => 'Parent Name',
					'childCount' => 'Number of Children',
					'ageRange' => 'Age Range',
				]);
		}
	}

	/**
	 * Extract row data from form submission.
	 *
	 * @param array $formData Submitted form data
	 * @param array $headers Column headers
	 * @param string $profile Export profile
	 * @return array Row data
	 */
	private function extractRowData(array $formData, array $headers, string $profile): array
	{
		$row = [];
		foreach (array_keys($headers) as $fieldKey) {
			// Map field keys to form data
			$row[$fieldKey] = $formData[$fieldKey] ?? '';
		}
		return $row;
	}

	/**
	 * Generate CSV content from headers and rows.
	 *
	 * @param array $headers
	 * @param array $rows
	 * @return string CSV formatted content
	 */
	private function generateCSV(array $headers, array $rows): string
	{
		$handle = fopen('php://memory', 'w');

		// Write headers
		$headerValues = array_values($headers);
		fputcsv($handle, $headerValues);

		// Write rows
		foreach ($rows as $row) {
			$values = [];
			foreach (array_keys($headers) as $fieldKey) {
				$values[] = $row[$fieldKey] ?? '';
			}
			fputcsv($handle, $values);
		}

		rewind($handle);
		$csv = stream_get_contents($handle);
		fclose($handle);

		return $csv;
	}

	/**
	 * Get supported export profiles for a user/camp.
	 *
	 * @param Camp $camp
	 * @return array Profile names available to current user
	 */
	public function getAvailableProfiles(Camp $camp): array
	{
		$profiles = ['general'];

		if ($this->permissionService->canExportHealthData($camp)) {
			$profiles[] = 'health';
			$profiles[] = 'contact_sheet';
		}

		return $profiles;
	}
}
