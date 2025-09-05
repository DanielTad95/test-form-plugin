<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MPG_Contact_Form {

    public static function shortcode( $atts = [] ) {
        $opts = MPG_Settings::get_options();
        wp_enqueue_style( 'mpg-cf' );
        wp_enqueue_script( 'mpg-cf-validation' );

        $status = isset( $_GET['mpg_cf_status'] ) ? sanitize_key( $_GET['mpg_cf_status'] ) : '';
        $msg = '';
        $msg_class = '';
        if ( 'ok' === $status ) {
            $msg = esc_html( $opts['success_message'] );
            $msg_class = 'success';
        } elseif ( 'invalid_email' === $status ) {
            $msg = esc_html( $opts['invalid_email_message'] );
            $msg_class = 'error';
        } elseif ( 'missing_fields' === $status ) {
            $msg = 'Please fill in all required fields.';
            $msg_class = 'error';
        } elseif ( 'error' === $status ) {
            $msg = esc_html( $opts['error_message'] );
            $msg_class = 'error';
        }

        ob_start();
        ?><div class="mpg-contact-form-wrapper" id="contact"><section class="contact" aria-labelledby="contact-title"><div class="contact__grid-bottom"></div><div class="contact__container"><div><h2 id="contact-title" class="contact__title">Contact</h2><span class="contact__eyebrow"></span><p class="contact__label">Email us here:</p><a class="contact__email" href="mailto:<?php echo esc_attr( $opts['recipient_email'] ); ?>"><?php echo esc_html( $opts['recipient_email'] ); ?></a></div><div><p class="contact__lead"><span>Stay in the loop</span><span>by getting on</span><span>our mailing list</span></p><?php if ( 'ok' === $status ) : ?><div class="form__success"><h3>Thank you.<br>Your message has been successfully sent</h3><p>You can contact us at <a href="mailto:<?php echo esc_attr( $opts['recipient_email'] ); ?>"><?php echo esc_html( $opts['recipient_email'] ); ?></a><br>if you need additional assistance</p></div><?php else : ?><form class="mpg-cf" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php if ( $msg ) : ?><div class="mpg-cf__notice mpg-cf__notice--<?php echo esc_attr( $msg_class ); ?>"><?php echo esc_html( $msg ); ?></div><?php endif; ?><div class="mpg-cf__row form-group"><label class="form-label" for="mpg_cf_first_name">First Name *</label><input type="text" id="mpg_cf_first_name" name="mpg_cf[first_name]" placeholder="FIRST NAME *" required><div class="error-message"></div></div><div class="mpg-cf__row form-group"><label class="form-label" for="mpg_cf_last_name">Last Name *</label><input type="text" id="mpg_cf_last_name" name="mpg_cf[last_name]" placeholder="LAST NAME *" required><div class="error-message"></div></div><div class="mpg-cf__row form-group"><label class="form-label" for="mpg_cf_email">Email *</label><input type="email" id="mpg_cf_email" name="mpg_cf[email]" placeholder="E-MAIL *" required><div class="error-message"></div></div><div class="mpg-cf__row form-group"><label class="form-label" for="mpg_cf_subject">Subject *</label><input type="text" id="mpg_cf_subject" name="mpg_cf[subject]" placeholder="SUBJECT *" required><div class="error-message"></div></div><div class="mpg-cf__row form-group"><label class="form-label" for="mpg_cf_message">Message *</label><textarea id="mpg_cf_message" name="mpg_cf[message]" placeholder="MESSAGE *" rows="4" required class="mpg-cf__textarea"></textarea><div class="error-message"></div></div><input type="hidden" id="mpg_cf_nonce" name="mpg_cf_nonce" value="<?php echo wp_create_nonce( 'mpg_cf_submit' ); ?>"><input type="hidden" name="action" value="mpg_cf_submit"><div class="mpg-cf__row"><button type="submit" class="mpg-cf__submit">SEND<svg width="21" height="11" viewBox="0 0 21 11" aria-hidden="true"><path d="M14.5 2.5H20.5V4.5H14.5V6.5H20.5V8.5H14.5V10.5H8.96289L6.5 8.35742V6.5H0.5V4.5H6.5V2.64258L8.96289 0.5H14.5V2.5ZM8.5 4V7L9.83301 8.5H12.5V2.5H9.83301L8.5 4Z" fill="currentColor"/></svg></button></div></form><?php endif; ?></div></div></section></div><?php
        
        return ob_get_clean();
    }

    public static function handle_submit() {
        if ( ! isset( $_POST['mpg_cf_nonce'] ) || ! wp_verify_nonce( $_POST['mpg_cf_nonce'], 'mpg_cf_submit' ) ) {
            wp_die( 'Security check failed', 403 );
        }

        $referer = wp_get_referer();
        $redirect = $referer ? remove_query_arg( 'mpg_cf_status', $referer ) : home_url( '/' );
        
        // Add anchor to scroll to contact form
        $redirect = $redirect . '#contact';

        $data = isset( $_POST['mpg_cf'] ) && is_array( $_POST['mpg_cf'] ) ? $_POST['mpg_cf'] : [];

        // Sanitize all fields according to TS
        $first_name = isset( $data['first_name'] ) ? sanitize_text_field( $data['first_name'] ) : '';
        $last_name  = isset( $data['last_name'] )  ? sanitize_text_field( $data['last_name'] )  : '';
        $email_in   = isset( $data['email'] )      ? sanitize_email( $data['email'] )           : '';
        $subject    = isset( $data['subject'] )    ? sanitize_text_field( $data['subject'] )    : '';
        $message    = isset( $data['message'] )    ? sanitize_textarea_field( $data['message'] ) : '';

        // Validate required fields
        if ( empty( $first_name ) || empty( $last_name ) || empty( $email_in ) || empty( $subject ) || empty( $message ) ) {
            wp_safe_redirect( add_query_arg( 'mpg_cf_status', 'missing_fields', $redirect ) );
            exit;
        }

        // Enhanced email validation as per TS requirements
        if ( ! self::is_valid_email( $email_in ) ) {
            wp_safe_redirect( add_query_arg( 'mpg_cf_status', 'invalid_email', $redirect ) );
            exit;
        }

        $opts = MPG_Settings::get_options();

        // Build email with user's subject and message
        $full_name = trim( $first_name . ' ' . $last_name );
        
        $repl = [
            '{first_name}' => $first_name,
            '{last_name}'  => $last_name,
            '{name}'       => $full_name,
            '{email}'      => $email_in,
            '{subject}'    => $subject,
            '{message}'    => $message,
            '{site_name}'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
            '{page_url}'   => $referer ? esc_url_raw( $referer ) : home_url( '/' ),
            '{datetime}'   => current_time( 'mysql' ),
        ];

        // Use subject from form
        $mail_subject = $subject;
        $mail_body    = strtr( $opts['message_template'], $repl );

        $to = $opts['recipient_email'];
        if ( empty( $to ) ) {
            $to = get_option( 'admin_email' );
        }
        
        // Ensure we have a valid recipient
        if ( empty( $to ) ) {
            $to = 'daniel17tad@gmail.com'; // Fallback for testing
        }

        // Improved headers for better delivery
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo( 'name' ) . ' <noreply@' . parse_url( home_url(), PHP_URL_HOST ) . '>',
            'Reply-To: ' . $full_name . ' <' . $email_in . '>',
        ];
        
        // Debug info (remove in production)
        error_log( 'Test-Daniel Form - Attempting to send email to: ' . $to );
        error_log( 'Test-Daniel Form - Subject: ' . $mail_subject );
        
        $sent = wp_mail( $to, $mail_subject, $mail_body, $headers );
        
        // Log the result
        error_log( 'Test-Daniel Form - Email sent result: ' . ( $sent ? 'SUCCESS' : 'FAILED' ) );

        // HubSpot integration with actual form data
        $hs_res = MPG_HubSpot::create_contact( $email_in, $first_name, $last_name, $subject, $message );

        // Log only if mail is sent (as per TS requirement). Always include e-mail.
        if ( $sent ) {
            MPG_Logger::log( [
                'email'      => $email_in,
                'first_name' => $first_name,
                'last_name'  => $last_name,
                'subject'    => $subject,
                'message'    => $message,
                'mail_to'    => $to,
                'hubspot'    => $hs_res,
                'datetime'   => current_time( 'mysql' ),
            ] );
        }

        $status = $sent ? 'ok' : 'error';
        wp_safe_redirect( add_query_arg( 'mpg_cf_status', $status, $redirect ) );
        exit;
    }

    private static function is_valid_email( $email ) {
        if ( ! is_string( $email ) || '' === $email ) { return false; }
        $email = trim( $email );
        if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) { return false; }
        // Additional rule: require a dot in the domain (e.g., example@test is invalid)
        if ( ! preg_match( '/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/u', $email ) ) { return false; }
        return true;
    }
}
