<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Db\Camp;
use OCA\YouthTripRegistration\Db\PaymentStatusMapper;
use OCA\YouthTripRegistration\Db\RegistrationMapper;
use OCP\IDBConnection;

class StatsService
{
	private RegistrationMapper $registrationMapper;
	private PaymentStatusMapper $paymentMapper;
	private IDBConnection $db;

	public function __construct(
		RegistrationMapper $registrationMapper,
		PaymentStatusMapper $paymentMapper,
		IDBConnection $db,
	) {
		$this->registrationMapper = $registrationMapper;
		$this->paymentMapper = $paymentMapper;
		$this->db = $db;
	}

	/**
	 * Get comprehensive camp statistics.
	 *
	 * @param Camp $camp
	 * @return array Statistics dashboard data
	 */
	public function getCampStats(Camp $camp): array
	{
		$campId = $camp->getId();
		$registrations = $this->registrationMapper->findByCampId($campId);

		// Basic counts
		$totalRegistrations = count($registrations);
		$capacity = $camp->getCapacity() ?? 0;
		$capacityPercent = $capacity > 0 ? round(($totalRegistrations / $capacity) * 100, 1) : 0;

		// Status breakdown
		$statusCounts = $this->getRegistrationStatusCounts($campId);

		// Payment summary
		$paymentSummary = $this->getPaymentSummary($campId);

		// Registrations over time (weekly breakdown if possible)
		$registrationTimeline = $this->getRegistrationTimeline($campId);

		// Field stats (most common values for select/multiselect fields)
		$fieldStats = $this->getFieldValueStats($campId);

		return [
			'campId' => $campId,
			'campName' => $camp->getName(),
			'registrations' => [
				'total' => $totalRegistrations,
				'capacity' => $capacity,
				'capacityPercent' => $capacityPercent,
				'availableSlots' => max(0, $capacity - $totalRegistrations),
				'byStatus' => $statusCounts,
			],
			'payments' => $paymentSummary,
			'timeline' => $registrationTimeline,
			'fieldStats' => $fieldStats,
		];
	}

	/**
	 * Get registration status breakdown.
	 *
	 * @param int $campId
	 * @return array Status counts
	 */
	private function getRegistrationStatusCounts(int $campId): array
	{
		$registrations = $this->registrationMapper->findByCampId($campId);

		$statusCounts = [
			'submitted' => 0,
			'approved' => 0,
			'rejected' => 0,
			'completed' => 0,
		];

		foreach ($registrations as $reg) {
			$status = $reg->getStatus();
			if (isset($statusCounts[$status])) {
				$statusCounts[$status]++;
			}
		}

		return $statusCounts;
	}

	/**
	 * Get payment status summary.
	 *
	 * @param int $campId
	 * @return array Payment breakdown
	 */
	private function getPaymentSummary(int $campId): array
	{
		$payments = $this->paymentMapper->findByCampId($campId);

		$summary = [
			'paid' => 0,
			'partial' => 0,
			'unpaid' => 0,
			'waived' => 0,
			'totalAmountPaid' => 0.0,
			'totalAmountDue' => 0.0,
		];

		foreach ($payments as $payment) {
			$status = $payment->getStatus();
			if (isset($summary[$status])) {
				$summary[$status]++;
			}
			$summary['totalAmountPaid'] += $payment->getAmountPaid() ?? 0;
			$summary['totalAmountDue'] += $payment->getAmountDue() ?? 0;
		}

		return $summary;
	}

	/**
	 * Get registration trend (registrations by week).
	 *
	 * @param int $campId
	 * @return array Timeline data
	 */
	private function getRegistrationTimeline(int $campId): array
	{
		$registrations = $this->registrationMapper->findByCampId($campId);

		$timeline = [];
		$oneWeekAgo = time() - (7 * 86400);

		foreach ($registrations as $reg) {
			$submittedAt = $reg->getSubmittedAt() ?? $reg->getCreatedAt();
			if ($submittedAt < $oneWeekAgo) {
				continue; // Only count registrations from last 7 days
			}

			$week = date('Y-W', $submittedAt);
			if (!isset($timeline[$week])) {
				$timeline[$week] = 0;
			}
			$timeline[$week]++;
		}

		return $timeline;
	}

	/**
	 * Get statistics for field values (for dashboards).
	 * This is a placeholder for more advanced analytics.
	 *
	 * @param int $campId
	 * @return array Field value statistics
	 */
	private function getFieldValueStats(int $campId): array
	{
		// TODO: Implement field value aggregation
		// This would require parsing form_data from registrations
		// and aggregating values for specific field types (e.g., dietary, health conditions)
		return [];
	}
}
