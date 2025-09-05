<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MPG_Settings {
    const OPTION_KEY = 'mpg_cf_options';

    public static function init() {
        add_action( 'admin_menu', [ __CLASS__, 'add_menu' ] );
        add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
    }

    public static function defaults() {
        return [
            'recipient_email'       => 'daniel17tad@gmail.com',
            'subject_template'      => 'New inquiry from {site_name}',
            'message_template'      => "Hello!<br><br>A new message has been submitted from the contact form.<br><br>Name: {first_name} {last_name}<br>Email: {email}<br>Subject: {subject}<br>Message: {message}<br><br>Page URL: {page_url}<br>Date/Time: {datetime}",
            'success_message'       => 'Thank you! Your message has been sent.',
            'invalid_email_message' => 'Please enter a valid email address (e.g., example@site.com).',
            'error_message'         => 'Oops! Failed to send message. Please try again later.',
            'hubspot_enable'        => 0,
            'hubspot_token'         => '',
        ];
    }

    public static function get_options() {
        $opts = get_option( self::OPTION_KEY, [] );
        return wp_parse_args( $opts, self::defaults() );
    }

    public static function add_menu() {
        add_options_page(
            'Test-Daniel Form',
            'Test-Daniel Form',
            'manage_options',
            'mpg-contact-form',
            [ __CLASS__, 'render_page' ]
        );
    }

    public static function register_settings() {
        register_setting( 'mpg_cf_group', self::OPTION_KEY, [ __CLASS__, 'sanitize' ] );

        add_settings_section( 'mpg_cf_main', 'Main Settings', '__return_false', 'mpg-contact-form' );

        add_settings_field( 'recipient_email', 'Recipient Email', [ __CLASS__, 'field_text' ], 'mpg-contact-form', 'mpg_cf_main', [ 'key' => 'recipient_email', 'type' => 'email', 'placeholder' => 'you@example.com' ] );
        add_settings_field( 'subject_template', 'Email Subject Template', [ __CLASS__, 'field_text' ], 'mpg-contact-form', 'mpg_cf_main', [ 'key' => 'subject_template', 'type' => 'text' ] );
        add_settings_field( 'message_template', 'Message Template (HTML)', [ __CLASS__, 'field_textarea' ], 'mpg-contact-form', 'mpg_cf_main', [ 'key' => 'message_template' ] );

        add_settings_section( 'mpg_cf_ui', 'User Messages', '__return_false', 'mpg-contact-form' );
        add_settings_field( 'success_message', 'Success Message', [ __CLASS__, 'field_text' ], 'mpg-contact-form', 'mpg_cf_ui', [ 'key' => 'success_message', 'type' => 'text' ] );
        add_settings_field( 'invalid_email_message', 'Invalid Email Message', [ __CLASS__, 'field_text' ], 'mpg-contact-form', 'mpg_cf_ui', [ 'key' => 'invalid_email_message', 'type' => 'text' ] );
        add_settings_field( 'error_message', 'General Error Message', [ __CLASS__, 'field_text' ], 'mpg-contact-form', 'mpg_cf_ui', [ 'key' => 'error_message', 'type' => 'text' ] );

        add_settings_section( 'mpg_cf_hs', 'HubSpot Integration', '__return_false', 'mpg-contact-form' );
        add_settings_field( 'hubspot_enable', 'Enable Contact Creation', [ __CLASS__, 'field_checkbox' ], 'mpg-contact-form', 'mpg_cf_hs', [ 'key' => 'hubspot_enable' ] );
        add_settings_field( 'hubspot_token', 'Private App Token', [ __CLASS__, 'field_text' ], 'mpg-contact-form', 'mpg_cf_hs', [ 'key' => 'hubspot_token', 'type' => 'password', 'placeholder' => 'pat-xxxxx' ] );
    }

    public static function sanitize( $input ) {
        $d = self::defaults();
        $out = [];
        $out['recipient_email']       = isset( $input['recipient_email'] ) ? sanitize_email( $input['recipient_email'] ) : $d['recipient_email'];
        $out['subject_template']      = isset( $input['subject_template'] ) ? sanitize_text_field( $input['subject_template'] ) : $d['subject_template'];
        $out['message_template']      = isset( $input['message_template'] ) ? wp_kses_post( $input['message_template'] ) : $d['message_template'];
        $out['success_message']       = isset( $input['success_message'] ) ? sanitize_text_field( $input['success_message'] ) : $d['success_message'];
        $out['invalid_email_message'] = isset( $input['invalid_email_message'] ) ? sanitize_text_field( $input['invalid_email_message'] ) : $d['invalid_email_message'];
        $out['error_message']         = isset( $input['error_message'] ) ? sanitize_text_field( $input['error_message'] ) : $d['error_message'];
        $out['hubspot_enable']        = ! empty( $input['hubspot_enable'] ) ? 1 : 0;
        $out['hubspot_token']         = isset( $input['hubspot_token'] ) ? sanitize_text_field( $input['hubspot_token'] ) : '';
        return $out;
    }

    public static function field_text( $args ) {
        $opts = self::get_options();
        $key = esc_attr( $args['key'] );
        $type = isset( $args['type'] ) ? esc_attr( $args['type'] ) : 'text';
        $placeholder = isset( $args['placeholder'] ) ? esc_attr( $args['placeholder'] ) : '';
        printf(
            '<input type="%s" name="%s[%s]" value="%s" class="regular-text" placeholder="%s" />',
            $type,
            esc_attr( self::OPTION_KEY ),
            $key,
            esc_attr( $opts[$key] ?? '' ),
            $placeholder
        );
    }

    public static function field_textarea( $args ) {
        $opts = self::get_options();
        $key = esc_attr( $args['key'] );
        printf(
            '<textarea name="%s[%s]" rows="8" class="large-text code">%s</textarea>',
            esc_attr( self::OPTION_KEY ),
            $key,
            esc_textarea( $opts[$key] ?? '' )
        );
        echo '<p class="description">Available placeholders: {name}, {first_name}, {last_name}, {email}, {subject}, {message}, {site_name}, {page_url}, {datetime}</p>';
    }

    public static function field_checkbox( $args ) {
        $opts = self::get_options();
        $key = esc_attr( $args['key'] );
        $checked = ! empty( $opts[$key] ) ? 'checked' : '';
        printf('<label><input type="checkbox" name="%s[%s]" value="1" %s> Enable</label>', esc_attr( self::OPTION_KEY ), $key, $checked );
    }

    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<div class="wrap"><h1>Test-Daniel Form Settings</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields( 'mpg_cf_group' );
        do_settings_sections( 'mpg-contact-form' );
        submit_button();
        echo '</form></div>';
    }
}

MPG_Settings::init();
