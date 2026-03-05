<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\BackgroundJob;

use OCA\YouthTripRegistration\Service\ParentAuthService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

class CleanupParentSessionsJob extends TimedJob
{
	private ParentAuthService $authService;

	public function __construct(ITimeFactory $time, ParentAuthService $authService)
	{
		parent::__construct($time);
		$this->authService = $authService;
		$this->setInterval(900);
	}

	protected function run($argument): void
	{
		$this->authService->cleanupExpiredCodes();
	}
}
