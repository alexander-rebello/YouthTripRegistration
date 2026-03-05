<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Constants;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Template\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;
use OCP\Util;

class PageController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private IInitialState $initialState,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): TemplateResponse
	{
		Util::addScript($this->appName, 'main');
		Util::addStyle($this->appName, 'main');
		$this->initialState->provideInitialState('appId', Constants::APP_ID);

		return new TemplateResponse($this->appName, 'main', [
			'id-app-content' => '#app-content',
			'id-app-navigation' => '#app-navigation',
		]);
	}
}
