<?php

declare(strict_types=1);

define('ABSPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('ARRAY_A', 'ARRAY_A');

final class WP_REST_Server {
	const READABLE = 'GET';
	const CREATABLE = 'POST';
}

final class WP_REST_Response {
	public function __construct($data, $status = 200) {}
}

final class WP_REST_Request {}

final class WP_Error {
	public function __construct($code = '', $message = '', $data = null) {}
}

final class MC_Alert_Test_Role {
	public $name;

	public function __construct($name) {
		$this->name = $name;
	}

	public function has_cap($capability) {
		return true;
	}

	public function add_cap($capability) {
		return true;
	}
}

final class MC_Alert_Test_Wpdb {
	public $insert_calls = array();
	public $throw_on_insert = false;
	public $throw_on_get_row = false;
	public $application_row = null;
	public $bank_document_row = null;

	public function prepare($query, ...$args) {
		foreach ($args as $arg) {
			$placeholder = false !== strpos($query, '%s') ? '%s' : '%d';
			$replacement = '%d' === $placeholder ? (string) (int) $arg : "'" . (string) $arg . "'";
			$query = preg_replace('/' . preg_quote($placeholder, '/') . '/', $replacement, $query, 1);
		}

		return $query;
	}

	public function get_var($query) {
		if (
			false !== strpos((string) $query, 'SHOW TABLES LIKE')
			&& false !== strpos((string) $query, 'mc_admission_communications')
		) {
			return 'mc_admission_communications';
		}

		return null;
	}

	public function get_row($query, $output = null) {
		if ($this->throw_on_get_row) {
			throw new RuntimeException('Offline authoritative identity failure.');
		}
		if (
			false !== strpos((string) $query, 'mc_admission_documents')
			&& false !== strpos((string) $query, 'bankTransactionConfirmation')
		) {
			return $this->bank_document_row;
		}
		if (false !== strpos((string) $query, 'mc_admission_applications')) {
			return $this->application_row;
		}

		return null;
	}

	public function query($query) {
		return 1;
	}

	public function insert($table, $data, $format = null) {
		if ($this->throw_on_insert) {
			throw new RuntimeException('Offline audit write failure.');
		}

		$this->insert_calls[] = array('table' => $table, 'data' => $data);
		return 1;
	}
}

$GLOBALS['wpdb'] = new MC_Alert_Test_Wpdb();
$GLOBALS['mc_alert_roles'] = array();
$GLOBALS['mc_alert_mail_calls'] = array();
$GLOBALS['mc_alert_mail_failures'] = array();
$GLOBALS['mc_alert_mail_exceptions'] = array();
$GLOBALS['mc_alert_uuid'] = 0;
$GLOBALS['mc_alert_users'] = array(
	(object) array(
		'ID' => 1,
		'display_name' => 'President Account',
		'user_email' => 'PRESIDENT@mesoyios.ac.cy',
		'roles' => array('administrator'),
	),
	(object) array(
		'ID' => 2,
		'user_login' => 'external-agent',
		'display_name' => 'Agent Actor',
		'user_email' => 'actor@example.test',
		'roles' => array('mc_agent'),
	),
	(object) array(
		'ID' => 3,
		'display_name' => 'Immigration Officer',
		'user_email' => 'immigration@example.test',
		'roles' => array('immigration-officer'),
	),
	(object) array(
		'ID' => 4,
		'display_name' => 'Administrator',
		'user_email' => 'admin@example.test',
		'roles' => array('administrator'),
	),
	(object) array(
		'ID' => 5,
		'display_name' => 'Finance Officer',
		'user_email' => 'finance@example.test',
		'roles' => array('finance-officer'),
	),
	(object) array(
		'ID' => 6,
		'display_name' => 'Admissions Officer',
		'user_email' => 'admissions@example.test',
		'roles' => array('admissions-officer'),
	),
	(object) array(
		'ID' => 7,
		'display_name' => 'Migration Officer',
		'user_email' => 'migration@example.test',
		'roles' => array('migration-officer'),
	),
	(object) array(
		'ID' => 8,
		'display_name' => 'Registrar',
		'user_email' => 'registrar@example.test',
		'roles' => array('registrar'),
	),
);

function __($text, $domain = null) {
	return $text;
}

function get_role($slug) {
	return $GLOBALS['mc_alert_roles'][$slug] ?? null;
}

function add_role($slug, $label, $capabilities = array()) {
	$role = new MC_Alert_Test_Role($label);
	$GLOBALS['mc_alert_roles'][$slug] = $role;
	return $role;
}

function get_option($key, $fallback = false) {
	$versions = array(
		'mc_admissions_notification_activity_schema_version' => '1',
		'mc_admissions_resource_index_version' => '1',
		'mc_admissions_schema_version' => '0.2.14',
		'mc_admissions_migration_case_schema_version' => '0.2.64',
		'mc_admissions_offer_detail_schema_version' => '0.2.38',
		'mc_admissions_case_detail_schema_version' => '0.2.45',
		'mc_admissions_document_assessment_schema_version' => '1',
	);

	return array_key_exists($key, $versions) ? $versions[$key] : $fallback;
}

function update_option($key, $value, $autoload = null) {
	return true;
}

function add_filter(...$args) {
	return true;
}

function add_action(...$args) {
	return true;
}

function register_activation_hook(...$args) {
	return true;
}

function sanitize_email($email) {
	return trim((string) $email);
}

function is_email($email) {
	return false !== filter_var((string) $email, FILTER_VALIDATE_EMAIL);
}

function sanitize_key($key) {
	return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
}

function sanitize_text_field($value) {
	return trim(strip_tags((string) $value));
}

function sanitize_file_name($value) {
	return preg_replace('/[^A-Za-z0-9._-]/', '-', basename((string) $value));
}

function trailingslashit($value) {
	return rtrim((string) $value, '/\\') . DIRECTORY_SEPARATOR;
}

function get_temp_dir() {
	return sys_get_temp_dir();
}

function wp_unique_filename($directory, $file_name) {
	return 'mc-alert-' . $GLOBALS['mc_alert_uuid'] . '-' . (string) $file_name;
}

function wp_strip_all_tags($value, $remove_breaks = false) {
	return strip_tags((string) $value);
}

function esc_html($value) {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function get_users($args = array()) {
	$roles = isset($args['role__in']) ? (array) $args['role__in'] : array();

	return array_values(
		array_filter(
			$GLOBALS['mc_alert_users'],
			function ($user) use ($roles) {
				return count(array_intersect($roles, (array) $user->roles)) > 0;
			}
		)
	);
}

function get_userdata($user_id) {
	foreach ($GLOBALS['mc_alert_users'] as $user) {
		if ((int) $user->ID === (int) $user_id) {
			return $user;
		}
	}

	return false;
}

function wp_generate_uuid4() {
	$GLOBALS['mc_alert_uuid']++;
	return 'offline-alert-' . $GLOBALS['mc_alert_uuid'];
}

function current_time($type, $gmt = false) {
	return '2026-07-30 10:00:00';
}

function wp_mail($to, $subject, $message, $headers = array(), $attachments = array()) {
	$email = strtolower((string) reset($to));
	$GLOBALS['mc_alert_mail_calls'][] = array(
		'to' => $to,
		'email' => $email,
		'subject' => $subject,
		'message' => $message,
		'headers' => $headers,
		'attachments' => $attachments,
	);

	if (in_array($email, $GLOBALS['mc_alert_mail_exceptions'], true)) {
		throw new RuntimeException('Offline transport exception.');
	}

	return !in_array($email, $GLOBALS['mc_alert_mail_failures'], true);
}

require dirname(__DIR__) . '/mc-admissions-wordpress-backend.php';

function alert_assert_same($expected, $actual, $message) {
	if ($expected !== $actual) {
		throw new RuntimeException(
			$message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . '.'
		);
	}
}

function alert_assert_contains($needle, $haystack, $message) {
	if (false === strpos((string) $haystack, (string) $needle)) {
		throw new RuntimeException($message . ' Missing ' . var_export($needle, true) . '.');
	}
}

function alert_assert_not_contains($needle, $haystack, $message) {
	if (false !== strpos((string) $haystack, (string) $needle)) {
		throw new RuntimeException($message . ' Unexpected ' . var_export($needle, true) . '.');
	}
}

function alert_reset_side_effects() {
	$GLOBALS['mc_alert_mail_calls'] = array();
	$GLOBALS['mc_alert_mail_failures'] = array();
	$GLOBALS['mc_alert_mail_exceptions'] = array();
	$GLOBALS['wpdb']->insert_calls = array();
	$GLOBALS['wpdb']->throw_on_insert = false;
	$GLOBALS['wpdb']->throw_on_get_row = false;
	$GLOBALS['wpdb']->application_row = null;
	$GLOBALS['wpdb']->bank_document_row = null;
}

function alert_mail_addresses() {
	return array_column($GLOBALS['mc_alert_mail_calls'], 'email');
}

function alert_method_source($reflection, $method_name) {
	$method = $reflection->getMethod($method_name);
	$lines = file($method->getFileName());
	return implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
}

function alert_assert_throws_with_message($callback, $expected_message, $message) {
	try {
		$callback();
	} catch (Throwable $error) {
		alert_assert_contains($expected_message, $error->getMessage(), $message);
		return;
	}

	throw new RuntimeException($message . ' Expected an exception.');
}

$plugin = mc_admissions_wordpress_backend();
$reflection = new ReflectionClass($plugin);
$review_gate = $reflection->getMethod('should_send_review_submission_alert');
$review_gate->setAccessible(true);
$gate = $reflection->getMethod('should_send_post_submission_agent_document_alert');
$gate->setAccessible(true);
$infer_test_data = $reflection->getMethod('infer_application_test_data');
$infer_test_data->setAccessible(true);
$resolve_test_data = $reflection->getMethod('resolve_application_test_data');
$resolve_test_data->setAccessible(true);
$payload_method = $reflection->getMethod('application_activity_alert_payload');
$payload_method->setAccessible(true);
$authorize_external_email = $reflection->getMethod('authorize_external_agent_email_payload');
$authorize_external_email->setAccessible(true);
$bank_confirmation_ready = $reflection->getMethod('bank_transaction_confirmation_ready');
$bank_confirmation_ready->setAccessible(true);
$send = $reflection->getMethod('send_application_activity_alert');
$send->setAccessible(true);
$workflow_definition = $reflection->getMethod('workflow_stage_notification_definition');
$workflow_definition->setAccessible(true);
$workflow_role_payload = $reflection->getMethod('workflow_role_notification_payload');
$workflow_role_payload->setAccessible(true);
$workflow_consultant_payload = $reflection->getMethod('workflow_stage_consultant_notification_payload');
$workflow_consultant_payload->setAccessible(true);
$workflow_note_targets = $reflection->getMethod('workflow_note_notification_targets');
$workflow_note_targets->setAccessible(true);
$send_role_notification = $reflection->getMethod('send_application_role_notification');
$send_role_notification->setAccessible(true);
$send_workflow_notifications = $reflection->getMethod('send_workflow_notifications');
$send_workflow_notifications->setAccessible(true);
$send_generated_letter = $reflection->getMethod('send_generated_admission_letter_email');
$send_generated_letter->setAccessible(true);

$application = array(
	'id' => 'application-1',
	'referenceCode' => 'MC-10000001',
	'fullName' => 'Offline Applicant',
	'wordpressUserId' => 2,
	'wordpressUsername' => 'external-agent',
	'wordpressEmail' => 'actor@example.test',
	'agencyName' => 'Offline Agency',
	'consultantName' => 'Offline Consultant',
	'consultantEmail' => 'actor@example.test',
	'consultantPhone' => '+357 25000000',
	'email' => 'student@example.test',
	'programmeCode' => 'business-administration',
	'status' => 'review-pending',
	'isTestData' => 0,
);
$agent = array(
	'id' => 2,
	'name' => 'Agent Actor',
	'email' => 'actor@example.test',
	'roles' => array('mc_agent'),
);
$dual_role_internal = array(
	'id' => 7,
	'name' => 'Dual Role Internal',
	'email' => 'dual-role@example.test',
	'roles' => array('mc_agent', 'admissions-officer'),
);
$internal_user = array(
	'id' => 4,
	'name' => 'Administrator',
	'email' => 'admin@example.test',
	'roles' => array('administrator'),
);

$preparation_application = array_merge($application, array('status' => 'profile-preparation'));
alert_assert_same(true, $review_gate->invoke($plugin, $application, $agent, true), 'An authoritative agent submission in review must alert.');
alert_assert_same(false, $review_gate->invoke($plugin, $application, $internal_user, true), 'An internal submission must not masquerade as an incoming agent application.');
alert_assert_same(false, $review_gate->invoke($plugin, $application, $dual_role_internal, true), 'A dual-role internal submission must not masquerade as an incoming agent application.');
alert_assert_same(false, $review_gate->invoke($plugin, array_merge($application, array('status' => 'profile-preparation')), $agent, true), 'A preparation-stage application must not emit a submission alert.');
alert_assert_same(false, $review_gate->invoke($plugin, array_merge($application, array('isTestData' => 1)), $agent, true), 'A test application submission must remain silent.');
alert_assert_same(false, $review_gate->invoke($plugin, $application, $agent, false), 'A normal edit must not emit a submission alert.');

alert_reset_side_effects();
$draft_activity_result = $send->invoke($plugin, $preparation_application, $agent, 'new-application-submitted');
alert_assert_same(true, $draft_activity_result['skipped'], 'The delivery layer itself must refuse internal alerts for preparation drafts.');
alert_assert_same(array(), $GLOBALS['mc_alert_mail_calls'], 'A preparation draft must never reach wp_mail through the activity-alert layer.');
alert_assert_same(array(), $GLOBALS['wpdb']->insert_calls, 'A suppressed preparation alert must not create delivery-audit noise.');

$review_email_params = array(
	'to' => array(),
	'roles' => array('admissions-officer', 'administrator'),
	'subject' => 'Caller-supplied review subject',
	'message' => 'Caller-supplied review message',
	'notificationKind' => 'review-submission',
	'application' => array('id' => $application['id']),
	'attachments' => array(),
);
foreach (array('profile-preparation', 'Draft', 'Application in progress', 'future-unknown-status') as $private_status) {
	$GLOBALS['wpdb']->application_row = array_merge($application, array('status' => $private_status));
	alert_assert_throws_with_message(
		function () use ($authorize_external_email, $plugin, $review_email_params, $agent) {
			$authorize_external_email->invoke($plugin, $review_email_params, $agent);
		},
		'Draft, inactive, or unknown-status applications cannot send email.',
		$private_status . ' must fail closed before an external email can resolve recipients.'
	);
}

$missing_application_params = $review_email_params;
$missing_application_params['application'] = array();
alert_assert_throws_with_message(
	function () use ($authorize_external_email, $plugin, $missing_application_params, $agent) {
		$authorize_external_email->invoke($plugin, $missing_application_params, $agent);
	},
	'An application is required',
	'External email delivery must always be tied to an application id.'
);

$GLOBALS['wpdb']->application_row = array_merge($application, array('wordpressUserId' => 99));
alert_assert_throws_with_message(
	function () use ($authorize_external_email, $plugin, $review_email_params, $agent) {
		$authorize_external_email->invoke($plugin, $review_email_params, $agent);
	},
	'not allowed to access',
	'An external agent must not send mail for another owner\'s application.'
);

$GLOBALS['wpdb']->application_row = array_merge($application, array('isTestData' => 1));
alert_assert_throws_with_message(
	function () use ($authorize_external_email, $plugin, $review_email_params, $agent) {
		$authorize_external_email->invoke($plugin, $review_email_params, $agent);
	},
	'not allowed for this application',
	'Test applications must remain silent at the generic email boundary.'
);

$GLOBALS['wpdb']->application_row = $application;
foreach (
	array(
		array('to', array(array('email' => 'arbitrary@example.test'))),
		array('attachments', array(array('fileName' => 'arbitrary.pdf'))),
	) as $forbidden_payload
) {
	$params = $review_email_params;
	$params[$forbidden_payload[0]] = $forbidden_payload[1];
	alert_assert_throws_with_message(
		function () use ($authorize_external_email, $plugin, $params, $agent) {
			$authorize_external_email->invoke($plugin, $params, $agent);
		},
		'cannot choose direct email recipients or attachments',
		'Ordinary external agents must not turn the authenticated route into a direct mail relay.'
	);
}

$wrong_role_params = $review_email_params;
$wrong_role_params['roles'] = array('finance-officer');
alert_assert_throws_with_message(
	function () use ($authorize_external_email, $plugin, $wrong_role_params, $agent) {
		$authorize_external_email->invoke($plugin, $wrong_role_params, $agent);
	},
	'Review-submission email is allowed only',
	'Review submission must not accept caller-selected internal role sets.'
);

$authorized_review_payload = $authorize_external_email->invoke(
	$plugin,
	$review_email_params,
	$agent
);
alert_assert_same(
	array('administrator', 'admissions-officer', 'immigration-officer'),
	$authorized_review_payload['roles'],
	'An authorized direct-store submission must be expanded to the server-owned internal recipient policy.'
);
alert_assert_same('president@mesoyios.ac.cy', $authorized_review_payload['to'][0]['email'], 'The server-owned submission payload must include the President.');
alert_assert_same($application['referenceCode'], $authorized_review_payload['application']['referenceCode'], 'Email application context must come from the authoritative record.');
alert_assert_same(false, 'Caller-supplied review subject' === $authorized_review_payload['subject'], 'An external caller must not control the submitted-application subject.');

$bank_email_params = array(
	'to' => array(),
	'roles' => array('finance-officer', 'admissions-officer'),
	'subject' => 'Caller-supplied bank subject',
	'message' => 'Caller-supplied bank message',
	'notificationKind' => 'agent-bank-confirmation-upload',
	'application' => array('id' => $application['id']),
	'attachments' => array(),
);
$GLOBALS['wpdb']->bank_document_row = null;
alert_assert_throws_with_message(
	function () use ($authorize_external_email, $plugin, $bank_email_params, $agent) {
		$authorize_external_email->invoke($plugin, $bank_email_params, $agent);
	},
	'Upload the bank Transaction Confirmation PDF',
	'The bank alert must require authoritative uploaded evidence.'
);
$GLOBALS['wpdb']->bank_document_row = array(
	'type' => 'bankTransactionConfirmation',
	'isReady' => 1,
	'storageItemId' => 'bank-document-item',
	'uploadedUrl' => null,
	'originalName' => 'transaction-confirmation.pdf',
	'mimeType' => 'application/pdf',
);
alert_assert_same(true, $bank_confirmation_ready->invoke($plugin, array($GLOBALS['wpdb']->bank_document_row)), 'The valid bank fixture must satisfy the production evidence predicate.');
$authorized_bank_payload = $authorize_external_email->invoke(
	$plugin,
	$bank_email_params,
	$agent
);
alert_assert_same(
	array('administrator', 'admissions-officer', 'immigration-officer', 'finance-officer'),
	$authorized_bank_payload['roles'],
	'An authorized bank upload must use the complete server-owned role policy.'
);
alert_assert_same('president@mesoyios.ac.cy', $authorized_bank_payload['to'][0]['email'], 'The authorized bank alert must include the President.');

$dpt_user = array(
	'id' => 2,
	'username' => 'mc-admissions-dpt',
	'name' => 'MC-ADMISSIONS-DPT',
	'email' => 'actor@example.test',
	'roles' => array('mc_agent'),
);
$GLOBALS['wpdb']->application_row = array_merge(
	$application,
	array(
		'status' => 'acceptance-issued',
		'programmeCode' => 'foundation-advancement-business-administration',
	)
);
$dpt_generated_payload = array(
	'to' => array(array('email' => 'migration@mesoyios.ac.cy')),
	'roles' => array(),
	'subject' => 'Foundation Advancement acceptance letter',
	'message' => 'Attached.',
	'application' => array('id' => $application['id']),
	'attachments' => array(array('fileName' => 'acceptance-letter.pdf')),
);
$authorized_dpt_payload = $authorize_external_email->invoke(
	$plugin,
	$dpt_generated_payload,
	$dpt_user
);
alert_assert_same($dpt_generated_payload['to'], $authorized_dpt_payload['to'], 'The exact DPT account must retain its active Foundation generated-letter recipients.');
alert_assert_same($dpt_generated_payload['attachments'], $authorized_dpt_payload['attachments'], 'The exact DPT account must retain its active Foundation generated-letter attachment.');
alert_reset_side_effects();

alert_assert_same(true, $gate->invoke($plugin, $application, $agent), 'An agent upload after submission must alert.');
foreach (array('profile-preparation', 'Application in progress', 'Draft') as $preparation_status) {
	$preparation = array_merge($application, array('status' => $preparation_status));
	alert_assert_same(false, $gate->invoke($plugin, $preparation, $agent), $preparation_status . ' uploads must remain silent.');
}
alert_assert_same(false, $gate->invoke($plugin, $application, $internal_user), 'Internal staff uploads must not use the agent-update alert.');
alert_assert_same(false, $gate->invoke($plugin, $application, $dual_role_internal), 'Dual-role internal uploads must not use the agent-update alert.');
alert_assert_same(
	false,
	$gate->invoke($plugin, array_merge($application, array('isTestData' => 1)), $agent),
	'Test application uploads must remain silent.'
);

$live_draft = array(
	'fullName' => 'Live Applicant',
	'passportNumber' => 'P123456',
	'email' => 'applicant@college.invalid-real-domain.com',
	'agencyName' => 'Live Agency',
	'consultantName' => 'Live Consultant',
	'consultantEmail' => 'consultant@mesoyios.ac.cy',
);
$live_user = array(
	'id' => 22,
	'username' => 'live-agent',
	'name' => 'Live Agent',
	'email' => 'live-agent@mesoyios.ac.cy',
	'roles' => array('mc_agent'),
);
$live_admin = array(
	'id' => 23,
	'username' => 'live-administrator',
	'name' => 'Live Administrator',
	'email' => 'administrator@mesoyios.ac.cy',
	'roles' => array('administrator'),
);
alert_assert_same(false, $infer_test_data->invoke($plugin, $live_draft, $live_user), 'Ordinary live data must not be classified as test data.');
foreach (
	array(
		array('fullName', 'MOBILE TEST Applicant'),
		array('passportNumber', 'UAT-12345'),
		array('email', 'student@local.invalid'),
	) as $marker
) {
	$marked_draft = array_merge($live_draft, array($marker[0] => $marker[1]));
	alert_assert_same(true, $infer_test_data->invoke($plugin, $marked_draft, $live_user), $marker[1] . ' must be inferred as test data server-side.');
}
alert_assert_same(false, $resolve_test_data->invoke($plugin, $live_draft, $live_user, true, false), 'An agent must not suppress mandatory alerts with a client test-data flag.');
alert_assert_same(true, $resolve_test_data->invoke($plugin, $live_draft, $live_admin, true, false), 'An administrator may explicitly classify controlled harness data.');
alert_assert_same(true, $resolve_test_data->invoke($plugin, $live_draft, $live_user, false, true), 'An existing test record must remain test data.');
alert_assert_same(
	true,
	$resolve_test_data->invoke($plugin, array_merge($live_draft, array('fullName' => 'Smoke Applicant')), $live_user, false, false),
	'A false client flag must not override server-side test markers.'
);

$submission_payload = $payload_method->invoke($plugin, $application, $agent, 'new-application-submitted');
alert_assert_same(
	array('administrator', 'admissions-officer', 'immigration-officer'),
	$submission_payload['roles'],
	'Submission alerts must target exactly the baseline internal roles.'
);
alert_assert_same('president@mesoyios.ac.cy', $submission_payload['to'][0]['email'], 'The President recipient must be explicit.');

$bank_payload = $payload_method->invoke(
	$plugin,
	$application,
	$agent,
	'agent-document-uploaded',
	'bankTransactionConfirmation',
	'transaction.pdf'
);
alert_assert_same(
	array('administrator', 'admissions-officer', 'immigration-officer', 'finance-officer'),
	$bank_payload['roles'],
	'Bank confirmation alerts must add Finance to the same delivery.'
);

alert_reset_side_effects();
$submission_result = $send->invoke($plugin, $application, $agent, 'new-application-submitted');
$submission_addresses = alert_mail_addresses();
alert_assert_same(true, $submission_result['ok'], 'A fully delivered submission alert must succeed.');
alert_assert_same(4, count($submission_addresses), 'President plus matching role accounts must receive one message each.');
alert_assert_same(1, count(array_keys($submission_addresses, 'president@mesoyios.ac.cy', true)), 'President direct and administrator matches must deduplicate.');
alert_assert_same(false, in_array('actor@example.test', $submission_addresses, true), 'An external agent must not become an internal role recipient.');
alert_assert_same(1, count(array_keys($submission_addresses, 'admissions@example.test', true)), 'The Admissions Officer role must receive one deduplicated message.');
alert_assert_same(2, count($GLOBALS['wpdb']->insert_calls), 'Delivery must write one communication and one activity audit.');
alert_assert_contains(
	'Email delivery: sent to 4 recipient(s).',
	$GLOBALS['wpdb']->insert_calls[0]['data']['detail'],
	'The communication audit must record successful delivery.'
);

alert_reset_side_effects();
$document_result = $send->invoke(
	$plugin,
	$application,
	$agent,
	'agent-document-uploaded',
	'passport',
	'passport.pdf'
);
alert_assert_same(true, $document_result['ok'], 'A post-submission agent document alert must deliver.');
alert_assert_same(false, in_array('finance@example.test', alert_mail_addresses(), true), 'Non-bank document alerts must not add Finance.');

alert_reset_side_effects();
$bank_result = $send->invoke(
	$plugin,
	$application,
	$agent,
	'agent-document-uploaded',
	'bankTransactionConfirmation',
	'transaction.pdf'
);
alert_assert_same(true, $bank_result['ok'], 'The combined bank confirmation alert must deliver.');
alert_assert_same(5, count(alert_mail_addresses()), 'The bank alert must add one deduplicated Finance recipient.');
alert_assert_same(1, count(array_keys(alert_mail_addresses(), 'finance@example.test', true)), 'Finance must receive one message, not a second alert.');

$workflow_matrix = array(
	'review-pending' => array('admissions-officer', 'administrator'),
	'offer-issued' => array('admissions-officer', 'finance-officer'),
	'prepayment-pending' => array('finance-officer', 'admissions-officer'),
	'acceptance-issued' => array('migration-officer', 'admissions-officer'),
	'migration-documents' => array('migration-officer'),
	'entry-permit-processing' => array('migration-officer'),
	'arrival-immigration' => array('immigration-officer', 'registrar'),
	'enrollment-complete' => array('registrar'),
	'rejected' => array('admissions-officer', 'administrator'),
);
foreach ($workflow_matrix as $workflow_status => $expected_roles) {
	$definition = $workflow_definition->invoke($plugin, $workflow_status);
	alert_assert_same($expected_roles, $definition['roles'], $workflow_status . ' must preserve the direct-Prisma role handoff matrix.');
}
alert_assert_same(null, $workflow_definition->invoke($plugin, 'profile-preparation'), 'Preparation has no workflow-stage handoff.');
alert_assert_same(null, $workflow_definition->invoke($plugin, 'trashed'), 'Trash has no workflow-stage handoff.');

$review_role_payload = $workflow_role_payload->invoke(
	$plugin,
	$application,
	$internal_user,
	'review-pending',
	'Manual admissions review handoff.'
);
alert_assert_same(array('admissions-officer'), $review_role_payload['roles'], 'The actor role must be excluded from a workflow handoff.');
alert_assert_contains('Workflow handoff: Pending assessment', $review_role_payload['subject'], 'The workflow subject must use the shared stage label.');
alert_assert_contains('Owner: Admissions Office.', $review_role_payload['message'], 'The workflow message must name the shared stage owner.');

$finance_user = array(
	'id' => 5,
	'name' => 'Finance Officer',
	'email' => 'finance@example.test',
	'roles' => array('finance-officer'),
);
$offer_role_payload = $workflow_role_payload->invoke(
	$plugin,
	$application,
	$finance_user,
	'offer-issued',
	null
);
alert_assert_same(array('admissions-officer'), $offer_role_payload['roles'], 'Finance must not receive its own role handoff.');
alert_assert_same(null, $workflow_consultant_payload->invoke($plugin, $application, 'review-pending'), 'Review entry has no separate consultant stage email.');
foreach (array('offer-issued', 'acceptance-issued', 'rejected') as $consultant_status) {
	alert_assert_same(
		false,
		null === $workflow_consultant_payload->invoke($plugin, $application, $consultant_status),
		$consultant_status . ' must retain the originating-consultant stage notification.'
	);
}
alert_assert_same(
	array('roles' => array('finance-officer', 'admissions-officer'), 'notifyAgent' => true),
	$workflow_note_targets->invoke($plugin, 'prepayment-pending'),
	'Prepayment workflow notes must preserve agent and internal-role routing.'
);
alert_assert_same(
	false,
	$workflow_note_targets->invoke($plugin, 'arrival-immigration')['notifyAgent'],
	'Arrival workflow notes must remain internal.'
);

alert_reset_side_effects();
$role_result = $send_role_notification->invoke(
	$plugin,
	$application,
	$internal_user,
	array_merge($offer_role_payload, array('roles' => array('admissions-officer', 'finance-officer')))
);
alert_assert_same(true, $role_result['ok'], 'A workflow-role handoff must deliver through wp_mail.');
$role_addresses = alert_mail_addresses();
sort($role_addresses);
alert_assert_same(array('admissions@example.test', 'finance@example.test'), $role_addresses, 'Each resolved role mailbox must receive exactly one email regardless of WordPress user-query order.');
alert_assert_same(2, count($GLOBALS['wpdb']->insert_calls), 'A workflow-role delivery must write communication and activity audits.');

alert_reset_side_effects();
$draft_role_result = $send_role_notification->invoke(
	$plugin,
	$preparation_application,
	$internal_user,
	array_merge($offer_role_payload, array('roles' => array('admissions-officer', 'finance-officer')))
);
alert_assert_same(true, $draft_role_result['skipped'], 'The role-notification layer itself must refuse preparation-draft email.');
alert_assert_same(array(), $GLOBALS['mc_alert_mail_calls'], 'A preparation draft must never reach wp_mail through the role-notification layer.');
alert_assert_same(array(), $GLOBALS['wpdb']->insert_calls, 'A suppressed preparation role email must not create delivery-audit noise.');

alert_reset_side_effects();
$review_results = $send_workflow_notifications->invoke(
	$plugin,
	$application,
	$internal_user,
	true,
	true,
	'review-pending',
	'Manual admissions review handoff.'
);
alert_assert_same(array('roleHandoff', 'consultantNote'), array_keys($review_results), 'Review entry must send one internal handoff and one external workflow-note notification.');
alert_assert_same(array('admissions@example.test', 'actor@example.test'), alert_mail_addresses(), 'Administrator review entry must notify Admissions and the owning agent, not the actor role.');
alert_assert_same(4, count($GLOBALS['wpdb']->insert_calls), 'Both review-entry emails must have separate communication and activity audits.');

alert_reset_side_effects();
$note_only_results = $send_workflow_notifications->invoke(
	$plugin,
	$application,
	$finance_user,
	false,
	true,
	'prepayment-pending',
	'Updated payment follow-up.'
);
alert_assert_same(array('consultantNote', 'roleNote'), array_keys($note_only_results), 'A note-only workflow update must notify the eligible consultant and operational role.');
alert_assert_same(array('actor@example.test', 'admissions@example.test'), alert_mail_addresses(), 'A Finance-authored payment note must exclude Finance and notify the agent plus Admissions.');

alert_reset_side_effects();
$noop_results = $send_workflow_notifications->invoke(
	$plugin,
	$application,
	$internal_user,
	false,
	false,
	'review-pending',
	'No change.'
);
alert_assert_same(array(), $noop_results, 'A stale or no-op workflow command must not dispatch email.');
alert_assert_same(array(), $GLOBALS['mc_alert_mail_calls'], 'A stale or no-op workflow command must never call wp_mail.');
alert_assert_same(array(), $GLOBALS['wpdb']->insert_calls, 'A stale or no-op workflow command must not add email audit rows.');

alert_reset_side_effects();
$test_workflow_results = $send_workflow_notifications->invoke(
	$plugin,
	array_merge($application, array('isTestData' => 1)),
	$internal_user,
	true,
	true,
	'review-pending',
	'Test-only note.'
);
alert_assert_same(array(), $test_workflow_results, 'Test-data workflow changes must remain silent.');
alert_assert_same(array(), $GLOBALS['mc_alert_mail_calls'], 'Test-data workflow changes must never call wp_mail.');
alert_assert_same(array(), $GLOBALS['wpdb']->insert_calls, 'Test-data workflow changes must not add delivery audit noise.');

alert_reset_side_effects();
$GLOBALS['wpdb']->throw_on_get_row = true;
$identity_failure_results = $send_workflow_notifications->invoke(
	$plugin,
	array_merge(
		$application,
		array(
			'wordpressUserId' => 999,
			'wordpressUsername' => 'missing-owner',
			'wordpressEmail' => null,
			'consultantEmail' => null,
		)
	),
	$internal_user,
	true,
	true,
	'review-pending',
	'Identity lookup failure must not undo the workflow.'
);
alert_assert_same(false, $identity_failure_results['consultantNote']['ok'], 'A consultant identity failure must be contained after the workflow save.');
alert_assert_same(true, $identity_failure_results['roleHandoff']['ok'], 'A consultant failure must not prevent the independent internal handoff.');
alert_assert_same(array('admissions@example.test'), alert_mail_addresses(), 'The unaffected internal handoff must still deliver after consultant lookup failure.');

alert_reset_side_effects();
$GLOBALS['mc_alert_mail_failures'] = array('finance@example.test');
$partial_role = $send_role_notification->invoke(
	$plugin,
	$application,
	$internal_user,
	array_merge($offer_role_payload, array('roles' => array('admissions-officer', 'finance-officer')))
);
alert_assert_same(false, $partial_role['ok'], 'A partial workflow-role delivery must report failure without throwing.');
alert_assert_same(1, count($partial_role['sent']), 'Successful workflow-role recipients must remain recorded.');
alert_assert_same(1, count($partial_role['failed']), 'Failed workflow-role recipients must remain recorded.');
alert_assert_contains(
	'Email delivery: partially sent to 1 recipient(s); 1 failed.',
	$GLOBALS['wpdb']->insert_calls[0]['data']['detail'],
	'Partial workflow-role delivery must be recorded in the communication audit.'
);

alert_reset_side_effects();
$skipped = $send->invoke(
	$plugin,
	array_merge($application, array('isTestData' => 1)),
	$agent,
	'new-application-submitted'
);
alert_assert_same(true, $skipped['skipped'], 'Test application alerts must report a safe skip.');
alert_assert_same(array(), $GLOBALS['mc_alert_mail_calls'], 'Test application alerts must never call wp_mail.');
alert_assert_same(array(), $GLOBALS['wpdb']->insert_calls, 'Test application alerts must not create delivery audit noise.');

alert_reset_side_effects();
$GLOBALS['mc_alert_mail_exceptions'] = array('admissions@example.test');
$GLOBALS['mc_alert_mail_failures'] = array('immigration@example.test');
$partial = $send->invoke($plugin, $application, $agent, 'new-application-submitted');
alert_assert_same(false, $partial['ok'], 'Any failed recipient must make the delivery summary partial.');
alert_assert_same(4, count($GLOBALS['mc_alert_mail_calls']), 'A thrown wp_mail call must not stop later recipients.');
alert_assert_same(2, count($partial['sent']), 'Successful recipients must remain recorded after peer failures.');
alert_assert_same(2, count($partial['failed']), 'False and thrown deliveries must both be recorded as failed.');
alert_assert_contains(
	'Email delivery: partially sent to 2 recipient(s); 2 failed.',
	$GLOBALS['wpdb']->insert_calls[0]['data']['detail'],
	'Partial delivery must be captured in the audit communication.'
);

// Official generated documents use a deliberately narrower recipient policy
// than the generic notification endpoint. Exercise the private sender itself so
// recipient resolution, privacy, attachment delivery, and audit warnings are
// covered as runtime behavior rather than source markers alone.
$generated_template_matrix = array(
	'offer-letter' => array(
		'label' => 'Offer letter',
		'addresses' => array('actor@example.test', 'president@mesoyios.ac.cy', 'accounts@mesoyios.ac.cy', 'pambos.ch@mesoyios.ac.cy', 'marina.c@mesoyios.ac.cy', 'migration@mesoyios.ac.cy', 'ngeorgiou@mesoyios.ac.cy'),
	),
	'payment-receipt' => array(
		'label' => 'Payment receipt',
		'addresses' => array('actor@example.test', 'president@mesoyios.ac.cy', 'accounts@mesoyios.ac.cy', 'pambos.ch@mesoyios.ac.cy', 'marina.c@mesoyios.ac.cy', 'migration@mesoyios.ac.cy', 'ngeorgiou@mesoyios.ac.cy'),
	),
	'letter-of-assurance' => array('label' => 'Letter of assurance', 'addresses' => array('actor@example.test', 'president@mesoyios.ac.cy', 'accounts@mesoyios.ac.cy', 'pambos.ch@mesoyios.ac.cy', 'marina.c@mesoyios.ac.cy', 'migration@mesoyios.ac.cy', 'ngeorgiou@mesoyios.ac.cy')),
	'late-arrival-affirmation-letter' => array('label' => 'Late arrival affirmation letter', 'addresses' => array('actor@example.test', 'president@mesoyios.ac.cy', 'accounts@mesoyios.ac.cy', 'pambos.ch@mesoyios.ac.cy', 'marina.c@mesoyios.ac.cy', 'migration@mesoyios.ac.cy', 'ngeorgiou@mesoyios.ac.cy')),
);
foreach ($generated_template_matrix as $template_id => $template_definition) {
	alert_reset_side_effects();
	$generated_result = $send_generated_letter->invoke(
		$plugin,
		$application,
		$internal_user,
		$template_id,
		$template_definition['label'],
		$template_id . '.pdf',
		base64_encode('%PDF-offline-generated-letter')
	);
	alert_assert_same($template_definition['addresses'], alert_mail_addresses(), $template_id . ' must use its exact generated-document recipient policy.');
	alert_assert_same(true, $generated_result['ok'], $template_id . ' must report success when every required recipient accepts the document.');
	foreach ($GLOBALS['mc_alert_mail_calls'] as $mail_call) {
		alert_assert_same(1, count($mail_call['to']), $template_id . ' must send each recipient a separate privacy-preserving message.');
		alert_assert_same(1, count($mail_call['attachments']), $template_id . ' must attach the generated PDF to every separate message.');
	}
}

// Every Acceptance Letter uses the same five-address internal handoff. Exercise
// an ordinary programme and both Foundation Advancement programmes twice so
// generation and regeneration/reissue cannot diverge by programme.
$acceptance_programmes = array(
	'ordinary' => 'business-administration',
	'foundation advancement hotel' => 'foundation-advancement-hotel-casino-resort-management',
	'foundation advancement business' => 'foundation-advancement-business-administration',
);
$acceptance_expected_addresses = array(
	'actor@example.test',
	'president@mesoyios.ac.cy',
	'accounts@mesoyios.ac.cy',
	'pambos.ch@mesoyios.ac.cy',
	'marina.c@mesoyios.ac.cy',
	'migration@mesoyios.ac.cy',
	'ngeorgiou@mesoyios.ac.cy',
);
foreach ($acceptance_programmes as $programme_label => $programme_code) {
	foreach (array('initial issuance', 'reissue') as $issuance_kind) {
		alert_reset_side_effects();
		$acceptance_delivery = $send_generated_letter->invoke(
			$plugin,
			array_merge($application, array('programmeCode' => $programme_code)),
			$internal_user,
			'acceptance-letter',
			'Acceptance letter',
			'foundation-advancement-acceptance.pdf',
			base64_encode('%PDF-offline-generated-letter')
		);
		alert_assert_same(
			$acceptance_expected_addresses,
			alert_mail_addresses(),
			$programme_label . ' ' . $issuance_kind . ' must retain the agency and add exactly the five Acceptance Letter recipients.'
		);
		alert_assert_same(
			7,
			count($acceptance_delivery['sent']),
			$programme_label . ' ' . $issuance_kind . ' must report all six distinct deliveries.'
		);
	}
}

// De-duplicate an uppercase agency collision with the direct President copy,
// and independently remove an uppercase student collision with Accounts.
$acceptance_original_owner_email = $GLOBALS['mc_alert_users'][1]->user_email;
$GLOBALS['mc_alert_users'][1]->user_email = 'PRESIDENT@MESOYIOS.AC.CY';
alert_reset_side_effects();
$acceptance_collisions = $send_generated_letter->invoke(
	$plugin,
	array_merge(
		$application,
		array(
			'programmeCode' => 'business-administration',
			'wordpressEmail' => 'stale@example.test',
			'consultantEmail' => 'stale@example.test',
			'email' => 'ACCOUNTS@MESOYIOS.AC.CY',
		)
	),
	$internal_user,
	'acceptance-letter',
	'Acceptance letter',
	'foundation-advancement-collisions.pdf',
	base64_encode('%PDF-offline-generated-letter')
);
alert_assert_same(
	array(
		'president@mesoyios.ac.cy',
		'pambos.ch@mesoyios.ac.cy',
		'marina.c@mesoyios.ac.cy',
		'migration@mesoyios.ac.cy',
	'ngeorgiou@mesoyios.ac.cy',
	),
	alert_mail_addresses(),
	'Acceptance Letter recipients must de-duplicate agency collisions and exclude student collisions case-insensitively.'
);
alert_assert_same(
	1,
	count(array_keys(alert_mail_addresses(), 'president@mesoyios.ac.cy', true)),
	'The agency and direct President copy must collapse to one delivery.'
);
alert_assert_same(false, in_array('accounts@mesoyios.ac.cy', alert_mail_addresses(), true), 'A student matching Accounts must not receive the generated letter.');
alert_assert_same(5, count($acceptance_collisions['sent']), 'Only the four distinct non-student Acceptance Letter addresses must be reported as sent.');
$GLOBALS['mc_alert_users'][1]->user_email = $acceptance_original_owner_email;

// Recipient de-duplication is case-insensitive. When the owning agency mailbox
// is also Pambos, that address receives one document and Marina receives one.
$original_owner_email = $GLOBALS['mc_alert_users'][1]->user_email;
$GLOBALS['mc_alert_users'][1]->user_email = 'PAMBOS.CH@MESOYIOS.AC.CY';
alert_reset_side_effects();
$deduplicated_letter = $send_generated_letter->invoke(
	$plugin,
	array_merge($application, array('wordpressEmail' => 'stale@example.test', 'consultantEmail' => 'stale@example.test')),
	$internal_user,
	'offer-letter',
	'Offer letter',
	'offer.pdf',
	base64_encode('%PDF-offline-generated-letter')
);
alert_assert_same(
	array('pambos.ch@mesoyios.ac.cy', 'president@mesoyios.ac.cy', 'accounts@mesoyios.ac.cy', 'marina.c@mesoyios.ac.cy', 'migration@mesoyios.ac.cy', 'ngeorgiou@mesoyios.ac.cy'),
	alert_mail_addresses(),
	'Agency/internal duplicate addresses must collapse case-insensitively.'
);
alert_assert_same(6, count($deduplicated_letter['sent']), 'The deduplicated result must describe two distinct recipients.');
$GLOBALS['mc_alert_users'][1]->user_email = $original_owner_email;

// Student privacy wins over internal-copy routing: a configured internal copy
// address that is also the student address must be removed from all recipients.
alert_reset_side_effects();
$student_collision_letter = $send_generated_letter->invoke(
	$plugin,
	array_merge($application, array('email' => 'PAMBOS.CH@MESOYIOS.AC.CY')),
	$internal_user,
	'payment-receipt',
	'Payment receipt',
	'payment-receipt.pdf',
	base64_encode('%PDF-offline-generated-letter')
);
alert_assert_same(
	array('actor@example.test', 'president@mesoyios.ac.cy', 'accounts@mesoyios.ac.cy', 'marina.c@mesoyios.ac.cy', 'migration@mesoyios.ac.cy', 'ngeorgiou@mesoyios.ac.cy'),
	alert_mail_addresses(),
	'The student address must be excluded even when it matches a required internal copy address.'
);
alert_assert_same(false, in_array('pambos.ch@mesoyios.ac.cy', alert_mail_addresses(), true), 'The student must never receive a generated official document.');
alert_assert_same(6, count($student_collision_letter['sent']), 'The non-student agency and internal recipients must still receive the document.');

// A deleted owner account invalidates stale application snapshots. Copied
// templates still reach the two fixed internal recipients; agency-only
// templates skip instead of mailing the stale consultant address.
$missing_owner_application = array_merge(
	$application,
	array(
		'wordpressUserId' => 999,
		'wordpressUsername' => 'deleted-owner',
		'wordpressEmail' => 'stale-owner@example.test',
		'consultantEmail' => 'stale-consultant@example.test',
	)
);
alert_reset_side_effects();
$missing_owner_copied = $send_generated_letter->invoke(
	$plugin,
	$missing_owner_application,
	$internal_user,
	'acceptance-letter',
	'Acceptance letter',
	'acceptance.pdf',
	base64_encode('%PDF-offline-generated-letter')
);
alert_assert_same(
	array(
		'president@mesoyios.ac.cy',
		'accounts@mesoyios.ac.cy',
		'pambos.ch@mesoyios.ac.cy',
		'marina.c@mesoyios.ac.cy',
		'migration@mesoyios.ac.cy',
	'ngeorgiou@mesoyios.ac.cy',
	),
	alert_mail_addresses(),
	'An Acceptance Letter with a deleted owner must go only to its five required internal recipients.'
);
alert_assert_same(false, in_array('stale-consultant@example.test', alert_mail_addresses(), true), 'A deleted owner must invalidate the stale consultant snapshot.');
alert_assert_contains('owning WordPress agency account could not be resolved', $missing_owner_copied['error'], 'The copied-document result must preserve the missing-owner warning.');
alert_assert_contains('warning:', strtolower($GLOBALS['wpdb']->insert_calls[0]['data']['detail']), 'The successful internal-copy audit must retain the missing-owner warning.');

alert_reset_side_effects();
$missing_owner_agency_only = $send_generated_letter->invoke(
	$plugin,
	$missing_owner_application,
	$internal_user,
	'letter-of-assurance',
	'Letter of assurance',
	'assurance.pdf',
	base64_encode('%PDF-offline-generated-letter')
);
alert_assert_same(array('president@mesoyios.ac.cy', 'accounts@mesoyios.ac.cy', 'pambos.ch@mesoyios.ac.cy', 'marina.c@mesoyios.ac.cy', 'migration@mesoyios.ac.cy', 'ngeorgiou@mesoyios.ac.cy'), alert_mail_addresses(), 'Assurance letters must still reach staff when the owner cannot be resolved.');
alert_assert_same(false, $missing_owner_agency_only['skipped'], 'Staff delivery must proceed despite a missing owner.');
alert_assert_contains('owning WordPress agency account could not be resolved', $missing_owner_agency_only['error'], 'The owner warning must remain in the audit.');

// When an internal recipient also fails, retain both the missing-owner warning
// and the transport failure; one must never overwrite the other.
alert_reset_side_effects();
$GLOBALS['mc_alert_mail_failures'] = array('marina.c@mesoyios.ac.cy');
$missing_owner_partial = $send_generated_letter->invoke(
	$plugin,
	$missing_owner_application,
	$internal_user,
	'offer-letter',
	'Offer letter',
	'offer-partial.pdf',
	base64_encode('%PDF-offline-generated-letter')
);
alert_assert_same(5, count($missing_owner_partial['sent']), 'One internal generated-letter copy must remain recorded as sent.');
alert_assert_same(1, count($missing_owner_partial['failed']), 'One rejected internal copy must remain recorded as failed.');
alert_assert_contains('owning WordPress agency account could not be resolved', $missing_owner_partial['error'], 'Partial delivery must preserve the identity warning.');
alert_assert_contains('WordPress did not accept', $missing_owner_partial['error'], 'Partial delivery must also preserve the transport failure.');
alert_assert_contains('Warning:', $GLOBALS['wpdb']->insert_calls[0]['data']['detail'], 'The partial-delivery audit must retain warning text.');

$rest_save_source = alert_method_source($reflection, 'rest_save_application');
$boot_source = alert_method_source($reflection, 'boot');
$activate_source = alert_method_source($reflection, 'activate');
$test_data_schema_source = alert_method_source($reflection, 'ensure_application_test_data_schema');
$save_source = alert_method_source($reflection, 'save_admission_application');
$submit_prepared_source = alert_method_source($reflection, 'can_submit_prepared_application');
$upload_source = alert_method_source($reflection, 'upload_admission_document');
$operations_source = alert_method_source($reflection, 'update_admission_application_operations');
$workflow_source = alert_method_source($reflection, 'update_admission_application_workflow');
$workflow_delivery_source = alert_method_source($reflection, 'send_workflow_notifications');
$workflow_delivery_guard_source = alert_method_source($reflection, 'run_workflow_notification_delivery');
$delete_source = alert_method_source($reflection, 'delete_admission_document');
$rest_email_source = alert_method_source($reflection, 'rest_send_email');
$external_email_authorization_source = alert_method_source($reflection, 'authorize_external_agent_email_payload');
alert_assert_contains("array_key_exists('isTestData', \$params)", $rest_save_source, 'The WordPress save route must preserve the test-data flag.');
alert_assert_contains('ensure_application_test_data_schema', $boot_source, 'Every plugin boot must run the backwards-compatible test-data schema guard.');
alert_assert_contains('isTestData BOOLEAN NOT NULL DEFAULT 0', $activate_source, 'Fresh installations must create the test-data classification column.');
alert_assert_contains('ADD COLUMN isTestData BOOLEAN NOT NULL DEFAULT 0', $test_data_schema_source, 'Existing installations must add the test-data column before requests use it.');
alert_assert_contains("'isTestData' => \$next_is_test_data ? 1 : 0", $save_source, 'Server-classified test applications must be persisted before alert evaluation.');
alert_assert_contains('can_submit_prepared_application', $save_source, 'Application save must use the centralized preparation submission gate.');
alert_assert_contains("array('profile-preparation', 'Draft', 'Application in progress')", $submit_prepared_source, 'Review submission must use the explicit preparation-status allowlist.');
alert_assert_same(false, false !== strpos($submit_prepared_source, 'canonical_status_key'), 'A permission gate must not normalize unknown statuses into preparation.');
alert_assert_contains("false === \$wpdb->query('START TRANSACTION')", $save_source, 'The application save transaction start must be checked.');
alert_assert_contains('false === $updated', $save_source, 'The primary application update must be checked.');
alert_assert_contains('false === $inserted || 0 === $inserted', $save_source, 'The primary application insert must be checked.');
alert_assert_contains('false === $status_written || 0 === $status_written', $save_source, 'The preparation-to-review stage write must be checked.');
alert_assert_contains("false === \$wpdb->query('COMMIT')", $save_source, 'The application save COMMIT must be checked.');
alert_assert_same(
	true,
	strpos($save_source, '$wpdb->query(\'COMMIT\')') < strrpos($save_source, '$this->send_application_activity_alert('),
	'The review-submission email must be attempted only after the application transaction commits.'
);
alert_assert_same(
	true,
	strpos($save_source, '$wpdb->query(\'COMMIT\')') < strpos($save_source, "'new-application-submitted'"),
	'The review-submission email must be attempted only after the application transaction commits.'
);
alert_assert_contains("\$should_notify_review_submission = 'review' === \$mode && \$this->is_external_agent_user(\$user)", $save_source, 'Draft and internal creation must not set the submission alert gate.');
alert_assert_not_contains('$should_notify_draft_creation', $save_source, 'Draft creation must not set an email-alert gate.');
alert_assert_not_contains('should_send_draft_creation_alert', $save_source, 'Draft creation must not invoke a post-commit email gate.');
alert_assert_not_contains("'new-application-created'", $save_source, 'Draft creation must not emit an email event.');
alert_assert_same(
	true,
	strpos($upload_source, '$wpdb->query(\'COMMIT\')') < strpos($upload_source, '$this->send_application_activity_alert('),
	'Document email must be attempted only after the upload transaction commits.'
);
alert_assert_contains('should_send_post_submission_agent_document_alert', $upload_source, 'Document uploads must use the explicit agent/stage/test gate.');
alert_assert_same(2, substr_count($upload_source, 'should_send_post_submission_agent_document_alert'), 'Document alerts must be gated before mutation and against authoritative post-commit state.');
alert_assert_not_contains('send_application_activity_alert', $operations_source, 'General operational edits must not emit the urgent upload alert.');
alert_assert_not_contains('send_application_activity_alert', $delete_source, 'Document deletion must not emit the urgent upload alert.');
alert_assert_not_contains('send_application_activity_alert', $rest_email_source, 'The ordinary /email endpoint must remain independent.');
alert_assert_not_contains('send_generated_admission_letter_email', $rest_email_source, 'The ordinary /email endpoint must not inherit generated-document internal copies.');
alert_assert_same(
	true,
	strpos($rest_email_source, 'authorize_external_agent_email_payload') < strpos($rest_email_source, 'resolve_email_recipients'),
	'The generic email route must authorize external-agent payloads before resolving recipients.'
);
alert_assert_contains("'review-submission'", $external_email_authorization_source, 'The direct-store review notification must use an explicit server-validated kind.');
alert_assert_contains("'agent-bank-confirmation-upload'", $external_email_authorization_source, 'The direct-store bank notification must use an explicit server-validated kind.');
alert_assert_contains('assert_bank_transaction_confirmation_available', $external_email_authorization_source, 'Bank alerts must require authoritative stored PDF evidence.');
alert_assert_contains('if (!$stale_command_ignored && ($status_changed || $note_changed))', $workflow_source, 'Workflow notification delivery must exclude stale and no-op commands.');
alert_assert_contains('$this->send_workflow_notifications(', $workflow_source, 'The WordPress workflow path must dispatch the same notification classes as the direct-Prisma path.');
alert_assert_same(
	true,
	strpos($workflow_source, "throw new Exception('The admissions workflow stage was not saved. Refresh and try again.')") < strpos($workflow_source, '$this->send_workflow_notifications('),
	'Workflow notification delivery must run only after the authoritative persisted stage is verified.'
);
alert_assert_contains("!empty(\$application['isTestData'])", $workflow_delivery_source, 'Test-data workflow mutations must be excluded before any notification helper runs.');
alert_assert_contains("\$results['roleHandoff']", $workflow_delivery_source, 'Workflow stage changes must include the internal role handoff.');
alert_assert_contains("\$results['consultantStage']", $workflow_delivery_source, 'Eligible stage changes must retain the originating-consultant notification.');
alert_assert_contains("\$results['consultantNote']", $workflow_delivery_source, 'Eligible workflow-note changes must retain the originating-consultant notification.');
alert_assert_contains("\$results['roleNote']", $workflow_delivery_source, 'Note-only workflow changes must retain operational-role notification.');
alert_assert_contains('catch (Throwable $error)', $workflow_delivery_guard_source, 'Post-save workflow notification errors must be contained instead of failing the saved mutation.');

$plugin_source = file_get_contents(dirname(__DIR__) . '/mc-admissions-wordpress-backend.php');
alert_assert_not_contains('should_send_draft_creation_alert', $plugin_source, 'The obsolete first-draft email gate must be absent from the plugin.');
alert_assert_not_contains("'new-application-created'", $plugin_source, 'The obsolete first-draft email event must be absent from the plugin.');
alert_assert_contains('Version: 0.2.77', $plugin_source, 'The plugin header must advertise version 0.2.77.');

echo 'Application activity alert tests passed.' . PHP_EOL;
