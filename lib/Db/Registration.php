<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getCampId()
 * @method void setCampId(int $value)
 * @method string getParentEmail()
 * @method void setParentEmail(string $value)
 * @method string getStatus()
 * @method void setStatus(string $value)
 * @method string|null getFormData()
 * @method void setFormData(string|null $value)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $value)
 * @method int|null getSubmittedAt()
 * @method void setSubmittedAt(int|null $value)
 * @method int|null getConsentVersion()
 * @method void setConsentVersion(int|null $value)
 * @method int|null getConsentTimestamp()
 * @method void setConsentTimestamp(int|null $value)
 */
class Registration extends Entity
{
	protected $campId;
	protected $parentEmail;
	protected $status;
	protected $formData; // JSON-encoded form submission
	protected $createdAt;
	protected $submittedAt;
	protected $consentVersion; // Version of consent agreement accepted
	protected $consentTimestamp; // When consent was given

	public function __construct()
	{
		$this->addType('campId', 'integer');
		$this->addType('createdAt', 'integer');
		$this->addType('submittedAt', 'integer');
		$this->addType('consentVersion', 'integer');
		$this->addType('consentTimestamp', 'integer');
	}

	public function getFormDataArray(): array
	{
		return $this->formData ? json_decode($this->formData, true) : [];
	}

	public function setFormDataArray(array $data): void
	{
		$this->setFormData(json_encode($data));
	}
}
