/**
 * Getting Started
 */
jQuery( document ).ready( function ( $ ) {

	$( '.ads-gsm-btn' ).click( function ( e ) {
		e.preventDefault();

		var $btn = $( this );

		// Show updating gif icon.
        $btn.addClass( 'updating-message' );

		// Change button text.
        $btn.text( acme_demo_setup.btn_text );

		$.ajax({
			type: "POST",
			url: ajaxurl,
			data: {
                action     : 'acme_demo_setup_getting_started',
                security : acme_demo_setup.nonce
            },
			success:function( response ) {
				if ( response && response.success && response.data && response.data.redirect ) {
					window.location.href = response.data.redirect;
				} else {
					$btn.removeClass( 'updating-message' );
				}
			},
			error: function(){
				$btn.removeClass( 'updating-message' );
			}
		});
	} );
} );
