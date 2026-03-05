<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Db\CampMapper;
use OCA\YouthTripRegistration\Db\CampTemplateMapper;
use OCA\YouthTripRegistration\Db\RegistrationMapper;
use OCA\YouthTripRegistration\Db\TemplateFieldMapper;
use OCA\YouthTripRegistration\Service\AuditService;
use OCA\YouthTripRegistration\Service\PermissionService;
use OCA\YouthTripRegistration\Service\RegistrationService;
use OCA\YouthTripRegistration\Service\StatsService;
use OCA\YouthTripRegistration\Service\TemplateEngineService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class ApiController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private CampMapper $campMapper,
		private CampTemplateMapper $templateMapper,
		private RegistrationMapper $registrationMapper,
		private TemplateFieldMapper $fieldMapper,
		private PermissionService $permissionService,
		private RegistrationService $registrationService,
		private TemplateEngineService $templateEngine,
		private StatsService $statsService,
		private AuditService $auditService,
		private IUserSession $userSession,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function listTemplates(): JSONResponse
	{
		$templates = $this->templateMapper->findAll();
		return new JSONResponse(['templates' => array_map(function ($t) {
			return [
				'id' => $t->getId(),
				'name' => $t->getName(),
				'description' => $t->getDescription(),
				'createdAt' => $t->getCreatedAt(),
			];
		}, $templates)]);
	}

	#[NoAdminRequired]
	public function createTemplate(): JSONResponse
	{
		$userId = $this->userSession->getUser()?->getUID() ?? throw new \RuntimeException('Unauthorized');

		// Parse request body
		$name = $this->request->getParam('name');
		$description = $this->request->getParam('description', '');
		$fields = $this->request->getParam('fields', []);

		if (!$name) {
			return new JSONResponse(['error' => 'Name is required'], 400);
		}

		// Create template
		$template = new \OCA\YouthTripRegistration\Db\CampTemplate();
		$template->setName($name);
		$template->setDescription($description);
		$template->setCreatedBy($userId);
		$template->setCreatedAt((int)time());
		$template = $this->templateMapper->insert($template);

		// Add fields to template
		foreach ($fields as $fieldData) {
			$field = new \OCA\YouthTripRegistration\Db\TemplateField();
			$field->setTemplateId($template->getId());
			$field->setFieldName($fieldData['fieldName'] ?? '');
			$field->setFieldType($fieldData['fieldType'] ?? 'text');
			$field->setLabel($fieldData['label'] ?? '');
			$field->setDescription($fieldData['description'] ?? '');
			$field->setRequired($fieldData['required'] ?? false);
			$field->setFieldOrder($fieldData['order'] ?? 0);
			$field->setAccessLevel($fieldData['accessLevel'] ?? 'public');
			$field->setCreatedAt((int)time());

			if (isset($fieldData['validation'])) {
				$field->setValidation(json_encode($fieldData['validation']));
			}
			if (isset($fieldData['options'])) {
				$field->setOptions(json_encode($fieldData['options']));
			}
			if (isset($fieldData['visibilityRule'])) {
				$field->setVisibilityRule(json_encode($fieldData['visibilityRule']));
			}

			$this->fieldMapper->insert($field);
		}

		return new JSONResponse([
			'id' => $template->getId(),
			'name' => $template->getName(),
			'description' => $template->getDescription(),
			'createdAt' => $template->getCreatedAt(),
		], 201);
	}

	#[NoAdminRequired]
	public function listCamps(): JSONResponse
	{
		$userGroupIds = $this->permissionService->getUserGroupIds();
		$camps = $this->campMapper->findByUserGroups($userGroupIds);

		return new JSONResponse(['camps' => array_map(function ($camp) {
			return [
				'id' => $camp->getId(),
				'name' => $camp->getName(),
				'status' => $camp->getStatus(),
				'capacity' => $camp->getCapacity(),
				'startsAt' => $camp->getStartsAt(),
				'endsAt' => $camp->getEndsAt(),
				'role' => $this->permissionService->getUserRole($camp),
			];
		}, $camps)]);
	}

	#[NoAdminRequired]
	public function createCamp(): JSONResponse
	{
		$userId = $this->userSession->getUser()?->getUID() ?? throw new \RuntimeException('Unauthorized');

		// Parse request body
		$name = $this->request->getParam('name');
		$templateId = (int)($this->request->getParam('templateId') ?? 0);
		$groupIds = $this->request->getParam('groupIds', []);
		$capacity = (int)($this->request->getParam('capacity') ?? 0);
		$startsAt = (int)($this->request->getParam('startsAt') ?? 0);
		$endsAt = (int)($this->request->getParam('endsAt') ?? 0);

		if (!$name || !$templateId) {
			return new JSONResponse(['error' => 'Name and templateId are required'], 400);
		}

		try {
			// Create camp from template (includes field snapshot)
			$camp = $this->registrationService->createCampFromTemplate(
				$templateId,
				$name,
				$groupIds,
				$capacity,
				$startsAt,
				$endsAt,
				['creator' => 'owner'],
				$userId
			);

			return new JSONResponse([
				'id' => $camp->getId(),
				'name' => $camp->getName(),
				'status' => $camp->getStatus(),
				'templateId' => $camp->getTemplateId(),
				'capacity' => $camp->getCapacity(),
				'startsAt' => $camp->getStartsAt(),
				'endsAt' => $camp->getEndsAt(),
				'shareToken' => $camp->getShareToken(),
			], 201);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Template not found'], 404);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}

	#[NoAdminRequired]
	public function listRegistrations(int $campId): JSONResponse
	{
		try {
			$camp = $this->campMapper->findById($campId);

			if (!$this->permissionService->canAccessCamp($camp)) {
				return new JSONResponse(['error' => 'Access denied'], 403);
			}

			$registrations = $this->registrationMapper->findByCampId($campId);

			return new JSONResponse([
				'campId' => $campId,
				'registrations' => array_map(function ($reg) {
					return [
						'id' => $reg->getId(),
						'parentEmail' => $reg->getParentEmail(),
						'status' => $reg->getStatus(),
						'createdAt' => $reg->getCreatedAt(),
						'submittedAt' => $reg->getSubmittedAt(),
					];
				}, $registrations),
			]);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp not found'], 404);
		}
	}

	#[NoAdminRequired]
	public function getStats(int $campId): JSONResponse
	{
		try {
			$camp = $this->campMapper->findById($campId);

			if (!$this->permissionService->canAccessCamp($camp)) {
				return new JSONResponse(['error' => 'Access denied'], 403);
			}

			// Get comprehensive stats
			$stats = $this->statsService->getCampStats($camp);

			// Log stats access
			$this->auditService->log('view_stats', $campId);

			return new JSONResponse($stats);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp not found'], 404);
		}
	}
}
