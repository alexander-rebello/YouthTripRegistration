<?php

declare(strict_types=1);

namespace OCA\YouthTripRegistration\Service;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\ICache;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;

/**
 * Service to protect against brute-force attacks on verification codes
 * Implements exponential backoff: 1min → 5min → 15min → 60min → blocked
 */
class BruteForceService
{
	private ICache $cache;
	private const MAX_ATTEMPTS = 5; // After 5 failed attempts, block permanently
	private const BACKOFF_LEVELS = [
		0 => 0,      // First attempt: no delay
		1 => 60,     // After 1st failure: 1 minute
		2 => 300,    // After 2nd failure: 5 minutes
		3 => 900,    // After 3rd failure: 15 minutes
		4 => 3600,   // After 4th failure: 60 minutes
	];

	public function __construct(
		ICacheFactory $cacheFactory,
		private ITimeFactory $timeFactory,
		private LoggerInterface $logger,
		private AuditService $auditService
	) {
		$this->cache = $cacheFactory->createDistributed('ytr_bruteforce');
	}

	/**
	 * Record a failed verification attempt
	 * 
	 * @param string $identifier IP address or email identifier
	 * @return void
	 */
	public function recordFailedAttempt(string $identifier): void
	{
		$key = $this->getCacheKey($identifier);
		$attempts = $this->getAttempts($identifier);

		$attempts[] = $this->timeFactory->getTime();

		// Store for 24 hours
		$this->cache->set($key, json_encode($attempts), 86400);

		// If max attempts reached, log and audit
		if (count($attempts) >= self::MAX_ATTEMPTS) {
			$this->logger->warning('Brute force threshold reached', [
				'identifier' => $this->hashIdentifier($identifier),
				'attempts' => count($attempts),
			]);

			$this->auditService->log(
				'brute_force_blocked',
				null,
				null,
				['identifier' => $this->hashIdentifier($identifier)]
			);
		}
	}

	/**
	 * Reset failed attempts for an identifier (e.g., after successful verification)
	 * 
	 * @param string $identifier IP address or email identifier
	 * @return void
	 */
	public function resetAttempts(string $identifier): void
	{
		$key = $this->getCacheKey($identifier);
		$this->cache->remove($key);
	}

	/**
	 * Check if identifier is currently throttled
	 * 
	 * @param string $identifier IP address or email identifier
	 * @return bool True if throttled (must wait before next attempt)
	 */
	public function isThrottled(string $identifier): bool
	{
		$attempts = $this->getAttempts($identifier);

		if (empty($attempts)) {
			return false;
		}

		$attemptCount = count($attempts);

		// Permanent block after MAX_ATTEMPTS
		if ($attemptCount >= self::MAX_ATTEMPTS) {
			return true;
		}

		// Check if still within backoff period
		$lastAttemptTime = end($attempts);
		$backoffSeconds = self::BACKOFF_LEVELS[$attemptCount] ?? self::BACKOFF_LEVELS[4];
		$currentTime = $this->timeFactory->getTime();

		return ($currentTime - $lastAttemptTime) < $backoffSeconds;
	}

	/**
	 * Get remaining throttle time in seconds
	 * 
	 * @param string $identifier IP address or email identifier
	 * @return int Seconds until next attempt allowed (0 if not throttled)
	 */
	public function getThrottleTime(string $identifier): int
	{
		$attempts = $this->getAttempts($identifier);

		if (empty($attempts)) {
			return 0;
		}

		$attemptCount = count($attempts);

		// Permanent block
		if ($attemptCount >= self::MAX_ATTEMPTS) {
			return -1; // Special value indicating permanent block
		}

		$lastAttemptTime = end($attempts);
		$backoffSeconds = self::BACKOFF_LEVELS[$attemptCount] ?? self::BACKOFF_LEVELS[4];
		$currentTime = $this->timeFactory->getTime();
		$elapsed = $currentTime - $lastAttemptTime;

		return max(0, $backoffSeconds - $elapsed);
	}

	/**
	 * Get number of failed attempts for identifier
	 * 
	 * @param string $identifier IP address or email identifier
	 * @return int Number of failed attempts
	 */
	public function getAttemptCount(string $identifier): int
	{
		return count($this->getAttempts($identifier));
	}

	/**
	 * Check if identifier is permanently blocked
	 * 
	 * @param string $identifier IP address or email identifier
	 * @return bool True if permanently blocked
	 */
	public function isBlocked(string $identifier): bool
	{
		return $this->getAttemptCount($identifier) >= self::MAX_ATTEMPTS;
	}

	/**
	 * Get all failed attempt timestamps for identifier
	 * 
	 * @param string $identifier IP address or email identifier
	 * @return array Array of UNIX timestamps
	 */
	private function getAttempts(string $identifier): array
	{
		$key = $this->getCacheKey($identifier);
		$data = $this->cache->get($key);

		if ($data === null) {
			return [];
		}

		$attempts = json_decode($data, true);
		if (!is_array($attempts)) {
			return [];
		}

		// Clean up attempts older than 24 hours
		$cutoff = $this->timeFactory->getTime() - 86400;
		return array_filter($attempts, fn($timestamp) => $timestamp > $cutoff);
	}

	/**
	 * Generate cache key for identifier
	 * 
	 * @param string $identifier Raw identifier
	 * @return string Cache key
	 */
	private function getCacheKey(string $identifier): string
	{
		return 'attempts:' . $this->hashIdentifier($identifier);
	}

	/**
	 * Hash identifier for privacy
	 * 
	 * @param string $identifier Raw identifier
	 * @return string Hashed identifier
	 */
	private function hashIdentifier(string $identifier): string
	{
		return hash('sha256', $identifier);
	}
}
