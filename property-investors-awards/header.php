<?php
/**
 * Theme header template.
 *
 * @package Property_Investors_Awards
 */

defined( 'ABSPATH' ) || exit;

$pia_runtime_payload = array(
	'isWordPress'   => true,
	'themeUri'      => get_template_directory_uri(),
	'restUrl'       => esc_url_raw( rest_url() ),
	'nonce'         => wp_create_nonce( 'wp_rest' ),
	'eventConfig'   => pia_get_event_config(),
	'paymentConfig' => pia_get_public_payment_config(),
);
?><!doctype html>
<html <?php language_attributes(); ?> class="scroll-smooth">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( get_template_directory_uri() . '/assets/logos/pia_favicon.svg' ); ?>" />
	<script>window.PIA_WP_DATA = <?php echo wp_json_encode( $pia_runtime_payload ); ?>;</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-[#111013] text-[#F7F4EF] antialiased selection:bg-[#C5A15A]/30 selection:text-[#F7F4EF]' ); ?>>
<?php wp_body_open(); ?>
