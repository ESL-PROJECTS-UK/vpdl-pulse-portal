<?php
/**
 * Template Name: Pulse Portal
 *
 * Pure frontend customer portal fed by the 5 VPDL landing pages
 * (SDM, PDM, PMC, BSM, Construction Schemes). No wp-admin dependencies.
 *
 * @package VPDL_Pulse_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$modules    = function_exists( 'vpdl_portal_modules' ) ? vpdl_portal_modules() : array();
$active_mod = function_exists( 'vpdl_portal_detect_module' ) ? vpdl_portal_detect_module() : '';

// Detect discipline coming directly from any of the 5 landing pages (?discipline=bsm or ?portal=bsm).
$has_discipline_param = isset( $_GET['discipline'] ) && '' !== sanitize_key( wp_unslash( $_GET['discipline'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ( '' === $active_mod || ! isset( $modules[ $active_mod ] ) ) && $has_discipline_param ) {
	$disc_key = sanitize_key( wp_unslash( $_GET['discipline'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $modules[ $disc_key ] ) ) {
		$active_mod = $disc_key;
	}
}
if ( '' === $active_mod ) {
	$active_mod = 'sdm';
}

$active_cfg = $modules[ $active_mod ] ?? array(
	'label'  => 'SDM',
	'title'  => __( 'Structural Design & Engineering', 'vpdl-pulse-portal' ),
	'view'   => 'sdm',
	'accent' => '#D71920',
	'badge'  => '#5C4D8C',
);

// Focused View: Hide other module chips when a non-admin user comes from a specific landing page.
$is_focused_view = ( $has_discipline_param && ! current_user_can( 'manage_options' ) );

$auth_ok     = isset( $_GET['auth_ok'] ) ? sanitize_key( wp_unslash( $_GET['auth_ok'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$auth_err    = isset( $_GET['auth_err'] ) ? sanitize_key( wp_unslash( $_GET['auth_err'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$auth_tab    = isset( $_GET['auth_tab'] ) ? sanitize_key( wp_unslash( $_GET['auth_tab'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$sub_mode    = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$quote_id    = isset( $_GET['quote_id'] ) ? absint( $_GET['quote_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$entry_type  = isset( $_GET['entry'] ) ? sanitize_key( wp_unslash( $_GET['entry'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$scope_param = isset( $_GET['scope'] ) ? sanitize_text_field( wp_unslash( $_GET['scope'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

if ( '' === $sub_mode && isset( $_GET['vpdl_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$raw_act = sanitize_key( wp_unslash( $_GET['vpdl_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( in_array( $raw_act, array( 'view', 'edit', 'delete', 'registry', 'builder', 'tariff' ), true ) ) {
		$sub_mode = $raw_act;
	}
}

if ( ! in_array( $auth_tab, array( 'login', 'register' ), true ) ) {
	$auth_tab = ( 'invalid_input' === $auth_err || 'create_failed' === $auth_err ) ? 'register' : 'login';
}

$err_messages = array(
	'nonce'          => __( 'Security check failed. Please refresh and try again.', 'vpdl-pulse-portal' ),
	'credentials'    => __( 'Invalid username/email or password.', 'vpdl-pulse-portal' ),
	'invalid_input'  => __( 'Please enter your name, a valid email, and a password (min 8 characters).', 'vpdl-pulse-portal' ),
	'email_exists'   => __( 'An account with this email already exists. Sign in below instead, or reset your password if you forgot it.', 'vpdl-pulse-portal' ),
	'pending_exists' => __( 'An account request for this email already exists and is awaiting administrator approval. Try signing in or contact support.', 'vpdl-pulse-portal' ),
	'create_failed'  => __( 'Could not create account. Please contact support.', 'vpdl-pulse-portal' ),
);

$ok_messages = array(
	'login'         => __( 'Signed in successfully.', 'vpdl-pulse-portal' ),
	'registered'    => __( 'Account created and signed in.', 'vpdl-pulse-portal' ),
	'pending'       => __( 'Account request submitted. An administrator will approve your portal access shortly.', 'vpdl-pulse-portal' ),
	'profile_saved' => __( 'Profile details updated.', 'vpdl-pulse-portal' ),
);

$portal_url = home_url( '/portal/' );
$module_url = add_query_arg(
	array_filter(
		array(
			'portal'     => $active_mod,
			'discipline' => $is_focused_view ? $active_mod : '',
			'scope'      => $scope_param,
		)
	),
	$portal_url
);
$lost_pass_url   = wp_lostpassword_url( $module_url );
$show_signin_cta = in_array( $auth_err, array( 'email_exists', 'pending_exists' ), true );

$current_user   = is_user_logged_in() ? wp_get_current_user() : null;
$account_status = ( is_user_logged_in() && function_exists( 'vpdl_portal_get_account_status' ) )
	? vpdl_portal_get_account_status( get_current_user_id() )
	: 'guest';
$can_module     = ( is_user_logged_in() && function_exists( 'vpdl_portal_user_can_module' ) )
	? vpdl_portal_user_can_module( $active_mod )
	: false;

$user_phone   = $current_user ? (string) get_user_meta( $current_user->ID, 'vpdl_phone', true ) : '';
$user_company = $current_user ? (string) get_user_meta( $current_user->ID, 'vpdl_company', true ) : '';
$user_portal  = $current_user ? (string) get_user_meta( $current_user->ID, 'vpdl_preferred_portal', true ) : $active_mod;
?>

<main class="vpdl-portal-main" style="--vpdl-accent: <?php echo esc_attr( $active_cfg['accent'] ); ?>; --vpdl-badge: <?php echo esc_attr( $active_cfg['badge'] ); ?>;">
	<?php if ( isset( $err_messages[ $auth_err ] ) ) { ?>
		<div class="vpdl-alert vpdl-alert-err" role="alert">
			<span class="vpdl-alert-dot"></span>
			<div class="vpdl-alert-body">
				<span><?php echo esc_html( $err_messages[ $auth_err ] ); ?></span>
				<?php if ( $show_signin_cta ) { ?>
					<div class="vpdl-alert-actions">
						<button type="button" class="vpdl-alert-link-btn" data-switch-tab="login" style="text-transform: uppercase;">
							<?php esc_html_e( 'SIGN IN NOW', 'vpdl-pulse-portal' ); ?>
						</button>
						<a class="vpdl-alert-link" href="<?php echo esc_url( $lost_pass_url ); ?>" style="text-transform: uppercase;">
							<?php esc_html_e( 'FORGOT PASSWORD?', 'vpdl-pulse-portal' ); ?>
						</a>
					</div>
				<?php } ?>
			</div>
		</div>
	<?php } ?>

	<?php if ( isset( $ok_messages[ $auth_ok ] ) ) { ?>
		<div class="vpdl-alert vpdl-alert-ok" role="status">
			<span class="vpdl-alert-dot"></span>
			<div class="vpdl-alert-body">
				<span><?php echo esc_html( $ok_messages[ $auth_ok ] ); ?></span>
			</div>
		</div>
	<?php } ?>

	<?php if ( ! is_user_logged_in() ) { ?>
		<section class="vpdl-auth-shell">
			<div class="vpdl-auth-hero">
				<span class="vpdl-tag" style="background: <?php echo esc_attr( $active_cfg['badge'] ); ?>; text-transform: uppercase;">
					<?php echo esc_html( strtoupper( $active_cfg['label'] ) ); ?>
				</span>
				<h1 class="vpdl-auth-hero-title"><?php echo esc_html( $active_cfg['title'] ); ?></h1>
				<p class="vpdl-auth-hero-copy">
					<?php
					if ( '' !== $scope_param ) {
						printf(
							/* translators: %s: selected project scope from landing page */
							esc_html__( 'Sign in or create an account to continue your budget estimate for: %s.', 'vpdl-pulse-portal' ),
							esc_html( $scope_param )
						);
					} elseif ( $is_focused_view ) {
						printf(
							/* translators: %s: active module label */
							esc_html__( 'Sign in with your Pulse account or create one below to access your %s dashboard.', 'vpdl-pulse-portal' ),
							esc_html( strtoupper( $active_cfg['label'] ) )
						);
					} else {
						esc_html_e( 'Sign in with your Pulse account or create one below to manage your SDM, PDM, PMC, BSM, and Construction Schemes.', 'vpdl-pulse-portal' );
					}
					?>
				</p>

				<?php if ( ! $is_focused_view ) : ?>
					<div class="vpdl-module-grid-mini">
						<?php foreach ( $modules as $m_key => $m_cfg ) { ?>
							<a
								href="<?php echo esc_url( add_query_arg( 'portal', $m_key, $portal_url ) ); ?>"
								class="vpdl-mini-chip <?php echo ( $m_key === $active_mod ) ? 'is-active' : ''; ?>"
								style="--chip-color: <?php echo esc_attr( $m_cfg['accent'] ); ?>;"
							>
								<strong style="text-transform: uppercase;"><?php echo esc_html( strtoupper( $m_cfg['label'] ) ); ?></strong>
								<span><?php echo esc_html( $m_cfg['title'] ); ?></span>
							</a>
						<?php } ?>
					</div>
				<?php else : ?>
					<div class="vpdl-module-grid-mini">
						<div class="vpdl-mini-chip is-active" style="--chip-color: <?php echo esc_attr( $active_cfg['accent'] ); ?>;">
							<strong style="text-transform: uppercase;"><?php echo esc_html( strtoupper( $active_cfg['label'] ) ); ?></strong>
							<span><?php echo esc_html( $active_cfg['title'] ); ?></span>
						</div>
					</div>
					<p style="margin-top: 14px; font-size: 12.5px; color: #5F6773;">
						<a href="<?php echo esc_url( $portal_url ); ?>" style="color: #5482B9; font-weight: 700; text-decoration: none;">
							<?php esc_html_e( 'Need another service? View all modules', 'vpdl-pulse-portal' ); ?>
						</a>
					</p>
				<?php endif; ?>
			</div>

			<div class="vpdl-auth-card" id="vpdlAuthCard" data-initial-tab="<?php echo esc_attr( $auth_tab ); ?>" style="border-top: 4px solid <?php echo esc_attr( $active_cfg['accent'] ); ?>;">
				<div class="vpdl-auth-tabs" role="tablist">
					<button type="button" class="vpdl-auth-tab <?php echo 'login' === $auth_tab ? 'is-active' : ''; ?>" data-tab="login" role="tab" aria-selected="<?php echo 'login' === $auth_tab ? 'true' : 'false'; ?>" style="text-transform: uppercase;">
						<?php esc_html_e( 'SIGN IN', 'vpdl-pulse-portal' ); ?>
					</button>
					<button type="button" class="vpdl-auth-tab <?php echo 'register' === $auth_tab ? 'is-active' : ''; ?>" data-tab="register" role="tab" aria-selected="<?php echo 'register' === $auth_tab ? 'true' : 'false'; ?>" style="text-transform: uppercase;">
						<?php esc_html_e( 'CREATE ACCOUNT', 'vpdl-pulse-portal' ); ?>
					</button>
				</div>

				<form method="post" class="vpdl-auth-form <?php echo 'login' === $auth_tab ? 'is-active' : ''; ?>" data-panel="login">
					<?php wp_nonce_field( 'vpdl_portal_auth', 'vpdl_portal_nonce' ); ?>
					<input type="hidden" name="vpdl_portal_auth_action" value="login">
					<input type="hidden" name="portal_module" value="<?php echo esc_attr( $active_mod ); ?>">
					<input type="hidden" name="entry_type" value="<?php echo esc_attr( $entry_type ); ?>">
					<input type="hidden" name="project_scope" value="<?php echo esc_attr( $scope_param ); ?>">

					<label for="vpdl_log"><?php esc_html_e( 'Email or Username', 'vpdl-pulse-portal' ); ?></label>
					<input type="text" id="vpdl_log" name="log" required autocomplete="username" placeholder="name@company.co.uk">

					<label for="vpdl_pwd"><?php esc_html_e( 'Password', 'vpdl-pulse-portal' ); ?></label>
					<div class="vpdl-input-wrap">
						<input type="password" id="vpdl_pwd" name="pwd" required autocomplete="current-password" placeholder="••••••••">
						<button type="button" class="vpdl-pass-toggle" data-target="vpdl_pwd" aria-label="<?php esc_attr_e( 'Show password', 'vpdl-pulse-portal' ); ?>">
							<?php esc_html_e( 'SHOW', 'vpdl-pulse-portal' ); ?>
						</button>
					</div>

					<div class="vpdl-form-meta-row">
						<label class="vpdl-check-row">
							<input type="checkbox" name="rememberme" value="1">
							<span><?php esc_html_e( 'Keep me signed in', 'vpdl-pulse-portal' ); ?></span>
						</label>
						<a class="vpdl-inline-link" href="<?php echo esc_url( $lost_pass_url ); ?>">
							<?php esc_html_e( 'Forgot password?', 'vpdl-pulse-portal' ); ?>
						</a>
					</div>

					<button type="submit" class="vpdl-btn-submit" style="background: <?php echo esc_attr( $active_cfg['accent'] ); ?>; text-transform: uppercase;">
						<?php
						printf(
							/* translators: %s: portal label */
							esc_html__( 'ENTER %s PORTAL', 'vpdl-pulse-portal' ),
							esc_html( strtoupper( $active_cfg['label'] ) )
						);
						?>
					</button>
				</form>

				<form method="post" class="vpdl-auth-form <?php echo 'register' === $auth_tab ? 'is-active' : ''; ?>" data-panel="register">
					<?php wp_nonce_field( 'vpdl_portal_auth', 'vpdl_portal_nonce' ); ?>
					<input type="hidden" name="vpdl_portal_auth_action" value="register">
					<input type="hidden" name="portal_module" value="<?php echo esc_attr( $active_mod ); ?>">
					<input type="hidden" name="entry_type" value="<?php echo esc_attr( $entry_type ); ?>">
					<input type="hidden" name="project_scope" value="<?php echo esc_attr( $scope_param ); ?>">

					<div class="vpdl-form-row-2">
						<div>
							<label for="vpdl_full_name"><?php esc_html_e( 'Full Name', 'vpdl-pulse-portal' ); ?></label>
							<input type="text" id="vpdl_full_name" name="full_name" required>
						</div>
						<div>
							<label for="vpdl_phone"><?php esc_html_e( 'Phone Number', 'vpdl-pulse-portal' ); ?></label>
							<input type="tel" id="vpdl_phone" name="phone" autocomplete="tel">
						</div>
					</div>

					<label for="vpdl_email"><?php esc_html_e( 'Email Address', 'vpdl-pulse-portal' ); ?></label>
					<input type="email" id="vpdl_email" name="email" required autocomplete="email">

					<label for="vpdl_company"><?php esc_html_e( 'Company / Council (Optional)', 'vpdl-pulse-portal' ); ?></label>
					<input type="text" id="vpdl_company" name="company" autocomplete="organization">

					<label for="vpdl_password"><?php esc_html_e( 'Password (min 8 chars)', 'vpdl-pulse-portal' ); ?></label>
					<div class="vpdl-input-wrap">
						<input type="password" id="vpdl_password" name="password" minlength="8" required autocomplete="new-password">
						<button type="button" class="vpdl-pass-toggle" data-target="vpdl_password" aria-label="<?php esc_attr_e( 'Show password', 'vpdl-pulse-portal' ); ?>">
							<?php esc_html_e( 'SHOW', 'vpdl-pulse-portal' ); ?>
						</button>
					</div>

					<button type="submit" class="vpdl-btn-submit" style="background: <?php echo esc_attr( $active_cfg['badge'] ); ?>; text-transform: uppercase;">
						<?php esc_html_e( 'CREATE PORTAL ACCOUNT', 'vpdl-pulse-portal' ); ?>
					</button>
				</form>
			</div>
		</section>
	<?php } else { ?>
		<div class="vpdl-portal-layout <?php echo $can_module ? 'has-workspace' : 'is-restricted'; ?>">
			<?php if ( ! $can_module ) { ?>
				<section class="vpdl-card vpdl-card-warn" style="border-top: 4px solid #5C4D8C;">
					<span class="vpdl-tag" style="background: <?php echo 'rejected' === $account_status ? '#D71920' : '#5C4D8C'; ?>; text-transform: uppercase;">
						<?php
						echo 'rejected' === $account_status
							? esc_html__( 'ACCESS REJECTED', 'vpdl-pulse-portal' )
							: esc_html__( 'PENDING VERIFICATION', 'vpdl-pulse-portal' );
						?>
					</span>
					<h2>
						<?php
						echo 'rejected' === $account_status
							? esc_html__( 'Portal Access Rejected', 'vpdl-pulse-portal' )
							: esc_html__( 'Account Approval Pending', 'vpdl-pulse-portal' );
						?>
					</h2>
					<p>
						<?php
						echo 'rejected' === $account_status
							? esc_html__( 'Your portal access request was rejected. Please update your profile details or contact support.', 'vpdl-pulse-portal' )
							: esc_html__( 'Your account is created, and your records will appear here once your access is verified.', 'vpdl-pulse-portal' );
						?>
					</p>
				</section>
			<?php } else { ?>
				<section class="vpdl-workspace-card" style="border-top: 4px solid <?php echo esc_attr( $active_cfg['accent'] ); ?>;">
					<div class="vpdl-workspace-head">
						<div>
							<span class="vpdl-tag" style="background: <?php echo esc_attr( $active_cfg['badge'] ); ?>; text-transform: uppercase;">
								<?php echo esc_html( strtoupper( $active_cfg['label'] ) ); ?>
							</span>
							<h1 class="vpdl-workspace-title"><?php echo esc_html( $active_cfg['title'] ); ?></h1>
						</div>
						<div class="vpdl-workspace-meta">
							<span><?php esc_html_e( 'Workspace:', 'vpdl-pulse-portal' ); ?> <strong>pulse.vpdl.co.uk</strong></span>
							<span class="vpdl-sub-pill" style="text-transform: uppercase;"><?php esc_html_e( 'MY RECORDS', 'vpdl-pulse-portal' ); ?></span>
							<?php if ( '' !== $scope_param ) { ?>
								<span class="vpdl-sub-pill" style="text-transform: uppercase;"><?php echo esc_html( strtoupper( $scope_param ) ); ?></span>
							<?php } ?>
							<?php if ( '' !== $sub_mode ) { ?>
								<a class="vpdl-sub-pill" href="<?php echo esc_url( $module_url ); ?>" style="text-transform: uppercase;">
									<?php echo esc_html( strtoupper( $sub_mode ) ); ?><?php echo $quote_id > 0 ? ' #' . esc_html( (string) $quote_id ) : ''; ?> ×
								</a>
							<?php } ?>
						</div>
					</div>

					<div
						class="vpdl-plugin-slot"
						id="vpdlPluginSlot"
						data-portal-module="<?php echo esc_attr( $active_mod ); ?>"
						data-portal-sub="<?php echo esc_attr( $sub_mode ); ?>"
						data-portal-base="<?php echo esc_url( $module_url ); ?>"
						data-owner-only="1"
						data-owner-user-id="<?php echo esc_attr( (string) get_current_user_id() ); ?>"
					>
						<?php
						if ( shortcode_exists( 'vpdl_portal' ) ) {
							echo do_shortcode(
								'[vpdl_portal context="frontend" source="landing" view="' . esc_attr( $active_cfg['view'] ) . '" sub="' . esc_attr( $sub_mode ) . '" scope="' . esc_attr( $scope_param ) . '" entry="' . esc_attr( $entry_type ) . '" quote_id="' . esc_attr( (string) $quote_id ) . '" owner_only="1" owner_user_id="' . esc_attr( (string) get_current_user_id() ) . '" return_url="' . esc_url( $module_url ) . '"]'
							);
						} else {
							do_action( 'vpdl_portal_render_frontend_module', $active_mod, $active_cfg['view'], $scope_param, $entry_type );
						}
						?>
					</div>

					<!-- Logged-in dashboard footnote with Main Site link -->
					<div class="vpdl-dashboard-footnote">
						<span><?php esc_html_e( 'VPDL PULSE CUSTOMER PORTAL · ALL OVER THE UK', 'vpdl-pulse-portal' ); ?></span>
						<span>
							<a href="https://vpdl.co.uk" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Main Site (vpdl.co.uk)', 'vpdl-pulse-portal' ); ?></a>
							·
							<a href="https://wa.me/447806990035?text=Hi%20VPDL%2C%20I%20need%20help%20inside%20my%20Pulse%20dashboard." target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WhatsApp Support', 'vpdl-pulse-portal' ); ?></a>
						</span>
					</div>
				</section>
			<?php } ?>

			<aside class="vpdl-card vpdl-profile-card" id="vpdlUserProfile" style="border-top: 4px solid <?php echo esc_attr( $active_cfg['badge'] ); ?>;">
				<div class="vpdl-profile-head">
					<div>
						<span class="vpdl-tag" style="background: #5482B9; text-transform: uppercase;"><?php esc_html_e( 'USER PROFILE', 'vpdl-pulse-portal' ); ?></span>
						<h2 class="vpdl-profile-title"><?php echo esc_html( $current_user->display_name ); ?></h2>
						<div class="vpdl-profile-email"><?php echo esc_html( $current_user->user_email ); ?></div>
					</div>
					<span class="vpdl-status-pill is-<?php echo esc_attr( $account_status ); ?>" style="text-transform: uppercase;">
						<?php echo esc_html( strtoupper( str_replace( '_', ' ', $account_status ) ) ); ?>
					</span>
				</div>

				<form method="post" class="vpdl-profile-form">
					<?php wp_nonce_field( 'vpdl_portal_auth', 'vpdl_portal_nonce' ); ?>
					<input type="hidden" name="vpdl_portal_auth_action" value="update_profile">

					<label for="vpdl_prof_name"><?php esc_html_e( 'Full Name', 'vpdl-pulse-portal' ); ?></label>
					<input type="text" id="vpdl_prof_name" name="full_name" value="<?php echo esc_attr( $current_user->display_name ); ?>" required>

					<label for="vpdl_prof_phone"><?php esc_html_e( 'Phone Number', 'vpdl-pulse-portal' ); ?></label>
					<input type="tel" id="vpdl_prof_phone" name="phone" value="<?php echo esc_attr( $user_phone ); ?>">

					<label for="vpdl_prof_company"><?php esc_html_e( 'Company / Council', 'vpdl-pulse-portal' ); ?></label>
					<input type="text" id="vpdl_prof_company" name="company" value="<?php echo esc_attr( $user_company ); ?>">

					<?php if ( ! $is_focused_view ) : ?>
						<label for="vpdl_prof_portal"><?php esc_html_e( 'Preferred Module', 'vpdl-pulse-portal' ); ?></label>
						<select id="vpdl_prof_portal" name="portal_module">
							<?php foreach ( $modules as $m_key => $m_cfg ) { ?>
								<option value="<?php echo esc_attr( $m_key ); ?>" <?php selected( $user_portal, $m_key ); ?>>
									<?php echo esc_html( strtoupper( $m_cfg['label'] ) ); ?>
								</option>
							<?php } ?>
						</select>
					<?php else : ?>
						<input type="hidden" name="portal_module" value="<?php echo esc_attr( $active_mod ); ?>">
					<?php endif; ?>

					<button type="submit" class="vpdl-btn-submit" style="background: <?php echo esc_attr( $active_cfg['accent'] ); ?>; margin-top: 14px; text-transform: uppercase;">
						<?php esc_html_e( 'SAVE PROFILE', 'vpdl-pulse-portal' ); ?>
					</button>
				</form>
			</aside>
		</div>
	<?php } ?>
</main>

<script>
(function() {
	// 1. Auth tab switcher (Sign In / Create Account)
	var authCard = document.getElementById('vpdlAuthCard');
	function switchAuthTab(tabName) {
		if (!authCard || !tabName) return;
		var tabs = authCard.querySelectorAll('.vpdl-auth-tab');
		var panels = authCard.querySelectorAll('.vpdl-auth-form');
		tabs.forEach(function(t) {
			var active = t.getAttribute('data-tab') === tabName;
			t.classList.toggle('is-active', active);
			t.setAttribute('aria-selected', active ? 'true' : 'false');
		});
		panels.forEach(function(p) {
			p.classList.toggle('is-active', p.getAttribute('data-panel') === tabName);
		});
	}

	if (authCard) {
		authCard.querySelectorAll('.vpdl-auth-tab').forEach(function(tab) {
			tab.addEventListener('click', function() {
				switchAuthTab(tab.getAttribute('data-tab'));
			});
		});
	}

	document.querySelectorAll('[data-switch-tab]').forEach(function(btn) {
		btn.addEventListener('click', function() {
			switchAuthTab(btn.getAttribute('data-switch-tab'));
		});
	});

	// 2. Password show/hide toggles
	document.querySelectorAll('.vpdl-pass-toggle').forEach(function(btn) {
		btn.addEventListener('click', function() {
			var targetId = btn.getAttribute('data-target');
			var input = targetId ? document.getElementById(targetId) : null;
			if (!input) return;
			var isPassword = input.getAttribute('type') === 'password';
			input.setAttribute('type', isPassword ? 'text' : 'password');
			btn.textContent = isPassword ? 'HIDE' : 'SHOW';
		});
	});
})();
</script>

<?php
get_footer();