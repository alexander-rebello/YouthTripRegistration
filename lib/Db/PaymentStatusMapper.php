<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Db;

use OCP\AppFramework\Db\Entity;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<PaymentStatus>
 */
class PaymentStatusMapper extends QBMapper
{
	public function __construct(IDBConnection $db)
	{
		parent::__construct($db, 'ytr_payment_statuses', PaymentStatus::class);
	}

	public function insert(Entity $entity): PaymentStatus
	{
		$entity->setUpdatedAt((int)time());
		return parent::insert($entity);
	}

	public function update(Entity $entity): PaymentStatus
	{
		$entity->setUpdatedAt((int)time());
		return parent::update($entity);
	}

	public function findById(int $id): PaymentStatus
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find payment status for a registration.
	 * @param int $registrationId
	 * @return PaymentStatus
	 * @throws \OCP\AppFramework\Db\DoesNotExistException
	 */
	public function findByRegistrationId(int $registrationId): PaymentStatus
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('registration_id', $qb->createNamedParameter($registrationId, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find all payment statuses for a camp.
	 * @param int $campId
	 * @return PaymentStatus[]
	 */
	public function findByCampId(int $campId): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('camp_id', $qb->createNamedParameter($campId, IQueryBuilder::PARAM_INT)))
			->orderBy('updated_at', 'DESC');
		return $this->findEntities($qb);
	}

	/**
	 * Find payment statuses by status (e.g., unpaid, pending).
	 * @param int $campId
	 * @param string $status
	 * @return PaymentStatus[]
	 */
	public function findByCampIdAndStatus(int $campId, string $status): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('camp_id', $qb->createNamedParameter($campId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('status', $qb->createNamedParameter($status, IQueryBuilder::PARAM_STR)))
			->orderBy('updated_at', 'DESC');
		return $this->findEntities($qb);
	}
}
