<?php
/**
 * VPDL Pulse Portal Theme Functions
 *
 * @package VPDL_Pulse_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VPDL_PORTAL_THEME_VER', '1.4.0' );

/**
 * Supported portal modules (maps to subdomains & views).
 *
 * @return array<string, array<string, string>>
 */
function vpdl_portal_modules() {
	return array(
		'sdm'     => array(
			'label'  => 'SDM',
			'title'  => __( 'Statutory Development Management', 'vpdl-pulse-portal' ),
			'view'   => 'sdm',
			'accent' => '#D71920',
			'badge'  => '#5C4D8C',
			'cap'    => 'vpdl_access_terminal',
		),
		'pdm'     => array(
			'label'  => 'PDM',
			'title'  => __( 'Permitted Development Management', 'vpdl-pulse-portal' ),
			'view'   => 'pdm',
			'accent' => '#5C4D8C',
			'badge'  => '#5482B9',
			'cap'    => 'vpdl_access_terminal',
		),
		'pmc'     => array(
			'label'  => 'PMC',
			'title'  => __( 'Project Management Consultancy', 'vpdl-pulse-portal' ),
			'view'   => 'pmc',
			'accent' => '#D71920',
			'badge'  => '#5482B9',
			'cap'    => 'vpdl_access_terminal',
		),
		'bsm'     => array(
			'label'  => 'BSM',
			'title'  => __( 'Building Survey & Party Wall', 'vpdl-pulse-portal' ),
			'view'   => 'bsm',
			'accent' => '#5482B9',
			'badge'  => '#5C4D8C',
			'cap'    => 'vpdl_access_terminal',
		),
		'schemes' => array(
			'label'  => __( 'CONSTRUCTION', 'vpdl-pulse-portal' ),
			'title'  => __( 'Construction Schemes & Area Engine', 'vpdl-pulse-portal' ),
			'view'   => 'schemes',
			'accent' => '#0B0B0D',
			'badge'  => '#D71920',
			'cap'    => 'vpdl_create_quotes',
		),
	);
}

/**
 * Detect active portal module from subdomain, ?portal= param, or user meta fallback.
 *
 * @return string
 */
function vpdl_portal_detect_module() {
	$modules = vpdl_portal_modules();

	if ( isset( $_GET['portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$q_mod = sanitize_key( wp_unslash( $_GET['portal'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $modules[ $q_mod ] ) ) {
			return $q_mod;
		}
	}

	$host  = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';
	$host  = preg_replace( '/:\d+$/', '', (string) $host );
	$parts = explode( '.', (string) $host );
	$sub   = $parts[0] ?? '';

	if ( isset( $modules[ $sub ] ) ) {
		return $sub;
	}

	if ( is_user_logged_in() ) {
		$user_mod = (string) get_user_meta( get_current_user_id(), 'vpdl_preferred_portal', true );
		if ( isset( $modules[ $user_mod ] ) ) {
			return $user_mod;
		}
	}

	return 'sdm';
}

/**
 * Theme setup.
 */
function vpdl_portal_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'vpdl_portal_setup' );

/**
 * Enqueue portal CSS & JS.
 */
function vpdl_portal_enqueue_assets() {
	$theme_uri = get_template_directory_uri();
	$theme_dir = get_template_directory();

	wp_enqueue_style(
		'vpdl-portal-style',
		$theme_uri . '/assets/css/portal.css',
		array(),
		file_exists( $theme_dir . '/assets/css/portal.css' ) ? (string) filemtime( $theme_dir . '/assets/css/portal.css' ) : VPDL_PORTAL_THEME_VER
	);

	wp_enqueue_script(
		'vpdl-portal-js',
		$theme_uri . '/assets/js/portal.js',
		array(),
		file_exists( $theme_dir . '/assets/js/portal.js' ) ? (string) filemtime( $theme_dir . '/assets/js/portal.js' ) : VPDL_PORTAL_THEME_VER,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'vpdl_portal_enqueue_assets' );

/**
 * Handle frontend Login, Account Request / Registration, and Profile Update securely.
 */
function vpdl_portal_handle_auth() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}

	if ( empty( $_POST['vpdl_portal_auth_action'] ) ) {
		return;
	}

	$action = sanitize_key( wp_unslash( $_POST['vpdl_portal_auth_action'] ) );
	$nonce  = isset( $_POST['vpdl_portal_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vpdl_portal_nonce'] ) ) : '';

	$referer       = wp_get_referer() ?: home_url( '/portal/' );
	$portal_mod    = isset( $_POST['portal_module'] ) ? sanitize_key( wp_unslash( $_POST['portal_module'] ) ) : vpdl_portal_detect_module();
	$modules       = vpdl_portal_modules();
	$portal_mod    = isset( $modules[ $portal_mod ] ) ? $portal_mod : 'sdm';
	$redirect_base = add_query_arg( 'portal', $portal_mod, $referer );

	if ( ! wp_verify_nonce( $nonce, 'vpdl_portal_auth' ) ) {
		wp_safe_redirect( add_query_arg( 'auth_err', 'nonce', $redirect_base ) );
		exit;
	}

	if ( 'login' === $action ) {
		$creds = array(
			'user_login'    => isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '',
			'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '',
			'remember'      => ! empty( $_POST['rememberme'] ),
		);

		$user = wp_signon( $creds, is_ssl() );
		if ( is_wp_error( $user ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'auth_err' => 'credentials',
						'auth_tab' => 'login',
					),
					$redirect_base
				)
			);
			exit;
		}

		update_user_meta( $user->ID, 'vpdl_preferred_portal', $portal_mod );
		wp_safe_redirect( add_query_arg( 'auth_ok', 'login', $redirect_base ) );
		exit;
	}

	if ( 'register' === $action ) {
		$full_name = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
		$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone     = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$company   = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '';
		$password  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

		if ( '' === $full_name || ! is_email( $email ) || strlen( $password ) < 8 ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'auth_err' => 'invalid_input',
						'auth_tab' => 'register',
					),
					$redirect_base
				)
			);
			exit;
		}

		$existing_user_id = email_exists( $email );
		if ( $existing_user_id ) {
			$existing_status = (string) get_user_meta( (int) $existing_user_id, 'vpdl_account_status', true );
			$err_slug        = ( 'pending_approval' === $existing_status ) ? 'pending_exists' : 'email_exists';

			wp_safe_redirect(
				add_query_arg(
					array(
						'auth_err' => $err_slug,
						'auth_tab' => 'login',
					),
					$redirect_base
				)
			);
			exit;
		}

		$base_login = sanitize_user( current( explode( '@', $email ) ), true );
		$username   = $base_login ? $base_login : 'vpdl_user';
		if ( username_exists( $username ) ) {
			$username .= '_' . wp_rand( 100, 999 );
		}

		$require_approval = (bool) apply_filters( 'vpdl_portal_require_approval', true );
		$role             = 'subscriber';

		$user_id = wp_create_user( $username, $password, $email );
		if ( is_wp_error( $user_id ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'auth_err' => 'create_failed',
						'auth_tab' => 'register',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $full_name,
				'role'         => $role,
			)
		);

		update_user_meta( $user_id, 'vpdl_phone', $phone );
		update_user_meta( $user_id, 'vpdl_company', $company );
		update_user_meta( $user_id, 'vpdl_preferred_portal', $portal_mod );
		update_user_meta( $user_id, 'vpdl_account_status', $require_approval ? 'pending_approval' : 'active' );

		if ( ! $require_approval ) {
			$user = get_userdata( $user_id );
			if ( $user && get_role( 'vpdl_client' ) ) {
				$user->set_role( 'vpdl_client' );
			}
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true, is_ssl() );
			wp_safe_redirect( add_query_arg( 'auth_ok', 'registered', $redirect_base ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'auth_ok', 'pending', $redirect_base ) );
		exit;
	}

	if ( 'update_profile' === $action && is_user_logged_in() ) {
		$user_id   = get_current_user_id();
		$full_name = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
		$phone     = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$company   = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '';

		if ( '' !== $full_name ) {
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $full_name,
				)
			);
		}

		update_user_meta( $user_id, 'vpdl_phone', $phone );
		update_user_meta( $user_id, 'vpdl_company', $company );
		update_user_meta( $user_id, 'vpdl_preferred_portal', $portal_mod );

		wp_safe_redirect( add_query_arg( 'auth_ok', 'profile_saved', $redirect_base ) );
		exit;
	}
}
add_action( 'init', 'vpdl_portal_handle_auth' );

/**
 * Block non-admin/non-staff users from wp-admin when using portal theme.
 */
function vpdl_portal_block_wp_admin() {
	if ( is_admin() && ! wp_doing_ajax() && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'manage_options' ) && ! current_user_can( 'vpdl_access_terminal' ) ) {
		wp_safe_redirect( home_url( '/portal/' ) );
		exit;
	}
}
add_action( 'admin_init', 'vpdl_portal_block_wp_admin' );

/**
 * Get current user's normalized portal account status.
 *
 * @param int $user_id User ID.
 * @return string
 */
function vpdl_portal_get_account_status( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( $user_id <= 0 ) {
		return 'guest';
	}

	if ( user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'vpdl_manage_settings' ) ) {
		return 'active';
	}

	$status = (string) get_user_meta( $user_id, 'vpdl_account_status', true );
	if ( '' === $status ) {
		return 'pending_approval';
	}

	return $status;
}

/**
 * Check if current user can access the selected portal module.
 * Strict RBAC: never falls back to generic 'read'.
 *
 * @param string $module_key Module slug.
 * @return bool
 */
function vpdl_portal_user_can_module( $module_key ) {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( current_user_can( 'manage_options' ) || current_user_can( 'vpdl_manage_settings' ) ) {
		return true;
	}

	$modules = vpdl_portal_modules();
	if ( ! isset( $modules[ $module_key ] ) ) {
		return false;
	}

	$status = vpdl_portal_get_account_status( get_current_user_id() );
	if ( 'active' !== $status ) {
		return false;
	}

	$cap = $modules[ $module_key ]['cap'];
	return current_user_can( $cap );
}

/**
 * Check if current user is full staff/admin (sees all portal records).
 *
 * @return bool
 */
function vpdl_portal_is_full_staff() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	return current_user_can( 'manage_options' )
		|| current_user_can( 'vpdl_manage_settings' )
		|| current_user_can( 'edit_others_posts' );
}

/**
 * Resolve data-scoping context for VPDLManagement views.
 * Non-staff users are strictly scoped to their own WordPress user_id.
 *
 * @return array<string, mixed>
 */
function vpdl_portal_get_data_scope() {
	$user_id   = get_current_user_id();
	$is_staff  = vpdl_portal_is_full_staff();
	$status    = vpdl_portal_get_account_status( $user_id );
	$can_write = is_user_logged_in() && 'active' === $status;

	return array(
		'user_id'      => (int) $user_id,
		'is_full_view' => (bool) $is_staff,
		'owner_only'   => ! (bool) $is_staff,
		'can_create'   => (bool) $can_write,
		'can_delete'   => (bool) $is_staff,
		'status'       => $status,
	);
}
add_filter( 'vpdl_portal_data_scope', 'vpdl_portal_get_data_scope' );

/**
 * Add Pending Portal view link to Users list table.
 *
 * @param array<string, string> $views Existing views.
 * @return array<string, string>
 */
function vpdl_portal_users_views( $views ) {
	if ( ! current_user_can( 'list_users' ) ) {
		return $views;
	}

	$pending_users = get_users(
		array(
			'fields'     => 'ID',
			'meta_key'   => 'vpdl_account_status',
			'meta_value' => 'pending_approval',
		)
	);
	$count         = is_array( $pending_users ) ? count( $pending_users ) : 0;
	$current       = isset( $_GET['vpdl_status'] ) ? sanitize_key( wp_unslash( $_GET['vpdl_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$url           = add_query_arg( 'vpdl_status', 'pending_approval', admin_url( 'users.php' ) );
	$class         = ( 'pending_approval' === $current ) ? ' class="current"' : '';

	$views['vpdl_pending'] = sprintf(
		'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
		esc_url( $url ),
		$class,
		esc_html__( 'Pending Portal', 'vpdl-pulse-portal' ),
		$count
	);

	return $views;
}
add_filter( 'views_users', 'vpdl_portal_users_views' );

/**
 * Filter Users query when vpdl_status=pending_approval is selected.
 *
 * @param WP_User_Query $query User query object.
 */
function vpdl_portal_users_pre_get_users( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$status = isset( $_GET['vpdl_status'] ) ? sanitize_key( wp_unslash( $_GET['vpdl_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'pending_approval' === $status ) {
		$query->set( 'meta_key', 'vpdl_account_status' );
		$query->set( 'meta_value', 'pending_approval' );
	}
}
add_action( 'pre_get_users', 'vpdl_portal_users_pre_get_users' );

/**
 * Add Portal Status column to Users table.
 *
 * @param array<string, string> $columns Existing columns.
 * @return array<string, string>
 */
function vpdl_portal_users_column( $columns ) {
	if ( ! current_user_can( 'list_users' ) ) {
		return $columns;
	}

	$columns['vpdl_portal_status'] = __( 'Portal Status', 'vpdl-pulse-portal' );
	return $columns;
}
add_filter( 'manage_users_columns', 'vpdl_portal_users_column' );

/**
 * Render Portal Status badge in Users table.
 *
 * @param string $output      Custom column output.
 * @param string $column_name Column slug.
 * @param int    $user_id     User ID.
 * @return string
 */
function vpdl_portal_users_column_content( $output, $column_name, $user_id ) {
	if ( 'vpdl_portal_status' !== $column_name ) {
		return $output;
	}

	$user_id = absint( $user_id );
	$status  = vpdl_portal_get_account_status( $user_id );
	$portal  = (string) get_user_meta( $user_id, 'vpdl_preferred_portal', true );

	$labels = array(
		'pending_approval' => array(
			'label' => __( 'Pending Approval', 'vpdl-pulse-portal' ),
			'color' => '#5C4D8C',
			'bg'    => 'rgba(92, 77, 140, 0.14)',
		),
		'active'           => array(
			'label' => __( 'Approved', 'vpdl-pulse-portal' ),
			'color' => '#5482B9',
			'bg'    => 'rgba(84, 130, 185, 0.16)',
		),
		'rejected'         => array(
			'label' => __( 'Rejected', 'vpdl-pulse-portal' ),
			'color' => '#D71920',
			'bg'    => 'rgba(215, 25, 32, 0.14)',
		),
	);

	$cfg   = $labels[ $status ] ?? array(
		'label' => ucfirst( str_replace( '_', ' ', $status ) ),
		'color' => '#0B0B0D',
		'bg'    => 'rgba(11, 11, 13, 0.08)',
	);
	$badge = sprintf(
		'<span style="display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;color:%s;background:%s;">%s</span>',
		esc_attr( $cfg['color'] ),
		esc_attr( $cfg['bg'] ),
		esc_html( $cfg['label'] )
	);

	if ( '' !== $portal ) {
		$badge .= sprintf(
			'<div style="font-size:11px;color:#5A6270;margin-top:3px;">%s: <strong>%s</strong></div>',
			esc_html__( 'Portal', 'vpdl-pulse-portal' ),
			esc_html( strtoupper( $portal ) )
		);
	}

	return $badge;
}
add_filter( 'manage_users_custom_column', 'vpdl_portal_users_column_content', 10, 3 );

/**
 * Add Approve / Reject row actions for portal accounts.
 *
 * @param array<string, string> $actions Row actions.
 * @param WP_User               $user    User object.
 * @return array<string, string>
 */
function vpdl_portal_users_row_actions( $actions, $user ) {
	if ( ! ( current_user_can( 'promote_users' ) || current_user_can( 'manage_options' ) ) ) {
		return $actions;
	}

	$user_id = absint( $user->ID );
	if ( user_can( $user_id, 'manage_options' ) ) {
		return $actions;
	}

	$status = vpdl_portal_get_account_status( $user_id );
	$base   = admin_url( 'users.php' );

	if ( 'active' !== $status ) {
		$approve_url = wp_nonce_url(
			add_query_arg(
				array(
					'vpdl_portal_action' => 'approve',
					'user_id'            => $user_id,
				),
				$base
			),
			'vpdl_portal_moderate_' . $user_id
		);
		$actions['vpdl_approve'] = sprintf(
			'<a href="%s" style="color:#5482B9;font-weight:700;">%s</a>',
			esc_url( $approve_url ),
			esc_html__( 'Approve Portal', 'vpdl-pulse-portal' )
		);
	}

	if ( 'rejected' !== $status ) {
		$reject_url = wp_nonce_url(
			add_query_arg(
				array(
					'vpdl_portal_action' => 'reject',
					'user_id'            => $user_id,
				),
				$base
			),
			'vpdl_portal_moderate_' . $user_id
		);
		$actions['vpdl_reject'] = sprintf(
			'<a href="%s" style="color:#D71920;font-weight:700;">%s</a>',
			esc_url( $reject_url ),
			esc_html__( 'Reject Portal', 'vpdl-pulse-portal' )
		);
	}

	return $actions;
}
add_filter( 'user_row_actions', 'vpdl_portal_users_row_actions', 10, 2 );

/**
 * Handle Approve / Reject action on users.php.
 */
function vpdl_portal_handle_user_moderation() {
	if ( ! is_admin() || empty( $_GET['vpdl_portal_action'] ) || empty( $_GET['user_id'] ) ) {
		return;
	}

	if ( ! ( current_user_can( 'promote_users' ) || current_user_can( 'manage_options' ) ) ) {
		wp_die( esc_html__( 'Unauthorized access.', 'vpdl-pulse-portal' ), 403 );
	}

	$action  = sanitize_key( wp_unslash( $_GET['vpdl_portal_action'] ) );
	$user_id = absint( $_GET['user_id'] );

	if ( ! in_array( $action, array( 'approve', 'reject' ), true ) || $user_id <= 0 ) {
		return;
	}

	check_admin_referer( 'vpdl_portal_moderate_' . $user_id );

	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}

	if ( 'approve' === $action ) {
		update_user_meta( $user_id, 'vpdl_account_status', 'active' );

		if ( in_array( 'subscriber', (array) $user->roles, true ) && get_role( 'vpdl_client' ) ) {
			$user->set_role( 'vpdl_client' );
		}

		$portal = (string) get_user_meta( $user_id, 'vpdl_preferred_portal', true );
		$user->add_cap( 'vpdl_access_terminal' );
		if ( 'schemes' === $portal ) {
			$user->add_cap( 'vpdl_create_quotes' );
		}

		$notice = 'approved';
	} else {
		update_user_meta( $user_id, 'vpdl_account_status', 'rejected' );
		$user->remove_cap( 'vpdl_access_terminal' );
		$user->remove_cap( 'vpdl_create_quotes' );
		$notice = 'rejected';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'vpdl_portal_notice' => $notice,
				'vpdl_moderated_uid' => $user_id,
			),
			admin_url( 'users.php' )
		)
	);
	exit;
}
add_action( 'load-users.php', 'vpdl_portal_handle_user_moderation' );

/**
 * Display admin notice after approving or rejecting a portal account.
 */
function vpdl_portal_user_moderation_notices() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'users' !== $screen->id ) {
		return;
	}

	$notice = isset( $_GET['vpdl_portal_notice'] ) ? sanitize_key( wp_unslash( $_GET['vpdl_portal_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$uid    = isset( $_GET['vpdl_moderated_uid'] ) ? absint( $_GET['vpdl_moderated_uid'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( 'approved' === $notice ) {
		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %d: user ID */
					__( 'Portal account #%d approved and terminal capabilities updated.', 'vpdl-pulse-portal' ),
					$uid
				)
			)
		);
	} elseif ( 'rejected' === $notice ) {
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %d: user ID */
					__( 'Portal account #%d marked as rejected and portal capabilities revoked.', 'vpdl-pulse-portal' ),
					$uid
				)
			)
		);
	}
}
add_action( 'admin_notices', 'vpdl_portal_user_moderation_notices' );

/**
 * Hide WP Admin Bar for non-staff / non-admin portal users.
 */
add_filter(
	'show_admin_bar',
	function ( $show ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || current_user_can( 'vpdl_manage_settings' ) || current_user_can( 'edit_posts' ) ) {
			return $show;
		}
		return false;
	}
);