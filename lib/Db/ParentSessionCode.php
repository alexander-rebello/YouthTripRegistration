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
 * @method string getEmail()
 * @method void setEmail(string $value)
 * @method string getCodeHash()
 * @method void setCodeHash(string $value)
 * @method int getAttemptCount()
 * @method void setAttemptCount(int $value)
 * @method int getExpiresAt()
 * @method void setExpiresAt(int $value)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $value)
 */
class ParentSessionCode extends Entity
{
	protected $campId;
	protected $email;
	protected $codeHash;
	protected $attemptCount;
	protected $expiresAt;
	protected $createdAt;

	public function __construct()
	{
		$this->addType('campId', 'integer');
		$this->addType('attemptCount', 'integer');
		$this->addType('expiresAt', 'integer');
		$this->addType('createdAt', 'integer');
	}
}
