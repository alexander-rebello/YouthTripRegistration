<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Db\Camp;
use OCA\YouthTripRegistration\Service\PermissionService;
use OCA\YouthTripRegistration\Service\RegistrationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Admin controller for camp management operations
 * Requires owner or coordinator role
 */
class CampManagementController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private RegistrationService $registrationService,
		private PermissionService $permissionService,
		private IUserSession $userSession,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get camp details with full metadata and statistics.
	 */
	#[NoAdminRequired]
	public function getCamp(int $campId): JSONResponse
	{
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check permission
			if (!$this->permissionService->canAccessCamp($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$camp = $this->registrationService->getCampById($campId);

			return new JSONResponse([
				'id' => $camp->getId(),
				'name' => $camp->getName(),
				'status' => $camp->getStatus(),
				'capacity' => $camp->getCapacity(),
				'startsAt' => $camp->getStartsAt(),
				'endsAt' => $camp->getEndsAt(),
				'groupIds' => $camp->getGroupIdsArray(),
				'roles' => $camp->getRolesArray(),
				'shareToken' => $camp->getShareToken(),
				'createdAt' => $camp->getCreatedAt(),
				'createdBy' => $camp->getCreatedBy(),
			]);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}

	/**
	 * Update camp status (draft, published, closed).
	 */
	#[NoAdminRequired]
	public function updateStatus(int $campId, string $status): JSONResponse
	{
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check owner permission (only owner can change status)
			if (!$this->permissionService->isOwner($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$validStatuses = ['draft', 'published', 'closed'];
			if (!in_array($status, $validStatuses, true)) {
				return new JSONResponse(['error' => 'Invalid status'], 400);
			}

			$camp = $this->registrationService->getCampById($campId);
			$camp->setStatus($status);
			$this->registrationService->updateCamp($camp);

			return new JSONResponse([
				'status' => 'updated',
				'newStatus' => $status,
			]);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}

	/**
	 * Update camp settings (capacity, dates, etc.).
	 */
	#[NoAdminRequired]
	public function updateSettings(
		int $campId,
		?int $capacity = null,
		?int $startsAt = null,
		?int $endsAt = null,
	): JSONResponse {
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check coordinator permission
			if (!$this->permissionService->isCoordinator($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$camp = $this->registrationService->getCampById($campId);

			if ($capacity !== null && $capacity > 0) {
				$camp->setCapacity($capacity);
			}

			if ($startsAt !== null && $startsAt > 0) {
				$camp->setStartsAt($startsAt);
			}

			if ($endsAt !== null && $endsAt > 0) {
				$camp->setEndsAt($endsAt);
			}

			$this->registrationService->updateCamp($camp);

			return new JSONResponse(['status' => 'updated']);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}

	/**
	 * Add an NC group to camp with optional role mapping.
	 */
	#[NoAdminRequired]
	public function addGroup(int $campId, string $groupId, ?string $role = null): JSONResponse
	{
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check owner permission
			if (!$this->permissionService->isOwner($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$camp = $this->registrationService->getCampById($campId);
			$groupIds = $camp->getGroupIdsArray();

			if (in_array($groupId, $groupIds, true)) {
				return new JSONResponse(['error' => 'Group already added'], 400);
			}

			$groupIds[] = $groupId;
			$camp->setGroupIdsArray($groupIds);

			// Set role if provided
			if ($role) {
				$roles = $camp->getRolesArray();
				$roles[$groupId] = $role;
				$camp->setRolesArray($roles);
			}

			$this->registrationService->updateCamp($camp);

			return new JSONResponse(['status' => 'group_added']);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}

	/**
	 * Remove a group from camp.
	 */
	#[NoAdminRequired]
	public function removeGroup(int $campId, string $groupId): JSONResponse
	{
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check owner permission
			if (!$this->permissionService->isOwner($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$camp = $this->registrationService->getCampById($campId);
			$groupIds = $camp->getGroupIdsArray();

			$groupIds = array_filter($groupIds, fn($id) => $id !== $groupId);
			$camp->setGroupIdsArray(array_values($groupIds));

			// Remove role mapping
			$roles = $camp->getRolesArray();
			unset($roles[$groupId]);
			$camp->setRolesArray($roles);

			$this->registrationService->updateCamp($camp);

			return new JSONResponse(['status' => 'group_removed']);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}

	/**
	 * Publish camp (make registration link public).
	 * Changes status to 'published' and generates share token.
	 */
	#[NoAdminRequired]
	public function publishCamp(int $campId): JSONResponse
	{
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check owner permission
			if (!$this->permissionService->isOwner($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$camp = $this->registrationService->getCampById($campId);

			if ($camp->getStatus() === 'published') {
				return new JSONResponse(['error' => 'Camp already published'], 400);
			}

			$camp->setStatus('published');
			$this->registrationService->updateCamp($camp);

			// Build public URL (requires frontend to construct)
			$publicUrl = '/ocs/v2.php/apps/youthtripregistration/p/' . $camp->getShareToken();

			return new JSONResponse([
				'status' => 'published',
				'shareToken' => $camp->getShareToken(),
				'publicPath' => '/p/' . $camp->getShareToken(),
				'message' => 'Camp is now public. Share the link with parents.',
			]);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}

	/**
	 * Close camp registrations (change to closed status).
	 */
	#[NoAdminRequired]
	public function closeCamp(int $campId): JSONResponse
	{
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check coordinator permission
			if (!$this->permissionService->isCoordinator($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$camp = $this->registrationService->getCampById($campId);
			$camp->setStatus('closed');
			$this->registrationService->updateCamp($camp);

			return new JSONResponse([
				'status' => 'closed',
				'message' => 'Camp registrations are now closed.',
			]);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}

	/**
	 * Delete a camp (only if no registrations).
	 */
	#[NoAdminRequired]
	public function deleteCamp(int $campId): JSONResponse
	{
		try {
			$user = $this->userSession->getUser();
			if (!$user) {
				return new JSONResponse(['error' => 'Unauthorized'], 401);
			}

			// Check owner permission
			if (!$this->permissionService->isOwner($user->getUID(), $campId)) {
				return new JSONResponse(['error' => 'Forbidden'], 403);
			}

			$camp = $this->registrationService->getCampById($campId);
			$registrations = $this->registrationService->getCampRegistrations($campId);

			if (!empty($registrations)) {
				return new JSONResponse(['error' => 'Cannot delete camp with existing registrations'], 400);
			}

			$this->registrationService->deleteCamp($campId);

			return new JSONResponse(['status' => 'deleted']);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 404);
		}
	}
}
