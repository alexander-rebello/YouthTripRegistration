<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCP\ICache;
use OCP\ICacheFactory;

class RateLimitService
{
	private ICache $cache;

	// Rate limit configuration (requests per window)
	private const LIMITS = [
		'auth_request' => ['requests' => 5, 'window' => 900],    // 5 requests per 15 min
		'auth_verify' => ['requests' => 10, 'window' => 900],    // 10 attempts per 15 min
		'registration' => ['requests' => 3, 'window' => 3600],   // 3 submissions per hour
		'default' => ['requests' => 60, 'window' => 60],         // 60 requests per minute
	];

	public function __construct(ICacheFactory $cacheFactory)
	{
		$this->cache = $cacheFactory->createDistributed('ytr_rate_limit');
	}

	/**
	 * Check if a request should be rate-limited.
	 *
	 * @param string $identifier Unique identifier (IP, email, etc.)
	 * @param string $action Action type (auth_request, auth_verify, registration)
	 * @return bool True if request is allowed, false if rate-limited
	 */
	public function checkLimit(string $identifier, string $action = 'default'): bool
	{
		$config = self::LIMITS[$action] ?? self::LIMITS['default'];
		$key = $this->getCacheKey($identifier, $action);

		$current = (int)$this->cache->get($key) ?: 0;

		if ($current >= $config['requests']) {
			return false; // Rate limit exceeded
		}

		// Increment counter
		$this->cache->set($key, $current + 1, $config['window']);
		return true;
	}

	/**
	 * Get remaining requests for an identifier.
	 *
	 * @param string $identifier
	 * @param string $action
	 * @return int Remaining requests
	 */
	public function getRemainingRequests(string $identifier, string $action = 'default'): int
	{
		$config = self::LIMITS[$action] ?? self::LIMITS['default'];
		$key = $this->getCacheKey($identifier, $action);
		$current = (int)$this->cache->get($key) ?: 0;
		return max(0, $config['requests'] - $current);
	}

	/**
	 * Get time until rate limit reset.
	 *
	 * @param string $identifier
	 * @param string $action
	 * @return int Seconds until reset
	 */
	public function getResetTime(string $identifier, string $action = 'default'): int
	{
		$config = self::LIMITS[$action] ?? self::LIMITS['default'];
		return $config['window'];
	}

	/**
	 * Block an identifier for a specific duration (e.g., after brute-force detection).
	 *
	 * @param string $identifier
	 * @param int $duration Block duration in seconds
	 */
	public function blockIdentifier(string $identifier, int $duration = 3600): void
	{
		$key = $this->getCacheKey($identifier, 'blocked');
		$this->cache->set($key, 1, $duration);
	}

	/**
	 * Check if an identifier is blocked.
	 *
	 * @param string $identifier
	 * @return bool
	 */
	public function isBlocked(string $identifier): bool
	{
		$key = $this->getCacheKey($identifier, 'blocked');
		return (bool)$this->cache->get($key);
	}

	/**
	 * Unblock an identifier (admin override).
	 *
	 * @param string $identifier
	 */
	public function unblockIdentifier(string $identifier): void
	{
		$key = $this->getCacheKey($identifier, 'blocked');
		$this->cache->remove($key);
	}

	/**
	 * Generate cache key for rate limiting.
	 *
	 * @param string $identifier
	 * @param string $action
	 * @return string
	 */
	private function getCacheKey(string $identifier, string $action): string
	{
		return 'rate_limit_' . $action . '_' . hash('sha256', $identifier);
	}
}
