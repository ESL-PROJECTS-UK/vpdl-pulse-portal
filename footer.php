<?php
/**
 * Portal Footer
 *
 * @package VPDL_Pulse_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="vpdl-footer">
	<div class="vpdl-footer-inner">
		<span><?php esc_html_e( 'Pulse Portal • VPDLManagement', 'vpdl-pulse-portal' ); ?></span>
		<span><?php echo esc_html( gmdate( 'Y' ) ); ?></span>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>