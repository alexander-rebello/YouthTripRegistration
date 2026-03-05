<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Db\AuditLogMapper;
use OCA\YouthTripRegistration\Db\RegistrationMapper;
use OCA\YouthTripRegistration\Db\Registration;

class GdprService
{
	private RegistrationMapper $registrationMapper;
	private AuditLogMapper $auditLogMapper;
	private AuditService $auditService;

	public function __construct(
		RegistrationMapper $registrationMapper,
		AuditLogMapper $auditLogMapper,
		AuditService $auditService,
	) {
		$this->registrationMapper = $registrationMapper;
		$this->auditLogMapper = $auditLogMapper;
		$this->auditService = $auditService;
	}

	/**
	 * Export all data for a parent (GDPR right to data portability).
	 *
	 * @param string $email Parent email address
	 * @return array Complete data package
	 */
	public function exportParentData(string $email): array
	{
		$registrations = $this->registrationMapper->findByEmail($email);

		$export = [
			'email' => $email,
			'exportDate' => date('Y-m-d H:i:s'),
			'registrations' => [],
		];

		foreach ($registrations as $registration) {
			$export['registrations'][] = [
				'registrationId' => $registration->getId(),
				'campId' => $registration->getCampId(),
				'status' => $registration->getStatus(),
				'formData' => $registration->getFormDataArray(),
				'submittedAt' => $registration->getSubmittedAt() ? date('Y-m-d H:i:s', $registration->getSubmittedAt()) : null,
				'consentVersion' => $registration->getConsentVersion(),
				'consentTimestamp' => $registration->getConsentTimestamp() ? date('Y-m-d H:i:s', $registration->getConsentTimestamp()) : null,
			];
		}

		// Log the export
		$this->auditService->log('gdpr_export', null, null, ['email' => $email]);

		return $export;
	}

	/**
	 * Delete all data for a parent (GDPR right to erasure / "right to be forgotten").
	 *
	 * @param string $email Parent email address
	 * @param int|null $campId Optional: delete only for specific camp
	 * @return int Number of registrations deleted
	 */
	public function deleteParentData(string $email, ?int $campId = null): int
	{
		$registrations = $this->registrationMapper->findByEmail($email);
		$deletedCount = 0;

		foreach ($registrations as $registration) {
			if ($campId !== null && $registration->getCampId() !== $campId) {
				continue; // Skip if camp filter specified and doesn't match
			}

			// Log before deletion
			$this->auditService->logRegistrationDelete($registration->getCampId(), $registration->getId());

			// Delete the registration
			$this->registrationMapper->delete($registration);
			$deletedCount++;
		}

		// Log the overall deletion
		$this->auditService->log('gdpr_delete', $campId, null, [
			'email' => $email,
			'deletedCount' => $deletedCount,
		]);

		return $deletedCount;
	}

	/**
	 * Anonymize data (alternative to deletion - retains statistics but removes PII).
	 *
	 * @param string $email Parent email address
	 * @param int|null $campId Optional: anonymize only for specific camp
	 * @return int Number of registrations anonymized
	 */
	public function anonymizeParentData(string $email, ?int $campId = null): int
	{
		$registrations = $this->registrationMapper->findByEmail($email);
		$anonymizedCount = 0;

		foreach ($registrations as $registration) {
			if ($campId !== null && $registration->getCampId() !== $campId) {
				continue;
			}

			// Replace email with anonymized version
			$anonymizedEmail = 'anonymized_' . hash('sha256', $email) . '@deleted.local';
			$registration->setParentEmail($anonymizedEmail);

			// Strip PII from form data (keep only non-identifying fields)
			$formData = $registration->getFormDataArray();
			$anonymizedData = $this->stripPii($formData);
			$registration->setFormDataArray($anonymizedData);

			// Update status
			$registration->setStatus('anonymized');

			$this->registrationMapper->update($registration);
			$anonymizedCount++;
		}

		// Log the anonymization
		$this->auditService->log('gdpr_anonymize', $campId, null, [
			'email' => $email,
			'anonymizedCount' => $anonymizedCount,
		]);

		return $anonymizedCount;
	}

	/**
	 * Strip PII from form data while retaining aggregate-able fields.
	 *
	 * @param array $formData
	 * @return array Anonymized form data
	 */
	private function stripPii(array $formData): array
	{
		// Fields to preserve (non-PII aggregates)
		$preserveFields = ['age_range', 'dietary_preference', 'allergies_exist', 'medical_conditions_exist'];

		$anonymized = [];
		foreach ($preserveFields as $field) {
			if (isset($formData[$field])) {
				$anonymized[$field] = $formData[$field];
			}
		}

		return $anonymized;
	}

	/**
	 * Check consent validity (version and timestamp).
	 *
	 * @param Registration $registration
	 * @param int $currentConsentVersion Current consent version required
	 * @return bool True if consent is valid and up-to-date
	 */
	public function isConsentValid(Registration $registration, int $currentConsentVersion): bool
	{
		$givenVersion = $registration->getConsentVersion();

		if ($givenVersion === null) {
			return false; // No consent recorded
		}

		if ($givenVersion < $currentConsentVersion) {
			return false; // Outdated consent version
		}

		// Check if consent timestamp exists
		if ($registration->getConsentTimestamp() === null) {
			return false;
		}

		return true;
	}

	/**
	 * Update consent version for a registration.
	 *
	 * @param Registration $registration
	 * @param int $newVersion New consent version
	 */
	public function updateConsent(Registration $registration, int $newVersion): void
	{
		$oldVersion = $registration->getConsentVersion();
		$registration->setConsentVersion($newVersion);
		$registration->setConsentTimestamp((int)time());

		$this->registrationMapper->update($registration);

		// Log consent change
		$this->auditService->logConsentChange(
			$registration->getCampId(),
			$registration->getId(),
			$oldVersion ?? 0,
			$newVersion
		);
	}
}
