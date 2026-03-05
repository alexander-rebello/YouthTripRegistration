<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Middleware;

use OCA\YouthTripRegistration\Controller\PublicRegistrationController;
use OCA\YouthTripRegistration\Service\RateLimitService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Middleware;
use OCP\IRequest;

class PublicRateLimitMiddleware extends Middleware
{
	private RateLimitService $rateLimitService;
	private IRequest $request;

	public function __construct(
		RateLimitService $rateLimitService,
		IRequest $request,
	) {
		$this->rateLimitService = $rateLimitService;
		$this->request = $request;
	}

	/**
	 * Check rate limits before public controller methods execute.
	 */
	public function beforeController(Controller $controller, string $methodName): void
	{
		// Only apply to public registration endpoints
		if (!($controller instanceof PublicRegistrationController)) {
			return;
		}

		$clientIp = $this->request->getRemoteAddress();

		// Check if IP is blocked
		if ($this->rateLimitService->isBlocked($clientIp)) {
			throw new \OCP\AppFramework\Http\TooManyRequestsException('Too many requests. Please try again later.');
		}

		// Map method names to rate limit actions
		$actionMap = [
			'requestCode' => 'auth_request',
			'verifyCode' => 'auth_verify',
			'submitRegistration' => 'registration',
		];

		$action = $actionMap[$methodName] ?? 'default';

		// Check rate limit
		if (!$this->rateLimitService->checkLimit($clientIp, $action)) {
			$resetTime = $this->rateLimitService->getResetTime($clientIp, $action);
			throw new \OCP\AppFramework\Http\TooManyRequestsException(
				'Rate limit exceeded. Try again in ' . ceil($resetTime / 60) . ' minutes.'
			);
		}
	}

	/**
	 * Add rate limit headers to response.
	 */
	public function afterController(Controller $controller, string $methodName, Response $response): Response
	{
		if (!($controller instanceof PublicRegistrationController)) {
			return $response;
		}

		$clientIp = $this->request->getRemoteAddress();
		$actionMap = [
			'requestCode' => 'auth_request',
			'verifyCode' => 'auth_verify',
			'submitRegistration' => 'registration',
		];
		$action = $actionMap[$methodName] ?? 'default';

		// Add rate limit headers
		$remaining = $this->rateLimitService->getRemainingRequests($clientIp, $action);
		$resetTime = $this->rateLimitService->getResetTime($clientIp, $action);

		if ($response instanceof JSONResponse) {
			$response->addHeader('X-RateLimit-Remaining', (string)$remaining);
			$response->addHeader('X-RateLimit-Reset', (string)(time() + $resetTime));
		}

		return $response;
	}
}
