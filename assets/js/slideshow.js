/* Planche Contact – slideshow ([planche_contact affichage="diaporama"]). */
( function () {
	'use strict';

	function init( root ) {
		var slides = root.querySelectorAll( '.plco-slideshow__slide' );

		if ( slides.length < 2 ) {
			return;
		}

		var delay = parseInt( root.getAttribute( 'data-duration' ), 10 ) || 5000;
		var viewport = root.querySelector( '.plco-slideshow__viewport' );
		var controls = root.querySelector( '.plco-slideshow__controls' ); // Optional (setting).
		var toggle = controls ? controls.querySelector( '.plco-slideshow__toggle' ) : null;
		var index = 0;
		var timer = null;
		var hovered = false;
		var focused = false;
		var userPaused = false;

		function show( i ) {
			slides[ index ].classList.remove( 'is-active' );
			slides[ index ].setAttribute( 'inert', '' );
			index = ( i + slides.length ) % slides.length;
			slides[ index ].classList.add( 'is-active' );
			slides[ index ].removeAttribute( 'inert' );
		}

		function next() {
			show( index + 1 );
		}

		// Plays unless paused, hovered, focused or in a hidden tab.
		function sync() {
			var playing = ! userPaused && ! hovered && ! focused && ! document.hidden;

			if ( playing && ! timer ) {
				timer = window.setInterval( next, delay );
			} else if ( ! playing && timer ) {
				window.clearInterval( timer );
				timer = null;
			}

			if ( toggle ) {
				// Changes are announced only when the visitor drives the slideshow.
				viewport.setAttribute( 'aria-live', userPaused ? 'polite' : 'off' );
				toggle.setAttribute( 'aria-label', toggle.getAttribute( userPaused ? 'data-label-play' : 'data-label-pause' ) );
				toggle.classList.toggle( 'is-paused', userPaused );
			}
		}

		function restart() {
			if ( timer ) {
				window.clearInterval( timer );
				timer = null;
			}
			sync();
		}

		if ( controls && toggle ) {
			controls.querySelector( '.plco-slideshow__prev' ).addEventListener( 'click', function () {
				show( index - 1 );
				restart();
			} );
			controls.querySelector( '.plco-slideshow__next' ).addEventListener( 'click', function () {
				next();
				restart();
			} );
			toggle.addEventListener( 'click', function () {
				userPaused = ! userPaused;
				sync();
			} );
			controls.hidden = false;
		}

		root.addEventListener( 'mouseenter', function () {
			hovered = true;
			sync();
		} );
		root.addEventListener( 'mouseleave', function () {
			hovered = false;
			sync();
		} );
		root.addEventListener( 'focusin', function () {
			focused = true;
			sync();
		} );
		root.addEventListener( 'focusout', function ( event ) {
			if ( ! root.contains( event.relatedTarget ) ) {
				focused = false;
				sync();
			}
		} );
		document.addEventListener( 'visibilitychange', sync );

		sync();
	}

	function start() {
		var roots = document.querySelectorAll( '.plco-slideshow' );
		for ( var i = 0; i < roots.length; i++ ) {
			init( roots[ i ] );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
