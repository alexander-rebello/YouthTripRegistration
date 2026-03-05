<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 YouthTripRegistration contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\YouthTripRegistration\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000001Date20260305 extends SimpleMigrationStep
{
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
	{
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('ytr_camps')) {
			$table = $schema->createTable('ytr_camps');
			$table->addColumn('id', 'integer', ['autoincrement' => true, 'unsigned' => true]);
			$table->addColumn('name', 'string', ['length' => 200, 'notnull' => true]);
			$table->addColumn('status', 'string', ['length' => 32, 'notnull' => true, 'default' => 'draft']);
			$table->addColumn('template_id', 'integer', ['unsigned' => true, 'notnull' => false]);
			$table->addColumn('capacity', 'integer', ['unsigned' => true, 'notnull' => false]);
			$table->addColumn('starts_at', 'integer', ['notnull' => false]);
			$table->addColumn('ends_at', 'integer', ['notnull' => false]);
			$table->addColumn('share_token', 'string', ['length' => 128, 'notnull' => false]);
			$table->addColumn('group_ids', 'text', ['notnull' => false]);
			$table->addColumn('roles', 'text', ['notnull' => false]);
			$table->addColumn('created_by', 'string', ['length' => 64, 'notnull' => true]);
			$table->addColumn('created_at', 'integer', ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['status'], 'ytr_camps_status_idx');
		}

		if (!$schema->hasTable('ytr_camp_templates')) {
			$table = $schema->createTable('ytr_camp_templates');
			$table->addColumn('id', 'integer', ['autoincrement' => true, 'unsigned' => true]);
			$table->addColumn('name', 'string', ['length' => 200, 'notnull' => true]);
			$table->addColumn('description', 'text', ['notnull' => false]);
			$table->addColumn('created_by', 'string', ['length' => 64, 'notnull' => true]);
			$table->addColumn('created_at', 'integer', ['notnull' => true]);
			$table->addColumn('version', 'integer', ['notnull' => true, 'default' => 1]);
			$table->setPrimaryKey(['id']);
		}

		if (!$schema->hasTable('ytr_registrations')) {
			$table = $schema->createTable('ytr_registrations');
			$table->addColumn('id', 'integer', ['autoincrement' => true, 'unsigned' => true]);
			$table->addColumn('camp_id', 'integer', ['unsigned' => true, 'notnull' => true]);
			$table->addColumn('parent_email', 'string', ['length' => 320, 'notnull' => true]);
			$table->addColumn('status', 'string', ['length' => 32, 'notnull' => true, 'default' => 'pending']);
			$table->addColumn('form_data', 'text', ['notnull' => false]);
			$table->addColumn('created_at', 'integer', ['notnull' => true]);
			$table->addColumn('submitted_at', 'integer', ['notnull' => false]);
			$table->addColumn('consent_version', 'integer', ['notnull' => false]);
			$table->addColumn('consent_timestamp', 'integer', ['notnull' => false]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['camp_id'], 'ytr_registrations_camp_idx');
			$table->addIndex(['parent_email'], 'ytr_registrations_email_idx');
		}

		if (!$schema->hasTable('ytr_parent_session_codes')) {
			$table = $schema->createTable('ytr_parent_session_codes');
			$table->addColumn('id', 'integer', ['autoincrement' => true, 'unsigned' => true]);
			$table->addColumn('camp_id', 'integer', ['unsigned' => true, 'notnull' => true]);
			$table->addColumn('email', 'string', ['length' => 320, 'notnull' => true]);
			$table->addColumn('code_hash', 'string', ['length' => 128, 'notnull' => true]);
			$table->addColumn('attempt_count', 'smallint', ['unsigned' => true, 'default' => 0, 'notnull' => true]);
			$table->addColumn('expires_at', 'integer', ['notnull' => true]);
			$table->addColumn('created_at', 'integer', ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['camp_id', 'email'], 'ytr_parent_session_codes_ctx_idx');
			$table->addIndex(['expires_at'], 'ytr_parent_session_codes_exp_idx');
		}

		if (!$schema->hasTable('ytr_template_fields')) {
			$table = $schema->createTable('ytr_template_fields');
			$table->addColumn('id', 'integer', ['autoincrement' => true, 'unsigned' => true]);
			$table->addColumn('template_id', 'integer', ['unsigned' => true, 'notnull' => true]);
			$table->addColumn('field_name', 'string', ['length' => 128, 'notnull' => true]);
			$table->addColumn('field_type', 'string', ['length' => 32, 'notnull' => true]);
			$table->addColumn('label', 'string', ['length' => 255, 'notnull' => true]);
			$table->addColumn('description', 'text', ['notnull' => false]);
			$table->addColumn('required', 'boolean', ['default' => false, 'notnull' => true]);
			$table->addColumn('field_order', 'integer', ['unsigned' => true, 'default' => 0, 'notnull' => true]);
			$table->addColumn('validation', 'text', ['notnull' => false]); // JSON: minLength, maxLength, regex, etc.
			$table->addColumn('options', 'text', ['notnull' => false]); // JSON: for select/radio/multiselect/checkbox
			$table->addColumn('visibility_rule', 'text', ['notnull' => false]); // JSON: conditional display logic
			$table->addColumn('access_level', 'string', ['length' => 32, 'default' => 'public', 'notnull' => true]); // public, health, internal_notes
			$table->addColumn('created_at', 'integer', ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['template_id', 'field_order'], 'ytr_template_fields_template_idx');
		}

		if (!$schema->hasTable('ytr_payment_statuses')) {
			$table = $schema->createTable('ytr_payment_statuses');
			$table->addColumn('id', 'integer', ['autoincrement' => true, 'unsigned' => true]);
			$table->addColumn('camp_id', 'integer', ['unsigned' => true, 'notnull' => true]);
			$table->addColumn('registration_id', 'integer', ['unsigned' => true, 'notnull' => true]);
			$table->addColumn('status', 'string', ['length' => 32, 'notnull' => true, 'default' => 'unpaid']); // paid, partial, unpaid, waived
			$table->addColumn('amount_paid', 'float', ['notnull' => false]);
			$table->addColumn('amount_due', 'float', ['notnull' => false]);
			$table->addColumn('notes', 'text', ['notnull' => false]);
			$table->addColumn('updated_by', 'string', ['length' => 64, 'notnull' => true]);
			$table->addColumn('updated_at', 'integer', ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['camp_id'], 'ytr_payment_statuses_camp_idx');
			$table->addIndex(['registration_id'], 'ytr_payment_statuses_reg_idx');
			$table->addIndex(['status'], 'ytr_payment_statuses_status_idx');
		}

		if (!$schema->hasTable('ytr_audit_logs')) {
			$table = $schema->createTable('ytr_audit_logs');
			$table->addColumn('id', 'integer', ['autoincrement' => true, 'unsigned' => true]);
			$table->addColumn('user_id', 'string', ['length' => 64, 'notnull' => true]);
			$table->addColumn('camp_id', 'integer', ['unsigned' => true, 'notnull' => false]);
			$table->addColumn('registration_id', 'integer', ['unsigned' => true, 'notnull' => false]);
			$table->addColumn('action', 'string', ['length' => 64, 'notnull' => true]); // view_health, export_csv, update_payment, etc.
			$table->addColumn('details', 'text', ['notnull' => false]); // JSON-encoded extra context
			$table->addColumn('client_ip', 'string', ['length' => 45, 'notnull' => false]); // IPv6 length
			$table->addColumn('created_at', 'integer', ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['user_id', 'created_at'], 'ytr_audit_logs_user_idx');
			$table->addIndex(['camp_id'], 'ytr_audit_logs_camp_idx');
			$table->addIndex(['registration_id'], 'ytr_audit_logs_reg_idx');
			$table->addIndex(['action'], 'ytr_audit_logs_action_idx');
		}

		return $schema;
	}
}
