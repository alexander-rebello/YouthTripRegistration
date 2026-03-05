<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Capabilities;

use OCP\Capabilities\ICapability;

class Capabilities implements ICapability
{
	public function getCapabilities(): array
	{
		return [
			'youthtripregistration' => [
				'apiVersion' => 1,
				'features' => [
					'groupScopedCamps',
					'parentEmailCodeLogin',
					'roleAwareExports',
				],
			],
		];
	}
}
