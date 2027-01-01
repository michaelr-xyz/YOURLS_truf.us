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
        $this->assertSame( 'H', $params['ecc'] );
        $this->assertSame( YOURLS_SITE.'/abc123', $params['data'] );
    }

    public function test_svg_logo_is_embedded_in_the_downloaded_code() {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"></svg>';
        $branded_svg = ozh_yourls_qrcode_add_logo( $svg );

        $this->assertIsString( $branded_svg );
        $this->assertStringContainsString( '<rect x="40%" y="40%" width="20%" height="20%" fill="#000"/>', $branded_svg );
        $this->assertStringContainsString( 'data:image/png;base64,', $branded_svg );
        $this->assertStringEndsWith( '</svg>', $branded_svg );
    }

    public function test_unknown_format_falls_back_to_png() {
        $url = ozh_yourls_qrcode_api_url( 'abc123', 'html' );
        $params = array();
        parse_str( parse_url( $url, PHP_URL_QUERY ), $params );

        $this->assertSame( 'png', $params['format'] );
    }
}