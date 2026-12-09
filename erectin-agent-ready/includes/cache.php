<?php
/**
 * Page caches and Markdown negotiation.
 *
 * LiteSpeed's server-level cache answers before WordPress runs and ignores
 * "Vary: Accept", so an agent asking for Markdown got the cached HTML page.
 * This adds a rule at the top of .htaccess so requests that ask for Markdown
 * bypass the LiteSpeed cache. It is removed again on deactivation.
 */
defined( 'ABSPATH' ) || exit;

const EAR_HTACCESS_MARKER = 'Erectin Agent Ready';

function ear_htaccess_block() {
	return array(
		'<IfModule LiteSpeed>',
		'RewriteEngine on',
		'RewriteCond %{HTTP_ACCEPT} text/(x-)?markdown [NC]',
		'RewriteRule .* - [E=Cache-Control:no-cache]',
		'</IfModule>',
	);
}

/**
 * Put (or remove) our block at the very top of .htaccess, before the
 * WordPress and LiteSpeed blocks, whose [L] rules would otherwise stop it.
 *
 * @param bool $install
 * @return bool
 */
function ear_update_htaccess( $install = true ) {
	$file = get_home_path() . '.htaccess';
	if ( ! file_exists( $file ) || ! is_writable( $file ) ) {
		return false;
	}
	$contents = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$pattern  = '~# BEGIN ' . preg_quote( EAR_HTACCESS_MARKER, '~' ) . '.*?# END ' . preg_quote( EAR_HTACCESS_MARKER, '~' ) . "\r?\n*~s";
	$stripped = preg_replace( $pattern, '', $contents );
	$new      = $install
		? '# BEGIN ' . EAR_HTACCESS_MARKER . "\n" . implode( "\n", ear_htaccess_block() ) . "\n# END " . EAR_HTACCESS_MARKER . "\n\n" . ltrim( $stripped )
		: $stripped;
	if ( $new === $contents ) {
		return true;
	}
	return false !== file_put_contents( $file, $new, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

// Install once per plugin version (covers updates, which don't run the activation hook).
add_action( 'admin_init', static function () {
	if ( get_option( 'ear_htaccess_version' ) === EAR_VERSION ) {
		return;
	}
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( ear_update_htaccess( true ) ) {
		update_option( 'ear_htaccess_version', EAR_VERSION, false );
	}
} );

register_deactivation_hook( EAR_FILE, static function () {
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	ear_update_htaccess( false );
	delete_option( 'ear_htaccess_version' );
} );
