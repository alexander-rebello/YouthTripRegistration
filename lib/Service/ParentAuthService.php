<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Constants;
use OCA\YouthTripRegistration\Db\ParentSessionCode;
use OCA\YouthTripRegistration\Db\ParentSessionCodeMapper;
use OCP\Security\ISecureRandom;

class ParentAuthService
{
	public function __construct(
		private ParentSessionCodeMapper $codeMapper,
		private ISecureRandom $secureRandom,
		private BruteForceService $bruteForceService,
		private NotificationService $notificationService,
	) {}

	/**
	 * Generate and store a new one-time code for parent authentication.
	 * Sends the code via email (in dev mode, returns it in response).
	 *
	 * @param int $campId Camp ID
	 * @param string $email Parent email address
	 * @param string $campName Camp name for email template
	 * @param bool $sendEmail Whether to send email (false=dev mode returns code)
	 * @return array Code information with expiration
	 */
	public function generateCode(int $campId, string $email, string $campName = '', bool $sendEmail = true): array
	{
		// Generate a 6-digit numeric code
		$code = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
		$codeHash = hash('sha256', $code);

		// Delete any existing codes for this email/camp combination
		$existing = $this->codeMapper->findByEmailAndCamp($campId, $email);
		if ($existing) {
			$this->codeMapper->delete($existing);
		}

		$sessionCode = new ParentSessionCode();
		$sessionCode->setCampId($campId);
		$sessionCode->setEmail($email);
		$sessionCode->setCodeHash($codeHash);
		$sessionCode->setAttemptCount(0);
		$expiresAt = time() + Constants::PARENT_CODE_TTL_SECONDS;
		$sessionCode->setExpiresAt($expiresAt);

		$this->codeMapper->insert($sessionCode);

		// Send code via email (or return in dev mode)
		if ($sendEmail && !empty($campName)) {
			$this->notificationService->sendAuthCode($email, $code, $campName, $expiresAt);
			return [
				'expiresAt' => $expiresAt,
				// Don't include code in response when sending via email
			];
		}

		// Dev mode: return code in response
		return [
			'code' => $code,
			'expiresAt' => $expiresAt,
		];
	}

	/**
	 * Verify a code and return a session token if valid.
	 */
	public function verifyCode(int $campId, string $email, string $code): ?string
	{
		// Check brute-force throttle
		$identifier = $email . ':' . $campId;
		if ($this->bruteForceService->isThrottled($identifier)) {
			return null;
		}

		$sessionCode = $this->codeMapper->findByEmailAndCamp($campId, $email);

		if (!$sessionCode) {
			return null;
		}

		// Check if expired
		if ($sessionCode->getExpiresAt() < time()) {
			$this->codeMapper->delete($sessionCode);
			return null;
		}

		// Check attempt limit
		if ($sessionCode->getAttemptCount() >= Constants::MAX_PARENT_CODE_ATTEMPTS) {
			$this->bruteForceService->recordFailedAttempt($identifier);
			return null;
		}

		// Verify code
		$codeHash = hash('sha256', $code);
		if (!hash_equals($sessionCode->getCodeHash(), $codeHash)) {
			// Record failed attempt for brute-force tracking
			$this->bruteForceService->recordFailedAttempt($identifier);

			// Increment attempt count
			$sessionCode->setAttemptCount($sessionCode->getAttemptCount() + 1);
			$this->codeMapper->update($sessionCode);
			return null;
		}

		// Code is valid - delete it and generate a session token
		$this->codeMapper->delete($sessionCode);

		// Reset brute-force attempts on successful verification
		$this->bruteForceService->resetAttempts($identifier);

		// Generate a secure session token
		$sessionToken = $this->secureRandom->generate(64, ISecureRandom::CHAR_ALPHANUMERIC);

		return $sessionToken;
	}

	/**
	 * Clean up expired codes.
	 */
	public function cleanupExpiredCodes(): int
	{
		return $this->codeMapper->deleteExpired();
	}
}
