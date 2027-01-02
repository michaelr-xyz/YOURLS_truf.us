<?php
/*
Plugin Name: TRUF Backend
Plugin URI: https://truf.us/
Description: A TRUF-branded YOURLS admin theme inspired by the Sleeky layout.
Version: 1.0.0
Author: TRUF.us
*/

if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

yourls_add_action( 'html_head', 'truf_backend_add_assets' );
yourls_add_filter( 'bodyclass', 'truf_backend_body_class' );
yourls_add_action( 'plugins_loaded', 'truf_backend_register_settings' );

function truf_backend_is_styled_page() {
    return yourls_is_admin() || yourls_is_infos();
}

function truf_backend_get_theme() {
    $theme = isset( $_POST['truf_theme_choice'] ) ? $_POST['truf_theme_choice'] : yourls_get_option( 'truf_admin_theme' );

    return in_array( $theme, array( 'light', 'dark' ), true ) ? $theme : 'light';
}

function truf_backend_add_assets() {
    if ( !truf_backend_is_styled_page() ) {
        return;
    }

    $url = yourls_plugin_url( __DIR__ );
    $site_url = yourls_site_url( false );
    $theme = yourls_esc_attr( truf_backend_get_theme() );
    $logo_url = yourls_esc_attr( $site_url . '/frontend/assets/img/logo-black.png' );
    $favicon_url = yourls_esc_attr( $site_url . '/frontend/assets/img/favicon.ico' );
    $frontend_url = yourls_esc_attr( $site_url . '/' );

    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
    echo '<meta name="truf-theme-mode" content="' . $theme . '">' . "\n";
    echo '<meta name="truf-theme-logo" content="' . $logo_url . '">' . "\n";
    echo '<meta name="truf-theme-frontend" content="' . $frontend_url . '">' . "\n";
    echo '<link rel="icon" href="' . $favicon_url . '">' . "\n";
    echo '<link rel="stylesheet" href="' . yourls_esc_attr( $url . '/assets/css/theme.css' ) . '">' . "\n";
    echo '<script defer src="' . yourls_esc_attr( $url . '/assets/js/theme.js' ) . '"></script>' . "\n";
}

function truf_backend_body_class( $bodyclass ) {
    if ( !truf_backend_is_styled_page() ) {
        return $bodyclass;
    }

    $bodyclass = trim( $bodyclass );

    return ( $bodyclass === '' ? '' : $bodyclass . ' ' ) . 'truf-theme-' . truf_backend_get_theme() . ' ';
}

function truf_backend_register_settings() {
    yourls_register_plugin_page( 'truf_theme_settings', 'TRUF Theme', 'truf_backend_settings_page' );
}

function truf_backend_settings_page() {
    if ( isset( $_POST['truf_theme_choice'] ) ) {
        yourls_verify_nonce( 'truf_theme_settings' );

        $theme = $_POST['truf_theme_choice'];
        if ( !in_array( $theme, array( 'light', 'dark' ), true ) ) {
            yourls_die( 'Invalid TRUF theme choice.' );
        }

        yourls_update_option( 'truf_admin_theme', $theme );
    }

    $theme = truf_backend_get_theme();
    $nonce = yourls_create_nonce( 'truf_theme_settings' );
    ?>
    <main class="truf-theme-settings">
        <h2><?php yourls_e( 'TRUF Theme Settings' ); ?></h2>
        <form method="post">
            <input type="hidden" name="nonce" value="<?php echo yourls_esc_attr( $nonce ); ?>">
            <p>
                <label for="truf-theme-choice"><?php yourls_e( 'Appearance' ); ?></label>
                <select id="truf-theme-choice" name="truf_theme_choice">
                    <option value="light" <?php echo $theme === 'light' ? 'selected' : ''; ?>><?php yourls_e( 'Light' ); ?></option>
                    <option value="dark" <?php echo $theme === 'dark' ? 'selected' : ''; ?>><?php yourls_e( 'Dark' ); ?></option>
                </select>
            </p>
            <p><input type="submit" class="button" value="<?php yourls_e( 'Save' ); ?>"></p>
        </form>
    </main>
    <?php
}
