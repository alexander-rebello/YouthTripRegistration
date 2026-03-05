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
 * @extends QBMapper<Camp>
 */
class CampMapper extends QBMapper
{
	public function __construct(IDBConnection $db)
	{
		parent::__construct($db, 'ytr_camps', Camp::class);
	}

	public function insert(Entity $entity): Camp
	{
		$entity->setCreatedAt(time());
		return parent::insert($entity);
	}

	public function findById(int $id): Camp
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	/**
	 * Find camps that the given user can access based on group membership.
	 * @param array $userGroupIds
	 * @return Camp[]
	 */
	public function findByUserGroups(array $userGroupIds): array
	{
		if (empty($userGroupIds)) {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName());

		$conditions = [];
		foreach ($userGroupIds as $groupId) {
			$conditions[] = $qb->expr()->like(
				'group_ids',
				$qb->createNamedParameter('%"' . addslashes($groupId) . '"%', IQueryBuilder::PARAM_STR)
			);
		}
		$qb->where($qb->expr()->orX(...$conditions));

		return $this->findEntities($qb);
	}

	public function findAll(): array
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->orderBy('created_at', 'DESC');
		return $this->findEntities($qb);
	}

	/**
	 * Find camp by share token for public form access.
	 * @param string $shareToken
	 * @return Camp
	 * @throws \OCP\AppFramework\Db\DoesNotExistException
	 */
	public function findByShareToken(string $shareToken): Camp
	{
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('share_token', $qb->createNamedParameter($shareToken, IQueryBuilder::PARAM_STR)));
		return $this->findEntity($qb);
	}
}
