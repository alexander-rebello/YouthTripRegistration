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
 * @extends QBMapper<AuditLog>
 */
class AuditLogMapper extends QBMapper
{
	public function __construct(IDBConnection $db)
	{
		parent::__construct($db, 'ytr_audit_logs', AuditLog::class);
	}

	public function insert(Entity $entity): AuditLog
	{
		if (!$entity->getCreatedAt()) {
			$entity->setCreatedAt((int)time());
		}
		return parent::insert($entity);
	}

	/**
	 * Find audit logs for a camp.
	 * @param int $campId
	 * @return AuditLog[]
	 */
	public function findByCampId(int $campId): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('camp_id', $qb->createNamedParameter($campId, IQueryBuilder::PARAM_INT)))
			->orderBy('created_at', 'DESC');
		return $this->findEntities($qb);
	}

	/**
	 * Find audit logs for a registration.
	 * @param int $registrationId
	 * @return AuditLog[]
	 */
	public function findByRegistrationId(int $registrationId): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('registration_id', $qb->createNamedParameter($registrationId, IQueryBuilder::PARAM_INT)))
			->orderBy('created_at', 'DESC');
		return $this->findEntities($qb);
	}

	/**
	 * Find audit logs by action type.
	 * @param string $action
	 * @param int|null $limit Maximum results
	 * @return AuditLog[]
	 */
	public function findByAction(string $action, ?int $limit = 100): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('action', $qb->createNamedParameter($action, IQueryBuilder::PARAM_STR)))
			->orderBy('created_at', 'DESC');

		if ($limit !== null) {
			$qb->setMaxResults($limit);
		}

		return $this->findEntities($qb);
	}

	/**
	 * Find audit logs by user.
	 * @param string $userId
	 * @param int|null $limit
	 * @return AuditLog[]
	 */
	public function findByUserId(string $userId, ?int $limit = 100): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId, IQueryBuilder::PARAM_STR)))
			->orderBy('created_at', 'DESC');

		if ($limit !== null) {
			$qb->setMaxResults($limit);
		}

		return $this->findEntities($qb);
	}

	/**
	 * Delete old audit logs (older than retention days).
	 * @param int $retentionDays Number of days to keep
	 * @return int Number of rows deleted
	 */
	public function deleteOlderThan(int $retentionDays): int
	{
		$cutoffTime = (int)(time() - ($retentionDays * 86400));
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->lt('created_at', $qb->createNamedParameter($cutoffTime, IQueryBuilder::PARAM_INT)));
		return $qb->executeStatement();
	}
}
