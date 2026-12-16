/* Planche Contact – image picker: film photo (member edit screen) and featured frame image (settings page). */
( function ( $ ) {
	'use strict';

	$( function () {
		var $field = $( '.plco-film-field' );
		var frame;

		if ( ! $field.length || ! window.wp || ! wp.media ) {
			return;
		}

		var $input = $field.find( 'input[type="hidden"]' ).first();
		var $preview = $field.find( '.plco-film-field__preview' );
		var $remove = $field.find( '.plco-film-field__remove' );

		$field.on( 'click', '.plco-film-field__choose', function ( event ) {
			event.preventDefault();

			if ( ! frame ) {
				frame = wp.media( {
					title: window.plcoMedia.title,
					button: { text: window.plcoMedia.button },
					library: { type: 'image' },
					multiple: false
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					var sizes = attachment.sizes || {};
					var src = ( sizes.thumbnail || sizes.medium || attachment ).url;

					$input.val( attachment.id );
					$preview.empty().append( $( '<img>', { src: src, alt: '' } ) );
					$remove.prop( 'hidden', false );
				} );
			}

			frame.open();
		} );

		$remove.on( 'click', function ( event ) {
			event.preventDefault();
			$input.val( '' );
			$preview.empty();
			$remove.prop( 'hidden', true );
		} );
	} );
}( jQuery ) );
