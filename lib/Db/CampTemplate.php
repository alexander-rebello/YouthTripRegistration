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
 * @method string getDescription()
 * @method void setDescription(string $value)
 * @method string getCreatedBy()
 * @method void setCreatedBy(string $value)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $value)
 * @method int getVersion()
 * @method void setVersion(int $value)
 */
class CampTemplate extends Entity
{
	protected $name;
	protected $description;
	protected $createdBy;
	protected $createdAt;
	protected $version;

	public function __construct()
	{
		$this->addType('createdAt', 'integer');
		$this->addType('version', 'integer');
	}
}
