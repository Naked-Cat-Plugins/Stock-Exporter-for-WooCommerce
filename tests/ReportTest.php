<?php
/**
 * The report: which products are listed and what each line says.
 *
 * @package StockExporterForWooCommerce
 */

class ReportTest extends NakedCat_Tests_TestCase {

	private const MARK = 'ZZWSETEST';

	private function reporter() {
		return new WC_Stock_Reporter();
	}

	private function simple( $name, $props = array() ) {
		return $this->make_product(
			5,
			array_merge(
				array(
					'name'           => self::MARK . ' ' . $name,
					'manage_stock'   => true,
					'stock_quantity' => 3,
				),
				$props
			)
		);
	}

	private function variable( $name, $stocks, $status = 'publish' ) {
		$parent = new WC_Product_Variable();
		$parent->set_name( self::MARK . ' ' . $name );
		$parent->set_status( $status );
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( 'Size' );
		$attribute->set_options( array_keys( $stocks ) );
		$attribute->set_variation( true );
		$parent->set_attributes( array( $attribute ) );
		$parent->save();
		$ids = array();
		foreach ( $stocks as $size => $stock ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $parent->get_id() );
			$variation->set_attributes( array( 'size' => $size ) );
			$variation->set_regular_price( '2' );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( $stock );
			$variation->update_meta_data( 'zzwse_flag', 'flag-' . $size );
			$ids[ $size ] = $variation->save();
		}
		$this->on_teardown(
			function () use ( $ids, $parent ) {
				foreach ( array_merge( array_values( $ids ), array( $parent->get_id() ) ) as $id ) {
					wp_delete_post( $id, true );
				}
			}
		);
		return $ids;
	}

	/** Lines of the test products only. */
	private function rows( $settings = array(), $fields = array( 'id' ) ) {
		$reporter = $this->reporter();
		$prefixed = array( 'woocoomerce_stock_export_fields' => $fields );
		foreach ( $settings as $key => $value ) {
			$prefixed[ 'woocoomerce_stock_export_' . $key ] = $value;
		}
		$report = $reporter->get_report( $reporter->sanitize_settings( $prefixed ) );
		return array_values(
			array_filter(
				$report['rows'],
				function ( $row ) {
					return false !== strpos( implode( ' ', array_map( 'strval', $row ) ), self::MARK );
				}
			)
		);
	}

	private function ids( $settings = array() ) {
		return array_map( 'intval', array_column( $this->rows( $settings ), 0 ) );
	}

	public function test_out_of_stock_variations_are_listed_when_the_shop_hides_them() {
		$this->set_option( 'woocommerce_hide_out_of_stock_items', 'yes' );
		$ids = $this->variable( 'shirt', array( 'S' => 0, 'M' => 5 ) );
		$this->assertEqualsCanonicalizing( array_values( $ids ), $this->ids() );
	}

	public function test_meta_exclusion_applies_to_variations() {
		$ids = $this->variable( 'shirt', array( 'S' => 1, 'M' => 5 ) );
		foreach ( array( 'all', 'managed' ) as $products ) {
			$listed = $this->ids(
				array(
					'products'           => $products,
					'exclude_meta_key'   => 'zzwse_flag',
					'exclude_meta_value' => 'flag-M',
				)
			);
			$this->assertSame( array( $ids['S'] ), $listed, $products );
		}
	}

	public function test_variations_of_draft_products_are_not_listed() {
		$this->variable( 'draft', array( 'S' => 1 ), 'draft' );
		$this->assertSame( array(), $this->ids( array( 'products' => 'managed' ) ) );
	}

	public function test_exclude_by_stock() {
		$low  = $this->simple( 'low', array( 'stock_quantity' => 0 ) )->get_id();
		$high = $this->simple( 'high', array( 'stock_quantity' => 8 ) )->get_id();
		$free = $this->simple( 'unmanaged', array( 'manage_stock' => false ) )->get_id();
		$this->assertSame(
			array( $high ),
			$this->ids(
				array(
					'exclude_stock'         => '0',
					'exclude_stock_compare' => '<=',
				)
			)
		);
		$this->assertEqualsCanonicalizing( array( $low, $high, $free ), $this->ids() );
		$this->assertEqualsCanonicalizing( array( $low, $high ), $this->ids( array( 'products' => 'managed' ) ) );
	}

	public function test_variation_names_have_no_html_entities() {
		$this->variable( 'shirt', array( 'S' => 1 ) );
		$rows = $this->rows( array(), array() );
		$this->assertStringNotContainsString( '&#', $rows[0][0] );
	}

	public function test_custom_fields_keep_columns_aligned_and_sortable() {
		$this->simple( 'b', array( 'stock_quantity' => 2 ) );
		$this->simple( 'a', array( 'stock_quantity' => 9 ) );
		$this->add_test_filter(
			'wse_sort_field',
			function () {
				return 'stock';
			}
		);
		$reporter = $this->reporter();
		$report   = $reporter->get_report(
			$reporter->sanitize_settings(
				array(
					'woocoomerce_stock_export_fields'        => array( 'custom_fields' ),
					'woocoomerce_stock_export_fields_custom' => '_sku, zzwse_flag',
				)
			)
		);
		$this->assertSame( array( 'product', 'custom_fields', 'custom_fields', 'stock' ), $report['columns'] );
		$rows = $this->rows( array( 'fields_custom' => '_sku, zzwse_flag' ), array( 'custom_fields' ) );
		$this->assertSame( array( 2, 9 ), array_map( 'intval', array_column( $rows, 3 ) ) );
	}

	public function test_sorting_by_an_unticked_field_falls_back_to_the_name() {
		$this->simple( 'b' );
		$this->simple( 'a' );
		$this->add_test_filter(
			'wse_sort_field',
			function () {
				return 'sku';
			}
		);
		$this->assertSame( array( self::MARK . ' a', self::MARK . ' b' ), array_column( $this->rows( array(), array() ), 0 ) );
	}

	public function test_parent_line_with_the_base_product_filter() {
		$this->variable( 'shirt', array( 'S' => 1 ) );
		$this->add_test_filter( 'wse_include_base_product', '__return_true' );
		$this->assertCount( 2, $this->rows( array(), array() ) );
	}
}
