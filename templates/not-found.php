<?php
/**
 * Fallback template for blocked WordPress login requests.
 *
 * @package LoginPlus\MobileAuth
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'loginplus-not-found' ); ?>>
<?php wp_body_open(); ?>
<main><h1><?php esc_html_e( 'Page not found.', 'loginplus-mobile-auth' ); ?></h1></main>
<?php wp_footer(); ?>
</body>
</html>
