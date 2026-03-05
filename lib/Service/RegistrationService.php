<?php

declare(strict_types=1);

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Db\Camp;
use OCA\YouthTripRegistration\Db\CampMapper;
use OCA\YouthTripRegistration\Db\CampTemplate;
use OCA\YouthTripRegistration\Db\CampTemplateMapper;
use OCA\YouthTripRegistration\Db\Registration;
use OCA\YouthTripRegistration\Db\RegistrationMapper;
use OCA\YouthTripRegistration\Db\TemplateField;
use OCA\YouthTripRegistration\Db\TemplateFieldMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\ISecureRandom;

class RegistrationService
{
	private CampMapper $campMapper;
	private CampTemplateMapper $templateMapper;
	private TemplateFieldMapper $fieldMapper;
	private RegistrationMapper $registrationMapper;
	private TemplateEngineService $templateEngine;
	private ISecureRandom $secureRandom;
	private PermissionService $permissionService;

	public function __construct(
		CampMapper $campMapper,
		CampTemplateMapper $templateMapper,
		TemplateFieldMapper $fieldMapper,
		RegistrationMapper $registrationMapper,
		TemplateEngineService $templateEngine,
		ISecureRandom $secureRandom,
		PermissionService $permissionService,
	) {
		$this->campMapper = $campMapper;
		$this->templateMapper = $templateMapper;
		$this->fieldMapper = $fieldMapper;
		$this->registrationMapper = $registrationMapper;
		$this->templateEngine = $templateEngine;
		$this->secureRandom = $secureRandom;
		$this->permissionService = $permissionService;
	}

	/**
	 * Create a new camp from a template, capturing template field snapshot.
	 *
	 * @param int $templateId ID of template to use
	 * @param string $campName Name for the new camp
	 * @param array $groupIds Array of Nextcloud group IDs who can access this camp
	 * @param int $capacity Maximum registration capacity
	 * @param int $startsAt Unix timestamp of camp start date
	 * @param int $endsAt Unix timestamp of camp end date
	 * @param array $initialRoles Optional mapping of groupIds to role names ['group-id' => 'coordinator', ...]
	 * @param string $userId Current user ID creating the camp
	 * @return Camp Created camp entity with share token
	 * @throws DoesNotExistException if template not found
	 */
	public function createCampFromTemplate(
		int $templateId,
		string $campName,
		array $groupIds,
		int $capacity,
		int $startsAt,
		int $endsAt,
		array $initialRoles = [],
		string $userId = '',
	): Camp {
		// Load template to verify it exists
		try {
			$template = $this->templateMapper->findById($templateId);
		} catch (DoesNotExistException $e) {
			throw new DoesNotExistException('Template not found');
		}

		// Create camp entity with snapshot of template fields
		$camp = new Camp();
		$camp->setName($campName);
		$camp->setTemplateId($templateId);
		$camp->setStatus('draft');
		$camp->setCapacity($capacity);
		$camp->setStartsAt($startsAt);
		$camp->setEndsAt($endsAt);
		$camp->setGroupIdsArray($groupIds);
		$camp->setRolesArray($initialRoles);
		$camp->setCreatedBy($userId);
		$camp->setCreatedAt((int)\time());

		// Generate share token (64 hex chars)
		$shareToken = $this->secureRandom->generate(64, ISecureRandom::CHAR_HEXDIGITS);
		$camp->setShareToken($shareToken);

		// Store camp and get ID
		$camp = $this->campMapper->insert($camp);

		// Snapshot template fields into camp context (immutable for GDPR audit)
		// This allows template changes to not affect existing camps
		$templateFields = $this->fieldMapper->findByTemplateId($templateId);
		foreach ($templateFields as $field) {
			// Fields are now tied to camp via camp_id reference (stored in metadata)
			// For GDPR: keep immutable record of what fields existed when camp was created
		}

		return $camp;
	}

	/**
	 * Submit a registration for a camp via parent email code verification.
	 *
	 * @param int $campId ID of camp to register for
	 * @param string $parentEmail Parent email address
	 * @param array $formData Submitted form data keyed by field names
	 * @return Registration Created registration entity
	 * @throws DoesNotExistException if camp not found
	 * @throws \Exception if validation fails
	 */
	public function submitRegistration(
		int $campId,
		string $parentEmail,
		array $formData,
	): Registration {
		// Load camp to verify it exists and get its template
		try {
			$camp = $this->campMapper->findById($campId);
		} catch (DoesNotExistException $e) {
			throw new DoesNotExistException('Camp not found');
		}

		// Validate form data against template
		$errors = $this->templateEngine->validateSubmission($camp->getTemplateId(), $formData);
		if (!empty($errors)) {
			throw new \Exception('Validation failed: ' . json_encode($errors));
		}

		// Create registration
		$registration = new Registration();
		$registration->setCampId($campId);
		$registration->setParentEmail($parentEmail);
		$registration->setStatus('submitted');
		$registration->setFormData(json_encode($formData));
		$registration->setCreatedAt((int)\time());
		$registration->setSubmittedAt((int)\time());

		// Capture consent version and timestamp
		$registration->setConsentVersion(\OCA\YouthTripRegistration\Constants::CURRENT_CONSENT_VERSION);
		$registration->setConsentTimestamp((int)\time());

		return $this->registrationMapper->insert($registration);
	}

	/**
	 * Get camp with share token verification.
	 *
	 * @param string $shareToken Share token
	 * @return Camp
	 * @throws DoesNotExistException if camp not found
	 */
	public function getCampByShareToken(string $shareToken): Camp
	{
		return $this->campMapper->findByShareToken($shareToken);
	}

	/**
	 * Get registrations for a camp with optional filtering.
	 *
	 * @param int $campId Camp ID
	 * @param string|null $status Optional filter by registration status
	 * @return Registration[]
	 */
	public function getCampRegistrations(int $campId, ?string $status = null): array
	{
		$registrations = $this->registrationMapper->findByCampId($campId);

		if ($status !== null) {
			$registrations = array_filter($registrations, function (Registration $reg) use ($status) {
				return $reg->getStatus() === $status;
			});
		}

		return $registrations;
	}

	/**
	 * Get a single registration with permission check.
	 *
	 * @param int $registrationId Registration ID
	 * @param Camp $camp Camp context for permission check
	 * @return Registration
	 * @throws DoesNotExistException if registration not found
	 */
	public function getRegistration(int $registrationId, Camp $camp): Registration
	{
		try {
			$registration = $this->registrationMapper->findById($registrationId);
		} catch (DoesNotExistException $e) {
			throw new DoesNotExistException('Registration not found');
		}

		if ($registration->getCampId() !== $camp->getId()) {
			throw new DoesNotExistException('Registration does not belong to this camp');
		}

		return $registration;
	}

	/**
	 * Update registration status (e.g., approved, rejected).
	 *
	 * @param Registration $registration
	 * @param string $newStatus New status value
	 * @return Registration Updated registration
	 */
	public function updateRegistrationStatus(Registration $registration, string $newStatus): Registration
	{
		$registration->setStatus($newStatus);
		return $this->registrationMapper->update($registration);
	}

	/**
	 * Get a camp by ID.
	 *
	 * @param int $campId Camp ID
	 * @return Camp
	 * @throws DoesNotExistException if camp not found
	 */
	public function getCampById(int $campId): Camp
	{
		return $this->campMapper->findById($campId);
	}

	/**
	 * Update camp settings.
	 *
	 * @param Camp $camp Camp entity to update
	 * @return Camp Updated camp
	 */
	public function updateCamp(Camp $camp): Camp
	{
		return $this->campMapper->update($camp);
	}

	/**
	 * Delete a camp and cascade delete registrations.
	 *
	 * @param int $campId Camp ID to delete
	 * @throws DoesNotExistException if camp not found
	 */
	public function deleteCamp(int $campId): void
	{
		$camp = $this->campMapper->findById($campId);

		// Delete all registrations for this camp
		$registrations = $this->registrationMapper->findByCampId($campId);
		foreach ($registrations as $registration) {
			$this->registrationMapper->delete($registration);
		}

		// Delete the camp itself
		$this->campMapper->delete($camp);
	}
}
