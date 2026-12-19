<?php
/**
 * Standalone guest authentication document.
 *
 * @package LoginPlus\MobileAuth
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light">
	<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php wp_site_icon(); ?>
	<?php wp_print_styles( array( 'loginplus-frontend' ) ); ?>
</head>
<body class="loginplus-standalone">
	<div id="loginplus-frontend-root"></div>
	<?php wp_print_scripts( array( 'loginplus-frontend' ) ); ?>
</body>
</html>
