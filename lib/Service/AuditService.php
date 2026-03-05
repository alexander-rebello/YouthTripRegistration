<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Db\AuditLog;
use OCA\YouthTripRegistration\Db\AuditLogMapper;
use OCP\IRequest;
use OCP\IUserSession;

class AuditService
{
	private AuditLogMapper $auditMapper;
	private IUserSession $userSession;
	private IRequest $request;

	public function __construct(
		AuditLogMapper $auditMapper,
		IUserSession $userSession,
		IRequest $request,
	) {
		$this->auditMapper = $auditMapper;
		$this->userSession = $userSession;
		$this->request = $request;
	}

	/**
	 * Log a sensitive action.
	 *
	 * @param string $action Action name (view_health, export_csv, update_payment, etc.)
	 * @param int|null $campId Affected camp ID (optional)
	 * @param int|null $registrationId Affected registration ID (optional)
	 * @param array $details Additional context as key-value pairs
	 * @return AuditLog
	 */
	public function log(
		string $action,
		?int $campId = null,
		?int $registrationId = null,
		array $details = [],
	): AuditLog {
		$user = $this->userSession->getUser();
		$userId = $user ? $user->getUID() : 'system';

		$auditLog = new AuditLog();
		$auditLog->setUserId($userId);
		$auditLog->setCampId($campId);
		$auditLog->setRegistrationId($registrationId);
		$auditLog->setAction($action);
		$auditLog->setClientIp($this->request->getRemoteAddress());
		$auditLog->setCreatedAt((int)time());

		if (!empty($details)) {
			$auditLog->setDetailsArray($details);
		}

		return $this->auditMapper->insert($auditLog);
	}

	/**
	 * Log health data access.
	 */
	public function logHealthDataAccess(int $campId, int $registrationId, string $fields = ''): void
	{
		$this->log('view_health', $campId, $registrationId, [
			'fields' => $fields,
		]);
	}

	/**
	 * Log CSV export.
	 */
	public function logExport(int $campId, string $format, string $profile = ''): void
	{
		$this->log('export_' . $format, $campId, null, [
			'profile' => $profile,
		]);
	}

	/**
	 * Log payment status update.
	 */
	public function logPaymentUpdate(int $campId, int $registrationId, string $newStatus, string $notes = ''): void
	{
		$this->log('update_payment', $campId, $registrationId, [
			'new_status' => $newStatus,
			'notes' => $notes,
		]);
	}

	/**
	 * Log registration deletion.
	 */
	public function logRegistrationDelete(int $campId, int $registrationId): void
	{
		$this->log('delete_registration', $campId, $registrationId);
	}

	/**
	 * Log consent version change.
	 */
	public function logConsentChange(int $campId, int $registrationId, int $oldVersion, int $newVersion): void
	{
		$this->log('update_consent', $campId, $registrationId, [
			'old_version' => $oldVersion,
			'new_version' => $newVersion,
		]);
	}

	/**
	 * Get audit history for a camp.
	 */
	public function getCampAuditHistory(int $campId): array
	{
		return $this->auditMapper->findByCampId($campId);
	}

	/**
	 * Get audit history for a registration.
	 */
	public function getRegistrationAuditHistory(int $registrationId): array
	{
		return $this->auditMapper->findByRegistrationId($registrationId);
	}
}
