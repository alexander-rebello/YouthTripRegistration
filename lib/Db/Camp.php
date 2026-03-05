<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getName()
 * @method void setName(string $value)
 * @method string getStatus()
 * @method void setState(string $value)
 * @method int|null getTemplateId()
 * @method void setTemplateId(int|null $value)
 * @method int|null getCapacity()
 * @method void setCapacity(int|null $value)
 * @method int|null getStartsAt()
 * @method void setStartsAt(int|null $value)
 * @method int|null getEndsAt()
 * @method void setEndsAt(int|null $value)
 * @method string getCreatedBy()
 * @method void setCreatedBy(string $value)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $value)
 * @method string|null getGroupIds()
 * @method void setGroupIds(string|null $value)
 * @method string|null getRoles()
 * @method void setRoles(string|null $value)
 * @method string|null getShareToken()
 * @method void setShareToken(string|null $value)
 */
class Camp extends Entity
{
	protected $name;
	protected $status;
	protected $templateId;
	protected $capacity;
	protected $startsAt;
	protected $endsAt;
	protected $createdBy;
	protected $createdAt;
	protected $groupIds; // JSON-encoded array
	protected $roles;    // JSON-encoded array of userId => role
	protected $shareToken; // Public share token for form links

	public function __construct()
	{
		$this->addType('templateId', 'integer');
		$this->addType('capacity', 'integer');
		$this->addType('startsAt', 'integer');
		$this->addType('endsAt', 'integer');
		$this->addType('createdAt', 'integer');
	}

	public function getGroupIdsArray(): array
	{
		return $this->groupIds ? json_decode($this->groupIds, true) : [];
	}

	public function setGroupIdsArray(array $groupIds): void
	{
		$this->setGroupIds(json_encode($groupIds));
	}

	public function getRolesArray(): array
	{
		return $this->roles ? json_decode($this->roles, true) : [];
	}

	public function setRolesArray(array $roles): void
	{
		$this->setRoles(json_encode($roles));
	}
}
