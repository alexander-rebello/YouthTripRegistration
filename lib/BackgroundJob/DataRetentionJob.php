<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\BackgroundJob;

use OCA\YouthTripRegistration\Db\AuditLogMapper;
use OCA\YouthTripRegistration\Db\RegistrationMapper;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

class DataRetentionJob extends TimedJob
{
	private RegistrationMapper $registrationMapper;
	private AuditLogMapper $auditLogMapper;

	// Retention periods (in days)
	private const REGISTRATION_RETENTION_DAYS = 730;  // 2 years
	private const AUDIT_LOG_RETENTION_DAYS = 365;     // 1 year

	public function __construct(
		ITimeFactory $time,
		RegistrationMapper $registrationMapper,
		AuditLogMapper $auditLogMapper,
	) {
		parent::__construct($time);
		$this->registrationMapper = $registrationMapper;
		$this->auditLogMapper = $auditLogMapper;

		// Run daily at 2 AM
		$this->setInterval(86400);
	}

	protected function run($argument): void
	{
		$deletedRegistrations = 0;
		$deletedAuditLogs = 0;

		try {
			// Delete old registrations
			$cutoffTimestamp = time() - (self::REGISTRATION_RETENTION_DAYS * 86400);
			$deletedRegistrations = $this->deleteOldRegistrations($cutoffTimestamp);

			// Delete old audit logs
			$deletedAuditLogs = $this->auditLogMapper->deleteOlderThan(self::AUDIT_LOG_RETENTION_DAYS);

			\OC::$server->getLogger()->info(
				'Data retention job completed: deleted ' . $deletedRegistrations . ' old registrations, ' .
					$deletedAuditLogs . ' old audit logs',
				['app' => 'youthtripregistration']
			);
		} catch (\Exception $e) {
			\OC::$server->getLogger()->error(
				'Data retention job failed: ' . $e->getMessage(),
				['app' => 'youthtripregistration', 'exception' => $e]
			);
		}
	}

	/**
	 * Delete registrations older than the cutoff timestamp.
	 * Only deletes completed/rejected registrations, not pending/active ones.
	 *
	 * @param int $cutoffTimestamp
	 * @return int Number of registrations deleted
	 */
	private function deleteOldRegistrations(int $cutoffTimestamp): int
	{
		$oldRegistrations = $this->registrationMapper->findOldCompletedRegistrations($cutoffTimestamp);
		$count = 0;

		foreach ($oldRegistrations as $registration) {
			try {
				$this->registrationMapper->delete($registration);
				$count++;
			} catch (\Exception $e) {
				\OC::$server->getLogger()->warning(
					'Failed to delete old registration: ' . $e->getMessage(),
					['app' => 'youthtripregistration', 'registration_id' => $registration->getId()]
				);
			}
		}

		return $count;
	}
}
