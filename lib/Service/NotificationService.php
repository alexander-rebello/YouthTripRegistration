<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCP\IConfig;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use Psr\Log\LoggerInterface;

/**
 * Service for sending notifications (email, in-app, etc.)
 */
class NotificationService
{
	private string $appName = 'Youth Trip Registration';
	private string $appId = 'youthtripregistration';

	public function __construct(
		private IMailer $mailer,
		private IConfig $config,
		private LoggerInterface $logger,
	) {}

	/**
	 * Send parent authentication code via email.
	 *
	 * @param string $recipientEmail Parent's email address
	 * @param string $code 6-digit code
	 * @param string $campName Name of the camp
	 * @param int $expiresAt Unix timestamp when code expires
	 * @return bool True if sent successfully
	 */
	public function sendAuthCode(string $recipientEmail, string $code, string $campName, int $expiresAt): bool
	{
		try {
			$message = $this->mailer->createMessage();
			$message->setFrom([$this->getFromAddress() => $this->appName]);
			$message->setTo([$recipientEmail]);
			$message->setSubject('Your registration code for ' . $campName);

			$expiresIn = ceil(($expiresAt - time()) / 60);
			$body = $this->getAuthCodeEmailTemplate($code, $campName, $expiresIn);
			$message->setHtmlBody($body);
			$message->setPlainTextBody($this->stripHtml($body));

			$this->mailer->send($message);

			$this->logger->info('Auth code sent to ' . $recipientEmail, [
				'app' => $this->appId,
				'camp' => $campName,
			]);

			return true;
		} catch (\Exception $e) {
			$this->logger->error('Failed to send auth code: ' . $e->getMessage(), [
				'app' => $this->appId,
				'recipient' => $recipientEmail,
				'exception' => $e,
			]);

			return false;
		}
	}

	/**
	 * Send registration confirmation to parent.
	 *
	 * @param string $recipientEmail Parent's email address
	 * @param string $campName Name of the camp
	 * @param int $registrationId Registration ID
	 * @return bool True if sent successfully
	 */
	public function sendRegistrationConfirmation(string $recipientEmail, string $campName, int $registrationId): bool
	{
		try {
			$message = $this->mailer->createMessage();
			$message->setFrom([$this->getFromAddress() => $this->appName]);
			$message->setTo([$recipientEmail]);
			$message->setSubject('Registration Confirmed - ' . $campName);

			$body = $this->getRegistrationConfirmationTemplate($campName, $registrationId);
			$message->setHtmlBody($body);
			$message->setPlainTextBody($this->stripHtml($body));

			$this->mailer->send($message);

			$this->logger->info('Registration confirmation sent to ' . $recipientEmail, [
				'app' => $this->appId,
				'camp' => $campName,
				'registration_id' => $registrationId,
			]);

			return true;
		} catch (\Exception $e) {
			$this->logger->error('Failed to send registration confirmation: ' . $e->getMessage(), [
				'app' => $this->appId,
				'recipient' => $recipientEmail,
				'exception' => $e,
			]);

			return false;
		}
	}

	/**
	 * Notify coordinators of new registration.
	 *
	 * @param array $coordinatorEmails Array of coordinator email addresses
	 * @param string $campName Name of the camp
	 * @param string $parentEmail Parent's email who registered
	 * @param int $registrationId Registration ID
	 * @return int Number of coordinators notified
	 */
	public function notifyCoordinators(
		array $coordinatorEmails,
		string $campName,
		string $parentEmail,
		int $registrationId,
	): int {
		$notified = 0;

		foreach ($coordinatorEmails as $email) {
			try {
				$message = $this->mailer->createMessage();
				$message->setFrom([$this->getFromAddress() => $this->appName]);
				$message->setTo([$email]);
				$message->setSubject('New Registration - ' . $campName);

				$body = $this->getCoordinatorNotificationTemplate($campName, $parentEmail, $registrationId);
				$message->setHtmlBody($body);
				$message->setPlainTextBody($this->stripHtml($body));

				$this->mailer->send($message);
				$notified++;
			} catch (\Exception $e) {
				$this->logger->warning('Failed to notify coordinator: ' . $e->getMessage(), [
					'app' => $this->appId,
					'recipient' => $email,
				]);
			}
		}

		return $notified;
	}

	/**
	 * Send test email to verify SMTP configuration.
	 *
	 * @param string $recipient Test recipient email
	 * @return bool True if test email sent successfully
	 */
	public function sendTestEmail(string $recipient): bool
	{
		try {
			$message = $this->mailer->createMessage();
			$message->setFrom([$this->getFromAddress() => $this->appName]);
			$message->setTo([$recipient]);
			$message->setSubject($this->appName . ' - Test Email');
			$message->setHtmlBody('<p>This is a test email from ' . $this->appName . '</p>');
			$message->setPlainTextBody('This is a test email from ' . $this->appName);

			$this->mailer->send($message);

			$this->logger->info('Test email sent successfully to ' . $recipient, ['app' => $this->appId]);

			return true;
		} catch (\Exception $e) {
			$this->logger->error('Failed to send test email: ' . $e->getMessage(), [
				'app' => $this->appId,
				'recipient' => $recipient,
				'exception' => $e,
			]);

			return false;
		}
	}

	/**
	 * Get the "from" email address.
	 *
	 * @return string
	 */
	private function getFromAddress(): string
	{
		$fromAddress = $this->config->getSystemValue('mail_from_address', 'nextcloud');
		$fromDomain = $this->config->getSystemValue('mail_domain', 'example.com');

		return $fromAddress . '@' . $fromDomain;
	}

	/**
	 * Email template for authentication code.
	 *
	 * @param string $code 6-digit code
	 * @param string $campName Camp name
	 * @param int $expiresIn Minutes until expiration
	 * @return string HTML email body
	 */
	private function getAuthCodeEmailTemplate(string $code, string $campName, int $expiresIn): string
	{
		return <<<HTML
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<style>
		body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
		.container { max-width: 600px; margin: 0 auto; padding: 20px; }
		.header { background: #0082c9; color: white; padding: 20px; border-radius: 5px 5px 0 0; text-align: center; }
		.content { background: #f9f9f9; padding: 20px; border-radius: 0 0 5px 5px; }
		.code-box { background: white; border: 2px solid #0082c9; padding: 15px; text-align: center; margin: 20px 0; border-radius: 5px; }
		.code { font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #0082c9; }
		.footer { font-size: 12px; color: #999; margin-top: 20px; text-align: center; }
	</style>
</head>
<body>
	<div class="container">
		<div class="header">
			<h1>$this->appName</h1>
		</div>
		<div class="content">
			<p>Hello,</p>
			<p>You requested a verification code to register for <strong>$campName</strong>.</p>
			<p>Your verification code is:</p>
			<div class="code-box">
				<div class="code">$code</div>
			</div>
			<p>This code will expire in <strong>$expiresIn minutes</strong>.</p>
			<p>If you did not request this code, you can safely ignore this email.</p>
			<p>Best regards,<br>The $this->appName Team</p>
		</div>
		<div class="footer">
			<p>&copy; 2026. All rights reserved.</p>
		</div>
	</div>
</body>
</html>
HTML;
	}

	/**
	 * Email template for registration confirmation.
	 *
	 * @param string $campName Camp name
	 * @param int $registrationId Registration ID
	 * @return string HTML email body
	 */
	private function getRegistrationConfirmationTemplate(string $campName, int $registrationId): string
	{
		return <<<HTML
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<style>
		body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
		.container { max-width: 600px; margin: 0 auto; padding: 20px; }
		.header { background: #28a745; color: white; padding: 20px; border-radius: 5px 5px 0 0; text-align: center; }
		.content { background: #f9f9f9; padding: 20px; border-radius: 0 0 5px 5px; }
		.confirm-box { background: white; border: 2px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 5px; }
		.id { font-family: monospace; background: #f0f0f0; padding: 5px; border-radius: 3px; }
		.footer { font-size: 12px; color: #999; margin-top: 20px; text-align: center; }
	</style>
</head>
<body>
	<div class="container">
		<div class="header">
			<h1>Registration Confirmed ✓</h1>
		</div>
		<div class="content">
			<p>Hello,</p>
			<p>Thank you for registering for <strong>$campName</strong>!</p>
			<div class="confirm-box">
				<p><strong>Registration ID:</strong> <span class="id">$registrationId</span></p>
				<p><strong>Status:</strong> Submitted</p>
				<p>We have received your registration. Our coordinators will review it shortly and contact you if we need any additional information.</p>
			</div>
			<p>If you have any questions, please reply to this email.</p>
			<p>Best regards,<br>The $this->appName Team</p>
		</div>
		<div class="footer">
			<p>&copy; 2026. All rights reserved.</p>
		</div>
	</div>
</body>
</html>
HTML;
	}

	/**
	 * Email template for coordinator notification.
	 *
	 * @param string $campName Camp name
	 * @param string $parentEmail Parent's email
	 * @param int $registrationId Registration ID
	 * @return string HTML email body
	 */
	private function getCoordinatorNotificationTemplate(string $campName, string $parentEmail, int $registrationId): string
	{
		return <<<HTML
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<style>
		body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
		.container { max-width: 600px; margin: 0 auto; padding: 20px; }
		.header { background: #0082c9; color: white; padding: 20px; border-radius: 5px 5px 0 0; text-align: center; }
		.content { background: #f9f9f9; padding: 20px; border-radius: 0 0 5px 5px; }
		.notification { background: white; border-left: 4px solid #0082c9; padding: 15px; margin: 20px 0; border-radius: 3px; }
		.button { background: #0082c9; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; display: inline-block; }
		.footer { font-size: 12px; color: #999; margin-top: 20px; text-align: center; }
	</style>
</head>
<body>
	<div class="container">
		<div class="header">
			<h1>New Registration Submitted</h1>
		</div>
		<div class="content">
			<p>Hello Coordinator,</p>
			<p>A new registration has been submitted for <strong>$campName</strong>.</p>
			<div class="notification">
				<p><strong>Registration ID:</strong> $registrationId</p>
				<p><strong>Parent Email:</strong> $parentEmail</p>
				<p><strong>Submitted at:</strong> " . date('Y-m-d H:i:s') . "</p>
			</div>
			<p>Please review the registration and contact the parent if needed.</p>
			<p>Best regards,<br>The $this->appName Team</p>
		</div>
		<div class="footer">
			<p>&copy; 2026. All rights reserved.</p>
		</div>
	</div>
</body>
</html>
HTML;
	}

	/**
	 * Strip HTML tags and decode entities for plain text.
	 *
	 * @param string $html HTML string
	 * @return string Plain text
	 */
	private function stripHtml(string $html): string
	{
		$text = strip_tags($html);
		// Remove extra whitespace
		$text = preg_replace('/\s+/', ' ', $text);
		// Decode HTML entities
		$text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
		return trim($text);
	}
}
