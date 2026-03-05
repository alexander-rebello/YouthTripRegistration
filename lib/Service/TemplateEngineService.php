<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Service;

use OCA\YouthTripRegistration\Constants;
use OCA\YouthTripRegistration\Db\TemplateField;
use OCA\YouthTripRegistration\Db\TemplateFieldMapper;

class TemplateEngineService
{
	public function __construct(
		private TemplateFieldMapper $fieldMapper,
	) {}

	/**
	 * Field types supported by the template engine.
	 */
	public function getSupportedFieldTypes(): array
	{
		return [
			'text' => ['minLength' => 0, 'maxLength' => 500],
			'textarea' => ['minLength' => 0, 'maxLength' => 5000],
			'email' => ['format' => 'email'],
			'phone' => ['format' => 'phone'],
			'number' => ['min' => null, 'max' => null],
			'date' => [],
			'select' => ['required' => true],
			'multiselect' => [],
			'checkbox' => [],
			'radio' => ['required' => true],
			'file' => ['mimeTypes' => [], 'maxSize' => 10485760],
			'address' => [],
			'emergency_contact' => [],
			'health_block' => [], // Special health-scoped group of fields
			'consent' => ['required' => true],
		];
	}

	/**
	 * Render template fields for frontend as schema.
	 */
	public function renderTemplateSchema(int $templateId): array
	{
		$fields = $this->fieldMapper->findByTemplateId($templateId);

		return [
			'fields' => array_map(function (TemplateField $field) {
				return $this->fieldToSchema($field);
			}, $fields),
		];
	}

	/**
	 * Convert a TemplateField entity to frontend schema format.
	 */
	private function fieldToSchema(TemplateField $field): array
	{
		$schema = [
			'id' => $field->getId(),
			'name' => $field->getFieldName(),
			'type' => $field->getFieldType(),
			'label' => $field->getLabel(),
			'description' => $field->getDescription(),
			'required' => $field->getRequired() === 1,
			'order' => $field->getFieldOrder(),
			'accessLevel' => $field->getAccessLevel() ?? Constants::FIELD_ACCESS_PUBLIC,
		];

		// Add type-specific properties
		if (in_array($field->getFieldType(), ['select', 'radio', 'multiselect', 'checkbox'])) {
			$schema['options'] = $field->getOptionsArray();
		}

		if ($field->getValidation()) {
			$schema['validation'] = $field->getValidationArray();
		}

		if ($field->getVisibilityRule()) {
			$schema['visibilityRule'] = $field->getVisibilityRuleArray();
		}

		return $schema;
	}

	/**
	 * Validate submitted data against template schema.
	 */
	public function validateSubmission(int $templateId, array $data): array
	{
		$fields = $this->fieldMapper->findByTemplateId($templateId);
		$errors = [];

		foreach ($fields as $field) {
			$fieldName = $field->getFieldName();
			$value = $data[$fieldName] ?? null;

			// Check required
			if ($field->getRequired() && (empty($value) && $value !== '0')) {
				$errors[$fieldName] = 'This field is required';
				continue;
			}

			if ($value === null || $value === '') {
				continue;
			}

			// Validate based on field type
			$validationErrors = $this->validateField($field, $value);
			if (!empty($validationErrors)) {
				$errors[$fieldName] = $validationErrors;
			}
		}

		return $errors;
	}

	/**
	 * Validate a single field value against validation rules.
	 */
	private function validateField(TemplateField $field, $value): array
	{
		$errors = [];
		$validation = $field->getValidationArray();
		$type = $field->getFieldType();

		switch ($type) {
			case 'text':
			case 'textarea':
				if (isset($validation['minLength']) && strlen($value) < $validation['minLength']) {
					$errors[] = 'Minimum length is ' . $validation['minLength'];
				}
				if (isset($validation['maxLength']) && strlen($value) > $validation['maxLength']) {
					$errors[] = 'Maximum length is ' . $validation['maxLength'];
				}
				if (isset($validation['regex']) && !preg_match($validation['regex'], $value)) {
					$errors[] = 'Invalid format';
				}
				break;

			case 'email':
				if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
					$errors[] = 'Invalid email address';
				}
				break;

			case 'phone':
				// Basic phone validation: allow digits, spaces, dashes, plus, parentheses
				if (!preg_match('/^[\d\s\-\+\(\)]+$/', $value)) {
					$errors[] = 'Invalid phone number format';
				}
				break;

			case 'number':
				if (!is_numeric($value)) {
					$errors[] = 'Must be a number';
				}
				if (isset($validation['min']) && $value < $validation['min']) {
					$errors[] = 'Minimum value is ' . $validation['min'];
				}
				if (isset($validation['max']) && $value > $validation['max']) {
					$errors[] = 'Maximum value is ' . $validation['max'];
				}
				break;

			case 'date':
				if (!strtotime($value)) {
					$errors[] = 'Invalid date format';
				}
				break;

			case 'select':
			case 'radio':
				$options = $field->getOptionsArray();
				$validValues = array_column($options, 'value');
				if (!in_array($value, $validValues)) {
					$errors[] = 'Invalid selection';
				}
				break;

			case 'multiselect':
			case 'checkbox':
				if (!is_array($value)) {
					$value = [$value];
				}
				$options = $field->getOptionsArray();
				$validValues = array_column($options, 'value');
				foreach ($value as $v) {
					if (!in_array($v, $validValues)) {
						$errors[] = 'Invalid selection: ' . $v;
						break;
					}
				}
				break;

			case 'file':
				// File validation happens at submission time, not here
				break;
		}

		return $errors;
	}
}
