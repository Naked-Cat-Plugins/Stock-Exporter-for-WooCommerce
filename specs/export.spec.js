/**
 * The admin page: CSV download, table on screen and in a new window.
 */
const { test, expect } = require( '@playwright/test' );
const fs = require( 'fs' );
const nc = require( process.env.NAKEDCAT_TESTS_LIB + '/js/helpers.js' );

let productId, restore;
const PAGE = '/wp-admin/edit.php?post_type=product&page=woocommerce_stock_exporter';

test.beforeAll( () => {
	restore = nc.setOption( 'woocoomerce_stock_export', {
		woocoomerce_stock_export_fields: [],
		woocoomerce_stock_export_products: 'all',
		woocoomerce_stock_export_output: 'csv',
	} );
	productId = nc.createProduct( 20 );
} );

test.afterAll( () => {
	nc.deleteProduct( productId );
	restore();
} );

test.beforeEach( async ( { page } ) => {
	await nc.login( page );
	await page.goto( PAGE );
} );

test( 'downloads the CSV file', async ( { page } ) => {
	await page.selectOption( '#woocoomerce_stock_export_output', 'csv' );
	const [ download ] = await Promise.all( [ page.waitForEvent( 'download' ), page.click( '#woocoomerce_stock_export_button' ) ] );
	expect( download.suggestedFilename() ).toMatch( /^woocommerce_stock_exporter_\d{4}_\d{2}_\d{2}\.csv$/ );
	const csv = fs.readFileSync( await download.path() ).toString( 'utf16le' );
	expect( csv ).toContain( '"nakedcat test product"' );
} );

test( 'shows the table on screen', async ( { page } ) => {
	await page.selectOption( '#woocoomerce_stock_export_output', 'screen' );
	await page.click( '#woocoomerce_stock_export_button' );
	await expect( page.locator( '#stock-export-table' ) ).toContainText( 'nakedcat test product' );
} );

test( 'opens the table in a new window', async ( { page } ) => {
	await page.selectOption( '#woocoomerce_stock_export_output', 'screen_new' );
	const [ popup ] = await Promise.all( [ page.waitForEvent( 'popup' ), page.click( '#woocoomerce_stock_export_button' ) ] );
	await expect( popup.locator( 'body.wse-report #stock-export-table' ) ).toContainText( 'nakedcat test product' );
} );
