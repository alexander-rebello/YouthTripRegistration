<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getTemplateId()
 * @method void setTemplateId(int $value)
 * @method string getFieldName()
 * @method void setFieldName(string $value)
 * @method string getFieldType()
 * @method void setFieldType(string $value)
 * @method string getLabel()
 * @method void setLabel(string $value)
 * @method string|null getDescription()
 * @method void setDescription(string|null $value)
 * @method int getRequired()
 * @method void setRequired(bool $value)
 * @method int getOrder()
 * @method void setOrder(int $value)
 * @method string|null getValidation()
 * @method void setValidation(string|null $value)
 * @method string|null getOptions()
 * @method void setOptions(string|null $value)
 * @method string|null getVisibilityRule()
 * @method void setVisibilityRule(string|null $value)
 * @method string|null getAccessLevel()
 * @method void setAccessLevel(string|null $value)
 */
class TemplateField extends Entity
{
	protected $templateId;
	protected $fieldName;
	protected $fieldType;
	protected $label;
	protected $description;
	protected $required;
	protected $fieldOrder;
	protected $validation; // JSON-encoded validation rules
	protected $options;    // JSON-encoded select/radio/checkbox options
	protected $visibilityRule; // JSON-encoded conditional visibility
	protected $accessLevel;    // 'public', 'health', 'internal_notes'

	public function __construct()
	{
		$this->addType('templateId', 'integer');
		$this->addType('required', 'boolean');
		$this->addType('fieldOrder', 'integer');
	}

	public function getValidationArray(): array
	{
		return $this->validation ? json_decode($this->validation, true) : [];
	}

	public function setValidationArray(array $rules): void
	{
		$this->setValidation(json_encode($rules));
	}

	public function getOptionsArray(): array
	{
		return $this->options ? json_decode($this->options, true) : [];
	}

	public function setOptionsArray(array $opts): void
	{
		$this->setOptions(json_encode($opts));
	}

	public function getVisibilityRuleArray(): array
	{
		return $this->visibilityRule ? json_decode($this->visibilityRule, true) : [];
	}

	public function setVisibilityRuleArray(array $rule): void
	{
		$this->setVisibilityRule(json_encode($rule));
	}
}
