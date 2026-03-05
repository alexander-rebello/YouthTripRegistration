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
 * @method int getRegistrationId()
 * @method void setRegistrationId(int $value)
 * @method string getStatus()
 * @method void setStatus(string $value)
 * @method float|null getAmountPaid()
 * @method void setAmountPaid(float|null $value)
 * @method float|null getAmountDue()
 * @method void setAmountDue(float|null $value)
 * @method string|null getNotes()
 * @method void setNotes(string|null $value)
 * @method string getUpdatedBy()
 * @method void setUpdatedBy(string $value)
 * @method int getUpdatedAt()
 * @method void setUpdatedAt(int $value)
 */
class PaymentStatus extends Entity
{
	protected $campId;
	protected $registrationId;
	protected $status; // paid, partial, unpaid, waived
	protected $amountPaid;
	protected $amountDue;
	protected $notes; // Human-readable notes (e.g., payment method, invoice ref)
	protected $updatedBy; // User ID who last updated
	protected $updatedAt; // Unix timestamp

	public function __construct()
	{
		$this->addType('campId', 'integer');
		$this->addType('registrationId', 'integer');
		$this->addType('amountPaid', 'float');
		$this->addType('amountDue', 'float');
		$this->addType('updatedAt', 'integer');
	}
}
