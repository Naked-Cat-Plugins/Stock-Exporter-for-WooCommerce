<?php
/**
 * Redirect after activation and the requirements notice.
 *
 * @package StockExporterForWooCommerce
 */

class ActivationTest extends NakedCat_Tests_TestCase {

	public function test_activation_redirects_to_the_plugin_page_once() {
		$this->as_user( $this->make_user( 'administrator' ) );
		set_transient( 'wse_activation_redirect_' . get_current_user_id(), true, 30 );
		$this->add_test_filter(
			'wp_redirect',
			function ( $url ) {
				throw new RuntimeException( $url ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
		);
		try {
			wse_activation_redirect();
			$this->fail( 'No redirect.' );
		} catch ( RuntimeException $e ) {
			$this->assertStringContainsString( 'page=woocommerce_stock_exporter', $e->getMessage() );
		}
		wse_activation_redirect(); // The second time nothing happens.
	}

	public function test_no_redirect_for_who_cannot_see_the_export_page() {
		$user = $this->make_user( 'subscriber' );
		$this->as_user( $user );
		set_transient( 'wse_activation_redirect_' . get_current_user_id(), true, 30 );
		$this->add_test_filter(
			'wp_redirect',
			function ( $url ) {
				throw new RuntimeException( $url ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
		);
		wse_activation_redirect();
		$this->assertFalse( get_transient( 'wse_activation_redirect_' . get_current_user_id() ) );
	}

	public function test_plugins_screen_links_to_the_export_page() {
		$this->as_user( $this->make_user( 'administrator' ) );
		$links = apply_filters( 'plugin_action_links_' . plugin_basename( WSE_FILE ), array() );
		$this->assertStringContainsString( 'page=woocommerce_stock_exporter', implode( '', $links ) );

		$this->as_user( $this->make_user( 'customer' ) );
		$this->assertStringNotContainsString( 'page=woocommerce_stock_exporter', implode( '', apply_filters( 'plugin_action_links_' . plugin_basename( WSE_FILE ), array() ) ) );
	}

	public function test_requirements_notice_is_for_people_who_manage_plugins() {
		$this->as_user( $this->make_user( 'customer' ) );
		ob_start();
		wse_requirements_notice();
		$this->assertSame( '', ob_get_clean() );

		$this->as_user( $this->make_user( 'administrator' ) );
		ob_start();
		wse_requirements_notice();
		$this->assertStringContainsString( WSE_WC_MINIMUM, ob_get_clean() );
	}
}
