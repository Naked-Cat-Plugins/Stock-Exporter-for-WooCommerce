// Send the form to a new window when that output is chosen.
( function () {
	const form = document.getElementById( 'woocoomerce-stock-export-form' );
	const output = document.getElementById( 'woocoomerce_stock_export_output' );
	if ( ! form || ! output ) {
		return;
	}
	const update = () => {
		form.target = output.value === 'screen_new' ? '_wse_export' : '';
	};
	output.addEventListener( 'change', update );
	update();
} )();
