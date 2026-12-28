<?php
/**
 * Plugin Name: MC Admissions WordPress Backend
 * Plugin URI: https://www.mesoyios.ac.cy/
 * Description: WordPress REST backend for the MC Admissions desktop app.
 * Version: 0.2.78
 * Requires at least: 6.2
 * Author: Mesoyios College
 * Author URI: https://www.mesoyios.ac.cy/
 * License: GPL-2.0-or-later
 * Text Domain: mc-admissions-wordpress-backend
 */

if (!defined('ABSPATH')) {
	exit;
}

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
	require_once __DIR__ . '/vendor/autoload.php';
}

if (!class_exists('MC_Admissions_WordPress_Backend')) {
	final class MC_Admissions_WordPress_Backend {
		const API_NAMESPACE = 'mc-admissions/v1';
		const DEFAULT_SOURCE = 'mc-admissions-wordpress';
		const INITIAL_APPLICATION_STATUS = 'Application in progress';
		const STALE_APPLICATION_ERROR = 'This application changed since you opened it. Refresh and try again.';
		const DUPLICATE_PASSPORT_ERROR = 'A student with this passport number already has an active application.';
		const PASSPORT_CHECK_UNAVAILABLE_ERROR = 'Unable to verify this passport number right now. Please try again.';
		const STALE_INTAKE_CAPACITY_ERROR = 'This placement availability record changed since you opened it. Refresh and try again.';
		const AUTH_EPOCH_META_KEY = 'mc_admissions_auth_epoch';
		const AUTH_EPOCH_CLAIM = 'mcAdmissionsAuthEpoch';
		const AGENT_ACTIVE_META_KEY = 'mc_admissions_agent_active';
		const AGENT_STATUS_CHANGED_AT_META_KEY = 'mc_admissions_agent_status_changed_at';
		const AGENT_STATUS_CHANGED_BY_META_KEY = 'mc_admissions_agent_status_changed_by';
		const AGENT_DEACTIVATED_AT_META_KEY = 'mc_admissions_agent_deactivated_at';
		const AGENT_DEACTIVATED_BY_META_KEY = 'mc_admissions_agent_deactivated_by';
		const AGENT_REACTIVATED_AT_META_KEY = 'mc_admissions_agent_reactivated_at';
		const AGENT_REACTIVATED_BY_META_KEY = 'mc_admissions_agent_reactivated_by';
		const PASSWORD_ATTEMPT_LIMIT = 5;
		const PASSWORD_ATTEMPT_WINDOW_SECONDS = 900;
		const NOTIFICATION_EVENT_PAGE_SIZE = 50;
		const NOTIFICATION_DOCUMENT_ACTIVITY_KIND = 'agent-document-upload';
		const PRESIDENT_ACTIVITY_ALERT_EMAIL = 'president@mesoyios.ac.cy';
		const PRESIDENT_ACTIVITY_ALERT_NAME = 'Theodoros';
		const FOUNDATION_ADVANCEMENT_OWNER_LOGIN = 'mc-admissions-dpt';
		const FOUNDATION_ADVANCEMENT_HOTEL_PROGRAMME = 'foundation-advancement-hotel-casino-resort-management';
		const FOUNDATION_ADVANCEMENT_BUSINESS_PROGRAMME = 'foundation-advancement-business-administration';
		const DESKTOP_RELEASE_REPOSITORY = 'GeorgeWebDevCy/mc-admissions-app';
		const RELEASE_NOTIFICATION_SECRET_SETTING = 'release_notification_secret';
		const RELEASE_NOTIFICATION_STATE_PREFIX = 'release_notification_delivery_';
		const RELEASE_NOTIFICATION_LOCK_PREFIX = 'mc_admissions_release_';
		const AGENCY_IDENTITY_BACKFILL_HOOK = 'mc_admissions_agency_identity_backfill';
		const AGENCY_IDENTITY_BACKFILL_LOCK = 'mc_admissions_agency_identity_backfill_lock';
		const MIGRATION_CASE_SCHEMA_VERSION = '0.2.64';
		const INTAKE_CAPACITY_SCHEMA_VERSION = '0.2.62';
		const ANNUAL_BACHELOR_SEAT_CEILING = 152;
		const ASSESSMENT_MESSAGE_PENDING_SUBJECT_PREFIX = '[Assessment message: pending]';
		const ASSESSMENT_MESSAGE_REJECTED_SUBJECT_PREFIX = '[Assessment message: rejected]';
		const ASSESSMENT_MESSAGE_PENDING_LEGACY_SUBJECT_PREFIX = 'Additional information required for ';
		const ASSESSMENT_MESSAGE_REJECTED_LEGACY_SUBJECT_PREFIX = 'Application closed after review for ';

		/** @var string */
		private $applications_table = 'mc_admission_applications';

		/** @var string */
		private $documents_table = 'mc_admission_documents';

		/** @var string */
		private $activities_table = 'mc_admission_activities';

		/** @var string */
		private $communications_table = 'mc_admission_communications';

		/** @var string */
		private $letter_drafts_table = 'mc_admission_letter_drafts';

		/** @var string */
		private $settings_table = 'mc_admission_settings';

		/** @var string */
		private $payments_table = 'mc_admission_payments';

		/** @var string */
		private $commission_records_table = 'mc_commission_records';

		/** @var string */
		private $refund_records_table = 'mc_refund_records';

		/** @var string */
		private $migration_cases_table = 'mc_admission_migration_cases';

		/** @var string */
		private $immigration_cases_table = 'mc_admission_immigration_cases';

		/** @var string */
		private $agency_profiles_table = 'mc_agency_profiles';

		/** @var string */
		private $intake_capacities_table = 'mc_admission_intake_capacities';

		/** @var string */
		private $offer_reservations_table = 'mc_admission_offer_reservations';

		/** @var array<int,array<string,mixed>|null> */
		private $agency_profile_cache = array();

		/** @var WP_Error|null */
		private $jwt_auth_epoch_error = null;

		/** @var bool[] */
		private $password_epoch_preadvanced_user_ids = array();

		/** @var string[] */
		private $document_requirements = array(
			'passport' => 'Copy of passport',
			'secondaryMarksheet' => 'Copy of Secondary School (10th grade) marksheet',
			'higherSecondaryMarksheet' => 'Copy of Higher Secondary School (12th grade) marksheet',
			'englishCertificate' => 'English proficiency certificate',
			'studentSignature' => 'Student signature',
			'consultantSignature' => 'Agent / consultant signature',
			'agencyAgreement' => 'Agency agreement',
			'authorizationCertificate' => 'Authorization certificate',
			'bachelorDiploma' => 'Bachelor diploma',
			'bachelorTranscript' => 'Bachelor transcripts',
			'bankTransactionConfirmation' => 'Bank transaction confirmation',
			'migrationSupportingDocuments' => 'Migration supporting documents',
			'entryPermitPaymentReceipt' => 'Entry permit payment receipt',
			'entryPermitRecord' => 'Issued entry permit record',
			'courierReceipt' => 'Courier or dispatch receipt',
			'afterArrivalPaymentReceipt' => 'After-arrival payment receipt',
			'enrollmentAgreement' => 'Enrollment agreement',
			'bankStatement' => 'Bank statement',
			'rentalAgreement' => 'Rental agreement',
			'medicalCertificate' => 'Medical certificate',
			'xRayRecord' => 'X-ray record',
			'immigrationAppointmentRecord' => 'Immigration appointment record',
			'immigrationPaymentReceipt' => 'Immigration payment receipt',
			'pinkCardRecord' => 'Pink card record',
			'insuranceCopy' => 'Copy of Insurance',
		);

		/** @var string[] */
		private $programme_labels = array(
			'hotel-casino-resort-management' => "Bachelor's degree in Hotel, Casino & Resort Management",
			'business-administration' => "Bachelor's degree in Business Administration",
			'business-administration-masters' => "Master's degree in Business Administration (MBA)",
			'english-foundation' => 'English Foundation Year',
			'foundation-advancement-hotel-casino-resort-management' => "Advancement from English Foundation Year to Bachelor’s degree in Hotel, Casino and Resort Management",
			'foundation-advancement-business-administration' => "Advancement from English Foundation Year to Bachelor’s degree in Business Administration",
		);

		/** @var string[] */
		private $pipeline_stages = array(
			'profile-preparation',
			'review-pending',
			'offer-issued',
			'prepayment-pending',
			'acceptance-issued',
			'migration-documents',
			'entry-permit-processing',
			'arrival-immigration',
			'enrollment-complete',
			'rejected',
			'trashed',
			'Application in progress',
			'Under review',
			'Offer letter issued',
			'Payment pending',
			'Acceptance confirmed',
			'Entry permit processing',
			'Ready to enroll',
		);

		/** @var string[] */
		private $reviewer_decisions = array(
			'pending',
			'academically-cleared',
			'conditional-offer',
			'hold',
			'rejected',
		);

		/** @var string[] */
		private $payment_statuses = array(
			'awaiting-invoice',
			'awaiting-payment',
			'receipt-received',
			'cleared',
		);

		/** @var string[] */
		private $permit_statuses = array(
			'not-started',
			'preparing-pack',
			'submitted',
			'approved',
			'declined',
		);

		/** @var string[] */
		private $arrival_statuses = array(
			'planning',
			'travel-booked',
			'arrived',
		);

		/** @var string[] */
		private $enrollment_statuses = array(
			'pending',
			'scheduled',
			'enrolled',
		);

		/** @var string[] */
		private $commission_statuses = array(
			'not-applicable',
			'pending-approval',
			'ready-to-invoice',
			'invoiced',
			'paid',
			'withheld',
		);

		/** @var string[] */
		private $refund_statuses = array(
			'none',
			'requested',
			'under-review',
			'approved',
			'paid',
			'declined',
		);

		public function boot() {
			$this->ensure_roles();
			$this->ensure_application_test_data_schema();
			$this->ensure_migration_case_columns();
			$this->ensure_immigration_insurance_columns();
			$this->ensure_offer_detail_columns();
			$this->ensure_case_detail_columns();
			$this->ensure_document_assessment_columns();
			$this->ensure_finance_workspace_schema();
			$this->ensure_intake_capacity_schema();
			$this->ensure_resource_indexes();
			$this->ensure_notification_activity_schema();
			$this->boot_update_checker();
			// Run before Plugin Update Checker's source-selection callback. PUC also
			// attempts to rename the extracted directory and returns puc-rename-failed
			// before later callbacks can repair a mismatched package path.
			add_filter('upgrader_source_selection', array($this, 'normalize_update_package_paths'), 5, 4);
			add_action('admin_menu', array($this, 'register_admin_menu'));
			add_action('rest_api_init', array($this, 'register_rest_routes'));
			add_action('wp_set_password', array($this, 'advance_auth_epoch_after_password_change'), 10, 3);
			add_action('profile_update', array($this, 'sync_authoritative_agency_identity'), 10, 3);
			// Never execute the data migration while loading the plugin. Active plugin
			// files load before pluggable user functions, and migration work must not
			// add latency or failure risk to normal web and REST requests.
			add_action(self::AGENCY_IDENTITY_BACKFILL_HOOK, array($this, 'run_authoritative_agency_identity_backfill'));
			add_action('plugins_loaded', array($this, 'schedule_authoritative_agency_identity_backfill'), 20);
			add_filter('manage_users_columns', array($this, 'add_agency_display_name_user_column'));
			add_filter('manage_users_custom_column', array($this, 'render_agency_display_name_user_column'), 10, 3);
			add_filter('authenticate', array($this, 'block_deactivated_agent_authentication'), 100, 3);
			add_filter('jwt_auth_token_before_sign', array($this, 'add_jwt_auth_epoch_claim'), 10, 2);
			add_filter('determine_current_user', array($this, 'enforce_jwt_auth_epoch'), 100, 1);
			add_filter('rest_authentication_errors', array($this, 'surface_jwt_auth_epoch_error'), 20, 1);
			add_filter('rest_pre_dispatch', array($this, 'disable_mc_admissions_rest_cache'), 10, 3);
			add_filter('rest_post_dispatch', array($this, 'add_mc_admissions_rest_no_cache_headers'), 10, 3);
			add_filter('rest_pre_serve_request', array($this, 'send_rest_cors_headers'), 10, 4);
		}

		private function authoritative_agency_name($wp_user) {
			$display_name = $wp_user && isset($wp_user->display_name)
				? trim((string) $wp_user->display_name)
				: '';

			if ('' !== $display_name) {
				return $display_name;
			}

			return $wp_user && isset($wp_user->user_login)
				? trim((string) $wp_user->user_login)
				: '';
		}

		public function add_agency_display_name_user_column($columns) {
			$columns['mc_admissions_agency_name'] = __('Display Name / Agency Name', 'mc-admissions-wordpress-backend');
			return $columns;
		}

		public function render_agency_display_name_user_column($output, $column_name, $user_id) {
			if ('mc_admissions_agency_name' !== $column_name) {
				return $output;
			}

			$wp_user = get_userdata((int) $user_id);
			return $wp_user ? esc_html($this->authoritative_agency_name($wp_user)) : '';
		}

		private function authoritative_agency_identity($wordpress_user_id, $fallback = array()) {
			$wp_user = $wordpress_user_id ? get_userdata((int) $wordpress_user_id) : false;

			if ($wp_user) {
				return array(
					'ownerFound'       => true,
					'wordpressUserId'  => (int) $wp_user->ID,
					'wordpressUsername' => (string) $wp_user->user_login,
					'wordpressEmail'   => (string) $wp_user->user_email,
					'agencyName'       => $this->authoritative_agency_name($wp_user),
					'consultantEmail'  => (string) $wp_user->user_email,
				);
			}

			return array(
				'ownerFound'        => false,
				'wordpressUserId'   => $wordpress_user_id ? (int) $wordpress_user_id : null,
				'wordpressUsername' => isset($fallback['wordpressUsername']) ? $fallback['wordpressUsername'] : null,
				'wordpressEmail'    => isset($fallback['wordpressEmail']) ? $fallback['wordpressEmail'] : null,
				'agencyName'        => isset($fallback['agencyName']) ? $fallback['agencyName'] : '',
				'consultantEmail'   => isset($fallback['consultantEmail']) ? $fallback['consultantEmail'] : null,
			);
		}

		private function owner_agency_profile($wordpress_user_id) {
			global $wpdb;

			if (!$wordpress_user_id) {
				return null;
			}

			$wordpress_user_id = (int) $wordpress_user_id;
			if (array_key_exists($wordpress_user_id, $this->agency_profile_cache)) {
				return $this->agency_profile_cache[$wordpress_user_id];
			}

			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->agency_profiles_table} WHERE wordpressUserId = %d LIMIT 1",
					$wordpress_user_id
				),
				ARRAY_A
			);

			$this->agency_profile_cache[$wordpress_user_id] = is_array($row) ? $row : null;
			return $this->agency_profile_cache[$wordpress_user_id];
		}

		private function authoritative_agency_contact($wordpress_user_id, $fallback = array(), $require_complete = false) {
			$identity = $this->authoritative_agency_identity($wordpress_user_id, $fallback);
			$profile = $this->owner_agency_profile($wordpress_user_id);
			$consultant_name = $profile && isset($profile['consultantName'])
				? trim((string) $profile['consultantName'])
				: '';
			$consultant_phone = $profile && isset($profile['consultantPhone'])
				? trim((string) $profile['consultantPhone'])
				: '';

			if ('' === $consultant_name && isset($fallback['consultantName'])) {
				$consultant_name = trim((string) $fallback['consultantName']);
			}
			if ('' === $consultant_phone && isset($fallback['consultantPhone'])) {
				$consultant_phone = trim((string) $fallback['consultantPhone']);
			}

			$profile_complete = !empty($identity['agencyName'])
				&& is_email((string) $identity['consultantEmail'])
				&& $profile
				&& isset($profile['consultantName'])
				&& '' !== trim((string) $profile['consultantName'])
				&& isset($profile['consultantPhone'])
				&& '' !== trim((string) $profile['consultantPhone']);
			$contact = array_merge(
				$identity,
				array(
					'consultantName' => $consultant_name,
					'consultantPhone' => '' !== $consultant_phone ? $consultant_phone : null,
					'profileComplete' => $profile_complete,
				)
			);

			if ($require_complete && empty($contact['profileComplete'])) {
				throw new Exception('Complete the owning agency profile in Settings before saving an application. Consultant name and phone are required.');
			}

			return $contact;
		}

		private function legacy_agency_name_for_user($user_id) {
			global $wpdb;

			$profile = $this->owner_agency_profile((int) $user_id);
			$profile_agency_name = $profile && isset($profile['agencyName'])
				? trim((string) $profile['agencyName'])
				: '';
			if ('' !== $profile_agency_name) {
				return $profile_agency_name;
			}

			$application_agency_name = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT agencyName FROM {$this->applications_table} WHERE wordpressUserId = %d AND agencyName IS NOT NULL AND TRIM(agencyName) <> '' ORDER BY updatedAt DESC, createdAt DESC, id DESC LIMIT 1",
					(int) $user_id
				)
			);

			return $application_agency_name ? trim((string) $application_agency_name) : '';
		}

		private function migrate_legacy_agency_display_name($user_id) {
			$wp_user = get_userdata((int) $user_id);
			if (!$wp_user) {
				return true;
			}

			if (!$this->is_external_agent_user(array('roles' => array_values((array) $wp_user->roles)))) {
				return true;
			}

			$current_display_name = trim((string) $wp_user->display_name);
			$username = trim((string) $wp_user->user_login);
			$normalized_username = trim((string) preg_replace('/[-_]+/', ' ', $username));
			if (preg_match('/[-_]/', $username)) {
				// Agency usernames commonly encode the agency name with separators.
				// Treat that convention as authoritative even when WordPress was
				// originally provisioned with an individual's display name.
				$target_display_name = $normalized_username;
			} elseif ('' !== $current_display_name && 0 !== strcasecmp($current_display_name, $username)) {
				$legacy_agency_name = $this->legacy_agency_name_for_user((int) $user_id);
				$target_display_name = '' !== $legacy_agency_name
					? $legacy_agency_name
					: $current_display_name;
			} else {
				$legacy_agency_name = $this->legacy_agency_name_for_user((int) $user_id);
				$target_display_name = '' !== $legacy_agency_name
					? $legacy_agency_name
					: $normalized_username;
			}

			if ('' === $target_display_name || $target_display_name === $current_display_name) {
				return true;
			}

			$result = wp_update_user(
				array(
					'ID' => (int) $wp_user->ID,
					'display_name' => $target_display_name,
				)
			);
			if (is_wp_error($result)) {
				error_log(
					sprintf(
						'MC Admissions could not migrate the agency display name for WordPress user %d: %s',
						(int) $wp_user->ID,
						$result->get_error_message()
					)
				);
				return false;
			}

			clean_user_cache((int) $wp_user->ID);
			return true;
		}

		private function list_agent_user_ids_after($cursor, $limit) {
			global $wpdb;

			$agent_roles = array('mc_agent', 'mc-agent', 'agency', 'agent', 'consultant', 'admissions-agent', 'subscriber');
			$role_conditions = implode(' OR ', array_fill(0, count($agent_roles), 'um.meta_value LIKE %s'));
			$capabilities_key = $wpdb->prefix . 'capabilities';
			$args = array($capabilities_key, max(0, (int) $cursor));
			foreach ($agent_roles as $role) {
				$args[] = '%"' . $wpdb->esc_like($role) . '"%';
			}
			$args[] = max(1, (int) $limit);

			// The WordPress-owned users/usermeta table names are fixed identifiers;
			// every value in the statement is passed through wpdb::prepare().
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$user_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT u.ID FROM {$wpdb->users} u INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID WHERE um.meta_key = %s AND u.ID > %d AND ({$role_conditions}) ORDER BY u.ID ASC LIMIT %d",
					$args
				)
			);

			return array_values(array_map('intval', (array) $user_ids));
		}

		private function application_with_authoritative_agency_identity($application) {
			if (!is_array($application)) {
				return $application;
			}

			$identity = $this->authoritative_agency_contact(
				isset($application['wordpressUserId']) ? (int) $application['wordpressUserId'] : 0,
				$application
			);

			return array_merge(
				$application,
				array(
					'ownerFound'        => !empty($identity['ownerFound']),
					'wordpressUsername' => $identity['wordpressUsername'],
					'wordpressEmail'    => $identity['wordpressEmail'],
					'agencyName'        => $identity['agencyName'],
					'consultantEmail'   => $identity['consultantEmail'],
					'consultantName'    => $identity['consultantName'],
					'consultantPhone'   => $identity['consultantPhone'],
				)
			);
		}

		public function sync_authoritative_agency_identity($user_id, $old_user_data = null, $userdata = array()) {
			global $wpdb;

			unset($this->agency_profile_cache[(int) $user_id]);
			$identity = $this->authoritative_agency_contact((int) $user_id);
			if (empty($identity['ownerFound'])) {
				return false;
			}

			$profile_data = array(
				'wordpressUsername' => $identity['wordpressUsername'],
				'wordpressEmail'    => $identity['wordpressEmail'],
				'agencyName'        => $identity['agencyName'],
				'consultantEmail'   => $identity['consultantEmail'],
			);
			$application_assignments = array(
				'wordpressUsername = %s',
				'wordpressEmail = %s',
				'agencyName = %s',
				'consultantEmail = %s',
			);
			$application_args = array(
				$identity['wordpressUsername'],
				$identity['wordpressEmail'],
				$identity['agencyName'],
				$identity['consultantEmail'],
			);
			if (!empty($identity['profileComplete'])) {
				$profile_data['consultantName'] = $identity['consultantName'];
				$profile_data['consultantPhone'] = $identity['consultantPhone'];
				$application_assignments[] = 'consultantName = %s';
				$application_assignments[] = 'consultantPhone = %s';
				$application_args[] = $identity['consultantName'];
				$application_args[] = $identity['consultantPhone'];
			}

			// Identity snapshots deliberately do not touch updatedAt. A WordPress
			// profile edit must not invalidate an application form already open in
			// the admissions app.
			$profile_written = $wpdb->update(
				$this->agency_profiles_table,
				$profile_data,
				array('wordpressUserId' => (int) $user_id)
			);
			// This column has ON UPDATE CURRENT_TIMESTAMP in the live schema.
			// Explicitly assigning it to itself prevents identity-only snapshot
			// repairs from changing the application's optimistic-lock version.
			$application_assignments[] = 'updatedAt = updatedAt';
			$application_args[] = (int) $user_id;
			$applications_written = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$this->applications_table} SET " . implode(', ', $application_assignments) . ' WHERE wordpressUserId = %d',
					$application_args
				)
			);

			if (false === $profile_written || false === $applications_written) {
				error_log(
					sprintf(
						'MC Admissions could not synchronize authoritative agency identity for WordPress user %d.',
						(int) $user_id
					)
				);
				return false;
			}

			return true;
		}

		public function schedule_authoritative_agency_identity_backfill() {
			if ('0.2.59' === get_option('mc_admissions_agency_identity_version')) {
				return;
			}
			if (!function_exists('wp_next_scheduled') || !function_exists('wp_schedule_single_event')) {
				error_log('MC Admissions could not schedule the agency identity migration because WordPress cron functions are unavailable.');
				return;
			}
			if (wp_next_scheduled(self::AGENCY_IDENTITY_BACKFILL_HOOK)) {
				return;
			}

			$scheduled = wp_schedule_single_event(time() + 30, self::AGENCY_IDENTITY_BACKFILL_HOOK);
			if (false === $scheduled || is_wp_error($scheduled)) {
				error_log('MC Admissions could not schedule the agency identity migration.');
			}
		}

		public function run_authoritative_agency_identity_backfill() {
			if (get_transient(self::AGENCY_IDENTITY_BACKFILL_LOCK)) {
				$this->schedule_authoritative_agency_identity_backfill();
				return;
			}
			set_transient(self::AGENCY_IDENTITY_BACKFILL_LOCK, 1, 5 * MINUTE_IN_SECONDS);

			if (!function_exists('get_userdata') || !function_exists('wp_update_user')) {
				error_log('MC Admissions deferred the agency identity migration because WordPress user functions are not available yet.');
				delete_transient(self::AGENCY_IDENTITY_BACKFILL_LOCK);
				$this->schedule_authoritative_agency_identity_backfill();
				return;
			}

			try {
				$this->ensure_authoritative_agency_identity_backfill();
			} catch (Throwable $error) {
				// A one-time data migration must never take the entire WordPress site or
				// admissions REST API offline. Leave its cursors untouched for retry.
				error_log('MC Admissions agency identity migration failed: ' . $error->getMessage());
			}

			delete_transient(self::AGENCY_IDENTITY_BACKFILL_LOCK);
			$this->schedule_authoritative_agency_identity_backfill();
		}

		private function ensure_authoritative_agency_identity_backfill() {
			global $wpdb;

			if ('0.2.59' === get_option('mc_admissions_agency_identity_version')) {
				return;
			}

			if (
				$this->applications_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->applications_table))
				|| $this->agency_profiles_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->agency_profiles_table))
			) {
				return;
			}

			$batch_size = 25;
			$agent_phase_complete = '1' === get_option('mc_admissions_agency_identity_agent_phase_complete', '0');
			if (!$agent_phase_complete) {
				$agent_cursor = max(0, (int) get_option('mc_admissions_agency_identity_agent_cursor', 0));
				$agent_ids = $this->list_agent_user_ids_after($agent_cursor, $batch_size);
				foreach ($agent_ids as $agent_id) {
					if (!get_userdata((int) $agent_id)) {
						$agent_cursor = max($agent_cursor, (int) $agent_id);
						continue;
					}
					if (!$this->migrate_legacy_agency_display_name((int) $agent_id)) {
						update_option('mc_admissions_agency_identity_agent_cursor', $agent_cursor, false);
						return;
					}
					$agent_cursor = max($agent_cursor, (int) $agent_id);
					update_option('mc_admissions_agency_identity_agent_cursor', $agent_cursor, false);
				}

				if (count($agent_ids) < $batch_size) {
					update_option('mc_admissions_agency_identity_agent_phase_complete', '1', false);
					delete_option('mc_admissions_agency_identity_agent_cursor');
				} else {
					update_option('mc_admissions_agency_identity_agent_cursor', $agent_cursor, false);
				}
				return;
			}

			$cursor = max(0, (int) get_option('mc_admissions_agency_identity_cursor', 0));
			// The two table names are fixed plugin-owned identifiers. The cursor and
			// limit are normalized integers before interpolation.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$user_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT owner.wordpressUserId FROM (SELECT wordpressUserId FROM {$this->agency_profiles_table} WHERE wordpressUserId > %d UNION SELECT wordpressUserId FROM {$this->applications_table} WHERE wordpressUserId > %d) owner WHERE owner.wordpressUserId IS NOT NULL ORDER BY owner.wordpressUserId ASC LIMIT %d",
					$cursor,
					$cursor,
					$batch_size
				)
			);
			foreach ((array) $user_ids as $user_id) {
				if (!get_userdata((int) $user_id)) {
					$cursor = max($cursor, (int) $user_id);
					continue;
				}
				if (!$this->sync_authoritative_agency_identity((int) $user_id)) {
					update_option('mc_admissions_agency_identity_cursor', $cursor, false);
					return;
				}
				$cursor = max($cursor, (int) $user_id);
				update_option('mc_admissions_agency_identity_cursor', $cursor, false);
			}

			if (count((array) $user_ids) < $batch_size) {
				update_option('mc_admissions_agency_identity_version', '0.2.59', false);
				delete_option('mc_admissions_agency_identity_cursor');
				delete_option('mc_admissions_agency_identity_agent_cursor');
				delete_option('mc_admissions_agency_identity_agent_phase_complete');
				return;
			}

			update_option('mc_admissions_agency_identity_cursor', $cursor, false);
		}

		private function ensure_notification_activity_schema() {
			global $wpdb;

			if ('1' === get_option('mc_admissions_notification_activity_schema_version')) {
				return;
			}

			if ($this->activities_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->activities_table))) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$actor_role_column = $wpdb->get_var("SHOW COLUMNS FROM {$this->activities_table} LIKE 'actorRole'");
			if (!$actor_role_column) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query("ALTER TABLE {$this->activities_table} ADD COLUMN actorRole VARCHAR(32) NOT NULL DEFAULT 'unknown' AFTER actorName");
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$event_index = $wpdb->get_var($wpdb->prepare("SHOW INDEX FROM {$this->activities_table} WHERE Key_name = %s", 'mc_admission_activities_actorRole_createdAt_idx'));
			if (!$event_index) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query("ALTER TABLE {$this->activities_table} ADD INDEX mc_admission_activities_actorRole_createdAt_idx (actorRole, createdAt)");
			}

			update_option('mc_admissions_notification_activity_schema_version', '1', false);
		}

		private function ensure_application_test_data_schema() {
			global $wpdb;

			if ('1' === get_option('mc_admissions_application_test_data_schema_version')) {
				return;
			}

			// The application table may predate the test-data classification field.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ($this->applications_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->applications_table))) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$present = $wpdb->get_var("SHOW COLUMNS FROM {$this->applications_table} LIKE 'isTestData'");
			if (!$present) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$added = $wpdb->query("ALTER TABLE {$this->applications_table} ADD COLUMN isTestData BOOLEAN NOT NULL DEFAULT 0 AFTER gdprAcknowledged");
				if (false === $added) {
					return;
				}
			}

			// Confirm the column exists before recording the migration as complete.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$present = $wpdb->get_var("SHOW COLUMNS FROM {$this->applications_table} LIKE 'isTestData'");
			if ($present) {
				update_option('mc_admissions_application_test_data_schema_version', '1', false);
			}
		}

		private function ensure_resource_indexes() {
			global $wpdb;

			if ('1' === get_option('mc_admissions_resource_index_version')) {
				return;
			}

			// These indexes support the two hottest reads: the full board ordered by
			// updatedAt and agent-scoped boards filtered by wordpressUserId.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ($this->applications_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->applications_table))) {
				return;
			}

			$indexes = array(
				array($this->applications_table, 'mc_admission_applications_updatedAt_idx', 'updatedAt'),
				array($this->applications_table, 'mc_admission_applications_user_updatedAt_idx', 'wordpressUserId, updatedAt'),
				array($this->documents_table, 'mc_admission_documents_application_ready_idx', 'applicationId, isReady'),
			);

			foreach ($indexes as $index) {
				list($table, $name, $columns) = $index;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$present = $wpdb->get_var($wpdb->prepare("SHOW INDEX FROM {$table} WHERE Key_name = %s", $name));
				if (!$present) {
					// Names and columns are internal constants, never request input.
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$wpdb->query("ALTER TABLE {$table} ADD INDEX {$name} ({$columns})");
				}
			}

			update_option('mc_admissions_resource_index_version', '1', false);
		}

		private function ensure_migration_case_columns() {
			global $wpdb;

			if (self::MIGRATION_CASE_SCHEMA_VERSION === get_option('mc_admissions_migration_case_schema_version')) {
				return;
			}

			// CREATE TABLE IF NOT EXISTS does not add columns to an installed table,
			// and WordPress does not rerun the activation hook during plugin updates.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ($this->migration_cases_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->migration_cases_table))) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$expiry_column = $wpdb->get_var("SHOW COLUMNS FROM {$this->migration_cases_table} LIKE 'entryPermitExpiryDate'");
			if (!$expiry_column) {
				// The column name and definition are internal constants.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$added = $wpdb->query("ALTER TABLE {$this->migration_cases_table} ADD COLUMN entryPermitExpiryDate VARCHAR(191) NULL AFTER decisionDate");
				if (false === $added) {
					return;
				}
			}

			// Record the schema version only after the database confirms the column.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$expiry_column = $wpdb->get_var("SHOW COLUMNS FROM {$this->migration_cases_table} LIKE 'entryPermitExpiryDate'");
			if ($expiry_column) {
				update_option('mc_admissions_migration_case_schema_version', self::MIGRATION_CASE_SCHEMA_VERSION, false);
			}
		}

		private function ensure_immigration_insurance_columns() {
			global $wpdb;

			if ('0.2.14' === get_option('mc_admissions_schema_version')) {
				return;
			}

			// The class boots once before the activation hook on a brand-new install.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ($this->immigration_cases_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->immigration_cases_table))) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$policy_column = $wpdb->get_var("SHOW COLUMNS FROM {$this->immigration_cases_table} LIKE 'insurancePolicyNumber'");
			if (!$policy_column) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query("ALTER TABLE {$this->immigration_cases_table} ADD COLUMN insurancePolicyNumber VARCHAR(191) NULL AFTER paymentReference");
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$expiration_column = $wpdb->get_var("SHOW COLUMNS FROM {$this->immigration_cases_table} LIKE 'insuranceExpirationDate'");
			if (!$expiration_column) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query("ALTER TABLE {$this->immigration_cases_table} ADD COLUMN insuranceExpirationDate VARCHAR(191) NULL AFTER insurancePolicyNumber");
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$policy_column = $wpdb->get_var("SHOW COLUMNS FROM {$this->immigration_cases_table} LIKE 'insurancePolicyNumber'");
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$expiration_column = $wpdb->get_var("SHOW COLUMNS FROM {$this->immigration_cases_table} LIKE 'insuranceExpirationDate'");
			if ($policy_column && $expiration_column) {
				update_option('mc_admissions_schema_version', '0.2.14');
			}
		}

		private function ensure_offer_detail_columns() {
			global $wpdb;

			if ('0.2.38' === get_option('mc_admissions_offer_detail_schema_version')) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ($this->applications_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->applications_table))) {
				return;
			}

			$columns = array(
				'classesStartDate' => "VARCHAR(191) NULL AFTER offerConditionNote",
				'tuitionFeeFirstYear' => "VARCHAR(191) NULL AFTER classesStartDate",
				'tuitionFeeFollowingYears' => "VARCHAR(191) NULL AFTER tuitionFeeFirstYear",
				'termBalanceApplies' => "BOOLEAN NOT NULL DEFAULT 0 AFTER tuitionFeeFollowingYears",
			);

			foreach ($columns as $column => $definition) {
				// Column names and definitions are internal constants.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$present = $wpdb->get_var("SHOW COLUMNS FROM {$this->applications_table} LIKE '{$column}'");
				if (!$present) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$wpdb->query("ALTER TABLE {$this->applications_table} ADD COLUMN {$column} {$definition}");
				}
			}

			update_option('mc_admissions_offer_detail_schema_version', '0.2.38', false);
		}

		private function ensure_case_detail_columns() {
			global $wpdb;

			if ('0.2.45' === get_option('mc_admissions_case_detail_schema_version')) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ($this->applications_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->applications_table))) {
				return;
			}

			// Column names and definitions are internal constants.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$present = $wpdb->get_var("SHOW COLUMNS FROM {$this->applications_table} LIKE 'lateArrivalReason'");
			if (!$present) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$added = $wpdb->query("ALTER TABLE {$this->applications_table} ADD COLUMN lateArrivalReason TEXT NULL AFTER enrollmentNote");
				if (false === $added) {
					return;
				}
			}

			update_option('mc_admissions_case_detail_schema_version', '0.2.45', false);
		}

		private function ensure_document_assessment_columns() {
			global $wpdb;

			if ('1' === get_option('mc_admissions_document_assessment_schema_version')) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ($this->documents_table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->documents_table))) {
				return;
			}

			$columns = array(
				'assessmentStatus' => "VARCHAR(32) NOT NULL DEFAULT 'pending' AFTER isReady",
				'assessmentRemark' => 'TEXT NULL AFTER assessmentStatus',
				'assessedAt' => 'DATETIME(3) NULL AFTER assessmentRemark',
				'assessedByName' => 'VARCHAR(191) NULL AFTER assessedAt',
			);

			foreach ($columns as $column => $definition) {
				// Column names and definitions are internal constants.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$present = $wpdb->get_var("SHOW COLUMNS FROM {$this->documents_table} LIKE '{$column}'");
				if (!$present) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$added = $wpdb->query("ALTER TABLE {$this->documents_table} ADD COLUMN {$column} {$definition}");
					if (false === $added) {
						return;
					}
				}
			}

			update_option('mc_admissions_document_assessment_schema_version', '1', false);
		}

		private function ensure_finance_workspace_schema() {
			global $wpdb;

			if ('0.2.61' === get_option('mc_admissions_finance_workspace_schema_version')) {
				return;
			}
			if (!is_object($wpdb) || !method_exists($wpdb, 'get_charset_collate')) {
				// WordPress always provides this method. Keeping the guard makes plugin
				// bootstrap fail closed in incomplete maintenance/test environments.
				return;
			}

			$charset = $wpdb->get_charset_collate();
			$statements = array(
				"
				CREATE TABLE IF NOT EXISTS {$this->communications_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					direction VARCHAR(32) NOT NULL,
					channel VARCHAR(32) NOT NULL,
					subject VARCHAR(191) NULL,
					detail TEXT NOT NULL,
					actorName VARCHAR(191) NOT NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					KEY mc_admission_communications_application_created_idx (applicationId, createdAt)
				) {$charset}
				",
				"
				CREATE TABLE IF NOT EXISTS {$this->commission_records_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					status VARCHAR(32) NOT NULL DEFAULT 'not-applicable',
					baseAmount VARCHAR(191) NULL,
					amount VARCHAR(191) NULL,
					currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
					dueDate VARCHAR(10) NULL,
					paidDate VARCHAR(10) NULL,
					note TEXT NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					KEY mc_commission_records_application_created_idx (applicationId, createdAt)
				) {$charset}
				",
				"
				CREATE TABLE IF NOT EXISTS {$this->refund_records_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					status VARCHAR(32) NOT NULL DEFAULT 'none',
					requestedDate VARCHAR(10) NULL,
					amount VARCHAR(191) NULL,
					currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
					paidDate VARCHAR(10) NULL,
					paymentReference VARCHAR(191) NULL,
					reason TEXT NULL,
					note TEXT NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					KEY mc_refund_records_application_created_idx (applicationId, createdAt)
				) {$charset}
				",
			);

			foreach ($statements as $statement) {
				// All identifiers are fixed plugin-owned table and column names.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
				if (false === $wpdb->query($statement)) {
					return;
				}
			}

			// CREATE TABLE IF NOT EXISTS does not evolve an already-installed table.
			// Add the settlement reference safely for sites upgrading from 0.2.60.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$payment_reference = $wpdb->get_var("SHOW COLUMNS FROM {$this->refund_records_table} LIKE 'paymentReference'");
			if (!$payment_reference) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$added = $wpdb->query("ALTER TABLE {$this->refund_records_table} ADD COLUMN paymentReference VARCHAR(191) NULL AFTER paidDate");
				if (false === $added) {
					return;
				}
			}

			// Record the version only after every required table and column is present.
			$required_tables = array(
				$this->communications_table,
				$this->commission_records_table,
				$this->refund_records_table,
			);
			foreach ($required_tables as $table) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				if ($table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table))) {
					return;
				}
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if (!$wpdb->get_var("SHOW COLUMNS FROM {$this->refund_records_table} LIKE 'paymentReference'")) {
				return;
			}

			update_option('mc_admissions_finance_workspace_schema_version', '0.2.61', false);
		}

		private function ensure_intake_capacity_schema() {
			global $wpdb;

			if (self::INTAKE_CAPACITY_SCHEMA_VERSION === get_option('mc_admissions_intake_capacity_schema_version')) {
				return;
			}
			if (!is_object($wpdb) || !method_exists($wpdb, 'get_charset_collate')) {
				return;
			}

			$charset = $wpdb->get_charset_collate();
			$statements = array(
				"
				CREATE TABLE IF NOT EXISTS {$this->intake_capacities_table} (
					semester VARCHAR(16) NOT NULL,
					intakeYear INT NOT NULL,
					totalPlacements INT NOT NULL DEFAULT 0,
					reservedPlacements INT NOT NULL DEFAULT 0,
					updatedByName VARCHAR(255) NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (semester, intakeYear),
					KEY mc_admission_intake_capacities_year_semester_idx (intakeYear, semester)
				) ENGINE=InnoDB {$charset}
				",
				"
				CREATE TABLE IF NOT EXISTS {$this->offer_reservations_table} (
					applicationId VARCHAR(191) NOT NULL,
					programmeCode VARCHAR(191) NOT NULL,
					semester VARCHAR(16) NOT NULL,
					intakeYear INT NOT NULL,
					status VARCHAR(16) NOT NULL DEFAULT 'active',
					generatedLetterId VARCHAR(191) NULL,
					reservedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					reservedByName VARCHAR(255) NOT NULL,
					releasedAt DATETIME(3) NULL,
					releasedByName VARCHAR(255) NULL,
					cancellationReason TEXT NULL,
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (applicationId),
					KEY mc_admission_offer_reservations_intake_status_idx (semester, intakeYear, status)
				) ENGINE=InnoDB {$charset}
				",
			);

			foreach ($statements as $statement) {
				// All identifiers are fixed plugin-owned table and column names.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
				if (false === $wpdb->query($statement)) {
					return;
				}
			}

			foreach (array($this->intake_capacities_table, $this->offer_reservations_table) as $table) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				if ($table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table))) {
					return;
				}
			}

			update_option('mc_admissions_intake_capacity_schema_version', self::INTAKE_CAPACITY_SCHEMA_VERSION, false);
		}

		public function activate() {
			$this->ensure_roles();
			global $wpdb;

			$charset = $wpdb->get_charset_collate();

			$statements = array(
				"
				CREATE TABLE IF NOT EXISTS {$this->applications_table} (
					id VARCHAR(191) NOT NULL,
					referenceCode VARCHAR(191) NOT NULL,
					wordpressUserId INT NULL,
					wordpressUsername VARCHAR(191) NULL,
					wordpressEmail VARCHAR(191) NULL,
					fullName VARCHAR(191) NOT NULL,
					passportNumber VARCHAR(191) NOT NULL,
					email VARCHAR(191) NOT NULL,
					phone VARCHAR(191) NOT NULL DEFAULT '',
					birthday VARCHAR(191) NOT NULL,
					address TEXT NOT NULL,
					city VARCHAR(191) NOT NULL,
					postalCode VARCHAR(191) NOT NULL,
					country VARCHAR(191) NOT NULL,
					gender VARCHAR(191) NOT NULL,
					semester VARCHAR(191) NOT NULL,
					year VARCHAR(191) NOT NULL,
					applicationRoute VARCHAR(191) NOT NULL DEFAULT 'standard',
					programmeCode VARCHAR(191) NOT NULL,
					programmeLabel VARCHAR(191) NOT NULL,
					agencyName VARCHAR(191) NOT NULL,
					consultantName VARCHAR(191) NOT NULL,
					consultantEmail VARCHAR(191) NULL,
					consultantPhone VARCHAR(191) NULL,
					submissionDate VARCHAR(191) NULL,
					tuitionAcknowledged BOOLEAN NOT NULL,
					offerTermsAcknowledged BOOLEAN NOT NULL,
					gdprAcknowledged BOOLEAN NOT NULL,
					isTestData BOOLEAN NOT NULL DEFAULT 0,
					status VARCHAR(191) NOT NULL DEFAULT 'Application in progress',
					workflowNote TEXT NULL,
					lastUpdatedByName VARCHAR(191) NULL,
					reviewSummary TEXT NULL,
					reviewerDecision VARCHAR(191) NOT NULL DEFAULT 'pending',
					decisionDueDate VARCHAR(191) NULL,
					offerIssuedDate VARCHAR(191) NULL,
					offerExpiryDate VARCHAR(191) NULL,
					offerConditionNote TEXT NULL,
					classesStartDate VARCHAR(191) NULL,
					tuitionFeeFirstYear VARCHAR(191) NULL,
					tuitionFeeFollowingYears VARCHAR(191) NULL,
					termBalanceApplies BOOLEAN NOT NULL DEFAULT 0,
					paymentStatus VARCHAR(191) NOT NULL DEFAULT 'awaiting-invoice',
					paymentAmount VARCHAR(191) NULL,
					paymentCurrency VARCHAR(191) NOT NULL DEFAULT 'EUR',
					paymentReference VARCHAR(191) NULL,
					paymentConfirmedDate VARCHAR(191) NULL,
					financeNote TEXT NULL,
					permitStatus VARCHAR(191) NOT NULL DEFAULT 'not-started',
					permitReference VARCHAR(191) NULL,
					permitSubmittedDate VARCHAR(191) NULL,
					permitDecisionDate VARCHAR(191) NULL,
					permitNote TEXT NULL,
					arrivalStatus VARCHAR(191) NOT NULL DEFAULT 'planning',
					travelDate VARCHAR(191) NULL,
					accommodationStatus VARCHAR(191) NULL,
					enrollmentStatus VARCHAR(191) NOT NULL DEFAULT 'pending',
					orientationDate VARCHAR(191) NULL,
					enrollmentNote TEXT NULL,
					lateArrivalReason TEXT NULL,
					source VARCHAR(191) NOT NULL DEFAULT 'mc-admissions-wordpress',
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					UNIQUE KEY mc_admission_applications_referenceCode_key (referenceCode),
					KEY mc_admission_applications_updatedAt_idx (updatedAt),
					KEY mc_admission_applications_user_updatedAt_idx (wordpressUserId, updatedAt)
				) {$charset}
				",
				"
				CREATE TABLE IF NOT EXISTS {$this->documents_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					type VARCHAR(191) NOT NULL,
					label VARCHAR(191) NOT NULL,
					isReady BOOLEAN NOT NULL DEFAULT FALSE,
					assessmentStatus VARCHAR(32) NOT NULL DEFAULT 'pending',
					assessmentRemark TEXT NULL,
					assessedAt DATETIME(3) NULL,
					assessedByName VARCHAR(191) NULL,
					uploadedUrl TEXT NULL,
					storedFilename VARCHAR(255) NULL,
					storageProvider VARCHAR(191) NULL DEFAULT 'microsoft-365',
					storageDriveId VARCHAR(191) NULL,
					storageItemId VARCHAR(191) NULL,
					storagePath TEXT NULL,
					storageWebUrl TEXT NULL,
					originalName VARCHAR(255) NULL,
					mimeType VARCHAR(191) NULL,
					fileSizeBytes INT NULL,
					uploadedAt VARCHAR(191) NULL,
					uploadedByName VARCHAR(191) NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					UNIQUE KEY mc_admission_documents_applicationId_type_key (applicationId, type),
					KEY mc_admission_documents_applicationId_idx (applicationId),
					KEY mc_admission_documents_application_ready_idx (applicationId, isReady)
				) {$charset}
				",
				"
				CREATE TABLE IF NOT EXISTS {$this->activities_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					kind VARCHAR(191) NOT NULL,
					title VARCHAR(191) NOT NULL,
					detail TEXT NULL,
					actorName VARCHAR(191) NOT NULL,
					actorRole VARCHAR(32) NOT NULL DEFAULT 'unknown',
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					KEY mc_admission_activities_applicationId_createdAt_idx (applicationId, createdAt),
					KEY mc_admission_activities_actorRole_createdAt_idx (actorRole, createdAt)
				) {$charset}
				",
				"
				CREATE TABLE IF NOT EXISTS {$this->settings_table} (
					settingKey VARCHAR(191) NOT NULL,
					settingValue LONGTEXT NULL,
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (settingKey)
				) {$charset}
				",
			"
				CREATE TABLE IF NOT EXISTS {$this->payments_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					amount VARCHAR(191) NOT NULL,
					currency VARCHAR(191) NOT NULL DEFAULT 'EUR',
					reference VARCHAR(191) NULL,
					swiftReference VARCHAR(191) NULL,
					confirmedDate VARCHAR(191) NULL,
					recordedByName VARCHAR(191) NOT NULL,
					note TEXT NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					KEY mc_admission_payments_applicationId_idx (applicationId, createdAt)
				) {$charset}
				",
			"
				CREATE TABLE IF NOT EXISTS {$this->migration_cases_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					packPreparedDate VARCHAR(191) NULL,
					packSubmittedDate VARCHAR(191) NULL,
					paymentReference VARCHAR(191) NULL,
					paymentDate VARCHAR(191) NULL,
					decisionDate VARCHAR(191) NULL,
					entryPermitExpiryDate VARCHAR(191) NULL,
					permitReference VARCHAR(191) NULL,
					note TEXT NULL,
					recordedByName VARCHAR(191) NOT NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					UNIQUE KEY mc_migration_cases_applicationId_key (applicationId)
				) {$charset}
				",
			"
				CREATE TABLE IF NOT EXISTS {$this->immigration_cases_table} (
					id VARCHAR(191) NOT NULL,
					applicationId VARCHAR(191) NOT NULL,
					arrivalDate VARCHAR(191) NULL,
					medicalCertDate VARCHAR(191) NULL,
					xRayDate VARCHAR(191) NULL,
					appointmentDate VARCHAR(191) NULL,
					paymentReference VARCHAR(191) NULL,
					insurancePolicyNumber VARCHAR(191) NULL,
					insuranceExpirationDate VARCHAR(191) NULL,
					pinkCardDate VARCHAR(191) NULL,
					enrollmentAgreementDate VARCHAR(191) NULL,
					note TEXT NULL,
					recordedByName VARCHAR(191) NOT NULL,
					createdAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					updatedAt DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
					PRIMARY KEY (id),
					UNIQUE KEY mc_immigration_cases_applicationId_key (applicationId)
				) {$charset}
				",
			);

			foreach ($statements as $statement) {
				$wpdb->query($statement); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}

			$this->ensure_finance_workspace_schema();
			$this->ensure_intake_capacity_schema();
		}

		private function admissions_role_definitions() {
			return array(
				'mc_agent' => __('MC Agent', 'mc-admissions-wordpress-backend'),
				'admissions-officer' => __('Admissions Officer', 'mc-admissions-wordpress-backend'),
				'finance-officer' => __('Finance Officer', 'mc-admissions-wordpress-backend'),
				'migration-officer' => __('Migration Officer', 'mc-admissions-wordpress-backend'),
				'immigration-officer' => __('Immigration Officer', 'mc-admissions-wordpress-backend'),
				'registrar' => __('Registrar', 'mc-admissions-wordpress-backend'),
			);
		}

		private function get_role_statuses() {
			$statuses = array();

			foreach ($this->admissions_role_definitions() as $slug => $label) {
				$role = get_role($slug);
				$statuses[$slug] = array(
					'slug' => $slug,
					'label' => $role ? $role->name : $label,
					'present' => (bool) ($role && $role->has_cap('read')),
				);
			}

			return $statuses;
		}

		public function ensure_roles() {
			foreach ($this->admissions_role_definitions() as $slug => $label) {
				$role = get_role($slug);

				if (!$role) {
					$role = add_role(
						$slug,
						$label,
						array(
							'read' => true,
						)
					);
				}

				if ($role && !$role->has_cap('read')) {
					$role->add_cap('read');
				}
			}
		}

		private function boot_update_checker() {
			if (!class_exists('YahnisElsts\PluginUpdateChecker\v5\PucFactory')) {
				return;
			}

			$token = $this->get_setting('github_token');

			if (empty($token)) {
				return;
			}

			$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
				'https://github.com/GeorgeWebDevCy/mc-admissions-wordpress-backend/',
				__FILE__,
				'mc-admissions-wordpress-backend'
			);

			$checker->setAuthentication($token);
			$checker->getVcsApi()->enableReleaseAssets(
				'/^mc-admissions-wordpress-backend\.zip$/',
				\YahnisElsts\PluginUpdateChecker\v5p6\Vcs\Api::REQUIRE_RELEASE_ASSETS
			);
		}

		public function normalize_update_package_paths($source, $remote_source = null, $upgrader = null, $hook_extra = null) {
			// This filter is global. Never alter packages uploaded through
			// Plugins > Add New or packages belonging to another plugin.
			if (
				!is_array($hook_extra)
				|| !isset($hook_extra['plugin'])
				|| plugin_basename(__FILE__) !== $hook_extra['plugin']
				|| (isset($hook_extra['action']) && 'install' === $hook_extra['action'])
			) {
				return $source;
			}

			if (!is_string($source) || !is_dir($source)) {
				return $source;
			}

			$base = rtrim($source, '/\\');
			$entries = glob($base . '/*');
			if (!is_array($entries) || empty($entries)) {
				return $source;
			}

			$has_package_marker = file_exists($base . '/mc-admissions-wordpress-backend.php')
				|| file_exists($base . '/mc-admissions-wordpress-backend/mc-admissions-wordpress-backend.php');
			$has_flattened_paths = false;

			foreach ($entries as $entry) {
				$name = basename($entry);
				if (false !== strpos($name, '\\')) {
					$has_flattened_paths = true;
					break;
				}
			}

			if (!$has_package_marker && !$has_flattened_paths) {
				return $source;
			}

			foreach ($entries as $entry) {
				$name = basename($entry);
				if (false === strpos($name, '\\')) {
					continue;
				}

				$relative = str_replace('\\', '/', $name);
				$relative = ltrim($relative, '/');
				if ('' === $relative || false !== strpos($relative, '../')) {
					continue;
				}

				$target = $base . '/' . $relative;
				$this->move_update_package_path($entry, $target);
			}

			$package_root = file_exists($base . '/mc-admissions-wordpress-backend.php')
				? $base
				: $base . '/mc-admissions-wordpress-backend';
			if (!file_exists($package_root . '/mc-admissions-wordpress-backend.php')) {
				return $source;
			}

			$installed_directory = dirname(plugin_basename(__FILE__));
			if ('.' === $installed_directory || '' === $installed_directory) {
				return trailingslashit($package_root);
			}

			if (basename($package_root) === $installed_directory) {
				// PUC compares this value to its canonical source with strict
				// string equality. Preserve the trailing slash so it does not try
				// to move an already-correct directory onto itself with overwrite.
				return trailingslashit($package_root);
			}

			$target = dirname($package_root) . '/' . $installed_directory;
			if (file_exists($target)) {
				global $wp_filesystem;
				if (!is_object($wp_filesystem) || !$wp_filesystem->delete($target, true)) {
					return trailingslashit($package_root);
				}
			}

			if (
				$this->move_update_package_path($package_root, $target)
				&& file_exists($target . '/mc-admissions-wordpress-backend.php')
			) {
				return trailingslashit($target);
			}

			return trailingslashit($package_root);
		}

		private function move_update_package_path($source, $target) {
			$parent = dirname($target);
			if (!is_dir($parent) && !wp_mkdir_p($parent)) {
				return false;
			}

			if (file_exists($target)) {
				return true;
			}

			if (@rename($source, $target)) {
				return true;
			}

			if (is_dir($source)) {
				if (!wp_mkdir_p($target)) {
					return false;
				}
				$children = glob(rtrim($source, '/\\') . '/*');
				if (is_array($children)) {
					foreach ($children as $child) {
						$this->move_update_package_path($child, $target . '/' . basename($child));
					}
				}
				@rmdir($source);
				return true;
			}

			if (is_file($source) && @copy($source, $target)) {
				@unlink($source);
				return true;
			}

			return false;
		}

		public function register_admin_menu() {
			add_options_page(
				'MC Admissions',
				'MC Admissions',
				'manage_options',
				'mc-admissions',
				array($this, 'render_admin_page')
			);
		}

		public function render_admin_page() {
			if (!current_user_can('manage_options')) {
				wp_die(esc_html__('You do not have permission to access this page.', 'mc-admissions-wordpress-backend'));
			}

			$saved = false;

			if ('POST' === $_SERVER['REQUEST_METHOD']) {
				check_admin_referer('mc_admissions_save_settings');

				$settings = array(
					'm365_tenant_id' => $this->posted_setting('m365_tenant_id'),
					'm365_client_id' => $this->posted_setting('m365_client_id'),
					'm365_client_secret' => $this->posted_setting('m365_client_secret'),
					'm365_drive_id' => $this->posted_setting('m365_drive_id'),
					'm365_document_root' => $this->posted_setting('m365_document_root', 'Admissions'),
					'github_token' => $this->posted_setting('github_token'),
				);

				foreach ($settings as $key => $value) {
					$this->save_setting($key, $value);
				}

				$release_notification_secret = $this->posted_setting(self::RELEASE_NOTIFICATION_SECRET_SETTING);
				if ('' !== $release_notification_secret) {
					$this->save_setting(self::RELEASE_NOTIFICATION_SECRET_SETTING, $release_notification_secret);
				}

				$saved = true;
			}

			$tenant_id = $this->get_setting('m365_tenant_id');
			$client_id = $this->get_setting('m365_client_id');
			$client_secret = $this->get_setting('m365_client_secret');
			$drive_id = $this->get_setting('m365_drive_id');
			$document_root = $this->get_setting('m365_document_root', 'Admissions');
			$github_token = $this->get_setting('github_token');
			$release_notification_secret_configured = '' !== $this->get_setting(self::RELEASE_NOTIFICATION_SECRET_SETTING);
			$role_statuses = array_values($this->get_role_statuses());
			$missing_roles = array();
			$available_roles = array();

			foreach ($role_statuses as $role_status) {
				if (!empty($role_status['present'])) {
					$available_roles[] = $role_status['label'] . ' (' . $role_status['slug'] . ')';
				} else {
					$missing_roles[] = $role_status['label'] . ' (' . $role_status['slug'] . ')';
				}
			}

			$roles_ready = empty($missing_roles);
			?>
			<div class="wrap">
				<h1><?php echo esc_html__('MC Admissions Settings', 'mc-admissions-wordpress-backend'); ?></h1>
				<p><?php echo esc_html__('Store the Microsoft 365 document settings here so the desktop app never needs the SharePoint credentials locally.', 'mc-admissions-wordpress-backend'); ?></p>

				<?php if ($saved) : ?>
					<div class="notice notice-success is-dismissible">
						<p><?php echo esc_html__('Settings saved.', 'mc-admissions-wordpress-backend'); ?></p>
					</div>
				<?php endif; ?>

				<div class="notice <?php echo $roles_ready ? 'notice-success' : 'notice-warning'; ?>">
					<p>
						<strong><?php echo esc_html__('Admissions roles:', 'mc-admissions-wordpress-backend'); ?></strong>
						<?php
						echo $roles_ready
							? esc_html__('All admissions roles are ready in WordPress.', 'mc-admissions-wordpress-backend')
							: esc_html__('Some admissions roles are missing. Deactivate and reactivate the plugin or update it to the latest version.', 'mc-admissions-wordpress-backend');
						?>
					</p>
					<p>
						<?php
						echo $roles_ready
							? esc_html__('Available roles: ', 'mc-admissions-wordpress-backend') . esc_html(implode(', ', $available_roles))
							: esc_html__('Missing roles: ', 'mc-admissions-wordpress-backend') . esc_html(implode(', ', $missing_roles));
						?>
					</p>
					<p>
						<?php echo esc_html__('Give every external agent their own WordPress user with the mc_agent role, and assign internal staff to the matching admissions office roles before testing the live desktop workflow.', 'mc-admissions-wordpress-backend'); ?>
					</p>
				</div>

				<form method="post">
					<?php wp_nonce_field('mc_admissions_save_settings'); ?>
					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><label for="m365_tenant_id"><?php echo esc_html__('Microsoft 365 Tenant ID', 'mc-admissions-wordpress-backend'); ?></label></th>
								<td><input name="m365_tenant_id" id="m365_tenant_id" type="text" class="regular-text" value="<?php echo esc_attr($tenant_id); ?>" autocomplete="off" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="m365_client_id"><?php echo esc_html__('Microsoft 365 Client ID', 'mc-admissions-wordpress-backend'); ?></label></th>
								<td><input name="m365_client_id" id="m365_client_id" type="text" class="regular-text" value="<?php echo esc_attr($client_id); ?>" autocomplete="off" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="m365_client_secret"><?php echo esc_html__('Microsoft 365 Client Secret', 'mc-admissions-wordpress-backend'); ?></label></th>
								<td><input name="m365_client_secret" id="m365_client_secret" type="password" class="regular-text" value="<?php echo esc_attr($client_secret); ?>" autocomplete="new-password" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="m365_drive_id"><?php echo esc_html__('SharePoint Drive ID', 'mc-admissions-wordpress-backend'); ?></label></th>
								<td><input name="m365_drive_id" id="m365_drive_id" type="text" class="regular-text" value="<?php echo esc_attr($drive_id); ?>" autocomplete="off" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="m365_document_root"><?php echo esc_html__('Document Root Folder', 'mc-admissions-wordpress-backend'); ?></label></th>
								<td><input name="m365_document_root" id="m365_document_root" type="text" class="regular-text" value="<?php echo esc_attr($document_root); ?>" autocomplete="off" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="github_token"><?php echo esc_html__('GitHub Token (plugin auto-update)', 'mc-admissions-wordpress-backend'); ?></label></th>
								<td>
									<input name="github_token" id="github_token" type="password" class="regular-text" value="<?php echo esc_attr($github_token); ?>" autocomplete="new-password" />
									<p class="description"><?php echo esc_html__('Personal access token with read access to the private GitHub repository. Used by the auto-update checker to fetch new plugin releases.', 'mc-admissions-wordpress-backend'); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="release_notification_secret"><?php echo esc_html__('Desktop Release Notification Secret', 'mc-admissions-wordpress-backend'); ?></label></th>
								<td>
									<input name="release_notification_secret" id="release_notification_secret" type="password" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo esc_attr($release_notification_secret_configured ? __('Configured - enter a new value to rotate', 'mc-admissions-wordpress-backend') : __('Enter the GitHub Actions webhook secret', 'mc-admissions-wordpress-backend')); ?>" />
									<p class="description"><?php echo esc_html__('Shared HMAC secret for signed desktop release notifications. Use the same value in the app release workflow. Leaving this field blank preserves the configured secret.', 'mc-admissions-wordpress-backend'); ?></p>
								</td>
							</tr>
						</tbody>
					</table>
					<?php submit_button(__('Save settings', 'mc-admissions-wordpress-backend')); ?>
				</form>
			</div>
			<?php
		}

		public function register_rest_routes() {
			register_rest_route(
				self::API_NAMESPACE,
				'/health',
				array(
					'methods' => WP_REST_Server::READABLE,
					'callback' => array($this, 'rest_health'),
					'permission_callback' => '__return_true',
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/session',
				array(
					'methods' => WP_REST_Server::READABLE,
					'callback' => array($this, 'rest_session'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/account/password',
				array(
					'methods' => 'PUT',
					'callback' => array($this, 'rest_change_password'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/email',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_send_email'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/release-notification',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_release_notification'),
					'permission_callback' => '__return_true',
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_list_applications'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_save_application'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => 'PATCH',
						'callback' => array($this, 'rest_update_workflow'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/passport-check',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_check_application_passport'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/notification-events',
				array(
					'methods' => WP_REST_Server::READABLE,
					'callback' => array($this, 'rest_notification_events'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/intake-capacities',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_list_intake_capacities'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => 'PUT',
						'callback' => array($this, 'rest_save_intake_capacity'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/intake-capacities/(?P<semester>spring|summer|fall)/(?P<intake_year>[0-9]{4})',
				array(
					'methods' => 'DELETE',
					'callback' => array($this, 'rest_delete_intake_capacity'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/library',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_get_document_library'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/agent-media',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_list_agent_media'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_upload_agent_media'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/agent-media/(?P<media_id>[A-Za-z0-9_-]+)/file',
				array(
					'methods' => WP_REST_Server::READABLE,
					'callback' => array($this, 'rest_download_agent_media'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_get_application'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => 'PATCH',
						'callback' => array($this, 'rest_update_operations'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/reassign-agent',
				array(
					'methods' => 'PATCH',
					'callback' => array($this, 'rest_reassign_application_agent'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/finance',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_record_finance_workspace'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/communications',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_record_finance_communication'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/pending-message',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_send_pending_review_message'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/rejection',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_reject_review_application'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/documents',
				array(
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_upload_document'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => 'PATCH',
						'callback' => array($this, 'rest_update_document_assessments'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => 'DELETE',
						'callback' => array($this, 'rest_delete_document'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/documents/(?P<document_id>[A-Za-z0-9_-]+)/file',
				array(
					'methods' => WP_REST_Server::READABLE,
					'callback' => array($this, 'rest_download_document_file'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/letters',
				array(
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_generate_admission_letter'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => 'PATCH',
						'callback' => array($this, 'rest_update_admission_letter_draft'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/letters/(?P<letter_id>[A-Za-z0-9_-]+)/file',
				array(
					'methods' => WP_REST_Server::READABLE,
					'callback' => array($this, 'rest_download_generated_letter_file'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/offer-cancellation',
				array(
					'methods' => WP_REST_Server::CREATABLE,
					'callback' => array($this, 'rest_cancel_offer_placement'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/payments',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_list_payments'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_create_payment'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/migration',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_get_migration_case'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_upsert_migration_case'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/applications/(?P<application_id>[A-Za-z0-9_-]+)/immigration',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_get_immigration_case'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_upsert_immigration_case'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/agents',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_list_agents'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => WP_REST_Server::CREATABLE,
						'callback' => array($this, 'rest_create_agent'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/agents/manage',
				array(
					'methods' => WP_REST_Server::READABLE,
					'callback' => array($this, 'rest_manage_agents'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/agents/(?P<agent_id>[0-9]+)/status',
				array(
					'methods' => 'PATCH',
					'callback' => array($this, 'rest_update_agent_status'),
					'permission_callback' => array($this, 'permission_authenticated'),
				)
			);

			register_rest_route(
				self::API_NAMESPACE,
				'/profile',
				array(
					array(
						'methods' => WP_REST_Server::READABLE,
						'callback' => array($this, 'rest_get_profile'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
					array(
						'methods' => 'PUT',
						'callback' => array($this, 'rest_save_profile'),
						'permission_callback' => array($this, 'permission_authenticated'),
					),
				)
			);
		}

		public function send_rest_cors_headers($served, $result, $request, $server) {
			$origin = get_http_origin();

			if (!$origin || !$this->is_allowed_origin($origin)) {
				return $served;
			}

			header('Access-Control-Allow-Origin: ' . esc_url_raw($origin));
			header('Access-Control-Allow-Credentials: true');
			header('Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce');
			header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
			header('Vary: Origin');

			if ('OPTIONS' === strtoupper($_SERVER['REQUEST_METHOD'])) {
				status_header(204);
				return true;
			}

			return $served;
		}

		public function disable_mc_admissions_rest_cache($result, $server, $request) {
			if (!$this->is_mc_admissions_rest_request($request)) {
				return $result;
			}

			if (!defined('DONOTCACHEPAGE')) {
				define('DONOTCACHEPAGE', true);
			}

			do_action(
				'litespeed_control_set_nocache',
				'Authenticated MC Admissions REST responses must never be cached.'
			);

			if (function_exists('nocache_headers')) {
				nocache_headers();
			}

			if (!headers_sent()) {
				header('X-LiteSpeed-Cache-Control: no-cache', true);
				header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true);
				header('Pragma: no-cache', true);
				header('Expires: Wed, 11 Jan 1984 05:00:00 GMT', true);
			}

			return $result;
		}

		public function add_mc_admissions_rest_no_cache_headers($response, $server, $request) {
			if (
				!$this->is_mc_admissions_rest_request($request) ||
				!is_object($response) ||
				!method_exists($response, 'header')
			) {
				return $response;
			}

			$response->header('X-LiteSpeed-Cache-Control', 'no-cache');
			$response->header('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
			$response->header('Pragma', 'no-cache');
			$response->header('Expires', 'Wed, 11 Jan 1984 05:00:00 GMT');

			return $response;
		}

		private function is_mc_admissions_rest_request($request) {
			if (!is_object($request) || !method_exists($request, 'get_route')) {
				return false;
			}

			$route = (string) $request->get_route();
			$namespace = '/' . trim(self::API_NAMESPACE, '/');

			return $namespace === $route || 0 === strpos($route, $namespace . '/');
		}

		public function permission_authenticated() {
			if (!is_user_logged_in()) {
				return new WP_Error(
					'mc_admissions_not_authenticated',
					'Authentication required.',
					array('status' => 401)
				);
			}

			$current_user = wp_get_current_user();
			if ($this->is_deactivated_external_agent($current_user)) {
				return $this->deactivated_agent_error();
			}

			return true;
		}

		public function block_deactivated_agent_authentication($user, $_username = '', $_password = '') {
			if (is_wp_error($user) || !is_object($user) || empty($user->ID)) {
				return $user;
			}

			return $this->is_deactivated_external_agent($user)
				? $this->deactivated_agent_error()
				: $user;
		}

		public function add_jwt_auth_epoch_claim($token, $user = null) {
			if (!is_array($token)) {
				return $token;
			}

			$user_id = is_object($user) && !empty($user->ID)
				? (int) $user->ID
				: $this->jwt_payload_user_id($token);
			if ($user_id <= 0) {
				return $token;
			}

			$token[self::AUTH_EPOCH_CLAIM] = $this->auth_epoch_for_user($user_id);

			return $token;
		}

		public function advance_auth_epoch_after_password_change($_password, $user_id, $_old_user_data = null) {
			$user_id = (int) $user_id;
			if ($user_id <= 0) {
				return;
			}

			if (!empty($this->password_epoch_preadvanced_user_ids[$user_id])) {
				return;
			}

			$current_epoch = $this->auth_epoch_for_user($user_id);
			update_user_meta($user_id, self::AUTH_EPOCH_META_KEY, $current_epoch + 1);
		}

		public function enforce_jwt_auth_epoch($user_id) {
			$this->jwt_auth_epoch_error = null;
			$bearer_token = $this->bearer_token_from_request();
			if (null === $bearer_token || (int) $user_id <= 0) {
				return $user_id;
			}

			$payload = $this->decode_validated_jwt_payload($bearer_token);
			$resolved_user_id = (int) $user_id;
			if (!is_array($payload) || $this->jwt_payload_user_id($payload) !== $resolved_user_id) {
				$this->jwt_auth_epoch_error = $this->revoked_session_error();
				return false;
			}

			$resolved_user = get_userdata($resolved_user_id);
			if ($this->is_deactivated_external_agent($resolved_user)) {
				$this->jwt_auth_epoch_error = $this->deactivated_agent_error();
				return false;
			}

			$token_epoch = 0;
			if (array_key_exists(self::AUTH_EPOCH_CLAIM, $payload)) {
				$claim = $payload[self::AUTH_EPOCH_CLAIM];
				if (
					!(is_int($claim) && $claim >= 0)
					&& !(is_string($claim) && ctype_digit($claim))
				) {
					$this->jwt_auth_epoch_error = $this->revoked_session_error();
					return false;
				}

				$token_epoch = (int) $claim;
			}

			if ($token_epoch !== $this->auth_epoch_for_user($resolved_user_id)) {
				$this->jwt_auth_epoch_error = $this->revoked_session_error();
				return false;
			}

			return $user_id;
		}

		public function surface_jwt_auth_epoch_error($result) {
			if ($result instanceof WP_Error) {
				return $result;
			}

			if ($this->jwt_auth_epoch_error instanceof WP_Error) {
				return $this->jwt_auth_epoch_error;
			}

			// Application Passwords and other WordPress authentication mechanisms may
			// resolve a user without passing through the JWT epoch filter. Enforce the
			// account status at the common REST boundary as well so deactivation applies
			// to every REST route, not only this plugin's namespace.
			$current_user = wp_get_current_user();
			return $this->is_deactivated_external_agent($current_user)
				? $this->deactivated_agent_error()
				: $result;
		}

		private function auth_epoch_for_user($user_id) {
			$stored_epoch = get_user_meta((int) $user_id, self::AUTH_EPOCH_META_KEY, true);

			return is_numeric($stored_epoch) ? max(0, (int) $stored_epoch) : 0;
		}

		private function bearer_token_from_request() {
			$authorization = isset($_SERVER['HTTP_AUTHORIZATION'])
				? (string) $_SERVER['HTTP_AUTHORIZATION']
				: (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])
					? (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
					: '');

			if (!preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $matches)) {
				return null;
			}

			return $matches[1];
		}

		private function jwt_payload_user_id($payload) {
			$user_id = is_array($payload)
				&& isset($payload['data'])
				&& is_array($payload['data'])
				&& isset($payload['data']['user'])
				&& is_array($payload['data']['user'])
				&& isset($payload['data']['user']['id'])
					? $payload['data']['user']['id']
					: null;

			return is_numeric($user_id) && (int) $user_id > 0 ? (int) $user_id : 0;
		}

		private function decode_validated_jwt_payload($token) {
			$parts = explode('.', (string) $token);
			if (3 !== count($parts) || strlen($parts[1]) > 16384) {
				return null;
			}

			$encoded_payload = strtr($parts[1], '-_', '+/');
			$remainder = strlen($encoded_payload) % 4;
			if (1 === $remainder) {
				return null;
			}

			if ($remainder > 0) {
				$encoded_payload .= str_repeat('=', 4 - $remainder);
			}

			$decoded_payload = base64_decode($encoded_payload, true);
			if (false === $decoded_payload) {
				return null;
			}

			$payload = json_decode($decoded_payload, true);

			return is_array($payload) ? $payload : null;
		}

		private function revoked_session_error() {
			return new WP_Error(
				'mc_admissions_session_revoked',
				'Your session has expired. Please sign in again.',
				array('status' => 401)
			);
		}

		private function deactivated_agent_error() {
			return new WP_Error(
				'mc_admissions_agent_deactivated',
				'This agency account has been deactivated. Contact an administrator.',
				array('status' => 403)
			);
		}

		public function rest_health() {
			$role_statuses = $this->get_role_statuses();
			$missing_roles = array();

			foreach ($role_statuses as $role_status) {
				if (empty($role_status['present'])) {
					$missing_roles[] = $role_status['slug'];
				}
			}

			$roles_ready = empty($missing_roles);
			$recent_post = get_posts(
				array(
					'numberposts' => 1,
					'post_status' => 'publish',
					'orderby' => 'date',
					'order' => 'DESC',
				)
			);

			$post = !empty($recent_post) ? $recent_post[0] : null;
			$agent_role = isset($role_statuses['mc_agent']) ? $role_statuses['mc_agent'] : array(
				'slug' => 'mc_agent',
				'label' => 'MC Agent',
				'present' => false,
			);

			return new WP_REST_Response(
				array(
					'ok' => (bool) $roles_ready,
					'apiBaseUrl' => untrailingslashit(rest_url()),
					'checkedAt' => gmdate('c'),
					'site' => array(
						'name' => get_bloginfo('name'),
						'description' => get_bloginfo('description'),
						'url' => home_url('/'),
						'home' => home_url('/'),
						'namespaceCount' => count(rest_get_server()->get_namespaces()),
						'hasJwtAuth' => in_array('jwt-auth/v1', rest_get_server()->get_namespaces(), true),
						'hasFluentFormApi' => in_array('fluentform/v1', rest_get_server()->get_namespaces(), true),
					),
					'samplePost' => $post
						? array(
							'id' => (int) $post->ID,
							'date' => get_post_time('c', true, $post),
							'slug' => $post->post_name,
							'title' => get_the_title($post),
						)
						: null,
					'backend' => array(
						'namespace' => self::API_NAMESPACE,
						'agentRole' => $agent_role,
						'workspaceRoles' => array_values($role_statuses),
					),
					'error' => $roles_ready
						? null
						: 'The following WordPress roles are missing: ' . implode(', ', $missing_roles) . '. Reactivate the MC Admissions plugin or update it to the latest version.',
				),
				200
			);
		}

		public function rest_session() {
			return new WP_REST_Response(
				array(
					'ok' => true,
					'source' => 'wordpress-jwt',
					'user' => $this->current_session_user(),
				),
				200
			);
		}

		public function rest_change_password(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (
				!is_array($params)
				|| !isset($params['currentPassword'], $params['newPassword'], $params['confirmPassword'])
				|| !is_string($params['currentPassword'])
				|| !is_string($params['newPassword'])
				|| !is_string($params['confirmPassword'])
				|| '' === $params['currentPassword']
				|| '' === $params['newPassword']
				|| '' === $params['confirmPassword']
			) {
				return $this->password_response(
					false,
					'Current password, new password, and password confirmation are required.',
					400
				);
			}

			$current_password = $params['currentPassword'];
			$new_password = $params['newPassword'];
			$confirm_password = $params['confirmPassword'];
			if (
				strlen($current_password) > 4096
				|| strlen($new_password) > 4096
				|| strlen($confirm_password) > 4096
			) {
				return $this->password_response(false, 'Password fields must not exceed 4096 characters.', 400);
			}

			if ($new_password !== $confirm_password) {
				return $this->password_response(false, 'New password and confirmation do not match.', 400);
			}

			$password_length = function_exists('mb_strlen')
				? mb_strlen($new_password)
				: strlen($new_password);
			if ($password_length < 12) {
				return $this->password_response(false, 'New password must contain at least 12 characters.', 400);
			}

			$current_user = wp_get_current_user();
			$user_id = isset($current_user->ID) ? (int) $current_user->ID : 0;
			$current_hash = isset($current_user->user_pass) ? (string) $current_user->user_pass : '';

			if ($user_id <= 0 || '' === $current_hash) {
				return $this->password_response(false, 'Authentication required.', 401);
			}

			$failed_attempts = $this->failed_password_attempt_count($user_id);
			if ($failed_attempts >= self::PASSWORD_ATTEMPT_LIMIT) {
				return $this->password_response(
					false,
					'Too many unsuccessful password attempts. Please try again later.',
					429
				);
			}

			if (!wp_check_password($current_password, $current_hash, $user_id)) {
				$failed_attempts = $this->record_failed_password_attempt($user_id, $failed_attempts);
				if ($failed_attempts >= self::PASSWORD_ATTEMPT_LIMIT) {
					return $this->password_response(
						false,
						'Too many unsuccessful password attempts. Please try again later.',
						429
					);
				}

				return $this->password_response(false, 'Current password is incorrect.', 400);
			}

			if (wp_check_password($new_password, $current_hash, $user_id)) {
				return $this->password_response(
					false,
					'New password must be different from the current password.',
					400
				);
			}

			$current_epoch = $this->auth_epoch_for_user($user_id);
			$next_epoch = $current_epoch + 1;
			update_user_meta($user_id, self::AUTH_EPOCH_META_KEY, $next_epoch);
			if ($this->auth_epoch_for_user($user_id) !== $next_epoch) {
				return $this->password_response(
					false,
					'Password could not be changed. Please try again.',
					500
				);
			}

			$this->password_epoch_preadvanced_user_ids[$user_id] = true;
			try {
				wp_set_password($new_password, $user_id);
				$updated_user = get_userdata($user_id);
				$updated_hash = is_object($updated_user) && isset($updated_user->user_pass)
					? (string) $updated_user->user_pass
					: '';
				if (
					'' === $updated_hash
					|| !wp_check_password($new_password, $updated_hash, $user_id)
				) {
					return $this->password_response(
						false,
						'Password could not be changed. Please try again.',
						500
					);
				}

				WP_Session_Tokens::get_instance($user_id)->destroy_all();
				wp_clear_auth_cookie();
			} catch (Throwable $error) {
				return $this->password_response(
					false,
					'Password could not be changed. Please try again.',
					500
				);
			} finally {
				unset($this->password_epoch_preadvanced_user_ids[$user_id]);
			}

			delete_transient($this->password_attempt_transient_key($user_id));

			return $this->password_response(true, 'Password changed successfully.', 200);
		}


		private function release_notification_error_response($code, $message, $status, $tag = null, $sent_count = 0, $failed_count = 0, $response_status = 'rejected') {
			return new WP_REST_Response(
				array(
					'ok' => false,
					'duplicate' => false,
					'status' => (string) $response_status,
					'tag' => $tag,
					'sentCount' => max(0, (int) $sent_count),
					'failedCount' => max(0, (int) $failed_count),
					'code' => (string) $code,
					'error' => (string) $message,
				),
				(int) $status
			);
		}

		private function release_notification_success_response($status, $tag, $duplicate, $sent_count = 0, $failed_count = 0, $http_status = 200) {
			return new WP_REST_Response(
				array(
					'ok' => true,
					'duplicate' => (bool) $duplicate,
					'status' => (string) $status,
					'tag' => (string) $tag,
					'sentCount' => max(0, (int) $sent_count),
					'failedCount' => max(0, (int) $failed_count),
				),
				(int) $http_status
			);
		}

		private function release_notification_state_key($repository, $tag) {
			return self::RELEASE_NOTIFICATION_STATE_PREFIX . substr(
				hash('sha256', (string) $repository . ':' . (string) $tag),
				0,
				48
			);
		}

		private function release_notification_lock_name($repository, $tag) {
			return self::RELEASE_NOTIFICATION_LOCK_PREFIX . substr(
				hash('sha256', (string) $repository . ':' . (string) $tag),
				0,
				32
			);
		}

		private function acquire_release_notification_lock($lock_name) {
			global $wpdb;

			$acquired = $wpdb->get_var(
				$wpdb->prepare('SELECT GET_LOCK(%s, 0)', (string) $lock_name)
			);

			return 1 === (int) $acquired;
		}

		private function release_release_notification_lock($lock_name) {
			global $wpdb;

			$wpdb->get_var(
				$wpdb->prepare('SELECT RELEASE_LOCK(%s)', (string) $lock_name)
			);
		}

		private function read_release_notification_state($state_key, $repository, $tag) {
			$empty_state = array(
				'repository' => (string) $repository,
				'tag' => (string) $tag,
				'complete' => false,
				'sentEmails' => array(),
				'attemptCount' => 0,
				'lastDeliveryId' => null,
				'updatedAt' => null,
			);
			$encoded = $this->get_setting($state_key);
			if ('' === $encoded) {
				return $empty_state;
			}

			$decoded = json_decode($encoded, true);
			if (
				!is_array($decoded)
				|| (string) ($decoded['repository'] ?? '') !== (string) $repository
				|| (string) ($decoded['tag'] ?? '') !== (string) $tag
			) {
				return $empty_state;
			}

			$sent_emails = array();
			foreach ((array) ($decoded['sentEmails'] ?? array()) as $email) {
				$email = sanitize_email((string) $email);
				if (is_email($email)) {
					$sent_emails[strtolower($email)] = true;
				}
			}

			return array(
				'repository' => (string) $repository,
				'tag' => (string) $tag,
				'complete' => !empty($decoded['complete']),
				'sentEmails' => array_keys($sent_emails),
				'attemptCount' => max(0, (int) ($decoded['attemptCount'] ?? 0)),
				'lastDeliveryId' => isset($decoded['lastDeliveryId'])
					? sanitize_text_field((string) $decoded['lastDeliveryId'])
					: null,
				'updatedAt' => isset($decoded['updatedAt'])
					? sanitize_text_field((string) $decoded['updatedAt'])
					: null,
			);
		}

		private function save_release_notification_state($state_key, $state) {
			$encoded = wp_json_encode($state);
			if (!is_string($encoded) || '' === $encoded) {
				return false;
			}

			return $this->save_setting($state_key, $encoded);
		}

		private function desktop_release_notification_payload($tag) {
			$marker = 'MC Admissions desktop update ' . (string) $tag . ' is available';
			$message = array(
				$marker . '.',
				'The app checks for updates automatically. When the update-ready prompt appears, choose Restart now to install it.',
			);

			return array(
				'roles' => array(
					'administrator',
					'admissions-officer',
					'finance-officer',
					'migration-officer',
					'immigration-officer',
					'registrar',
				),
				'to' => array(
					array(
						'email' => self::PRESIDENT_ACTIVITY_ALERT_EMAIL,
						'name' => self::PRESIDENT_ACTIVITY_ALERT_NAME,
					),
				),
				'subject' => $marker,
				'message' => implode("\n", $message),
			);
		}

		public function rest_release_notification(WP_REST_Request $request) {
			$secret = $this->get_setting(self::RELEASE_NOTIFICATION_SECRET_SETTING);
			if ('' === $secret) {
				return $this->release_notification_error_response(
					'release_notification_not_configured',
					'Desktop release notifications are not configured.',
					503
				);
			}

			$raw_body = (string) $request->get_body();
			if ('' === $raw_body) {
				return $this->release_notification_error_response(
					'empty_payload',
					'Release notification payload is required.',
					400
				);
			}
			if (strlen($raw_body) > 1024 * 1024) {
				return $this->release_notification_error_response(
					'payload_too_large',
					'Release notification payload is too large.',
					413
				);
			}

			$signature = strtolower(trim((string) $request->get_header('x-hub-signature-256')));
			$expected_signature = 'sha256=' . hash_hmac('sha256', $raw_body, $secret);
			if (
				1 !== preg_match('/^sha256=[a-f0-9]{64}$/', $signature)
				|| !hash_equals($expected_signature, $signature)
			) {
				return $this->release_notification_error_response(
					'invalid_signature',
					'Release notification signature is invalid.',
					401
				);
			}

			if ('release' !== strtolower(trim((string) $request->get_header('x-github-event')))) {
				return $this->release_notification_error_response(
					'invalid_event',
					'Only published release events are accepted.',
					400
				);
			}

			$params = json_decode($raw_body, true);
			if (!is_array($params)) {
				return $this->release_notification_error_response(
					'invalid_json',
					'Release notification payload must be valid JSON.',
					400
				);
			}
			if ('published' !== (string) ($params['action'] ?? '')) {
				return $this->release_notification_error_response(
					'invalid_action',
					'Only the published release action is accepted.',
					400
				);
			}

			$repository = isset($params['repository']) && is_array($params['repository'])
				? $params['repository']
				: array();
			$repository_name = (string) ($repository['full_name'] ?? '');
			if (self::DESKTOP_RELEASE_REPOSITORY !== $repository_name) {
				return $this->release_notification_error_response(
					'invalid_repository',
					'Release notification repository is not allowed.',
					400
				);
			}

			$release = isset($params['release']) && is_array($params['release'])
				? $params['release']
				: array();
			$tag = (string) ($release['tag_name'] ?? '');
			if (1 !== preg_match('/^v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/', $tag)) {
				return $this->release_notification_error_response(
					'invalid_tag',
					'Release tag must use semantic vX.Y.Z format.',
					400,
					$tag ?: null
				);
			}
			if (
				!array_key_exists('draft', $release)
				|| false !== $release['draft']
				|| !array_key_exists('prerelease', $release)
				|| false !== $release['prerelease']
			) {
				return $this->release_notification_error_response(
					'invalid_release_state',
					'Draft and prerelease builds are not eligible for staff notification.',
					400,
					$tag
				);
			}

			$version = substr($tag, 1);
			$required_assets = array(
				'mc-admissions-' . $version . '-win-x64.exe',
				'mc-admissions-' . $version . '-win-x64.exe.blockmap',
				'latest.yml',
			);
			$asset_names = array();
			foreach ((array) ($release['assets'] ?? array()) as $asset) {
				if (is_array($asset) && isset($asset['name'])) {
					$asset_names[] = (string) $asset['name'];
				}
			}
			$missing_assets = array_values(array_diff($required_assets, array_unique($asset_names)));
			if (!empty($missing_assets)) {
				return $this->release_notification_error_response(
					'missing_release_assets',
					'Release notification is missing required Windows update assets.',
					400,
					$tag
				);
			}

			$state_key = $this->release_notification_state_key($repository_name, $tag);
			$lock_name = $this->release_notification_lock_name($repository_name, $tag);
			if (!$this->acquire_release_notification_lock($lock_name)) {
				return $this->release_notification_error_response(
					'release_notification_in_progress',
					'This release notification is already being processed.',
					409,
					$tag
				);
			}

			try {
				$state = $this->read_release_notification_state($state_key, $repository_name, $tag);
				if (!empty($state['complete'])) {
					return $this->release_notification_success_response('duplicate', $tag, true);
				}

				$payload = $this->desktop_release_notification_payload($tag);
				$recipients = $this->resolve_email_recipients($payload);
				if (empty($recipients)) {
					return $this->release_notification_error_response(
						'no_release_recipients',
						'No internal release notification recipients were found.',
						502,
						$tag
					);
				}

				$sent_email_map = array();
				foreach ((array) $state['sentEmails'] as $sent_email) {
					$sent_email_map[strtolower((string) $sent_email)] = true;
				}
				$pending_recipients = array_values(
					array_filter(
						$recipients,
						static function ($recipient) use ($sent_email_map) {
							return empty($sent_email_map[strtolower((string) $recipient['email'])]);
						}
					)
				);
				if (empty($pending_recipients)) {
					$state['complete'] = true;
					$state['updatedAt'] = current_time('mysql', true);
					if (!$this->save_release_notification_state($state_key, $state)) {
						return $this->release_notification_error_response(
							'idempotency_storage_failed',
							'Release notification state could not be saved.',
							503,
							$tag
						);
					}
					return $this->release_notification_success_response('duplicate', $tag, true);
				}

				$state['attemptCount'] = max(0, (int) $state['attemptCount']) + 1;
				$state['lastDeliveryId'] = substr(
					sanitize_text_field((string) $request->get_header('x-github-delivery')),
					0,
					191
				);
				$state['updatedAt'] = current_time('mysql', true);
				if (!$this->save_release_notification_state($state_key, $state)) {
					return $this->release_notification_error_response(
						'idempotency_storage_failed',
						'Release notification state could not be saved.',
						503,
						$tag
					);
				}

				$headers = array('Content-Type: text/html; charset=UTF-8');
				$html_message = $this->build_email_message($payload['message']);
				$sent_count = 0;
				$failed_count = 0;

				foreach ($pending_recipients as $recipient) {
					try {
						$delivered = wp_mail(
							array($recipient['email']),
							$payload['subject'],
							$html_message,
							$headers
						);
					} catch (Throwable $mail_error) {
						$delivered = false;
					}

					if (!$delivered) {
						$failed_count++;
						continue;
					}

					$sent_count++;
					$sent_email_map[strtolower((string) $recipient['email'])] = true;
					$state['sentEmails'] = array_keys($sent_email_map);
					$state['updatedAt'] = current_time('mysql', true);
					if (!$this->save_release_notification_state($state_key, $state)) {
						return $this->release_notification_error_response(
							'idempotency_storage_failed',
							'Release notification state could not be saved.',
							503,
							$tag,
							$sent_count,
							count($pending_recipients) - $sent_count
						);
					}
				}

				$state['complete'] = 0 === $failed_count;
				$state['updatedAt'] = current_time('mysql', true);
				if (!$this->save_release_notification_state($state_key, $state)) {
					return $this->release_notification_error_response(
						'idempotency_storage_failed',
						'Release notification state could not be saved.',
						503,
						$tag,
						$sent_count,
						$failed_count
					);
				}

				if (0 === $failed_count) {
					return $this->release_notification_success_response(
						'sent',
						$tag,
						false,
						$sent_count,
						0
					);
				}

				return $this->release_notification_error_response(
					$sent_count > 0 ? 'release_notification_partial' : 'release_notification_failed',
					$sent_count > 0
						? 'Desktop release notification was only partially delivered.'
						: 'Desktop release notification could not be delivered.',
					502,
					$tag,
					$sent_count,
					$failed_count,
					$sent_count > 0 ? 'partial' : 'failed'
				);
			} finally {
				$this->release_release_notification_lock($lock_name);
			}
		}

		public function rest_send_email(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (!is_array($params)) {
				return $this->json_error_response('Email payload is required.', 400);
			}

			$subject = isset($params['subject']) ? sanitize_text_field((string) $params['subject']) : '';
			$message = isset($params['message']) ? (string) $params['message'] : '';

			if ('' === $subject || '' === trim($message)) {
				return $this->json_error_response('Email subject and message are required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$params = $this->authorize_external_agent_email_payload($params, $user);
				$recipients = $this->resolve_email_recipients($params);

				if (empty($recipients)) {
					return $this->json_error_response('No valid email recipients were found.', 400);
				}

				$attachments = $this->create_email_attachments(
					isset($params['attachments']) && is_array($params['attachments'])
						? $params['attachments']
						: array()
				);
				$headers = array('Content-Type: text/html; charset=UTF-8');

				if (!empty($user['email']) && is_email($user['email'])) {
					$headers[] = sprintf(
						'Reply-To: %s <%s>',
						$this->sanitize_mail_header_name($user['name']),
						$user['email']
					);
				}

				$html_message = $this->build_email_message(
					$message,
					isset($params['application']) && is_array($params['application']) ? $params['application'] : null
				);
				$sent = array();
				$failed = array();

				foreach ($recipients as $recipient) {
					$delivered = wp_mail(
						array($recipient['email']),
						$subject,
						$html_message,
						$headers,
						$attachments
					);

					if ($delivered) {
						$sent[] = $recipient;
					} else {
						$failed[] = $recipient;
					}
				}

				$this->delete_temp_files($attachments);

				return new WP_REST_Response(
					array(
						'ok' => !empty($sent),
						'sent' => $sent,
						'failed' => $failed,
						'error' => empty($sent) ? 'WordPress wp_mail did not accept the message.' : null,
					),
					empty($sent) ? 502 : 200
				);
			} catch (Exception $error) {
				if (!empty($attachments) && is_array($attachments)) {
					$this->delete_temp_files($attachments);
				}

				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		private function normalize_email_role_set($roles) {
			$normalized = array();
			foreach ((array) $roles as $role) {
				$role = sanitize_key((string) $role);
				if ('' !== $role) {
					$normalized[] = $role;
				}
			}

			$normalized = array_values(array_unique($normalized));
			sort($normalized, SORT_STRING);

			return $normalized;
		}

		private function authorize_external_agent_email_payload($params, $user) {
			global $wpdb;

			if (!$this->is_external_agent_user($user)) {
				return $params;
			}

			$application_context = isset($params['application']) && is_array($params['application'])
				? $params['application']
				: array();
			$application_id = sanitize_text_field((string) ($application_context['id'] ?? ''));
			if ('' === $application_id) {
				throw new Exception('An application is required for external-agent email delivery.');
			}

			$application = $this->get_authorized_application_base($application_id, $user);
			if (
				(int) ($application['wordpressUserId'] ?? 0) !== (int) ($user['id'] ?? 0)
				|| !empty($application['isTestData'])
			) {
				throw new Exception('External-agent email delivery is not allowed for this application.');
			}

			$status = $this->canonical_status_key((string) ($application['status'] ?? ''));
			$active_statuses = array(
				'review-pending',
				'offer-issued',
				'prepayment-pending',
				'acceptance-issued',
				'migration-documents',
				'entry-permit-processing',
				'arrival-immigration',
				'enrollment-complete',
			);
			if (!in_array($status, $active_statuses, true)) {
				throw new Exception('Draft, inactive, or unknown-status applications cannot send email.');
			}

			$authoritative_context = array(
				'id' => (string) ($application['id'] ?? $application_id),
				'referenceCode' => (string) ($application['referenceCode'] ?? ''),
				'fullName' => (string) ($application['fullName'] ?? ''),
			);
			if (
				$this->can_manage_foundation_advancement($user)
				&& $this->is_foundation_advancement_programme((string) ($application['programmeCode'] ?? ''))
			) {
				$params['application'] = $authoritative_context;
				return $params;
			}

			if (!empty($params['to']) || !empty($params['attachments'])) {
				throw new Exception('External agents cannot choose direct email recipients or attachments.');
			}

			$notification_kind = sanitize_key((string) ($params['notificationKind'] ?? ''));
			$requested_roles = $this->normalize_email_role_set($params['roles'] ?? array());
			$payload = null;

			if ('review-submission' === $notification_kind) {
				$expected_roles = array('administrator', 'admissions-officer');
				if (
					'review-pending' !== $status
					|| $this->normalize_email_role_set($expected_roles) !== $requested_roles
				) {
					throw new Exception('Review-submission email is allowed only after the owned application enters review.');
				}

				$payload = $this->application_activity_alert_payload(
					$application,
					$user,
					'new-application-submitted'
				);
			} elseif ('agent-bank-confirmation-upload' === $notification_kind) {
				$expected_roles = array('admissions-officer', 'finance-officer');
				if ($this->normalize_email_role_set($expected_roles) !== $requested_roles) {
					throw new Exception('Bank-confirmation email has invalid role recipients.');
				}

				$this->assert_bank_transaction_confirmation_available($application_id);
				$document = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT originalName FROM {$this->documents_table} WHERE applicationId = %s AND type = 'bankTransactionConfirmation' AND isReady = 1 LIMIT 1",
						$application_id
					),
					ARRAY_A
				);
				$payload = $this->application_activity_alert_payload(
					$application,
					$user,
					'agent-document-uploaded',
					'bankTransactionConfirmation',
					is_array($document) ? ($document['originalName'] ?? null) : null
				);
			} else {
				throw new Exception('External-agent email delivery requires an approved notification kind.');
			}

			return array_merge(
				$params,
				$payload,
				array(
					'application' => $authoritative_context,
					'attachments' => array(),
				)
			);
		}

		private function resolve_email_recipients($params) {
			$recipients = array();

			if (!empty($params['to']) && is_array($params['to'])) {
				foreach ($params['to'] as $entry) {
					if (is_string($entry)) {
						$this->add_email_recipient($recipients, $entry, null, null);
					} elseif (is_array($entry)) {
						$this->add_email_recipient(
							$recipients,
							isset($entry['email']) ? (string) $entry['email'] : '',
							isset($entry['name']) ? (string) $entry['name'] : null,
							isset($entry['role']) ? (string) $entry['role'] : null
						);
					}
				}
			}

			if (!empty($params['roles']) && is_array($params['roles'])) {
				$allowed_roles = array_merge(array_keys($this->admissions_role_definitions()), array('administrator'));
				$roles = array();

				foreach ($params['roles'] as $role) {
					$role = sanitize_key((string) $role);

					if (in_array($role, $allowed_roles, true)) {
						$roles[] = $role;
					}
				}

				$roles = array_values(array_unique($roles));

				if (!empty($roles)) {
					$users = get_users(
						array(
							'role__in' => $roles,
							'fields' => array('ID', 'display_name', 'user_email'),
						)
					);

					foreach ($users as $user) {
						$wp_user = get_userdata($user->ID);
						$user_roles = $wp_user ? array_values(array_intersect($roles, (array) $wp_user->roles)) : array();

						$this->add_email_recipient(
							$recipients,
							$user->user_email,
							$user->display_name,
							!empty($user_roles) ? $user_roles[0] : null
						);
					}
				}
			}

			return array_values($recipients);
		}

		private function add_email_recipient(&$recipients, $email, $name = null, $role = null) {
			$email = sanitize_email((string) $email);

			if (!is_email($email)) {
				return;
			}

			$key = strtolower($email);
			$recipients[$key] = array(
				'email' => $email,
				'name' => $this->trim_to_null($name),
				'role' => $this->trim_to_null($role),
			);
		}

		private function has_application_test_data_marker($value) {
			$normalized = strtolower(trim((string) $value));

			if ('' === $normalized) {
				return false;
			}

			return false !== strpos($normalized, 'local.invalid')
				|| false !== strpos($normalized, '.example')
				|| false !== strpos($normalized, '.test')
				|| 1 === preg_match('/\b(test|verification|smoke|codex|uat)\b/i', $normalized);
		}

		private function infer_application_test_data($draft, $user) {
			if (isset($user['id']) && (int) $user['id'] < 0) {
				return true;
			}

			$values = array(
				isset($user['username']) ? $user['username'] : null,
				isset($user['name']) ? $user['name'] : null,
				isset($user['email']) ? $user['email'] : null,
				isset($draft['fullName']) ? $draft['fullName'] : null,
				isset($draft['passportNumber']) ? $draft['passportNumber'] : null,
				isset($draft['email']) ? $draft['email'] : null,
				isset($draft['consultantName']) ? $draft['consultantName'] : null,
			);

			foreach ($values as $value) {
				if ($this->has_application_test_data_marker($value)) {
					return true;
				}
			}

			return false;
		}

		private function resolve_application_test_data($draft, $user, $requested = null, $current = false) {
			return !empty($current)
				|| (true === $requested && $this->is_admin_user($user))
				|| $this->infer_application_test_data($draft, $user);
		}

		private function should_send_review_submission_alert($application, $user, $was_submitted_for_review) {
			return (bool) $was_submitted_for_review
				&& $this->is_external_agent_user($user)
				&& empty($application['isTestData'])
				&& 'review-pending' === $this->canonical_status_key(isset($application['status']) ? (string) $application['status'] : '');
		}

		private function should_send_post_submission_agent_document_alert($application, $user) {
			if (!$this->is_external_agent_user($user) || !empty($application['isTestData'])) {
				return false;
			}

			$status = isset($application['status']) ? (string) $application['status'] : '';

			return 'profile-preparation' !== $this->canonical_status_key($status);
		}

		private function application_activity_alert_payload($application, $user, $event_type, $document_type = null, $file_name = null) {
			$reference = isset($application['referenceCode']) ? (string) $application['referenceCode'] : '';
			$full_name = isset($application['fullName']) ? (string) $application['fullName'] : '';
			$student_label = implode(' / ', array_filter(array($reference, $full_name)));
			$actor_name = isset($user['name']) ? (string) $user['name'] : 'An admissions user';
			$roles = array('administrator', 'admissions-officer', 'immigration-officer');

			if ('agent-document-uploaded' === $event_type && 'bankTransactionConfirmation' === $document_type) {
				$roles[] = 'finance-officer';
			}

			if ('new-application-submitted' === $event_type) {
				$subject = sanitize_text_field('New application submitted: ' . $student_label);
				$message = implode(
					"\n",
					array(
						'A new application was submitted to Admissions and is ready for review.',
						'Submitted by: ' . $actor_name . '.',
						'Please open MC Admissions and review the case.',
					)
				);
			} else {
				$document_label = isset($this->document_requirements[$document_type])
					? $this->document_requirements[$document_type]
					: 'Application document';
				$subject = sanitize_text_field('Agent document uploaded: ' . $student_label);
				$message_parts = array(
					$actor_name . ' uploaded or replaced a document after the application was submitted.',
					'Document: ' . $document_label . '.',
				);
				if (null !== $file_name && '' !== trim((string) $file_name)) {
					$message_parts[] = 'File: ' . (string) $file_name . '.';
				}
				$message_parts[] = 'Please open MC Admissions and review the updated document.';
				$message = implode("\n", $message_parts);
			}

			return array(
				'roles' => array_values(array_unique($roles)),
				'to' => array(
					array(
						'email' => self::PRESIDENT_ACTIVITY_ALERT_EMAIL,
						'name' => self::PRESIDENT_ACTIVITY_ALERT_NAME,
					),
				),
				'subject' => $subject,
				'message' => $message,
				'application' => array(
					'id' => isset($application['id']) ? (string) $application['id'] : null,
					'referenceCode' => $reference,
					'fullName' => $full_name,
				),
			);
		}

		private function workflow_stage_notification_definition($status) {
			$definitions = array(
				'review-pending' => array(
					'label' => 'Pending assessment',
					'owner' => 'Admissions Office',
					'roles' => array('admissions-officer', 'administrator'),
				),
				'offer-issued' => array(
					'label' => 'Offer letter issued',
					'owner' => 'Admissions Office',
					'roles' => array('admissions-officer', 'finance-officer'),
				),
				'prepayment-pending' => array(
					'label' => 'Prepayment pending',
					'owner' => 'Admissions and Accounts',
					'roles' => array('finance-officer', 'admissions-officer'),
				),
				'acceptance-issued' => array(
					'label' => 'Acceptance package issued',
					'owner' => 'Admissions Office',
					'roles' => array('migration-officer', 'admissions-officer'),
				),
				'migration-documents' => array(
					'label' => 'Migration documents in progress',
					'owner' => 'Migration Office',
					'roles' => array('migration-officer'),
				),
				'entry-permit-processing' => array(
					'label' => 'Entry permit processing',
					'owner' => 'Migration Office',
					'roles' => array('migration-officer'),
				),
				'arrival-immigration' => array(
					'label' => 'Arrival and immigration',
					'owner' => 'Immigration and Registrar',
					'roles' => array('immigration-officer', 'registrar'),
				),
				'enrollment-complete' => array(
					'label' => 'Enrollment complete',
					'owner' => 'Registrar',
					'roles' => array('registrar'),
				),
				'rejected' => array(
					'label' => 'Rejected / closed',
					'owner' => 'Admissions Office',
					'roles' => array('admissions-officer', 'administrator'),
				),
			);
			$status = $this->canonical_status_key((string) $status);

			return isset($definitions[$status]) ? $definitions[$status] : null;
		}

		private function filter_workflow_actor_roles($roles, $user) {
			$actor_roles = array_values(array_unique(array_map('sanitize_key', (array) ($user['roles'] ?? array()))));
			$roles = array_values(array_unique(array_map('sanitize_key', (array) $roles)));

			return array_values(
				array_filter(
					$roles,
					static function ($role) use ($actor_roles) {
						return !in_array($role, $actor_roles, true);
					}
				)
			);
		}

		private function workflow_notification_application_context($application) {
			return array(
				'id' => isset($application['id']) ? (string) $application['id'] : null,
				'referenceCode' => isset($application['referenceCode']) ? trim((string) $application['referenceCode']) : '',
				'fullName' => isset($application['fullName']) ? trim((string) $application['fullName']) : '',
			);
		}

		private function workflow_role_notification_payload($application, $user, $status, $note = null) {
			$definition = $this->workflow_stage_notification_definition($status);
			if (!$definition) {
				return null;
			}

			$roles = $this->filter_workflow_actor_roles($definition['roles'], $user);
			if (empty($roles)) {
				return null;
			}

			$context = $this->workflow_notification_application_context($application);
			$student_label = $context['fullName'] . ' (' . $context['referenceCode'] . ')';
			$stage_note = $this->trim_to_null($note);
			if (!$stage_note) {
				$stage_note = $this->workflow_note_for_status($this->canonical_status_key((string) $status));
			}

			return array(
				'roles' => $roles,
				'subject' => sanitize_text_field('Workflow handoff: ' . $definition['label'] . ' for ' . $student_label),
				'message' => implode(
					"\n",
					array_filter(
						array(
							'The admissions case is now in ' . $definition['label'] . '.',
							'Owner: ' . $definition['owner'] . '.',
							$stage_note,
						)
					)
				),
				'application' => $context,
			);
		}

		private function workflow_stage_consultant_notification_payload($application, $status) {
			$context = $this->workflow_notification_application_context($application);
			$student_label = $context['fullName'] . ' (' . $context['referenceCode'] . ')';

			switch ($this->canonical_status_key((string) $status)) {
				case 'offer-issued':
					$subject = 'Offer issued for ' . $student_label;
					$message = 'The offer stage is now active. Review the case for offer details, deadlines, and next payment steps.';
					break;
				case 'acceptance-issued':
					$subject = 'Acceptance approved for ' . $student_label;
					$message = 'The acceptance package is approved and the case is moving into migration preparation.';
					break;
				case 'rejected':
					$subject = 'Application closed for ' . $student_label;
					$message = 'The application has been moved into the closed queue. Check the case record for the final review outcome and notes.';
					break;
				default:
					return null;
			}

			return array(
				'roles' => array(),
				'subject' => sanitize_text_field($subject),
				'message' => $message,
				'application' => $context,
			);
		}

		private function workflow_note_notification_targets($status) {
			$definition = $this->workflow_stage_notification_definition($status);
			$roles = $definition ? $definition['roles'] : array('admissions-officer', 'administrator');
			$status = $this->canonical_status_key((string) $status);

			return array(
				'roles' => $roles,
				'notifyAgent' => in_array(
					$status,
					array(
						'review-pending',
						'offer-issued',
						'prepayment-pending',
						'acceptance-issued',
						'migration-documents',
						'entry-permit-processing',
						'rejected',
					),
					true
				),
			);
		}

		private function workflow_note_notification_payload($application, $user, $note, $roles = array()) {
			$note = $this->trim_to_null($note);
			if (!$note) {
				return null;
			}

			$context = $this->workflow_notification_application_context($application);
			$student_label = $context['fullName'] . ' (' . $context['referenceCode'] . ')';

			return array(
				'roles' => $this->filter_workflow_actor_roles($roles, $user),
				'subject' => sanitize_text_field('Workflow note added for ' . $student_label),
				'message' => implode(
					"\n",
					array(
						(isset($user['name']) ? (string) $user['name'] : 'An admissions user') . ' added or updated Workflow note.',
						'',
						$note,
						'',
						'Please review the case record for the full context.',
					)
				),
				'application' => $context,
			);
		}

		private function bounded_audit_subject($subject) {
			$subject = trim((string) $subject);
			if (function_exists('mb_substr')) {
				return mb_substr($subject, 0, 191, 'UTF-8');
			}

			return substr($subject, 0, 191);
		}

		private function record_application_activity_alert($application_id, $user, $payload, $sent, $failed, $error = null, $existing_communication_id = null) {
			global $wpdb;

			$sent_count = count((array) $sent);
			$failed_count = count((array) $failed);
			if ($sent_count > 0 && 0 === $failed_count) {
				$delivery_status = $error
					? sprintf('Email delivery: sent to %d recipient(s); warning: %s', $sent_count, (string) $error)
					: sprintf('Email delivery: sent to %d recipient(s).', $sent_count);
			} elseif ($sent_count > 0) {
				$delivery_status = sprintf(
					'Email delivery: partially sent to %d recipient(s); %d failed.',
					$sent_count,
					$failed_count
				);
				if ($error) {
					$delivery_status .= ' Warning: ' . (string) $error;
				}
			} elseif (!empty($payload['deliverySkipped'])) {
				$delivery_status = 'Email delivery skipped: ' . ($error ? (string) $error : 'No delivery attempt was made.');
			} else {
				$delivery_status = 'Email delivery failed: ' . ($error ? (string) $error : 'WordPress did not accept the message.');
			}

			$recipient_detail = !empty($payload['recipientLabel'])
				? 'Recipient: ' . (string) $payload['recipientLabel'] . '.'
				: 'Recipient roles: ' . implode(', ', (array) $payload['roles']) . '.';
			$audit_subject = $this->bounded_audit_subject(
				$existing_communication_id && !empty($payload['deliveryAuditSubject'])
					? (string) $payload['deliveryAuditSubject']
					: (string) $payload['subject']
			);
			$detail = implode(
				"\n",
				array(
					(string) $payload['message'],
					$recipient_detail,
					$delivery_status,
				)
			);

			$communication_recorded = false;
			$activity_recorded = false;
			$audit_errors = array();
			$log_errors = array();

			try {
				if (!$this->table_exists($this->communications_table)) {
					$audit_errors[] = 'Communication audit could not be recorded.';
					$log_errors[] = 'the communications table is unavailable';
				} else {
					$communication_detail = $existing_communication_id
						? $recipient_detail . "\n" . $delivery_status
						: $detail;
					$communication_written = $wpdb->insert(
						$this->communications_table,
						array(
							'id' => wp_generate_uuid4(),
							'applicationId' => $application_id,
							'direction' => 'outbound',
							'channel' => 'email',
							'subject' => $audit_subject,
							'detail' => $communication_detail,
							'actorName' => isset($user['name']) ? (string) $user['name'] : 'MC Admissions',
							'createdAt' => current_time('mysql', true),
						),
						array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
					);
					$communication_recorded = false !== $communication_written && 0 !== $communication_written;
					if (!$communication_recorded) {
						$audit_errors[] = 'Communication audit could not be recorded.';
						$log_errors[] = 'the communication insert returned no written row';
					}
				}
			} catch (Throwable $communication_audit_error) {
				$audit_errors[] = 'Communication audit could not be recorded.';
				$log_errors[] = 'communication exception: ' . $communication_audit_error->getMessage();
			}

			try {
				$activity_written = $this->create_activity(
					$application_id,
					$user,
					'communication',
					$audit_subject,
					$existing_communication_id
						? $recipient_detail . "\n" . $delivery_status
						: $delivery_status
				);
				$activity_recorded = false !== $activity_written && 0 !== $activity_written;
				if (!$activity_recorded) {
					$audit_errors[] = 'Activity audit could not be recorded.';
					$log_errors[] = 'the activity insert returned no written row';
				}
			} catch (Throwable $activity_audit_error) {
				$audit_errors[] = 'Activity audit could not be recorded.';
				$log_errors[] = 'activity exception: ' . $activity_audit_error->getMessage();
			}

			if (!empty($log_errors)) {
				error_log(
					'MC Admissions email delivery audit incomplete for application '
					. (string) $application_id
					. ': '
					. implode('; ', $log_errors)
				);
			}

			return array(
				'ok' => empty($audit_errors),
				'skipped' => false,
				'communicationRecorded' => $communication_recorded,
				'activityRecorded' => $activity_recorded,
				'error' => !empty($audit_errors) ? implode(' ', array_values(array_unique($audit_errors))) : null,
			);
		}

		private function send_application_activity_alert($application, $user, $event_type, $document_type = null, $file_name = null) {
			if (
				!empty($application['isTestData'])
				|| 'profile-preparation' === $this->canonical_status_key($application['status'] ?? '')
			) {
				return array(
					'ok' => false,
					'skipped' => true,
					'sent' => array(),
					'failed' => array(),
					'audit' => array(
						'ok' => true,
						'skipped' => true,
						'communicationRecorded' => false,
						'activityRecorded' => false,
						'error' => null,
					),
				);
			}

			$payload = $this->application_activity_alert_payload(
				$application,
				$user,
				$event_type,
				$document_type,
				$file_name
			);
			$recipients = array();
			$sent = array();
			$failed = array();
			$error_message = null;

			try {
				$recipients = $this->resolve_email_recipients($payload);
				if (empty($recipients)) {
					throw new Exception('No valid urgent-alert email recipients were found.');
				}

				$headers = array('Content-Type: text/html; charset=UTF-8');
				if (!empty($user['email']) && is_email($user['email'])) {
					$headers[] = sprintf(
						'Reply-To: %s <%s>',
						$this->sanitize_mail_header_name($user['name']),
						$user['email']
					);
				}
				$html_message = $this->build_email_message($payload['message'], $payload['application']);

				foreach ($recipients as $recipient) {
					try {
						$delivered = wp_mail(
							array($recipient['email']),
							$payload['subject'],
							$html_message,
							$headers
						);
					} catch (Throwable $mail_error) {
						$delivered = false;
						$error_message = $mail_error->getMessage();
					}
					if ($delivered) {
						$sent[] = $recipient;
					} else {
						$failed[] = $recipient;
					}
				}
			} catch (Throwable $delivery_error) {
				$error_message = $delivery_error->getMessage();
			}

			$audit_result = $this->record_application_activity_alert(
				isset($application['id']) ? (string) $application['id'] : '',
				$user,
				$payload,
				$sent,
				$failed,
				$error_message
			);

			return array(
				'ok' => !empty($sent) && empty($failed),
				'sent' => $sent,
				'failed' => $failed,
				'error' => $error_message,
				'audit' => $audit_result,
			);
		}

		private function send_application_role_notification($application, $user, $payload) {
			if (
				!empty($application['isTestData'])
				|| 'profile-preparation' === $this->canonical_status_key($application['status'] ?? '')
			) {
				return array(
					'ok' => false,
					'skipped' => true,
					'sent' => array(),
					'failed' => array(),
					'error' => 'Test-data applications do not send email.',
					'audit' => array(
						'ok' => true,
						'skipped' => true,
						'communicationRecorded' => false,
						'activityRecorded' => false,
						'error' => null,
					),
				);
			}

			if (empty($payload['roles'])) {
				return array(
					'ok' => false,
					'skipped' => true,
					'sent' => array(),
					'failed' => array(),
					'error' => null,
					'audit' => array(
						'ok' => true,
						'skipped' => true,
						'communicationRecorded' => false,
						'activityRecorded' => false,
						'error' => null,
					),
				);
			}

			$application_id = isset($application['id']) ? (string) $application['id'] : '';
			$sent = array();
			$failed = array();
			$error_message = null;

			try {
				$recipients = $this->resolve_email_recipients($payload);
				if (empty($recipients)) {
					$payload['deliverySkipped'] = true;
					$error_message = 'No valid workflow-role email recipients were found.';
				} else {
					$headers = array('Content-Type: text/html; charset=UTF-8');
					if (!empty($user['email']) && is_email($user['email'])) {
						$headers[] = sprintf(
							'Reply-To: %s <%s>',
							$this->sanitize_mail_header_name($user['name']),
							sanitize_email($user['email'])
						);
					}
					$html_message = $this->build_email_message($payload['message'], $payload['application']);

					foreach ($recipients as $recipient) {
						try {
							$delivered = wp_mail(
								array($recipient['email']),
								$payload['subject'],
								$html_message,
								$headers
							);
						} catch (Throwable $mail_error) {
							$delivered = false;
							$error_message = $mail_error->getMessage();
						}

						if ($delivered) {
							$sent[] = $recipient;
						} else {
							$failed[] = $recipient;
						}
					}
				}
			} catch (Throwable $delivery_error) {
				$error_message = $delivery_error->getMessage();
			}

			$audit_result = $this->record_application_activity_alert(
				$application_id,
				$user,
				$payload,
				$sent,
				$failed,
				$error_message
			);

			return array(
				'ok' => !empty($sent) && empty($failed),
				'skipped' => empty($sent) && empty($failed),
				'sent' => $sent,
				'failed' => $failed,
				'error' => $error_message,
				'audit' => $audit_result,
			);
		}

		private function run_workflow_notification_delivery($application, $label, $callback) {
			try {
				return call_user_func($callback);
			} catch (Throwable $error) {
				error_log(
					'MC Admissions workflow notification failed after the case was saved for application '
					. (isset($application['id']) ? (string) $application['id'] : 'unknown')
					. ' (' . (string) $label . '): '
					. $error->getMessage()
				);

				return array(
					'ok' => false,
					'skipped' => false,
					'sent' => array(),
					'failed' => array(),
					'error' => $error->getMessage(),
				);
			}
		}

		private function send_workflow_notifications($application, $user, $status_changed, $note_changed, $status, $note) {
			if ((!$status_changed && !$note_changed) || !empty($application['isTestData'])) {
				return array();
			}

			$results = array();
			if ($status_changed) {
				$consultant_payload = $this->workflow_stage_consultant_notification_payload($application, $status);
				if ($consultant_payload) {
					$results['consultantStage'] = $this->run_workflow_notification_delivery(
						$application,
						'originating-consultant stage notification',
						function () use ($application, $user, $consultant_payload) {
							return $this->send_originating_consultant_notification(
								$application,
								$user,
								$consultant_payload,
								false
							);
						}
					);
				}

				$role_payload = $this->workflow_role_notification_payload($application, $user, $status, $note);
				if ($role_payload) {
					$results['roleHandoff'] = $this->run_workflow_notification_delivery(
						$application,
						'internal role handoff',
						function () use ($application, $user, $role_payload) {
							return $this->send_application_role_notification($application, $user, $role_payload);
						}
					);
				}
			}

			$note_payload = $this->workflow_note_notification_payload($application, $user, $note);
			if ($note_changed && $note_payload) {
				$targets = $this->workflow_note_notification_targets($status);
				if (!empty($targets['notifyAgent'])) {
					$results['consultantNote'] = $this->run_workflow_notification_delivery(
						$application,
						'originating-consultant workflow note',
						function () use ($application, $user, $note_payload) {
							return $this->send_originating_consultant_notification(
								$application,
								$user,
								$note_payload,
								false
							);
						}
					);
				}

				// A stage handoff already covers the responsible internal roles. A
				// note-only update gets its own operational-role notification, with
				// Administrators excluded from routine note email.
				if (!$status_changed) {
					$note_roles = array_values(array_diff((array) $targets['roles'], array('administrator')));
					$role_note_payload = $this->workflow_note_notification_payload(
						$application,
						$user,
						$note,
						$note_roles
					);
					if ($role_note_payload && !empty($role_note_payload['roles'])) {
						$results['roleNote'] = $this->run_workflow_notification_delivery(
							$application,
							'internal workflow note',
							function () use ($application, $user, $role_note_payload) {
								return $this->send_application_role_notification($application, $user, $role_note_payload);
							}
						);
					}
				}
			}

			return $results;
		}

		private function review_rejection_notification_payload($application, $reason = null) {
			$reference = isset($application['referenceCode']) ? trim((string) $application['referenceCode']) : '';
			$full_name = isset($application['fullName']) ? trim((string) $application['fullName']) : '';
			$student_label = $full_name . ' (' . $reference . ')';
			$rejection_reason = $this->trim_to_null($reason);

			return array(
				'roles' => array(),
				'subject' => sanitize_text_field('Application closed after review for ' . $student_label),
				'deliveryAuditSubject' => 'Rejected assessment email delivery audit',
				'message' => $rejection_reason
					? $rejection_reason
					: 'Admissions review has concluded and the application has been closed as rejected.',
				'application' => array(
					'id' => isset($application['id']) ? (string) $application['id'] : null,
					'referenceCode' => $reference,
					'fullName' => $full_name,
				),
			);
		}

		private function pending_review_message_notification_payload($application, $message) {
			$reference = isset($application['referenceCode']) ? trim((string) $application['referenceCode']) : '';
			$full_name = isset($application['fullName']) ? trim((string) $application['fullName']) : '';
			$student_label = $full_name . ' (' . $reference . ')';

			return array(
				'roles' => array(),
				'subject' => sanitize_text_field('Additional information required for ' . $student_label),
				'deliveryAuditSubject' => 'Pending assessment email delivery audit',
				'message' => (string) $message,
				'application' => array(
					'id' => isset($application['id']) ? (string) $application['id'] : null,
					'referenceCode' => $reference,
					'fullName' => $full_name,
				),
			);
		}

		private function assessment_message_subject($kind, $application) {
			return 'pending' === $kind
				? self::ASSESSMENT_MESSAGE_PENDING_SUBJECT_PREFIX
				: self::ASSESSMENT_MESSAGE_REJECTED_SUBJECT_PREFIX;
		}

		private function create_required_assessment_message_history($application_id, $user, $kind, $message, $application, $history_id) {
			global $wpdb;

			$kind = sanitize_key((string) $kind);
			$message = trim((string) $message);
			if (!in_array($kind, array('pending', 'rejected'), true) || '' === $message || '' === (string) $history_id) {
				throw new Exception('Assessment message history details are invalid.');
			}
			if (!$this->table_exists($this->communications_table)) {
				throw new Exception('Assessment message history is unavailable.');
			}

			$written = $wpdb->insert(
				$this->communications_table,
				array(
					'id' => (string) $history_id,
					'applicationId' => (string) $application_id,
					'direction' => 'internal',
					'channel' => 'portal',
					'subject' => $this->assessment_message_subject($kind, $application),
					'detail' => $message,
					'actorName' => isset($user['name']) ? (string) $user['name'] : 'MC Admissions',
					'createdAt' => current_time('mysql', true),
				),
				array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
			);
			if (false === $written || 0 === $written) {
				throw new Exception('Unable to record the assessment message history.');
			}

			return (string) $history_id;
		}

		private function assessment_message_kind_from_communication($communication) {
			$subject = isset($communication['subject']) ? (string) $communication['subject'] : '';
			$direction = isset($communication['direction']) ? strtolower(trim((string) $communication['direction'])) : '';
			$channel = isset($communication['channel']) ? strtolower(trim((string) $communication['channel'])) : '';
			if ('internal' === $direction && 'portal' === $channel) {
				if (0 === stripos($subject, self::ASSESSMENT_MESSAGE_PENDING_SUBJECT_PREFIX)) {
					return 'pending';
				}
				if (0 === stripos($subject, self::ASSESSMENT_MESSAGE_REJECTED_SUBJECT_PREFIX)) {
					return 'rejected';
				}
			}

			if ('outbound' === $direction && 'email' === $channel && $this->has_legacy_assessment_delivery_audit($communication)) {
				if (0 === stripos($subject, self::ASSESSMENT_MESSAGE_PENDING_LEGACY_SUBJECT_PREFIX)) {
					return 'pending';
				}
				if (0 === stripos($subject, self::ASSESSMENT_MESSAGE_REJECTED_LEGACY_SUBJECT_PREFIX)) {
					return 'rejected';
				}
			}

			return null;
		}

		private function has_legacy_assessment_delivery_audit($communication) {
			$detail = isset($communication['detail'])
				? str_replace("\r\n", "\n", (string) $communication['detail'])
				: '';
			$recipient_position = strrpos($detail, "\nRecipient: ");
			if (false === $recipient_position) {
				return false;
			}

			return false !== strpos($detail, "\nApplication: ", $recipient_position)
				|| false !== strpos($detail, "\nEmail delivery: ", $recipient_position);
		}

		private function is_reserved_assessment_message_subject($subject) {
			$subject = trim((string) $subject);
			return 0 === stripos($subject, self::ASSESSMENT_MESSAGE_PENDING_SUBJECT_PREFIX)
				|| 0 === stripos($subject, self::ASSESSMENT_MESSAGE_REJECTED_SUBJECT_PREFIX)
				|| 0 === stripos($subject, self::ASSESSMENT_MESSAGE_PENDING_LEGACY_SUBJECT_PREFIX)
				|| 0 === stripos($subject, self::ASSESSMENT_MESSAGE_REJECTED_LEGACY_SUBJECT_PREFIX);
		}

		private function assessment_message_text_from_communication($communication) {
			$detail = isset($communication['detail']) ? (string) $communication['detail'] : '';
			$subject = isset($communication['subject']) ? (string) $communication['subject'] : '';
			if (
				0 === stripos($subject, self::ASSESSMENT_MESSAGE_PENDING_SUBJECT_PREFIX)
				|| 0 === stripos($subject, self::ASSESSMENT_MESSAGE_REJECTED_SUBJECT_PREFIX)
			) {
				return trim($detail);
			}

			$detail = str_replace("\r\n", "\n", $detail);
			$position = strrpos($detail, "\nRecipient: ");
			if (false !== $position) {
				$detail = substr($detail, 0, $position);
			}

			return trim($detail);
		}

		private function can_view_assessment_message_history($user) {
			return $this->is_admin_user($user)
				|| $this->user_has_any_role($user, array('admissions-officer', 'migration-officer'));
		}

		private function get_assessment_message_history($application_id, $user) {
			global $wpdb;

			if (!$this->can_view_assessment_message_history($user) || !$this->table_exists($this->communications_table)) {
				return array();
			}

			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$this->communications_table}
					 WHERE applicationId = %s
					   AND (
					     (direction = 'internal' AND channel = 'portal' AND (subject LIKE %s OR subject LIKE %s))
					     OR
					     (direction = 'outbound' AND channel = 'email'
					       AND (subject LIKE %s OR subject LIKE %s)
					       AND LOCATE(%s, detail) > 0
					       AND (LOCATE(%s, detail) > 0 OR LOCATE(%s, detail) > 0))
					   )
					 ORDER BY createdAt DESC, id DESC LIMIT 200",
					(string) $application_id,
					$wpdb->esc_like(self::ASSESSMENT_MESSAGE_PENDING_SUBJECT_PREFIX) . '%',
					$wpdb->esc_like(self::ASSESSMENT_MESSAGE_REJECTED_SUBJECT_PREFIX) . '%',
					$wpdb->esc_like(self::ASSESSMENT_MESSAGE_PENDING_LEGACY_SUBJECT_PREFIX) . '%',
					$wpdb->esc_like(self::ASSESSMENT_MESSAGE_REJECTED_LEGACY_SUBJECT_PREFIX) . '%',
					"\nRecipient: ",
					"\nApplication: ",
					"\nEmail delivery: "
				),
				ARRAY_A
			);
			$history = array();
			foreach ((array) $rows as $row) {
				if ((string) ($row['applicationId'] ?? '') !== (string) $application_id) {
					continue;
				}
				$kind = $this->assessment_message_kind_from_communication($row);
				if (!$kind) {
					continue;
				}
				$message = $this->assessment_message_text_from_communication($row);
				if ('' === $message) {
					continue;
				}
				$history[] = array(
					'id' => (string) $row['id'],
					'kind' => $kind,
					'message' => $message,
					'actorName' => isset($row['actorName']) ? (string) $row['actorName'] : '',
					'createdAt' => $this->mysql_datetime_to_iso(isset($row['createdAt']) ? $row['createdAt'] : null),
				);
			}
			usort(
				$history,
				function ($left, $right) {
					$created_compare = strcmp((string) $right['createdAt'], (string) $left['createdAt']);
					return 0 !== $created_compare
						? $created_compare
						: strcmp((string) $right['id'], (string) $left['id']);
				}
			);

			return $history;
		}

		private function attach_assessment_message_history($case, $application_id, $user) {
			$case['assessmentMessageHistory'] = array();
			try {
				$case['assessmentMessageHistory'] = $this->get_assessment_message_history($application_id, $user);
			} catch (Throwable $error) {
				error_log(
					'MC Admissions could not load assessment message history for application '
					. (string) $application_id . ': ' . $error->getMessage()
				);
			}

			return $case;
		}

		private function has_application_email_audit($application_id, $subject) {
			global $wpdb;

			if (!$this->table_exists($this->communications_table)) {
				return false;
			}
			$subject = $this->bounded_audit_subject($subject);

			// Count only a confirmed successful delivery in the current review
			// cycle. Failed or skipped attempts remain retryable, while a later
			// reopen activity starts a fresh notification cycle.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(1) FROM {$this->communications_table} communication WHERE communication.applicationId = %s AND communication.direction = 'outbound' AND communication.subject = %s AND LOCATE('Email delivery: sent to ', communication.detail) > 0 AND NOT EXISTS (SELECT 1 FROM {$this->activities_table} activity WHERE activity.applicationId = communication.applicationId AND activity.kind = 'workflow' AND activity.title IN ('Case reopened for review', 'Stage moved to review-pending') AND activity.createdAt > communication.createdAt)",
					$application_id,
					$subject
				)
			) > 0;
		}

		private function send_originating_consultant_notification($application, $user, $payload, $deduplicate = false, $assessment_message_id = null) {
			if (!empty($application['isTestData'])) {
				return array(
					'ok' => false,
					'skipped' => true,
					'sent' => array(),
					'failed' => array(),
					'error' => 'Test-data applications do not send email.',
					'audit' => array(
						'ok' => true,
						'skipped' => true,
						'communicationRecorded' => !empty($assessment_message_id),
						'activityRecorded' => false,
						'error' => null,
					),
				);
			}

			$application_id = isset($application['id']) ? (string) $application['id'] : '';
			try {
				$application = $this->application_with_authoritative_agency_identity($application);
			} catch (Throwable $identity_error) {
				$error_message = 'The originating agency identity could not be resolved: ' . $identity_error->getMessage();
				$payload['recipientLabel'] = 'Originating agency or consultant';
				$audit_result = $this->record_application_activity_alert(
					$application_id,
					$user,
					$payload,
					array(),
					array(),
					$error_message,
					$assessment_message_id
				);
				error_log(
					'MC Admissions originating agency identity lookup failed after the case was saved for application '
					. ($application_id ? $application_id : 'unknown') . ': ' . $identity_error->getMessage()
				);

				return array(
					'ok' => false,
					'skipped' => false,
					'sent' => array(),
					'failed' => array(),
					'error' => $error_message,
					'audit' => $audit_result,
				);
			}

			if ($deduplicate && $this->has_application_email_audit($application_id, $payload['subject'])) {
				return array(
					'ok' => false,
					'skipped' => true,
					'duplicate' => true,
					'sent' => array(),
					'failed' => array(),
					'audit' => array(
						'ok' => true,
						'skipped' => true,
						'communicationRecorded' => false,
						'activityRecorded' => false,
						'error' => null,
					),
				);
			}

			$consultant_email = sanitize_email(
				isset($application['consultantEmail']) ? (string) $application['consultantEmail'] : ''
			);
			$student_email = sanitize_email(
				isset($application['email']) ? (string) $application['email'] : ''
			);
			$consultant_name = $this->trim_to_null(
				isset($application['consultantName']) ? $application['consultantName'] : null
			);
			$agency_name = $this->trim_to_null(
				isset($application['agencyName']) ? $application['agencyName'] : null
			);
			$recipient_name = $consultant_name ? $consultant_name : ($agency_name ? $agency_name : 'Originating consultant');
			$recipient_label = is_email($consultant_email)
				? $recipient_name . ' (' . $consultant_email . ')'
				: $recipient_name;
			$payload['recipientLabel'] = $recipient_label;
			$sent = array();
			$failed = array();
			$error_message = null;
			$is_student_email = is_email($student_email) && strtolower($student_email) === strtolower($consultant_email);

			if (!is_email($consultant_email)) {
				$payload['deliverySkipped'] = true;
				$error_message = 'No valid originating consultant email is recorded.';
			} elseif ($is_student_email) {
				$payload['deliverySkipped'] = true;
				$error_message = 'The consultant email matches the student email, so delivery was skipped.';
			} else {
				$recipient = array(
					'email' => $consultant_email,
					'name' => $recipient_name,
					'role' => 'originating-consultant',
				);
				$headers = array('Content-Type: text/html; charset=UTF-8');
				if (
					$this->can_view_all_applications($user)
					&& !empty($user['email'])
					&& is_email($user['email'])
				) {
					$headers[] = sprintf(
						'Reply-To: %s <%s>',
						$this->sanitize_mail_header_name($user['name']),
						sanitize_email($user['email'])
					);
				}

				try {
					$delivered = wp_mail(
						array($consultant_email),
						$payload['subject'],
						$this->build_email_message($payload['message'], $payload['application']),
						$headers
					);
				} catch (Throwable $mail_error) {
					$delivered = false;
					$error_message = $mail_error->getMessage();
				}

				if ($delivered) {
					$sent[] = $recipient;
				} else {
					$failed[] = $recipient;
					if (!$error_message) {
						$error_message = 'WordPress did not accept the message.';
					}
				}
			}

			$audit_result = $this->record_application_activity_alert(
				$application_id,
				$user,
				$payload,
				$sent,
				$failed,
				$error_message,
				$assessment_message_id
			);

			return array(
				'ok' => !empty($sent) && empty($failed),
				'skipped' => empty($sent) && empty($failed),
				'sent' => $sent,
				'failed' => $failed,
				'error' => $error_message,
				'audit' => $audit_result,
			);
		}

		private function send_review_rejection_notification($application, $user, $reason = null, $deduplicate = true, $assessment_message_id = null) {
			return $this->send_originating_consultant_notification(
				$application,
				$user,
				$this->review_rejection_notification_payload($application, $reason),
				$deduplicate,
				$assessment_message_id
			);
		}

		private function send_pending_review_message_notification($application, $user, $message, $assessment_message_id = null) {
			return $this->send_originating_consultant_notification(
				$application,
				$user,
				$this->pending_review_message_notification_payload($application, $message),
				false,
				$assessment_message_id
			);
		}

		private function create_email_attachments($attachments) {
			$paths = array();
			$total_bytes = 0;
			$temp_dir = trailingslashit(get_temp_dir());

			foreach (array_slice($attachments, 0, 10) as $attachment) {
				if (!is_array($attachment) || empty($attachment['contentBase64'])) {
					continue;
				}

				$file_name = !empty($attachment['fileName'])
					? sanitize_file_name((string) $attachment['fileName'])
					: 'attachment.bin';

				if ('' === $file_name) {
					$file_name = 'attachment.bin';
				}

				$content = preg_replace('/^data:[^;]+;base64,/', '', (string) $attachment['contentBase64']);
				$decoded = base64_decode($content, true);

				if (false === $decoded) {
					throw new Exception('Email attachment could not be decoded.');
				}

				$total_bytes += strlen($decoded);

				if ($total_bytes > 15 * 1024 * 1024) {
					throw new Exception('Email attachments exceed the 15 MB limit.');
				}

				$path = $temp_dir . wp_unique_filename($temp_dir, $file_name);

				if (false === file_put_contents($path, $decoded)) {
					throw new Exception('Email attachment could not be prepared.');
				}

				$paths[] = $path;
			}

			return $paths;
		}

		private function build_email_message($message, $application = null) {
			$parts = array();
			$parts[] = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#202124">';
			$parts[] = '<div>' . nl2br(esc_html((string) $message)) . '</div>';

			if (is_array($application)) {
				$reference = isset($application['referenceCode'])
					? $this->trim_to_null($application['referenceCode'])
					: null;
				$full_name = isset($application['fullName'])
					? $this->trim_to_null($application['fullName'])
					: null;

				if ($reference || $full_name) {
					$application_label = implode(
						' / ',
						array_filter(array($reference, $full_name))
					);

					$parts[] = '<hr style="border:none;border-top:1px solid #dadce0;margin:16px 0" />';
					$parts[] = '<p style="margin:0;color:#5f6368">';
					$parts[] = '<strong>Application:</strong> ' . esc_html($application_label);
					$parts[] = '</p>';
				}
			}

			$parts[] = '</div>';

			return implode('', $parts);
		}

		private function sanitize_mail_header_name($name) {
			return trim(str_replace(array("\r", "\n"), '', wp_strip_all_tags((string) $name)));
		}

		private function delete_temp_files($paths) {
			foreach ((array) $paths as $path) {
				if (is_string($path) && file_exists($path)) {
					@unlink($path);
				}
			}
		}

		// Count generated letters of a given template for the dashboard summary,
		// using the same draft-privacy predicate as the application board.
		// Returns 0 defensively if the Prisma-managed letters table is not present.
		private function count_generated_letters($user, $template_id) {
			global $wpdb;

			$letters_table = 'mc_generated_letters';
			$exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $letters_table));

			if ($exists !== $letters_table) {
				return 0;
			}

			$visibility = $this->application_visibility_where_sql($user, 'app');
			$query_args = array_merge($visibility['args'], array($template_id));

			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(DISTINCT letter.applicationId) FROM {$letters_table} letter
					INNER JOIN {$this->applications_table} app ON app.id = letter.applicationId
					{$visibility['sql']} AND app.status <> 'trashed' AND letter.templateId = %s",
					$query_args
				)
			);
		}

		// Aggregated document library: generated letters + ready uploaded
		// documents across the user's visible applications. Returns raw rows;
		// the Next side (listAgentAdmissionDocumentLibrary) builds the snapshot.
		public function rest_get_document_library() {
			global $wpdb;

			try {
				$user = $this->current_session_user();
				$external_agent_view = !$this->can_view_all_applications($user);
				$visibility = $this->application_visibility_where_sql($user);
				$where = $visibility['sql'];
				$args = $visibility['args'];
				$args[] = 50;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$apps = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, referenceCode, fullName, agencyName FROM {$this->applications_table} {$where} ORDER BY updatedAt DESC LIMIT %d",
						$args
					),
					ARRAY_A
				);
				$apps = is_array($apps) ? $apps : array();

				$letters_table = 'mc_generated_letters';
				$has_letters =
					$wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $letters_table)) === $letters_table;

				foreach ($apps as &$app) {
					$aid = $app['id'];

					$letters = array();
					if ($has_letters) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$letters = $wpdb->get_results(
							$wpdb->prepare(
								"SELECT id, applicationId, templateLabel, fileName, createdAt, generatedByName FROM {$letters_table} WHERE applicationId = %s ORDER BY createdAt DESC LIMIT 8",
								$aid
							),
							ARRAY_A
						);
					}

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$document_type_sql = '';
					$document_query_args = array($aid);
					if ($external_agent_view) {
						$visible_document_types = $this->external_agent_application_document_types();
						$document_type_sql = ' AND type IN (' . implode(', ', array_fill(0, count($visible_document_types), '%s')) . ')';
						$document_query_args = array_merge($document_query_args, $visible_document_types);
					}
					$docs = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT id, type, label, originalName, uploadedByName, uploadedAt, createdAt, mimeType, uploadedUrl FROM {$this->documents_table} WHERE applicationId = %s AND isReady = 1{$document_type_sql} ORDER BY updatedAt DESC, createdAt DESC LIMIT 12",
							$document_query_args
						),
						ARRAY_A
					);
					if ($external_agent_view) {
						$letters = array_map(
							static function ($letter) {
								unset($letter['generatedByName']);
								return $letter;
							},
							is_array($letters) ? $letters : array()
						);
						$docs = array_map(
							static function ($document) {
								unset($document['uploadedByName']);
								return $document;
							},
							array_values(array_filter(
								is_array($docs) ? $docs : array(),
								array($this, 'is_external_agent_application_document_type')
							))
						);
					}

					$app['generatedLetters'] = is_array($letters) ? $letters : array();
					$app['documents'] = is_array($docs) ? $docs : array();
				}
				unset($app);

				return new WP_REST_Response(array('ok' => true, 'applications' => $apps), 200);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_list_agent_media() {
			try {
				$user = $this->current_session_user();
				if (!$this->can_access_agent_media($user)) {
					return $this->json_error_response('Documents access is restricted to Administrators and Agents.', 403);
				}

				return new WP_REST_Response(
					array(
						'ok' => true,
						'media' => $this->public_agent_media_records($this->get_agent_media_records()),
					),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_upload_agent_media(WP_REST_Request $request) {
			try {
				$user = $this->current_session_user();
				if (!$this->is_admin_user($user)) {
					return $this->json_error_response('Administrator access required.', 403);
				}

				$files = $request->get_file_params();
				$file = isset($files['file']) ? $files['file'] : null;
				$category = sanitize_key((string) $request->get_param('category'));
				$replace_id = sanitize_text_field((string) $request->get_param('replaceId'));
				if (empty($file) || empty($file['tmp_name'])) {
					throw new Exception('Choose a file to upload.');
				}
				if (!in_array($category, array('admission-policy', 'about-mesoyios', 'marketing', 'other'), true)) {
					throw new Exception('Invalid media category.');
				}

				$file_name = sanitize_file_name(isset($file['name']) ? (string) $file['name'] : 'upload.bin');
				$mime_type = !empty($file['type']) ? sanitize_mime_type((string) $file['type']) : 'application/octet-stream';
				$file_size = isset($file['size']) ? (int) $file['size'] : 0;
				$this->validate_agent_media_file($category, $file_name, $mime_type, $file_size);

				$records = $this->get_agent_media_records();
				$old_record = null;
				if (in_array($category, array('admission-policy', 'about-mesoyios'), true)) {
					foreach ($records as $record) {
						if ($record['category'] === $category) {
							$old_record = $record;
							$replace_id = $record['id'];
							break;
						}
					}
				} elseif ('' !== $replace_id) {
					foreach ($records as $record) {
						if ($record['id'] === $replace_id && $category === $record['category']) {
							$old_record = $record;
							break;
						}
					}
					if (null === $old_record) {
						throw new Exception('The item to replace was not found.');
					}
				}

				$id = '' !== $replace_id ? $replace_id : wp_generate_uuid4();
				$stored = $this->store_document_file('_agent-library', $id, $file_name, $mime_type, (string) $file['tmp_name']);
				$label = trim(sanitize_text_field((string) $request->get_param('label')));
				if ('' === $label) {
					$label = 'admission-policy' === $category ? 'Admission Policy' : ('about-mesoyios' === $category ? 'About Mesoyios College' : pathinfo($file_name, PATHINFO_FILENAME));
				}
				$new_record = array_merge(
					array(
						'id' => $id,
						'category' => $category,
						'label' => $label,
						'fileName' => $file_name,
						'mimeType' => $mime_type,
						'fileSize' => $file_size,
						'uploadedAt' => gmdate('c'),
						'uploadedByName' => $user['name'],
					),
					$stored
				);

				$records = array_values(array_filter($records, function ($record) use ($id) { return $record['id'] !== $id; }));
				$records[] = $new_record;
				$this->save_setting('agent_document_media', wp_json_encode($records));
				if ($old_record) {
					$this->delete_document_file($old_record['storageDriveId'], $old_record['storageItemId']);
				}

				return new WP_REST_Response(
					array('ok' => true, 'media' => $this->public_agent_media_records($records)),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_download_agent_media(WP_REST_Request $request) {
			try {
				$user = $this->current_session_user();
				if (!$this->can_access_agent_media($user)) {
					return $this->json_error_response('Documents access is restricted to Administrators and Agents.', 403);
				}
				$record = $this->find_agent_media_record((string) $request['media_id']);
				$response = $this->download_document_file($record['storageDriveId'], $record['storageItemId']);
				$body = wp_remote_retrieve_body($response);
				if (empty($body)) {
					throw new Exception('Media file not found.');
				}
				status_header(200);
				header('Content-Type: ' . (!empty($record['mimeType']) ? $record['mimeType'] : 'application/octet-stream'));
				header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($record['fileName']));
				header('Cache-Control: private, no-store');
				echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				exit;
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 404);
			}
		}

		public function rest_list_applications() {
			try {
				$user = $this->current_session_user();
				$applications = $this->list_admission_board_applications($user);
				if (!$this->can_view_all_applications($user)) {
					$applications = array_map(
						array($this, 'to_external_agent_board_application'),
						$applications
					);
				}

				return new WP_REST_Response(
					array(
						'ok' => true,
						'applications' => $applications,
						'annualSeatSummary' => $this->can_view_all_applications($user)
							? $this->list_annual_bachelor_seat_summary()
							: array(),
						'offerLetterCount' => $this->count_generated_letters($user, 'offer-letter'),
						'acceptanceLetterCount' => $this->count_generated_letters($user, 'acceptance-letter'),
					),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		private function map_intake_capacity($row) {
			$total = max(0, (int) ($row['totalPlacements'] ?? 0));
			$reserved = max(0, (int) ($row['reservedPlacements'] ?? 0));

			return array(
				'semester' => $this->normalize_semester_code($row['semester'] ?? ''),
				'intakeYear' => (int) ($row['intakeYear'] ?? 0),
				'totalPlacements' => $total,
				'reservedPlacements' => $reserved,
				'availablePlacements' => max(0, $total - $reserved),
				'updatedByName' => isset($row['updatedByName']) && '' !== trim((string) $row['updatedByName'])
					? (string) $row['updatedByName']
					: null,
				'updatedAt' => $this->mysql_datetime_to_iso($row['updatedAt'] ?? null),
			);
		}

		private function is_capacity_conflict_message($message) {
			return 0 === strpos((string) $message, 'Placement availability conflict:');
		}

		private function backfill_historical_offer_reservations_for_intake($semester, $year) {
			global $wpdb;

			$letters_table = 'mc_generated_letters';
			if (!$this->table_exists($letters_table)) {
				return;
			}

			// This is deliberately lazy and intake-scoped. It runs only during the
			// first administrator configuration for this semester/year, never as a
			// global activation migration or an unrelated live-data write.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$candidates = $wpdb->get_results(
				"SELECT app.id AS applicationId, app.programmeCode, app.semester, app.year,
						app.status, app.reviewerDecision, app.isTestData,
						letter.id AS generatedLetterId, letter.generatedByName, letter.createdAt, letter.inputSnapshot
				 FROM {$this->applications_table} app
				 INNER JOIN {$letters_table} letter
					ON letter.applicationId = app.id
					AND letter.templateId = 'offer-letter'
					AND letter.id = (
						SELECT latest.id
						FROM {$letters_table} latest
						WHERE latest.applicationId = app.id AND latest.templateId = 'offer-letter'
						ORDER BY latest.createdAt DESC, latest.id DESC
						LIMIT 1
					)
				 WHERE NOT EXISTS (
					SELECT 1 FROM {$this->offer_reservations_table} reservation
					WHERE reservation.applicationId = app.id
				 )",
				ARRAY_A
			);
			if (!is_array($candidates)) {
				throw new Exception('Unable to inspect existing bachelor offers for this intake.');
			}
			usort($candidates, static function ($left, $right) {
				return strcmp((string) ($left['applicationId'] ?? ''), (string) ($right['applicationId'] ?? ''));
			});

			foreach ($candidates as $candidate) {
				$application_id = (string) ($candidate['applicationId'] ?? '');
				if ('' === $application_id) {
					continue;
				}
				// Keep the same application-first lock order used by offer generation,
				// cancellation, and application intake edits. Re-read authoritative
				// fields after the lock so a concurrent edit cannot strand a baseline
				// reservation on the application's former intake.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$locked_application = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id AS applicationId, programmeCode, semester, year, status, reviewerDecision, isTestData
						 FROM {$this->applications_table}
						 WHERE id = %s /* intake historical candidate lock */
						 LIMIT 1 FOR UPDATE",
						$application_id
					),
					ARRAY_A
				);
				if (!$locked_application) {
					continue;
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$tracked_reservation = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT applicationId FROM {$this->offer_reservations_table}
						 WHERE applicationId = %s LIMIT 1 FOR UPDATE",
						$application_id
					),
					ARRAY_A
				);
				if ($tracked_reservation) {
					continue;
				}
				$candidate = array_merge($candidate, $locked_application);
				$eligible_statuses = array(
					'review-pending',
					'offer-issued',
					'prepayment-pending',
					'acceptance-issued',
					'migration-documents',
					'entry-permit-processing',
					'arrival-immigration',
					'enrollment-complete',
				);
				if (
					!empty($candidate['isTestData'])
					|| 'rejected' === strtolower(trim((string) ($candidate['reviewerDecision'] ?? '')))
					|| !in_array($this->canonical_status_key((string) ($candidate['status'] ?? '')), $eligible_statuses, true)
				) {
					continue;
				}

				$programme_code = $this->normalize_programme_code($candidate['programmeCode'] ?? '');
				$candidate_semester = $this->normalize_semester_code($candidate['semester'] ?? '');
				$candidate_year = $this->normalize_intake_year($candidate['year'] ?? '');
				if (
					!$this->is_bachelor_programme($programme_code)
					|| (string) $candidate_semester !== (string) $semester
					|| (int) $candidate_year !== (int) $year
				) {
					continue;
				}
				$snapshot = $candidate['inputSnapshot'] ?? null;
				if (is_string($snapshot) && '' !== trim($snapshot)) {
					$snapshot = json_decode($snapshot, true);
				}
				$snapshot = is_array($snapshot) ? $snapshot : array();
				if (!empty($snapshot['programmeCode'])) {
					$snapshot_programme = $this->normalize_programme_code($snapshot['programmeCode']);
					if ((string) $snapshot_programme !== (string) $programme_code) {
						continue;
					}
				}
				if (!empty($snapshot['intakeLabel'])) {
					$expected_intake_label = ucfirst((string) $semester) . ' ' . (int) $year;
					if (0 !== strcasecmp(trim((string) $snapshot['intakeLabel']), $expected_intake_label)) {
						continue;
					}
				}
				if (!empty($snapshot['workbookSemester'])) {
					$snapshot_semester = $this->normalize_semester_code($snapshot['workbookSemester']);
					if ((string) $snapshot_semester !== (string) $semester) {
						continue;
					}
				}

				$reserved_at = !empty($candidate['createdAt'])
					? (string) $candidate['createdAt']
					: $this->current_notification_event_mysql_datetime();
				$reserved_by = !empty($candidate['generatedByName'])
					? (string) $candidate['generatedByName']
					: 'Historical offer baseline';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$inserted = $wpdb->insert(
					$this->offer_reservations_table,
					array(
						'applicationId' => $application_id,
						'programmeCode' => $programme_code,
						'semester' => $semester,
						'intakeYear' => (int) $year,
						'status' => 'active',
						'generatedLetterId' => !empty($candidate['generatedLetterId']) ? (string) $candidate['generatedLetterId'] : null,
						'reservedAt' => $reserved_at,
						'reservedByName' => $reserved_by,
						'releasedAt' => null,
						'releasedByName' => null,
						'cancellationReason' => null,
						'updatedAt' => $reserved_at,
					)
				);
				if (false === $inserted || 0 === $inserted) {
					throw new Exception('Unable to establish the existing offer baseline for this intake.');
				}
			}
		}

		private function count_active_offer_reservations_for_intake($semester, $year) {
			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$count = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(1) FROM {$this->offer_reservations_table}
					 WHERE semester = %s AND intakeYear = %d AND status = 'active'",
					$semester,
					$year
				)
			);
			if (null === $count || false === $count) {
				throw new Exception('Unable to reconcile active offer reservations for this intake.');
			}

			return max(0, (int) $count);
		}

		public function rest_list_intake_capacities() {
			global $wpdb;

			try {
				$user = $this->current_session_user();
				// The per-semester screen is retired, but keep an empty successful
				// response for older agent clients so they do not receive College-wide
				// figures or fail while their desktop update is rolling out.
				if (!$this->can_view_all_applications($user)) {
					return new WP_REST_Response(
						array(
							'ok' => true,
							'capacities' => array(),
						),
						200
					);
				}
				if (!$this->table_exists($this->intake_capacities_table)) {
					throw new Exception('Placement availability storage is not ready.');
				}

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results(
					"SELECT * FROM {$this->intake_capacities_table} ORDER BY intakeYear ASC, FIELD(semester, 'spring', 'summer', 'fall') ASC",
					ARRAY_A
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'capacities' => array_values(array_map(array($this, 'map_intake_capacity'), (array) $rows)),
					),
					200
				);
			} catch (Throwable $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_save_intake_capacity(WP_REST_Request $request) {
			global $wpdb;

			$params = $request->get_json_params();
			if (!is_array($params)) {
				return $this->json_error_response('Placement availability details are required.', 400);
			}

			try {
				$user = $this->current_session_user();
				if (!$this->is_admin_user($user)) {
					return $this->json_error_response('Administrator access required.', 403);
				}

				$semester = $this->normalize_semester_code($params['semester'] ?? '', true);
				$year = (int) $this->normalize_intake_year($params['intakeYear'] ?? '', true);
				$available_raw = $params['availablePlacements'] ?? null;
				if (
					!(is_int($available_raw) || (is_string($available_raw) && 1 === preg_match('/^[0-9]+$/', $available_raw)))
					|| (int) $available_raw < 0
					|| (int) $available_raw > 1000000
				) {
					throw new Exception('Available placements must be a non-negative whole number no greater than 1,000,000.');
				}
				$desired_available = (int) $available_raw;
				$expected_updated_at = isset($params['expectedUpdatedAt'])
					? trim((string) $params['expectedUpdatedAt'])
					: '';
				$expected_version = null;
				if ('' !== $expected_updated_at) {
					try {
						$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);
					} catch (Throwable $version_error) {
						throw new Exception('Invalid placement availability version.');
					}
				}

				if (false === $wpdb->query('START TRANSACTION')) {
					throw new Exception('Unable to start the placement availability update.');
				}
				try {
					// Observe first without taking the capacity lock. A first-time
					// configuration must lock historical application rows before the
					// capacity row, matching the application-first order used by offer
					// generation and avoiding a capacity/application deadlock.
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$observed_existing = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$this->intake_capacities_table} WHERE semester = %s AND intakeYear = %d LIMIT 1",
							$semester,
							$year
						),
						ARRAY_A
					);
					if (!$observed_existing) {
						$this->backfill_historical_offer_reservations_for_intake($semester, $year);
					}
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$existing = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$this->intake_capacities_table} WHERE semester = %s AND intakeYear = %d LIMIT 1 FOR UPDATE",
							$semester,
							$year
						),
						ARRAY_A
					);
					if ($existing) {
						if (null === $expected_version) {
							throw new Exception('The current placement availability version is required when updating an existing intake.');
						}
						if ((string) $existing['updatedAt'] !== (string) $expected_version) {
							throw new Exception(self::STALE_INTAKE_CAPACITY_ERROR);
						}
					} elseif (null !== $expected_version) {
						// A client that saw a row must not silently recreate it after
						// another administrator deleted it.
						throw new Exception(self::STALE_INTAKE_CAPACITY_ERROR);
					}
					$reserved = $this->count_active_offer_reservations_for_intake($semester, $year);
					if ($desired_available > 1000000 - $reserved) {
						throw new Exception('Available placements plus active offer reservations exceed the supported limit of 1,000,000.');
					}
					$total = $desired_available + $reserved;

					if ($existing) {
						$written = $wpdb->query(
							$wpdb->prepare(
								"UPDATE {$this->intake_capacities_table}
								 SET totalPlacements = %d, reservedPlacements = %d, updatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3)
								 WHERE semester = %s AND intakeYear = %d AND updatedAt = %s",
								$total,
								$reserved,
								$user['name'],
								$semester,
								$year,
								$expected_version
							)
						);
					} else {
						$written = $wpdb->query(
							$wpdb->prepare(
								"INSERT INTO {$this->intake_capacities_table}
									(semester, intakeYear, totalPlacements, reservedPlacements, updatedByName, createdAt, updatedAt)
								 VALUES (%s, %d, %d, %d, %s, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3))",
								$semester,
								$year,
								$total,
								$reserved,
								$user['name']
							)
						);
						if (false === $written) {
							// A concurrent create may have won after the gap lock/read. Never
							// turn this create into an unversioned update.
							throw new Exception(self::STALE_INTAKE_CAPACITY_ERROR);
						}
					}
					if (false === $written) {
						throw new Exception('Unable to save placement availability.');
					}

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$saved = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$this->intake_capacities_table} WHERE semester = %s AND intakeYear = %d LIMIT 1",
							$semester,
							$year
						),
						ARRAY_A
					);
					if (!$saved) {
						throw new Exception('Unable to verify the saved placement availability.');
					}
					if (false === $wpdb->query('COMMIT')) {
						throw new Exception('Unable to commit placement availability.');
					}
				} catch (Throwable $write_error) {
					$wpdb->query('ROLLBACK');
					throw $write_error;
				}

				return new WP_REST_Response(array('ok' => true, 'capacity' => $this->map_intake_capacity($saved)), 200);
			} catch (Throwable $error) {
				return $this->json_error_response(
					$error->getMessage(),
					self::STALE_INTAKE_CAPACITY_ERROR === $error->getMessage()
					|| $this->is_capacity_conflict_message($error->getMessage())
						? 409
						: 400
				);
			}
		}

		public function rest_delete_intake_capacity(WP_REST_Request $request) {
			global $wpdb;
			$params = $request->get_json_params();
			$expected_updated_at = is_array($params) && isset($params['expectedUpdatedAt'])
				? trim((string) $params['expectedUpdatedAt'])
				: '';
			if ('' === $expected_updated_at) {
				return $this->json_error_response('The current placement availability version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				if (!$this->is_admin_user($user)) {
					return $this->json_error_response('Administrator access required.', 403);
				}
				$semester = $this->normalize_semester_code((string) $request['semester'], true);
				$year = (int) $this->normalize_intake_year((string) $request['intake_year'], true);
				try {
					$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);
				} catch (Throwable $version_error) {
					throw new Exception('Invalid placement availability version.');
				}

				if (false === $wpdb->query('START TRANSACTION')) {
					throw new Exception('Unable to start the placement availability deletion.');
				}
				try {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$existing = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$this->intake_capacities_table} WHERE semester = %s AND intakeYear = %d LIMIT 1 FOR UPDATE",
							$semester,
							$year
						),
						ARRAY_A
					);
					if (!$existing) {
						throw new Exception(self::STALE_INTAKE_CAPACITY_ERROR);
					}
					if ((string) $existing['updatedAt'] !== (string) $expected_version) {
						throw new Exception(self::STALE_INTAKE_CAPACITY_ERROR);
					}
					// The counter is the fast path, while the row count is a defensive
					// reconciliation check. Never delete an intake that would strand an
					// active reservation even if legacy/manual data made the counter stale.
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$active_reservations = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT COUNT(1) FROM {$this->offer_reservations_table}
							 WHERE semester = %s AND intakeYear = %d AND status = 'active'",
							$semester,
							$year
						)
					);
					if (null === $active_reservations || false === $active_reservations) {
						throw new Exception('Unable to verify active offer reservations before deleting this intake.');
					}
					if ((int) $existing['reservedPlacements'] > 0 || (int) $active_reservations > 0) {
						throw new Exception('Placement availability conflict: Cancel all active offer reservations before deleting this intake.');
					}

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$deleted = $wpdb->delete(
						$this->intake_capacities_table,
						array('semester' => $semester, 'intakeYear' => $year),
						array('%s', '%d')
					);
					if (false === $deleted || 1 !== (int) $deleted) {
						throw new Exception('Unable to delete placement availability.');
					}
					if (false === $wpdb->query('COMMIT')) {
						throw new Exception('Unable to commit placement availability deletion.');
					}
				} catch (Throwable $write_error) {
					$wpdb->query('ROLLBACK');
					throw $write_error;
				}

				return new WP_REST_Response(
					array('ok' => true, 'deleted' => true, 'semester' => $semester, 'intakeYear' => $year),
					200
				);
			} catch (Throwable $error) {
				return $this->json_error_response(
					$error->getMessage(),
					self::STALE_INTAKE_CAPACITY_ERROR === $error->getMessage()
					|| $this->is_capacity_conflict_message($error->getMessage())
						? 409
						: 400
				);
			}
		}

		private function current_notification_event_mysql_datetime() {
			return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.v');
		}

		private function encode_notification_event_cursor($created_at, $event_id = '') {
			$created_at_iso = $this->mysql_datetime_to_iso($created_at);
			if (empty($created_at_iso)) {
				throw new Exception('Unable to create the notification cursor.');
			}

			return $created_at_iso . '|' . (string) $event_id;
		}

		private function parse_notification_event_cursor($value, $fallback_mysql) {
			$value = trim((string) $value);
			if ('' === $value) {
				return array(
					'createdAt' => $fallback_mysql,
					'id' => '',
				);
			}

			$parts = explode('|', $value, 2);
			try {
				$date = new DateTimeImmutable($parts[0], new DateTimeZone('UTC'));
			} catch (Exception $error) {
				return null;
			}

			$event_id = isset($parts[1]) ? trim((string) $parts[1]) : '';
			if ('' !== $event_id && 1 !== preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._:-]{0,190}$/', $event_id)) {
				return null;
			}

			return array(
				'createdAt' => $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.v'),
				'id' => $event_id,
			);
		}

		public function rest_notification_events(WP_REST_Request $request) {
			global $wpdb;

			try {
				$user = $this->current_session_user();
				$upper_bound_mysql = $this->current_notification_event_mysql_datetime();
				$empty_cursor = $this->encode_notification_event_cursor($upper_bound_mysql);

				if (!$this->can_view_all_applications($user)) {
					return new WP_REST_Response(
						array(
							'ok' => true,
							'cursor' => $empty_cursor,
							'events' => array(),
							'hasMore' => false,
						),
						200
					);
				}

				$since_value = sanitize_text_field((string) $request->get_param('since'));
				$since = $this->parse_notification_event_cursor($since_value, $upper_bound_mysql);
				if (null === $since) {
					return $this->json_error_response('Invalid notification cursor.', 400);
				}

				$query_args = array();
				if ('' === $since['id']) {
					$cursor_filter_sql = 'activity.createdAt >= %s';
					$query_args[] = $since['createdAt'];
				} else {
					$cursor_filter_sql = '(activity.createdAt > %s OR (activity.createdAt = %s AND activity.id > %s))';
					$query_args[] = $since['createdAt'];
					$query_args[] = $since['createdAt'];
					$query_args[] = $since['id'];
				}
				$visibility = $this->application_visibility_condition_sql($user, 'app');
				$query_args = array_merge($query_args, $visibility['args']);
				$query_args[] = $upper_bound_mysql;
				$query_args[] = self::NOTIFICATION_EVENT_PAGE_SIZE;

				// Only the durable agent-document-upload kind is sound-eligible.
				// Ordinary document timeline rows include preparation uploads,
				// assessments, and removals and must never enter this feed.
				$notification_document_kind = self::NOTIFICATION_DOCUMENT_ACTIVITY_KIND;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT activity.id, activity.applicationId, activity.kind, activity.title,
						activity.actorName, activity.createdAt, app.referenceCode, app.fullName
						FROM {$this->activities_table} activity
						INNER JOIN {$this->applications_table} app ON app.id = activity.applicationId
						WHERE activity.actorRole = 'agent'
						AND {$cursor_filter_sql}
						AND {$visibility['sql']}
						AND activity.createdAt <= %s
						AND activity.kind IN ('workflow', '{$notification_document_kind}')
						AND COALESCE(app.isTestData, 0) = 0
						ORDER BY activity.createdAt ASC, activity.id ASC
						LIMIT %d",
						$query_args
					),
					ARRAY_A
				);

				if (!is_array($rows)) {
					return $this->json_error_response('Unable to load notification events.', 503);
				}

				$rows = array_slice($rows, 0, self::NOTIFICATION_EVENT_PAGE_SIZE);
				$has_more = self::NOTIFICATION_EVENT_PAGE_SIZE === count($rows);
				$events = array_map(
					function ($row) {
						return array(
							'id' => $row['id'],
							'type' => self::NOTIFICATION_DOCUMENT_ACTIVITY_KIND === $row['kind']
								? 'document-uploaded'
								: ('workflow' === $row['kind'] ? 'application-submitted' : 'application-updated'),
							'applicationId' => $row['applicationId'],
							'referenceCode' => $row['referenceCode'],
							'applicantName' => $row['fullName'],
							'title' => $row['title'],
							'actorName' => $row['actorName'],
							'createdAt' => $this->mysql_datetime_to_iso($row['createdAt']),
						);
					},
					$rows
				);

				$cursor = $empty_cursor;
				if ($has_more) {
					$last_row = $rows[count($rows) - 1];
					$cursor = $this->encode_notification_event_cursor($last_row['createdAt'], $last_row['id']);
				}

				return new WP_REST_Response(
					array(
						'ok' => true,
						'cursor' => $cursor,
						'events' => $events,
						'hasMore' => $has_more,
					),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_get_profile() {
			global $wpdb;

			$user_id = get_current_user_id();
			$identity = $this->authoritative_agency_identity($user_id);
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->agency_profiles_table} WHERE wordpressUserId = %d LIMIT 1",
					$user_id
				),
				ARRAY_A
			);

			if (!$row) {
				return new WP_REST_Response(
					array(
						'ok'      => true,
						'profile' => array(
							'id'                     => null,
							'source'                 => 'session-default',
							'agencyName'             => $identity['agencyName'],
							'consultantName'         => '',
							'consultantEmail'        => $identity['consultantEmail'],
							'consultantPhone'        => '',
							'profileComplete'        => false,
							'defaultApplicationRoute' => 'standard',
							'agreementOnFile'        => false,
							'authorizationOnFile'    => false,
							'notes'                  => '',
							'updatedAt'              => null,
						),
					),
					200
				);
			}

			if (
				(string) ($row['wordpressUsername'] ?? '') !== (string) $identity['wordpressUsername']
				|| strtolower((string) ($row['wordpressEmail'] ?? '')) !== strtolower((string) $identity['wordpressEmail'])
				|| (string) ($row['agencyName'] ?? '') !== (string) $identity['agencyName']
				|| strtolower((string) ($row['consultantEmail'] ?? '')) !== strtolower((string) $identity['consultantEmail'])
			) {
				if (!$this->sync_authoritative_agency_identity($user_id)) {
					return $this->json_error_response('Unable to synchronize the WordPress agency identity.', 500);
				}

				$row['wordpressUsername'] = $identity['wordpressUsername'];
				$row['wordpressEmail']    = $identity['wordpressEmail'];
				$row['agencyName']        = $identity['agencyName'];
				$row['consultantEmail']   = $identity['consultantEmail'];
			}
			$profile_complete = '' !== trim((string) $identity['agencyName'])
				&& is_email((string) $identity['consultantEmail'])
				&& '' !== trim((string) ($row['consultantName'] ?? ''))
				&& '' !== trim((string) ($row['consultantPhone'] ?? ''));

			return new WP_REST_Response(
				array(
					'ok'      => true,
					'profile' => array(
						'id'                     => $row['id'],
						'source'                 => 'saved',
						'agencyName'             => $identity['agencyName'],
						'consultantName'         => isset($row['consultantName']) ? trim((string) $row['consultantName']) : '',
						'consultantEmail'        => $identity['consultantEmail'],
						'consultantPhone'        => $row['consultantPhone'] ?? '',
						'profileComplete'        => $profile_complete,
						'defaultApplicationRoute' => $row['defaultApplicationRoute'] ?? 'standard',
						'agreementOnFile'        => !empty($row['agreementOnFile']),
						'authorizationOnFile'    => !empty($row['authorizationOnFile']),
						'notes'                  => $row['notes'] ?? '',
						'updatedAt'              => $row['updatedAt'] ?? null,
					),
				),
				200
			);
		}

		public function rest_save_profile(WP_REST_Request $request) {
			global $wpdb;

			$params = (array) $request->get_json_params();
			if (isset($params['draft']) && !is_array($params['draft'])) {
				return $this->json_error_response('Agency Profile details must be an object.', 400);
			}
			$draft = isset($params['draft']) ? $params['draft'] : array();
			foreach (
				array(
					'consultantName' => 'Consultant name',
					'consultantPhone' => 'Consultant phone',
					'defaultApplicationRoute' => 'Default application route',
					'notes' => 'Agency Profile notes',
				) as $field => $label
			) {
				if (
					array_key_exists($field, $draft)
					&& !(null === $draft[$field] && 'notes' === $field)
					&& !is_string($draft[$field])
				) {
					return $this->json_error_response($label . ' must be text.', 400);
				}
			}
			if (
				isset($draft['defaultApplicationRoute'])
				&& !in_array($draft['defaultApplicationRoute'], array('standard', 'postgraduate'), true)
			) {
				return $this->json_error_response('Default application route is invalid.', 400);
			}

			$consultant_name  = isset($draft['consultantName']) ? trim($draft['consultantName']) : '';

			if (empty($consultant_name)) {
				return $this->json_error_response('Consultant name is required.', 400);
			}
			$consultant_phone = isset($draft['consultantPhone']) ? trim((string) $draft['consultantPhone']) : '';
			if (empty($consultant_phone)) {
				return $this->json_error_response('Consultant phone is required.', 400);
			}

			$user_id          = get_current_user_id();
			$identity         = $this->authoritative_agency_identity($user_id);
			if (empty($identity['agencyName']) || !is_email((string) $identity['consultantEmail'])) {
				return $this->json_error_response('Update the WordPress account display name and email before saving the agency profile.', 400);
			}

			$existing = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->agency_profiles_table} WHERE wordpressUserId = %d LIMIT 1",
					$user_id
				),
				ARRAY_A
			);
			$current_wp_user = wp_get_current_user();
			$can_manage_trusted_document_flags = $current_wp_user
				&& !empty($current_wp_user->roles)
				&& in_array('administrator', (array) $current_wp_user->roles, true);
			if ($can_manage_trusted_document_flags) {
				foreach (array('agreementOnFile', 'authorizationOnFile') as $trusted_flag) {
					if (array_key_exists($trusted_flag, $draft) && !is_bool($draft[$trusted_flag])) {
						return $this->json_error_response('Agency document status flags must be true or false.', 400);
					}
				}
			}

			$route = isset($draft['defaultApplicationRoute']) && $draft['defaultApplicationRoute'] === 'postgraduate'
				? 'postgraduate'
				: 'standard';

			$data = array(
				'wordpressUsername'      => $identity['wordpressUsername'],
				'wordpressEmail'         => $identity['wordpressEmail'],
				'agencyName'             => $identity['agencyName'],
				'consultantName'         => $consultant_name,
				'consultantEmail'        => $identity['consultantEmail'],
				'consultantPhone'        => $consultant_phone,
				'defaultApplicationRoute' => $route,
				'agreementOnFile'        => $can_manage_trusted_document_flags
					? (!empty($draft['agreementOnFile']) ? 1 : 0)
					: (!empty($existing['agreementOnFile']) ? 1 : 0),
				'authorizationOnFile'    => $can_manage_trusted_document_flags
					? (!empty($draft['authorizationOnFile']) ? 1 : 0)
					: (!empty($existing['authorizationOnFile']) ? 1 : 0),
				'notes'                  => isset($draft['notes']) ? trim($draft['notes']) : null,
				'updatedAt'              => current_time('mysql', true),
			);

			if ($existing) {
				$written = $wpdb->update(
					$this->agency_profiles_table,
					$data,
					array('wordpressUserId' => $user_id)
				);
				if (false === $written) {
					return $this->json_error_response('Unable to save the agency profile.', 500);
				}
				$profile_id = $existing['id'];
			} else {
				$data['id']              = wp_generate_uuid4();
				$data['wordpressUserId'] = $user_id;
				$data['createdAt']       = current_time('mysql', true);
				$written = $wpdb->insert($this->agency_profiles_table, $data);
				if (false === $written || 0 === $written) {
					return $this->json_error_response('Unable to save the agency profile.', 500);
				}
				$profile_id = $data['id'];
			}

			$saved = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->agency_profiles_table} WHERE id = %s LIMIT 1",
					$profile_id
				),
				ARRAY_A
			);
			if (!$saved) {
				return $this->json_error_response('Unable to reload the saved agency profile.', 500);
			}
			unset($this->agency_profile_cache[(int) $user_id]);
			if (!$this->sync_authoritative_agency_identity($user_id)) {
				return $this->json_error_response('The profile was saved, but its application contact snapshots could not be synchronized. Please try again.', 500);
			}

			return new WP_REST_Response(
				array(
					'ok'      => true,
					'profile' => array(
						'id'                     => $saved['id'],
						'source'                 => 'saved',
						'agencyName'             => $identity['agencyName'],
						'consultantName'         => $saved['consultantName'],
						'consultantEmail'        => $identity['consultantEmail'],
						'consultantPhone'        => $saved['consultantPhone'] ?? '',
						'profileComplete'        => true,
						'defaultApplicationRoute' => $saved['defaultApplicationRoute'] ?? 'standard',
						'agreementOnFile'        => !empty($saved['agreementOnFile']),
						'authorizationOnFile'    => !empty($saved['authorizationOnFile']),
						'notes'                  => $saved['notes'] ?? '',
						'updatedAt'              => $saved['updatedAt'] ?? null,
					),
				),
				200
			);
		}

		private function agent_summary($agent, $profile = null) {
			$agency_name = $this->authoritative_agency_name($agent);
			$consultant_name = $profile && !empty($profile['consultantName']) ? (string) $profile['consultantName'] : '';
			$consultant_phone = $profile && !empty($profile['consultantPhone']) ? (string) $profile['consultantPhone'] : '';
			$active = $this->is_agent_account_active((int) $agent->ID);
			return array(
				'id' => (int) $agent->ID,
				'username' => (string) $agent->user_login,
				'name' => (string) $agent->display_name,
				'email' => (string) $agent->user_email,
				'agencyName' => $agency_name,
				'consultantName' => $consultant_name,
				'consultantEmail' => (string) $agent->user_email,
				'consultantPhone' => $consultant_phone,
				'profileComplete' => '' !== $agency_name && is_email((string) $agent->user_email) && '' !== $consultant_name && '' !== $consultant_phone,
				'defaultApplicationRoute' => $profile && isset($profile['defaultApplicationRoute']) && 'postgraduate' === $profile['defaultApplicationRoute'] ? 'postgraduate' : 'standard',
				'agreementOnFile' => $profile && !empty($profile['agreementOnFile']),
				'authorizationOnFile' => $profile && !empty($profile['authorizationOnFile']),
				'active' => $active,
				'deactivatedAt' => $active
					? null
					: $this->trim_to_null(get_user_meta((int) $agent->ID, self::AGENT_DEACTIVATED_AT_META_KEY, true)),
			);
		}

		private function agent_profiles_by_user($agents) {
			global $wpdb;

			$profiles_by_user = array();
			if (empty($agents)) {
				return $profiles_by_user;
			}

			$agent_ids = array_values(array_filter(array_map('absint', wp_list_pluck($agents, 'ID'))));
			if (empty($agent_ids)) {
				return $profiles_by_user;
			}

			$id_list = implode(',', $agent_ids);
			// IDs come only from WP_User objects and are normalized with absint above.
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$profiles = $wpdb->get_results("SELECT * FROM {$this->agency_profiles_table} WHERE wordpressUserId IN ({$id_list})", ARRAY_A);
			foreach ((array) $profiles as $profile) {
				$profiles_by_user[(int) $profile['wordpressUserId']] = $profile;
			}

			return $profiles_by_user;
		}

		public function rest_list_agents() {
			global $wpdb;
			$user = $this->current_session_user();
			$can_assign_any_owner = $this->can_assign_application_owner($user);
			$can_prepare_advancement = $this->can_manage_foundation_advancement($user);
			if (!$can_assign_any_owner && !$can_prepare_advancement) {
				return $this->json_error_response('Administrator, Admissions Officer, or Foundation advancement access required.', 403);
			}

			$agents = $can_assign_any_owner
				? array_values(array_filter(
					get_users(array('role__in' => $this->external_agent_roles(), 'orderby' => 'display_name', 'order' => 'ASC')),
					function ($agent) {
						return $this->is_manageable_external_agent($agent)
							&& $this->is_agent_account_active((int) $agent->ID);
					}
				))
				: array();
			if ($can_prepare_advancement) {
				$advancement_owner = get_user_by('login', self::FOUNDATION_ADVANCEMENT_OWNER_LOGIN);
				if (!$advancement_owner || empty($advancement_owner->ID)) {
					if (!$can_assign_any_owner) {
						return $this->json_error_response('The MC-ADMISSIONS-DPT WordPress account is not available.', 409);
					}
				} else {
					$already_listed = false;
					foreach ($agents as $agent) {
						if ((int) $agent->ID === (int) $advancement_owner->ID) {
							$already_listed = true;
							break;
						}
					}
					if (!$already_listed) {
						$agents[] = $advancement_owner;
					}
				}
			}
			$profiles_by_user = $this->agent_profiles_by_user($agents);

			return new WP_REST_Response(array(
				'ok' => true,
				'agents' => array_values(array_map(function ($agent) use ($profiles_by_user) {
					return $this->agent_summary($agent, isset($profiles_by_user[(int) $agent->ID]) ? $profiles_by_user[(int) $agent->ID] : null);
				}, $agents)),
			), 200);
		}

		public function rest_manage_agents() {
			$user = $this->current_session_user();
			if (!$this->is_admin_user($user)) {
				return $this->json_error_response('Administrator access required.', 403);
			}

			$agents = array_values(array_filter(
				get_users(array('role__in' => $this->external_agent_roles(), 'orderby' => 'display_name', 'order' => 'ASC')),
				function ($agent) {
					return $this->is_manageable_external_agent($agent);
				}
			));
			$profiles_by_user = $this->agent_profiles_by_user($agents);

			return new WP_REST_Response(array(
				'ok' => true,
				'agents' => array_values(array_map(function ($agent) use ($profiles_by_user) {
					return $this->agent_summary($agent, isset($profiles_by_user[(int) $agent->ID]) ? $profiles_by_user[(int) $agent->ID] : null);
				}, $agents)),
			), 200);
		}

		public function rest_update_agent_status(WP_REST_Request $request) {
			$user = $this->current_session_user();
			if (!$this->is_admin_user($user)) {
				return $this->json_error_response('Administrator access required.', 403);
			}

			$params = $request->get_json_params();
			if (!array_key_exists('active', (array) $params) || !is_bool($params['active'])) {
				return $this->json_error_response('Agent active status must be true or false.', 400);
			}

			$agent_id = absint($request['agent_id']);
			$agent = get_userdata($agent_id);
			if (!$this->is_manageable_external_agent($agent)) {
				return $this->json_error_response('The selected account is not an external agency account.', 400);
			}

			$active = (bool) $params['active'];
			$current_active = $this->is_agent_account_active($agent_id);
			if ($active !== $current_active) {
				$changed_at = current_time('mysql', true);
				$next_epoch = $this->auth_epoch_for_user($agent_id) + 1;
				$actor_id = (int) $user['id'];

				if (!$active) {
					// Fail closed: persist and verify the inactive flag before attempting
					// revocation or audit metadata. Any later failure leaves the account
					// unusable rather than reporting a misleading successful transition.
					if (!$this->write_verified_user_meta($agent_id, self::AGENT_ACTIVE_META_KEY, '0')) {
						return $this->json_error_response('Agent status could not be safely updated.', 500);
					}
					$this->destroy_user_sessions($agent_id);
					if (
						!$this->write_verified_user_meta($agent_id, self::AUTH_EPOCH_META_KEY, $next_epoch)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_STATUS_CHANGED_AT_META_KEY, $changed_at)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_STATUS_CHANGED_BY_META_KEY, $actor_id)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_DEACTIVATED_AT_META_KEY, $changed_at)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_DEACTIVATED_BY_META_KEY, $actor_id)
					) {
						return $this->json_error_response('Agent status could not be safely updated.', 500);
					}
				} else {
					// Revoke every old credential and record the audit trail before making
					// the account active. A partial failure therefore remains fail closed.
					if (
						!$this->write_verified_user_meta($agent_id, self::AUTH_EPOCH_META_KEY, $next_epoch)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_STATUS_CHANGED_AT_META_KEY, $changed_at)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_STATUS_CHANGED_BY_META_KEY, $actor_id)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_REACTIVATED_AT_META_KEY, $changed_at)
						|| !$this->write_verified_user_meta($agent_id, self::AGENT_REACTIVATED_BY_META_KEY, $actor_id)
					) {
						return $this->json_error_response('Agent status could not be safely updated.', 500);
					}
					$this->destroy_user_sessions($agent_id);
					if (!$this->write_verified_user_meta($agent_id, self::AGENT_ACTIVE_META_KEY, '1')) {
						return $this->json_error_response('Agent status could not be safely updated.', 500);
					}
				}

				if (
					$this->is_agent_account_active($agent_id) !== $active
					|| $this->auth_epoch_for_user($agent_id) !== $next_epoch
				) {
					return $this->json_error_response('Agent status could not be safely updated.', 500);
				}
			}

			$profile = $this->owner_agency_profile($agent_id);

			return new WP_REST_Response(array(
				'ok' => true,
				'agent' => $this->agent_summary($agent, $profile),
			), 200);
		}

		private function write_verified_user_meta($user_id, $key, $value) {
			update_user_meta((int) $user_id, (string) $key, $value);

			return (string) get_user_meta((int) $user_id, (string) $key, true) === (string) $value;
		}

		private function destroy_user_sessions($user_id) {
			if (class_exists('WP_Session_Tokens')) {
				WP_Session_Tokens::get_instance((int) $user_id)->destroy_all();
			}
		}

		public function rest_create_agent(WP_REST_Request $request) {
			global $wpdb;
			$user = $this->current_session_user();
			if (!$this->is_admin_user($user)) {
				return $this->json_error_response('Administrator access required.', 403);
			}

			$params = $request->get_json_params();
			$draft = isset($params['draft']) ? (array) $params['draft'] : array();
			$username = sanitize_user(isset($draft['username']) ? $draft['username'] : '', true);
			$email = sanitize_email(isset($draft['email']) ? $draft['email'] : '');
			$name = sanitize_text_field(isset($draft['name']) ? $draft['name'] : '');
			$consultant_name = sanitize_text_field(isset($draft['consultantName']) ? $draft['consultantName'] : '');
			$phone = sanitize_text_field(isset($draft['consultantPhone']) ? $draft['consultantPhone'] : '');
			$password = isset($draft['password']) ? (string) $draft['password'] : '';

			if (!$username || !validate_username($username)) return $this->json_error_response('A valid WordPress username is required.', 400);
			if (username_exists($username)) return $this->json_error_response('That username already exists.', 409);
			if (!$email || !is_email($email)) return $this->json_error_response('A valid email address is required.', 400);
			if (email_exists($email)) return $this->json_error_response('That email address already exists.', 409);
			if (!$name || !$consultant_name || !$phone) return $this->json_error_response('Display name, consultant name, and consultant phone are required.', 400);
			if (strlen($password) < 12) return $this->json_error_response('The temporary password must contain at least 12 characters.', 400);

			$suppress_new_user_email = function () { return false; };
			add_filter('wp_send_new_user_notification_to_user', $suppress_new_user_email);
			add_filter('wp_send_new_user_notification_to_admin', $suppress_new_user_email);
			try {
				$agent_id = wp_insert_user(array(
					'user_login' => $username,
					'user_email' => $email,
					'display_name' => $name,
					'user_pass' => $password,
					'role' => 'mc_agent',
				));
			} finally {
				remove_filter('wp_send_new_user_notification_to_user', $suppress_new_user_email);
				remove_filter('wp_send_new_user_notification_to_admin', $suppress_new_user_email);
			}
			if (is_wp_error($agent_id)) return $this->json_error_response($agent_id->get_error_message(), 400);

			$created_agent = get_userdata($agent_id);
			$agency_name = $this->authoritative_agency_name($created_agent);
			$profile = array(
				'id' => wp_generate_uuid4(),
				'wordpressUserId' => (int) $agent_id,
				'wordpressUsername' => $username,
				'wordpressEmail' => $email,
				'agencyName' => $agency_name,
				'consultantName' => $consultant_name,
				'consultantEmail' => $email,
				'consultantPhone' => $phone,
				'defaultApplicationRoute' => 'standard',
				'agreementOnFile' => 0,
				'authorizationOnFile' => 0,
				'notes' => null,
				'createdAt' => current_time('mysql', true),
				'updatedAt' => current_time('mysql', true),
			);
			$profile_inserted = $wpdb->insert($this->agency_profiles_table, $profile);
			if (false === $profile_inserted || 0 === $profile_inserted) {
				$account_removed = false;
				if (!function_exists('wp_delete_user')) {
					$user_functions = ABSPATH . 'wp-admin/includes/user.php';
					if (file_exists($user_functions)) {
						require_once $user_functions;
					}
				}
				if (function_exists('wp_delete_user')) {
					$account_removed = (bool) wp_delete_user((int) $agent_id);
				}
				$message = $account_removed
					? 'The WordPress account was created, but its required Agency Profile could not be saved. The incomplete account was removed; please try again.'
					: sprintf(
						'The required Agency Profile could not be saved. The incomplete WordPress account remains and must be removed manually: %s (user ID %d).',
						$username,
						(int) $agent_id
					);
				return $this->json_error_response($message, 500);
			}

			return new WP_REST_Response(array(
				'ok' => true,
				'agent' => $this->agent_summary($created_agent, $profile),
			), 201);
		}

		public function rest_reassign_application_agent(WP_REST_Request $request) {
			global $wpdb;
			$user = $this->current_session_user();
			if (!$this->is_admin_user($user)) {
				return $this->json_error_response('Administrator access required.', 403);
			}
			$params = $request->get_json_params();
			if (!is_array($params) || count($params) !== 2
				|| !isset($params['agentId'], $params['expectedUpdatedAt'])
				|| !is_int($params['agentId']) || $params['agentId'] <= 0
				|| !is_string($params['expectedUpdatedAt'])
				|| !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/D', $params['expectedUpdatedAt'])) {
				return $this->json_error_response('A valid target agent and application version are required.', 400);
			}
			try {
				$expected = $this->iso_to_mysql_datetime($params['expectedUpdatedAt']);
			} catch (Exception $error) {
				return $this->json_error_response('Invalid application version.', 400);
			}
			$application_id = (string) $request['application_id'];
			if (false === $wpdb->query('START TRANSACTION')) {
				return $this->json_error_response('Unable to start the reassignment transaction.', 500);
			}
			try {
				$application = $this->get_authorized_application_base($application_id, $user, true);
				if ((string) $application['updatedAt'] !== $expected) {
					throw new Exception(self::STALE_APPLICATION_ERROR, 409);
				}
				if (!$this->application_agent_reassignment_eligible($application)) {
					throw new Exception('Only submitted, non-trashed external-agent applications can be reallocated.', 409);
				}
				$old_id = (int) $application['wordpressUserId'];
				$new_id = $params['agentId'];
				if ($old_id === $new_id) {
					throw new Exception('Select a different agent.', 400);
				}
				$agent = get_userdata($new_id);
				if (!$this->is_manageable_external_agent($agent) || !$this->is_agent_account_active($new_id)) {
					throw new Exception('The selected agent is not an active external agency account.', 400);
				}
				$identity = $this->authoritative_agency_contact($new_id, array(), true);
				// Only ownership/contact fields change. Existing case ID, student data,
				// stage, documents, financial records and workflow history remain intact.
				$written = $wpdb->query($wpdb->prepare(
					"UPDATE {$this->applications_table} SET wordpressUserId = %d, wordpressUsername = %s, wordpressEmail = %s, agencyName = %s, consultantName = %s, consultantEmail = %s, consultantPhone = %s, lastUpdatedByName = %s, updatedAt = GREATEST(CURRENT_TIMESTAMP(3), DATE_ADD(updatedAt, INTERVAL 1000 MICROSECOND)) WHERE id = %s AND wordpressUserId = %d AND updatedAt = %s",
					$new_id, $identity['wordpressUsername'], $identity['wordpressEmail'],
					$identity['agencyName'], $identity['consultantName'], $identity['consultantEmail'],
					$identity['consultantPhone'], $user['name'], $application_id, $old_id, $expected
				));
				if (false === $written) {
					throw new Exception('Unable to reallocate the application.', 500);
				}
				if (1 !== $written) {
					throw new Exception(self::STALE_APPLICATION_ERROR, 409);
				}
				try {
					$this->create_required_activity(
						$application_id, $user, 'application', 'Application reallocated to another agent',
						sprintf('Previous owner: %s (#%d); new owner: %s (#%d).', (string) $application['wordpressUsername'], $old_id, $identity['wordpressUsername'], $new_id),
						'Unable to record the application reassignment activity.'
					);
				} catch (Throwable $audit_error) {
					throw new Exception('Unable to record the application reassignment activity.', 500);
				}
				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the reassignment transaction.', 500);
				}
			} catch (Throwable $error) {
				$wpdb->query('ROLLBACK');
				$status = in_array($error->getCode(), array(400, 409, 500), true) ? $error->getCode() : 400;
				return $this->json_error_response($status === 500 ? 'Unable to reallocate the application. No transfer was confirmed.' : $error->getMessage(), $status);
			}
			return new WP_REST_Response(array('ok' => true, 'applicationId' => $application_id), 200);
		}

		private function application_agent_reassignment_eligible($application) {
			$stage = $this->canonical_status_key((string) ($application['status'] ?? ''));
			return !in_array($stage, array('profile-preparation', 'trashed'), true)
				&& !$this->is_foundation_advancement_programme((string) ($application['programmeCode'] ?? ''))
				&& $this->is_manageable_external_agent(get_userdata((int) ($application['wordpressUserId'] ?? 0)));
		}

		public function rest_get_application(WP_REST_Request $request) {
			try {
				$user = $this->current_session_user();
				$application = $this->get_admission_application_case($user, $request['application_id']);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $application,
					),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_check_application_passport(WP_REST_Request $request) {
			$params = $request->get_json_params();
			$passport_number = is_array($params) && array_key_exists('passportNumber', $params)
				? $params['passportNumber']
				: null;

			if (!is_string($passport_number) || '' === $this->normalize_passport_number_for_duplicate_check($passport_number)) {
				return new WP_REST_Response(
					array(
						'ok' => false,
						'duplicate' => false,
						'error' => 'A passport number is required.',
					),
					400
				);
			}

			try {
				$user = $this->current_session_user();
				if (!$this->is_external_agent_user($user)) {
					return new WP_REST_Response(array('ok' => true, 'duplicate' => false), 200);
				}

				$exclude_application_id = null;
				$requested_application_id = is_array($params) && isset($params['applicationId'])
					? trim((string) $params['applicationId'])
					: '';
				if ('' !== $requested_application_id) {
					try {
						$current_application = $this->get_authorized_application_base(
							$requested_application_id,
							$user
						);
						$exclude_application_id = isset($current_application['id'])
							? (string) $current_application['id']
							: null;
					} catch (Exception $authorization_error) {
						// Do not reveal whether a record owned by another agency exists.
						// Ignoring an unauthorized exclusion also prevents it from being
						// used to hide a real duplicate from this preflight check.
						$exclude_application_id = null;
					}
				}

				$duplicate = $this->duplicate_passport_application_exists(
					$passport_number,
					$exclude_application_id
				);
				if ($duplicate) {
					return new WP_REST_Response(
						array(
							'ok' => false,
							'duplicate' => true,
							'error' => self::DUPLICATE_PASSPORT_ERROR,
						),
						409
					);
				}

				return new WP_REST_Response(array('ok' => true, 'duplicate' => false), 200);
			} catch (Exception $error) {
				return new WP_REST_Response(
					array(
						'ok' => false,
						'duplicate' => false,
						'error' => self::PASSPORT_CHECK_UNAVAILABLE_ERROR,
					),
					503
				);
			}
		}

		public function rest_save_application(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (empty($params['draft']) || empty($params['mode'])) {
				return $this->json_error_response('Application details and action are required.', 400);
			}
			if (
				!empty($params['applicationId'])
				&& (!isset($params['expectedUpdatedAt']) || '' === trim((string) $params['expectedUpdatedAt']))
			) {
				return $this->json_error_response('Application version is required when updating an existing application.', 400);
			}

			try {
				$user = $this->current_session_user();
				$saved = $this->save_admission_application(
					array(
						'applicationId' => isset($params['applicationId']) ? (string) $params['applicationId'] : null,
						'expectedUpdatedAt' => isset($params['expectedUpdatedAt']) ? (string) $params['expectedUpdatedAt'] : null,
						'isTestData' => array_key_exists('isTestData', $params) ? (bool) $params['isTestData'] : null,
						'mode' => (string) $params['mode'],
						'draft' => (array) $params['draft'],
						'user' => $user,
						'assignedAgentId' => isset($params['assignedAgentId']) ? absint($params['assignedAgentId']) : 0,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'applicationId' => $saved['id'],
						'application' => $this->application_board_response_for_user($saved['application'], $user),
						'caseRecord' => $this->application_case_response_for_user($saved['caseRecord'], $user),
					),
					200
				);
			} catch (Exception $error) {
				$message = $error->getMessage();
				$status = self::STALE_APPLICATION_ERROR === $message
					|| self::DUPLICATE_PASSPORT_ERROR === $message
					|| $this->is_capacity_conflict_message($message)
					? 409
					: (self::PASSPORT_CHECK_UNAVAILABLE_ERROR === $message
						? 503
						: (
						false !== stripos($message, 'foundation advancement')
						&& false !== stripos($message, 'permission')
							? 403
							: 400
						)
					);
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_update_workflow(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (empty($params['applicationId']) || empty($params['status'])) {
				return $this->json_error_response('Application id and status are required.', 400);
			}
			if (empty($params['expectedUpdatedAt'])) {
				return $this->json_error_response('Application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$saved = $this->update_admission_application_workflow(
					array(
						'applicationId' => (string) $params['applicationId'],
						'expectedUpdatedAt' => isset($params['expectedUpdatedAt']) ? (string) $params['expectedUpdatedAt'] : null,
						'status' => (string) $params['status'],
						'note' => isset($params['note']) ? (string) $params['note'] : null,
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'applicationId' => $saved['id'],
						'application' => $saved['application'],
						'caseRecord' => $saved['caseRecord'],
						'stageChanged' => !empty($saved['stageChanged']),
						'staleCommandIgnored' => !empty($saved['staleCommandIgnored']),
					),
					200
				);
			} catch (Exception $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage()
					? 409
					: (
						false !== stripos($error->getMessage(), 'foundation advancement')
						&& false !== stripos($error->getMessage(), 'permission')
							? 403
							: 400
					);
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_update_operations(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (empty($params['draft'])) {
				return $this->json_error_response('Operations payload is required.', 400);
			}
			if (!isset($params['expectedUpdatedAt']) || '' === trim((string) $params['expectedUpdatedAt'])) {
				return $this->json_error_response('Application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$application = $this->update_admission_application_operations(
					array(
						'applicationId' => (string) $request['application_id'],
						'draft' => (array) $params['draft'],
						'expectedUpdatedAt' => isset($params['expectedUpdatedAt']) ? (string) $params['expectedUpdatedAt'] : null,
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $this->application_case_response_for_user($application, $user),
					),
					200
				);
			} catch (Exception $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage() ? 409 : 400;
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_record_finance_workspace(WP_REST_Request $request) {
			$params = $request->get_json_params();
			if (!is_array($params)) {
				return $this->json_error_response('Finance payload is required.', 400);
			}

			$action = isset($params['action']) ? sanitize_key((string) $params['action']) : '';
			$expected_updated_at = isset($params['expectedUpdatedAt'])
				? trim((string) $params['expectedUpdatedAt'])
				: '';
			$draft = isset($params['draft']) && is_array($params['draft'])
				? $params['draft']
				: array();

			if (!in_array($action, array('commission', 'refund-request', 'refund-payment'), true)) {
				return $this->json_error_response('Finance action is invalid.', 400);
			}
			if ('' === $expected_updated_at) {
				return $this->json_error_response('Application version is required.', 400);
			}
			if (empty($draft)) {
				return $this->json_error_response('Finance details are required.', 400);
			}

			try {
				$user = $this->current_session_user();
				if (!$this->can_manage_finance_workspace($user)) {
					return $this->json_error_response(
						'Only an administrator or Finance Officer can update commission and refund records.',
						403
					);
				}

				$application = $this->record_finance_workspace_action(
					array(
						'applicationId' => (string) $request['application_id'],
						'action' => $action,
						'draft' => $draft,
						'expectedUpdatedAt' => $expected_updated_at,
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $this->application_case_response_for_user($application, $user),
					),
					200
				);
			} catch (Throwable $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage() ? 409 : 400;
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_record_finance_communication(WP_REST_Request $request) {
			$params = $request->get_json_params();
			if (!is_array($params)) {
				return $this->json_error_response('Communication payload is required.', 400);
			}
			if (array_key_exists('sendEmail', $params) && !is_bool($params['sendEmail'])) {
				return $this->json_error_response('sendEmail must be true or false.', 400);
			}

			$expected_updated_at = isset($params['expectedUpdatedAt'])
				? trim((string) $params['expectedUpdatedAt'])
				: '';
			$draft = isset($params['draft']) && is_array($params['draft'])
				? $params['draft']
				: array();
			if ('' === $expected_updated_at) {
				return $this->json_error_response('Application version is required.', 400);
			}
			if (empty($draft)) {
				return $this->json_error_response('Communication details are required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$result = $this->record_finance_workspace_communication(
					array(
						'applicationId' => (string) $request['application_id'],
						'draft' => $draft,
						'expectedUpdatedAt' => $expected_updated_at,
						'sendEmail' => !empty($params['sendEmail']),
						'user' => $user,
					)
				);

				$response = array(
					'ok' => true,
					'application' => $result['application'],
				);
				if (array_key_exists('delivery', $result)) {
					$response['delivery'] = $result['delivery'];
				}

				return new WP_REST_Response($response, 200);
			} catch (Throwable $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage()
					? 409
					: (preg_match('/permission|not allowed/i', $error->getMessage()) ? 403 : 400);
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_send_pending_review_message(WP_REST_Request $request) {
			$params = $request->get_json_params();
			$message = isset($params['message'])
				? trim(sanitize_textarea_field((string) $params['message']))
				: '';
			$expected_updated_at = isset($params['expectedUpdatedAt'])
				? trim((string) $params['expectedUpdatedAt'])
				: '';

			if ('' === $message) {
				return $this->json_error_response('A message to the agent is required.', 400);
			}
			$message_length = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
			if ($message_length > 4000) {
				return $this->json_error_response('The message must be 4,000 characters or fewer.', 400);
			}
			if ('' === $expected_updated_at) {
				return $this->json_error_response('Application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				if (!$this->can_assess_admission_documents($user)) {
					return $this->json_error_response(
						'Only an administrator or Admissions Officer can send a pending-review message.',
						403
					);
				}

				$result = $this->send_pending_review_message(
					array(
						'applicationId' => (string) $request['application_id'],
						'message' => $message,
						'expectedUpdatedAt' => $expected_updated_at,
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $result['application'],
						'delivery' => $result['delivery'],
						'audit' => $result['audit'],
					),
					200
				);
			} catch (Exception $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage() ? 409 : 400;
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_reject_review_application(WP_REST_Request $request) {
			$params = $request->get_json_params();
			$reason = isset($params['reason'])
				? trim(sanitize_textarea_field((string) $params['reason']))
				: '';
			$expected_updated_at = isset($params['expectedUpdatedAt'])
				? trim((string) $params['expectedUpdatedAt'])
				: '';

			if ('' === $reason) {
				return $this->json_error_response('A rejection reason is required.', 400);
			}
			$reason_length = function_exists('mb_strlen') ? mb_strlen($reason) : strlen($reason);
			if ($reason_length > 4000) {
				return $this->json_error_response('The rejection reason must be 4,000 characters or fewer.', 400);
			}
			if ('' === $expected_updated_at) {
				return $this->json_error_response('Application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				if (!$this->can_assess_admission_documents($user)) {
					return $this->json_error_response(
						'Only an administrator or Admissions Officer can reject an application.',
						403
					);
				}

				$result = $this->reject_review_application(
					array(
						'applicationId' => (string) $request['application_id'],
						'reason' => $reason,
						'expectedUpdatedAt' => $expected_updated_at,
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $result['application'],
						'delivery' => $result['delivery'],
						'audit' => $result['audit'],
					),
					200
				);
			} catch (Exception $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage() ? 409 : 400;
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_upload_document(WP_REST_Request $request) {
			$file_params = $request->get_file_params();
			$document_type = $request->get_param('documentType');
			$expected_updated_at = $request->get_param('expectedUpdatedAt');
			$file = isset($file_params['file']) ? $file_params['file'] : null;

			if (empty($document_type) || empty($file) || empty($file['tmp_name'])) {
				return $this->json_error_response('Document type and file upload are required.', 400);
			}
			try {
				$user = $this->current_session_user();
				$application = $this->upload_admission_document(
					array(
						'applicationId' => (string) $request['application_id'],
						'documentType' => (string) $document_type,
						'fileName' => isset($file['name']) ? (string) $file['name'] : 'upload.bin',
						'mimeType' => !empty($file['type']) ? (string) $file['type'] : 'application/octet-stream',
						'filePath' => (string) $file['tmp_name'],
						'fileSize' => isset($file['size']) ? (int) $file['size'] : 0,
						'expectedUpdatedAt' => null !== $expected_updated_at ? (string) $expected_updated_at : null,
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $this->application_case_response_for_user($application, $user),
					),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), $this->document_mutation_error_status($error));
			}
		}

		public function rest_update_document_assessments(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (!is_array($params) || empty($params['assessments']) || !is_array($params['assessments'])) {
				return $this->json_error_response('Document assessments are required.', 400);
			}
			if (!isset($params['expectedUpdatedAt']) || '' === trim((string) $params['expectedUpdatedAt'])) {
				return $this->json_error_response('Application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$application = $this->update_admission_document_assessments(
					array(
						'applicationId' => (string) $request['application_id'],
						'assessments' => $params['assessments'],
						'expectedUpdatedAt' => (string) $params['expectedUpdatedAt'],
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $application,
					),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), $this->document_mutation_error_status($error));
			}
		}

		public function rest_delete_document(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (!is_array($params) || !isset($params['documentType']) || '' === trim((string) $params['documentType'])) {
				return $this->json_error_response('Document type is required.', 400);
			}
			if (!isset($params['expectedUpdatedAt']) || '' === trim((string) $params['expectedUpdatedAt'])) {
				return $this->json_error_response('Application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$application = $this->delete_admission_document(
					array(
						'applicationId' => (string) $request['application_id'],
						'documentType' => (string) $params['documentType'],
						'expectedUpdatedAt' => (string) $params['expectedUpdatedAt'],
						'user' => $user,
					)
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $this->application_case_response_for_user($application, $user),
					),
					200
				);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), $this->document_mutation_error_status($error));
			}
		}

		public function rest_download_document_file(WP_REST_Request $request) {
			try {
				$user = $this->current_session_user();
				$document = $this->get_admission_document_download(
					array(
						'applicationId' => (string) $request['application_id'],
						'documentId' => (string) $request['document_id'],
						'user' => $user,
					)
				);

				$response = $this->download_document_file(
					$document['storageDriveId'],
					$document['storageItemId']
				);
				$body = wp_remote_retrieve_body($response);
				$content_type = wp_remote_retrieve_header($response, 'content-type');
				$file_name = !empty($document['originalName']) ? $document['originalName'] : ($document['label'] . '.bin');

				if (empty($body)) {
					throw new Exception('Document file not found.');
				}

				status_header(200);
				header('Content-Type: ' . (!empty($content_type) ? $content_type : 'application/octet-stream'));
				header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($file_name));
				header('Cache-Control: private, no-store');
				echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				exit;
			} catch (Exception $error) {
				$status = 'You do not have permission to download this document.' === $error->getMessage()
					? 403
					: 404;
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_download_generated_letter_file(WP_REST_Request $request) {
			global $wpdb;
			try {
				$user = $this->current_session_user();
				$application_id = (string) $request['application_id'];
				$this->get_authorized_application_base($application_id, $user);
				$letter = $wpdb->get_row($wpdb->prepare(
					'SELECT fileName, outputFormat, renderedHtml FROM mc_generated_letters WHERE id = %s AND applicationId = %s LIMIT 1',
					(string) $request['letter_id'],
					$application_id
				), ARRAY_A);
				if (!$letter) {
					throw new Exception('Generated letter not found.');
				}
				$file_name = !empty($letter['fileName']) ? $letter['fileName'] : 'generated-letter';
				$body = (string) $letter['renderedHtml'];
				if ('pdf' === strtolower((string) $letter['outputFormat'])) {
					$body = base64_decode($body, true);
					if (false === $body || '' === $body) {
						throw new Exception('Generated letter file is empty or invalid.');
					}
					$content_type = 'application/pdf';
				} else {
					$content_type = 'text/html; charset=utf-8';
				}
				status_header(200);
				header('Content-Type: ' . $content_type);
				header('Content-Disposition: inline; filename*=UTF-8\'\'' . rawurlencode($file_name));
				header('Cache-Control: private, no-store');
				echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				exit;
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 404);
			}
		}

		public function rest_generate_admission_letter(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (!is_array($params) || empty($params['generated']) || !is_array($params['generated'])) {
				return $this->json_error_response('Generated letter payload is required.', 400);
			}
			if (empty($params['expectedUpdatedAt'])) {
				return $this->json_error_response('The current application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$result = $this->persist_generated_admission_letter(
					(string) $request['application_id'],
					(array) $params['generated'],
					$user,
					(string) $params['expectedUpdatedAt']
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $result['application'],
						'letter' => $result['letter'],
					),
					200
				);
			} catch (Exception $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage()
					? 409
					: ($this->is_capacity_conflict_message($error->getMessage())
						? 409
						: (false !== stripos($error->getMessage(), 'permission') ? 403 : 400));
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_cancel_offer_placement(WP_REST_Request $request) {
			$params = $request->get_json_params();
			if (!is_array($params)) {
				return $this->json_error_response('Offer cancellation details are required.', 400);
			}

			$expected_updated_at = isset($params['expectedUpdatedAt'])
				? trim((string) $params['expectedUpdatedAt'])
				: '';
			$reason = isset($params['reason']) ? trim((string) $params['reason']) : '';
			if ('' === $expected_updated_at) {
				return $this->json_error_response('The current application version is required.', 400);
			}
			if ('' === $reason) {
				return $this->json_error_response('An offer cancellation reason is required.', 400);
			}
			$reason_length = function_exists('mb_strlen') ? mb_strlen($reason) : strlen($reason);
			if ($reason_length > 4000) {
				return $this->json_error_response('The offer cancellation reason must be 4,000 characters or fewer.', 400);
			}

			try {
				$user = $this->current_session_user();
				if (!$this->can_generate_admission_letter($user, 'offer-letter')) {
					return $this->json_error_response('Only an administrator or Admissions Officer can cancel an offer.', 403);
				}
				$result = $this->cancel_offer_placement_reservation(
					(string) $request['application_id'],
					$expected_updated_at,
					$reason,
					$user
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'cancellationApplied' => true,
						'application' => $result,
					),
					200
				);
			} catch (Throwable $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage()
					|| $this->is_capacity_conflict_message($error->getMessage())
					? 409
					: (false !== stripos($error->getMessage(), 'permission') ? 403 : 400);
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		public function rest_update_admission_letter_draft(WP_REST_Request $request) {
			$params = $request->get_json_params();

			if (!is_array($params)) {
				return $this->json_error_response('Letter draft details are required.', 400);
			}
			if (empty($params['expectedUpdatedAt'])) {
				return $this->json_error_response('The current application version is required.', 400);
			}

			try {
				$user = $this->current_session_user();
				$result = $this->persist_admission_letter_draft(
					(string) $request['application_id'],
					isset($params['templateId']) ? (string) $params['templateId'] : '',
					isset($params['action']) ? (string) $params['action'] : '',
					isset($params['body']) ? (string) $params['body'] : '',
					$user,
					(string) $params['expectedUpdatedAt']
				);

				return new WP_REST_Response(
					array(
						'ok' => true,
						'application' => $result['application'],
						'draft' => $result['draft'],
					),
					200
				);
			} catch (Throwable $error) {
				$status = self::STALE_APPLICATION_ERROR === $error->getMessage()
					? 409
					: (false !== stripos($error->getMessage(), 'permission') || false !== stripos($error->getMessage(), 'not allowed') ? 403 : 400);
				return $this->json_error_response($error->getMessage(), $status);
			}
		}

		private function posted_setting($key, $fallback = '') {
			if (!isset($_POST[$key])) {
				return $fallback;
			}

			return trim(wp_unslash((string) $_POST[$key]));
		}

		private function get_setting($key, $fallback = '') {
			global $wpdb;

			$value = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT settingValue FROM {$this->settings_table} WHERE settingKey = %s LIMIT 1",
					$key
				)
			);

			if (null === $value || '' === $value) {
				return $fallback;
			}

			return (string) $value;
		}

		private function save_setting($key, $value) {
			global $wpdb;

			return false !== $wpdb->query(
				$wpdb->prepare(
					"
					INSERT INTO {$this->settings_table} (settingKey, settingValue, updatedAt)
					VALUES (%s, %s, CURRENT_TIMESTAMP(3))
					ON DUPLICATE KEY UPDATE settingValue = VALUES(settingValue), updatedAt = CURRENT_TIMESTAMP(3)
					",
					$key,
					$value
				)
			);
		}

		private function current_session_user() {
			$user = wp_get_current_user();

			if (!$user || empty($user->ID)) {
				throw new Exception('Authentication required.');
			}
			if ($this->is_deactivated_external_agent($user)) {
				throw new Exception('This agency account has been deactivated. Contact an administrator.');
			}

			return array(
				'id' => (int) $user->ID,
				'username' => (string) $user->user_login,
				'name' => $this->authoritative_agency_name($user),
				'email' => (string) $user->user_email,
				'roles' => array_values(array_map('strval', (array) $user->roles)),
				'capabilityCount' => count((array) $user->allcaps),
				'avatarUrl' => get_avatar_url($user->ID, array('size' => 96)),
			);
		}

		private function is_admin_user($user) {
			return !empty($user['roles']) && in_array('administrator', $user['roles'], true);
		}

		private function can_manage_finance_workspace($user) {
			return $this->is_admin_user($user)
				|| $this->user_has_any_role($user, array('finance-officer'));
		}

		private function can_assign_application_owner($user) {
			return $this->is_admin_user($user)
				|| $this->user_has_any_role($user, array('admissions-officer'));
		}

		private function is_foundation_advancement_programme($programme_code) {
			return in_array(
				$this->normalize_programme_code((string) $programme_code),
				array(
					self::FOUNDATION_ADVANCEMENT_HOTEL_PROGRAMME,
					self::FOUNDATION_ADVANCEMENT_BUSINESS_PROGRAMME,
				),
				true
			);
		}

		private function is_foundation_advancement_owner_user($user) {
			return isset($user['username'])
				&& self::FOUNDATION_ADVANCEMENT_OWNER_LOGIN === strtolower(trim((string) $user['username']));
		}

		private function can_manage_foundation_advancement($user) {
			return $this->is_admin_user($user)
				|| $this->user_has_any_role($user, array('admissions-officer', 'migration-officer'))
				|| $this->is_foundation_advancement_owner_user($user);
		}

		private function foundation_advancement_owner() {
			$owner = get_user_by('login', self::FOUNDATION_ADVANCEMENT_OWNER_LOGIN);
			if (!$owner || empty($owner->ID)) {
				throw new Exception('The MC-ADMISSIONS-DPT WordPress account is not available. Ask an administrator to restore it before creating a Foundation advancement application.');
			}

			return array(
				'id' => (int) $owner->ID,
				'username' => (string) $owner->user_login,
				'name' => $this->authoritative_agency_name($owner),
				'email' => (string) $owner->user_email,
				'roles' => array_values((array) $owner->roles),
			);
		}

		private function can_access_agent_media($user) {
			if ($this->is_admin_user($user)) {
				return true;
			}

			$agent_roles = array('mc_agent', 'mc-agent', 'agency', 'agent', 'consultant', 'admissions-agent', 'subscriber');
			return !empty($user['roles']) && count(array_intersect($agent_roles, (array) $user['roles'])) > 0;
		}

		private function external_agent_roles() {
			return array('mc_agent', 'mc-agent', 'agency', 'agent', 'consultant', 'admissions-agent', 'subscriber');
		}

		private function explicit_external_agent_roles() {
			return array('mc_agent', 'mc-agent', 'agency', 'agent', 'consultant', 'admissions-agent');
		}

		private function is_agent_user($user) {
			return !empty($user['roles']) && count(array_intersect($this->external_agent_roles(), (array) $user['roles'])) > 0;
		}

		private function is_external_agent_user($user) {
			return $this->is_agent_user($user) && !$this->can_view_all_applications($user);
		}

		private function is_external_agent_wp_user($user) {
			return is_object($user)
				&& !empty($user->ID)
				&& $this->is_external_agent_user(
					array(
						'roles' => array_values(array_map(
							'strval',
							isset($user->roles) ? (array) $user->roles : array()
						)),
					)
				);
		}

		private function is_manageable_external_agent($user) {
			if (
				!$this->is_external_agent_wp_user($user)
				|| self::FOUNDATION_ADVANCEMENT_OWNER_LOGIN === strtolower(trim((string) $user->user_login))
			) {
				return false;
			}

			$roles = isset($user->roles) ? array_values(array_map('strval', (array) $user->roles)) : array();
			if (count(array_intersect($this->explicit_external_agent_roles(), $roles)) > 0) {
				return true;
			}

			if (!in_array('subscriber', $roles, true)) {
				return false;
			}

			// This plugin writes the status flag only after an administrator has
			// selected a verified admissions agent. Treat either explicit value as
			// durable legacy-agent identity so a temporary profile/application query
			// failure can never let an inactive subscriber authenticate.
			$status_meta = get_user_meta((int) $user->ID, self::AGENT_ACTIVE_META_KEY, true);
			if ('' !== (string) $status_meta) {
				return true;
			}

			return $this->subscriber_has_admissions_identity((int) $user->ID);
		}

		private function subscriber_has_admissions_identity($user_id) {
			global $wpdb;

			if ($this->owner_agency_profile((int) $user_id)) {
				return true;
			}

			$count = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(1) FROM {$this->applications_table} WHERE wordpressUserId = %d",
					(int) $user_id
				)
			);

			return (int) $count > 0;
		}

		private function is_agent_account_active($user_id) {
			$status = get_user_meta((int) $user_id, self::AGENT_ACTIVE_META_KEY, true);

			// Existing accounts predate this flag, so an absent value is active.
			return '0' !== (string) $status;
		}

		private function is_deactivated_external_agent($user) {
			return $this->is_manageable_external_agent($user)
				&& !$this->is_agent_account_active((int) $user->ID);
		}

		private function can_edit_application_data($user) {
			if ($this->is_admin_user($user)) {
				return true;
			}

			$allowed_roles = array('mc_agent', 'mc-agent', 'agency', 'agent', 'consultant', 'admissions-agent', 'subscriber', 'migration-officer');
			return !empty($user['roles']) && count(array_intersect($allowed_roles, (array) $user['roles'])) > 0;
		}

		private function can_submit_prepared_application($user, $status) {
			return in_array(
				trim((string) $status),
				array('profile-preparation', 'Draft', 'Application in progress'),
				true
			)
				&& $this->is_agent_user($user);
		}

		private function resolve_application_owner($user, $assigned_agent_id, $programme_code = '') {
			if ($this->is_foundation_advancement_programme($programme_code)) {
				if (!$this->can_manage_foundation_advancement($user)) {
					throw new Exception('You do not have permission to create a Foundation advancement application. Use an Administrator, Admissions Officer, Migration Officer, or MC-ADMISSIONS-DPT account.');
				}

				return $this->foundation_advancement_owner();
			}

			if ($this->can_assign_application_owner($user)) {
				if (!$assigned_agent_id) {
					throw new Exception('Select an agent before creating the application.');
				}

				$agent = get_userdata((int) $assigned_agent_id);
				if (
					!$agent
					|| !$this->is_manageable_external_agent($agent)
					|| !$this->is_agent_account_active((int) $agent->ID)
				) {
					throw new Exception('The selected application owner is not a valid agent.');
				}

				return array(
					'id' => (int) $agent->ID,
					'username' => (string) $agent->user_login,
					'name' => $this->authoritative_agency_name($agent),
					'email' => (string) $agent->user_email,
					'roles' => array_values((array) $agent->roles),
				);
			}

			if ($assigned_agent_id) {
				throw new Exception('Only an administrator or Admissions Officer can assign an application to another agent.');
			}

			$current_owner = !empty($user['id']) ? get_userdata((int) $user['id']) : false;
			if (
				!$this->is_manageable_external_agent($current_owner)
				|| !$this->is_agent_account_active((int) $current_owner->ID)
			) {
				throw new Exception('Only an external agent, administrator, or Admissions Officer can create an application.');
			}

			return $user;
		}

		private function get_agent_media_records() {
			$decoded = json_decode($this->get_setting('agent_document_media', '[]'), true);
			if (!is_array($decoded)) {
				return array();
			}

			return array_values(array_filter($decoded, function ($record) {
				return is_array($record)
					&& !empty($record['id'])
					&& !empty($record['category'])
					&& !empty($record['storageDriveId'])
					&& !empty($record['storageItemId']);
			}));
		}

		private function public_agent_media_records($records) {
			return array_values(array_map(function ($record) {
				return array(
					'id' => (string) $record['id'],
					'category' => (string) $record['category'],
					'label' => isset($record['label']) ? (string) $record['label'] : '',
					'fileName' => isset($record['fileName']) ? (string) $record['fileName'] : '',
					'mimeType' => isset($record['mimeType']) ? (string) $record['mimeType'] : 'application/octet-stream',
					'fileSize' => isset($record['fileSize']) ? (int) $record['fileSize'] : 0,
					'uploadedAt' => isset($record['uploadedAt']) ? (string) $record['uploadedAt'] : '',
					'uploadedByName' => isset($record['uploadedByName']) ? (string) $record['uploadedByName'] : '',
					'url' => rest_url(self::API_NAMESPACE . '/agent-media/' . rawurlencode($record['id']) . '/file'),
				);
			}, $records));
		}

		private function find_agent_media_record($media_id) {
			foreach ($this->get_agent_media_records() as $record) {
				if (hash_equals((string) $record['id'], (string) $media_id)) {
					return $record;
				}
			}

			throw new Exception('Media file not found.');
		}

		private function validate_agent_media_file($category, $file_name, $mime_type, $file_size) {
			if ($file_size <= 0 || $file_size > 200 * 1024 * 1024) {
				throw new Exception('Files must be no larger than 200 MB.');
			}

			$extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
			if (in_array($category, array('admission-policy', 'about-mesoyios'), true) && ('pdf' !== $extension || 'application/pdf' !== $mime_type)) {
				throw new Exception('Admission Policy and About Mesoyios must be PDF files.');
			}

			$allowed_extensions = array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov');
			$allowed_mimes = array('application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm', 'video/quicktime');
			if ('marketing' === $category && (!in_array($extension, $allowed_extensions, true) || !in_array($mime_type, $allowed_mimes, true))) {
				throw new Exception('Marketing materials must be a PDF, image, or video file.');
			}

			$document_extensions = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt');
			$document_mimes = array(
				'application/pdf',
				'application/msword',
				'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
				'application/vnd.ms-excel',
				'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
				'application/vnd.ms-powerpoint',
				'application/vnd.openxmlformats-officedocument.presentationml.presentation',
				'text/plain',
			);
			if ('other' === $category && (!in_array($extension, $document_extensions, true) || !in_array($mime_type, $document_mimes, true))) {
				throw new Exception('Other documents must be a PDF, Word, Excel, PowerPoint, or plain-text file.');
			}
			}

		// Internal office staff (not just WordPress administrators) can see and act
		// on every application, matching the desktop/Next.js visibility rules.
		// External agents (mc_agent) remain scoped to their own applications.
		private function can_view_all_applications($user) {
			if ($this->is_admin_user($user)) {
				return true;
			}

			if (empty($user['roles'])) {
				return false;
			}

			$staff_roles = array(
				'admissions-officer',
				'finance-officer',
				'migration-officer',
				'immigration-officer',
				'registrar',
			);

			return count(array_intersect($staff_roles, (array) $user['roles'])) > 0;
		}

		private function can_access_application($application, $user) {
			$user_id = (int) ($user['id'] ?? 0);
			$owner_user_id = (int) ($application['wordpressUserId'] ?? 0);
			if ($user_id > 0 && $owner_user_id === $user_id) {
				return true;
			}

			return (
				$this->can_manage_foundation_advancement($user)
				&& $this->is_foundation_advancement_programme(
					(string) ($application['programmeCode'] ?? '')
				)
			) || (
				$this->can_view_all_applications($user)
				&& 'profile-preparation' !== $this->canonical_status_key(
					(string) ($application['status'] ?? '')
				)
			);
		}

		private function application_visibility_condition_sql($user, $table_alias = '') {
			$prefix = '' !== (string) $table_alias ? (string) $table_alias . '.' : '';
			if (!$this->can_view_all_applications($user)) {
				return array(
					'sql' => $prefix . 'wordpressUserId = %d',
					'args' => array((int) $user['id']),
				);
			}

			$conditions = array(
				$prefix . 'wordpressUserId = %d',
				$prefix . "status IN ('review-pending', 'offer-issued', 'prepayment-pending', 'acceptance-issued', 'migration-documents', 'entry-permit-processing', 'arrival-immigration', 'enrollment-complete', 'rejected', 'trashed', 'Under review', 'Offer letter issued', 'Payment pending', 'Acceptance confirmed', 'Entry permit processing', 'Ready to enroll')",
			);
			if ($this->can_manage_foundation_advancement($user)) {
				$conditions[] = $prefix . "programmeCode IN ('foundation-advancement-hotel-casino-resort-management', 'foundation-advancement-business-administration')";
			}

			return array(
				'sql' => '(' . implode(' OR ', $conditions) . ')',
				'args' => array((int) $user['id']),
			);
		}

		private function application_visibility_where_sql($user, $table_alias = '') {
			$visibility = $this->application_visibility_condition_sql($user, $table_alias);
			$visibility['sql'] = 'WHERE ' . $visibility['sql'];

			return $visibility;
		}

		private function user_has_any_role($user, $roles) {
			return !empty($user['roles']) && count(array_intersect((array) $roles, (array) $user['roles'])) > 0;
		}

		private function can_manage_workflow_status($user, $status) {
			if (!$this->can_view_all_applications($user)) {
				return false;
			}

			if ($this->is_admin_user($user)) {
				return true;
			}

			$migration_roles = array('migration-officer', 'immigration-officer');

			switch ($this->canonical_status_key($status)) {
				case 'trashed':
					return false;
				case 'acceptance-issued':
				case 'migration-documents':
					return $this->user_has_any_role($user, array_merge(array('admissions-officer'), $migration_roles));
				case 'entry-permit-processing':
					return $this->user_has_any_role($user, $migration_roles);
				case 'arrival-immigration':
				case 'enrollment-complete':
					return $this->user_has_any_role($user, array_merge($migration_roles, array('registrar')));
				default:
					return $this->user_has_any_role($user, array('admissions-officer'));
			}
		}

		private function can_edit_migration_or_immigration_records($user) {
			return $this->is_admin_user($user)
				|| $this->user_has_any_role($user, array('migration-officer', 'immigration-officer'));
		}

		private function can_upload_admission_document($user, $document_type) {
			if (!isset($this->document_requirements[$document_type])) {
				return false;
			}

			if ($this->can_view_all_applications($user)) {
				return true;
			}

			if (!$this->is_agent_user($user)) {
				return false;
			}

			$intake_document_ids = array(
				'passport',
				'secondaryMarksheet',
				'higherSecondaryMarksheet',
				'englishCertificate',
				'studentSignature',
				'consultantSignature',
				'agencyAgreement',
				'authorizationCertificate',
				'bachelorDiploma',
				'bachelorTranscript',
				'bankTransactionConfirmation',
			);

			return in_array($document_type, $intake_document_ids, true);
		}

		private function can_assess_admission_documents($user) {
			return $this->is_admin_user($user)
				|| $this->user_has_any_role($user, array('admissions-officer'));
		}

		private function operations_field_groups() {
			return array(
				'common' => array(
					'workflowNote',
				),
				'admissions' => array(
					'reviewerDecision',
					'reviewSummary',
					'decisionDueDate',
					'offerIssuedDate',
					'offerExpiryDate',
					'offerConditionNote',
					'classesStartDate',
					'tuitionFeeFirstYear',
					'tuitionFeeFollowingYears',
					'termBalanceApplies',
				),
				'finance' => array(
					'paymentStatus',
					'paymentAmount',
					'paymentCurrency',
					'paymentReference',
					'paymentConfirmedDate',
					'financeNote',
					'commissionStatus',
					'commissionBaseAmount',
					'commissionAmount',
					'commissionCurrency',
					'commissionDueDate',
					'commissionPaidDate',
					'commissionNote',
					'refundStatus',
					'refundRequestedDate',
					'refundAmount',
					'refundCurrency',
					'refundPaidDate',
					'refundReason',
					'refundNote',
				),
				'permit' => array(
					'permitStatus',
					'permitReference',
					'permitSubmittedDate',
					'permitDecisionDate',
					'permitNote',
				),
				'arrival' => array(
					'arrivalStatus',
					'travelDate',
					'accommodationStatus',
					'enrollmentStatus',
					'orientationDate',
					'enrollmentNote',
					'lateArrivalReason',
				),
			);
		}

		private function allowed_operations_fields_for_user($user) {
			$groups = $this->operations_field_groups();

			if ($this->is_admin_user($user)) {
				return array_values(array_unique(array_merge($groups['common'], $groups['admissions'], $groups['finance'], $groups['permit'], $groups['arrival'])));
			}

			$allowed = $this->can_view_all_applications($user) ? $groups['common'] : array();
			if ($this->user_has_any_role($user, array('admissions-officer'))) {
				$allowed = array_merge($allowed, $groups['admissions']);
			}
			if ($this->user_has_any_role($user, array('finance-officer'))) {
				$allowed = array_merge($allowed, $groups['finance']);
			}
			if ($this->user_has_any_role($user, array('migration-officer', 'immigration-officer'))) {
				$allowed = array_merge($allowed, $groups['permit'], $groups['arrival']);
			}
			if ($this->user_has_any_role($user, array('registrar'))) {
				$allowed = array_merge($allowed, $groups['arrival']);
			}

			return array_values(array_unique($allowed));
		}

		private function assert_operations_patch_authorized($draft, $user) {
			if (!$this->can_view_all_applications($user)) {
				throw new Exception('Only internal admissions staff can update operational case details.');
			}

			foreach (array_keys((array) $draft) as $field) {
				if (preg_match('/^(commission|refund)/i', (string) $field)) {
					throw new Exception('Use the Commissions & Refunds workspace to update commission or refund records.');
				}
			}

			$allowed = $this->allowed_operations_fields_for_user($user);
			$all_groups = $this->operations_field_groups();
			$supported = array_values(array_unique(array_merge($all_groups['common'], $all_groups['admissions'], $all_groups['finance'], $all_groups['permit'], $all_groups['arrival'])));
			$requested = array_keys((array) $draft);
			$unknown = array_values(array_diff($requested, $supported));

			if (!empty($unknown)) {
				throw new Exception('Unknown operational fields: ' . implode(', ', $unknown) . '.');
			}

			$forbidden = array_values(array_diff($requested, $allowed));
			if (!empty($forbidden)) {
				throw new Exception('You do not have permission to update operational fields: ' . implode(', ', $forbidden) . '.');
			}
		}

		private function trim_to_null($value) {
			if (null === $value) {
				return null;
			}

			$trimmed = trim((string) $value);

			return '' === $trimmed ? null : $trimmed;
		}

		private function trim_to_empty($value) {
			if (null === $value) {
				return '';
			}

			return trim((string) $value);
		}

		private function normalize_programme_code($value, $strict = false) {
			$value = trim((string) $value);
			if (isset($this->programme_labels[$value])) {
				return $value;
			}

			$aliases = array(
				strtolower("Bachelor's degree in Hotel, Casino & Resort Management") => 'hotel-casino-resort-management',
				strtolower("Bachelor's degree in Business Administration") => 'business-administration',
				strtolower("Business Administration (Master's)") => 'business-administration-masters',
				strtolower("Master's degree in Business Administration (MBA)") => 'business-administration-masters',
				strtolower('English Foundation Year') => 'english-foundation',
				strtolower("Advancement from English Foundation Year to Bachelor’s degree in Hotel, Casino and Resort Management") => self::FOUNDATION_ADVANCEMENT_HOTEL_PROGRAMME,
				strtolower("Advancement from English Foundation Year to Bachelor's degree in Hotel, Casino and Resort Management") => self::FOUNDATION_ADVANCEMENT_HOTEL_PROGRAMME,
				strtolower("Advancement from English Foundation Year to Bachelor’s degree in Business Administration") => self::FOUNDATION_ADVANCEMENT_BUSINESS_PROGRAMME,
				strtolower("Advancement from English Foundation Year to Bachelor's degree in Business Administration") => self::FOUNDATION_ADVANCEMENT_BUSINESS_PROGRAMME,
			);
			$key = strtolower($value);
			if (isset($aliases[$key])) {
				return $aliases[$key];
			}

			if ($strict) {
				throw new Exception('Select a valid Programme.');
			}

			return $value;
		}

		private function normalize_semester_code($value, $strict = false) {
			$value = strtolower(trim((string) $value));
			$aliases = array(
				'spring' => 'spring',
				'spring semester' => 'spring',
				'summer' => 'summer',
				'summer semester' => 'summer',
				'fall' => 'fall',
				'fall semester' => 'fall',
				'autumn' => 'fall',
				'autumn semester' => 'fall',
			);
			if (isset($aliases[$value])) {
				return $aliases[$value];
			}

			if ($strict) {
				throw new Exception('Select a valid Semester intake.');
			}

			return $value;
		}

		private function normalize_gender_code($value, $strict = false) {
			$value = strtolower(trim((string) $value));
			if (in_array($value, array('male', 'female'), true)) {
				return $value;
			}

			if ($strict) {
				throw new Exception('Select a valid Gender.');
			}

			return $value;
		}

		private function normalize_birth_date($value, $strict = false) {
			$value = trim((string) $value);
			if ('' === $value) {
				if ($strict) {
					throw new Exception('Birthday is required.');
				}
				return '';
			}

			$formats = array('!Y-m-d', '!d/m/Y');
			$candidates = array($value, $value);
			if (1 === preg_match('/^([0-9]{4}-[0-9]{2}-[0-9]{2})(?:[T\s].*)?$/', $value, $matches)) {
				$candidates[0] = $matches[1];
			}

			foreach ($formats as $index => $format) {
				$date = DateTimeImmutable::createFromFormat($format, $candidates[$index], new DateTimeZone('UTC'));
				$errors = DateTimeImmutable::getLastErrors();
				if (
					$date instanceof DateTimeImmutable
					&& (false === $errors || (0 === (int) $errors['warning_count'] && 0 === (int) $errors['error_count']))
				) {
					return $date->format('Y-m-d');
				}
			}

			if ($strict) {
				throw new Exception('Birthday must be a valid calendar date.');
			}

			return $value;
		}

		private function normalize_intake_year($value, $strict = false) {
			$value = trim((string) $value);
			if (1 === preg_match('/^[0-9]{4}$/', $value)) {
				$year = (int) $value;
				if ($year >= 2000 && $year <= 2199) {
					return (string) $year;
				}
			}

			if ($strict) {
				throw new Exception('Enter a valid four-digit Intake year.');
			}

			return $value;
		}

		private function normalize_submission_date($value, $strict = false) {
			$value = trim((string) $value);
			if ('' === $value) {
				if ($strict) {
					throw new Exception('Date of submission is required.');
				}
				return '';
			}

			$formats = array('!d/m/Y');
			$candidates = array($value);
			if (1 === preg_match('/^([0-9]{4}-[0-9]{2}-[0-9]{2})(?:[T\s].*)?$/', $value, $matches)) {
				$formats[] = '!Y-m-d';
				$candidates[] = $matches[1];
			}

			foreach ($formats as $index => $format) {
				$candidate = isset($candidates[$index]) ? $candidates[$index] : $value;
				$date = DateTimeImmutable::createFromFormat($format, $candidate, new DateTimeZone('UTC'));
				$errors = DateTimeImmutable::getLastErrors();
				if (
					$date instanceof DateTimeImmutable
					&& (false === $errors || (0 === (int) $errors['warning_count'] && 0 === (int) $errors['error_count']))
				) {
					// Keep the persisted/API value aligned with the native HTML date and
					// desktop Prisma contract. Clients format this canonical value as
					// dd/mm/yyyy for display.
					return $date->format('Y-m-d');
				}
			}

			if ($strict) {
				throw new Exception('Date of submission must be a valid dd/mm/yyyy calendar date.');
			}

			return $value;
		}

		private function normalize_optional_iso_date($value, $label) {
			if (null === $value) {
				return null;
			}
			if (!is_string($value)) {
				throw new Exception($label . ' must use YYYY-MM-DD.');
			}

			$value = trim($value);
			if ('' === $value) {
				return null;
			}

			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
			$errors = DateTimeImmutable::getLastErrors();
			if (
				false === $date
				|| (is_array($errors) && (!empty($errors['warning_count']) || !empty($errors['error_count'])))
				|| $date->format('Y-m-d') !== $value
			) {
				throw new Exception($label . ' must use YYYY-MM-DD.');
			}

			return $value;
		}

		private function normalize_application_intake_draft($draft, $strict = false) {
			$draft = (array) $draft;
			$this->assert_application_text_field_types($draft);
			$this->assert_application_declaration_types($draft);
			$draft['birthday'] = $this->normalize_birth_date(isset($draft['birthday']) ? $draft['birthday'] : '', $strict);
			$draft['gender'] = $this->normalize_gender_code(isset($draft['gender']) ? $draft['gender'] : '', $strict);
			$draft['programme'] = $this->normalize_programme_code(isset($draft['programme']) ? $draft['programme'] : '', $strict);
			$draft['semester'] = $this->normalize_semester_code(isset($draft['semester']) ? $draft['semester'] : '', $strict);
			$draft['year'] = $this->normalize_intake_year(isset($draft['year']) ? $draft['year'] : '', $strict);
			$draft['submissionDate'] = $this->normalize_submission_date(isset($draft['submissionDate']) ? $draft['submissionDate'] : '', $strict);
			$draft['applicationRoute'] = 'business-administration-masters' === $draft['programme']
				? 'postgraduate'
				: 'standard';

			return $draft;
		}

		private function required_application_text_fields() {
			return array(
				'fullName' => 'Full name',
				'passportNumber' => 'Passport number',
				'email' => 'Applicant email',
				'phone' => 'Phone number',
				'birthday' => 'Birthday',
				'address' => 'Home address',
				'city' => 'City',
				'postalCode' => 'Postal code',
				'country' => 'Country',
				'gender' => 'Gender',
				'programme' => 'Programme',
				'semester' => 'Semester intake',
				'year' => 'Intake year',
				'submissionDate' => 'Date of submission',
			);
		}

		private function assert_application_text_field_types($draft) {
			foreach ($this->required_application_text_fields() as $field => $label) {
				if (
					array_key_exists($field, (array) $draft)
					&& null !== $draft[$field]
					&& !is_string($draft[$field])
				) {
					throw new Exception($label . ' must be text.');
				}
			}
		}

		private function assert_application_declaration_types($draft) {
			foreach (
				array(
					'tuitionAcknowledged' => 'Tuition fee policy acknowledged',
					'offerTermsAcknowledged' => 'Offer letter terms accepted',
					'gdprAcknowledged' => 'GDPR note reviewed',
				) as $field => $label
			) {
				if (array_key_exists($field, (array) $draft) && !is_bool($draft[$field])) {
					throw new Exception($label . ' must be true or false.');
				}
			}
		}

		private function is_bachelor_programme($programme_code) {
			return in_array(
				(string) $programme_code,
				array(
					'hotel-casino-resort-management',
					'business-administration',
					self::FOUNDATION_ADVANCEMENT_HOTEL_PROGRAMME,
					self::FOUNDATION_ADVANCEMENT_BUSINESS_PROGRAMME,
				),
				true
			);
		}

		private function document_has_uploaded_attachment($document) {
			return is_array($document)
				&& !empty($document['isReady'])
				&& (
					!empty($document['storageItemId'])
					|| !empty($document['uploadedUrl'])
				);
		}

		private function assert_bank_transaction_confirmation_pdf($file_name, $mime_type, $file_path) {
			$extension = strtolower((string) pathinfo((string) $file_name, PATHINFO_EXTENSION));
			$mime_type = strtolower(trim((string) $mime_type));
			$signature = @file_get_contents((string) $file_path, false, null, 0, 5);
			if (
				'pdf' !== $extension
				|| !in_array($mime_type, array('', 'application/pdf', 'application/x-pdf', 'application/octet-stream'), true)
				|| '%PDF-' !== $signature
			) {
				throw new Exception('Transaction Confirmation must be a valid PDF file.');
			}
		}

		private function bank_transaction_confirmation_ready($documents) {
			foreach ((array) $documents as $document) {
				if (
					'bankTransactionConfirmation' !== (string) ($document['type'] ?? '')
					|| !$this->document_has_uploaded_attachment($document)
				) {
					continue;
				}

				$extension = strtolower((string) pathinfo((string) ($document['originalName'] ?? ''), PATHINFO_EXTENSION));
				$mime_type = strtolower(trim((string) ($document['mimeType'] ?? '')));
				return 'pdf' === $extension
					&& in_array($mime_type, array('', 'application/pdf', 'application/x-pdf', 'application/octet-stream'), true);
			}

			return false;
		}

		private function assert_bank_transaction_confirmation_available($application_id, $for_update = false) {
			global $wpdb;

			$lock_sql = $for_update ? ' FOR UPDATE' : '';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$document = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->documents_table}
					 WHERE applicationId = %s AND type = 'bankTransactionConfirmation'
					 LIMIT 1{$lock_sql}",
					$application_id
				),
				ARRAY_A
			);
			if (!$this->bank_transaction_confirmation_ready($document ? array($document) : array())) {
				throw new Exception('Upload the bank Transaction Confirmation PDF before recording payment received or issuing payment and acceptance documents.');
			}
		}

		private function assert_bank_transaction_confirmation_removable($application_id) {
			global $wpdb;

			// The caller already holds the application row lock. Keep the evidence
			// invariant in that transaction so finance and letter commands cannot race
			// the deletion.
			$application = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT paymentStatus, status FROM {$this->applications_table} WHERE id = %s LIMIT 1",
					$application_id
				),
				ARRAY_A
			);
			if (!$application) {
				throw new Exception('Application not found.');
			}

			$payment_status = (string) ($application['paymentStatus'] ?? '');
			$workflow_status = $this->canonical_status_key((string) ($application['status'] ?? ''));
			if (
				in_array($payment_status, array('receipt-received', 'cleared'), true)
				|| in_array(
					$workflow_status,
					array('acceptance-issued', 'migration-documents', 'entry-permit-processing', 'arrival-immigration', 'enrollment-complete'),
					true
				)
			) {
				throw new Exception('Transaction Confirmation cannot be removed after payment is recorded or acceptance documents depend on it. Upload a replacement PDF instead.');
			}
			if ($this->table_exists($this->payments_table)) {
				// Payment ledger rows are immutable evidence even if a later operational
				// correction resets the summary paymentStatus field.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$payment_count = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(1) FROM {$this->payments_table} WHERE applicationId = %s",
						$application_id
					)
				);
				if ($payment_count > 0) {
					throw new Exception('Transaction Confirmation cannot be removed after payment is recorded or acceptance documents depend on it. Upload a replacement PDF instead.');
				}
			}

			if ($this->table_exists('mc_generated_letters')) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$dependent_letters = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(1) FROM mc_generated_letters
						 WHERE applicationId = %s
						   AND templateId IN ('payment-receipt', 'acceptance-letter', 'letter-of-assurance')",
						$application_id
					)
				);
				if ($dependent_letters > 0) {
					throw new Exception('Transaction Confirmation cannot be removed after payment is recorded or acceptance documents depend on it. Upload a replacement PDF instead.');
				}
			}
		}

		private function uploaded_document_types($application_id) {
			global $wpdb;

			if (!$application_id) {
				return array();
			}

			$documents = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT type, isReady, uploadedUrl, storageItemId FROM {$this->documents_table} WHERE applicationId = %s",
					$application_id
				),
				ARRAY_A
			);
			$uploaded = array();
			foreach ((array) $documents as $document) {
				if ($this->document_has_uploaded_attachment($document) && !empty($document['type'])) {
					$uploaded[(string) $document['type']] = true;
				}
			}

			return $uploaded;
		}

		private function application_record_to_review_draft($application) {
			return array(
				'fullName' => isset($application['fullName']) ? $application['fullName'] : '',
				'passportNumber' => isset($application['passportNumber']) ? $application['passportNumber'] : '',
				'email' => isset($application['email']) ? $application['email'] : '',
				'phone' => isset($application['phone']) ? $application['phone'] : '',
				'birthday' => isset($application['birthday']) ? $application['birthday'] : '',
				'address' => isset($application['address']) ? $application['address'] : '',
				'city' => isset($application['city']) ? $application['city'] : '',
				'postalCode' => isset($application['postalCode']) ? $application['postalCode'] : '',
				'country' => isset($application['country']) ? $application['country'] : '',
				'gender' => isset($application['gender']) ? $application['gender'] : '',
				'programme' => isset($application['programmeCode']) ? $application['programmeCode'] : '',
				'semester' => isset($application['semester']) ? $application['semester'] : '',
				'year' => isset($application['year']) ? $application['year'] : '',
				'submissionDate' => isset($application['submissionDate']) ? $application['submissionDate'] : '',
				'tuitionAcknowledged' => !empty($application['tuitionAcknowledged']),
				'offerTermsAcknowledged' => !empty($application['offerTermsAcknowledged']),
				'gdprAcknowledged' => !empty($application['gdprAcknowledged']),
			);
		}

		private function assert_review_submission_complete($draft, $owner_identity, $owner_user_id, $application_id = null) {
			$draft = $this->normalize_application_intake_draft((array) $draft, true);
			$required_fields = $this->required_application_text_fields();
			$missing_fields = array();
			foreach ($required_fields as $field => $label) {
				if (!isset($draft[$field]) || '' === trim((string) $draft[$field])) {
					$missing_fields[] = $label;
				}
			}
			if (!empty($missing_fields)) {
				throw new Exception('Complete all required Application Form fields: ' . implode(', ', $missing_fields) . '.');
			}
			if (!is_email((string) $draft['email'])) {
				throw new Exception('Enter a valid applicant email address.');
			}
			if (
				empty($owner_identity['profileComplete'])
				|| empty($owner_identity['agencyName'])
				|| empty($owner_identity['consultantName'])
				|| empty($owner_identity['consultantPhone'])
				|| !is_email((string) ($owner_identity['consultantEmail'] ?? ''))
			) {
				throw new Exception('Complete the owning Agency Profile before submitting the application.');
			}

			$missing_declarations = array();
			foreach (
				array(
					'tuitionAcknowledged' => 'Tuition fee policy acknowledged',
					'offerTermsAcknowledged' => 'Offer letter terms accepted',
					'gdprAcknowledged' => 'GDPR note reviewed',
				) as $field => $label
			) {
				if (!array_key_exists($field, $draft) || true !== $draft[$field]) {
					$missing_declarations[] = $label;
				}
			}
			if (!empty($missing_declarations)) {
				throw new Exception('Accept all required declarations: ' . implode(', ', $missing_declarations) . '.');
			}

			// Existing Foundation students already have their source documents on
			// file with the College. Keep every application field and declaration
			// mandatory, but do not make duplicate uploads a submission gate.
			if ($this->is_foundation_advancement_programme((string) $draft['programme'])) {
				return;
			}

			$required_documents = $this->required_review_document_types(
				(string) $draft['programme'],
				(int) $owner_user_id
			);

			$uploaded = $this->uploaded_document_types($application_id);
			$missing_documents = array();
			foreach ($required_documents as $document_type) {
				if (empty($uploaded[$document_type])) {
					$missing_documents[] = isset($this->document_requirements[$document_type])
						? $this->document_requirements[$document_type]
						: $document_type;
				}
			}
			if (!empty($missing_documents)) {
				throw new Exception('Upload all required documents: ' . implode(', ', $missing_documents) . '.');
			}
		}

		private function required_review_document_types($programme_code, $owner_user_id) {
			if ($this->is_foundation_advancement_programme((string) $programme_code)) {
				return array();
			}

			$required_documents = array(
				'passport',
				'secondaryMarksheet',
				'higherSecondaryMarksheet',
				'englishCertificate',
				'studentSignature',
				'consultantSignature',
			);
			if ('business-administration-masters' === (string) $programme_code) {
				$required_documents[] = 'bachelorDiploma';
				$required_documents[] = 'bachelorTranscript';
			}

			$profile = $this->owner_agency_profile((int) $owner_user_id);
			if (empty($profile['agreementOnFile'])) {
				$required_documents[] = 'agencyAgreement';
			}
			if (empty($profile['authorizationOnFile'])) {
				$required_documents[] = 'authorizationCertificate';
			}
			return array_values(array_unique($required_documents));
		}

		private function assert_required_intake_document_removable($application, $document) {
			if (
				!is_array($application)
				|| $this->is_foundation_advancement_programme((string) ($application['programmeCode'] ?? ''))
				|| 'profile-preparation' === $this->canonical_status_key((string) ($application['status'] ?? ''))
			) {
				return;
			}

			$required_documents = $this->required_review_document_types(
				(string) ($application['programmeCode'] ?? ''),
				isset($application['wordpressUserId']) ? (int) $application['wordpressUserId'] : 0
			);
			if (in_array((string) ($document['type'] ?? ''), $required_documents, true)) {
				throw new Exception('Required intake documents cannot be removed after an application is submitted. Upload a replacement file instead.');
			}
		}

		private function normalize_select_value($value, $allowed_values, $fallback) {
			return in_array($value, $allowed_values, true) ? $value : $fallback;
		}

		private function normalize_status($status) {
			if ('Draft' === $status) {
				return self::INITIAL_APPLICATION_STATUS;
			}

			return in_array($status, $this->pipeline_stages, true) ? $status : self::INITIAL_APPLICATION_STATUS;
		}

		private function normalize_passport_number_for_duplicate_check($passport_number) {
			if (!is_scalar($passport_number)) {
				return '';
			}

			$normalized = preg_replace('/[^A-Z0-9]+/', '', strtoupper(trim((string) $passport_number)));

			return is_string($normalized) ? $normalized : '';
		}

		private function passport_duplicate_lock_name($normalized_passport_number) {
			return 'mc_passport_' . substr(hash('sha256', (string) $normalized_passport_number), 0, 40);
		}

		private function acquire_passport_duplicate_lock($normalized_passport_number) {
			global $wpdb;

			$lock_name = $this->passport_duplicate_lock_name($normalized_passport_number);
			$acquired = $wpdb->get_var(
				$wpdb->prepare('SELECT GET_LOCK(%s, 10)', $lock_name)
			);
			if (1 !== (int) $acquired) {
				throw new Exception(self::PASSPORT_CHECK_UNAVAILABLE_ERROR);
			}

			return $lock_name;
		}

		private function release_passport_duplicate_lock($lock_name) {
			global $wpdb;

			if ('' === trim((string) $lock_name)) {
				return;
			}

			$wpdb->get_var(
				$wpdb->prepare('SELECT RELEASE_LOCK(%s)', (string) $lock_name)
			);
		}

		private function duplicate_passport_application_exists($passport_number, $exclude_application_id = null) {
			global $wpdb;

			$normalized_passport_number = $this->normalize_passport_number_for_duplicate_check($passport_number);
			if ('' === $normalized_passport_number) {
				return false;
			}

			$sql = "
				SELECT id, passportNumber, status
				FROM {$this->applications_table}
				WHERE COALESCE(isTestData, 0) = 0
					AND passportNumber IS NOT NULL
					AND TRIM(passportNumber) <> ''
				ORDER BY createdAt ASC
			";

			// Normalize only the minimal private fields in-process instead of relying
			// on a database-specific regular-expression function. The REST response
			// never receives or exposes these rows.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$matches = $wpdb->get_results($sql, ARRAY_A);
			if (!is_array($matches)) {
				throw new Exception(self::PASSPORT_CHECK_UNAVAILABLE_ERROR);
			}

			foreach ($matches as $match) {
				if (
					null !== $exclude_application_id
					&& (string) $exclude_application_id === (string) ($match['id'] ?? '')
				) {
					continue;
				}
				if (
					$normalized_passport_number !== $this->normalize_passport_number_for_duplicate_check(
						isset($match['passportNumber']) ? $match['passportNumber'] : ''
					)
				) {
					continue;
				}
				$status_key = $this->canonical_status_key(isset($match['status']) ? (string) $match['status'] : '');
				if ('rejected' !== $status_key) {
					return true;
				}
			}

			return false;
		}

		private function canonical_status_key($status) {
			$status = trim((string) $status);
			$legacy_statuses = array(
				'draft' => 'profile-preparation',
				'application in progress' => 'profile-preparation',
				'under review' => 'review-pending',
				'offer letter issued' => 'offer-issued',
				'payment pending' => 'prepayment-pending',
				'acceptance confirmed' => 'acceptance-issued',
				'entry permit processing' => 'entry-permit-processing',
				'ready to enroll' => 'enrollment-complete',
			);
			$status_lookup = strtolower($status);

			if (isset($legacy_statuses[$status_lookup])) {
				return $legacy_statuses[$status_lookup];
			}
			$status_key = preg_replace('/[-_\s]+/', '-', $status_lookup);

			return in_array(
				$status_key,
				array(
					'profile-preparation',
					'review-pending',
					'offer-issued',
					'prepayment-pending',
					'acceptance-issued',
					'migration-documents',
					'entry-permit-processing',
					'arrival-immigration',
					'enrollment-complete',
					'rejected',
					'trashed',
				),
				true
			)
				? $status_key
				: 'profile-preparation';
		}

		private function is_active_admissions_status_key($status_key) {
			return in_array(
				(string) $status_key,
				array(
					'review-pending',
					'offer-issued',
					'prepayment-pending',
					'acceptance-issued',
					'migration-documents',
					'entry-permit-processing',
					'arrival-immigration',
					'enrollment-complete',
				),
				true
			);
		}

		private function workflow_status_rank($status) {
			$forward_stages = array(
				'profile-preparation',
				'review-pending',
				'offer-issued',
				'prepayment-pending',
				'acceptance-issued',
				'migration-documents',
				'entry-permit-processing',
				'arrival-immigration',
				'enrollment-complete',
			);
			$rank = array_search($this->canonical_status_key($status), $forward_stages, true);

			return false === $rank ? -1 : (int) $rank;
		}

		private function is_terminal_workflow_status($status) {
			return in_array($this->canonical_status_key($status), array('rejected', 'trashed'), true);
		}

		private function should_apply_stale_workflow_target($current_status, $target_status) {
			// A command based on an old case snapshot is never safe to replay.
			// Even an apparently exact-next transition can have prerequisites or
			// side effects that changed after the caller loaded the case.
			return false;
		}

		private function active_document_pack_for_status($status) {
			switch ($this->canonical_status_key($status)) {
				case 'acceptance-issued':
				case 'migration-documents':
				case 'entry-permit-processing':
					return 'migration';
				case 'arrival-immigration':
				case 'enrollment-complete':
					return 'immigration';
				default:
					return 'intake';
			}
		}

		private function workflow_note_for_status($status) {
			switch ($status) {
				case 'trashed':
					return 'Application moved to Trash by an administrator.';
				case 'review-pending':
					return 'Application restored from Trash and returned to pending assessment.';
				case 'profile-preparation':
				case 'Application in progress':
					return 'Application is being prepared. Complete the profile and document pack before review.';
				case 'Under review':
					return 'Application is queued for assessment and document verification.';
				case 'offer-issued':
				case 'Offer letter issued':
					return 'Offer issued. Send payment and acceptance instructions to the applicant.';
				case 'prepayment-pending':
				case 'Payment pending':
					return 'Waiting for tuition receipt or finance confirmation.';
				case 'acceptance-issued':
				case 'Acceptance confirmed':
					return 'Acceptance package has been issued. Hand the case over to migration document collection.';
				case 'migration-documents':
					return 'Migration documents are being recorded and checked before the entry permit submission.';
				case 'entry-permit-processing':
				case 'Entry permit processing':
					return 'Entry permit application is in progress. Monitor submission, payment, and decision updates.';
				case 'arrival-immigration':
					return 'Arrival and immigration follow-up is in progress.';
				case 'enrollment-complete':
				case 'Ready to enroll':
					return 'Admissions process complete. Hand over to enrollment and registrar.';
				case 'rejected':
					return 'Application rejected and closed after review.';
				default:
					return 'Application is being prepared. Complete the profile and document pack before review.';
			}
		}

		private function foundation_advancement_acceptance_pending_note() {
			return 'Foundation advancement accepted by policy. Issue the Acceptance Letter, then move the case to Migration.';
		}

		private function foundation_advancement_acceptance_issued_note() {
			return 'The Foundation advancement Acceptance Letter was issued. Continue with the standard Migration handoff.';
		}

		private function next_action_for_status($application, $ready_documents, $total_documents) {
			$missing_docs = max(0, $total_documents - $ready_documents);
			$status = $this->canonical_status_key($application['status']);

			switch ($status) {
				case 'profile-preparation':
				case 'Application in progress':
					return $missing_docs > 0
						? 'Complete the applicant profile and clear the missing document slots.'
						: 'Submit the case into review.';
				case 'review-pending':
				case 'Under review':
					if ('hold' === $application['reviewerDecision']) {
						return 'Wait for the agency response to the Pending review message, then reassess the case.';
					}

					return $missing_docs > 0
						? 'Request the outstanding documents before confirming the review outcome.'
						: ('pending' === $application['reviewerDecision']
							? 'Record the academic decision and issue the offer.'
							: 'Issue the offer letter and set the payment instructions.');
				case 'offer-issued':
				case 'Offer letter issued':
					return 'cleared' === $application['paymentStatus']
						? 'Move the cleared case into acceptance confirmation.'
						: 'Collect tuition payment evidence and signed acceptance.';
				case 'prepayment-pending':
				case 'Payment pending':
					return 'cleared' === $application['paymentStatus']
						? 'Confirm acceptance and begin permit processing.'
						: 'Wait for finance clearance or receipt verification.';
				case 'acceptance-issued':
				case 'Acceptance confirmed':
					return 'Collect and verify the migration document pack.';
				case 'migration-documents':
					return 'Prepare and submit the entry permit pack.';
				case 'entry-permit-processing':
				case 'Entry permit processing':
					return 'approved' === $application['permitStatus']
						? 'Capture travel and orientation details, then hand off to enrollment.'
						: 'Monitor permit status and keep the applicant updated.';
				case 'arrival-immigration':
					return 'Complete the after-arrival immigration and registrar tasks.';
				case 'enrollment-complete':
				case 'Ready to enroll':
					return 'enrolled' === $application['enrollmentStatus']
						? 'Case completed. Keep the record for audit and reporting.'
						: 'Finalize registrar handoff and orientation scheduling.';
				case 'rejected':
					return 'Case rejected. Keep the record for audit and reporting.';
				case 'trashed':
					return 'Application is in Trash and can be restored only by an administrator.';
				default:
					return 'Complete the applicant profile and clear the missing document slots.';
			}
		}

		private function get_lane_for_status($status) {
			switch ($status) {
				case 'profile-preparation':
				case 'review-pending':
				case 'offer-issued':
				case 'prepayment-pending':
				case 'Application in progress':
				case 'Under review':
				case 'Offer letter issued':
					return 'applications';
				case 'acceptance-issued':
				case 'migration-documents':
				case 'entry-permit-processing':
				case 'Payment pending':
				case 'Acceptance confirmed':
				case 'Entry permit processing':
					return 'migration';
				case 'arrival-immigration':
					return 'immigration';
				case 'enrollment-complete':
				case 'rejected':
				case 'trashed':
				case 'Ready to enroll':
					return 'closed';
				default:
					return 'applications';
			}
		}

		private function get_progress_for_status($status, $ready_documents) {
			$by_status = array(
				'profile-preparation' => 18,
				'review-pending' => 50,
				'offer-issued' => 66,
				'prepayment-pending' => 78,
				'acceptance-issued' => 86,
				'migration-documents' => 88,
				'entry-permit-processing' => 94,
				'arrival-immigration' => 96,
				'enrollment-complete' => 100,
				'Application in progress' => 18,
				'Under review' => 50,
				'Offer letter issued' => 66,
				'Payment pending' => 78,
				'Acceptance confirmed' => 86,
				'Entry permit processing' => 94,
				'Ready to enroll' => 100,
			);

			if (isset($by_status[$status])) {
				return $by_status[$status];
			}

			return max(12, (int) round(($ready_documents / 5) * 60));
		}

		private function programme_label_from_code($code) {
			return isset($this->programme_labels[$code]) ? $this->programme_labels[$code] : 'Programme not selected';
		}

		private function list_annual_bachelor_seat_summary() {
			global $wpdb;

			// This intentionally ignores the current user's application scope. The
			// caller exposes this College-wide total to internal staff only.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->last_error = '';
			$rows = $wpdb->get_results(
				"SELECT year, programmeCode, status, reviewerDecision, isTestData FROM {$this->applications_table}",
				ARRAY_A
			);
			if (!is_array($rows) || '' !== trim((string) $wpdb->last_error)) {
				throw new Exception('Unable to load the annual Bachelor seat summary.');
			}

			return $this->build_annual_bachelor_seat_summary($rows);
		}

		private function build_annual_bachelor_seat_summary($applications, $current_year = null) {
			$current_year = null === $current_year ? (int) gmdate('Y') : (int) $current_year;
			$accepted_by_year = array();
			if ($current_year >= 2000 && $current_year <= 2199) {
				$accepted_by_year[$current_year] = 0;
			}

			foreach ((array) $applications as $application) {
				$status = $this->canonical_status_key($application['status'] ?? '');
				if (!empty($application['isTestData']) || 'profile-preparation' === $status) {
					continue;
				}

				$year = $this->normalize_intake_year($application['year'] ?? '');
				if (1 !== preg_match('/^[0-9]{4}$/', $year)) {
					continue;
				}
				$year = (int) $year;
				if ($year < 2000 || $year > 2199) {
					continue;
				}
				$programme_code = $this->normalize_programme_code($application['programmeCode'] ?? '');
				if (!$this->is_bachelor_programme($programme_code)) {
					continue;
				}
				if (!isset($accepted_by_year[$year])) {
					$accepted_by_year[$year] = 0;
				}

				$reviewer_decision = strtolower(trim((string) ($application['reviewerDecision'] ?? '')));
				if (
					in_array($status, array('rejected', 'trashed'), true)
					|| 'academically-cleared' !== $reviewer_decision
				) {
					continue;
				}

				$accepted_by_year[$year]++;
			}

			ksort($accepted_by_year, SORT_NUMERIC);
			$summary = array();
			foreach ($accepted_by_year as $year => $accepted_placements) {
				$accepted_placements = max(0, (int) $accepted_placements);
				$summary[] = array(
					'intakeYear' => (int) $year,
					'ceiling' => self::ANNUAL_BACHELOR_SEAT_CEILING,
					'acceptedPlacements' => $accepted_placements,
					'availablePlacements' => max(0, self::ANNUAL_BACHELOR_SEAT_CEILING - $accepted_placements),
					'overCapacity' => max(0, $accepted_placements - self::ANNUAL_BACHELOR_SEAT_CEILING),
				);
			}

			return $summary;
		}

		private function application_intake_capacity_snapshot($application) {
			$programme_code = isset($application['programmeCode'])
				? $this->normalize_programme_code($application['programmeCode'])
				: '';
			$semester = $this->normalize_semester_code($application['semester'] ?? '');
			$year = $this->normalize_intake_year($application['year'] ?? '');
			$valid_intake = in_array($semester, array('spring', 'summer', 'fall'), true)
				&& 1 === preg_match('/^[0-9]{4}$/', $year);

			// Per-semester placement enforcement is retired. Keep this legacy-shaped
			// detail payload explicitly non-limited so older clients never block an
			// offer while the annual dashboard counter is informational only.
			return array(
				'limited' => false,
				'configured' => $valid_intake && $this->is_bachelor_programme($programme_code),
				'semester' => $valid_intake ? $semester : null,
				'intakeYear' => $valid_intake ? (int) $year : null,
				'totalPlacements' => null,
				'reservedPlacements' => 0,
				'availablePlacements' => null,
			);
		}

		private function map_offer_placement_reservation($row) {
			if (!$row) {
				return null;
			}

			return array(
				'status' => 'released' === (string) ($row['status'] ?? '') ? 'released' : 'active',
				'programmeCode' => (string) ($row['programmeCode'] ?? ''),
				'semester' => $this->normalize_semester_code($row['semester'] ?? ''),
				'intakeYear' => (int) ($row['intakeYear'] ?? 0),
				'generatedLetterId' => !empty($row['generatedLetterId']) ? (string) $row['generatedLetterId'] : null,
				'reservedAt' => $this->mysql_datetime_to_iso($row['reservedAt'] ?? null),
				'reservedByName' => !empty($row['reservedByName']) ? (string) $row['reservedByName'] : null,
				'releasedAt' => $this->mysql_datetime_to_iso($row['releasedAt'] ?? null),
				'releasedByName' => !empty($row['releasedByName']) ? (string) $row['releasedByName'] : null,
				'cancellationReason' => !empty($row['cancellationReason']) ? (string) $row['cancellationReason'] : null,
			);
		}

		private function get_offer_placement_reservation($application_id, $for_update = false) {
			global $wpdb;

			if (!$application_id || !$this->table_exists($this->offer_reservations_table)) {
				return null;
			}
			$lock_sql = $for_update ? ' FOR UPDATE' : '';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->offer_reservations_table} WHERE applicationId = %s LIMIT 1{$lock_sql}",
					$application_id
				),
				ARRAY_A
			);

			return $this->map_offer_placement_reservation($row);
		}

		private function intake_display_label($semester, $year) {
			return strtoupper((string) $semester) . ' ' . (int) $year;
		}

		private function resolve_programme_label($application) {
			$stored_label = isset($application['programmeLabel'])
				? trim((string) $application['programmeLabel'])
				: '';
			$programme_code = isset($application['programmeCode'])
				? trim((string) $application['programmeCode'])
				: '';

			if ('' === $stored_label || 0 === strcasecmp($stored_label, 'Programme not selected')) {
				return $this->programme_label_from_code($programme_code);
			}

			return $stored_label;
		}

		private function iso_to_mysql_datetime($value) {
			if (empty($value)) {
				return null;
			}

			try {
				$date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
			} catch (Exception $error) {
				throw new Exception('Invalid application version.');
			}

			return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.v');
		}

		private function mysql_datetime_to_iso($value) {
			if (empty($value)) {
				return null;
			}

			try {
				$date = new DateTimeImmutable((string) $value, new DateTimeZone('UTC'));
			} catch (Exception $error) {
				return (string) $value;
			}

			return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
		}

		private function list_admission_board_applications($user) {
			global $wpdb;

			$where_sql = '';
			$query_args = array();
			$acceptance_letter_count_sql = '0';
			$commission_status_sql = "'not-applicable'";
			$commission_amount_sql = 'NULL';
			$commission_currency_sql = "'EUR'";
			$refund_status_sql = "'none'";
			$refund_amount_sql = 'NULL';
			$refund_currency_sql = "'EUR'";
			$permit_expiry_sql = self::MIGRATION_CASE_SCHEMA_VERSION === get_option('mc_admissions_migration_case_schema_version')
				? 'migration.entryPermitExpiryDate'
				: 'NULL';
			if ($this->table_exists('mc_generated_letters')) {
				$acceptance_letter_count_sql = "(SELECT COUNT(*) FROM mc_generated_letters acceptance_letter WHERE acceptance_letter.applicationId = app.id AND acceptance_letter.templateId = 'acceptance-letter')";
			}

			if (
				$this->commission_records_table ===
				$wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->commission_records_table))
			) {
				$commission_status_sql = "COALESCE((SELECT commission.status FROM {$this->commission_records_table} commission WHERE commission.applicationId = app.id ORDER BY commission.updatedAt DESC, commission.createdAt DESC, commission.id DESC LIMIT 1), 'not-applicable')";
				$commission_amount_sql = "(SELECT commission.amount FROM {$this->commission_records_table} commission WHERE commission.applicationId = app.id ORDER BY commission.updatedAt DESC, commission.createdAt DESC, commission.id DESC LIMIT 1)";
				$commission_currency_sql = "COALESCE((SELECT commission.currency FROM {$this->commission_records_table} commission WHERE commission.applicationId = app.id ORDER BY commission.updatedAt DESC, commission.createdAt DESC, commission.id DESC LIMIT 1), 'EUR')";
			}

			if (
				$this->refund_records_table ===
				$wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $this->refund_records_table))
			) {
				$refund_status_sql = "COALESCE((SELECT refund.status FROM {$this->refund_records_table} refund WHERE refund.applicationId = app.id ORDER BY refund.updatedAt DESC, refund.createdAt DESC, refund.id DESC LIMIT 1), 'none')";
				$refund_amount_sql = "(SELECT refund.amount FROM {$this->refund_records_table} refund WHERE refund.applicationId = app.id ORDER BY refund.updatedAt DESC, refund.createdAt DESC, refund.id DESC LIMIT 1)";
				$refund_currency_sql = "COALESCE((SELECT refund.currency FROM {$this->refund_records_table} refund WHERE refund.applicationId = app.id ORDER BY refund.updatedAt DESC, refund.createdAt DESC, refund.id DESC LIMIT 1), 'EUR')";
			}

			$visibility = $this->application_visibility_where_sql($user, 'app');
			$where_sql = $visibility['sql'];
			$query_args = $visibility['args'];

			// High safety cap only; the board shows every application (matches the desktop, which has no limit).
			$query_args[] = 5000;

			$sql = "
				SELECT
					app.*,
					migration.packSubmittedDate AS permitPackSubmittedDate,
					migration.paymentReference AS permitPaymentReference,
					migration.paymentDate AS permitPaymentDate,
					migration.decisionDate AS permitDecisionDate,
					{$permit_expiry_sql} AS permitExpiryDate,
					migration.permitReference AS permitReference,
					{$commission_status_sql} AS commissionStatus,
					{$commission_amount_sql} AS commissionAmount,
					{$commission_currency_sql} AS commissionCurrency,
					{$refund_status_sql} AS refundStatus,
					{$refund_amount_sql} AS refundAmount,
					{$refund_currency_sql} AS refundCurrency,
					COALESCE(document_stats.documentCount, 0) AS documentCount,
					COALESCE(document_stats.readyDocumentCount, 0) AS readyDocumentCount,
					COALESCE(document_stats.readyIntakeDocumentCount, 0) AS readyIntakeDocumentCount,
					COALESCE(document_stats.readyMigrationDocumentCount, 0) AS readyMigrationDocumentCount,
					COALESCE(document_stats.readyImmigrationDocumentCount, 0) AS readyImmigrationDocumentCount,
					{$acceptance_letter_count_sql} AS acceptanceLetterCount
				FROM {$this->applications_table} app
				LEFT JOIN {$this->migration_cases_table} migration
					ON migration.applicationId = app.id
				LEFT JOIN (
					SELECT
						doc.applicationId,
						COUNT(*) AS documentCount,
						SUM(CASE WHEN doc.isReady = 1 THEN 1 ELSE 0 END) AS readyDocumentCount,
						SUM(CASE WHEN doc.isReady = 1 AND doc.type IN ('passport', 'secondaryMarksheet', 'higherSecondaryMarksheet', 'englishCertificate', 'studentSignature', 'consultantSignature', 'bachelorDiploma', 'bachelorTranscript') THEN 1 ELSE 0 END) AS readyIntakeDocumentCount,
						SUM(CASE WHEN doc.isReady = 1 AND doc.type IN ('migrationSupportingDocuments', 'entryPermitPaymentReceipt', 'entryPermitRecord', 'courierReceipt') THEN 1 ELSE 0 END) AS readyMigrationDocumentCount,
						SUM(CASE WHEN doc.isReady = 1 AND doc.type IN ('afterArrivalPaymentReceipt', 'enrollmentAgreement', 'bankStatement', 'rentalAgreement', 'medicalCertificate', 'xRayRecord', 'immigrationAppointmentRecord', 'immigrationPaymentReceipt', 'pinkCardRecord', 'insuranceCopy') THEN 1 ELSE 0 END) AS readyImmigrationDocumentCount
					FROM {$this->documents_table} doc
					GROUP BY doc.applicationId
				) document_stats ON document_stats.applicationId = app.id
				{$where_sql}
				ORDER BY app.updatedAt DESC
				LIMIT %d
			";

			$prepared = $wpdb->prepare($sql, $query_args);
			$rows = $wpdb->get_results($prepared, ARRAY_A);

			return array_map(array($this, 'to_board_application'), is_array($rows) ? $rows : array());
		}

		private function to_board_application($application, $refresh_agency_identity = true) {
			if ($refresh_agency_identity) {
				$application = $this->application_with_authoritative_agency_identity($application);
			}
			$status = $this->normalize_status($application['status']);
			$is_foundation_advancement = $this->is_foundation_advancement_programme(
				isset($application['programmeCode']) ? (string) $application['programmeCode'] : ''
			);
			$intake_total = $is_foundation_advancement
				? 0
				: (isset($application['applicationRoute']) && 'postgraduate' === $application['applicationRoute'] ? 8 : 6);
			$migration_total = 4;
			$immigration_total = 10;
			$intake_ready = $is_foundation_advancement
				? 0
				: (isset($application['readyIntakeDocumentCount']) ? (int) $application['readyIntakeDocumentCount'] : 0);
			$migration_ready = isset($application['readyMigrationDocumentCount']) ? (int) $application['readyMigrationDocumentCount'] : 0;
			$immigration_ready = isset($application['readyImmigrationDocumentCount']) ? (int) $application['readyImmigrationDocumentCount'] : 0;
			$lane = $this->get_lane_for_status($status);
			$ready_documents = $intake_ready;
			$total_documents = $intake_total;

			if ('migration' === $lane) {
				$ready_documents = $migration_ready;
				$total_documents = $migration_total;
			} elseif ('immigration' === $lane) {
				$ready_documents = $immigration_ready;
				$total_documents = $immigration_total;
			}

			$missing_docs = max(0, $total_documents - $ready_documents);
			$acceptance_letter_count = isset($application['acceptanceLetterCount'])
				? max(0, (int) $application['acceptanceLetterCount'])
				: count(
					array_filter(
						isset($application['generatedLetters']) && is_array($application['generatedLetters'])
							? $application['generatedLetters']
							: array(),
						function ($letter) {
							return 'acceptance-letter' === (string) ($letter['templateId'] ?? '');
						}
					)
				);

			return array(
				'recordId' => $application['id'],
				'id' => $application['referenceCode'],
				'studentName' => $application['fullName'],
				'passportNumber' => isset($application['passportNumber']) ? (string) $application['passportNumber'] : '',
				'agentName' => $application['agencyName'],
				'programme' => $this->resolve_programme_label($application),
				'programmeCode' => $this->normalize_programme_code($application['programmeCode'] ?? ''),
				'semester' => trim($application['semester'] . ' ' . $application['year']),
				'stage' => $status,
				'stageKey' => isset($application['status']) ? (string) $application['status'] : $status,
				'reviewerDecision' => isset($application['reviewerDecision']) ? (string) $application['reviewerDecision'] : 'pending',
				'permitStatus' => isset($application['permitStatus']) ? $application['permitStatus'] : 'not-started',
				'permitPackSubmittedDate' => !empty($application['permitPackSubmittedDate']) ? $application['permitPackSubmittedDate'] : null,
				'permitPaymentReference' => !empty($application['permitPaymentReference']) ? $application['permitPaymentReference'] : null,
				'permitPaymentDate' => !empty($application['permitPaymentDate']) ? $application['permitPaymentDate'] : null,
				'permitDecisionDate' => !empty($application['permitDecisionDate']) ? $application['permitDecisionDate'] : null,
				'permitExpiryDate' => !empty($application['permitExpiryDate'])
					? $application['permitExpiryDate']
					: (!empty($application['migrationCase']['entryPermitExpiryDate'])
						? $application['migrationCase']['entryPermitExpiryDate']
						: null),
				'permitReference' => !empty($application['permitReference']) ? $application['permitReference'] : null,
				'arrivalStatus' => isset($application['arrivalStatus']) ? $application['arrivalStatus'] : 'planning',
				'enrollmentStatus' => isset($application['enrollmentStatus']) ? $application['enrollmentStatus'] : 'pending',
				'lane' => $lane,
				'progress' => $this->get_progress_for_status($status, $ready_documents),
				'missingDocs' => $missing_docs,
				'readyDocuments' => $ready_documents,
				'totalIntakeDocuments' => $intake_total,
				'intakeMissingDocs' => max(0, $intake_total - $intake_ready),
				'intakeReadyDocuments' => $intake_ready,
				'acceptanceLetterCount' => $acceptance_letter_count,
				'totalMigrationDocuments' => $migration_total,
				'migrationMissingDocs' => max(0, $migration_total - $migration_ready),
				'migrationReadyDocuments' => $migration_ready,
				'totalImmigrationDocuments' => $immigration_total,
				'immigrationMissingDocs' => max(0, $immigration_total - $immigration_ready),
				'immigrationReadyDocuments' => $immigration_ready,
				'commissionStatus' => isset($application['commissionStatus']) ? $application['commissionStatus'] : 'not-applicable',
				'commissionAmount' => isset($application['commissionAmount']) && '' !== (string) $application['commissionAmount'] ? (string) $application['commissionAmount'] : null,
				'commissionCurrency' => !empty($application['commissionCurrency']) ? (string) $application['commissionCurrency'] : 'EUR',
				'refundStatus' => isset($application['refundStatus']) ? $application['refundStatus'] : 'none',
				'refundAmount' => isset($application['refundAmount']) && '' !== (string) $application['refundAmount'] ? (string) $application['refundAmount'] : null,
				'refundCurrency' => !empty($application['refundCurrency']) ? (string) $application['refundCurrency'] : 'EUR',
				'nextAction' => $this->next_action_for_status($application, $ready_documents, $total_documents),
				'workflowNote' => !empty($application['workflowNote']) ? $application['workflowNote'] : null,
				'updatedByName' => !empty($application['lastUpdatedByName']) ? $application['lastUpdatedByName'] : null,
				'updatedAt' => $this->mysql_datetime_to_iso($application['updatedAt']),
				'isLive' => true,
			);
		}

		private function response_field_subset($record, $fields) {
			return array_intersect_key(
				(array) $record,
				array_fill_keys((array) $fields, true)
			);
		}

		private function to_external_agent_board_application($application) {
			return $this->response_field_subset(
				$application,
				array(
					'recordId',
					'id',
					'studentName',
					'passportNumber',
					'agentName',
					'programme',
					'programmeCode',
					'semester',
					'stage',
					'stageKey',
					'permitStatus',
					'lane',
					'progress',
					'missingDocs',
					'readyDocuments',
					'totalIntakeDocuments',
					'intakeMissingDocs',
					'intakeReadyDocuments',
					'acceptanceLetterCount',
					'totalMigrationDocuments',
					'migrationMissingDocs',
					'migrationReadyDocuments',
					'totalImmigrationDocuments',
					'immigrationMissingDocs',
					'immigrationReadyDocuments',
					'updatedAt',
					'isLive',
				)
			);
		}

		private function application_board_response_for_user($application, $user) {
			return $this->can_view_all_applications($user)
				? $application
				: $this->to_external_agent_board_application($application);
		}

		private function external_agent_application_document_types() {
			return array(
				'passport',
				'secondaryMarksheet',
				'higherSecondaryMarksheet',
				'englishCertificate',
				'studentSignature',
				'consultantSignature',
				'agencyAgreement',
				'authorizationCertificate',
				'bachelorDiploma',
				'bachelorTranscript',
				'bankTransactionConfirmation',
			);
		}

		private function is_external_agent_application_document_type($document_type) {
			if (is_array($document_type)) {
				$document_type = isset($document_type['type']) ? $document_type['type'] : '';
			}

			return in_array(
				(string) $document_type,
				$this->external_agent_application_document_types(),
				true
			);
		}

		private function to_external_agent_document($document) {
			return $this->response_field_subset(
				$document,
				array(
					'id',
					'type',
					'label',
					'isReady',
					'uploadedUrl',
					'originalName',
					'mimeType',
					'fileSizeBytes',
					'uploadedAt',
				)
			);
		}

		private function to_external_agent_generated_letter($letter) {
			return $this->response_field_subset(
				$letter,
				array(
					'id',
					'templateId',
					'templateLabel',
					'templateVersion',
					'stageKey',
					'fileName',
					'outputFormat',
					'outputUrl',
					'generatedAt',
				)
			);
		}

		private function application_case_response_for_user($application, $user) {
			if ($this->can_view_all_applications($user)) {
				return $application;
			}
			$is_dpt_special_case = $this->is_foundation_advancement_owner_user($user)
				&& $this->is_foundation_advancement_programme($application['programmeCode'] ?? '')
				&& isset($application['wordpressUsername'])
				&& self::FOUNDATION_ADVANCEMENT_OWNER_LOGIN === strtolower(trim((string) $application['wordpressUsername']));

			$filtered = $this->response_field_subset(
				$application,
				array(
					'recordId',
					'id',
					'studentName',
					'passportNumber',
					'agentName',
					'programme',
					'semester',
					'stage',
					'stageKey',
					'permitStatus',
					'lane',
					'progress',
					'missingDocs',
					'readyDocuments',
					'totalIntakeDocuments',
					'intakeMissingDocs',
					'intakeReadyDocuments',
					'acceptanceLetterCount',
					'totalMigrationDocuments',
					'migrationMissingDocs',
					'migrationReadyDocuments',
					'totalImmigrationDocuments',
					'immigrationMissingDocs',
					'immigrationReadyDocuments',
					'activeDocumentPack',
					'fullName',
					'wordpressUsername',
					'wordpressEmail',
					'email',
					'phone',
					'birthday',
					'address',
					'city',
					'postalCode',
					'country',
					'gender',
					'semesterCode',
					'year',
					'applicationRoute',
					'programmeCode',
					'consultantName',
					'consultantEmail',
					'consultantPhone',
					'submissionDate',
					'tuitionAcknowledged',
					'offerTermsAcknowledged',
					'gdprAcknowledged',
					'documents',
					'letters',
					'createdAt',
					'updatedAt',
					'isLive',
				)
			);

			$visible_documents = array_values(
				array_filter(
					isset($application['documents']) && is_array($application['documents'])
						? $application['documents']
						: array(),
					array($this, 'is_external_agent_application_document_type')
				)
			);
			$filtered['documents'] = array_map(
				array($this, 'to_external_agent_document'),
				$visible_documents
			);
			$filtered['letters'] = array_map(
				array($this, 'to_external_agent_generated_letter'),
				isset($application['letters']) && is_array($application['letters'])
					? $application['letters']
					: array()
			);
			$filtered = array_merge(
				$filtered,
				array(
					// Keep the client contract shape complete without returning staff data.
					'activity' => array(),
					'communications' => array(),
					'letterDrafts' => array(),
					'paymentTransactions' => array(),
					'commissions' => array(),
					'refunds' => array(),
					'workflowNote' => null,
					'reviewerDecision' => 'pending',
					'reviewSummary' => null,
					'decisionDueDate' => null,
					'offerIssuedDate' => null,
					'offerExpiryDate' => null,
					'offerConditionNote' => null,
					'classesStartDate' => null,
					'tuitionFeeFirstYear' => null,
					'tuitionFeeFollowingYears' => null,
					'termBalanceApplies' => false,
					'paymentStatus' => 'awaiting-invoice',
					'paymentAmount' => null,
					'paymentCurrency' => 'EUR',
					'paymentReference' => null,
					'paymentConfirmedDate' => null,
					'financeNote' => null,
					'permitStatus' => isset($application['permitStatus'])
						? (string) $application['permitStatus']
						: 'not-started',
					'permitReference' => null,
					'permitSubmittedDate' => null,
					'permitDecisionDate' => null,
					'permitNote' => null,
					'arrivalStatus' => 'planning',
					'travelDate' => null,
					'accommodationStatus' => null,
					'enrollmentStatus' => 'pending',
					'orientationDate' => null,
					'enrollmentNote' => null,
					'lateArrivalReason' => null,
					'migrationCase' => null,
					'immigrationCase' => null,
				)
			);
			if ($is_dpt_special_case) {
				// The dedicated owner renders the same special Acceptance input as
				// internal staff without exposing any other staff-only operations data.
				$filtered['classesStartDate'] = isset($application['classesStartDate'])
					? $application['classesStartDate']
					: null;
				$filtered['tuitionFeeFirstYear'] = isset($application['tuitionFeeFirstYear'])
					? $application['tuitionFeeFirstYear']
					: null;
				$filtered['tuitionFeeFollowingYears'] = isset($application['tuitionFeeFollowingYears'])
					? $application['tuitionFeeFollowingYears']
					: null;
			}

			return $filtered;
		}

		private function get_authorized_application_base($application_id, $user, $for_update = false) {
			global $wpdb;

			$lock_sql = $for_update ? ' FOR UPDATE' : '';
			$application = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->applications_table} WHERE id = %s LIMIT 1{$lock_sql}",
					$application_id
				),
				ARRAY_A
			);

			if (!$application) {
				throw new Exception('Application not found.');
			}

			if (!$this->can_access_application($application, $user)) {
				throw new Exception('You are not allowed to access this application.');
			}

			return $application;
		}

		private function generated_admission_letter_template_labels() {
			return array(
				'offer-letter' => 'Offer letter',
				'payment-receipt' => 'Payment receipt',
				'acceptance-letter' => 'Acceptance letter',
				'letter-of-assurance' => 'Letter of assurance',
				'late-arrival-affirmation-letter' => 'Late arrival affirmation letter',
			);
		}

		private function generated_admission_letter_internal_copy_recipients($template_id) {
			if (!in_array((string) $template_id, array('offer-letter', 'payment-receipt', 'acceptance-letter', 'letter-of-assurance', 'late-arrival-affirmation-letter'), true)) {
				return array();
			}
			return array(
				array('email' => 'president@mesoyios.ac.cy', 'name' => 'President', 'role' => 'internal-document-copy'),
				array('email' => 'accounts@mesoyios.ac.cy', 'name' => 'Accounts', 'role' => 'internal-document-copy'),
				array('email' => 'pambos.ch@mesoyios.ac.cy', 'name' => 'Pambos', 'role' => 'internal-document-copy'),
				array('email' => 'marina.c@mesoyios.ac.cy', 'name' => 'Marina', 'role' => 'internal-document-copy'),
				array('email' => 'migration@mesoyios.ac.cy', 'name' => 'Migration', 'role' => 'internal-document-copy'),
				array('email' => 'ngeorgiou@mesoyios.ac.cy', 'name' => 'Nektaria', 'role' => 'internal-document-copy'),
			);
		}

		private function can_generate_admission_letter($user, $template_id, $application = null) {
			if (
				is_array($application)
				&& $this->is_foundation_advancement_programme($application['programmeCode'] ?? '')
			) {
				return $this->can_manage_foundation_advancement($user);
			}

			if ($this->is_admin_user($user)) {
				return true;
			}

			switch ($template_id) {
				case 'offer-letter':
					return $this->user_has_any_role($user, array('admissions-officer'));
				case 'payment-receipt':
					return $this->user_has_any_role($user, array('finance-officer'));
				case 'acceptance-letter':
				case 'letter-of-assurance':
				case 'late-arrival-affirmation-letter':
					return $this->user_has_any_role(
						$user,
						array('admissions-officer', 'migration-officer', 'immigration-officer')
					);
				default:
					return false;
			}
		}

		private function can_manage_admission_letter_draft($user, $template_id, $application = null) {
			if (
				is_array($application)
				&& $this->is_foundation_advancement_programme($application['programmeCode'] ?? '')
			) {
				return $this->is_admin_user($user)
					|| $this->user_has_any_role($user, array('admissions-officer', 'migration-officer'));
			}
			if ($this->is_admin_user($user)) {
				return true;
			}

			switch ((string) $template_id) {
				case 'offer-letter':
					return $this->user_has_any_role($user, array('admissions-officer'));
				case 'acceptance-letter':
				case 'letter-of-assurance':
				case 'late-arrival-affirmation-letter':
					return $this->user_has_any_role(
						$user,
						array('admissions-officer', 'migration-officer', 'immigration-officer')
					);
				case 'payment-receipt':
					return $this->user_has_any_role($user, array('finance-officer'));
				default:
					return false;
			}
		}

		private function generated_admission_letter_exists($application_id, $template_id) {
			global $wpdb;

			if (!$this->table_exists('mc_generated_letters')) {
				return false;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return 0 < (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(1) FROM mc_generated_letters WHERE applicationId = %s AND templateId = %s",
					$application_id,
					$template_id
				)
			);
		}

		private function assert_admission_letter_generation_available($application, $template_id) {
			$case = $this->to_admission_case($application);
			$stage_key = $this->canonical_status_key(isset($case['stageKey']) ? $case['stageKey'] : '');
			$payment_status = isset($case['paymentStatus']) ? (string) $case['paymentStatus'] : 'awaiting-invoice';
			$payment_amount = isset($case['paymentAmount']) ? $this->trim_to_null($case['paymentAmount']) : null;
			$is_foundation_advancement = $this->is_foundation_advancement_programme(
				isset($application['programmeCode']) ? (string) $application['programmeCode'] : ''
			);
			$bank_confirmation_ready = $this->bank_transaction_confirmation_ready(
				isset($application['documents']) ? $application['documents'] : array()
			);
			if (
				'profile-preparation' === $stage_key
				|| in_array($stage_key, array('rejected', 'trashed'), true)
			) {
				throw new Exception('Official letters cannot be generated while an application is in preparation, rejected, or trashed.');
			}
			$application_id = isset($application['id']) ? (string) $application['id'] : '';
			$has_existing_letter = '' !== $application_id
				&& $this->generated_admission_letter_exists($application_id, $template_id);
			$prepayment_or_later_stages = array(
				'prepayment-pending',
				'acceptance-issued',
				'migration-documents',
				'entry-permit-processing',
				'arrival-immigration',
				'enrollment-complete',
			);

			if ($is_foundation_advancement) {
				if (
					$this->workflow_status_rank($stage_key) < $this->workflow_status_rank('acceptance-issued')
					|| $this->workflow_status_rank($stage_key) > $this->workflow_status_rank('enrollment-complete')
				) {
					throw new Exception('Submit the Foundation advancement application to the Acceptance Letter section first.');
				}
				if (in_array($template_id, array('offer-letter', 'acceptance-letter'), true)) {
					return $case;
				}
			}

			switch ($template_id) {
				case 'offer-letter':
					if (
						!in_array($stage_key, array('review-pending', 'offer-issued'), true)
						&& !($has_existing_letter && $this->is_active_admissions_status_key($stage_key))
					) {
						throw new Exception('Generate the first Offer Letter from Review or Offer Issued. Existing Offer Letters may be regenerated at later active stages.');
					}
					if (!in_array((string) $case['reviewerDecision'], array('academically-cleared', 'conditional-offer'), true)) {
						throw new Exception('Record a cleared or conditional review decision first.');
					}
					if (empty($case['classesStartDate'])) {
						throw new Exception('Set the classes start date in operations first.');
					}
					if (empty($case['tuitionFeeFirstYear'])) {
						throw new Exception('Set the first-year tuition fee before generating the offer.');
					}
					break;
				case 'acceptance-letter':
					if (
						!in_array($stage_key, array('offer-issued', 'prepayment-pending'), true)
						&& !(
							$has_existing_letter
							&& $this->is_active_admissions_status_key($stage_key)
							&& $this->workflow_status_rank($stage_key) >= $this->workflow_status_rank('offer-issued')
						)
					) {
						throw new Exception('Generate the first Acceptance Letter from Offer Issued or Prepayment. Existing Acceptance Letters may be regenerated at later active stages.');
					}
					if (!$bank_confirmation_ready) {
						throw new Exception('Upload the bank Transaction Confirmation PDF before generating the acceptance letter.');
					}
					if (!in_array($payment_status, array('receipt-received', 'cleared'), true)) {
						throw new Exception('Finance must record payment received before generating the acceptance letter.');
					}
					if (null === $payment_amount) {
						throw new Exception('Record the received payment amount before generating the acceptance letter.');
					}
					if (empty($case['classesStartDate'])) {
						throw new Exception('Set the classes start date in operations first.');
					}
					break;
				case 'payment-receipt':
					if (!in_array($stage_key, $prepayment_or_later_stages, true)) {
						throw new Exception('Payment Receipts are available from Prepayment onward.');
					}
					if (!$bank_confirmation_ready) {
						throw new Exception('Upload the bank Transaction Confirmation PDF before generating the payment receipt.');
					}
					if (!in_array($payment_status, array('receipt-received', 'cleared'), true)) {
						throw new Exception('Record a receipt or finance-cleared payment status first.');
					}
					if (null === $payment_amount) {
						throw new Exception('Record the payment amount before generating the receipt.');
					}
					break;
				case 'letter-of-assurance':
					if (!in_array($stage_key, $prepayment_or_later_stages, true)) {
						throw new Exception('Letters of Assurance are available from Prepayment onward.');
					}
					if (!$bank_confirmation_ready) {
						throw new Exception('Upload the bank Transaction Confirmation PDF before generating the letter of assurance.');
					}
					if ('cleared' !== $payment_status) {
						throw new Exception('The assurance letter requires a finance-cleared payment.');
					}
					if (null === $payment_amount) {
						throw new Exception('Record the cleared payment amount before generating the assurance letter.');
					}
					break;
				case 'late-arrival-affirmation-letter':
					if (!in_array($stage_key, array('arrival-immigration', 'enrollment-complete'), true)) {
						throw new Exception('Move the case into arrival and immigration before generating this letter.');
					}
					if ('enrolled' !== (string) $case['enrollmentStatus']) {
						throw new Exception('Confirm the student is enrolled before generating the late-arrival letter.');
					}
					if (
						empty($case['lateArrivalReason'])
						&& empty($case['permitNote'])
						&& empty($case['workflowNote'])
					) {
						throw new Exception('Add a late-arrival explanation or permit note first.');
					}
					break;
			}

			return $case;
		}

		private function persist_admission_letter_draft($application_id, $template_id, $action, $body, $user, $expected_updated_at) {
			global $wpdb;

			$application_id = sanitize_text_field((string) $application_id);
			$template_id = sanitize_key((string) $template_id);
			$action = sanitize_key((string) $action);
			$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);
			$template_labels = $this->generated_admission_letter_template_labels();
			$valid_actions = array('save', 'review', 'approve', 'reset');

			if (!isset($template_labels[$template_id])) {
				throw new Exception('A valid letter template id is required.');
			}
			if (!in_array($action, $valid_actions, true)) {
				throw new Exception('A valid letter draft action is required.');
			}
			$authorized_application = $this->get_authorized_application_base($application_id, $user);
			if (!$this->can_manage_admission_letter_draft($user, $template_id, $authorized_application)) {
				throw new Exception('You do not have permission to update this letter draft.');
			}

			$body = trim(str_replace(array("\r\n", "\r", "\0"), array("\n", "\n", ''), (string) $body));
			if ('' === $body) {
				throw new Exception('Letter draft body is required.');
			}
			if (strlen($body) > 500000) {
				throw new Exception('Letter draft body is too large.');
			}

			$template_label = $template_labels[$template_id];
			$now = $this->current_notification_event_mysql_datetime();
			$application = null;
			$saved_draft = null;

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start letter draft persistence.');
			}

			try {
				$locked_application = $this->get_authorized_application_base($application_id, $user, true);
				if ((string) $locked_application['updatedAt'] !== (string) $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}

				$application = $this->get_detailed_application_record($application_id);
				$existing_draft = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT * FROM {$this->letter_drafts_table} WHERE applicationId = %s AND templateId = %s LIMIT 1 FOR UPDATE",
						$application_id,
						$template_id
					),
					ARRAY_A
				);

				$reviewed_by = null;
				$reviewed_at = null;
				$approved_by = null;
				$approved_at = null;
				$status = 'draft';
				if ('review' === $action) {
					$status = 'reviewed';
					$reviewed_by = $user['name'];
					$reviewed_at = $now;
				} elseif ('approve' === $action) {
					$status = 'approved';
					$reviewed_by = !empty($existing_draft['reviewedByName']) ? (string) $existing_draft['reviewedByName'] : $user['name'];
					$reviewed_at = !empty($existing_draft['reviewedAt']) ? (string) $existing_draft['reviewedAt'] : $now;
					$approved_by = $user['name'];
					$approved_at = $now;
				}

				$draft_data = array(
					'templateLabel' => $template_label,
					'body' => $body,
					'status' => $status,
					'lastEditedByName' => $user['name'],
					'reviewedByName' => $reviewed_by,
					'reviewedAt' => $reviewed_at,
					'approvedByName' => $approved_by,
					'approvedAt' => $approved_at,
					'updatedAt' => $now,
				);

				if ($existing_draft) {
					$draft_written = $wpdb->update(
						$this->letter_drafts_table,
						$draft_data,
						array('id' => (string) $existing_draft['id'])
					);
					$draft_id = (string) $existing_draft['id'];
				} else {
					$draft_id = wp_generate_uuid4();
					$draft_written = $wpdb->insert(
						$this->letter_drafts_table,
						array_merge(
							array(
								'id' => $draft_id,
								'applicationId' => $application_id,
								'templateId' => $template_id,
								'createdAt' => $now,
							),
							$draft_data
						)
					);
				}
				if (false === $draft_written || (!$existing_draft && 0 === $draft_written)) {
					throw new Exception('Unable to save the letter draft.');
				}

				$application_written = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$this->applications_table} SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3) WHERE id = %s AND updatedAt = %s",
						$user['name'],
						$application_id,
						$expected_version
					)
				);
				if (0 === $application_written) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				if (false === $application_written) {
					throw new Exception('Unable to update the application after letter draft persistence.');
				}

				$activity_title = 'approve' === $action
					? $template_label . ' draft approved'
					: ('review' === $action
						? $template_label . ' draft reviewed'
						: ('reset' === $action ? $template_label . ' draft reset' : $template_label . ' draft saved'));
				$activity_detail = 'approve' === $action
					? 'The stored working draft is approved for internal release checks.'
					: ('review' === $action
						? 'The stored working draft was reviewed and is ready for final approval or workbook generation.'
						: ('reset' === $action
							? 'The stored working draft was reset to the current default review copy.'
							: 'The stored working draft was updated for this case.'));
				$this->create_required_activity(
					$application_id,
					$user,
					'letter',
					$activity_title,
					$activity_detail,
					'Unable to record the letter draft activity.'
				);

				$saved_draft = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT * FROM {$this->letter_drafts_table} WHERE id = %s LIMIT 1",
						$draft_id
					),
					ARRAY_A
				);
				if (!$saved_draft) {
					$saved_draft = array_merge(
						array(
							'id' => $draft_id,
							'applicationId' => $application_id,
							'templateId' => $template_id,
							'createdAt' => $existing_draft['createdAt'] ?? $now,
						),
						$draft_data
					);
				}

				$committed_application = $this->get_authorized_application_base($application_id, $user, true);
				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit letter draft persistence.');
				}
			} catch (Throwable $error) {
				try {
					$wpdb->query('ROLLBACK');
				} catch (Throwable $rollback_error) {
					error_log('MC Admissions letter-draft rollback failed: ' . $rollback_error->getMessage());
				}
				throw $error;
			}

			try {
				$refreshed = $this->get_detailed_application_record($application_id);
				$case = $this->to_admission_case($refreshed);
				foreach ($case['letterDrafts'] as $draft) {
					if ((string) $draft['templateId'] === $template_id) {
						return array('application' => $case, 'draft' => $draft);
					}
				}
			} catch (Throwable $reload_error) {
				error_log(
					'MC Admissions could not reload letter draft ' . $saved_draft['id']
					. ' after it committed for application ' . $application_id . ': '
					. $reload_error->getMessage()
				);
			}

			// The write and audit are already committed. Return a complete local snapshot
			// instead of a retryable error that could overwrite a newer draft on retry.
			$application['lastUpdatedByName'] = $user['name'];
			$application['updatedAt'] = $committed_application['updatedAt'];
			$application['letterDrafts'] = array_values(
				array_filter(
					(array) $application['letterDrafts'],
					function ($draft) use ($template_id) {
						return (string) $draft['templateId'] !== $template_id;
					}
				)
			);
			$application['letterDrafts'][] = $saved_draft;
			$fallback_case = $this->to_admission_case($application, false);

			return array(
				'application' => $fallback_case,
				'draft' => $this->map_letter_draft($saved_draft),
			);
		}

		private function reserve_offer_placement_for_generated_letter($application, $letter_id, $user) {
			global $wpdb;

			if (!empty($application['isTestData'])) {
				return false;
			}
			$programme_code = $this->normalize_programme_code($application['programmeCode'] ?? '', true);
			if (!$this->is_bachelor_programme($programme_code)) {
				return false;
			}
			if (!$this->table_exists($this->offer_reservations_table)) {
				// Reservation rows are retained only as a best-effort audit trail for
				// older installations. Their absence must never block an Offer Letter.
				return false;
			}

			$application_id = (string) $application['id'];
			$semester = $this->normalize_semester_code($application['semester'] ?? '', true);
			$year = (int) $this->normalize_intake_year($application['year'] ?? '', true);
			$reservation = $this->get_offer_placement_reservation($application_id, true);

			if ($reservation && 'active' === $reservation['status']) {
				// Reissuing updates the audit snapshot but never enforces or mutates a
				// per-semester capacity. Annual availability is derived from accepted
				// applications and remains informational.
				$updated = $wpdb->update(
					$this->offer_reservations_table,
					array(
						'programmeCode' => $programme_code,
						'semester' => $semester,
						'intakeYear' => $year,
						'generatedLetterId' => $letter_id,
						'updatedAt' => $this->current_notification_event_mysql_datetime(),
					),
					array('applicationId' => $application_id),
					array('%s', '%s', '%d', '%s', '%s'),
					array('%s')
				);
				if (false === $updated) {
					throw new Exception('Unable to update the active offer reservation audit.');
				}

				return false;
			}

			$now = $this->current_notification_event_mysql_datetime();
			$data = array(
				'programmeCode' => $programme_code,
				'semester' => $semester,
				'intakeYear' => $year,
				'status' => 'active',
				'generatedLetterId' => $letter_id,
				'reservedAt' => $now,
				'reservedByName' => $user['name'],
				'releasedAt' => null,
				'releasedByName' => null,
				'cancellationReason' => null,
				'updatedAt' => $now,
			);
			if ($reservation) {
				$reservation_written = $wpdb->update(
					$this->offer_reservations_table,
					$data,
					array('applicationId' => $application_id)
				);
			} else {
				$reservation_written = $wpdb->insert(
					$this->offer_reservations_table,
					array_merge(array('applicationId' => $application_id), $data)
				);
			}
			if (false === $reservation_written || (!$reservation && 0 === $reservation_written)) {
				throw new Exception('Unable to save the offer reservation audit.');
			}

			return true;
		}

		private function release_offer_reservation_audit_for_rejection($application_id, $reason, $user) {
			global $wpdb;

			if (!$this->table_exists($this->offer_reservations_table)) {
				return false;
			}

			$reservation = $this->get_offer_placement_reservation($application_id, true);
			if (!$reservation || 'active' !== (string) $reservation['status']) {
				return false;
			}

			$now = $this->current_notification_event_mysql_datetime();
			$written = $wpdb->update(
				$this->offer_reservations_table,
				array(
					'status' => 'released',
					'releasedAt' => $now,
					'releasedByName' => $user['name'],
					'cancellationReason' => 'Application rejected: ' . $reason,
					'updatedAt' => $now,
				),
				array('applicationId' => $application_id)
			);
			if (false === $written || 0 === $written) {
				throw new Exception('Unable to release the offer reservation audit after rejection.');
			}

			return true;
		}

		private function cancel_offer_placement_reservation($application_id, $expected_updated_at, $reason, $user) {
			global $wpdb;

			$application_id = sanitize_text_field((string) $application_id);
			$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);
			$this->get_authorized_application_base($application_id, $user);
			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start offer cancellation.');
			}

			try {
				$locked_application = $this->get_authorized_application_base($application_id, $user, true);
				if ((string) $locked_application['updatedAt'] !== (string) $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				$application_snapshot = $this->get_detailed_application_record($application_id);

				$reservation = $this->get_offer_placement_reservation($application_id, true);
				if (!$reservation || 'active' !== $reservation['status']) {
					throw new Exception('This application has no active offer reservation to cancel.');
				}

				$now = $this->current_notification_event_mysql_datetime();
				$reservation_written = $wpdb->update(
					$this->offer_reservations_table,
					array(
						'status' => 'released',
						'releasedAt' => $now,
						'releasedByName' => $user['name'],
						'cancellationReason' => $reason,
						'updatedAt' => $now,
					),
					array('applicationId' => $application_id)
				);
				if (false === $reservation_written || 0 === $reservation_written) {
					throw new Exception('Unable to record the offer cancellation.');
				}

				$application_written = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$this->applications_table}
						 SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3)
						 WHERE id = %s AND updatedAt = %s",
						$user['name'],
						$application_id,
						$expected_version
					)
				);
				if (0 === $application_written) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				if (false === $application_written) {
					throw new Exception('Unable to update the application after offer cancellation.');
				}

				$this->create_required_activity(
					$application_id,
					$user,
					'letter',
					'Offer letter cancelled',
					$reason . ' The offer reservation audit record was cancelled.',
					'Unable to record the offer cancellation activity.'
				);
				$committed_application = $this->get_authorized_application_base($application_id, $user, true);
				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit offer cancellation.');
				}
			} catch (Throwable $error) {
				try {
					$wpdb->query('ROLLBACK');
				} catch (Throwable $rollback_error) {
					error_log('MC Admissions offer-cancellation rollback failed: ' . $rollback_error->getMessage());
				}
				throw $error;
			}

			try {
				return $this->to_admission_case($this->get_detailed_application_record($application_id));
			} catch (Throwable $reload_error) {
				error_log(
					'MC Admissions could not reload the committed offer cancellation for application '
					. $application_id . ': ' . $reload_error->getMessage()
				);
			}

			// The cancellation audit already committed. Return the pre-commit rich case
			// with its authoritative reservation change applied so a read
			// outage cannot invite a duplicate cancellation retry.
			$application_snapshot['lastUpdatedByName'] = $user['name'];
			$application_snapshot['updatedAt'] = $committed_application['updatedAt'];
			$application_snapshot['offerPlacementReservation'] = array_merge(
				(array) $reservation,
				array(
					'status' => 'released',
					'releasedAt' => $this->mysql_datetime_to_iso($now),
					'releasedByName' => $user['name'],
					'cancellationReason' => $reason,
				)
			);
			return $this->to_admission_case($application_snapshot, false);
		}

		private function persist_generated_admission_letter($application_id, $generated, $user, $expected_updated_at) {
			global $wpdb;

			$application_id = sanitize_text_field((string) $application_id);
			$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);
			$authorized_application = $this->get_authorized_application_base($application_id, $user);
			$template_id = isset($generated['templateId']) ? sanitize_key((string) $generated['templateId']) : '';
			$template_labels = $this->generated_admission_letter_template_labels();
			if (!isset($template_labels[$template_id])) {
				throw new Exception('A valid generated letter template is required.');
			}
			if (!$this->can_generate_admission_letter($user, $template_id, $authorized_application)) {
				throw new Exception('You do not have permission to generate this letter.');
			}

			$content_base64 = isset($generated['contentBase64']) ? (string) $generated['contentBase64'] : '';
			$content = base64_decode($content_base64, true);
			if (false === $content || strlen($content) < 5 || '%PDF-' !== substr($content, 0, 5)) {
				throw new Exception('Generated letter PDF is invalid.');
			}
			if (strlen($content) > 15 * 1024 * 1024) {
				throw new Exception('Generated letter PDF exceeds the 15 MB limit.');
			}

			$template_label = $template_labels[$template_id];
			$template_version = isset($generated['templateVersion'])
				? sanitize_text_field((string) $generated['templateVersion'])
				: '';
			$file_name = isset($generated['fileName']) ? sanitize_file_name((string) $generated['fileName']) : '';
			if ('' === $template_version || '' === $file_name || 'pdf' !== strtolower((string) ($generated['outputFormat'] ?? ''))) {
				throw new Exception('Generated letter metadata is incomplete.');
			}
			$input_snapshot = wp_json_encode(isset($generated['inputSnapshot']) ? $generated['inputSnapshot'] : array());
			if (false === $input_snapshot) {
				throw new Exception('Generated letter input snapshot is invalid.');
			}

			$letter_id = wp_generate_uuid4();
			$committed_application = null;
			$acceptance_workflow_note = $this->workflow_note_for_status('acceptance-issued');
			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start generated letter persistence.');
			}

			try {
				$locked_application = $this->get_authorized_application_base($application_id, $user, true);
				if ((string) $locked_application['updatedAt'] !== (string) $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				$application = $this->get_detailed_application_record($application_id);
				$this->assert_admission_letter_generation_available($application, $template_id);
				$is_foundation_advancement = $this->is_foundation_advancement_programme(
					isset($application['programmeCode']) ? (string) $application['programmeCode'] : ''
				);
				$is_first_foundation_advancement_acceptance_issuance =
					$is_foundation_advancement
					&& 'acceptance-letter' === $template_id
					&& !$this->generated_admission_letter_exists($application_id, 'acceptance-letter');
				if ($is_first_foundation_advancement_acceptance_issuance) {
					$acceptance_workflow_note = $this->foundation_advancement_acceptance_issued_note();
				}
				$offer_reservation_audit_created = false;
				if ('offer-letter' === $template_id) {
					$offer_reservation_audit_created = $this->reserve_offer_placement_for_generated_letter(
						$application,
						$letter_id,
						$user
					);
				}

				$letter_written = $wpdb->insert(
					'mc_generated_letters',
					array(
						'id' => $letter_id,
						'applicationId' => $application_id,
						'templateId' => $template_id,
						'templateLabel' => $template_label,
						'templateVersion' => $template_version,
						'stageKeySnapshot' => (string) $application['status'],
						'fileName' => $file_name,
						'outputFormat' => 'pdf',
						'renderedHtml' => $content_base64,
						'inputSnapshot' => $input_snapshot,
						'generatedByName' => $user['name'],
					),
					array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
				);
				if (false === $letter_written || 0 === $letter_written) {
					throw new Exception('Unable to save the generated letter.');
				}

				$acceptance_stage_advanced = false;
				if ('acceptance-letter' === $template_id) {
					if ($is_first_foundation_advancement_acceptance_issuance) {
						$acceptance_stage_result = $wpdb->query(
							$wpdb->prepare(
								"UPDATE {$this->applications_table}
								 SET status = 'acceptance-issued', workflowNote = %s, lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3)
								 WHERE id = %s AND status IN ('offer-issued', 'prepayment-pending', 'Offer letter issued', 'Payment pending', 'acceptance-issued', 'Acceptance confirmed')",
								$acceptance_workflow_note,
								$user['name'],
								$application_id
							)
						);
					} else {
						$acceptance_stage_result = $wpdb->query(
							$wpdb->prepare(
								"UPDATE {$this->applications_table}
								 SET status = 'acceptance-issued', workflowNote = %s, lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3)
								 WHERE id = %s AND status IN ('offer-issued', 'prepayment-pending', 'Offer letter issued', 'Payment pending')",
								$acceptance_workflow_note,
								$user['name'],
								$application_id
							)
						);
					}
					if (false === $acceptance_stage_result) {
						throw new Exception('Unable to update the workflow after Acceptance Letter generation.');
					}
					$acceptance_stage_advanced = 0 < (int) $acceptance_stage_result;
				}

				$application_written = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$this->applications_table} SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3) WHERE id = %s",
						$user['name'],
						$application_id
					)
				);
				if (false === $application_written) {
					throw new Exception('Unable to update the application after generated letter persistence.');
				}

				$this->create_required_activity(
					$application_id,
					$user,
					'letter',
					$template_label . ' generated',
					$file_name . ' created from template version ' . $template_version . '.',
					'Unable to record the generated letter activity.'
				);
				if ($offer_reservation_audit_created) {
					$this->create_required_activity(
						$application_id,
						$user,
						'letter',
						'Bachelor offer issuance recorded',
						'The Offer Letter audit was recorded for ' . $this->intake_display_label($application['semester'], $application['year']) . '. No capacity restriction was applied.',
						'Unable to record the offer issuance audit activity.'
					);
				}
				if ($acceptance_stage_advanced) {
					$this->create_required_activity(
						$application_id,
						$user,
						'workflow',
						$is_foundation_advancement
							? 'Foundation advancement acceptance letter issued'
							: 'Stage moved to Acceptance issued',
						$is_foundation_advancement
							? 'The directly accepted Foundation advancement case completed Acceptance Letter issuance and the standard migration handoff notification was triggered.'
							: $this->workflow_note_for_status('acceptance-issued'),
						'Unable to record the acceptance workflow activity.'
					);
				}
				// Capture the committed application revision while its row is still
				// locked. This remains authoritative even if every post-commit reload
				// fails, avoiding a successful response with a stale CAS token.
				$committed_application = $this->get_authorized_application_base($application_id, $user, true);

				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit generated letter persistence.');
				}
			} catch (Exception $error) {
				$wpdb->query('ROLLBACK');
				throw $error;
			}

			$this->run_workflow_notification_delivery(
				$application,
				'generated-letter email and audit',
				function () use ($application, $user, $template_id, $template_label, $file_name, $content_base64) {
					return $this->send_generated_admission_letter_email(
						$application,
						$user,
						$template_id,
						$template_label,
						$file_name,
						$content_base64
					);
				}
			);
			$post_commit_application = $application;
			if ($committed_application) {
				$post_commit_application['status'] = (string) $committed_application['status'];
				$post_commit_application['updatedAt'] = (string) $committed_application['updatedAt'];
				$post_commit_application['lastUpdatedByName'] = $user['name'];
			}
			if ($acceptance_stage_advanced) {
				$post_commit_application['status'] = 'acceptance-issued';
				$post_commit_application['workflowNote'] = $acceptance_workflow_note;
				$role_payload = $this->workflow_role_notification_payload(
					$post_commit_application,
					$user,
					'acceptance-issued',
					$post_commit_application['workflowNote']
				);
				if ($role_payload) {
					$this->run_workflow_notification_delivery(
						$post_commit_application,
						'acceptance generated internal role handoff',
						function () use ($post_commit_application, $user, $role_payload) {
							return $this->send_application_role_notification($post_commit_application, $user, $role_payload);
						}
					);
				}
			}

			$refreshed = null;
			$saved_letter = null;
			try {
				$refreshed = $this->get_detailed_application_record($application_id);
				foreach ((array) $refreshed['generatedLetters'] as $letter) {
					if ((string) $letter['id'] === $letter_id) {
						$saved_letter = $letter;
						break;
					}
				}
			} catch (Throwable $reload_error) {
				error_log(
					'MC Admissions could not reload generated letter ' . $letter_id
					. ' after it committed for application ' . $application_id . ': '
					. $reload_error->getMessage()
				);
				try {
					$fresh_base = $this->get_authorized_application_base($application_id, $user);
					$post_commit_application['status'] = (string) $fresh_base['status'];
					$post_commit_application['updatedAt'] = (string) $fresh_base['updatedAt'];
				} catch (Throwable $base_reload_error) {
					error_log(
						'MC Admissions could not reload the generated-letter application version for '
						. $application_id . ': ' . $base_reload_error->getMessage()
					);
				}
			}

			if (!$refreshed || !$saved_letter) {
				// Persistence already committed. Return the submitted canonical metadata
				// instead of throwing a retryable error that could duplicate the PDF/email.
				$fallback_letter = array(
					'id' => $letter_id,
					'applicationId' => $application_id,
					'templateId' => $template_id,
					'templateLabel' => $template_label,
					'templateVersion' => $template_version,
					'stageKeySnapshot' => (string) $application['status'],
					'fileName' => $file_name,
					'outputFormat' => 'pdf',
					'generatedByName' => $user['name'],
					'createdAt' => current_time('mysql', true),
				);
				if ($refreshed) {
					$post_commit_application = $refreshed;
				}
				$post_commit_application['lastUpdatedByName'] = $user['name'];
				if (empty($post_commit_application['updatedAt'])) {
					$post_commit_application['updatedAt'] = current_time('mysql', true);
				}
				$post_commit_application['generatedLetters'][] = $fallback_letter;
				if (
					'offer-letter' === $template_id
					&& empty($application['isTestData'])
					&& $this->is_bachelor_programme($application['programmeCode'] ?? '')
					&& (
						$offer_reservation_audit_created
						|| 'active' === (string) ($application['offerPlacementReservation']['status'] ?? '')
					)
				) {
					$existing_reservation = isset($application['offerPlacementReservation'])
						? (array) $application['offerPlacementReservation']
						: array();
					$post_commit_application['offerPlacementReservation'] = array_merge(
						$existing_reservation,
						array(
							'status' => 'active',
							'programmeCode' => (string) $application['programmeCode'],
							'semester' => $this->normalize_semester_code($application['semester'] ?? ''),
							'intakeYear' => (int) $this->normalize_intake_year($application['year'] ?? ''),
							'generatedLetterId' => $letter_id,
							'reservedAt' => !empty($existing_reservation['reservedAt'])
								? $existing_reservation['reservedAt']
								: gmdate('c'),
							'reservedByName' => !empty($existing_reservation['reservedByName'])
								? $existing_reservation['reservedByName']
								: $user['name'],
							'releasedAt' => null,
							'releasedByName' => null,
							'cancellationReason' => null,
						)
					);
				}

				return array(
					'application' => $this->to_admission_case($post_commit_application),
					'letter' => $this->map_generated_letter($fallback_letter),
				);
			}

			return array(
				'application' => $this->to_admission_case($refreshed),
				'letter' => $this->map_generated_letter($saved_letter),
			);
		}

		private function send_generated_admission_letter_email($application, $user, $template_id, $template_label, $file_name, $content_base64) {
			global $wpdb;
			$application = $this->application_with_authoritative_agency_identity($application);

			$application_id = (string) $application['id'];
			$reference = !empty($application['referenceCode']) ? (string) $application['referenceCode'] : $application_id;
			$full_name = !empty($application['fullName']) ? (string) $application['fullName'] : 'Applicant';
			$subject = $template_label . ' for ' . $full_name . ' (' . $reference . ')';
			$message = 'An official ' . strtolower($template_label) . " has been generated for {$full_name}.\nApplication reference: {$reference}.\nThe generated document is attached.";
			$student_email = sanitize_email(isset($application['email']) ? (string) $application['email'] : '');
			$agency_owner_found = !empty($application['ownerFound']);
			$agency_email = sanitize_email(
				$agency_owner_found && !empty($application['consultantEmail'])
					? (string) $application['consultantEmail']
					: ($agency_owner_found && !empty($application['wordpressEmail']) ? (string) $application['wordpressEmail'] : '')
			);
			$agency_email_is_student = is_email($student_email)
				&& is_email($agency_email)
				&& strtolower($student_email) === strtolower($agency_email);
			$to = array();
			if (is_email($agency_email) && !$agency_email_is_student) {
				$to[] = array('email' => $agency_email, 'name' => $application['consultantName'] ?? $application['agencyName'] ?? null);
			}
			$internal_copy_recipients = $this->generated_admission_letter_internal_copy_recipients($template_id);
			foreach ($internal_copy_recipients as $internal_recipient) {
				$to[] = $internal_recipient;
			}
			$recipient_label = !empty($internal_copy_recipients)
				? 'Originating agency or consultant and required internal document copies'
				: 'Originating agency or consultant';
			$payload = array(
				'to' => $to,
				'roles' => array(),
				'recipientLabel' => $recipient_label,
			);
			$sent = array();
			$failed = array();
			$error_message = null;
			$error_messages = array();
			$attachments = array();
			$delivery_skipped = false;

			if (empty($application['isTestData'])) {
				try {
					$recipients = array_values(
						array_filter(
							$this->resolve_email_recipients($payload),
							function ($recipient) use ($student_email) {
								$recipient_email = sanitize_email(isset($recipient['email']) ? (string) $recipient['email'] : '');
								return !is_email($student_email)
									|| !is_email($recipient_email)
									|| strtolower($student_email) !== strtolower($recipient_email);
							}
						)
					);
					if (!$agency_owner_found) {
						$error_messages[] = !empty($internal_copy_recipients)
							? 'The owning WordPress agency account could not be resolved; only the required internal copies were attempted.'
							: 'The owning WordPress agency account could not be resolved; no generated-letter email was attempted.';
					} elseif ($agency_email_is_student) {
						$error_messages[] = 'The agency email matches the student email, so the agency delivery was skipped.';
					} elseif (!is_email($agency_email)) {
						$error_messages[] = !empty($internal_copy_recipients)
							? 'No valid originating agency email is recorded; only the required internal copies were attempted.'
							: 'No valid originating agency email is recorded; no generated-letter email was attempted.';
					}
					if (empty($recipients)) {
						$delivery_skipped = true;
						if (empty($error_messages)) {
							$error_messages[] = 'No valid generated-letter email recipient is recorded.';
						}
					} elseif (!$delivery_skipped) {
						$attachments = $this->create_email_attachments(array(array('fileName' => $file_name, 'contentBase64' => $content_base64)));
						$headers = array('Content-Type: text/html; charset=UTF-8');
						if (!empty($user['email']) && is_email($user['email'])) {
							$headers[] = sprintf('Reply-To: %s <%s>', $this->sanitize_mail_header_name($user['name']), $user['email']);
						}
						$html_message = $this->build_email_message($message, array('referenceCode' => $reference, 'fullName' => $full_name));
						/*
						 * Each official document is delivered separately. This gives the
						 * agency and internal recipients Bcc-equivalent privacy while
						 * preserving exact per-recipient success/failure audit results.
						 */
						foreach ($recipients as $recipient) {
							try {
								$delivered = wp_mail(array($recipient['email']), $subject, $html_message, $headers, $attachments);
							} catch (Throwable $mail_error) {
								$delivered = false;
								$error_messages[] = $mail_error->getMessage();
							}
							if ($delivered) {
								$sent[] = $recipient;
							} else {
								$failed[] = $recipient;
							}
						}
						if (!empty($failed)) {
							$error_messages[] = 'WordPress did not accept one or more generated-letter messages.';
						}
					}
				} catch (Throwable $error) {
					$error_messages[] = $error->getMessage();
				} finally {
					$this->delete_temp_files($attachments);
				}
			} else {
				$delivery_skipped = true;
				$error_messages[] = 'Test-data application; email delivery disabled.';
			}
			$error_message = !empty($error_messages)
				? implode(' ', array_values(array_unique($error_messages)))
				: null;

			$this->record_application_activity_alert(
				$application_id,
				$user,
				array(
					'subject' => $subject,
					'message' => $message,
					'recipientLabel' => $recipient_label,
					'deliverySkipped' => $delivery_skipped,
				),
				$sent,
				$failed,
				$error_message
			);

			return array(
				'ok' => !empty($sent) && empty($failed) && null === $error_message,
				'skipped' => $delivery_skipped,
				'sent' => $sent,
				'failed' => $failed,
				'error' => $error_message,
			);
		}

		private function get_detailed_application_record($application_id) {
			global $wpdb;

			$application = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->applications_table} WHERE id = %s LIMIT 1",
					$application_id
				),
				ARRAY_A
			);

			if (!$application) {
				throw new Exception('Application not found.');
			}

			$documents = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$this->documents_table} WHERE applicationId = %s ORDER BY createdAt ASC",
					$application_id
				),
				ARRAY_A
			);

			$activities = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$this->activities_table} WHERE applicationId = %s ORDER BY createdAt DESC LIMIT 24",
					$application_id
				),
				ARRAY_A
			);

			$communications = array();
			if ($this->table_exists($this->communications_table)) {
				$communications = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$this->communications_table}
						 WHERE applicationId = %s
						   AND (
						     subject IS NULL
						     OR NOT (
						       (direction = 'internal' AND channel = 'portal' AND (subject LIKE %s OR subject LIKE %s))
						       OR
						       (direction = 'outbound' AND channel = 'email'
						         AND (subject LIKE %s OR subject LIKE %s)
						         AND LOCATE(%s, detail) > 0
						         AND (LOCATE(%s, detail) > 0 OR LOCATE(%s, detail) > 0))
						     )
						   )
						 ORDER BY createdAt DESC, id DESC LIMIT 24",
						$application_id,
						$wpdb->esc_like(self::ASSESSMENT_MESSAGE_PENDING_SUBJECT_PREFIX) . '%',
						$wpdb->esc_like(self::ASSESSMENT_MESSAGE_REJECTED_SUBJECT_PREFIX) . '%',
						$wpdb->esc_like(self::ASSESSMENT_MESSAGE_PENDING_LEGACY_SUBJECT_PREFIX) . '%',
						$wpdb->esc_like(self::ASSESSMENT_MESSAGE_REJECTED_LEGACY_SUBJECT_PREFIX) . '%',
						"\nRecipient: ",
						"\nApplication: ",
						"\nEmail delivery: "
					),
					ARRAY_A
				);
			}

			$letter_drafts = array();
			if ($this->table_exists($this->letter_drafts_table)) {
				$letter_drafts = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$this->letter_drafts_table} WHERE applicationId = %s ORDER BY updatedAt DESC",
						$application_id
					),
					ARRAY_A
				);
			}

			$commissions = array();
			if ($this->table_exists($this->commission_records_table)) {
				$commissions = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$this->commission_records_table} WHERE applicationId = %s ORDER BY updatedAt DESC, createdAt DESC, id DESC LIMIT 12",
						$application_id
					),
					ARRAY_A
				);
			}

			$refunds = array();
			if ($this->table_exists($this->refund_records_table)) {
				$refunds = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$this->refund_records_table} WHERE applicationId = %s ORDER BY updatedAt DESC, createdAt DESC, id DESC LIMIT 12",
						$application_id
					),
					ARRAY_A
				);
			}

			$generated_letters = array();
			$letters_table = 'mc_generated_letters';
			$has_letters = $this->table_exists($letters_table);
			if ($has_letters) {
				$generated_letters = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT id, applicationId, templateId, templateLabel, templateVersion, stageKeySnapshot, fileName, outputFormat, generatedByName, createdAt FROM ' . $letters_table . ' WHERE applicationId = %s ORDER BY createdAt DESC LIMIT 24',
						$application_id
					),
					ARRAY_A
				);
			}

			// Case-detail sub-panels (payments / migration / immigration). These
			// reuse the same queries as the dedicated REST endpoints so the web
			// case detail renders them from this single fetch (it can't reach the
			// DB directly to load them itself).
			$payments = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, amount, currency, reference, swiftReference, confirmedDate, recordedByName, note, createdAt FROM {$this->payments_table} WHERE applicationId = %s ORDER BY createdAt DESC LIMIT 24",
					$application_id
				),
				ARRAY_A
			);
			$migration_case = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->migration_cases_table} WHERE applicationId = %s LIMIT 1",
					$application_id
				),
				ARRAY_A
			);
			$immigration_case = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->immigration_cases_table} WHERE applicationId = %s LIMIT 1",
					$application_id
				),
				ARRAY_A
			);

			$application['documents'] = is_array($documents) ? $documents : array();
			$application['activities'] = is_array($activities) ? $activities : array();
			$application['communications'] = is_array($communications) ? $communications : array();
			$application['generatedLetters'] = is_array($generated_letters) ? $generated_letters : array();
			$application['letterDrafts'] = is_array($letter_drafts) ? $letter_drafts : array();
			$application['commissionRecords'] = is_array($commissions) ? $commissions : array();
			$application['refundRecords'] = is_array($refunds) ? $refunds : array();
			$latest_commission = !empty($application['commissionRecords'][0]) ? $application['commissionRecords'][0] : null;
			$latest_refund = !empty($application['refundRecords'][0]) ? $application['refundRecords'][0] : null;
			$application['commissionStatus'] = $latest_commission && isset($latest_commission['status'])
				? (string) $latest_commission['status']
				: 'not-applicable';
			$application['commissionAmount'] = $latest_commission && isset($latest_commission['amount'])
				? $latest_commission['amount']
				: null;
			$application['commissionCurrency'] = $latest_commission && !empty($latest_commission['currency'])
				? (string) $latest_commission['currency']
				: 'EUR';
			$application['refundStatus'] = $latest_refund && isset($latest_refund['status'])
				? (string) $latest_refund['status']
				: 'none';
			$application['refundAmount'] = $latest_refund && isset($latest_refund['amount'])
				? $latest_refund['amount']
				: null;
			$application['refundCurrency'] = $latest_refund && !empty($latest_refund['currency'])
				? (string) $latest_refund['currency']
				: 'EUR';
			$application['paymentTransactions'] = is_array($payments) ? $payments : array();
			$application['migrationCase'] = $migration_case ? $migration_case : null;
			$application['immigrationCase'] = $immigration_case ? $immigration_case : null;
			$application['bankTransactionConfirmationReady'] = $this->bank_transaction_confirmation_ready($application['documents']);
			$application['intakeCapacity'] = $this->application_intake_capacity_snapshot($application);
			$application['offerPlacementReservation'] = $this->get_offer_placement_reservation($application_id);

			return $application;
		}

		private function map_document($document) {
			return array(
				'id' => $document['id'],
				'type' => $document['type'],
				'label' => $document['label'],
				'isReady' => !empty($document['isReady']),
				'assessmentStatus' => isset($document['assessmentStatus']) ? (string) $document['assessmentStatus'] : 'pending',
				'assessmentRemark' => !empty($document['assessmentRemark']) ? (string) $document['assessmentRemark'] : null,
				'assessedAt' => $this->mysql_datetime_to_iso(isset($document['assessedAt']) ? $document['assessedAt'] : null),
				'assessedByName' => !empty($document['assessedByName']) ? (string) $document['assessedByName'] : null,
				'uploadedUrl' => !empty($document['uploadedUrl']) ? $document['uploadedUrl'] : null,
				'originalName' => !empty($document['originalName']) ? $document['originalName'] : null,
				'mimeType' => !empty($document['mimeType']) ? $document['mimeType'] : null,
				'fileSizeBytes' => isset($document['fileSizeBytes']) ? (int) $document['fileSizeBytes'] : null,
				'uploadedAt' => !empty($document['uploadedAt']) ? $document['uploadedAt'] : null,
				'uploadedByName' => !empty($document['uploadedByName']) ? $document['uploadedByName'] : null,
			);
		}

		private function map_generated_letter($letter) {
			$application_id = (string) $letter['applicationId'];
			$letter_id = (string) $letter['id'];

			return array(
				'id' => $letter_id,
				'templateId' => (string) $letter['templateId'],
				'templateLabel' => (string) $letter['templateLabel'],
				'templateVersion' => (string) $letter['templateVersion'],
				'stageKey' => $this->canonical_status_key((string) $letter['stageKeySnapshot']),
				'fileName' => (string) $letter['fileName'],
				'outputFormat' => 'pdf' === strtolower((string) $letter['outputFormat']) ? 'pdf' : 'html',
				'outputUrl' => '/api/admissions/' . rawurlencode($application_id) . '/letters/' . rawurlencode($letter_id) . '/file',
				'generatedAt' => $this->mysql_datetime_to_iso($letter['createdAt']),
				'generatedByName' => (string) $letter['generatedByName'],
			);
		}

		private function map_communication($communication) {
			return array(
				'id' => (string) $communication['id'],
				'direction' => $this->normalize_select_value($communication['direction'], array('outbound', 'inbound', 'internal'), 'outbound'),
				'channel' => $this->normalize_select_value($communication['channel'], array('email', 'phone', 'whatsapp', 'meeting', 'portal'), 'email'),
				'subject' => !empty($communication['subject']) ? (string) $communication['subject'] : null,
				'detail' => isset($communication['detail']) ? (string) $communication['detail'] : '',
				'actorName' => isset($communication['actorName']) ? (string) $communication['actorName'] : '',
				'createdAt' => $this->mysql_datetime_to_iso($communication['createdAt']),
			);
		}

		private function map_letter_draft($draft) {
			return array(
				'id' => (string) $draft['id'],
				'templateId' => (string) $draft['templateId'],
				'templateLabel' => (string) $draft['templateLabel'],
				'body' => isset($draft['body']) ? (string) $draft['body'] : '',
				'status' => $this->normalize_select_value($draft['status'], array('draft', 'reviewed', 'approved'), 'draft'),
				'isPersisted' => true,
				'updatedAt' => $this->mysql_datetime_to_iso($draft['updatedAt']),
				'lastEditedByName' => !empty($draft['lastEditedByName']) ? (string) $draft['lastEditedByName'] : null,
				'reviewedByName' => !empty($draft['reviewedByName']) ? (string) $draft['reviewedByName'] : null,
				'reviewedAt' => $this->mysql_datetime_to_iso(isset($draft['reviewedAt']) ? $draft['reviewedAt'] : null),
				'approvedByName' => !empty($draft['approvedByName']) ? (string) $draft['approvedByName'] : null,
				'approvedAt' => $this->mysql_datetime_to_iso(isset($draft['approvedAt']) ? $draft['approvedAt'] : null),
			);
		}

		private function map_commission_record($record) {
			return array(
				'id' => (string) $record['id'],
				'status' => $this->normalize_select_value($record['status'], $this->commission_statuses, 'not-applicable'),
				'baseAmount' => !empty($record['baseAmount']) ? (string) $record['baseAmount'] : null,
				'amount' => !empty($record['amount']) ? (string) $record['amount'] : null,
				'currency' => !empty($record['currency']) ? (string) $record['currency'] : 'EUR',
				'dueDate' => !empty($record['dueDate']) ? (string) $record['dueDate'] : null,
				'paidDate' => !empty($record['paidDate']) ? (string) $record['paidDate'] : null,
				'note' => !empty($record['note']) ? (string) $record['note'] : null,
				'createdAt' => $this->mysql_datetime_to_iso($record['createdAt']),
				'updatedAt' => $this->mysql_datetime_to_iso($record['updatedAt']),
			);
		}

		private function map_refund_record($record) {
			return array(
				'id' => (string) $record['id'],
				'status' => $this->normalize_select_value($record['status'], $this->refund_statuses, 'none'),
				'requestedDate' => !empty($record['requestedDate']) ? (string) $record['requestedDate'] : null,
				'amount' => !empty($record['amount']) ? (string) $record['amount'] : null,
				'currency' => !empty($record['currency']) ? (string) $record['currency'] : 'EUR',
				'paidDate' => !empty($record['paidDate']) ? (string) $record['paidDate'] : null,
				'paymentReference' => !empty($record['paymentReference']) ? (string) $record['paymentReference'] : null,
				'reason' => !empty($record['reason']) ? (string) $record['reason'] : null,
				'note' => !empty($record['note']) ? (string) $record['note'] : null,
				'createdAt' => $this->mysql_datetime_to_iso($record['createdAt']),
				'updatedAt' => $this->mysql_datetime_to_iso($record['updatedAt']),
			);
		}

		private function map_payment_transaction($payment) {
			return array(
				'id' => (string) $payment['id'],
				'amount' => (string) $payment['amount'],
				'currency' => (string) $payment['currency'],
				'reference' => !empty($payment['reference']) ? (string) $payment['reference'] : null,
				'swiftReference' => !empty($payment['swiftReference']) ? (string) $payment['swiftReference'] : null,
				'confirmedDate' => !empty($payment['confirmedDate']) ? (string) $payment['confirmedDate'] : null,
				'recordedByName' => (string) $payment['recordedByName'],
				'note' => !empty($payment['note']) ? (string) $payment['note'] : null,
				'createdAt' => $this->mysql_datetime_to_iso($payment['createdAt']),
			);
		}

		private function map_migration_case($migration_case) {
			if (!$migration_case) {
				return null;
			}

			return array(
				'id' => (string) $migration_case['id'],
				'packPreparedDate' => !empty($migration_case['packPreparedDate']) ? (string) $migration_case['packPreparedDate'] : null,
				'packSubmittedDate' => !empty($migration_case['packSubmittedDate']) ? (string) $migration_case['packSubmittedDate'] : null,
				'paymentReference' => !empty($migration_case['paymentReference']) ? (string) $migration_case['paymentReference'] : null,
				'paymentDate' => !empty($migration_case['paymentDate']) ? (string) $migration_case['paymentDate'] : null,
				'decisionDate' => !empty($migration_case['decisionDate']) ? (string) $migration_case['decisionDate'] : null,
				'entryPermitExpiryDate' => !empty($migration_case['entryPermitExpiryDate']) ? (string) $migration_case['entryPermitExpiryDate'] : null,
				'permitReference' => !empty($migration_case['permitReference']) ? (string) $migration_case['permitReference'] : null,
				'note' => !empty($migration_case['note']) ? (string) $migration_case['note'] : null,
				'recordedByName' => (string) $migration_case['recordedByName'],
				'updatedAt' => $this->mysql_datetime_to_iso($migration_case['updatedAt']),
			);
		}

		private function map_immigration_case($immigration_case) {
			if (!$immigration_case) {
				return null;
			}

			return array(
				'id' => (string) $immigration_case['id'],
				'arrivalDate' => !empty($immigration_case['arrivalDate']) ? (string) $immigration_case['arrivalDate'] : null,
				'medicalCertDate' => !empty($immigration_case['medicalCertDate']) ? (string) $immigration_case['medicalCertDate'] : null,
				'xRayDate' => !empty($immigration_case['xRayDate']) ? (string) $immigration_case['xRayDate'] : null,
				'appointmentDate' => !empty($immigration_case['appointmentDate']) ? (string) $immigration_case['appointmentDate'] : null,
				'paymentReference' => !empty($immigration_case['paymentReference']) ? (string) $immigration_case['paymentReference'] : null,
				'insurancePolicyNumber' => !empty($immigration_case['insurancePolicyNumber']) ? (string) $immigration_case['insurancePolicyNumber'] : null,
				'insuranceExpirationDate' => !empty($immigration_case['insuranceExpirationDate']) ? (string) $immigration_case['insuranceExpirationDate'] : null,
				'pinkCardDate' => !empty($immigration_case['pinkCardDate']) ? (string) $immigration_case['pinkCardDate'] : null,
				'enrollmentAgreementDate' => !empty($immigration_case['enrollmentAgreementDate']) ? (string) $immigration_case['enrollmentAgreementDate'] : null,
				'note' => !empty($immigration_case['note']) ? (string) $immigration_case['note'] : null,
				'recordedByName' => (string) $immigration_case['recordedByName'],
				'updatedAt' => $this->mysql_datetime_to_iso($immigration_case['updatedAt']),
			);
		}

		private function to_admission_case($application, $refresh_agency_identity = true) {
			if ($refresh_agency_identity) {
				$application = $this->application_with_authoritative_agency_identity($application);
			}
			$board = $this->to_board_application(
				array_merge(
					$application,
					array(
						'documentCount' => count($application['documents']),
						'readyDocumentCount' => count(
							array_filter(
								$application['documents'],
								function ($document) {
									return !empty($document['isReady']);
								}
							)
						),
					)
				),
				false
			);

			$documents = array_map(array($this, 'map_document'), $application['documents']);
			$letters = array_map(
				array($this, 'map_generated_letter'),
				isset($application['generatedLetters']) && is_array($application['generatedLetters'])
					? $application['generatedLetters']
					: array()
			);
			$activity = array_map(
				array($this, 'map_activity_entry'),
				$application['activities']
			);
			$case_communications = array_values(
				array_filter(
					isset($application['communications']) && is_array($application['communications'])
						? $application['communications']
						: array(),
					function ($communication) {
						return null === $this->assessment_message_kind_from_communication($communication);
					}
				)
			);
			$communications = array_map(
				array($this, 'map_communication'),
				$case_communications
			);
			$letter_drafts = array_map(
				array($this, 'map_letter_draft'),
				isset($application['letterDrafts']) && is_array($application['letterDrafts'])
					? $application['letterDrafts']
					: array()
			);
			$commissions = array_map(
				array($this, 'map_commission_record'),
				isset($application['commissionRecords']) && is_array($application['commissionRecords'])
					? $application['commissionRecords']
					: array()
			);
			$refunds = array_map(
				array($this, 'map_refund_record'),
				isset($application['refundRecords']) && is_array($application['refundRecords'])
					? $application['refundRecords']
					: array()
			);
			$payment_transactions = array_map(
				array($this, 'map_payment_transaction'),
				isset($application['paymentTransactions']) && is_array($application['paymentTransactions'])
					? $application['paymentTransactions']
					: array()
			);
			$migration_case = $this->map_migration_case(
				isset($application['migrationCase']) ? $application['migrationCase'] : null
			);
			$immigration_case = $this->map_immigration_case(
				isset($application['immigrationCase']) ? $application['immigrationCase'] : null
			);
			$latest_payment = !empty($application['paymentTransactions'][0])
				? $application['paymentTransactions'][0]
				: null;
			$effective_payment_status = $application['paymentStatus'];
			if ($latest_payment && !in_array($effective_payment_status, array('receipt-received', 'cleared'), true)) {
				$effective_payment_status = 'cleared';
			}
			$effective_payment_amount = !empty($application['paymentAmount'])
				? $application['paymentAmount']
				: ($latest_payment && !empty($latest_payment['amount']) ? $latest_payment['amount'] : null);
			$effective_payment_currency = !empty($application['paymentCurrency'])
				? $application['paymentCurrency']
				: ($latest_payment && !empty($latest_payment['currency']) ? $latest_payment['currency'] : 'EUR');
			$effective_payment_reference = !empty($application['paymentReference'])
				? $application['paymentReference']
				: ($latest_payment && !empty($latest_payment['reference'])
					? $latest_payment['reference']
					: ($latest_payment && !empty($latest_payment['swiftReference']) ? $latest_payment['swiftReference'] : null));
			$effective_payment_confirmed_date = !empty($application['paymentConfirmedDate'])
				? $application['paymentConfirmedDate']
				: ($latest_payment && !empty($latest_payment['confirmedDate']) ? $latest_payment['confirmedDate'] : null);

			return array_merge(
				$board,
				array(
					// The case UI needs the raw canonical workflow key. Never
					// replace this with the human-readable stage label.
					'stageKey' => isset($application['status'])
						? $this->canonical_status_key((string) $application['status'])
						: 'profile-preparation',
					'activeDocumentPack' => $this->active_document_pack_for_status(
						isset($application['status']) ? (string) $application['status'] : 'profile-preparation'
					),
					'fullName' => $application['fullName'],
					'wordpressUsername' => !empty($application['wordpressUsername']) ? $application['wordpressUsername'] : null,
					'wordpressEmail' => !empty($application['wordpressEmail']) ? $application['wordpressEmail'] : null,
					'passportNumber' => $application['passportNumber'],
					'email' => $application['email'],
					'phone' => $application['phone'],
					'birthday' => $application['birthday'],
					'address' => $application['address'],
					'city' => $application['city'],
					'postalCode' => $application['postalCode'],
					'country' => $application['country'],
					'gender' => $application['gender'],
					'semesterCode' => $application['semester'],
					'year' => $application['year'],
					'applicationRoute' => !empty($application['applicationRoute']) ? $application['applicationRoute'] : 'standard',
					'programmeCode' => $application['programmeCode'],
					'consultantName' => $application['consultantName'],
					'consultantEmail' => !empty($application['consultantEmail']) ? $application['consultantEmail'] : null,
					'consultantPhone' => !empty($application['consultantPhone']) ? $application['consultantPhone'] : null,
					'submissionDate' => !empty($application['submissionDate'])
						? $this->normalize_submission_date($application['submissionDate'])
						: null,
					'tuitionAcknowledged' => !empty($application['tuitionAcknowledged']),
					'offerTermsAcknowledged' => !empty($application['offerTermsAcknowledged']),
					'gdprAcknowledged' => !empty($application['gdprAcknowledged']),
					'reviewSummary' => !empty($application['reviewSummary']) ? $application['reviewSummary'] : null,
					'reviewerDecision' => $application['reviewerDecision'],
					'decisionDueDate' => !empty($application['decisionDueDate']) ? $application['decisionDueDate'] : null,
					'offerIssuedDate' => !empty($application['offerIssuedDate']) ? $application['offerIssuedDate'] : null,
					'offerExpiryDate' => !empty($application['offerExpiryDate']) ? $application['offerExpiryDate'] : null,
					'offerConditionNote' => !empty($application['offerConditionNote']) ? $application['offerConditionNote'] : null,
					'classesStartDate' => !empty($application['classesStartDate']) ? $application['classesStartDate'] : null,
					'tuitionFeeFirstYear' => !empty($application['tuitionFeeFirstYear']) ? $application['tuitionFeeFirstYear'] : null,
					'tuitionFeeFollowingYears' => !empty($application['tuitionFeeFollowingYears']) ? $application['tuitionFeeFollowingYears'] : null,
					'termBalanceApplies' => !empty($application['termBalanceApplies']),
					'paymentStatus' => $effective_payment_status,
					'paymentAmount' => $effective_payment_amount,
					'paymentCurrency' => $effective_payment_currency,
					'paymentReference' => $effective_payment_reference,
					'paymentConfirmedDate' => $effective_payment_confirmed_date,
					'financeNote' => !empty($application['financeNote']) ? $application['financeNote'] : null,
					'bankTransactionConfirmationReady' => !empty($application['bankTransactionConfirmationReady']),
					'intakeCapacity' => isset($application['intakeCapacity']) ? $application['intakeCapacity'] : null,
					'offerPlacementReservation' => isset($application['offerPlacementReservation']) ? $application['offerPlacementReservation'] : null,
					'permitStatus' => $application['permitStatus'],
					'permitReference' => !empty($application['permitReference']) ? $application['permitReference'] : null,
					'permitSubmittedDate' => !empty($application['permitSubmittedDate']) ? $application['permitSubmittedDate'] : null,
					'permitDecisionDate' => !empty($application['permitDecisionDate']) ? $application['permitDecisionDate'] : null,
					'permitNote' => !empty($application['permitNote']) ? $application['permitNote'] : null,
					'arrivalStatus' => $application['arrivalStatus'],
					'travelDate' => !empty($application['travelDate']) ? $application['travelDate'] : null,
					'accommodationStatus' => !empty($application['accommodationStatus']) ? $application['accommodationStatus'] : null,
					'enrollmentStatus' => $application['enrollmentStatus'],
					'orientationDate' => !empty($application['orientationDate']) ? $application['orientationDate'] : null,
					'enrollmentNote' => !empty($application['enrollmentNote']) ? $application['enrollmentNote'] : null,
					'lateArrivalReason' => !empty($application['lateArrivalReason']) ? $application['lateArrivalReason'] : null,
					'commissions' => $commissions,
					'refunds' => $refunds,
					'letterDrafts' => $letter_drafts,
					'letters' => $letters,
					'documents' => $documents,
					'activity' => $activity,
					'communications' => $communications,
					'paymentTransactions' => $payment_transactions,
					'migrationCase' => $migration_case,
					'immigrationCase' => $immigration_case,
					'createdAt' => $this->mysql_datetime_to_iso($application['createdAt']),
				)
			);
		}

		private function map_activity_entry($entry) {
			$detail = !empty($entry['detail']) ? $entry['detail'] : null;
			if ($this->is_reserved_assessment_message_subject(isset($entry['title']) ? $entry['title'] : '')) {
				$detail = 'Assessment-message delivery result recorded.';
			}

			return array(
				'id' => $entry['id'],
				'kind' => self::NOTIFICATION_DOCUMENT_ACTIVITY_KIND === $entry['kind'] ? 'document' : $entry['kind'],
				'title' => $entry['title'],
				'detail' => $detail,
				'actorName' => $entry['actorName'],
				'createdAt' => $this->mysql_datetime_to_iso($entry['createdAt']),
			);
		}

		private function create_activity($application_id, $user, $kind, $title, $detail = null) {
			global $wpdb;

			return $wpdb->insert(
				$this->activities_table,
				array(
					'id' => wp_generate_uuid4(),
					'applicationId' => $application_id,
					'kind' => $kind,
					'title' => $title,
					'detail' => $this->trim_to_null($detail),
					'actorName' => $user['name'],
					'actorRole' => $this->is_external_agent_user($user) ? 'agent' : 'internal',
					'createdAt' => $this->current_notification_event_mysql_datetime(),
				),
				array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
			);
		}

		private function create_required_activity($application_id, $user, $kind, $title, $detail, $failure_message) {
			$written = $this->create_activity($application_id, $user, $kind, $title, $detail);
			if (false === $written || 0 === $written) {
				throw new Exception($failure_message);
			}

			return $written;
		}

		private function sync_document_checklist($application_id, $documents) {
			global $wpdb;

			foreach ($this->document_requirements as $document_id => $label) {
				$is_ready = !empty($documents[$document_id]) ? 1 : 0;

				$wpdb->query(
					$wpdb->prepare(
						"
						INSERT INTO {$this->documents_table}
							(id, applicationId, type, label, isReady, createdAt, updatedAt)
						VALUES
							(%s, %s, %s, %s, %d, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3))
						ON DUPLICATE KEY UPDATE
							label = VALUES(label),
							isReady = CASE
								WHEN storageItemId IS NOT NULL AND storageItemId <> '' THEN 1
								WHEN uploadedUrl IS NOT NULL AND uploadedUrl <> '' THEN 1
								ELSE VALUES(isReady)
							END,
							updatedAt = CURRENT_TIMESTAMP(3)
						",
						wp_generate_uuid4(),
						$application_id,
						$document_id,
						$label,
						$is_ready
					)
				);
			}
		}

		private function normalize_operations_boolean($value) {
			if (is_bool($value)) {
				return $value ? 1 : 0;
			}

			return in_array(strtolower(trim((string) $value)), array('1', 'true', 'yes', 'on'), true) ? 1 : 0;
		}

		private function normalize_operations_draft($draft, $fallback_status) {
			$draft = (array) $draft;
			$normalized = array();
			$select_fields = array(
				'reviewerDecision' => array($this->reviewer_decisions, 'pending'),
				'paymentStatus' => array($this->payment_statuses, 'awaiting-invoice'),
				'permitStatus' => array($this->permit_statuses, 'not-started'),
				'arrivalStatus' => array($this->arrival_statuses, 'planning'),
				'enrollmentStatus' => array($this->enrollment_statuses, 'pending'),
				'commissionStatus' => array($this->commission_statuses, 'not-applicable'),
				'refundStatus' => array($this->refund_statuses, 'none'),
			);

			foreach ($select_fields as $field => $definition) {
				if (array_key_exists($field, $draft)) {
					$normalized[$field] = $this->normalize_select_value($draft[$field], $definition[0], $definition[1]);
				}
			}

			$text_fields = array(
				'workflowNote', 'reviewSummary', 'decisionDueDate', 'offerIssuedDate', 'offerExpiryDate',
				'offerConditionNote', 'classesStartDate', 'tuitionFeeFirstYear', 'tuitionFeeFollowingYears',
				'paymentAmount', 'paymentCurrency', 'paymentReference', 'paymentConfirmedDate', 'financeNote',
				'permitReference', 'permitSubmittedDate', 'permitDecisionDate', 'permitNote', 'travelDate',
				'accommodationStatus', 'orientationDate', 'enrollmentNote', 'lateArrivalReason',
				'commissionBaseAmount', 'commissionAmount', 'commissionCurrency', 'commissionDueDate',
				'commissionPaidDate', 'commissionNote', 'refundRequestedDate', 'refundAmount',
				'refundCurrency', 'refundPaidDate', 'refundReason', 'refundNote',
			);

			foreach ($text_fields as $field) {
				if (array_key_exists($field, $draft)) {
					$normalized[$field] = $this->trim_to_null($draft[$field]);
				}
			}

			if (array_key_exists('workflowNote', $normalized) && null === $normalized['workflowNote']) {
				$normalized['workflowNote'] = $this->workflow_note_for_status($fallback_status);
			}
			if (array_key_exists('paymentCurrency', $normalized) && null === $normalized['paymentCurrency']) {
				$normalized['paymentCurrency'] = 'EUR';
			}
			if (array_key_exists('commissionCurrency', $normalized) && null === $normalized['commissionCurrency']) {
				$normalized['commissionCurrency'] = 'EUR';
			}
			if (array_key_exists('refundCurrency', $normalized) && null === $normalized['refundCurrency']) {
				$normalized['refundCurrency'] = 'EUR';
			}
			if (array_key_exists('termBalanceApplies', $draft)) {
				$normalized['termBalanceApplies'] = $this->normalize_operations_boolean($draft['termBalanceApplies']);
			}

			return $normalized;
		}

		private function table_exists($table) {
			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
		}

		private function application_operations_column_map() {
			return array(
				'workflowNote' => array('workflowNote', '%s'),
				'reviewerDecision' => array('reviewerDecision', '%s'),
				'reviewSummary' => array('reviewSummary', '%s'),
				'decisionDueDate' => array('decisionDueDate', '%s'),
				'offerIssuedDate' => array('offerIssuedDate', '%s'),
				'offerExpiryDate' => array('offerExpiryDate', '%s'),
				'offerConditionNote' => array('offerConditionNote', '%s'),
				'classesStartDate' => array('classesStartDate', '%s'),
				'tuitionFeeFirstYear' => array('tuitionFeeFirstYear', '%s'),
				'tuitionFeeFollowingYears' => array('tuitionFeeFollowingYears', '%s'),
				'termBalanceApplies' => array('termBalanceApplies', '%d'),
				'paymentStatus' => array('paymentStatus', '%s'),
				'paymentAmount' => array('paymentAmount', '%s'),
				'paymentCurrency' => array('paymentCurrency', '%s'),
				'paymentReference' => array('paymentReference', '%s'),
				'paymentConfirmedDate' => array('paymentConfirmedDate', '%s'),
				'financeNote' => array('financeNote', '%s'),
				'permitStatus' => array('permitStatus', '%s'),
				'permitReference' => array('permitReference', '%s'),
				'permitSubmittedDate' => array('permitSubmittedDate', '%s'),
				'permitDecisionDate' => array('permitDecisionDate', '%s'),
				'permitNote' => array('permitNote', '%s'),
				'arrivalStatus' => array('arrivalStatus', '%s'),
				'travelDate' => array('travelDate', '%s'),
				'accommodationStatus' => array('accommodationStatus', '%s'),
				'enrollmentStatus' => array('enrollmentStatus', '%s'),
				'orientationDate' => array('orientationDate', '%s'),
				'enrollmentNote' => array('enrollmentNote', '%s'),
				'lateArrivalReason' => array('lateArrivalReason', '%s'),
			);
		}

		private function commission_operations_column_map() {
			return array(
				'commissionStatus' => 'status',
				'commissionBaseAmount' => 'baseAmount',
				'commissionAmount' => 'amount',
				'commissionCurrency' => 'currency',
				'commissionDueDate' => 'dueDate',
				'commissionPaidDate' => 'paidDate',
				'commissionNote' => 'note',
			);
		}

		private function refund_operations_column_map() {
			return array(
				'refundStatus' => 'status',
				'refundRequestedDate' => 'requestedDate',
				'refundAmount' => 'amount',
				'refundCurrency' => 'currency',
				'refundPaidDate' => 'paidDate',
				'refundReason' => 'reason',
				'refundNote' => 'note',
			);
		}

		private function upsert_partial_operations_record($table, $application_id, $normalized, $field_map, $defaults, $label) {
			global $wpdb;

			$patch = array();
			foreach ($field_map as $draft_field => $column) {
				if (array_key_exists($draft_field, $normalized)) {
					$patch[$column] = $normalized[$draft_field];
				}
			}

			if (empty($patch)) {
				return;
			}

			if (!$this->table_exists($table)) {
				throw new Exception('The ' . $label . ' table is not available.');
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$existing = $wpdb->get_row(
				$wpdb->prepare("SELECT id FROM {$table} WHERE applicationId = %s ORDER BY updatedAt DESC, createdAt DESC, id DESC LIMIT 1", $application_id),
				ARRAY_A
			);

			if ($existing) {
				$set_parts = array();
				$args = array();
				foreach ($patch as $column => $value) {
					if (null === $value) {
						$set_parts[] = $column . ' = NULL';
					} else {
						$set_parts[] = $column . ' = %s';
						$args[] = $value;
					}
				}
				$set_parts[] = 'updatedAt = CURRENT_TIMESTAMP(3)';
				$args[] = $existing['id'];
				// Column and table names come only from internal maps.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$written = $wpdb->query($wpdb->prepare("UPDATE {$table} SET " . implode(', ', $set_parts) . ' WHERE id = %s', $args));
				if (false === $written) {
					throw new Exception('Unable to update the ' . $label . ' record.');
				}
				return;
			}

			$data = array_merge(
				$defaults,
				$patch,
				array(
					'id' => wp_generate_uuid4(),
					'applicationId' => $application_id,
				)
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$written = $wpdb->insert($table, $data);
			if (false === $written || 0 === $written) {
				throw new Exception('Unable to create the ' . $label . ' record.');
			}
		}

		private function assert_finance_draft_fields($draft, $allowed_fields) {
			$unknown = array_values(array_diff(array_keys((array) $draft), (array) $allowed_fields));
			if (!empty($unknown)) {
				throw new Exception('Unknown finance fields: ' . implode(', ', $unknown) . '.');
			}
		}

		private function normalize_finance_record_id($value, $label) {
			$value = is_string($value) ? trim($value) : '';
			if ('' === $value || !preg_match('/^[A-Za-z0-9_-]{1,191}$/', $value)) {
				throw new Exception('A valid ' . $label . ' is required.');
			}

			return $value;
		}

		private function normalize_finance_money($value, $label, $allow_zero = true) {
			$raw = is_string($value) ? trim($value) : '';
			if ('' === $raw) {
				throw new Exception($label . ' is required.');
			}
			if (
				!preg_match('/^(?:0|[1-9]\d*|[1-9]\d{0,2}(?:,\d{3})+)(?:\.\d{1,2})?$/', $raw)
			) {
				throw new Exception($label . ' must be a non-negative value with standard thousands separators and no more than two decimal places.');
			}

			$plain = str_replace(',', '', $raw);
			$parts = explode('.', $plain, 2);
			$whole = ltrim($parts[0], '0');
			$whole = '' === $whole ? '0' : $whole;
			if (strlen($whole) > 9) {
				throw new Exception($label . ' is too large.');
			}
			$fraction = isset($parts[1]) ? str_pad($parts[1], 2, '0') : '00';
			$minor_units = ((int) $whole * 100) + (int) $fraction;
			if (!$allow_zero && 0 === $minor_units) {
				throw new Exception($label . ' must be greater than zero.');
			}

			return array(
				'value' => $whole . '.' . $fraction,
				'minorUnits' => $minor_units,
			);
		}

		private function normalize_finance_currency($value) {
			$currency = is_string($value) ? strtoupper(trim($value)) : '';
			if ('' === $currency) {
				throw new Exception('Currency is required.');
			}
			if (!preg_match('/^[A-Z]{3}$/', $currency)) {
				throw new Exception('Currency must be a three-letter code such as EUR.');
			}

			return $currency;
		}

		private function normalize_finance_date($value, $label, $required = true) {
			$value = is_string($value) ? trim($value) : '';
			if ('' === $value) {
				if ($required) {
					throw new Exception($label . ' is required.');
				}
				return null;
			}

			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
			$errors = DateTimeImmutable::getLastErrors();
			if (
				false === $date
				|| (is_array($errors) && (!empty($errors['warning_count']) || !empty($errors['error_count'])))
				|| $date->format('Y-m-d') !== $value
			) {
				throw new Exception($label . ' must use YYYY-MM-DD.');
			}

			return $value;
		}

		private function normalize_finance_text($value, $label, $max_length, $required = false, $single_line = false) {
			$value = is_string($value) ? $value : '';
			$text = $single_line
				? sanitize_text_field($value)
				: sanitize_textarea_field($value);
			$text = trim($text);
			if ($required && '' === $text) {
				throw new Exception($label . ' is required.');
			}
			$length = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
			if ($length > $max_length) {
				throw new Exception($label . ' must be ' . $max_length . ' characters or fewer.');
			}

			return '' === $text ? null : $text;
		}

		private function get_finance_record_for_update($table, $record_id, $application_id, $label) {
			global $wpdb;

			// Table names are fixed plugin properties; values are prepared.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$record = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE id = %s AND applicationId = %s LIMIT 1 FOR UPDATE",
					$record_id,
					$application_id
				),
				ARRAY_A
			);
			if (!$record) {
				throw new Exception(ucfirst($label) . ' record not found for this application.');
			}

			return $record;
		}

		private function update_finance_record($table, $record_id, $application_id, $values, $label) {
			global $wpdb;

			$set_parts = array();
			$args = array();
			foreach ($values as $column => $value) {
				if (null === $value) {
					$set_parts[] = $column . ' = NULL';
				} else {
					$set_parts[] = $column . ' = %s';
					$args[] = $value;
				}
			}
			$set_parts[] = 'updatedAt = CURRENT_TIMESTAMP(3)';
			$args[] = $record_id;
			$args[] = $application_id;

			// Table/column names come only from internal constants and normalized maps.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$written = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET " . implode(', ', $set_parts) . ' WHERE id = %s AND applicationId = %s',
					$args
				)
			);
			if (false === $written) {
				throw new Exception('Unable to update the ' . $label . ' record.');
			}
		}

		private function bump_finance_application_version($application_id, $expected_version, $user) {
			global $wpdb;

			$written = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$this->applications_table} SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3) WHERE id = %s AND updatedAt = %s",
					$user['name'],
					$application_id,
					$expected_version
				)
			);
			if (false === $written) {
				throw new Exception('Unable to save the finance record.');
			}
			if (0 === $written) {
				throw new Exception(self::STALE_APPLICATION_ERROR);
			}
		}

		private function normalize_commission_finance_draft($draft) {
			$this->assert_finance_draft_fields(
				$draft,
				array('recordId', 'status', 'baseAmount', 'amount', 'currency', 'dueDate', 'paidDate', 'note')
			);
			$status = isset($draft['status']) ? sanitize_key((string) $draft['status']) : '';
			$allowed_statuses = array('not-applicable', 'pending-approval', 'ready-to-invoice', 'invoiced', 'paid', 'withheld');
			if (!in_array($status, $allowed_statuses, true)) {
				throw new Exception('A valid commission status is required.');
			}
			if ('not-applicable' === $status) {
				if (
					(null !== $this->trim_to_null(isset($draft['baseAmount']) ? $draft['baseAmount'] : null))
					|| (null !== $this->trim_to_null(isset($draft['amount']) ? $draft['amount'] : null))
					|| (null !== $this->trim_to_null(isset($draft['dueDate']) ? $draft['dueDate'] : null))
					|| (null !== $this->trim_to_null(isset($draft['paidDate']) ? $draft['paidDate'] : null))
				) {
					throw new Exception('Commission amounts and dates must be blank when commission is not applicable.');
				}
				$normalized = array(
					'status' => 'not-applicable',
					'baseAmount' => null,
					'amount' => null,
					'currency' => $this->normalize_finance_currency(isset($draft['currency']) ? $draft['currency'] : ''),
					'dueDate' => null,
					'paidDate' => null,
				);
				if (array_key_exists('note', $draft)) {
					$normalized['note'] = $this->normalize_finance_text($draft['note'], 'Commission note', 4000);
				}
				return $normalized;
			}

			if (!array_key_exists('baseAmount', $draft) || !array_key_exists('amount', $draft)) {
				throw new Exception('Commission tuition base and amount are required.');
			}
			$base = $this->normalize_finance_money($draft['baseAmount'], 'Commission base amount', false);
			$amount = $this->normalize_finance_money($draft['amount'], 'Commission amount');
			if ($amount['minorUnits'] > $base['minorUnits']) {
				throw new Exception('Commission amount cannot exceed the tuition base amount.');
			}
			$currency = $this->normalize_finance_currency(isset($draft['currency']) ? $draft['currency'] : '');
			$due_date = $this->normalize_finance_date(isset($draft['dueDate']) ? $draft['dueDate'] : '', 'Commission due date', false);
			$paid_date = $this->normalize_finance_date(isset($draft['paidDate']) ? $draft['paidDate'] : '', 'Commission paid date', false);
			if ('paid' === $status && !$paid_date) {
				throw new Exception('Commission paid date is required when the commission is paid.');
			}
			if ('paid' !== $status && $paid_date) {
				throw new Exception('Commission paid date can only be recorded for a paid commission.');
			}

			$normalized = array(
				'status' => $status,
				'baseAmount' => $base['value'],
				'amount' => $amount['value'],
				'currency' => $currency,
				'dueDate' => $due_date,
				'paidDate' => $paid_date,
			);
			if (array_key_exists('note', $draft)) {
				$normalized['note'] = $this->normalize_finance_text($draft['note'], 'Commission note', 4000);
			}

			return $normalized;
		}

		private function normalize_refund_request_finance_draft($draft) {
			$this->assert_finance_draft_fields(
				$draft,
				array('refundId', 'status', 'requestedDate', 'amount', 'currency', 'reason', 'note')
			);
			$status = isset($draft['status']) ? sanitize_key((string) $draft['status']) : '';
			if (!in_array($status, array('requested', 'under-review', 'approved', 'declined'), true)) {
				throw new Exception('A valid refund request status is required.');
			}
			if (!array_key_exists('amount', $draft)) {
				throw new Exception('Refund amount is required.');
			}
			$amount = $this->normalize_finance_money($draft['amount'], 'Refund amount', false);
			$normalized = array(
				'status' => $status,
				'requestedDate' => $this->normalize_finance_date(isset($draft['requestedDate']) ? $draft['requestedDate'] : '', 'Refund requested date'),
				'amount' => $amount['value'],
				'currency' => $this->normalize_finance_currency(isset($draft['currency']) ? $draft['currency'] : ''),
				'paidDate' => null,
				'paymentReference' => null,
				'reason' => $this->normalize_finance_text(isset($draft['reason']) ? $draft['reason'] : '', 'Refund reason', 4000, true),
			);
			if (array_key_exists('note', $draft)) {
				$normalized['note'] = $this->normalize_finance_text($draft['note'], 'Refund note', 4000);
			}

			return $normalized;
		}

		private function validate_refund_status_transition($current_status, $next_status) {
			$transitions = array(
				'requested' => array('requested', 'under-review', 'approved', 'declined'),
				'under-review' => array('under-review', 'approved', 'declined'),
				'approved' => array('approved', 'declined'),
				'declined' => array(),
			);
			if (!isset($transitions[$current_status]) || !in_array($next_status, $transitions[$current_status], true)) {
				throw new Exception('Refund status cannot change from ' . $current_status . ' to ' . $next_status . '.');
			}
		}

		private function finance_workspace_fallback_application($application, $overrides = array()) {
			$fallback = array_merge(
				(array) $application,
				array(
					'documents' => array(),
					'activities' => array(),
					'communications' => array(),
					'generatedLetters' => array(),
					'letterDrafts' => array(),
					'commissionRecords' => array(),
					'refundRecords' => array(),
					'paymentTransactions' => array(),
					'migrationCase' => null,
					'immigrationCase' => null,
				),
				(array) $overrides
			);

			$latest_commission = !empty($fallback['commissionRecords'][0]) ? $fallback['commissionRecords'][0] : null;
			$latest_refund = !empty($fallback['refundRecords'][0]) ? $fallback['refundRecords'][0] : null;
			$fallback['commissionStatus'] = $latest_commission && isset($latest_commission['status'])
				? (string) $latest_commission['status']
				: 'not-applicable';
			$fallback['commissionAmount'] = $latest_commission && array_key_exists('amount', $latest_commission)
				? $latest_commission['amount']
				: null;
			$fallback['commissionCurrency'] = $latest_commission && !empty($latest_commission['currency'])
				? (string) $latest_commission['currency']
				: 'EUR';
			$fallback['refundStatus'] = $latest_refund && isset($latest_refund['status'])
				? (string) $latest_refund['status']
				: 'none';
			$fallback['refundAmount'] = $latest_refund && array_key_exists('amount', $latest_refund)
				? $latest_refund['amount']
				: null;
			$fallback['refundCurrency'] = $latest_refund && !empty($latest_refund['currency'])
				? (string) $latest_refund['currency']
				: 'EUR';

			return $fallback;
		}

		private function load_committed_finance_application($application_id, $fallback, $label) {
			try {
				return $this->get_detailed_application_record($application_id);
			} catch (Throwable $error) {
				error_log(
					'MC Admissions could not reload the committed ' . $label . ' for application '
					. $application_id . ': ' . $error->getMessage()
				);
				return $fallback;
			}
		}

		private function finance_case_from_committed_application($application, $fallback, $application_id, $label) {
			try {
				return $this->to_admission_case($application);
			} catch (Throwable $error) {
				error_log(
					'MC Admissions could not refresh agency identity while returning the committed '
					. $label . ' for application ' . $application_id . ': ' . $error->getMessage()
				);
				return $this->to_admission_case($fallback, false);
			}
		}

		private function finance_workspace_note_notification_payload($application, $user, $label, $note, $roles) {
			$note = $this->trim_to_null($note);
			$roles = $this->filter_workflow_actor_roles((array) $roles, $user);
			if (!$note || empty($roles)) {
				return null;
			}
			$context = $this->workflow_notification_application_context($application);
			$student_label = $context['fullName'] . ' (' . $context['referenceCode'] . ')';

			return array(
				'roles' => $roles,
				'subject' => sanitize_text_field($label . ' updated for ' . $student_label),
				'message' => implode(
					"\n",
					array(
						(isset($user['name']) ? (string) $user['name'] : 'An admissions user') . ' added or updated ' . $label . '.',
						'',
						$note,
						'',
						'Please review the case record for the full finance context.',
					)
				),
				'application' => $context,
			);
		}

		private function record_finance_workspace_action($params) {
			global $wpdb;

			$user = $params['user'];
			if (!$this->can_manage_finance_workspace($user)) {
				throw new Exception('Only an administrator or Finance Officer can update commission and refund records.');
			}
			$application_id = $this->normalize_finance_record_id($params['applicationId'], 'application id');
			$expected_version = $this->iso_to_mysql_datetime($params['expectedUpdatedAt']);
			if (!$expected_version) {
				throw new Exception('Application version is required.');
			}
			$action = (string) $params['action'];
			$draft = (array) $params['draft'];
			if (!in_array($action, array('commission', 'refund-request', 'refund-payment'), true)) {
				throw new Exception('Finance action is invalid.');
			}
			if (!$this->table_exists($this->commission_records_table) || !$this->table_exists($this->refund_records_table)) {
				throw new Exception('The finance workspace tables are not available.');
			}
			$application_base = null;
			$fallback_commissions = array();
			$fallback_refunds = array();
			$note_notification = null;

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start the finance transaction.');
			}

			try {
				$application_base = $this->get_authorized_application_base($application_id, $user, true);
				$activity_title = '';
				$activity_detail = '';

				if ('commission' === $action) {
					$values = $this->normalize_commission_finance_draft($draft);
					$record_id = !empty($draft['recordId'])
						? $this->normalize_finance_record_id($draft['recordId'], 'commission record id')
						: null;
					$existing_commission = null;
					if ($record_id) {
						$existing_commission = $this->get_finance_record_for_update($this->commission_records_table, $record_id, $application_id, 'commission');
					}
					$this->bump_finance_application_version($application_id, $expected_version, $user);
					if ($record_id) {
						$this->update_finance_record($this->commission_records_table, $record_id, $application_id, $values, 'commission');
					} else {
						$record_id = wp_generate_uuid4();
						$written = $wpdb->insert(
							$this->commission_records_table,
							array_merge(
								array(
									'id' => $record_id,
									'applicationId' => $application_id,
									'note' => null,
								),
								$values
							)
						);
						if (false === $written || 0 === $written) {
							throw new Exception('Unable to create the commission record.');
						}
					}
					$fallback_commission = array_merge(
						$existing_commission ? $existing_commission : array(
							'id' => $record_id,
							'applicationId' => $application_id,
							'note' => null,
							'createdAt' => current_time('mysql', true),
						),
						$values,
						array('updatedAt' => current_time('mysql', true))
					);
					$fallback_commissions = array($fallback_commission);
					$previous_note = $existing_commission && isset($existing_commission['note'])
						? $this->trim_to_null($existing_commission['note'])
						: null;
					if (
						array_key_exists('note', $values)
						&& null !== $values['note']
						&& $values['note'] !== $previous_note
					) {
						$note_notification = array(
							'label' => 'Commission note',
							'note' => $values['note'],
							'roles' => array('finance-officer'),
						);
					}
					$activity_title = $existing_commission ? 'Commission record updated' : 'Commission recorded';
					$activity_detail = sprintf(
						'Status: %s; amount: %s %s.',
						$values['status'],
						isset($values['amount']) ? $values['amount'] : 'not applicable',
						$values['currency']
					);
				} elseif ('refund-request' === $action) {
					$values = $this->normalize_refund_request_finance_draft($draft);
					$refund_id = !empty($draft['refundId'])
						? $this->normalize_finance_record_id($draft['refundId'], 'refund record id')
						: null;
					if ($refund_id) {
						$existing_refund = $this->get_finance_record_for_update($this->refund_records_table, $refund_id, $application_id, 'refund');
						$this->validate_refund_status_transition((string) $existing_refund['status'], $values['status']);
					} else {
						$existing_refund = null;
					}
					$this->bump_finance_application_version($application_id, $expected_version, $user);
					if ($refund_id) {
						$this->update_finance_record($this->refund_records_table, $refund_id, $application_id, $values, 'refund');
					} else {
						$refund_id = wp_generate_uuid4();
						$written = $wpdb->insert(
							$this->refund_records_table,
							array_merge(
								array(
									'id' => $refund_id,
									'applicationId' => $application_id,
									'paidDate' => null,
									'paymentReference' => null,
									'note' => null,
								),
								$values
							)
						);
						if (false === $written || 0 === $written) {
							throw new Exception('Unable to create the refund record.');
						}
					}
					$fallback_refund = array_merge(
						$existing_refund ? $existing_refund : array(
							'id' => $refund_id,
							'applicationId' => $application_id,
							'paidDate' => null,
							'paymentReference' => null,
							'note' => null,
							'createdAt' => current_time('mysql', true),
						),
						$values,
						array('updatedAt' => current_time('mysql', true))
					);
					$fallback_refunds = array($fallback_refund);
					$previous_note = $existing_refund && isset($existing_refund['note'])
						? $this->trim_to_null($existing_refund['note'])
						: null;
					if (
						array_key_exists('note', $values)
						&& null !== $values['note']
						&& $values['note'] !== $previous_note
					) {
						$note_notification = array(
							'label' => 'Refund note',
							'note' => $values['note'],
							'roles' => array('finance-officer', 'admissions-officer'),
						);
					}
					$activity_title = $existing_refund ? 'Refund request updated' : 'Refund request recorded';
					$activity_detail = sprintf('Status: %s; amount: %s %s.', $values['status'], $values['amount'], $values['currency']);
				} else {
					$this->assert_finance_draft_fields($draft, array('refundId', 'paidDate', 'paymentReference', 'note'));
					$refund_id = $this->normalize_finance_record_id(isset($draft['refundId']) ? $draft['refundId'] : '', 'refund record id');
					$refund = $this->get_finance_record_for_update($this->refund_records_table, $refund_id, $application_id, 'refund');
					if (empty($refund['amount'])) {
						throw new Exception('The approved refund does not have an amount to settle.');
					}
					if ('approved' !== (string) $refund['status']) {
						throw new Exception('Only an approved refund can be recorded as paid.');
					}
					$values = array(
						'status' => 'paid',
						'paidDate' => $this->normalize_finance_date(isset($draft['paidDate']) ? $draft['paidDate'] : '', 'Refund payment date'),
						'paymentReference' => $this->normalize_finance_text(isset($draft['paymentReference']) ? $draft['paymentReference'] : '', 'Refund payment reference', 191, true, true),
					);
					if (array_key_exists('note', $draft)) {
						$values['note'] = $this->normalize_finance_text($draft['note'], 'Refund payment note', 4000);
					}
					$this->bump_finance_application_version($application_id, $expected_version, $user);
					$this->update_finance_record($this->refund_records_table, $refund_id, $application_id, $values, 'refund');
					$fallback_refunds = array(
						array_merge($refund, $values, array('updatedAt' => current_time('mysql', true))),
					);
					$previous_note = isset($refund['note']) ? $this->trim_to_null($refund['note']) : null;
					if (
						array_key_exists('note', $values)
						&& null !== $values['note']
						&& $values['note'] !== $previous_note
					) {
						$note_notification = array(
							'label' => 'Refund note',
							'note' => $values['note'],
							'roles' => array('finance-officer', 'admissions-officer'),
						);
					}
					$activity_title = 'Refund paid';
					$activity_detail = sprintf(
						'Payment reference: %s; amount: %s %s.',
						$values['paymentReference'],
						$refund['amount'],
						isset($refund['currency']) ? $refund['currency'] : 'EUR'
					);
				}

				$this->create_required_activity(
					$application_id,
					$user,
					'finance',
					$activity_title,
					$activity_detail,
					'Unable to record the finance activity.'
				);
				// Capture the authoritative application version before committing so
				// the fallback response remains usable even if the rich post-commit
				// case reload is temporarily unavailable.
				$application_base = $this->get_authorized_application_base($application_id, $user, true);
				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the finance transaction.');
				}
			} catch (Throwable $error) {
				try {
					$wpdb->query('ROLLBACK');
				} catch (Throwable $rollback_error) {
					error_log('MC Admissions could not roll back the finance transaction: ' . $rollback_error->getMessage());
				}
				throw $error;
			}

			$fallback = $this->finance_workspace_fallback_application(
				$application_base,
				array(
					'commissionRecords' => $fallback_commissions,
					'refundRecords' => $fallback_refunds,
					'lastUpdatedByName' => $user['name'],
				)
			);
			$application = $this->load_committed_finance_application(
				$application_id,
				$fallback,
				'finance action'
			);

			if ($note_notification) {
				$payload = $this->finance_workspace_note_notification_payload(
					$application,
					$user,
					$note_notification['label'],
					$note_notification['note'],
					$note_notification['roles']
				);
				if ($payload) {
					$this->run_workflow_notification_delivery(
						$application,
						strtolower($note_notification['label']) . ' notification',
						function () use ($application, $user, $payload) {
							return $this->send_application_role_notification($application, $user, $payload);
						}
					);
				}
			}

			return $this->finance_case_from_committed_application(
				$application,
				$fallback,
				$application_id,
				'finance action'
			);
		}

		private function normalize_finance_communication_draft($draft, $send_email) {
			$this->assert_finance_draft_fields($draft, array('direction', 'channel', 'subject', 'detail'));
			$direction = isset($draft['direction']) ? sanitize_key((string) $draft['direction']) : '';
			$channel = isset($draft['channel']) ? sanitize_key((string) $draft['channel']) : '';
			if (!in_array($direction, array('outbound', 'inbound', 'internal'), true)) {
				throw new Exception('A valid communication direction is required.');
			}
			if (!in_array($channel, array('email', 'phone', 'whatsapp', 'meeting', 'portal'), true)) {
				throw new Exception('A valid communication channel is required.');
			}
			$subject = $this->normalize_finance_text(isset($draft['subject']) ? $draft['subject'] : '', 'Communication subject', 191, $send_email, true);
			if ($subject && $this->is_reserved_assessment_message_subject($subject)) {
				throw new Exception('This communication subject is reserved for assessment history.');
			}
			$detail = $this->normalize_finance_text(isset($draft['detail']) ? $draft['detail'] : '', 'Communication detail', 4000, true);
			if ($send_email && ('outbound' !== $direction || 'email' !== $channel)) {
				throw new Exception('Email delivery requires an outbound email communication.');
			}

			return array(
				'direction' => $direction,
				'channel' => $channel,
				'subject' => $subject,
				'detail' => $detail,
			);
		}

		private function record_finance_workspace_communication($params) {
			global $wpdb;

			$user = $params['user'];
			$application_id = $this->normalize_finance_record_id($params['applicationId'], 'application id');
			$expected_version = $this->iso_to_mysql_datetime($params['expectedUpdatedAt']);
			if (!$expected_version) {
				throw new Exception('Application version is required.');
			}
			$send_email = !empty($params['sendEmail']);
			$communication = $this->normalize_finance_communication_draft((array) $params['draft'], $send_email);
			if (!$this->table_exists($this->communications_table)) {
				throw new Exception('The communications table is not available.');
			}
			$communication_id = wp_generate_uuid4();
			$application_base = null;

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start the communication transaction.');
			}
			try {
				$application_base = $this->get_authorized_application_base($application_id, $user, true);
				$this->bump_finance_application_version($application_id, $expected_version, $user);
				$written = $wpdb->insert(
					$this->communications_table,
					array(
						'id' => $communication_id,
						'applicationId' => $application_id,
						'direction' => $communication['direction'],
						'channel' => $communication['channel'],
						'subject' => $communication['subject'],
						'detail' => $communication['detail'],
						'actorName' => $user['name'],
					)
				);
				if (false === $written || 0 === $written) {
					throw new Exception('Unable to record the communication.');
				}
				$this->create_required_activity(
					$application_id,
					$user,
					'communication',
					$send_email ? 'Agency email recorded' : 'Communication recorded',
					ucfirst($communication['direction']) . ' ' . $communication['channel'] . ($communication['subject'] ? ': ' . $communication['subject'] : ''),
					'Unable to record the communication activity.'
				);
				// Keep the committed version in the fallback response. A post-commit
				// read failure must not make the client retry a write with the stale
				// version it originally supplied.
				$application_base = $this->get_authorized_application_base($application_id, $user, true);
				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the communication transaction.');
				}
			} catch (Throwable $error) {
				try {
					$wpdb->query('ROLLBACK');
				} catch (Throwable $rollback_error) {
					error_log('MC Admissions could not roll back the communication transaction: ' . $rollback_error->getMessage());
				}
				throw $error;
			}

			$fallback_communication = array_merge(
				array(
					'id' => $communication_id,
					'applicationId' => $application_id,
					'actorName' => $user['name'],
					'createdAt' => current_time('mysql', true),
				),
				$communication
			);
			$fallback = $this->finance_workspace_fallback_application(
				$application_base,
				array(
					'communications' => array($fallback_communication),
					'lastUpdatedByName' => $user['name'],
				)
			);
			$application = $this->load_committed_finance_application(
				$application_id,
				$fallback,
				'communication'
			);
			$result = array();
			if ($send_email) {
				$delivery_result = $this->send_finance_workspace_communication_email(
					$application,
					$user,
					$communication['subject'],
					$communication['detail']
				);
				$audit = $this->audit_finance_workspace_email_delivery(
					$application_id,
					$communication_id,
					$user,
					$delivery_result
				);
				$result['delivery'] = array(
					'ok' => !empty($delivery_result['ok']),
					'skipped' => !empty($delivery_result['skipped']),
					'sentCount' => count(isset($delivery_result['sent']) ? (array) $delivery_result['sent'] : array()),
					'failedCount' => count(isset($delivery_result['failed']) ? (array) $delivery_result['failed'] : array()),
					'error' => isset($delivery_result['error']) ? $delivery_result['error'] : null,
					'audit' => $audit,
				);
				$application = $this->load_committed_finance_application(
					$application_id,
					$fallback,
					'communication delivery audit'
				);
			}
			$result['application'] = $this->finance_case_from_committed_application(
				$application,
				$fallback,
				$application_id,
				'communication'
			);

			return $result;
		}

		private function send_finance_workspace_communication_email($application, $user, $subject, $message) {
			if (!empty($application['isTestData'])) {
				return array(
					'ok' => false,
					'skipped' => true,
					'sent' => array(),
					'failed' => array(),
					'error' => 'Test-data applications do not send email.',
				);
			}

			$recipient = null;
			try {
				$identity = $this->authoritative_agency_contact(
					isset($application['wordpressUserId']) ? (int) $application['wordpressUserId'] : 0,
					$application
				);
				$email = sanitize_email(isset($identity['consultantEmail']) ? (string) $identity['consultantEmail'] : '');
				$student_email = sanitize_email(isset($application['email']) ? (string) $application['email'] : '');
				if (empty($identity['ownerFound']) || !is_email($email)) {
					throw new Exception('No valid current email is available for the owning WordPress agency account.');
				}
				if (is_email($student_email) && strtolower($student_email) === strtolower($email)) {
					throw new Exception('The agency email matches the student email, so delivery was skipped.');
				}

				$headers = array('Content-Type: text/html; charset=UTF-8');
				if (!empty($user['email']) && is_email($user['email'])) {
					$headers[] = sprintf(
						'Reply-To: %s <%s>',
						$this->sanitize_mail_header_name($user['name']),
						sanitize_email($user['email'])
					);
				}
				$recipient = array(
					'email' => $email,
					'name' => isset($identity['agencyName']) ? $identity['agencyName'] : null,
				);
				$sent = wp_mail(
					array($email),
					$subject,
					$this->build_email_message(
						$message,
						$this->workflow_notification_application_context($application)
					),
					$headers
				);
				if (!$sent) {
					throw new Exception('WordPress did not accept the message.');
				}

				return array(
					'ok' => true,
					'skipped' => false,
					'sent' => array($recipient),
					'failed' => array(),
					'error' => null,
				);
			} catch (Throwable $error) {
				$skipped = false !== stripos($error->getMessage(), 'skipped')
					|| false !== stripos($error->getMessage(), 'No valid current email');
				return array(
					'ok' => false,
					'skipped' => $skipped,
					'sent' => array(),
					'failed' => !$skipped && $recipient ? array($recipient) : array(),
					'error' => $error->getMessage(),
				);
			}
		}

		private function audit_finance_workspace_email_delivery($application_id, $communication_id, $user, $delivery) {
			global $wpdb;

			if (!empty($delivery['ok'])) {
				$status = 'Email delivery: sent to the owning WordPress agency account.';
				$title = 'Agency email sent';
			} elseif (!empty($delivery['skipped'])) {
				$status = 'Email delivery skipped: ' . (isset($delivery['error']) ? $delivery['error'] : 'No delivery attempt was made.');
				$title = 'Agency email skipped';
			} else {
				$status = 'Email delivery failed: ' . (isset($delivery['error']) ? $delivery['error'] : 'WordPress did not accept the message.');
				$title = 'Agency email failed';
			}

			try {
				if (false === $wpdb->query('START TRANSACTION')) {
					throw new Exception('Unable to start the email-audit transaction.');
				}
				$written = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$this->communications_table} SET detail = CONCAT(detail, %s) WHERE id = %s AND applicationId = %s",
						"\n\n" . $status,
						$communication_id,
						$application_id
					)
				);
				if (false === $written || 0 === $written) {
					throw new Exception('Unable to append the email delivery audit.');
				}
				$this->create_required_activity(
					$application_id,
					$user,
					'communication',
					$title,
					$status,
					'Unable to record the email delivery activity.'
				);
				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the email delivery audit.');
				}

				return array('ok' => true, 'error' => null);
			} catch (Throwable $error) {
				try {
					$wpdb->query('ROLLBACK');
				} catch (Throwable $rollback_error) {
					error_log(
						'MC Admissions could not roll back the finance communication delivery audit: '
						. $rollback_error->getMessage()
					);
				}
				error_log(
					'MC Admissions finance communication delivery audit failed for application '
					. $application_id . ': ' . $error->getMessage()
				);
				return array('ok' => false, 'error' => $error->getMessage());
			}
		}

		private function get_admission_application_case($user, $application_id) {
			$this->get_authorized_application_base($application_id, $user);
			$record = $this->get_detailed_application_record($application_id);
			$case = $this->to_admission_case($record);
			if ($this->is_admin_user($user)) {
				try {
					$case['agentReassignmentEligible'] = $this->application_agent_reassignment_eligible($record);
				} catch (Throwable $eligibility_error) {
					$case['agentReassignmentEligible'] = false;
				}
			}
			$case = $this->application_case_response_for_user($case, $user);
			return $this->attach_assessment_message_history($case, $application_id, $user);
		}

		private function generate_reference_code() {
			global $wpdb;

			do {
				$reference_code =
					'MC-' .
					substr((string) round(microtime(true) * 1000), -5) .
					str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT);
				$exists = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(1) FROM {$this->applications_table} WHERE referenceCode = %s",
						$reference_code
					)
				);
			} while ($exists > 0);

			return $reference_code;
		}

		private function save_admission_application($params) {
			global $wpdb;

			$user = $params['user'];
			$draft = $this->normalize_application_intake_draft(
				$params['draft'],
				'review' === (string) $params['mode']
			);
			$mode = 'review' === $params['mode'] ? 'review' : 'draft';
			$is_foundation_advancement = $this->is_foundation_advancement_programme(
				isset($draft['programme']) ? (string) $draft['programme'] : ''
			);
			if ($is_foundation_advancement && !$this->can_manage_foundation_advancement($user)) {
				throw new Exception('You do not have permission to create a Foundation advancement application. Use an Administrator, Admissions Officer, Migration Officer, or MC-ADMISSIONS-DPT account.');
			}
			$status = 'review' === $mode
				? ($is_foundation_advancement ? 'acceptance-issued' : 'Under review')
				: self::INITIAL_APPLICATION_STATUS;
			$record_id = !empty($params['applicationId']) ? $params['applicationId'] : null;
			$expected_updated_at = isset($params['expectedUpdatedAt']) ? trim((string) $params['expectedUpdatedAt']) : '';
			if ($record_id && '' === $expected_updated_at) {
				throw new Exception('Application version is required when updating an existing application.');
			}
			$expected_version = '' !== $expected_updated_at
				? $this->iso_to_mysql_datetime($expected_updated_at)
				: null;
			$assigned_agent_id = !empty($params['assignedAgentId']) ? absint($params['assignedAgentId']) : 0;
			$requested_is_test_data = array_key_exists('isTestData', $params) && null !== $params['isTestData']
				? (bool) $params['isTestData']
				: null;
			$should_notify_review_submission = false;
			$passport_lock_name = null;
			$next_normalized_passport = $this->normalize_passport_number_for_duplicate_check(
				isset($draft['passportNumber']) ? $draft['passportNumber'] : ''
			);
			$should_guard_passport = $this->is_external_agent_user($user)
				&& !$is_foundation_advancement
				&& '' !== $next_normalized_passport;

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start the application save transaction.');
			}

			try {
				if ($should_guard_passport) {
					// Acquire before any transactional application/profile read. A second
					// same-passport save cannot establish an older consistent snapshot
					// while it waits for the first save to commit.
					$passport_lock_name = $this->acquire_passport_duplicate_lock($next_normalized_passport);
				}
				if ($record_id) {
					$existing_application = $this->get_authorized_application_base($record_id, $user, true);
					if ((string) $existing_application['updatedAt'] !== (string) $expected_version) {
						throw new Exception(self::STALE_APPLICATION_ERROR);
					}
					$existing_normalized_passport = $this->normalize_passport_number_for_duplicate_check(
						isset($existing_application['passportNumber']) ? $existing_application['passportNumber'] : ''
					);
					if (
						$should_guard_passport
						&& $next_normalized_passport !== $existing_normalized_passport
					) {
						if ($this->duplicate_passport_application_exists($next_normalized_passport, $record_id)) {
							throw new Exception(self::DUPLICATE_PASSPORT_ERROR);
						}
					}
					$existing_is_foundation_advancement = $this->is_foundation_advancement_programme(
						isset($existing_application['programmeCode']) ? (string) $existing_application['programmeCode'] : ''
					);
					if ($existing_is_foundation_advancement !== $is_foundation_advancement) {
						throw new Exception('The Foundation advancement application type cannot be changed after the first save. Start a new application instead.');
					}
					if ($is_foundation_advancement) {
						$advancement_owner = $this->foundation_advancement_owner();
						if ((int) ($existing_application['wordpressUserId'] ?? 0) !== (int) $advancement_owner['id']) {
							throw new Exception('Foundation advancement applications must be owned by MC-ADMISSIONS-DPT. Start a new application so ownership can be assigned correctly.');
						}
					}
					$can_edit_foundation_advancement = $is_foundation_advancement
						&& $this->can_manage_foundation_advancement($user);
					if (!$this->can_edit_application_data($user) && !$can_edit_foundation_advancement) {
						throw new Exception('You do not have permission to edit application data.');
					}
					$owner_identity = $this->authoritative_agency_contact(
						isset($existing_application['wordpressUserId']) ? (int) $existing_application['wordpressUserId'] : 0,
						$existing_application,
						$this->is_external_agent_user($user)
					);
					$identity_safe_draft = array_merge(
						$draft,
						array(
							'agencyName' => $owner_identity['agencyName'],
							'consultantEmail' => $owner_identity['consultantEmail'],
							'consultantName' => $owner_identity['consultantName'],
							'consultantPhone' => $owner_identity['consultantPhone'],
						)
					);
					$is_foundation_advancement_submission =
						'review' === $mode
						&& $is_foundation_advancement
						&& $this->can_manage_foundation_advancement($user)
						&& in_array(
							trim((string) $existing_application['status']),
							array('profile-preparation', 'Draft', 'Application in progress'),
							true
						);
					$is_submitting_prepared_application = 'review' === $mode
						&& (
							$is_foundation_advancement_submission
							|| $this->can_submit_prepared_application($user, $existing_application['status'])
						);
					$existing_status_key = $this->canonical_status_key((string) $existing_application['status']);
					$requires_complete_active_application = !in_array(
						$existing_status_key,
						array('profile-preparation', 'rejected', 'trashed'),
						true
					);
					$should_notify_review_submission =
						$is_submitting_prepared_application
						&& !$is_foundation_advancement
						&& $this->is_external_agent_user($user);
					$next_is_test_data = $this->resolve_application_test_data(
						$identity_safe_draft,
						$user,
						$requested_is_test_data,
						!empty($existing_application['isTestData'])
					);

					if ('review' === $mode && !$is_submitting_prepared_application) {
						throw new Exception('Only the owning agency account can submit an application that is still in preparation.');
					}
					if ($is_submitting_prepared_application || $requires_complete_active_application) {
						$this->assert_review_submission_complete(
							$draft,
							$owner_identity,
							isset($existing_application['wordpressUserId']) ? (int) $existing_application['wordpressUserId'] : 0,
							$record_id
						);
					}

					$update_sql = "
						UPDATE {$this->applications_table}
						SET
							wordpressUsername = %s,
							wordpressEmail = %s,
							fullName = %s,
							passportNumber = %s,
							email = %s,
							phone = %s,
							birthday = %s,
							address = %s,
							city = %s,
							postalCode = %s,
							country = %s,
							gender = %s,
							semester = %s,
							year = %s,
							applicationRoute = %s,
							programmeCode = %s,
							programmeLabel = %s,
							agencyName = %s,
							consultantName = %s,
							consultantEmail = %s,
							consultantPhone = %s,
							submissionDate = %s,
							tuitionAcknowledged = %d,
							offerTermsAcknowledged = %d,
							gdprAcknowledged = %d,
							isTestData = %d,
							lastUpdatedByName = %s,
							updatedAt = CURRENT_TIMESTAMP(3)
						WHERE id = %s
					";

					$args = array(
						$owner_identity['wordpressUsername'],
						$owner_identity['wordpressEmail'],
						$this->trim_to_empty(isset($draft['fullName']) ? $draft['fullName'] : ''),
						$this->trim_to_empty(isset($draft['passportNumber']) ? $draft['passportNumber'] : ''),
						$this->trim_to_empty(isset($draft['email']) ? $draft['email'] : ''),
						$this->trim_to_empty(isset($draft['phone']) ? $draft['phone'] : ''),
						$this->trim_to_empty(isset($draft['birthday']) ? $draft['birthday'] : ''),
						$this->trim_to_empty(isset($draft['address']) ? $draft['address'] : ''),
						$this->trim_to_empty(isset($draft['city']) ? $draft['city'] : ''),
						$this->trim_to_empty(isset($draft['postalCode']) ? $draft['postalCode'] : ''),
						$this->trim_to_empty(isset($draft['country']) ? $draft['country'] : ''),
						$this->trim_to_empty(isset($draft['gender']) ? $draft['gender'] : ''),
						$this->trim_to_empty(isset($draft['semester']) ? $draft['semester'] : ''),
						$this->trim_to_empty(isset($draft['year']) ? $draft['year'] : ''),
						isset($draft['applicationRoute']) && 'postgraduate' === $draft['applicationRoute'] ? 'postgraduate' : 'standard',
						$this->trim_to_empty(isset($draft['programme']) ? $draft['programme'] : ''),
						$this->programme_label_from_code(isset($draft['programme']) ? $draft['programme'] : ''),
						$owner_identity['agencyName'],
						$owner_identity['consultantName'],
						$owner_identity['consultantEmail'],
						$owner_identity['consultantPhone'],
						$this->trim_to_null(isset($draft['submissionDate']) ? $draft['submissionDate'] : null),
						!empty($draft['tuitionAcknowledged']) ? 1 : 0,
						!empty($draft['offerTermsAcknowledged']) ? 1 : 0,
						!empty($draft['gdprAcknowledged']) ? 1 : 0,
						$next_is_test_data ? 1 : 0,
						$user['name'],
						$record_id,
					);

					$update_sql .= " AND updatedAt = %s";
					$args[] = $expected_version;

					$updated = $wpdb->query($wpdb->prepare($update_sql, $args));
					if (false === $updated) {
						throw new Exception('Unable to save the application details.');
					}
					if (0 === $updated) {
						throw new Exception(self::STALE_APPLICATION_ERROR);
					}

					if ($is_submitting_prepared_application) {
						$submission_update = array(
							'status' => $is_foundation_advancement ? 'acceptance-issued' : 'Under review',
							'workflowNote' => $is_foundation_advancement
								? $this->foundation_advancement_acceptance_pending_note()
								: $this->workflow_note_for_status('Under review'),
						);
						if ($is_foundation_advancement) {
							$submission_update['reviewerDecision'] = 'academically-cleared';
						}
						$status_written = $wpdb->update(
							$this->applications_table,
							$submission_update,
							array('id' => $record_id)
						);
						if (false === $status_written || 0 === $status_written) {
							throw new Exception('Unable to submit the application into the review queue.');
						}
					}

					$this->sync_document_checklist($record_id, isset($draft['documents']) ? (array) $draft['documents'] : array());

					$this->create_required_activity(
						$record_id,
						$user,
						$is_submitting_prepared_application ? 'workflow' : 'application',
						$is_foundation_advancement_submission
							? 'Foundation advancement ready for Acceptance Letter'
							: ($is_submitting_prepared_application ? 'Application submitted for review' : 'Application details corrected'),
						$is_submitting_prepared_application
							? ($is_foundation_advancement
								? 'The existing Foundation student was accepted by policy and routed directly to the Acceptance Letter queue without an Offer Letter or Payment Receipt.'
								: 'The completed application was submitted into the admissions review queue.')
							: 'Application data was updated without changing the current workflow stage.',
						'Unable to record the application activity.'
					);
				} else {
					if ($should_guard_passport) {
						if ($this->duplicate_passport_application_exists($next_normalized_passport)) {
							throw new Exception(self::DUPLICATE_PASSPORT_ERROR);
						}
					}
					$owner = $this->resolve_application_owner(
						$user,
						$assigned_agent_id,
						isset($draft['programme']) ? (string) $draft['programme'] : ''
					);
					$owner_identity = $this->authoritative_agency_contact(
						isset($owner['id']) ? (int) $owner['id'] : 0,
						array(
							'wordpressUsername' => isset($owner['username']) ? $owner['username'] : null,
							'wordpressEmail' => isset($owner['email']) ? $owner['email'] : null,
							'agencyName' => isset($owner['name']) ? $owner['name'] : '',
							'consultantEmail' => isset($owner['email']) ? $owner['email'] : null,
						),
						true
					);
					$identity_safe_draft = array_merge(
						$draft,
						array(
							'agencyName' => $owner_identity['agencyName'],
							'consultantEmail' => $owner_identity['consultantEmail'],
							'consultantName' => $owner_identity['consultantName'],
							'consultantPhone' => $owner_identity['consultantPhone'],
						)
					);

					$record_id = wp_generate_uuid4();
					$should_notify_review_submission = 'review' === $mode && $this->is_external_agent_user($user);
					if ($is_foundation_advancement) {
						$should_notify_review_submission = false;
					}
					$next_is_test_data = $this->resolve_application_test_data(
						$identity_safe_draft,
						$user,
						$requested_is_test_data
					);
					if ('review' === $mode) {
						$this->assert_review_submission_complete(
							$draft,
							$owner_identity,
							isset($owner['id']) ? (int) $owner['id'] : 0,
							null
						);
					}

					$inserted = $wpdb->insert(
						$this->applications_table,
						array(
							'id' => $record_id,
							'referenceCode' => $this->generate_reference_code(),
							'wordpressUserId' => (int) $owner['id'],
							'wordpressUsername' => $owner_identity['wordpressUsername'],
							'wordpressEmail' => $owner_identity['wordpressEmail'],
							'fullName' => $this->trim_to_empty(isset($draft['fullName']) ? $draft['fullName'] : ''),
							'passportNumber' => $this->trim_to_empty(isset($draft['passportNumber']) ? $draft['passportNumber'] : ''),
							'email' => $this->trim_to_empty(isset($draft['email']) ? $draft['email'] : ''),
							'phone' => $this->trim_to_empty(isset($draft['phone']) ? $draft['phone'] : ''),
							'birthday' => $this->trim_to_empty(isset($draft['birthday']) ? $draft['birthday'] : ''),
							'address' => $this->trim_to_empty(isset($draft['address']) ? $draft['address'] : ''),
							'city' => $this->trim_to_empty(isset($draft['city']) ? $draft['city'] : ''),
							'postalCode' => $this->trim_to_empty(isset($draft['postalCode']) ? $draft['postalCode'] : ''),
							'country' => $this->trim_to_empty(isset($draft['country']) ? $draft['country'] : ''),
							'gender' => $this->trim_to_empty(isset($draft['gender']) ? $draft['gender'] : ''),
							'semester' => $this->trim_to_empty(isset($draft['semester']) ? $draft['semester'] : ''),
							'year' => $this->trim_to_empty(isset($draft['year']) ? $draft['year'] : ''),
							'applicationRoute' => isset($draft['applicationRoute']) && 'postgraduate' === $draft['applicationRoute'] ? 'postgraduate' : 'standard',
							'programmeCode' => $this->trim_to_empty(isset($draft['programme']) ? $draft['programme'] : ''),
							'programmeLabel' => $this->programme_label_from_code(isset($draft['programme']) ? $draft['programme'] : ''),
							'agencyName' => $owner_identity['agencyName'],
							'consultantName' => $owner_identity['consultantName'],
							'consultantEmail' => $owner_identity['consultantEmail'],
							'consultantPhone' => $owner_identity['consultantPhone'],
							'submissionDate' => $this->trim_to_null(isset($draft['submissionDate']) ? $draft['submissionDate'] : null),
							'tuitionAcknowledged' => !empty($draft['tuitionAcknowledged']) ? 1 : 0,
							'offerTermsAcknowledged' => !empty($draft['offerTermsAcknowledged']) ? 1 : 0,
							'gdprAcknowledged' => !empty($draft['gdprAcknowledged']) ? 1 : 0,
							'isTestData' => $next_is_test_data ? 1 : 0,
							'reviewerDecision' => $is_foundation_advancement && 'review' === $mode ? 'academically-cleared' : 'pending',
							'status' => $status,
							'workflowNote' => $is_foundation_advancement && 'review' === $mode
								? $this->foundation_advancement_acceptance_pending_note()
								: $this->workflow_note_for_status($status),
							'lastUpdatedByName' => $user['name'],
							'source' => self::DEFAULT_SOURCE,
							'createdAt' => current_time('mysql', true),
							'updatedAt' => current_time('mysql', true),
						)
					);
					if (false === $inserted || 0 === $inserted) {
						throw new Exception('Unable to create the application.');
					}

					$this->sync_document_checklist($record_id, isset($draft['documents']) ? (array) $draft['documents'] : array());

					$this->create_required_activity(
						$record_id,
						$user,
						'review' === $mode ? 'workflow' : 'application',
						$is_foundation_advancement && 'review' === $mode
							? 'Foundation advancement ready for Acceptance Letter'
							: ('review' === $mode ? 'Application submitted for review' : 'Application created'),
						'review' === $mode
							? ($is_foundation_advancement
								? 'The existing Foundation student was accepted by policy and routed directly to the Acceptance Letter queue without an Offer Letter or Payment Receipt.'
								: 'A new application was submitted into the review queue from the intake form.')
							: 'A new admissions case was created from the desktop intake form.',
						'Unable to record the application activity.'
					);
				}

				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the application save transaction.');
				}
			} catch (Exception $error) {
				$wpdb->query('ROLLBACK');
				throw $error;
			} finally {
				if (null !== $passport_lock_name) {
					$this->release_passport_duplicate_lock($passport_lock_name);
				}
			}

			$application = $this->get_detailed_application_record($record_id);

			if ($this->should_send_review_submission_alert($application, $user, $should_notify_review_submission)) {
				$this->send_application_activity_alert($application, $user, 'new-application-submitted');
			}

			return array(
				'id' => $record_id,
				'application' => $this->to_board_application(
					array_merge(
						$application,
						array(
							'documentCount' => count($application['documents']),
							'readyDocumentCount' => count(
								array_filter(
									$application['documents'],
									function ($document) {
										return !empty($document['isReady']);
									}
								)
							),
						)
					)
				),
				'caseRecord' => $this->to_admission_case($application),
			);
		}

		private function update_admission_application_workflow($params) {
			global $wpdb;

			$user = $params['user'];
			$application_id = $params['applicationId'];
			$expected_version = $this->iso_to_mysql_datetime($params['expectedUpdatedAt']);
			if (!$expected_version) {
				throw new Exception('Application version is required.');
			}
			$status = $this->normalize_status($params['status']);
			$existing = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$this->applications_table} WHERE id = %s LIMIT 1",
					$application_id
				),
				ARRAY_A
			);

			if (!$existing) {
				throw new Exception('Application not found.');
			}
			if (('trashed' === $status || 'trashed' === $existing['status']) && !$this->is_admin_user($user)) {
				throw new Exception('Only an administrator can move applications to or restore them from Trash.');
			}

			if (!$this->can_access_application($existing, $user)) {
				throw new Exception('You are not allowed to update this application.');
			}

			$is_foundation_advancement = $this->is_foundation_advancement_programme(
				isset($existing['programmeCode']) ? (string) $existing['programmeCode'] : ''
			);
			$existing_status_key = $this->canonical_status_key((string) $existing['status']);
			$target_status_key = $this->canonical_status_key((string) $status);
			$can_manage_foundation_advancement = $is_foundation_advancement
				&& $this->can_manage_foundation_advancement($user);

			if (
				$is_foundation_advancement
				&& (
					in_array($existing_status_key, array('profile-preparation', 'acceptance-issued'), true)
					|| 'acceptance-issued' === $target_status_key
				)
				&& !$can_manage_foundation_advancement
			) {
				throw new Exception('You do not have permission to manage this Foundation advancement workflow.');
			}
			if (
				$is_foundation_advancement
				&& 'profile-preparation' === $existing_status_key
				&& !in_array($target_status_key, array('profile-preparation', 'trashed'), true)
			) {
				throw new Exception('Submit the Foundation advancement intake form so required fields are validated and direct acceptance is audited.');
			}
			if (
				$is_foundation_advancement
				&& 'trashed' === $existing_status_key
				&& 'pending' === strtolower(trim((string) ($existing['reviewerDecision'] ?? '')))
				&& !in_array($target_status_key, array('profile-preparation', 'trashed'), true)
			) {
				throw new Exception('Restore the unsubmitted Foundation advancement draft to preparation before submitting it so required fields are validated.');
			}
			if (
				$is_foundation_advancement
				&& 'trashed' === $existing_status_key
				&& 'rejected' === strtolower(trim((string) ($existing['reviewerDecision'] ?? '')))
				&& 'trashed' !== $target_status_key
			) {
				throw new Exception('A rejected Foundation advancement case cannot be reopened through the generic workflow.');
			}
			if (
				$is_foundation_advancement
				&& 'rejected' === $existing_status_key
				&& !in_array($target_status_key, array('rejected', 'trashed'), true)
			) {
				throw new Exception('A rejected Foundation advancement case cannot be reopened through the generic workflow.');
			}
			if (
				$is_foundation_advancement
				&& 'profile-preparation' === $target_status_key
				&& 'profile-preparation' !== $existing_status_key
				&& !(
					'trashed' === $existing_status_key
					&& 'pending' === strtolower(trim((string) ($existing['reviewerDecision'] ?? '')))
				)
			) {
				throw new Exception('A submitted Foundation advancement case cannot return to profile preparation.');
			}
			if (
				$is_foundation_advancement
				&& 'acceptance-issued' === $target_status_key
				&& 'acceptance-issued' !== $existing_status_key
				&& 'academically-cleared' !== strtolower(trim((string) ($existing['reviewerDecision'] ?? '')))
			) {
				throw new Exception('Only an academically cleared Foundation advancement case can be restored to Acceptance.');
			}
			if (
				$is_foundation_advancement
				&& in_array($target_status_key, array('review-pending', 'offer-issued', 'prepayment-pending'), true)
			) {
				throw new Exception('Foundation advancement applications skip academic review, Offer Letter, and payment workflow stages.');
			}

			$can_advance_owned_foundation_case_to_migration = $can_manage_foundation_advancement
				&& 'acceptance-issued' === $existing_status_key
				&& 'migration-documents' === $target_status_key;
			if (
				$is_foundation_advancement
				&& in_array(
					$target_status_key,
					array('migration-documents', 'entry-permit-processing', 'arrival-immigration', 'enrollment-complete'),
					true
				)
				&& $target_status_key !== $existing_status_key
				&& !$this->generated_admission_letter_exists($application_id, 'acceptance-letter')
			) {
				throw new Exception('Generate the Foundation advancement Acceptance Letter before moving the case into Migration or a later workflow stage.');
			}
			if (!$this->can_manage_workflow_status($user, $status) && !$can_advance_owned_foundation_case_to_migration) {
				throw new Exception(
					$is_foundation_advancement
						? 'You do not have permission to manage this Foundation advancement workflow.'
						: 'You do not have permission to move this application to the requested stage.'
				);
			}
			if (
				$existing_status_key !== $target_status_key
				&& $this->is_active_admissions_status_key($target_status_key)
			) {
				$owner_identity = $this->authoritative_agency_contact(
					isset($existing['wordpressUserId']) ? (int) $existing['wordpressUserId'] : 0,
					$existing,
					true
				);
				$this->assert_review_submission_complete(
					$this->application_record_to_review_draft($existing),
					$owner_identity,
					isset($existing['wordpressUserId']) ? (int) $existing['wordpressUserId'] : 0,
					$application_id
				);
			}
			if ('rejected' === $status) {
				throw new Exception('Use the Rejected assessment action and enter the required standalone rejection reason.');
			}
			$is_foundation_acceptance_target = $is_foundation_advancement
				&& 'acceptance-issued' === $target_status_key;
			if ($is_foundation_acceptance_target) {
				$next_note = $this->generated_admission_letter_exists($application_id, 'acceptance-letter')
					? $this->foundation_advancement_acceptance_issued_note()
					: $this->foundation_advancement_acceptance_pending_note();
			} else {
				$next_note = $this->trim_to_null($params['note']);
				$next_note = $next_note ? $next_note : $this->workflow_note_for_status($status);
			}
			$update_sql = "
				UPDATE {$this->applications_table}
				SET
					status = %s,
					workflowNote = %s,
					lastUpdatedByName = %s,
					updatedAt = CURRENT_TIMESTAMP(3)
				WHERE id = %s
			";
			$args = array($status, $next_note, $user['name'], $application_id);
			$activity_source = $existing;
			$stale_command_ignored = false;
			$target_applied = false;

			$update_sql .= " AND updatedAt = %s";
			$args[] = $expected_version;
			$is_acceptance_target = 'acceptance-issued' === $this->canonical_status_key($status);

			if ($is_acceptance_target) {
				if (false === $wpdb->query('START TRANSACTION')) {
					throw new Exception('Unable to start the acceptance workflow update.');
				}
				try {
					$locked_application = $this->get_authorized_application_base($application_id, $user, true);
					if ((string) $locked_application['updatedAt'] !== (string) $expected_version) {
						throw new Exception(self::STALE_APPLICATION_ERROR);
					}
					$activity_source = $locked_application;
					if (
						'acceptance-issued' !== $this->canonical_status_key((string) $locked_application['status'])
						&& !$is_foundation_advancement
					) {
						$this->assert_bank_transaction_confirmation_available($application_id, true);
					}

					$updated = $wpdb->query($wpdb->prepare($update_sql, $args));
					if (false === $updated) {
						throw new Exception('Unable to save the admissions workflow stage.');
					}
					if (0 === $updated) {
						throw new Exception(self::STALE_APPLICATION_ERROR);
					}
					if (false === $wpdb->query('COMMIT')) {
						throw new Exception('Unable to commit the acceptance workflow update.');
					}
					$target_applied = true;
				} catch (Throwable $error) {
					$wpdb->query('ROLLBACK');
					throw $error;
				}
			} else {
				$updated = $wpdb->query($wpdb->prepare($update_sql, $args));

				if (false === $updated) {
					throw new Exception('Unable to save the admissions workflow stage.');
				}
			}

			if (!$is_acceptance_target && 0 === $updated) {
				$fresh = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id, wordpressUserId, status, workflowNote, updatedAt FROM {$this->applications_table} WHERE id = %s LIMIT 1",
						$application_id
					),
					ARRAY_A
				);

				if (!$fresh) {
					throw new Exception('Application not found.');
				}

				$activity_source = $fresh;

				// Never replay a workflow command after its optimistic version has
				// gone stale. Return the authoritative case as a no-op and require a
				// deliberate action from the refreshed state.
				$stale_command_ignored = true;
			} elseif (!$is_acceptance_target) {
				$target_applied = $updated > 0;
			}

			$status_changed = $target_applied && (string) $activity_source['status'] !== (string) $status;
			$note_changed = $target_applied && (string) $activity_source['workflowNote'] !== (string) $next_note;

			if ($status_changed || $note_changed) {
				$this->create_activity(
					$application_id,
					$user,
					$status_changed ? 'workflow' : 'note',
					$status_changed ? "Stage moved to {$status}" : 'Workflow note updated',
					$next_note
				);
			}

			$application = $this->get_detailed_application_record($application_id);

			if (
				!$stale_command_ignored
				&& (!$application || !isset($application['status']) || $status !== (string) $application['status'])
			) {
				throw new Exception('The admissions workflow stage was not saved. Refresh and try again.');
			}

			if (!$stale_command_ignored && ($status_changed || $note_changed)) {
				if (!$is_foundation_acceptance_target) {
					// Workflow email is a post-save side effect. Delivery or audit failure
					// must never replay or roll back the authoritative stage transition.
					$this->run_workflow_notification_delivery(
						$application,
						'workflow notification orchestration',
						function () use ($application, $user, $status_changed, $note_changed, $status, $next_note) {
							return $this->send_workflow_notifications(
								$application,
								$user,
								$status_changed,
								$note_changed,
								$status,
								$next_note
							);
						}
					);
				}
			}

			return array(
				'id' => $application_id,
				'application' => $this->to_board_application(
					array_merge(
						$application,
						array(
							'documentCount' => count($application['documents']),
							'readyDocumentCount' => count(
								array_filter(
									$application['documents'],
									function ($document) {
										return !empty($document['isReady']);
									}
								)
							),
						)
					)
				),
				'caseRecord' => $this->to_admission_case($application),
				'stageChanged' => $status_changed,
				'staleCommandIgnored' => $stale_command_ignored,
			);
		}

		private function update_admission_application_operations($params) {
			global $wpdb;

			$user = $params['user'];
			$application_id = $params['applicationId'];
			$expected_version = $this->iso_to_mysql_datetime($params['expectedUpdatedAt']);
			if (!$expected_version) {
				throw new Exception('Application version is required.');
			}
			$existing = $wpdb->get_row(
				$wpdb->prepare("SELECT * FROM {$this->applications_table} WHERE id = %s LIMIT 1", $application_id),
				ARRAY_A
			);

			if (!$existing) {
				throw new Exception('Application not found.');
			}

			$draft = isset($params['draft']) ? (array) $params['draft'] : array();
			if (empty($draft)) {
				throw new Exception('No operational fields were provided.');
			}
			$assessment_message_kind = isset($params['assessmentMessageKind'])
				? sanitize_key((string) $params['assessmentMessageKind'])
				: '';
			$assessment_message = isset($params['assessmentMessage'])
				? trim((string) $params['assessmentMessage'])
				: '';
			$assessment_message_id = isset($params['assessmentMessageId'])
				? trim((string) $params['assessmentMessageId'])
				: '';
			$dedicated_assessment_message = !empty($params['dedicatedAssessmentMessage'])
				|| !empty($params['dedicatedReviewRejection']);
			if (
				('' !== $assessment_message_kind || '' !== $assessment_message || '' !== $assessment_message_id)
				&& (
					!in_array($assessment_message_kind, array('pending', 'rejected'), true)
					|| '' === $assessment_message
					|| '' === $assessment_message_id
				)
			) {
				throw new Exception('Assessment message history details are invalid.');
			}

			$this->assert_operations_patch_authorized($draft, $user);
			if (
				array_key_exists('reviewerDecision', $draft)
				&& !in_array($draft['reviewerDecision'], $this->reviewer_decisions, true)
			) {
				throw new Exception('Invalid reviewer decision.');
			}
			if (
				array_key_exists('reviewerDecision', $draft)
				&& 'rejected' === (string) $draft['reviewerDecision']
				&& empty($params['dedicatedReviewRejection'])
			) {
				throw new Exception('Use the Rejected assessment action and enter the required standalone rejection reason.');
			}
			$existing_status = $this->canonical_status_key((string) $existing['status']);
			$is_foundation_advancement = $this->is_foundation_advancement_programme(
				isset($existing['programmeCode']) ? (string) $existing['programmeCode'] : ''
			);
			$normalized = $this->normalize_operations_draft($draft, $existing_status);
			if ($is_foundation_advancement) {
				$is_dedicated_rejection = !empty($params['dedicatedReviewRejection'])
					&& 'rejected' === $assessment_message_kind
					&& 'academically-cleared' === (string) $existing['reviewerDecision']
					&& !in_array($existing_status, array('rejected', 'trashed'), true);
				if ($is_dedicated_rejection) {
					$required_reviewer_decision = 'rejected';
				} elseif ('profile-preparation' === $existing_status) {
					$required_reviewer_decision = 'pending';
				} elseif ('rejected' === $existing_status) {
					$required_reviewer_decision = 'rejected';
				} elseif ('trashed' === $existing_status) {
					$required_reviewer_decision = (string) $existing['reviewerDecision'];
				} else {
					$required_reviewer_decision = 'academically-cleared';
				}

				if (
					array_key_exists('reviewerDecision', $normalized)
					&& $required_reviewer_decision !== (string) $normalized['reviewerDecision']
				) {
					throw new Exception('Foundation advancement review state is managed by its direct-acceptance workflow and cannot be changed here.');
				}
				$normalized['reviewerDecision'] = $required_reviewer_decision;
			}
			$requires_bank_confirmation = array_key_exists('paymentStatus', $normalized)
				&& in_array((string) $normalized['paymentStatus'], array('receipt-received', 'cleared'), true)
				&& !in_array((string) $existing['paymentStatus'], array('receipt-received', 'cleared'), true);
			$next_reviewer_decision = array_key_exists('reviewerDecision', $normalized)
				? (string) $normalized['reviewerDecision']
				: (string) $existing['reviewerDecision'];
			$next_status = $existing_status;

			if (
				'rejected' === $next_reviewer_decision
				&& (
					'review-pending' === $existing_status
					|| !empty($params['dedicatedReviewRejection'])
				)
			) {
				$next_status = 'rejected';
				if (!array_key_exists('workflowNote', $draft)) {
					$normalized['workflowNote'] = $this->workflow_note_for_status('rejected');
				}
			} elseif (
				'rejected' === $existing_status
				&& array_key_exists('reviewerDecision', $draft)
				&& 'rejected' !== $next_reviewer_decision
			) {
				$next_status = 'review-pending';
				if (!array_key_exists('workflowNote', $draft)) {
					$normalized['workflowNote'] = 'Application has been submitted and is waiting for admissions assessment and document verification.';
				}
			}
			if (
				(
					!$this->is_active_admissions_status_key($existing_status)
					&& $this->is_active_admissions_status_key($next_status)
				)
				|| (
					array_key_exists('reviewerDecision', $normalized)
					&& in_array($next_reviewer_decision, array('academically-cleared', 'conditional-offer'), true)
				)
			) {
				$owner_identity = $this->authoritative_agency_contact(
					isset($existing['wordpressUserId']) ? (int) $existing['wordpressUserId'] : 0,
					$existing,
					true
				);
				$this->assert_review_submission_complete(
					$this->application_record_to_review_draft($existing),
					$owner_identity,
					isset($existing['wordpressUserId']) ? (int) $existing['wordpressUserId'] : 0,
					$application_id
				);
			}
			$status_changed = $next_status !== $existing_status;
			if (
				('pending' === $assessment_message_kind && ('review-pending' !== $next_status || 'hold' !== $next_reviewer_decision))
				|| ('rejected' === $assessment_message_kind && ('rejected' !== $next_status || 'rejected' !== $next_reviewer_decision))
			) {
				throw new Exception('Assessment message history does not match the review outcome.');
			}

			$set_parts = array('status = %s');
			$args = array($next_status);
			foreach ($this->application_operations_column_map() as $field => $definition) {
				if (!array_key_exists($field, $normalized)) {
					continue;
				}
				if (null === $normalized[$field]) {
					$set_parts[] = $definition[0] . ' = NULL';
				} else {
					$set_parts[] = $definition[0] . ' = ' . $definition[1];
					$args[] = $normalized[$field];
				}
			}

			$set_parts[] = 'lastUpdatedByName = %s';
			$args[] = $user['name'];
			$set_parts[] = 'updatedAt = CURRENT_TIMESTAMP(3)';
			$update_sql = "UPDATE {$this->applications_table} SET " . implode(', ', $set_parts) . ' WHERE id = %s';
			$args[] = $application_id;

			if ($expected_version) {
				$update_sql .= " AND updatedAt = %s";
				$args[] = $expected_version;
			}

			$detail_parts = array();
			if ((string) $existing['reviewerDecision'] !== $next_reviewer_decision) {
				$detail_parts[] = 'review ' . $existing['reviewerDecision'] . ' -> ' . $next_reviewer_decision;
			}
			if ($status_changed) {
				$detail_parts[] = 'stage ' . $existing_status . ' -> ' . $next_status;
			}
			if (array_key_exists('paymentStatus', $normalized) && $existing['paymentStatus'] !== $normalized['paymentStatus']) {
				$detail_parts[] = 'payment ' . $existing['paymentStatus'] . ' -> ' . $normalized['paymentStatus'];
			}
			if (array_key_exists('permitStatus', $normalized) && $existing['permitStatus'] !== $normalized['permitStatus']) {
				$detail_parts[] = 'permit ' . $existing['permitStatus'] . ' -> ' . $normalized['permitStatus'];
			}
			if (array_key_exists('enrollmentStatus', $normalized) && $existing['enrollmentStatus'] !== $normalized['enrollmentStatus']) {
				$detail_parts[] = 'enrollment ' . $existing['enrollmentStatus'] . ' -> ' . $normalized['enrollmentStatus'];
			}

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start the application update.');
			}

			try {
				$locked_application = $this->get_authorized_application_base($application_id, $user, true);
				if ((string) $locked_application['updatedAt'] !== (string) $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				if ($requires_bank_confirmation) {
					$this->assert_bank_transaction_confirmation_available($application_id, true);
				}
				$updated = $wpdb->query($wpdb->prepare($update_sql, $args));
				if (false === $updated) {
					throw new Exception('Unable to save the application details. Refresh and try again.');
				}
				if (0 === $updated && $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				if (
					!empty($params['dedicatedReviewRejection'])
					&& 'rejected' === $next_status
					&& 'rejected' === $next_reviewer_decision
				) {
					$this->release_offer_reservation_audit_for_rejection(
						$application_id,
						$assessment_message,
						$user
					);
				}

				$this->upsert_partial_operations_record(
					$this->commission_records_table,
					$application_id,
					$normalized,
					$this->commission_operations_column_map(),
					array('status' => 'not-applicable', 'currency' => 'EUR'),
					'commission'
				);
				$this->upsert_partial_operations_record(
					$this->refund_records_table,
					$application_id,
					$normalized,
					$this->refund_operations_column_map(),
					array('status' => 'none', 'currency' => 'EUR'),
					'refund'
				);

				$written_state = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT status, reviewerDecision, workflowNote, updatedAt FROM {$this->applications_table} WHERE id = %s LIMIT 1",
						$application_id
					),
					ARRAY_A
				);
				if (
					!$written_state
					|| $next_status !== $this->canonical_status_key((string) $written_state['status'])
					|| $next_reviewer_decision !== (string) $written_state['reviewerDecision']
				) {
					throw new Exception('The application review outcome was not saved. Refresh and try again.');
				}

				if ($assessment_message_kind) {
					$this->create_required_assessment_message_history(
						$application_id,
						$user,
						$assessment_message_kind,
						$assessment_message,
						array_merge($existing, $written_state),
						$assessment_message_id
					);
				}

				if ($status_changed) {
					$this->create_required_activity(
						$application_id,
						$user,
						'workflow',
						'rejected' === $next_status ? 'Case closed as rejected' : 'Case reopened for review',
						!empty($normalized['reviewSummary'])
							? $normalized['reviewSummary']
							: (isset($normalized['workflowNote']) ? $normalized['workflowNote'] : $existing['workflowNote']),
						'Unable to record the review workflow activity.'
					);
				}

				$this->create_required_activity(
					$application_id,
					$user,
					'operations',
					'Operational details updated',
					!empty($detail_parts) ? implode(', ', $detail_parts) : 'Review, offer, finance, permit, or enrollment fields were updated.',
					'Unable to record the operational update activity.'
				);

				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the application update.');
				}
			} catch (Exception $write_error) {
				$wpdb->query('ROLLBACK');
				error_log('MC Admissions operations update failed: ' . $write_error->getMessage());
				throw $write_error;
			}

			$authoritative_review = null;
			try {
				$authoritative_review = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id, referenceCode, wordpressUserId, wordpressUsername, wordpressEmail, fullName, email, agencyName, consultantName, consultantEmail, consultantPhone, isTestData, status, reviewerDecision, workflowNote, lastUpdatedByName, updatedAt FROM {$this->applications_table} WHERE id = %s LIMIT 1",
						$application_id
					),
					ARRAY_A
				);
			} catch (Throwable $authoritative_read_error) {
				if (!$dedicated_assessment_message) {
					throw $authoritative_read_error;
				}
				error_log(
					'MC Admissions could not reload the committed review state for application '
					. $application_id . ': ' . $authoritative_read_error->getMessage()
				);
			}
			if (
				!$authoritative_review
				|| $next_status !== $this->canonical_status_key((string) $authoritative_review['status'])
				|| $next_reviewer_decision !== (string) $authoritative_review['reviewerDecision']
			) {
				if (!$dedicated_assessment_message) {
					throw new Exception('The application review outcome was not saved. Refresh and try again.');
				}
				$authoritative_review = array_merge(
					$existing,
					$normalized,
					(array) $written_state,
					array(
						'id' => $application_id,
						'status' => $next_status,
						'reviewerDecision' => $next_reviewer_decision,
						'lastUpdatedByName' => $user['name'],
					)
				);
			}

			if (
				'rejected' === $next_status
				&& 'rejected' === $next_reviewer_decision
				&& empty($params['suppressReviewRejectionNotification'])
			) {
				$this->send_review_rejection_notification($authoritative_review, $user);
			}

			$fallback_application = array_merge(
				$existing,
				$normalized,
				$authoritative_review,
				array(
					'status' => $next_status,
					'reviewerDecision' => $next_reviewer_decision,
					'documents' => array(),
					'activities' => array(),
					'communications' => array(),
					'generatedLetters' => array(),
					'letterDrafts' => array(),
					'commissionRecords' => array(),
					'refundRecords' => array(),
					'paymentTransactions' => array(),
					'migrationCase' => null,
					'immigrationCase' => null,
				)
			);
			$application = null;
			try {
				$application = $this->get_detailed_application_record($application_id);
				if (
					$next_status !== $this->canonical_status_key((string) $application['status'])
					|| $next_reviewer_decision !== (string) $application['reviewerDecision']
				) {
					throw new Exception('The post-commit case read did not match the committed review outcome.');
				}
			} catch (Throwable $reload_error) {
				if (!$dedicated_assessment_message) {
					throw $reload_error;
				}
				error_log(
					'MC Admissions could not reload the committed operations result for application '
					. $application_id . ': ' . $reload_error->getMessage()
				);
				$application = $fallback_application;
			}

			try {
				return $this->to_admission_case($application);
			} catch (Throwable $identity_error) {
				if (!$dedicated_assessment_message) {
					throw $identity_error;
				}
				error_log(
					'MC Admissions could not refresh agency identity while returning the committed operations result for application '
					. $application_id . ': ' . $identity_error->getMessage()
				);
				return $this->to_admission_case($fallback_application, false);
			}
		}

		private function send_pending_review_message($params) {
			$user = $params['user'];
			$application_id = (string) $params['applicationId'];
			$message = trim((string) $params['message']);
			$assessment_message_id = wp_generate_uuid4();
			$existing = $this->get_authorized_application_base($application_id, $user);

			if ('review-pending' !== $this->canonical_status_key((string) $existing['status'])) {
				throw new Exception('Only an application awaiting review can be kept pending with an agent message.');
			}

			$application = $this->update_admission_application_operations(
				array(
					'applicationId' => $application_id,
					'draft' => array('reviewerDecision' => 'hold'),
					'expectedUpdatedAt' => $params['expectedUpdatedAt'],
					'user' => $user,
					'dedicatedAssessmentMessage' => true,
					'assessmentMessageKind' => 'pending',
					'assessmentMessage' => $message,
					'assessmentMessageId' => $assessment_message_id,
				)
			);
			$notification_application = array_merge(
				$existing,
				$application,
				array(
					'id' => $application_id,
					'status' => 'review-pending',
					'isTestData' => !empty($existing['isTestData']) ? 1 : 0,
				)
			);
			$delivery_result = $this->send_pending_review_message_notification(
				$notification_application,
				$user,
				$message,
				$assessment_message_id
			);
			$application = $this->attach_assessment_message_history($application, $application_id, $user);

			return array(
				'application' => $application,
				'delivery' => array(
					'ok' => !empty($delivery_result['ok']),
					'skipped' => !empty($delivery_result['skipped']),
					'sentCount' => count(isset($delivery_result['sent']) ? (array) $delivery_result['sent'] : array()),
					'failedCount' => count(isset($delivery_result['failed']) ? (array) $delivery_result['failed'] : array()),
					'error' => isset($delivery_result['error']) ? $delivery_result['error'] : null,
				),
				'audit' => isset($delivery_result['audit'])
					? $delivery_result['audit']
					: array(
						'ok' => false,
						'skipped' => false,
						'communicationRecorded' => false,
						'activityRecorded' => false,
						'error' => 'Email delivery audit result is unavailable.',
					),
			);
		}

		private function reject_review_application($params) {
			$user = $params['user'];
			$application_id = (string) $params['applicationId'];
			$reason = trim((string) $params['reason']);
			$assessment_message_id = wp_generate_uuid4();
			$existing = $this->get_authorized_application_base($application_id, $user);

			$existing_status = $this->canonical_status_key((string) $existing['status']);
			$is_preparation_draft = 'profile-preparation' === $existing_status;
			$is_review_stage = 'review-pending' === $existing_status;
			$is_accepted_active_case = 'academically-cleared' === (string) $existing['reviewerDecision']
				&& !in_array($existing_status, array('rejected', 'trashed'), true);
			if (!$is_preparation_draft && !$is_review_stage && !$is_accepted_active_case) {
				throw new Exception('Only a preparation draft, an application awaiting review, or an active academically-cleared application can be rejected.');
			}

			$application = $this->update_admission_application_operations(
				array(
					'applicationId' => $application_id,
					'draft' => array('reviewerDecision' => 'rejected'),
					'expectedUpdatedAt' => $params['expectedUpdatedAt'],
					'user' => $user,
					'suppressReviewRejectionNotification' => true,
					'dedicatedReviewRejection' => true,
					'assessmentMessageKind' => 'rejected',
					'assessmentMessage' => $reason,
					'assessmentMessageId' => $assessment_message_id,
				)
			);
			if (
				'rejected' !== $this->canonical_status_key((string) $application['stageKey'])
				|| 'rejected' !== (string) $application['reviewerDecision']
			) {
				throw new Exception('The application rejection was not saved. Refresh and try again.');
			}
			$notification_application = array_merge(
				$existing,
				$application,
				array(
					'id' => $application_id,
					'status' => 'rejected',
					'isTestData' => !empty($existing['isTestData']) ? 1 : 0,
				)
			);

			$delivery_result = $this->send_review_rejection_notification(
				$notification_application,
				$user,
				$reason,
				false,
				$assessment_message_id
			);
			$application = $this->attach_assessment_message_history($application, $application_id, $user);

			return array(
				'application' => $application,
				'delivery' => array(
					'ok' => !empty($delivery_result['ok']),
					'skipped' => !empty($delivery_result['skipped']),
					'sentCount' => count(isset($delivery_result['sent']) ? (array) $delivery_result['sent'] : array()),
					'failedCount' => count(isset($delivery_result['failed']) ? (array) $delivery_result['failed'] : array()),
					'error' => isset($delivery_result['error']) ? $delivery_result['error'] : null,
				),
				'audit' => isset($delivery_result['audit'])
					? $delivery_result['audit']
					: array(
						'ok' => false,
						'skipped' => false,
						'communicationRecorded' => false,
						'activityRecorded' => false,
						'error' => 'Email delivery audit result is unavailable.',
					),
			);
		}

		private function upload_admission_document($params) {
			global $wpdb;

			$user = $params['user'];
			$application_id = $params['applicationId'];
			$document_type = $params['documentType'];
			$file_name = $params['fileName'];
			$mime_type = $params['mimeType'];
			$file_path = $params['filePath'];
			$file_size = (int) $params['fileSize'];
			$expected_updated_at = isset($params['expectedUpdatedAt']) ? trim((string) $params['expectedUpdatedAt']) : '';
			$expected_version = '' !== $expected_updated_at
				? $this->iso_to_mysql_datetime($expected_updated_at)
				: null;

			$preflight_application = $this->get_authorized_application_base($application_id, $user);
			if (null === $expected_version) {
				// Desktop releases before v0.5.60 did not send an upload CAS token.
				// Pin the authoritative pre-upload revision instead; the locked recheck
				// below still rejects any mutation that occurs while M365 stores the file.
				$expected_version = isset($preflight_application['updatedAt'])
					? trim((string) $preflight_application['updatedAt'])
					: '';
				if ('' === $expected_version) {
					throw new Exception('The current application version is unavailable. Refresh and try again.');
				}
			}
			if ((string) $preflight_application['updatedAt'] !== (string) $expected_version) {
				throw new Exception(self::STALE_APPLICATION_ERROR);
			}
			$should_notify_agent_document_upload = false;

			if (!isset($this->document_requirements[$document_type])) {
				throw new Exception('Unknown document type.');
			}

			if (!$this->can_upload_admission_document($user, $document_type)) {
				throw new Exception('You do not have permission to upload this document type.');
			}

			if ($file_size <= 0 || !file_exists($file_path)) {
				throw new Exception('Uploaded file is empty.');
			}

			if ($file_size > 15 * 1024 * 1024) {
				throw new Exception('Document uploads are limited to 15 MB.');
			}
			if ('bankTransactionConfirmation' === $document_type) {
				$this->assert_bank_transaction_confirmation_pdf($file_name, $mime_type, $file_path);
				// Browsers sometimes report a genuine PDF as blank or generic binary.
				// The extension and file signature above are authoritative; persist the
				// canonical MIME so subsequent readiness checks remain deterministic.
				$mime_type = 'application/pdf';
			}

			$existing = $wpdb->get_row(
				$wpdb->prepare(
					"
					SELECT id, storageDriveId, storageItemId
					FROM {$this->documents_table}
					WHERE applicationId = %s AND type = %s
					LIMIT 1
					",
					$application_id,
					$document_type
				),
				ARRAY_A
			);

			$stored_file = $this->store_document_file($application_id, $document_type, $file_name, $mime_type, $file_path);
			$document_id = !empty($existing['id']) ? $existing['id'] : wp_generate_uuid4();
			$uploaded_url = $this->build_document_file_url($application_id, $document_id);
			$uploaded_at = gmdate('c');

			if (false === $wpdb->query('START TRANSACTION')) {
				$this->delete_document_file($stored_file['storageDriveId'], $stored_file['storageItemId']);
				throw new Exception('Unable to start the document upload transaction.');
			}

			try {
				$application_at_upload = $this->get_authorized_application_base($application_id, $user, true);
				if ((string) $application_at_upload['updatedAt'] !== (string) $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				$should_notify_agent_document_upload = $this->should_send_post_submission_agent_document_alert(
					$application_at_upload,
					$user
				);

				$application_sql = "UPDATE {$this->applications_table} SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3) WHERE id = %s";
				$application_args = array($user['name'], $application_id);
				$application_sql .= ' AND updatedAt = %s';
				$application_args[] = $expected_version;

				$application_written = $wpdb->query($wpdb->prepare($application_sql, $application_args));
				if (false === $application_written) {
					throw new Exception('Unable to update the application before the document upload.');
				}
				if (0 === $application_written) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}

				$document_written = $wpdb->query(
					$wpdb->prepare(
						"
						INSERT INTO {$this->documents_table}
							(id, applicationId, type, label, isReady, assessmentStatus, assessmentRemark, assessedAt, assessedByName, uploadedUrl, storedFilename, storageProvider, storageDriveId, storageItemId, storagePath, storageWebUrl, originalName, mimeType, fileSizeBytes, uploadedAt, uploadedByName, createdAt, updatedAt)
						VALUES
							(%s, %s, %s, %s, 1, 'pending', NULL, NULL, NULL, %s, %s, 'microsoft-365', %s, %s, %s, %s, %s, %s, %d, %s, %s, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3))
						ON DUPLICATE KEY UPDATE
							label = VALUES(label),
							isReady = VALUES(isReady),
							assessmentStatus = 'pending',
							assessmentRemark = NULL,
							assessedAt = NULL,
							assessedByName = NULL,
							uploadedUrl = VALUES(uploadedUrl),
							storedFilename = VALUES(storedFilename),
							storageProvider = VALUES(storageProvider),
							storageDriveId = VALUES(storageDriveId),
							storageItemId = VALUES(storageItemId),
							storagePath = VALUES(storagePath),
							storageWebUrl = VALUES(storageWebUrl),
							originalName = VALUES(originalName),
							mimeType = VALUES(mimeType),
							fileSizeBytes = VALUES(fileSizeBytes),
							uploadedAt = VALUES(uploadedAt),
							uploadedByName = VALUES(uploadedByName),
							updatedAt = CURRENT_TIMESTAMP(3)
						",
						$document_id,
						$application_id,
						$document_type,
						$this->document_requirements[$document_type],
						$uploaded_url,
						$stored_file['storedFilename'],
						$stored_file['storageDriveId'],
						$stored_file['storageItemId'],
						$stored_file['storagePath'],
						$stored_file['storageWebUrl'],
						$file_name,
						$mime_type,
						$file_size,
						$uploaded_at,
						$user['name']
					)
				);
				if (false === $document_written) {
					throw new Exception('Unable to save the uploaded document record.');
				}

				$this->create_required_activity(
					$application_id,
					$user,
					$should_notify_agent_document_upload ? self::NOTIFICATION_DOCUMENT_ACTIVITY_KIND : 'document',
					$this->document_requirements[$document_type] . ' uploaded',
					$file_name . ' attached to the case file.',
					'Unable to record the document upload activity.'
				);

				$saved_document = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id, isReady, storageDriveId, storageItemId FROM {$this->documents_table} WHERE applicationId = %s AND type = %s LIMIT 1",
						$application_id,
						$document_type
					),
					ARRAY_A
				);
				if (
					!$saved_document
					|| empty($saved_document['isReady'])
					|| (string) $saved_document['storageDriveId'] !== (string) $stored_file['storageDriveId']
					|| (string) $saved_document['storageItemId'] !== (string) $stored_file['storageItemId']
				) {
					throw new Exception('The uploaded document record could not be verified.');
				}

				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the document upload transaction.');
				}
			} catch (Exception $error) {
				$wpdb->query('ROLLBACK');
				$this->delete_document_file($stored_file['storageDriveId'], $stored_file['storageItemId']);
				throw $error;
			}

			if (!empty($existing['storageItemId'])) {
				$this->delete_document_file($existing['storageDriveId'], $existing['storageItemId']);
			}

			$application = $this->get_detailed_application_record($application_id);
			if (
				$should_notify_agent_document_upload
				&& $this->should_send_post_submission_agent_document_alert($application, $user)
			) {
				$this->send_application_activity_alert(
					$application,
					$user,
					'agent-document-uploaded',
					$document_type,
					$file_name
				);
			}

			return $this->to_admission_case($application);
		}

		private function normalize_document_assessment_drafts($assessments) {
			$normalized = array();
			$allowed_statuses = array('pending', 'approved', 'rejected');

			foreach ((array) $assessments as $assessment) {
				$assessment = (array) $assessment;
				$document_type = isset($assessment['documentType'])
					? sanitize_text_field((string) $assessment['documentType'])
					: '';

				if (!isset($this->document_requirements[$document_type])) {
					throw new Exception('Unknown document type.');
				}

				$assessment_status = isset($assessment['assessmentStatus'])
					? sanitize_text_field((string) $assessment['assessmentStatus'])
					: 'pending';
				$assessment_status = $this->normalize_select_value($assessment_status, $allowed_statuses, 'pending');
				$assessment_remark = isset($assessment['assessmentRemark'])
					? $this->trim_to_null(sanitize_textarea_field((string) $assessment['assessmentRemark']))
					: null;

				// The last draft for a requirement wins, matching the desktop Map normalization.
				$normalized[$document_type] = array(
					'documentType' => $document_type,
					'label' => $this->document_requirements[$document_type],
					'assessmentStatus' => $assessment_status,
					'assessmentRemark' => $assessment_remark,
				);
			}

			return array_values($normalized);
		}

		private function persist_document_assessments($application_id, $assessments, $existing_documents, $expected_version, $user) {
			global $wpdb;

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start the document assessment update.');
			}

			try {
				$application_written = $wpdb->query(
					$wpdb->prepare(
						"
						UPDATE {$this->applications_table}
						SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3)
						WHERE id = %s AND updatedAt = %s
						",
						$user['name'],
						$application_id,
						$expected_version
					)
				);
				if (false === $application_written) {
					throw new Exception('Unable to update the application document revision.');
				}
				if (0 === $application_written) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}

				$assessed_at = current_time('mysql', true);
				$detail_parts = array();
				$status_labels = array(
					'approved' => 'valid',
					'rejected' => 'not valid',
					'pending' => 'pending review',
				);

				foreach ($assessments as $assessment) {
					$document_type = $assessment['documentType'];
					$existing = isset($existing_documents[$document_type]) ? $existing_documents[$document_type] : null;
					$document_id = !empty($existing['id']) ? (string) $existing['id'] : wp_generate_uuid4();
					$is_ready = !empty($existing['isReady']) ? 1 : 0;
					$is_pending = 'pending' === $assessment['assessmentStatus'];
					$document_written = $wpdb->query(
						$wpdb->prepare(
							"
							INSERT INTO {$this->documents_table}
								(id, applicationId, type, label, isReady, assessmentStatus, assessmentRemark, assessedAt, assessedByName, createdAt, updatedAt)
							VALUES
								(%s, %s, %s, %s, %d, %s, NULLIF(%s, ''), NULLIF(%s, ''), NULLIF(%s, ''), CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3))
							ON DUPLICATE KEY UPDATE
								label = VALUES(label),
								assessmentStatus = VALUES(assessmentStatus),
								assessmentRemark = VALUES(assessmentRemark),
								assessedAt = VALUES(assessedAt),
								assessedByName = VALUES(assessedByName),
								updatedAt = CURRENT_TIMESTAMP(3)
							",
							$document_id,
							$application_id,
							$document_type,
							$assessment['label'],
							$is_ready,
							$assessment['assessmentStatus'],
							null === $assessment['assessmentRemark'] ? '' : $assessment['assessmentRemark'],
							$is_pending ? '' : $assessed_at,
							$is_pending ? '' : $user['name']
						)
					);
					if (false === $document_written) {
						throw new Exception('Unable to save a document assessment.');
					}

					$detail = $assessment['label'] . ': ' . $status_labels[$assessment['assessmentStatus']];
					if (null !== $assessment['assessmentRemark']) {
						$detail .= ' (' . $assessment['assessmentRemark'] . ')';
					}
					$detail_parts[] = $detail;
				}

				$activity_written = $this->create_activity(
					$application_id,
					$user,
					'document',
					'Document assessments updated',
					implode('; ', $detail_parts)
				);
				if (false === $activity_written || 0 === $activity_written) {
					throw new Exception('Unable to record the document assessment activity.');
				}

				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the document assessment update.');
				}
			} catch (Exception $error) {
				$wpdb->query('ROLLBACK');
				throw $error;
			}
		}

		private function update_admission_document_assessments($params) {
			global $wpdb;

			$user = $params['user'];
			$application_id = $params['applicationId'];
			$expected_updated_at = isset($params['expectedUpdatedAt']) ? trim((string) $params['expectedUpdatedAt']) : '';
			if ('' === $expected_updated_at) {
				throw new Exception('Application version is required.');
			}
			$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);

			$this->get_authorized_application_base($application_id, $user);
			if (!$this->can_assess_admission_documents($user)) {
				throw new Exception('You do not have permission to assess case documents.');
			}

			$assessments = $this->normalize_document_assessment_drafts($params['assessments']);
			if (empty($assessments)) {
				throw new Exception('At least one document assessment is required.');
			}

			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"
					SELECT id, type, label, isReady, assessmentStatus, assessmentRemark
					FROM {$this->documents_table}
					WHERE applicationId = %s
					",
					$application_id
				),
				ARRAY_A
			);
			if (!is_array($rows)) {
				throw new Exception('Unable to load the current document assessments.');
			}

			$existing_documents = array();
			foreach ($rows as $row) {
				$existing_documents[(string) $row['type']] = $row;
			}

			$changed = array_values(array_filter($assessments, function ($assessment) use ($existing_documents) {
				$existing = isset($existing_documents[$assessment['documentType']])
					? $existing_documents[$assessment['documentType']]
					: null;
				$existing_status = $this->normalize_select_value(
					isset($existing['assessmentStatus']) ? (string) $existing['assessmentStatus'] : 'pending',
					array('pending', 'approved', 'rejected'),
					'pending'
				);
				$existing_remark = $this->trim_to_null(isset($existing['assessmentRemark']) ? $existing['assessmentRemark'] : null);

				return $existing_status !== $assessment['assessmentStatus']
					|| $existing_remark !== $assessment['assessmentRemark'];
			}));

			if (!empty($changed)) {
				$this->persist_document_assessments(
					$application_id,
					$changed,
					$existing_documents,
					$expected_version,
					$user
				);
			}

			return $this->to_admission_case($this->get_detailed_application_record($application_id));
		}

		private function clear_document_record_and_touch_application($application_id, $document, $expected_version, $user) {
			global $wpdb;

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start the document removal.');
			}

			try {
				$locked_application = $this->get_authorized_application_base($application_id, $user, true);
				if ((string) $locked_application['updatedAt'] !== (string) $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				$this->assert_required_intake_document_removable($locked_application, $document);
				if ('bankTransactionConfirmation' === (string) ($document['type'] ?? '')) {
					$this->assert_bank_transaction_confirmation_removable($application_id);
				}

				$application_written = $wpdb->query(
					$wpdb->prepare(
						"
						UPDATE {$this->applications_table}
						SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3)
						WHERE id = %s AND updatedAt = %s
						",
						$user['name'],
						$application_id,
						$expected_version
					)
				);
				if (false === $application_written) {
					throw new Exception('Unable to update the application document revision.');
				}
				if (0 === $application_written) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}
				$document_written = $wpdb->query(
					$wpdb->prepare(
						"
						UPDATE {$this->documents_table}
						SET isReady = 0,
							assessmentStatus = 'pending',
							assessmentRemark = NULL,
							assessedAt = NULL,
							assessedByName = NULL,
							uploadedUrl = NULL,
							storedFilename = NULL,
							storageProvider = NULL,
							storageDriveId = NULL,
							storageItemId = NULL,
							storagePath = NULL,
							storageWebUrl = NULL,
							originalName = NULL,
							mimeType = NULL,
							fileSizeBytes = NULL,
							uploadedAt = NULL,
							uploadedByName = NULL,
							updatedAt = CURRENT_TIMESTAMP(3)
						WHERE id = %s
							AND applicationId = %s
							AND type = %s
							AND uploadedUrl IS NOT NULL
							AND COALESCE(storageDriveId, '') = %s
							AND COALESCE(storageItemId, '') = %s
						",
						$document['id'],
						$application_id,
						$document['type'],
						!empty($document['storageDriveId']) ? $document['storageDriveId'] : '',
						!empty($document['storageItemId']) ? $document['storageItemId'] : ''
					)
				);
				if (false === $document_written || 0 === $document_written) {
					throw new Exception('No uploaded file was found for this document requirement.');
				}

				$activity_written = $this->create_activity(
					$application_id,
					$user,
					'document',
					$document['label'] . ' removed',
					(!empty($document['originalName']) ? $document['originalName'] : $document['label']) . ' removed from the case file.'
				);
				if (false === $activity_written || 0 === $activity_written) {
					throw new Exception('Unable to record the document removal activity.');
				}

				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the document removal.');
				}
			} catch (Exception $error) {
				$wpdb->query('ROLLBACK');
				throw $error;
			}
		}

		private function delete_admission_document($params) {
			global $wpdb;

			$user = $params['user'];
			$application_id = $params['applicationId'];
			$document_type = $params['documentType'];
			$expected_updated_at = isset($params['expectedUpdatedAt']) ? trim((string) $params['expectedUpdatedAt']) : '';
			if ('' === $expected_updated_at) {
				throw new Exception('Application version is required.');
			}
			$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);

			$this->get_authorized_application_base($application_id, $user);
			if (!$this->can_upload_admission_document($user, $document_type)) {
				throw new Exception('You do not have permission to remove this document.');
			}

			$document = $wpdb->get_row(
				$wpdb->prepare(
					"
					SELECT id, type, label, originalName, storageProvider, storageDriveId, storageItemId, uploadedUrl
					FROM {$this->documents_table}
					WHERE applicationId = %s AND type = %s
					LIMIT 1
					",
					$application_id,
					$document_type
				),
				ARRAY_A
			);
			if (!$document || empty($document['uploadedUrl'])) {
				throw new Exception('No uploaded file was found for this document requirement.');
			}

			$this->clear_document_record_and_touch_application(
				$application_id,
				$document,
				$expected_version,
				$user
			);

			// Never remove the remote object until the database transaction commits.
			// Exact drive/item IDs prevent a stale path from targeting a replacement file.
			if (!empty($document['storageItemId'])) {
				$this->delete_document_file($document['storageDriveId'], $document['storageItemId']);
			}

			return $this->to_admission_case($this->get_detailed_application_record($application_id));
		}

		private function get_admission_document_download($params) {
			global $wpdb;

			$this->get_authorized_application_base($params['applicationId'], $params['user']);

			$document = $wpdb->get_row(
				$wpdb->prepare(
					"
					SELECT type, label, originalName, mimeType, storageDriveId, storageItemId
					FROM {$this->documents_table}
					WHERE id = %s AND applicationId = %s
					LIMIT 1
					",
					$params['documentId'],
					$params['applicationId']
				),
				ARRAY_A
			);

			if (!$document || empty($document['storageItemId'])) {
				throw new Exception('Document file not found.');
			}
			if (
				!$this->can_view_all_applications($params['user'])
				&& !$this->is_external_agent_application_document_type($document['type'])
			) {
				throw new Exception('You do not have permission to download this document.');
			}

			return $document;
		}

		private function build_document_file_url($application_id, $document_id) {
			return rest_url(
				sprintf(
					'%s/applications/%s/documents/%s/file',
					self::API_NAMESPACE,
					rawurlencode($application_id),
					rawurlencode($document_id)
				)
			);
		}

		private function store_document_file($application_id, $document_type, $original_name, $mime_type, $file_path) {
			$config = $this->get_m365_config();
			$token = $this->get_m365_access_token($config);
			$stored_filename = $this->build_stored_filename($document_type, $original_name);
			$relative_path = trim($config['documentRoot'], '/') . '/' . rawurlencode($application_id) . '/' . rawurlencode($stored_filename);
			$url = 'https://graph.microsoft.com/v1.0/drives/' . rawurlencode($config['driveId']) . '/root:/' . $relative_path . ':/content';
			$body = file_get_contents($file_path);

			if (false === $body) {
				throw new Exception('Unable to read the uploaded file.');
			}

			$response = wp_remote_request(
				$url,
				array(
					'method' => 'PUT',
					'headers' => array(
						'Authorization' => 'Bearer ' . $token,
						'Content-Type' => $mime_type,
					),
					'body' => $body,
					'timeout' => 60,
				)
			);

			if (is_wp_error($response)) {
				throw new Exception('Unable to upload the document to Microsoft 365.');
			}

			$status = (int) wp_remote_retrieve_response_code($response);
			$payload = json_decode(wp_remote_retrieve_body($response), true);

			if ($status < 200 || $status >= 300 || empty($payload['id'])) {
				throw new Exception('Microsoft 365 rejected the document upload.');
			}

			$parent_path = isset($payload['parentReference']['path']) ? (string) $payload['parentReference']['path'] : null;

			return array(
				'storedFilename' => isset($payload['name']) ? (string) $payload['name'] : $stored_filename,
				'storageDriveId' => $config['driveId'],
				'storageItemId' => (string) $payload['id'],
				'storagePath' => $parent_path ? ($parent_path . '/' . (isset($payload['name']) ? $payload['name'] : $stored_filename)) : null,
				'storageWebUrl' => isset($payload['webUrl']) ? (string) $payload['webUrl'] : null,
			);
		}

		private function delete_document_file($drive_id, $item_id) {
			if (empty($drive_id) || empty($item_id)) {
				return true;
			}

			try {
				$config = $this->get_m365_config();
				$token = $this->get_m365_access_token($config);

				$response = wp_remote_request(
					'https://graph.microsoft.com/v1.0/drives/' . rawurlencode($drive_id) . '/items/' . rawurlencode($item_id),
					array(
						'method' => 'DELETE',
						'headers' => array(
							'Authorization' => 'Bearer ' . $token,
						),
						'timeout' => 30,
					)
				);

				if (is_wp_error($response)) {
					return false;
				}

				$status = (int) wp_remote_retrieve_response_code($response);
				return (200 <= $status && 300 > $status) || 404 === $status;
			} catch (Exception $error) {
				// Storage cleanup is best-effort after a committed DB mutation.
				return false;
			}
		}

		private function download_document_file($drive_id, $item_id) {
			$config = $this->get_m365_config();
			$token = $this->get_m365_access_token($config);

			$response = wp_remote_get(
				'https://graph.microsoft.com/v1.0/drives/' . rawurlencode($drive_id) . '/items/' . rawurlencode($item_id) . '/content',
				array(
					'headers' => array(
						'Authorization' => 'Bearer ' . $token,
					),
					'timeout' => 60,
				)
			);

			if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) >= 400) {
				throw new Exception('Unable to open the document file.');
			}

			return $response;
		}

		private function get_m365_config() {
			$config = array(
				'tenantId' => $this->get_setting('m365_tenant_id'),
				'clientId' => $this->get_setting('m365_client_id'),
				'clientSecret' => $this->get_setting('m365_client_secret'),
				'driveId' => $this->get_setting('m365_drive_id'),
				'documentRoot' => $this->get_setting('m365_document_root', 'Admissions'),
			);

			foreach ($config as $value) {
				if ('' === trim((string) $value)) {
					throw new Exception('Microsoft 365 storage is not configured in WordPress yet.');
				}
			}

			return $config;
		}

		private function get_m365_access_token($config) {
			$cache_key = 'mc_admissions_m365_token_' . md5($config['tenantId'] . '|' . $config['clientId']);
			$cached = get_transient($cache_key);

			if (is_array($cached) && !empty($cached['access_token'])) {
				return $cached['access_token'];
			}

			$response = wp_remote_post(
				'https://login.microsoftonline.com/' . rawurlencode($config['tenantId']) . '/oauth2/v2.0/token',
				array(
					'headers' => array(
						'Content-Type' => 'application/x-www-form-urlencoded',
					),
					'body' => array(
						'client_id' => $config['clientId'],
						'client_secret' => $config['clientSecret'],
						'scope' => 'https://graph.microsoft.com/.default',
						'grant_type' => 'client_credentials',
					),
					'timeout' => 30,
				)
			);

			if (is_wp_error($response)) {
				throw new Exception('Unable to authenticate with Microsoft 365.');
			}

			$payload = json_decode(wp_remote_retrieve_body($response), true);
			$status = (int) wp_remote_retrieve_response_code($response);

			if ($status < 200 || $status >= 300 || empty($payload['access_token'])) {
				throw new Exception('Microsoft 365 authentication failed.');
			}

			$expires_in = !empty($payload['expires_in']) ? max(60, ((int) $payload['expires_in']) - 60) : 3000;

			set_transient(
				$cache_key,
				array(
					'access_token' => $payload['access_token'],
				),
				$expires_in
			);

			return $payload['access_token'];
		}

		private function build_stored_filename($document_type, $original_name) {
			$extension = pathinfo($original_name, PATHINFO_EXTENSION);
			$base = sanitize_file_name(pathinfo($original_name, PATHINFO_FILENAME));

			if ('' === $base) {
				$base = $document_type;
			}

			return $document_type . '-' . gmdate('Ymd-His') . '-' . wp_generate_password(8, false, false) . ($extension ? '.' . strtolower($extension) : '');
		}

		private function is_allowed_origin($origin) {
			$allowed = apply_filters(
				'mc_admissions_allowed_origins',
				array(
					'#^https?://127\.0\.0\.1(?::\d+)?$#i',
					'#^https?://localhost(?::\d+)?$#i',
				)
			);

			foreach ((array) $allowed as $pattern) {
				if (preg_match($pattern, $origin)) {
					return true;
				}
			}

			return false;
		}

		public function rest_list_payments(WP_REST_Request $request) {
			global $wpdb;
			try {
				$user = $this->current_session_user();
				if (!$this->can_view_all_applications($user)) {
					return $this->json_error_response('Payment transaction details are restricted to internal staff.', 403);
				}
				$application_id = sanitize_text_field($request['application_id']);
				$this->get_authorized_application_base($application_id, $user);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results($wpdb->prepare("SELECT id, amount, currency, reference, swiftReference, confirmedDate, recordedByName, note, createdAt FROM {$this->payments_table} WHERE applicationId = %s ORDER BY createdAt DESC LIMIT 24", $application_id), ARRAY_A);
				return new WP_REST_Response(array('ok' => true, 'transactions' => $rows ?: array()), 200);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_create_payment(WP_REST_Request $request) {
			global $wpdb;
			$params = $request->get_json_params();
			$draft = isset($params['draft']) ? (array) $params['draft'] : array();
			if (empty($draft['amount'])) {
				return $this->json_error_response('Payment amount is required.', 400);
			}
			try {
				$user = $this->current_session_user();
				if (!$this->is_admin_user($user) && !in_array('finance-officer', $user['roles'], true)) {
					throw new Exception('You do not have permission to record payment transactions.');
				}
				$application_id = sanitize_text_field($request['application_id']);
				$this->get_authorized_application_base($application_id, $user);
				$id = wp_generate_uuid4();
				$amount = sanitize_text_field($draft['amount']);
				$currency = sanitize_text_field($draft['currency'] ?? 'EUR');
				$reference = isset($draft['reference']) && '' !== trim((string) $draft['reference'])
					? sanitize_text_field($draft['reference'])
					: (isset($draft['swiftReference']) ? sanitize_text_field($draft['swiftReference']) : null);
				$confirmed_date = isset($draft['confirmedDate']) && '' !== trim((string) $draft['confirmedDate'])
					? sanitize_text_field($draft['confirmedDate'])
					: wp_date('Y-m-d');
				if (false === $wpdb->query('START TRANSACTION')) {
					throw new Exception('Unable to start the payment transaction.');
				}

				try {
					$this->get_authorized_application_base($application_id, $user, true);
					$this->assert_bank_transaction_confirmation_available($application_id, true);
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$payment_written = $wpdb->insert($this->payments_table, array(
						'id' => $id, 'applicationId' => $application_id,
						'amount' => $amount,
						'currency' => $currency,
						'reference' => isset($draft['reference']) ? sanitize_text_field($draft['reference']) : null,
						'swiftReference' => isset($draft['swiftReference']) ? sanitize_text_field($draft['swiftReference']) : null,
						'confirmedDate' => $confirmed_date,
						'recordedByName' => $user['name'],
						'note' => isset($draft['note']) ? sanitize_textarea_field($draft['note']) : null,
					));
					if (false === $payment_written || 0 === $payment_written) {
						throw new Exception('Unable to save the payment transaction.');
					}

					// Keep the application-level finance state in sync because acceptance-letter
					// availability is evaluated from these fields for every staff role.
					$application_written = $wpdb->query(
						$wpdb->prepare(
							"
							UPDATE {$this->applications_table}
							SET paymentStatus = 'cleared', paymentAmount = %s, paymentCurrency = %s,
								paymentReference = %s, paymentConfirmedDate = %s,
								lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3)
							WHERE id = %s
							",
							$amount,
							$currency,
							$reference,
							$confirmed_date,
							$user['name'],
							$application_id
						)
					);
					if (false === $application_written || 0 === $application_written) {
						throw new Exception('Unable to update the application payment status.');
					}

					$saved_payment_id = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT id FROM {$this->payments_table} WHERE id = %s AND applicationId = %s LIMIT 1",
							$id,
							$application_id
						)
					);
					if ((string) $saved_payment_id !== (string) $id) {
						throw new Exception('The payment transaction could not be verified.');
					}

					if (false === $wpdb->query('COMMIT')) {
						throw new Exception('Unable to commit the payment transaction.');
					}
				} catch (Exception $write_error) {
					$wpdb->query('ROLLBACK');
					throw $write_error;
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results($wpdb->prepare("SELECT id, amount, currency, reference, swiftReference, confirmedDate, recordedByName, note, createdAt FROM {$this->payments_table} WHERE applicationId = %s ORDER BY createdAt DESC LIMIT 24", $application_id), ARRAY_A);
				$application = $this->to_admission_case($this->get_detailed_application_record($application_id));
				return new WP_REST_Response(array(
					'ok' => true,
					'transactions' => $rows ?: array(),
					'application' => $application,
				), 201);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		private function upsert_case_record_and_touch_application($table, $application_id, $data, $user, $label, $expected_updated_at = null) {
			global $wpdb;
			$expected_version = $this->iso_to_mysql_datetime($expected_updated_at);

			if (false === $wpdb->query('START TRANSACTION')) {
				throw new Exception('Unable to start the ' . $label . ' case update.');
			}

			try {
				$application_sql = "UPDATE {$this->applications_table} SET lastUpdatedByName = %s, updatedAt = CURRENT_TIMESTAMP(3) WHERE id = %s";
				$application_args = array($user['name'], $application_id);
				if ($expected_version) {
					$application_sql .= ' AND updatedAt = %s';
					$application_args[] = $expected_version;
				}

				$application_written = $wpdb->query($wpdb->prepare($application_sql, $application_args));
				if (false === $application_written) {
					throw new Exception('Unable to refresh the parent application before the ' . $label . ' case update.');
				}
				if (0 === $application_written && $expected_version) {
					throw new Exception(self::STALE_APPLICATION_ERROR);
				}

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE applicationId = %s LIMIT 1", $application_id));
				if ($existing) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$written = $wpdb->update($table, $data, array('applicationId' => $application_id));
					if (false === $written) {
						throw new Exception('Unable to update the ' . $label . ' case.');
					}
				} else {
					$data['id'] = wp_generate_uuid4();
					$data['applicationId'] = $application_id;
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$written = $wpdb->insert($table, $data);
					if (false === $written || 0 === $written) {
						throw new Exception('Unable to create the ' . $label . ' case.');
					}
				}
				if (false === $wpdb->query('COMMIT')) {
					throw new Exception('Unable to commit the ' . $label . ' case update.');
				}
			} catch (Exception $write_error) {
				$wpdb->query('ROLLBACK');
				throw $write_error;
			}
		}

		private function mutation_error_status($error) {
			return self::STALE_APPLICATION_ERROR === $error->getMessage() ? 409 : 400;
		}

		private function document_mutation_error_status($error) {
			if (self::STALE_APPLICATION_ERROR === $error->getMessage()) {
				return 409;
			}

			$permission_errors = array(
				'You are not allowed to access this application.',
				'You do not have permission to upload this document type.',
				'You do not have permission to assess case documents.',
				'You do not have permission to remove this document.',
			);

			return in_array($error->getMessage(), $permission_errors, true) ? 403 : 400;
		}

		private function migration_case_update_data($draft, $user) {
			$draft = (array) $draft;
			$data = array(
				'packPreparedDate' => isset($draft['packPreparedDate']) ? sanitize_text_field($draft['packPreparedDate']) : null,
				'packSubmittedDate' => isset($draft['packSubmittedDate']) ? sanitize_text_field($draft['packSubmittedDate']) : null,
				'paymentReference' => isset($draft['paymentReference']) ? sanitize_text_field($draft['paymentReference']) : null,
				'paymentDate' => isset($draft['paymentDate']) ? sanitize_text_field($draft['paymentDate']) : null,
				'decisionDate' => isset($draft['decisionDate']) ? sanitize_text_field($draft['decisionDate']) : null,
				'permitReference' => isset($draft['permitReference']) ? sanitize_text_field($draft['permitReference']) : null,
				'note' => isset($draft['note']) ? sanitize_textarea_field($draft['note']) : null,
				'recordedByName' => $user['name'],
				'updatedAt' => current_time('mysql', true),
			);

			// Older app versions do not send this key. Omitting it from the SQL
			// update preserves any expiry date saved by a newer client.
			if (array_key_exists('entryPermitExpiryDate', $draft)) {
				$data['entryPermitExpiryDate'] = $this->normalize_optional_iso_date(
					$draft['entryPermitExpiryDate'],
					'Entry permit expiry date'
				);
			}

			return $data;
		}

		public function rest_get_migration_case(WP_REST_Request $request) {
			global $wpdb;
			try {
				$user = $this->current_session_user();
				if (!$this->can_view_all_applications($user)) {
					return $this->json_error_response('Migration case details are restricted to internal staff.', 403);
				}
				$application_id = sanitize_text_field($request['application_id']);
				$this->get_authorized_application_base($application_id, $user);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->migration_cases_table} WHERE applicationId = %s LIMIT 1", $application_id), ARRAY_A);
				return new WP_REST_Response(array('ok' => true, 'migrationCase' => $row ?: null), 200);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_upsert_migration_case(WP_REST_Request $request) {
			global $wpdb;
			$params = $request->get_json_params();
			$draft = isset($params['draft']) ? (array) $params['draft'] : array();
			$expected_updated_at = isset($params['expectedUpdatedAt']) ? (string) $params['expectedUpdatedAt'] : null;
			try {
				$user = $this->current_session_user();
				if (!$this->can_edit_migration_or_immigration_records($user)) {
					throw new Exception('You do not have permission to update migration case details.');
				}
				$application_id = sanitize_text_field($request['application_id']);
				$this->get_authorized_application_base($application_id, $user);
				$data = $this->migration_case_update_data($draft, $user);
				$this->upsert_case_record_and_touch_application(
					$this->migration_cases_table,
					$application_id,
					$data,
					$user,
					'migration',
					$expected_updated_at
				);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->migration_cases_table} WHERE applicationId = %s LIMIT 1", $application_id), ARRAY_A);
				return new WP_REST_Response(array(
					'ok' => true,
					'migrationCase' => $row ?: null,
					'application' => $this->to_admission_case($this->get_detailed_application_record($application_id)),
				), 200);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), $this->mutation_error_status($error));
			}
		}

		public function rest_get_immigration_case(WP_REST_Request $request) {
			global $wpdb;
			try {
				$user = $this->current_session_user();
				if (!$this->can_view_all_applications($user)) {
					return $this->json_error_response('Immigration case details are restricted to internal staff.', 403);
				}
				$application_id = sanitize_text_field($request['application_id']);
				$this->get_authorized_application_base($application_id, $user);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->immigration_cases_table} WHERE applicationId = %s LIMIT 1", $application_id), ARRAY_A);
				return new WP_REST_Response(array('ok' => true, 'immigrationCase' => $row ?: null), 200);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), 400);
			}
		}

		public function rest_upsert_immigration_case(WP_REST_Request $request) {
			global $wpdb;
			$params = $request->get_json_params();
			$draft = isset($params['draft']) ? (array) $params['draft'] : array();
			$expected_updated_at = isset($params['expectedUpdatedAt']) ? (string) $params['expectedUpdatedAt'] : null;
			try {
				$user = $this->current_session_user();
				if (!$this->can_edit_migration_or_immigration_records($user)) {
					throw new Exception('You do not have permission to update immigration case details.');
				}
				$application_id = sanitize_text_field($request['application_id']);
				$this->get_authorized_application_base($application_id, $user);
				$data = array(
					'arrivalDate' => isset($draft['arrivalDate']) ? sanitize_text_field($draft['arrivalDate']) : null,
					'medicalCertDate' => isset($draft['medicalCertDate']) ? sanitize_text_field($draft['medicalCertDate']) : null,
					'xRayDate' => isset($draft['xRayDate']) ? sanitize_text_field($draft['xRayDate']) : null,
					'appointmentDate' => isset($draft['appointmentDate']) ? sanitize_text_field($draft['appointmentDate']) : null,
					'paymentReference' => isset($draft['paymentReference']) ? sanitize_text_field($draft['paymentReference']) : null,
					'insurancePolicyNumber' => isset($draft['insurancePolicyNumber']) ? sanitize_text_field($draft['insurancePolicyNumber']) : null,
					'insuranceExpirationDate' => isset($draft['insuranceExpirationDate']) ? sanitize_text_field($draft['insuranceExpirationDate']) : null,
					'pinkCardDate' => isset($draft['pinkCardDate']) ? sanitize_text_field($draft['pinkCardDate']) : null,
					'enrollmentAgreementDate' => isset($draft['enrollmentAgreementDate']) ? sanitize_text_field($draft['enrollmentAgreementDate']) : null,
					'note' => isset($draft['note']) ? sanitize_textarea_field($draft['note']) : null,
					'recordedByName' => $user['name'],
					'updatedAt' => current_time('mysql', true),
				);
				$this->upsert_case_record_and_touch_application(
					$this->immigration_cases_table,
					$application_id,
					$data,
					$user,
					'immigration',
					$expected_updated_at
				);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->immigration_cases_table} WHERE applicationId = %s LIMIT 1", $application_id), ARRAY_A);
				return new WP_REST_Response(array(
					'ok' => true,
					'immigrationCase' => $row ?: null,
					'application' => $this->to_admission_case($this->get_detailed_application_record($application_id)),
				), 200);
			} catch (Exception $error) {
				return $this->json_error_response($error->getMessage(), $this->mutation_error_status($error));
			}
		}


		private function json_error_response($message, $status) {
			return new WP_REST_Response(
				array(
					'ok' => false,
					'error' => $message,
				),
				$status
			);
		}

		private function password_attempt_transient_key($user_id) {
			return 'mc_admissions_password_attempts_' . (int) $user_id;
		}

		private function failed_password_attempt_count($user_id) {
			$stored_attempts = get_transient($this->password_attempt_transient_key($user_id));

			return is_numeric($stored_attempts) ? max(0, (int) $stored_attempts) : 0;
		}

		private function record_failed_password_attempt($user_id, $current_attempts) {
			$attempts = max(0, (int) $current_attempts) + 1;
			set_transient(
				$this->password_attempt_transient_key($user_id),
				$attempts,
				self::PASSWORD_ATTEMPT_WINDOW_SECONDS
			);

			return $attempts;
		}

		private function password_response($ok, $message, $status) {
			return new WP_REST_Response(
				array(
					'ok' => (bool) $ok,
					'message' => (string) $message,
				),
				(int) $status
			);
		}
	}
}

function mc_admissions_wordpress_backend() {
	static $plugin = null;

	if (null === $plugin) {
		$plugin = new MC_Admissions_WordPress_Backend();
		$plugin->boot();
	}

	return $plugin;
}

register_activation_hook(__FILE__, array(mc_admissions_wordpress_backend(), 'activate'));
mc_admissions_wordpress_backend();
