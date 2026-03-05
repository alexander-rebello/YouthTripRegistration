<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Db\CampMapper;
use OCA\YouthTripRegistration\Db\PaymentStatusMapper;
use OCA\YouthTripRegistration\Db\RegistrationMapper;
use OCA\YouthTripRegistration\Service\AuditService;
use OCA\YouthTripRegistration\Service\PermissionService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class PaymentController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private CampMapper $campMapper,
		private RegistrationMapper $registrationMapper,
		private PaymentStatusMapper $paymentMapper,
		private PermissionService $permissionService,
		private AuditService $auditService,
		private IUserSession $userSession,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function updateStatus(int $campId, int $registrationId): JSONResponse
	{
		try {
			// Permission check
			$camp = $this->campMapper->findById($campId);
			if (!$this->permissionService->canAccessCamp($camp)) {
				return new JSONResponse(['error' => 'Access denied'], 403);
			}

			if (!$this->permissionService->canManagePayments($camp)) {
				return new JSONResponse(['error' => 'Insufficient permissions for payment management'], 403);
			}

			// Verify registration belongs to camp
			$registration = $this->registrationMapper->findById($registrationId);
			if ($registration->getCampId() !== $campId) {
				return new JSONResponse(['error' => 'Registration not found'], 404);
			}

			// Get payment update data
			$status = $this->request->getParam('status');
			$amountPaid = $this->request->getParam('amountPaid');
			$amountDue = $this->request->getParam('amountDue');
			$notes = $this->request->getParam('notes');

			if (!$status || !in_array($status, ['paid', 'partial', 'unpaid', 'waived'])) {
				return new JSONResponse(['error' => 'Invalid payment status'], 400);
			}

			// Update or create payment status
			try {
				$paymentStatus = $this->paymentMapper->findByRegistrationId($registrationId);
				$oldStatus = $paymentStatus->getStatus();
			} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
				// Create new payment status
				$paymentStatus = new \OCA\YouthTripRegistration\Db\PaymentStatus();
				$paymentStatus->setCampId($campId);
				$paymentStatus->setRegistrationId($registrationId);
				$paymentStatus->setUpdatedBy($this->userSession->getUser()?->getUID() ?? 'system');
				$oldStatus = null;
			}

			$paymentStatus->setStatus($status);
			if ($amountPaid !== null) {
				$paymentStatus->setAmountPaid((float)$amountPaid);
			}
			if ($amountDue !== null) {
				$paymentStatus->setAmountDue((float)$amountDue);
			}
			if ($notes !== null) {
				$paymentStatus->setNotes($notes);
			}
			$paymentStatus->setUpdatedBy($this->userSession->getUser()?->getUID() ?? 'system');

			$this->paymentMapper->update($paymentStatus);

			// Log the update
			$this->auditService->logPaymentUpdate($campId, $registrationId, $status, $notes ?? '');

			return new JSONResponse([
				'registrationId' => $registrationId,
				'status' => $status,
				'message' => 'Payment status updated',
			], 200);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp or registration not found'], 404);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}
}
