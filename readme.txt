=== Stock Exporter for WooCommerce ===
Contributors: nakedcatplugins, webdados
Tags: woocommerce, stock, inventory, csv, export
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Export your current WooCommerce product stock to a CSV file, or see it as a table, with the columns and filters you choose.

== Description ==

Get a report of the current stock of your WooCommerce products, including each variation, as a CSV file or as a table on screen. Useful for stock counts, for sharing stock levels with suppliers, or for checking what needs to be reordered.

= Features: =

* Export to a CSV file, or show the report as a table on the plugin page or in a new window;
* List all products, or only the ones with managed stock;
* Choose the columns: ID, SKU, image, product type, categories, regular price, price, price including and excluding tax, and any custom field;
* See the stock quantity, or the stock status on products without stock management;
* Leave products out by stock quantity or by a custom field value;
* Your choices are remembered for the next report;
* Works with large catalogs;
* WPML compatible.

The CSV file is UTF-16, comma-separated, with the values enclosed in double quotes.

= Other (premium) plugins =

Already know our other WooCommerce (premium) plugins?

* [VAT Number and EU VIES Validation for WooCommerce](https://nakedcatplugins.com/product/vat-number-and-eu-vies-validation-for-woocommerce/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Collect and validate VAT identification numbers for the whole European Union, confirm them against VIES and remove VAT on qualifying intra-EU B2B orders
* [EU Guarantee Notice and GARAN Label for WordPress and WooCommerce](https://nakedcatplugins.com/product/eu-guarantee-notice-and-garan-label-for-wordpress-and-woocommerce/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Show the mandatory EU guarantee notice and the EU GARAN label with the official European Commission artwork, and let Proof of Notice check every day that the notice is still on your site
* [Simple Checkout Fields Manager for WooCommerce](https://nakedcatplugins.com/product/simple-custom-fields-for-woocommerce-blocks-checkout/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Add custom fields and manage (rename, reorder, remove, make required or optional) core fields on the WooCommerce block-based and classic checkouts
* [Simple WooCommerce Order Approval](https://nakedcatplugins.com/product/simple-woocommerce-order-approval/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - The hassle-free solution for WooCommerce order approval before payment
* [Shop as Customer for WooCommerce](https://nakedcatplugins.com/product/shop-as-client-for-woocommerce-pro-add-on/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Quickly create orders on behalf of your customers
* [Taxonomy/Term and Role based Discounts for WooCommerce](https://nakedcatplugins.com/product/taxonomy-term-and-role-based-discounts-for-woocommerce-pro-add-on/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Easily create bulk discount rules for products based on any taxonomy terms (built-in or custom)
* [DPD / Geopost Pickup and Lockers network for WooCommerce](https://nakedcatplugins.com/product/dpd-seur-geopost-pickup-and-lockers-network-for-woocommerce/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Deliver your WooCommerce orders on the DPD, Chronopost, BRT, SEUR and PostNord Pickup network of Parcelshops and Lockers in 25 European countries
* [Advanced Coupon Restrictions for WooCommerce](https://nakedcatplugins.com/product/advanced-coupon-restrictions-for-woocommerce/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Create coupons for any Product Taxonomy, User details, Subscription order type, and Order destination.
* [Auto Cancel WooCommerce On-hold Orders](https://nakedcatplugins.com/product/auto-cancel-woocommerce-on-hold-orders/?utm_source=wordpress.org&utm_medium=link&utm_campaign=stockexporter_woocommerce_plugin) - Automatically cancel WooCommerce “On-hold” orders after a determined period of time.

== Installation ==

* Use the included automatic install feature on your WordPress admin panel and search for “Stock Exporter for WooCommerce”.
* Go to Products > Stock Exporter and click on “Export WooCommerce Stock” to generate the report.

== Screenshots ==

1. Choose the products, the columns, and the output of the report
2. The stock report as a table

== Frequently Asked Questions ==

= When using the “HTML table on new window” output option how can I format the table? =

Use the `wse_screen_new_header` action, with a priority higher than 10, to add your own CSS. Example here: https://gist.github.com/webdados/574704ecf877a18a8923af78e61f821b

You can also add any HTML using the `wse_screen_new_header` and `wse_screen_new_footer` filters. We are using priority 10 to add the HTML file structure, so you should use a value higher than 10 for the header and lower than 10 for the footer.

= Which products are in the report? =

Published products and their published variations. You can limit the report to products with managed stock, and leave products out by stock quantity or by a custom field value.

= What does the Stock column show? =

The stock quantity on products and variations with stock management. On the others, it shows the stock status: “In stock”, “Out of stock”, or “On backorder”.

Variations that share the stock of their product each show the full quantity, so adding up the column counts that stock more than once.

= How are the prices with and without tax calculated? =

The “Price incl. tax” and “Price excl. tax” columns are available when taxes are enabled in WooCommerce. They are calculated from the current price by WooCommerce itself, according to how you enter prices (with or without tax), the product tax status and tax class, and the tax rates for your shop’s address. Customers in other locations may pay a different amount.

On products that are not taxable, both columns show the same value.

= Can developers change the report? =

Yes. Use the `wse_output_header` and `wse_output_line` filters to change the columns and lines, `wse_include_base_product` to also list the parent of each variation, and `wse_sort_field` to change the sort order.

= Is this plugin compatible with WooCommerce High-Performance Order Storage? =

Yes.

= Is this plugin compatible with the WooCommerce block-based Cart and Checkout? =

Yes.

= Can I contribute with a translation? =

Sure. Go to [GlotPress](https://translate.wordpress.org/projects/wp-plugins/stock-exporter-for-woocommerce/) and help us out.

= I need help, can I get technical support? =

This is a free plugin. It’s our way of giving back to the wonderful WordPress community.

There’s a support tab on the top of this page, where you can ask the community for help. We’ll try to keep an eye on the forums but we cannot promise to answer support tickets.

If you reach us by email or any other direct contact method, we’ll assume you need premium, paid-for support.

= Where do I report security vulnerabilities found in this plugin? =  
 
You can report any security bugs found in the source code of this plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/9e5fbb45-4a66-4df1-8050-2763501c99a7). The Patchstack team will assist you with verification, CVE assignment and take care of notifying the developers of this plugin.

== Changelog ==

= 2.1 - 2026-12-29 =
* [FIX] Product names are now sorted ignoring case and accents, with numbers in their natural order
* [FIX] Custom field columns now show WooCommerce fields such as stock, image, sale dates, or total sales, with “yes” or “no” on on/off fields
* [FIX] Typing the name of an internal WooCommerce function as a custom field no longer stops the report
* [FIX] The server time limit is now extended while the report is created, for very large catalogs
* [FIX] The export page is now only opened after activation for users who can see it
* [DEV] Tested up to WordPress 7.3-alpha-66092 and WooCommerce 11.4.1

= 2.0 - 2026-12-29 =

Most of the plugin was rewritten: more reliable reports, large catalogs supported, and new columns. Please check any spreadsheet or process that reads the file, as the report can list different lines than before.

* [NEW] Optional columns with the price including and excluding tax, calculated by WooCommerce for the shop’s address, on shops with taxes enabled
* [NEW] Products without stock management now show “In stock”, “Out of stock”, or “On backorder” in the Stock column, instead of “not managed”
* [TWEAK] A new “Export stock” link on the Plugins screen, and a link to our other plugins on the export page
* [TWEAK] The plugin page is now opened after activation
* [TWEAK] A notice is now shown when WooCommerce is older than the plugin needs
* [FIX] The report is now created on shops with large catalogs
* [FIX] Out-of-stock variations, and variations without a price, are now listed
* [FIX] Values with quotes now stay in their own column of the CSV file
* [FIX] “Exclude by meta key” is now also applied to variations
* [FIX] Only variations of published products are now listed
* [FIX] Product data is now escaped in the CSV file and the on-screen table, and the export form is now validated
* [FIX] Product names are now shown in plain text in the CSV file
* [FIX] Sorting and custom field columns, including WooCommerce fields such as SKU or weight, now work without errors and warnings
* [DEV] HTML added to the on-screen table by your own code is now limited to what is allowed in posts
* [DEV] Requires PHP 7.4, WordPress 6.7, and WooCommerce 9.9
* [DEV] Tested up to WordPress 7.3-alpha-66092 and WooCommerce 11.4.1

= 1.5 - 2025-05-19 =
* [NEW] We are now called Naked Cat Plugins 😻
* [DEV] Deprecated: Creation of dynamic property in PHP 8.3
* [DEV] Requires PHP 7.2, WordPress 5.8, and WooCommerce 7.1
* [DEV] Tested with WordPress 6.8, and WooCommerce 9.8.1

= 1.4 - 2024-10-16 =
* [FIX] Load text domain at the right time to avoid PHP notices on WordPress 6.7 and above
* [DEV] Deprecated: Creation of dynamic property in PHP 8.3
* [DEV] Tested with 6.7-beta2-59198 and WooCommerce 9.4.0-beta.2

= 1.3 - 2022-12-12 =
* New filters to to manipulate the output: `wse_output_header` and `wse_output_line`
* Tested and confirmed WooCommerce block-based Cart and Checkout compatibility
* Requires WooCommerce 5.0 and WordPress 5.6
* Tested with WordPress 6.5-alpha-57159 and WooCommerce 8.5.1

= 1.2.0 - 2023-04-13 =
* Security update
* Tested and confirmed WooCommerce HPOS compatibility
* Apply WordPress Coding Standards wherever possible
* Tested with WordPress 6.3-alpha-55644 and WooCommerce 7.6.0-rc.2

= 1.1.0 - 2022-06-30 =
* New brand: PT Woo Plugins 🥳
* Requires WordPress 5.0, WooCommerce 3.0 and PHP 7.0
* Tested with WordPress 6.1-alpha-53556 and WooCommerce 6.7.0-beta.2

= 1.0.0 - 2021-11-08 =
* Fixed excluding stock ">= 0" or "<= 0" (thanks for the heads up @allbrandsmatter)
* Added "=" and "!=" to the stock exclusion possibilities
* Moved the "Stock Exporter" option under the "Products" menu option instead of "WooCommerce"
* Removed support for WooCommerce below 3.0 and PHP below 7.0
* Tested with WordPress 5.9-alpha-52030 and WooCommerce 5.9.0-RC.2

= 0.8.2 - 2021-03-10 =
* Tested with WordPress 5.8-alpha-50516 and WooCommerce 5.1.0

= 0.8.1 =
* Bugfix: show categories for variations
* Technical support clarification
* Tested with WordPress 5.5-beta4-48649 and WooCommerce 4.3.1

= 0.8.0 =
* New `wse_sort_field` filter to set the sort field for the exported products (defaults to "product" title)
* Tested with WordPress 5.5-alpha-47923 and WooCommerce 4.3.0-rc.2

= 0.7.2 =
* Tested with WooCommerce 4.0.1

= 0.7.1 =
* Changes on the InvoiceXpress banner
* Tested with WordPress 5.3.3-alpha-46995 and WooCommerce 3.9.0-rc.2

= 0.7 =
* Hide the InvoiceXpress nag if the invoicing is already installed and active
* Tested with WordPress 5.3.1-alpha-46798 and WooCommerce 3.8.1

= 0.6 =
* Change InvoiceXpress nag interval from 30 to 90 days
* Tested with WordPress 5.2.4-alpha-46074 and WooCommerce 3.8.0-beta.1
* Requires PHP 5.6

= 0.5 =
* New output option to be able to export as an HTML table on a new clean window
* Exclude products by stock (more and less than value)
* Exclude products by meta key (equal to value)
* ID, SKU and product type fields are now optional
* Better performance when choosing to export only products with managed stock
* New field: image (thumbnail)
* Better coding standards
* Tested with WooCommerce 3.5.2

= 0.4.2.1 =
* Tested with WooCommerce 3.3
* Bumped `Tested up to` tag

= 0.4.2 =
* Fixed a PHP notice due to WooCommerce 3.0 changes
* Removed the translation files from the plugin `lang` folder (the translations are now managed on WordPress.org’s GlotPress tool and will be automatically downloaded from there)
* Tested with WooCommerce 3.2
* Added `WC tested up to` tag on the plugin main file
* Bumped `Tested up to` tag

= 0.4.1 =
* Fixes a bug introduced on 0.4 that wouldn’t allow to export on WooCommerce older than 3.0

= 0.4 =
* Tested and adapted to work with WooCommerce 3.0.0-rc.2
* New WC_Product_Stock_Exporter and WC_Product_Variation_Stock_Exporter classes (extends WC_Product and WC_Product_Variation) to be used by the plugin to get and product details
* Added ID to the list of fixed fields to export
* Changed all product/variation and categories separator to `|`
* Bumped `Tested up to` tag

= 0.3.1 =
* Bumped `Tested up to` and `Requires at least` tags

= 0.3 =
* Release date: 2016-05-11
* You can now choose aditional fields to include on the report: Categories, Regular Price and any custom field from any plugin
* The options are saved to be used as default next time
* Update sponsored by ideiahomedesign.pt


= 0.2 =
* Release date: 2016-04-05
* Added the product price to the report
* readme.txt fixes

= 0.1.1 =
* Release date: 2015-11-19
* Fix: Translations were not loaded correctly
* Plugin URI added to readme.txt

= 0.1 =
* Release date: 2015-11-19
* Initial release, sponsored by ideiahomedesign.pt