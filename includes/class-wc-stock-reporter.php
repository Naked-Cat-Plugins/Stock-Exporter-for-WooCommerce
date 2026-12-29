<?php
/**
 * The stock report.
 *
 * @package StockExporterForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Builds the report and its admin page.
 */
class WC_Stock_Reporter {

	const OPTION = 'woocoomerce_stock_export';
	const PAGE   = 'woocommerce_stock_exporter';
	const BATCH  = 100;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	public $version = '2.1';

	/**
	 * Separator between values that share a cell.
	 *
	 * @var string
	 */
	public $sep = '|';

	/**
	 * Replacement for the separator inside a value.
	 *
	 * @var string
	 */
	public $sep_replace = '_';

	/**
	 * Last report, when shown on screen.
	 *
	 * @var array
	 */
	private $report = null;

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu_item' ) );
		add_action( 'admin_init', array( $this, 'process' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wse_screen_new_header', array( $this, 'screen_new_header' ) );
		add_action( 'wse_screen_new_footer', array( $this, 'screen_new_footer' ) );
	}

	/**
	 * Available columns, in report order.
	 *
	 * @return array value => array( label, type ).
	 */
	public function get_fields() {
		$fields = array(
			'id'            => array( __( 'ID', 'stock-exporter-for-woocommerce' ), 'optional' ),
			'sku'           => array( __( 'SKU', 'stock-exporter-for-woocommerce' ), 'optional' ),
			'image'         => array( __( 'Image', 'stock-exporter-for-woocommerce' ), 'optional' ),
			'type'          => array( __( 'Product type', 'stock-exporter-for-woocommerce' ), 'optional' ),
			'product'       => array( __( 'Product', 'stock-exporter-for-woocommerce' ), 'fixed' ),
			'product_cat'   => array( __( 'Categories', 'stock-exporter-for-woocommerce' ), 'optional' ),
			'regular_price' => array( __( 'Regular price', 'stock-exporter-for-woocommerce' ), 'optional' ),
			'price'         => array( __( 'Price', 'stock-exporter-for-woocommerce' ), 'optional' ),
			'custom_fields' => array( __( 'Custom fields (comma separated)', 'stock-exporter-for-woocommerce' ), 'custom_fields' ),
			'stock'         => array( __( 'Stock', 'stock-exporter-for-woocommerce' ), 'fixed' ),
		);
		if ( wc_tax_enabled() ) {
			$taxed  = array(
				'price_incl_tax' => array( __( 'Price incl. tax', 'stock-exporter-for-woocommerce' ), 'optional' ),
				'price_excl_tax' => array( __( 'Price excl. tax', 'stock-exporter-for-woocommerce' ), 'optional' ),
			);
			$after  = array_search( 'price', array_keys( $fields ), true ) + 1;
			$fields = array_slice( $fields, 0, $after, true ) + $taxed + array_slice( $fields, $after, null, true );
		}
		return $fields;
	}

	/**
	 * Settings, with the same keys as the form and the saved option.
	 *
	 * @return array
	 */
	public function get_default_settings() {
		return array(
			'woocoomerce_stock_export_products'           => 'all',
			'woocoomerce_stock_export_fields'             => array(),
			'woocoomerce_stock_export_output'             => 'csv',
			'woocoomerce_stock_export_fields_custom'      => '',
			'woocoomerce_stock_export_exclude_stock_compare' => '=',
			'woocoomerce_stock_export_exclude_stock'      => '',
			'woocoomerce_stock_export_exclude_meta_key'   => '',
			'woocoomerce_stock_export_exclude_meta_value' => '',
		);
	}

	/**
	 * Keep only known settings, with valid values.
	 *
	 * @param mixed $input Unslashed input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$settings = $this->get_default_settings();
		$input    = is_array( $input ) ? $input : array();
		$choices  = array(
			'woocoomerce_stock_export_products' => array( 'all', 'managed' ),
			'woocoomerce_stock_export_output'   => array( 'csv', 'screen', 'screen_new' ),
			'woocoomerce_stock_export_exclude_stock_compare' => array( '>=', '<=', '=', '!=' ),
		);
		foreach ( $settings as $key => $default ) {
			if ( ! isset( $input[ $key ] ) ) {
				continue;
			}
			if ( 'woocoomerce_stock_export_fields' === $key ) {
				$settings[ $key ] = array_values( array_intersect( array_keys( $this->get_fields() ), (array) $input[ $key ] ) );
				continue;
			}
			$value = is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
			if ( isset( $choices[ $key ] ) ) {
				$settings[ $key ] = in_array( $value, $choices[ $key ], true ) ? $value : $default;
			} else {
				// Not sanitize_text_field(): it would change meta values such as "<5" that must match exactly.
				$settings[ $key ] = wp_check_invalid_utf8( $value );
			}
		}
		return $settings;
	}

	/**
	 * The saved settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		$saved = get_option( self::OPTION );
		if ( is_array( $saved ) && isset( $saved['stock_export_nonce_field'] ) ) {
			$saved = wp_unslash( $saved ); // Saved by 1.5 or older, as received, with slashes.
		}
		return $this->sanitize_settings( $saved ? $saved : array() );
	}

	/**
	 * Who may export.
	 *
	 * @return bool
	 */
	public function check_capabilities() {
		return current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' ) || current_user_can( 'view_woocommerce_reports' );
	}

	/**
	 * Menu item under Products.
	 */
	public function add_admin_menu_item() {
		if ( $this->check_capabilities() ) {
			add_submenu_page(
				'edit.php?post_type=product',
				_x( 'Stock Exporter for WooCommerce', 'admin page title', 'stock-exporter-for-woocommerce' ),
				_x( 'Stock Exporter', 'admin menu item', 'stock-exporter-for-woocommerce' ),
				'view_woocommerce_reports',
				self::PAGE,
				array( $this, 'admin_page' )
			);
		}
	}

	/**
	 * Script and style for our page.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'product_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wse-report', plugins_url( 'assets/report.css', WSE_FILE ), array(), $this->version );
		wp_enqueue_script( 'wse-admin', plugins_url( 'assets/admin.js', WSE_FILE ), array(), $this->version, true );
	}

	/**
	 * Handle the form.
	 */
	public function process() {
		global $plugin_page;
		if ( self::PAGE !== $plugin_page || ! isset( $_POST['woocoomerce_stock_export_button'] ) || ! $this->check_capabilities() ) {
			return;
		}
		check_admin_referer( 'stock_export_nonce', 'stock_export_nonce_field' );
		$settings = $this->sanitize_settings( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_option( self::OPTION, $settings, false );
		$report = $this->get_report( $settings );

		if ( 'csv' === $settings['woocoomerce_stock_export_output'] ) {
			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-16le' );
			header( 'Content-Disposition: attachment; filename="woocommerce_stock_exporter_' . current_time( 'Y_m_d' ) . '.csv"' );
			echo $this->build_csv( $report ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}
		if ( 'screen_new' === $settings['woocoomerce_stock_export_output'] ) {
			do_action( 'wse_screen_new_header' );
			$this->render_table( $report );
			do_action( 'wse_screen_new_footer' );
			exit;
		}
		$this->report = $report;
	}

	/**
	 * Comma separated meta keys to a list.
	 *
	 * @param string $fields Keys.
	 * @return string[]
	 */
	public function explode_custom_fields( $fields ) {
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $fields ) ), 'strlen' ) );
	}

	/**
	 * Build the report.
	 *
	 * @param array $settings Sanitized settings.
	 * @return array columns (field of each column), header (labels), rows, products (count without parent rows).
	 */
	public function get_report( $settings ) {
		$selected = $settings['woocoomerce_stock_export_fields'];
		$custom   = $this->explode_custom_fields( $settings['woocoomerce_stock_export_fields_custom'] );
		$output   = $settings['woocoomerce_stock_export_output'];

		$fields  = array();
		$columns = array();
		$header  = array();
		foreach ( $this->get_fields() as $field => $data ) {
			if ( 'fixed' !== $data[1] && ! in_array( $field, $selected, true ) ) {
				continue;
			}
			$fields[] = $field;
			foreach ( 'custom_fields' === $field ? $custom : array( $data[0] ) as $label ) {
				$columns[] = $field;
				$header[]  = $label;
			}
		}

		$header = apply_filters( 'wse_output_header', $header ); // Before the lines, as in 1.5.

		wc_set_time_limit( 0 ); // Very large catalogues can take longer than the server allows by default.

		$product_ids = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => -1,
				'orderby' => 'title',
				'order'   => 'ASC',
				'return'  => 'ids',
			)
		);

		add_filter( 'woocommerce_get_tax_location', array( $this, 'shop_tax_location' ), 99 );

		$rows    = array();
		$parents = array(); // IDs of variable products with listed variations.
		$include = apply_filters( 'wse_include_base_product', false );
		// In batches, emptying the runtime cache in between, so big catalogues do not run out of memory.
		foreach ( array_chunk( $product_ids, self::BATCH ) as $batch ) {
			_prime_post_caches( $batch );
			foreach ( $batch as $product_id ) {
				$product = wc_get_product( $product_id );
				if ( ! $product ) {
					continue;
				}
				if ( ! $product->is_type( 'variable' ) ) {
					if ( $this->is_listed( $product, $settings ) ) {
						$rows[] = apply_filters( 'wse_output_line', $this->get_row( $fields, $output, $product, null, $custom ), $product, null );
					}
					continue;
				}
				if ( $this->is_excluded_by_meta( $product, $settings ) ) {
					continue;
				}
				$ids = $product->get_children();
				_prime_post_caches( $ids );
				foreach ( $ids as $id ) {
					$variation = wc_get_product( $id );
					if ( ! $variation || 'publish' !== $variation->get_status() || ! $this->is_listed( $variation, $settings ) ) {
						continue;
					}
					$parents[ $product_id ] = $product_id;
					$rows[]                 = apply_filters( 'wse_output_line', $this->get_row( $fields, $output, $product, $variation, $custom ), $product, $variation );
				}
			}
			if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}
		}
		$count = count( $rows );

		if ( $include ) {
			foreach ( $parents as $product_id ) {
				$product = wc_get_product( $product_id );
				$rows[]  = apply_filters( 'wse_output_line', $this->get_row( $fields, $output, $product, null, $custom, true ), $product, null );
			}
		}

		remove_filter( 'woocommerce_get_tax_location', array( $this, 'shop_tax_location' ), 99 );

		return array(
			'columns'  => $columns,
			'header'   => $header,
			'rows'     => $this->order_rows( $rows, $columns ),
			'products' => $count,
		);
	}

	/**
	 * The shop's own address, so the prices with tax do not depend on who creates the report.
	 *
	 * @return array Country, state, postcode and city.
	 */
	public function shop_tax_location() {
		return array(
			WC()->countries->get_base_country(),
			WC()->countries->get_base_state(),
			WC()->countries->get_base_postcode(),
			WC()->countries->get_base_city(),
		);
	}

	/**
	 * Whether a product or variation passes the filters.
	 *
	 * @param WC_Product $product  Product or variation.
	 * @param array      $settings Settings.
	 * @return bool
	 */
	private function is_listed( $product, $settings ) {
		$limit    = $settings['woocoomerce_stock_export_exclude_stock'];
		$by_stock = '' !== $limit && (int) $limit >= 0;
		if ( ( $by_stock || 'managed' === $settings['woocoomerce_stock_export_products'] ) && ! $product->managing_stock() ) {
			return false;
		}
		if ( $by_stock ) {
			$stock = (float) $product->get_stock_quantity();
			$limit = (float) (int) $limit;
			switch ( $settings['woocoomerce_stock_export_exclude_stock_compare'] ) {
				case '>=':
					$excluded = $stock >= $limit;
					break;
				case '<=':
					$excluded = $stock <= $limit;
					break;
				case '!=':
					$excluded = $stock !== $limit;
					break;
				default:
					$excluded = $stock === $limit;
			}
			if ( $excluded ) {
				return false;
			}
		}
		return ! $this->is_excluded_by_meta( $product, $settings );
	}

	/**
	 * Whether the product has the meta value to exclude.
	 *
	 * @param WC_Product $product  Product or variation.
	 * @param array      $settings Settings.
	 * @return bool
	 */
	private function is_excluded_by_meta( $product, $settings ) {
		$key   = $settings['woocoomerce_stock_export_exclude_meta_key'];
		$value = $settings['woocoomerce_stock_export_exclude_meta_value'];
		if ( '' === $key || '' === $value ) {
			return false;
		}
		foreach ( get_post_meta( $product->get_id(), $key, false ) as $meta ) {
			if ( is_scalar( $meta ) && $this->fold( (string) $meta ) === $this->fold( $value ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Text without case or accents, for comparisons.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function fold( $text ) {
		$text = remove_accents( $text );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * One report line.
	 *
	 * @param string[]        $fields    Fields to include.
	 * @param string          $output    Output type.
	 * @param WC_Product      $product   Product.
	 * @param WC_Product|null $variation Variation.
	 * @param string[]        $custom    Meta keys.
	 * @param bool            $is_parent Whether this is the parent line of listed variations.
	 * @return array
	 */
	private function get_row( $fields, $output, $product, $variation, $custom, $is_parent = false ) {
		$row = array();
		foreach ( $fields as $field ) {
			if ( $is_parent && 'stock' === $field ) {
				$row[] = '';
				continue;
			}
			$row = array_merge( $row, $this->get_value( $field, $output, $product, $variation, $custom ) );
		}
		return $row;
	}

	/**
	 * Plain text version of a stored name.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function plain( $text ) {
		return html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Join a product value and its variation value.
	 *
	 * @param string      $first  Product value.
	 * @param string|null $second Variation value.
	 * @return string
	 */
	private function join_values( $first, $second = null ) {
		$values = array( str_replace( $this->sep, $this->sep_replace, $this->plain( $first ) ) );
		if ( null !== $second ) {
			$values[] = str_replace( $this->sep, $this->sep_replace, $this->plain( $second ) );
		}
		return implode( ' ' . $this->sep . ' ', array_filter( array_map( 'trim', $values ), 'strlen' ) );
	}

	/**
	 * The value or values of one field.
	 *
	 * @param string          $field     Field.
	 * @param string          $output    Output type.
	 * @param WC_Product      $product   Product.
	 * @param WC_Product|null $variation Variation.
	 * @param string[]        $custom    Meta keys.
	 * @return array
	 */
	public function get_value( $field, $output, $product, $variation = null, $custom = array() ) {
		$item = $variation ? $variation : $product;
		switch ( $field ) {
			case 'id':
				return array( $item->get_id() );
			case 'sku':
				return array( $this->join_values( $product->get_sku(), $variation ? $variation->get_sku() : null ) );
			case 'image':
				if ( $variation && apply_filters( 'wse_include_base_product', false ) ) {
					return array( '' ); // Shown on the parent line only.
				}
				$image_id = get_post_thumbnail_id( $item->get_id() );
				$image    = wp_get_attachment_image_src( $image_id ? $image_id : get_post_thumbnail_id( $product->get_id() ), 'thumbnail' );
				if ( ! $image ) {
					return array( '' );
				}
				if ( 'csv' === $output ) {
					return array( $image[0] );
				}
				return array( sprintf( '<img src="%s" width="%d" height="%d" alt=""/>', esc_url( $image[0] ), $image[1], $image[2] ) );
			case 'type':
				return array( $variation ? 'variation' : $product->get_type() );
			case 'product':
				return array( $this->join_values( $product->get_title(), $variation ? get_the_title( $variation->get_id() ) : null ) );
			case 'product_cat':
				$terms = get_the_terms( $product->get_id(), 'product_cat' );
				$names = array();
				foreach ( is_array( $terms ) ? $terms : array() as $term ) {
					$names[] = str_replace( $this->sep, $this->sep_replace, trim( $this->plain( $term->name ) ) );
				}
				return array( implode( ' ' . $this->sep . ' ', $names ) );
			case 'regular_price':
				return array( $item->get_regular_price() );
			case 'price':
				return array( $item->get_price() );
			case 'price_incl_tax':
			case 'price_excl_tax':
				if ( '' === (string) $item->get_price() ) {
					return array( '' );
				}
				$price = 'price_incl_tax' === $field ? wc_get_price_including_tax( $item ) : wc_get_price_excluding_tax( $item );
				return array( wc_format_decimal( $price, wc_get_price_decimals() ) );
			case 'custom_fields':
				$values = array();
				foreach ( $custom as $key ) {
					$values[] = $this->get_custom_value( $item, $key );
				}
				return $values;
			case 'stock':
				if ( $item->managing_stock() ) {
					return array( $item->get_stock_quantity() );
				}
				// WooCommerce's own labels, so they match the rest of the admin.
				$statuses = wc_get_product_stock_status_options();
				$status   = $item->get_stock_status();
				return array( isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status );
		}
		return array( '' );
	}

	/**
	 * The value of one custom field.
	 *
	 * @param WC_Product $item Product or variation.
	 * @param string     $key  Meta key.
	 * @return string|int|float
	 */
	private function get_custom_value( $item, $key ) {
		// WooCommerce's own keys are read with its getters, as reading them as meta returns nothing and logs a notice.
		$getters = array(
			'_crosssell_ids'         => 'get_cross_sell_ids',
			'_product_attributes'    => 'get_attributes',
			'_product_image_gallery' => 'get_gallery_image_ids',
			'_sale_price_dates_from' => 'get_date_on_sale_from',
			'_sale_price_dates_to'   => 'get_date_on_sale_to',
			'_stock'                 => 'get_stock_quantity',
			'_thumbnail_id'          => 'get_image_id',
			'_wc_average_rating'     => 'get_average_rating',
			'_wc_rating_count'       => 'get_rating_counts',
			'_wc_review_count'       => 'get_review_count',
			'total_sales'            => 'get_total_sales',
		);
		if ( '_variation_description' === $key ) {
			// Its old getter is deprecated, and only variations have it.
			$value = $item->is_type( 'variation' ) ? $item->get_description() : '';
		} else {
			// Besides the list above, only the getters of the product's own data: other methods may be deprecated or need arguments.
			$getter = '';
			if ( isset( $getters[ $key ] ) ) {
				$getter = $getters[ $key ];
			} elseif ( '_' === substr( $key, 0, 1 ) && in_array( substr( $key, 1 ), $item->get_data_keys(), true ) ) {
				$getter = 'get' . $key;
			}
			$value = $getter && method_exists( $item, $getter ) ? $item->$getter() : $item->get_meta( $key );
		}
		if ( is_bool( $value ) ) {
			return $value ? 'yes' : 'no';
		}
		if ( $value instanceof WC_DateTime ) {
			return $value->date( 'Y-m-d' );
		}
		if ( null === $value ) {
			return '';
		}
		return is_scalar( $value ) ? $value : wp_json_encode( $value );
	}

	/**
	 * Sort by the chosen column, then by product.
	 *
	 * @param array    $rows    Rows.
	 * @param string[] $columns Field of each column.
	 * @return array
	 */
	private function order_rows( $rows, $columns ) {
		$product = array_search( 'product', $columns, true );
		$chosen  = array_search( apply_filters( 'wse_sort_field', 'product' ), $columns, true );
		$chosen  = false === $chosen ? $product : $chosen;
		// The comparison keys are built once per line, not on every comparison.
		$keys = array();
		foreach ( $rows as $index => $row ) {
			$row            = array_values( $row );
			$keys[ $index ] = array();
			foreach ( array( $chosen, $product ) as $column ) {
				$value            = isset( $row[ $column ] ) && is_scalar( $row[ $column ] ) ? $row[ $column ] : '';
				$keys[ $index ][] = is_numeric( $value ) ? $value : $this->fold( $value );
			}
		}
		uksort(
			$rows,
			function ( $a, $b ) use ( $keys ) {
				foreach ( array( 0, 1 ) as $i ) {
					$x = $keys[ $a ][ $i ];
					$y = $keys[ $b ][ $i ];
					$r = is_numeric( $x ) && is_numeric( $y ) ? $x <=> $y : strnatcmp( (string) $x, (string) $y );
					if ( $r ) {
						return $r;
					}
				}
				return $a <=> $b;
			}
		);
		$rows = array_values( $rows );
		return $rows;
	}

	/**
	 * One CSV cell, quoted, and safe to open in a spreadsheet.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function csv_cell( $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		if ( '' !== $value && ! is_numeric( $value ) && false !== strpos( "=+-@\t\r", $value[0] ) ) {
			$value = "'" . $value;
		}
		return '"' . str_replace( '"', '""', $value ) . '"';
	}

	/**
	 * The CSV file: UTF-16LE with BOM, comma separated.
	 *
	 * @param array $report Report.
	 * @return string
	 */
	public function build_csv( $report ) {
		$lines = array();
		foreach ( array_merge( array( $report['header'] ), $report['rows'] ) as $row ) {
			$lines[] = implode( ',', array_map( array( $this, 'csv_cell' ), $row ) );
		}
		return "\xFF\xFE" . iconv( 'UTF-8', 'UTF-16LE//IGNORE', implode( "\n", $lines ) );
	}

	/**
	 * The HTML table.
	 *
	 * @param array $report Report.
	 */
	public function render_table( $report ) {
		$columns = $report['columns'];
		?>
		<p><b>
			<?php
			/* translators: %d: number of products in the report */
			echo esc_html( sprintf( _n( '%d product', '%d products', $report['products'], 'stock-exporter-for-woocommerce' ), $report['products'] ) );
			?>
		</b></p>
		<table id="stock-export-table" class="widefat">
			<thead>
				<tr>
					<?php foreach ( array_values( $report['header'] ) as $i => $label ) : ?>
						<th scope="col" class="column-header column-header-<?php echo esc_attr( isset( $columns[ $i ] ) ? $columns[ $i ] : 'extra' ); ?>"><?php echo wp_kses_post( $label ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $report['rows'] as $key => $row ) : ?>
					<tr class="<?php echo $key % 2 ? '' : 'alternate'; ?>">
						<?php foreach ( array_values( $row ) as $i => $value ) : ?>
							<td class="column-value column-value-<?php echo esc_attr( isset( $columns[ $i ] ) ? $columns[ $i ] : 'extra' ); ?>"><?php echo wp_kses_post( is_scalar( $value ) ? (string) $value : '' ); ?></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Start of the new window document.
	 */
	public function screen_new_header() {
		wp_register_style( 'wse-report', plugins_url( 'assets/report.css', WSE_FILE ), array(), $this->version );
		?>
		<!DOCTYPE html>
		<html>
			<head>
				<meta charset="utf-8"/>
				<title><?php echo esc_html_x( 'Stock Exporter for WooCommerce', 'admin page title', 'stock-exporter-for-woocommerce' ); ?></title>
				<?php wp_print_styles( 'wse-report' ); ?>
			</head>
			<body class="wse-report">
		<?php
	}

	/**
	 * End of the new window document.
	 */
	public function screen_new_footer() {
		?>
			</body>
		</html>
		<?php
	}

	/**
	 * The admin page.
	 */
	public function admin_page() {
		$settings = $this->get_settings();
		$prefix   = 'woocoomerce_stock_export_';
		$products = array(
			'all'     => __( 'All products', 'stock-exporter-for-woocommerce' ),
			'managed' => __( 'Products with managed stock', 'stock-exporter-for-woocommerce' ),
		);
		$outputs  = array(
			'csv'        => __( 'CSV file', 'stock-exporter-for-woocommerce' ),
			'screen'     => __( 'HTML table on screen', 'stock-exporter-for-woocommerce' ),
			'screen_new' => __( 'HTML table on new window', 'stock-exporter-for-woocommerce' ),
		);
		?>
		<div class="wrap">
			<h1><?php echo esc_html_x( 'Stock Exporter for WooCommerce', 'admin page title', 'stock-exporter-for-woocommerce' ); ?> <?php echo esc_html( $this->version ); ?></h1>
			<p><?php esc_html_e( 'Click the button below to generate a WooCommerce stock report.', 'stock-exporter-for-woocommerce' ); ?></p>
			<?php if ( function_exists( 'icl_object_id' ) ) : ?>
				<p><?php esc_html_e( 'WPML users: You can export the report on a different language by changing it on this page top bar.', 'stock-exporter-for-woocommerce' ); ?></p>
			<?php endif; ?>
			<form method="post" id="woocoomerce-stock-export-form" action="">
				<table class="form-table">
					<tbody>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $prefix ); ?>products"><?php esc_html_e( 'Products to return', 'stock-exporter-for-woocommerce' ); ?></label></th>
							<td>
								<select name="<?php echo esc_attr( $prefix ); ?>products" id="<?php echo esc_attr( $prefix ); ?>products">
									<?php foreach ( $products as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings[ $prefix . 'products' ], $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Exclude products', 'stock-exporter-for-woocommerce' ); ?></th>
							<td>
								<?php esc_html_e( 'By stock', 'stock-exporter-for-woocommerce' ); ?>:
								<br/>
								<select name="<?php echo esc_attr( $prefix ); ?>exclude_stock_compare">
									<?php foreach ( array( '>=', '<=', '=', '!=' ) as $value ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings[ $prefix . 'exclude_stock_compare' ], $value ); ?>><?php echo esc_html( $value ); ?></option>
									<?php endforeach; ?>
								</select>
								<input type="number" name="<?php echo esc_attr( $prefix ); ?>exclude_stock" value="<?php echo esc_attr( $settings[ $prefix . 'exclude_stock' ] ); ?>" min="0" step="1"/>
								<br/>
								<?php esc_html_e( 'By meta key / value', 'stock-exporter-for-woocommerce' ); ?>:
								<br/>
								<input type="text" name="<?php echo esc_attr( $prefix ); ?>exclude_meta_key" size="20" value="<?php echo esc_attr( $settings[ $prefix . 'exclude_meta_key' ] ); ?>" placeholder="<?php esc_attr_e( 'meta key', 'stock-exporter-for-woocommerce' ); ?>"/>
								=
								<input type="text" name="<?php echo esc_attr( $prefix ); ?>exclude_meta_value" size="20" value="<?php echo esc_attr( $settings[ $prefix . 'exclude_meta_value' ] ); ?>" placeholder="<?php esc_attr_e( 'meta value', 'stock-exporter-for-woocommerce' ); ?>"/>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Fields', 'stock-exporter-for-woocommerce' ); ?></th>
							<td>
								<?php foreach ( $this->get_fields() as $value => $data ) : ?>
									<div>
										<?php if ( 'fixed' === $data[1] ) : ?>
											<span class="dashicons dashicons-yes"></span>
										<?php else : ?>
											<input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>fields[]" id="export_fields_options_<?php echo esc_attr( $value ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( $value, $settings[ $prefix . 'fields' ], true ) ); ?>/>
										<?php endif; ?>
										<label for="export_fields_options_<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $data[0] ); ?></label>
										<?php if ( 'custom_fields' === $data[1] ) : ?>
											<input type="text" name="<?php echo esc_attr( $prefix ); ?>fields_custom" size="35" value="<?php echo esc_attr( implode( ' , ', $this->explode_custom_fields( $settings[ $prefix . 'fields_custom' ] ) ) ); ?>"/>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $prefix ); ?>output"><?php esc_html_e( 'Output', 'stock-exporter-for-woocommerce' ); ?></label></th>
							<td>
								<select name="<?php echo esc_attr( $prefix ); ?>output" id="<?php echo esc_attr( $prefix ); ?>output">
									<?php foreach ( $outputs as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings[ $prefix . 'output' ], $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					</tbody>
				</table>
				<?php wp_nonce_field( 'stock_export_nonce', 'stock_export_nonce_field' ); ?>
				<?php submit_button( __( 'Export WooCommerce Stock', 'stock-exporter-for-woocommerce' ), 'primary', 'woocoomerce_stock_export_button' ); ?>
			</form>
			<p class="description">
				<?php
				printf(
					/* translators: %s: link to Naked Cat Plugins. */
					esc_html__( 'Get to know our other WooCommerce plugins at %s.', 'stock-exporter-for-woocommerce' ),
					'<a href="' . esc_url( 'https://nakedcatplugins.com/shop/?utm_source=stockexporter_plugin&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin' ) . '" target="_blank" rel="noopener">Naked Cat Plugins</a>'
				);
				?>
			</p>
			<?php if ( $this->report ) : ?>
				<hr/>
				<?php $this->render_table( $this->report ); ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
