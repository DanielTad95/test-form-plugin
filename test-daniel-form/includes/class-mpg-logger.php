<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MPG_Logger {
    public static function log( $data ) {
        if ( ! defined( 'MPG_CF_LOG_FILE' ) ) { return; }
        $record = [
            'ts'       => current_time( 'mysql' ),
            'ip'       => $_SERVER['REMOTE_ADDR'] ?? '',
            'ua'       => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'data'     => $data,
        ];
        $line = wp_json_encode( $record, JSON_UNESCAPED_UNICODE ) . PHP_EOL;
        if ( ! file_exists( MPG_CF_UPLOAD_DIR ) ) {
            wp_mkdir_p( MPG_CF_UPLOAD_DIR );
        }
        @file_put_contents( MPG_CF_LOG_FILE, $line, FILE_APPEND );
    }
}
