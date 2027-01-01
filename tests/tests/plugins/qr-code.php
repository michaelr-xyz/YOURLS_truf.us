<?php

require_once YOURLS_ABSPATH.'/user/plugins/qr-code/plugin.php';

class Plugin_Qr_Code_Tests extends PHPUnit\Framework\TestCase {

    public function test_svg_url_uses_the_canonical_short_url() {
        $url = ozh_yourls_qrcode_api_url( 'abc123', 'svg' );
        $params = array();
        parse_str( parse_url( $url, PHP_URL_QUERY ), $params );

        $this->assertSame( 'api.qrserver.com', parse_url( $url, PHP_URL_HOST ) );
        $this->assertSame( 'svg', $params['format'] );
        $this->assertSame( '200x200', $params['size'] );
        $this->assertSame( YOURLS_SITE.'/abc123', $params['data'] );
    }

    public function test_unknown_format_falls_back_to_png() {
        $url = ozh_yourls_qrcode_api_url( 'abc123', 'html' );
        $params = array();
        parse_str( parse_url( $url, PHP_URL_QUERY ), $params );

        $this->assertSame( 'png', $params['format'] );
    }
}