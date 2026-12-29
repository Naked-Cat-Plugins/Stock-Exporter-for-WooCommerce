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

	public function test_stock_status_is_shown_without_stock_management() {
		$labels = array(
			'instock'     => 'In stock',
			'outofstock'  => 'Out of stock',
			'onbackorder' => 'On backorder',
		);
		$this->add_test_filter( 'locale', fn() => 'en_US' );
		switch_to_locale( 'en_US' );
		$this->on_teardown( 'restore_previous_locale' );
		$expected = array();
		foreach ( $labels as $status => $label ) {
			$product                        = $this->simple(
				$status,
				array(
					'manage_stock' => false,
					'stock_status' => $status,
				)
			);
			$expected[ $product->get_id() ] = $label;
		}
		$actual = array_column( $this->rows( array(), array( 'id' ) ), 2, 0 );
		ksort( $expected );
		ksort( $actual );
		$this->assertSame( $expected, $actual );
	}

	/** ID => price incl. tax, price excl. tax, with a 23% rate at the shop's address. */
	private function taxed_prices( $prices_include_tax ) {
		$this->with_taxes();
		$this->set_option( 'woocommerce_prices_include_tax', $prices_include_tax );
		// A shop that gives no location to visitors without an address, as wp-admin is.
		$this->set_option( 'woocommerce_tax_based_on', 'shipping' );
		$this->set_option( 'woocommerce_default_customer_address', '' );
		$this->add_test_filter( 'woocommerce_find_rates', fn() => array( 1 => array( 'rate' => 23.0, 'label' => 'VAT', 'shipping' => 'yes', 'compound' => 'no' ) ) );
		$taxed = $this->simple( 'taxed', array( 'regular_price' => '10' ) );
		$free  = $this->simple(
			'untaxed',
			array(
				'regular_price' => '10',
				'tax_status'    => 'none',
			)
		);
		$none  = $this->simple( 'noprice', array( 'regular_price' => '' ) );
		$rows  = array();
		foreach ( $this->rows( array(), array( 'id', 'price_incl_tax', 'price_excl_tax' ) ) as $row ) {
			$rows[ (int) $row[0] ] = array( $row[2], $row[3] );
		}
		return array( $rows[ $taxed->get_id() ], $rows[ $free->get_id() ], $rows[ $none->get_id() ] );
	}

	public function test_tax_is_added_at_the_shop_address_when_prices_are_entered_without_it() {
		list( $taxed, $free, $none ) = $this->taxed_prices( 'no' );
		$this->assertEquals( array( 12.3, 10 ), $taxed );
		$this->assertEquals( array( 10, 10 ), $free );
		$this->assertSame( array( '', '' ), $none );
	}

	public function test_tax_is_removed_when_prices_are_entered_with_it() {
		list( $taxed ) = $this->taxed_prices( 'yes' );
		$this->assertEquals( array( 10, 8.13 ), $taxed );
	}

	public function test_tax_columns_are_not_offered_without_taxes() {
		$this->set_option( 'woocommerce_calc_taxes', 'no' );
		$fields = $this->reporter()->get_fields();
		$this->assertArrayNotHasKey( 'price_incl_tax', $fields );
		$this->assertArrayNotHasKey( 'price_excl_tax', $fields );
	}

	public function test_names_are_sorted_ignoring_case_and_accents() {
		foreach ( array( 'Zebra', 'Água', 'banana', 'Item 10', 'Item 2' ) as $name ) {
			$this->simple( $name );
		}
		$names = array_map(
			function ( $row ) {
				return str_replace( self::MARK . ' ', '', $row[1] );
			},
			$this->rows( array(), array( 'id' ) )
		);
		$this->assertSame( array( 'Água', 'banana', 'Item 2', 'Item 10', 'Zebra' ), $names );
	}

	/** Values of the custom field columns for one product. */
	private function custom_values( $keys, $props = array() ) {
		$product = $this->simple( 'custom', $props );
		$rows    = $this->rows(
			array( 'fields_custom' => $keys ),
			array( 'id', 'custom_fields' )
		);
		$this->assertSame( $product->get_id(), (int) $rows[0][0] );
		return array_slice( $rows[0], 2, -1 );
	}

	public function test_a_custom_field_named_after_a_method_with_arguments_does_not_break_the_report() {
		$this->assertSame( array( '' ), $this->custom_values( '_attribute' ) );
	}

	public function test_internal_fields_are_read_as_stored() {
		$values = $this->custom_values(
			'_stock, _manage_stock, _virtual, _sale_price_dates_from, total_sales, _sold_individually',
			array(
				'date_on_sale_from' => '2026-01-02',
				'virtual'           => true,
			)
		);
		$this->assertSame( array( '3', 'yes', 'yes', '2026-01-02', '0', 'no' ), array_map( 'strval', $values ) );
	}

	public function test_a_product_class_answering_any_method_does_not_break_the_report() {
		$product = new class() extends WC_Product_Simple {
			public function __call( $name, $arguments ) {
				return 'magic';
			}
		};
		$method  = new ReflectionMethod( WC_Stock_Reporter::class, 'get_custom_value' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		$this->assertSame( '', $method->invoke( $this->reporter(), $product, '_anything' ) );
	}

	public function test_variation_description_is_read_without_deprecation_notices() {
		$ids       = $this->variable( 'described', array( 'S' => 1 ) );
		$variation = wc_get_product( $ids['S'] );
		$variation->set_description( 'Small one' );
		$variation->save();
		$this->simple( 'plain' );
		$notices = 0;
		foreach ( array( 'deprecated_function_run', 'doing_it_wrong_run' ) as $hook ) {
			$this->add_test_filter(
				$hook,
				function () use ( &$notices ) {
					++$notices;
				}
			);
		}
		$values = array_column( $this->rows( array( 'fields_custom' => '_variation_description' ), array( 'id', 'custom_fields' ) ), 2, 0 );
		$this->assertSame( 'Small one', $values[ $ids['S'] ] );
		$this->assertContains( '', $values );
		$this->assertSame( 0, $notices );
	}

	public function test_the_report_is_not_cut_short_by_the_time_limit() {
		$limit = ini_get( 'max_execution_time' );
		$this->on_teardown( fn() => set_time_limit( (int) $limit ) );
		set_time_limit( 300 );
		$this->rows();
		$this->assertSame( '0', ini_get( 'max_execution_time' ) );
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

	public function test_variations_of_variable_subscriptions_are_listed() {
		if ( ! class_exists( 'WC_Product_Variable_Subscription' ) ) {
			$this->markTestSkipped( 'WooCommerce Subscriptions is not active.' );
		}
		$ids = $this->variable( 'subscription', array( 'S' => 1 ) );
		$this->add_test_filter(
			'woocommerce_product_class',
			function ( $class_name ) {
				return 'WC_Product_Variable' === $class_name ? 'WC_Product_Variable_Subscription' : $class_name;
			}
		);
		$this->assertSame( array_values( $ids ), $this->ids( array( 'products' => 'managed' ) ) );
	}

	public function test_meta_exclusion_ignores_case_and_accents() {
		$product = $this->simple( 'accent' );
		$product->update_meta_data( 'zzwse_flag', 'NÃO' );
		$product->save();
		$this->assertSame(
			array(),
			$this->ids(
				array(
					'exclude_meta_key'   => 'zzwse_flag',
					'exclude_meta_value' => 'não',
				)
			)
		);
	}

	public function test_header_filter_runs_before_the_line_filter() {
		$this->simple( 'order' );
		$calls = array();
		foreach ( array( 'wse_output_header', 'wse_output_line' ) as $hook ) {
			$this->add_test_filter(
				$hook,
				function ( $value ) use ( $hook, &$calls ) {
					$calls[] = $hook;
					return $value;
				}
			);
		}
		$this->rows();
		$this->assertSame( 'wse_output_header', $calls[0] );
	}

	public function test_custom_fields_with_internal_keys_read_through_woocommerce() {
		$this->simple( 'weight', array( 'weight' => '2' ) );
		$rows = $this->rows( array( 'fields_custom' => '_weight' ), array( 'custom_fields' ) );
		$this->assertSame( '2', (string) $rows[0][1] );
	}
}
