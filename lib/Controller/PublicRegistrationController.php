<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Controller;

use OCA\YouthTripRegistration\Service\NotificationService;
use OCA\YouthTripRegistration\Service\ParentAuthService;
use OCA\YouthTripRegistration\Service\RegistrationService;
use OCA\YouthTripRegistration\Service\TemplateEngineService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Template\PublicTemplateResponse;
use OCP\IRequest;
use OCP\Util;

class PublicRegistrationController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private ParentAuthService $authService,
		private RegistrationService $registrationService,
		private TemplateEngineService $templateEngine,
		private NotificationService $notificationService,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function showEntry(string $shareToken): PublicTemplateResponse
	{
		Util::addScript($this->appName, 'public');
		Util::addStyle($this->appName, 'public');

		$response = new PublicTemplateResponse($this->appName, 'public', [
			'id-app-content' => '#public-registration-app',
			'shareToken' => $shareToken,
		]);

		$response->setHeaderTitle('Youth Trip Registration');
		return $response;
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function requestCode(string $shareToken, string $email): JSONResponse
	{
		try {
			// Get camp from share token
			$camp = $this->registrationService->getCampByShareToken($shareToken);

			// Generate code and send via email (sendEmail=true for production)
			// In dev mode, set sendEmail=false to get code in response
			$result = $this->authService->generateCode($camp->getId(), $email, $camp->getName(), sendEmail: true);

			return new JSONResponse([
				'status' => 'code_sent',
				'email' => $email,
				'expiresAt' => $result['expiresAt'],
				'message' => 'Verification code has been sent to your email',
			]);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp not found'], 404);
		} catch (\Exception $e) {
			return new JSONResponse([
				'status' => 'error',
				'message' => 'Failed to generate code',
			], 500);
		}
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function verifyCode(string $shareToken, string $email, string $code): JSONResponse
	{
		try {
			// Get camp from share token
			$camp = $this->registrationService->getCampByShareToken($shareToken);

			$sessionToken = $this->authService->verifyCode($camp->getId(), $email, $code);

			if (!$sessionToken) {
				return new JSONResponse([
					'status' => 'invalid_code',
					'message' => 'Code is invalid, expired, or too many attempts',
				], 401);
			}

			return new JSONResponse([
				'status' => 'verified',
				'sessionToken' => $sessionToken,
			]);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp not found'], 404);
		} catch (\Exception $e) {
			return new JSONResponse([
				'status' => 'invalid_code',
				'message' => 'Code verification failed',
			], 401);
		}
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function getTemplateSchema(string $shareToken): JSONResponse
	{
		try {
			$camp = $this->registrationService->getCampByShareToken($shareToken);
			$schema = $this->templateEngine->renderTemplateSchema($camp->getTemplateId());

			return new JSONResponse([
				'campId' => $camp->getId(),
				'campName' => $camp->getName(),
				'schema' => $schema,
			]);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp not found'], 404);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function submitRegistration(string $shareToken): JSONResponse
	{
		try {
			// Get camp from share token
			$camp = $this->registrationService->getCampByShareToken($shareToken);

			// Get form data from request
			$parentEmail = $this->request->getParam('parentEmail');
			$formData = (array)$this->request->getParam('formData', []);

			if (!$parentEmail) {
				return new JSONResponse(['error' => 'Parent email is required'], 400);
			}

			// Validate form data
			$validationErrors = $this->templateEngine->validateSubmission($camp->getTemplateId(), $formData);
			if (!empty($validationErrors)) {
				return new JSONResponse([
					'error' => 'Validation failed',
					'details' => $validationErrors,
				], 422);
			}

			// Submit registration
			$registration = $this->registrationService->submitRegistration($camp->getId(), $parentEmail, $formData);

			// Send confirmation email to parent
			$this->notificationService->sendRegistrationConfirmation(
				$parentEmail,
				$camp->getName(),
				$registration->getId()
			);

			// TODO: Notify coordinators of new registration (requires getting coordinator emails from camp groups)
			// $coordinators = $this->getCoordinatorEmails($camp);
			// $this->notificationService->notifyCoordinators($coordinators, $camp->getName(), $parentEmail, $registration->getId());

			return new JSONResponse([
				'status' => 'submitted',
				'registrationId' => $registration->getId(),
				'message' => 'Registration submitted successfully. You will receive a confirmation email shortly.',
			], 201);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse(['error' => 'Camp not found'], 404);
		} catch (\Exception $e) {
			return new JSONResponse(['error' => $e->getMessage()], 400);
		}
	}
}
