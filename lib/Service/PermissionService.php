<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Constants;
use OCA\YouthTripRegistration\Db\Camp;
use OCA\YouthTripRegistration\Db\CampMapper;
use OCP\IGroupManager;
use OCP\IUserSession;

class PermissionService
{
	public function __construct(
		private IUserSession $userSession,
		private IGroupManager $groupManager,
		private CampMapper $campMapper,
	) {}

	/**
	 * Check if current user can access a camp based on group membership.
	 */
	public function canAccessCamp(Camp $camp): bool
	{
		$user = $this->userSession->getUser();
		if (!$user) {
			return false;
		}

		$userId = $user->getUID();
		$campGroupIds = $camp->getGroupIdsArray();

		// If no groups are assigned, deny access (camps must be group-scoped)
		if (empty($campGroupIds)) {
			return false;
		}

		// Check if user is in any of the camp's groups
		foreach ($campGroupIds as $groupId) {
			if ($this->groupManager->isInGroup($userId, $groupId)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the role of the current user for a specific camp.
	 */
	public function getUserRole(Camp $camp): ?string
	{
		$user = $this->userSession->getUser();
		if (!$user) {
			return null;
		}

		$userId = $user->getUID();
		$roles = $camp->getRolesArray();

		return $roles[$userId] ?? null;
	}

	/**
	 * Check if current user has a specific role or higher for a camp.
	 */
	public function hasRole(Camp $camp, string $requiredRole): bool
	{
		if (!$this->canAccessCamp($camp)) {
			return false;
		}

		$userRole = $this->getUserRole($camp);
		if (!$userRole) {
			// Default role is viewer if user has group access but no explicit role
			$userRole = Constants::ROLE_VIEWER;
		}

		$roleHierarchy = [
			Constants::ROLE_OWNER => 4,
			Constants::ROLE_COORDINATOR => 3,
			Constants::ROLE_FINANCE => 2,
			Constants::ROLE_VIEWER => 1,
		];

		$userLevel = $roleHierarchy[$userRole] ?? 0;
		$requiredLevel = $roleHierarchy[$requiredRole] ?? 0;

		return $userLevel >= $requiredLevel;
	}

	/**
	 * Check if current user can export health data for a camp.
	 */
	public function canExportHealthData(Camp $camp): bool
	{
		return $this->hasRole($camp, Constants::ROLE_COORDINATOR);
	}

	/**
	 * Check if current user can manage payments for a camp.
	 */
	public function canManagePayments(Camp $camp): bool
	{
		return $this->hasRole($camp, Constants::ROLE_FINANCE);
	}

	/**
	 * Get all group IDs the current user belongs to.
	 */
	public function getUserGroupIds(): array
	{
		$user = $this->userSession->getUser();
		if (!$user) {
			return [];
		}

		$groups = $this->groupManager->getUserGroups($user);
		return array_map(fn($group) => $group->getGID(), $groups);
	}

	/**
	 * Check if a specific user can access a camp by ID.
	 *
	 * @param string $userId User ID
	 * @param int $campId Camp ID
	 * @return bool
	 */
	public function canAccessCamp(string $userId, int $campId): bool
	{
		try {
			$camp = $this->campMapper->findById($campId);
			$campGroupIds = $camp->getGroupIdsArray();

			if (empty($campGroupIds)) {
				return false;
			}

			// Check if user is in any of the camp's groups
			foreach ($campGroupIds as $groupId) {
				if ($this->groupManager->isInGroup($userId, $groupId)) {
					return true;
				}
			}

			return false;
		} catch (\Exception $e) {
			return false;
		}
	}

	/**
	 * Check if a user is an owner of a camp.
	 *
	 * @param string $userId User ID
	 * @param int $campId Camp ID
	 * @return bool
	 */
	public function isOwner(string $userId, int $campId): bool
	{
		try {
			$camp = $this->campMapper->findById($campId);
			return $this->hasRole($userId, $camp, Constants::ROLE_OWNER);
		} catch (\Exception $e) {
			return false;
		}
	}

	/**
	 * Check if a user is a coordinator (or higher) for a camp.
	 *
	 * @param string $userId User ID
	 * @param int $campId Camp ID
	 * @return bool
	 */
	public function isCoordinator(string $userId, int $campId): bool
	{
		try {
			$camp = $this->campMapper->findById($campId);
			return $this->hasRole($userId, $camp, Constants::ROLE_COORDINATOR);
		} catch (\Exception $e) {
			return false;
		}
	}

	/**
	 * Check if a user has a specific role (private variant that accepts userId).
	 *
	 * @param string $userId User ID
	 * @param Camp $camp Camp entity
	 * @param string $requiredRole Required role name
	 * @return bool
	 */
	private function hasRole(string $userId, Camp $camp, string $requiredRole): bool
	{
		if (!$this->isUserInCampGroups($userId, $camp)) {
			return false;
		}

		$roles = $camp->getRolesArray();
		$userRole = $roles[$userId] ?? null;

		if (!$userRole) {
			// Default role is viewer if user has group access but no explicit role
			$userRole = Constants::ROLE_VIEWER;
		}

		$roleHierarchy = [
			Constants::ROLE_OWNER => 4,
			Constants::ROLE_COORDINATOR => 3,
			Constants::ROLE_FINANCE => 2,
			Constants::ROLE_VIEWER => 1,
		];

		$userLevel = $roleHierarchy[$userRole] ?? 0;
		$requiredLevel = $roleHierarchy[$requiredRole] ?? 0;

		return $userLevel >= $requiredLevel;
	}

	/**
	 * Check if a user is in any of the camp's groups.
	 *
	 * @param string $userId User ID
	 * @param Camp $camp Camp entity
	 * @return bool
	 */
	private function isUserInCampGroups(string $userId, Camp $camp): bool
	{
		$campGroupIds = $camp->getGroupIdsArray();

		if (empty($campGroupIds)) {
			return false;
		}

		foreach ($campGroupIds as $groupId) {
			if ($this->groupManager->isInGroup($userId, $groupId)) {
				return true;
			}
		}

		return false;
	}
}
