<?php
/**
 * CSV, HTML and saved settings.
 *
 * @package StockExporterForWooCommerce
 */

class OutputTest extends NakedCat_Tests_TestCase {

	private function report( $value ) {
		return array(
			'header'   => array( 'Product' ),
			'columns'  => array( 'product' ),
			'rows'     => array( array( $value ) ),
			'products' => 1,
		);
	}

	public function test_csv_quotes_are_doubled() {
		$this->assertSame( '"12"" ruler"', ( new WC_Stock_Reporter() )->csv_cell( '12" ruler' ) );
	}

	public function test_csv_formulas_are_neutralised_and_numbers_kept() {
		$reporter = new WC_Stock_Reporter();
		foreach ( array( '=1+1', '+A1', '-A1', '@SUM(A1)' ) as $value ) {
			$this->assertSame( '"\'' . $value . '"', $reporter->csv_cell( $value ) );
		}
		$this->assertSame( '"-3"', $reporter->csv_cell( -3 ) );
	}

	public function test_csv_is_utf16le_with_bom() {
		$csv = ( new WC_Stock_Reporter() )->build_csv( $this->report( 'Caçarola' ) );
		$this->assertStringStartsWith( "\xFF\xFE", $csv );
		$this->assertSame( "\"Product\"\n\"Caçarola\"", iconv( 'UTF-16LE', 'UTF-8', substr( $csv, 2 ) ) );
	}

	public function test_html_table_strips_scripts() {
		ob_start();
		( new WC_Stock_Reporter() )->render_table( $this->report( '<script>alert(1)</script><img src="x" onerror="alert(1)">' ) );
		$html = ob_get_clean();
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'onerror', $html );
	}

	public function test_only_known_settings_are_kept() {
		$settings = ( new WC_Stock_Reporter() )->sanitize_settings(
			array(
				'woocoomerce_stock_export_output'             => 'evil',
				'woocoomerce_stock_export_fields'             => array( 'sku', 'nope' ),
				'woocoomerce_stock_export_exclude_meta_value' => '<5',
				'stock_export_nonce_field'                    => 'abc',
			)
		);
		$this->assertSame( 'csv', $settings['woocoomerce_stock_export_output'] );
		$this->assertSame( array( 'sku' ), $settings['woocoomerce_stock_export_fields'] );
		$this->assertSame( '<5', $settings['woocoomerce_stock_export_exclude_meta_value'] );
		$this->assertArrayNotHasKey( 'stock_export_nonce_field', $settings );
	}

	public function test_settings_saved_by_1_5_lose_their_slashes() {
		$this->set_option(
			'woocoomerce_stock_export',
			array(
				'woocoomerce_stock_export_exclude_meta_value' => "Men\\'s",
				'stock_export_nonce_field'                    => 'abc',
			)
		);
		$this->assertSame( "Men's", ( new WC_Stock_Reporter() )->get_settings()['woocoomerce_stock_export_exclude_meta_value'] );
	}
}
