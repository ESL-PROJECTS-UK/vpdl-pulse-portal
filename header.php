<?php
/**
 * Portal Header Template (Dynamic Subdomain-Locked Menu)
 *
 * Detects the originating subdomain (SDM, PDM, PMC, BSM, Schemes/Construction)
 * via URL param, HTTP_REFERER, or cookie, and displays ONLY that module's menu.
 *
 * @package VPDL_Pulse_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$modules = function_exists( 'vpdl_portal_modules' ) ? vpdl_portal_modules() : array(
	'sdm'     => array( 'label' => 'SDM', 'title' => 'Structural Design & Engineering', 'accent' => '#D71920', 'badge' => '#5C4D8C' ),
	'pdm'     => array( 'label' => 'PDM', 'title' => 'Planning Design & Approvals', 'accent' => '#0F766E', 'badge' => '#115E59' ),
	'pmc'     => array( 'label' => 'PMC', 'title' => 'Project Management & Control', 'accent' => '#1D4ED8', 'badge' => '#1E40AF' ),
	'bsm'     => array( 'label' => 'BSM', 'title' => 'Building Surveys & Party Wall', 'accent' => '#B45309', 'badge' => '#92400E' ),
	'schemes' => array( 'label' => 'CONSTRUCTION', 'title' => 'Construction Schemes & Delivery', 'accent' => '#6D28D9', 'badge' => '#5B21B6' ),
);

// Helper: Detect discipline from URL -> HTTP_REFERER (subdomain) -> Cookie -> Default 'sdm'.
$detected_mod = '';

// 1. Check URL parameters (?discipline=bsm or ?portal=bsm).
if ( ! empty( $_GET['discipline'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$candidate = sanitize_key( wp_unslash( $_GET['discipline'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $modules[ $candidate ] ) ) {
		$detected_mod = $candidate;
	}
} elseif ( ! empty( $_GET['portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$candidate = sanitize_key( wp_unslash( $_GET['portal'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $modules[ $candidate ] ) ) {
		$detected_mod = $candidate;
	}
}

// 2. If not in URL, detect from HTTP_REFERER subdomain (e.g., https://bsm.vpdl.co.uk/).
if ( '' === $detected_mod && ! empty( $_SERVER['HTTP_REFERER'] ) ) {
	$ref_host = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST );
	if ( $ref_host ) {
		$sub = strtolower( strtok( $ref_host, '.' ) );
		if ( 'construction' === $sub ) {
			$sub = 'schemes';
		}
		if ( isset( $modules[ $sub ] ) ) {
			$detected_mod = $sub;
		}
	}
}

// 3. Fallback to saved Cookie if user is already browsing inside Pulse.
if ( '' === $detected_mod && ! empty( $_COOKIE['vpdl_active_discipline'] ) ) {
	$cookie_mod = sanitize_key( wp_unslash( $_COOKIE['vpdl_active_discipline'] ) );
	if ( isset( $modules[ $cookie_mod ] ) ) {
		$detected_mod = $cookie_mod;
	}
}

// 4. Final default fallback.
if ( '' === $detected_mod || ! isset( $modules[ $detected_mod ] ) ) {
	$detected_mod = function_exists( 'vpdl_portal_detect_module' ) ? vpdl_portal_detect_module() : 'sdm';
	if ( ! isset( $modules[ $detected_mod ] ) ) {
		$detected_mod = 'sdm';
	}
}

// Save cookie so the menu stays locked across login/redirects.
if ( ! headers_sent() && ( empty( $_COOKIE['vpdl_active_discipline'] ) || $_COOKIE['vpdl_active_discipline'] !== $detected_mod ) ) {
	setcookie( 'vpdl_active_discipline', $detected_mod, time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
}

$active_mod   = $detected_mod;
$active_cfg   = $modules[ $active_mod ];
$portal_url   = home_url( '/portal/' );
$module_url   = add_query_arg( array( 'portal' => $active_mod, 'discipline' => $active_mod ), $portal_url );
$current_user = is_user_logged_in() ? wp_get_current_user() : null;
$logout_url   = wp_logout_url( $module_url );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'vpdl-portal-body' ); ?>>
<?php wp_body_open(); ?>

<header class="vpdl-topbar" style="border-bottom: 3px solid <?php echo esc_attr( $active_cfg['accent'] ); ?>;">
	<div class="vpdl-topbar-inner">
		<div class="vpdl-brand">
			<span class="vpdl-brand-badge" style="background: <?php echo esc_attr( $active_cfg['accent'] ); ?>; text-transform: uppercase;">
				<?php echo esc_html( strtoupper( $active_cfg['label'] ) ); ?>
			</span>
			<div>
				<div class="vpdl-brand-title" style="text-transform: uppercase;">PULSE PORTAL</div>
				<div class="vpdl-brand-sub"><?php echo esc_html( $active_cfg['title'] ); ?></div>
			</div>
		</div>

		<nav class="vpdl-portal-nav" aria-label="<?php esc_attr_e( 'Active Module', 'vpdl-pulse-portal' ); ?>">
			<a
				href="<?php echo esc_url( $module_url ); ?>"
				class="vpdl-nav-pill is-active"
				style="text-transform: uppercase; background: <?php echo esc_attr( $active_cfg['accent'] ); ?>; border-color: <?php echo esc_attr( $active_cfg['accent'] ); ?>;"
			>
				<?php echo esc_html( strtoupper( $active_cfg['label'] ) ); ?>
			</a>
		</nav>

		<div class="vpdl-user-actions">
			<?php if ( $current_user ) : ?>
				<span class="vpdl-user-chip" style="text-transform: uppercase;">
					<?php echo esc_html( strtoupper( $current_user->display_name ) ); ?>
				</span>
				<a class="vpdl-btn-outline" href="<?php echo esc_url( $logout_url ); ?>" style="text-transform: uppercase;">
					<?php esc_html_e( 'LOGOUT', 'vpdl-pulse-portal' ); ?>
				</a>
			<?php else : ?>
				<a class="vpdl-btn-solid" href="#vpdlAuthCard" style="background: <?php echo esc_attr( $active_cfg['accent'] ); ?>; text-transform: uppercase;">
					<?php esc_html_e( 'SIGN IN', 'vpdl-pulse-portal' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</header>