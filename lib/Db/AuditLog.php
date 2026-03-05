<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getUserId()
 * @method void setUserId(string $value)
 * @method int|null getCampId()
 * @method void setCampId(int|null $value)
 * @method int|null getRegistrationId()
 * @method void setRegistrationId(int|null $value)
 * @method string getAction()
 * @method void setAction(string $value)
 * @method string|null getDetails()
 * @method void setDetails(string|null $value)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $value)
 * @method string|null getClientIp()
 * @method void setClientIp(string|null $value)
 */
class AuditLog extends Entity
{
	protected $userId; // User who performed the action
	protected $campId; // Affected camp (if applicable)
	protected $registrationId; // Affected registration (if applicable)
	protected $action; // view_health, export_csv, export_pdf, update_payment, delete_registration, etc.
	protected $details; // JSON-encoded extra context
	protected $createdAt; // Unix timestamp when action occurred
	protected $clientIp; // IP address of user

	public function __construct()
	{
		$this->addType('campId', 'integer');
		$this->addType('registrationId', 'integer');
		$this->addType('createdAt', 'integer');
	}

	public function getDetailsArray(): array
	{
		return $this->details ? json_decode($this->details, true) : [];
	}

	public function setDetailsArray(array $details): void
	{
		$this->setDetails(json_encode($details));
	}
}
