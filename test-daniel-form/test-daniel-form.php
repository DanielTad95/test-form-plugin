<?php
/**
 * Plugin Name: Test-Daniel Form
 * Description: Custom contact form that sends mail, creates HubSpot contact, validates email, and logs sent messages.
 * Version: 1.0.0
 * Author: Daniel Tadevosyan
 * Text Domain: test-daniel-form
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// --- Constants ---
if ( ! defined( 'MPG_CF_VERSION' ) ) {
    define( 'MPG_CF_VERSION', '1.0.0' );
}
if ( ! defined( 'MPG_CF_PLUGIN_DIR' ) ) {
    define( 'MPG_CF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'MPG_CF_PLUGIN_URL' ) ) {
    define( 'MPG_CF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

// Defer upload dir calculation until init where wp_upload_dir() is safe.
function mpg_cf_define_upload_constants() {
    $uploads = wp_get_upload_dir();
    if ( ! defined( 'MPG_CF_UPLOAD_DIR' ) ) {
        define( 'MPG_CF_UPLOAD_DIR', trailingslashit( $uploads['basedir'] ) . 'mpg-contact-form' );
    }
    if ( ! defined( 'MPG_CF_LOG_FILE' ) ) {
        define( 'MPG_CF_LOG_FILE', trailingslashit( MPG_CF_UPLOAD_DIR ) . 'messages.log' );
    }
}
add_action( 'init', 'mpg_cf_define_upload_constants', 1 );

// --- Includes ---
require_once MPG_CF_PLUGIN_DIR . 'includes/class-mpg-settings.php';
require_once MPG_CF_PLUGIN_DIR . 'includes/class-mpg-logger.php';
require_once MPG_CF_PLUGIN_DIR . 'includes/class-mpg-hubspot.php';
require_once MPG_CF_PLUGIN_DIR . 'includes/class-mpg-contact-form.php';

// --- Activation: ensure upload dir & log file ---
register_activation_hook( __FILE__, function () {
    mpg_cf_define_upload_constants();
    if ( ! file_exists( MPG_CF_UPLOAD_DIR ) ) {
        wp_mkdir_p( MPG_CF_UPLOAD_DIR );
    }
    if ( ! file_exists( MPG_CF_LOG_FILE ) ) {
        @touch( MPG_CF_LOG_FILE );
    }
} );

// --- Shortcode ---
add_action( 'init', function () {
    add_shortcode( 'mpg_contact_form', [ 'MPG_Contact_Form', 'shortcode' ] );
    add_shortcode( 'test_daniel_form', [ 'MPG_Contact_Form', 'shortcode' ] ); // Alternative shortcode
} );

// --- Admin settings ---
add_action( 'init', function () {
    MPG_Settings::init();
} );

// --- Form handlers ---
add_action( 'admin_post_nopriv_mpg_cf_submit', [ 'MPG_Contact_Form', 'handle_submit' ] );
add_action( 'admin_post_mpg_cf_submit', [ 'MPG_Contact_Form', 'handle_submit' ] );

// --- Assets ---
add_action( 'wp_enqueue_scripts', function () {
    wp_register_style( 'mpg-cf', MPG_CF_PLUGIN_URL . 'assets/css/form.css', [], MPG_CF_VERSION );
    wp_register_script( 'mpg-cf-validation', MPG_CF_PLUGIN_URL . 'assets/js/form-validation.js', [], MPG_CF_VERSION, true );
} );

// --- Prevent wpautop for our shortcode ---
add_filter( 'the_content', function( $content ) {
    // If content contains our shortcode, process it separately
    if ( has_shortcode( $content, 'mpg_contact_form' ) ) {
        // Temporarily disable wpautop
        remove_filter( 'the_content', 'wpautop' );
        // Process shortcode
        $content = do_shortcode( $content );
        // Re-enable wpautop
        add_filter( 'the_content', 'wpautop' );
        return $content;
    }
    return $content;
}, 9 ); // Priority 9, to execute before wpautop (priority 10)
