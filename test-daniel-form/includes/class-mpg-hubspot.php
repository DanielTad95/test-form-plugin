<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MPG_HubSpot {
    public static function create_contact( $email, $first_name = '', $last_name = '', $subject = '', $message = '' ) {
        $opts = MPG_Settings::get_options();
        if ( empty( $opts['hubspot_enable'] ) || empty( $opts['hubspot_token'] ) ) {
            return [ 'ok' => false, 'skipped' => true, 'message' => 'HubSpot disabled or token missing' ];
        }

        $url = 'https://api.hubapi.com/crm/v3/objects/contacts';
        $body = [
            'properties' => [
                'email'     => $email,
                'firstname' => $first_name,
                'lastname'  => $last_name,
                // these custom properties must exist in HubSpot or will be ignored
                'subject'   => $subject,
                'message'   => wp_strip_all_tags( $message ),
            ],
        ];

        $response = wp_remote_post( $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $opts['hubspot_token'],
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
            'body'    => wp_json_encode( $body ),
        ] );

        if ( is_wp_error( $response ) ) {
            return [ 'ok' => false, 'error' => $response->get_error_message() ];
        }

        $code = wp_remote_retrieve_response_code( $response );
        $resp_body = wp_remote_retrieve_body( $response );
        $ok = $code >= 200 && $code < 300;
        return [ 'ok' => $ok, 'status' => $code, 'body' => $resp_body ];
    }
}
