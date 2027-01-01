<?php
/*
Plugin Name: QR Code Short URLS
Plugin URI: https://yourls.org/
Description: Add .qr to shorturls to display QR Code
Version: 1.1
Author: Ozh
Author URI: https://ozh.org/
*/

// Kick in if the loader does not recognize a valid pattern
yourls_add_action('redirect_keyword_not_found', 'ozh_yourls_qrcode', 1);

function ozh_yourls_qrcode_api_url( $keyword, $format = 'png' ) {
        $format = $format === 'svg' ? 'svg' : 'png';
        $params = array(
                'size' => '200x200',
                'qzone' => 2,
                'ecc' => 'H',
                'format' => $format,
                'data' => YOURLS_SITE.'/'.$keyword,
        );

        return 'https://api.qrserver.com/v1/create-qr-code/?'.http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
}

function ozh_yourls_qrcode_add_logo( $svg ) {
        $logo_path = YOURLS_ABSPATH.'/frontend/assets/img/logo-black.png';
        if( !is_readable( $logo_path ) ) {
                return false;
        }

        $logo = file_get_contents( $logo_path );
        if( $logo === false || !preg_match( '/<svg(?:\s|>)/i', $svg ) ) {
                return false;
        }

        $logo_data = base64_encode( $logo );
        $overlay = '<rect x="40%" y="40%" width="20%" height="20%" fill="#fff"/>'
                .'<image x="42%" y="42%" width="16%" height="16%" href="data:image/png;base64,'.$logo_data.'"/>';
        $replacements = 0;
        $svg = preg_replace( '/<\/svg\s*>/i', $overlay.'</svg>', $svg, 1, $replacements );

        return $replacements === 1 ? $svg : false;
}

function ozh_yourls_qrcode( $request ) {
        // Get authorized charset in keywords and make a regexp pattern
        $pattern = yourls_make_regexp_pattern( yourls_get_shorturl_charset() );

        // Shorturl is like bleh.qr?
        if( preg_match( "@^([$pattern]+)\.qr?/?$@", $request[0], $matches ) ) {
                // this shorturl exists?
                $keyword = yourls_sanitize_keyword( $matches[1] );
                if( yourls_is_shorturl( $keyword ) ) {
                        $is_download = isset( $_GET['download'] ) && $_GET['download'] === '1';
                        $format = $is_download || ( isset( $_GET['format'] ) && $_GET['format'] === 'svg' ) ? 'svg' : 'png';
                        $qr_url = ozh_yourls_qrcode_api_url( $keyword, $format );

                        if( $is_download ) {
                                $response = yourls_http_get( $qr_url, array( 'Accept' => 'image/svg+xml' ), array(), array( 'timeout' => 10 ) );
                                $svg = is_object( $response ) && isset( $response->body ) ? $response->body : '';

                                if( !is_object( $response ) || $response->status_code !== 200 || !preg_match( '/<svg(?:\s|>)/i', $svg ) ) {
                                        http_response_code( 502 );
                                        exit( 'QR code unavailable' );
                                }

                                $svg = ozh_yourls_qrcode_add_logo( $svg );
                                if( $svg === false ) {
                                        http_response_code( 502 );
                                        exit( 'QR code unavailable' );
                                }

                                $filename = preg_replace( '/[^A-Za-z0-9_-]/', '', $keyword );
                                while( ob_get_level() > 0 ) {
                                        if( !ob_end_clean() ) {
                                                break;
                                        }
                                }
                                header( 'Content-Type: image/svg+xml; charset=utf-8' );
                                header( 'Content-Disposition: attachment; filename="qr-'.( $filename ?: 'code' ).'.svg"' );
                                header( 'X-Content-Type-Options: nosniff' );
                                header( 'Cache-Control: no-store' );
                                echo $svg;
                                exit;
                        }

                        // API documentation: https://goqr.me/api/doc/create-qr-code/
                        header( 'Location: '.$qr_url );
                        exit;
                }
        }
}
