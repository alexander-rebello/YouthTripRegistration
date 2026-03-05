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
 * @extends QBMapper<Registration>
 */
class RegistrationMapper extends QBMapper
{
	public function __construct(IDBConnection $db)
	{
		parent::__construct($db, 'ytr_registrations', Registration::class);
	}

	public function insert(Entity $entity): Registration
	{
		$entity->setCreatedAt(time());
		return parent::insert($entity);
	}

	public function findById(int $id): Registration
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findByCampId(int $campId): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('camp_id', $qb->createNamedParameter($campId, IQueryBuilder::PARAM_INT)))
			->orderBy('created_at', 'DESC');
		return $this->findEntities($qb);
	}

	public function findByParentEmail(int $campId, string $email): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('camp_id', $qb->createNamedParameter($campId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('parent_email', $qb->createNamedParameter($email, IQueryBuilder::PARAM_STR)))
			->orderBy('created_at', 'DESC');
		return $this->findEntities($qb);
	}

	/**
	 * Find all registrations by parent email (across all camps) for GDPR operations
	 * 
	 * @param string $email Parent email address
	 * @return array Array of Registration entities
	 */
	public function findByEmail(string $email): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('parent_email', $qb->createNamedParameter($email, IQueryBuilder::PARAM_STR)))
			->orderBy('created_at', 'DESC');
		return $this->findEntities($qb);
	}

	/**
	 * Find old completed/rejected registrations for data retention cleanup
	 * 
	 * @param int $cutoffTimestamp Unix timestamp - registrations older than this will be returned
	 * @return array Array of Registration entities
	 */
	public function findOldCompletedRegistrations(int $cutoffTimestamp): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->in('status', $qb->createNamedParameter(['completed', 'rejected'], IQueryBuilder::PARAM_STR_ARRAY)))
			->andWhere($qb->expr()->lt('created_at', $qb->createNamedParameter($cutoffTimestamp, IQueryBuilder::PARAM_INT)))
			->orderBy('created_at', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Delete registrations by parent email (for GDPR right to erasure)
	 * 
	 * @param string $email Parent email address
	 * @param int|null $campId Optional camp ID to limit deletion
	 * @return int Number of registrations deleted
	 */
	public function deleteByEmail(string $email, ?int $campId = null): int
	{
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('parent_email', $qb->createNamedParameter($email, IQueryBuilder::PARAM_STR)));

		if ($campId !== null) {
			$qb->andWhere($qb->expr()->eq('camp_id', $qb->createNamedParameter($campId, IQueryBuilder::PARAM_INT)));
		}

		return $qb->executeStatement();
	}
}
