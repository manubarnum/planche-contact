/* Planche Contact – slideshow ([planche_contact affichage="diaporama"]). */
( function () {
	'use strict';

	function init( root ) {
		var slides = root.querySelectorAll( '.plco-slideshow__slide' );
		var controls = root.querySelector( '.plco-slideshow__controls' );
		var toggle = root.querySelector( '.plco-slideshow__toggle' );
		var viewport = root.querySelector( '.plco-slideshow__viewport' );

		if ( slides.length < 2 || ! controls || ! toggle || ! viewport ) {
			return;
		}

		var delay = parseInt( root.getAttribute( 'data-duration' ), 10 ) || 5000;
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var index = 0;
		var timer = null;
		var userPaused = reduce; // No automatic motion for visitors who asked for less.
		var hovered = false;

		function show( i ) {
			slides[ index ].classList.remove( 'is-active' );
			slides[ index ].setAttribute( 'inert', '' );
			index = ( i + slides.length ) % slides.length;
			slides[ index ].classList.add( 'is-active' );
			slides[ index ].removeAttribute( 'inert' );
		}

		function stop() {
			if ( timer ) {
				window.clearInterval( timer );
				timer = null;
			}
		}

		function sync() {
			var playing = ! userPaused && ! hovered && ! document.hidden;

			if ( playing && ! timer ) {
				timer = window.setInterval( function () {
					show( index + 1 );
				}, delay );
			} else if ( ! playing ) {
				stop();
			}

			// Changes are announced only when the visitor drives the slideshow.
			viewport.setAttribute( 'aria-live', userPaused ? 'polite' : 'off' );
			toggle.setAttribute( 'aria-label', toggle.getAttribute( userPaused ? 'data-label-play' : 'data-label-pause' ) );
			toggle.classList.toggle( 'is-paused', userPaused );
		}

		function restart() {
			stop();
			sync();
		}

		root.querySelector( '.plco-slideshow__prev' ).addEventListener( 'click', function () {
			show( index - 1 );
			restart();
		} );
		root.querySelector( '.plco-slideshow__next' ).addEventListener( 'click', function () {
			show( index + 1 );
			restart();
		} );
		toggle.addEventListener( 'click', function () {
			userPaused = ! userPaused;
			sync();
		} );

		root.addEventListener( 'mouseenter', function () {
			hovered = true;
			sync();
		} );
		root.addEventListener( 'mouseleave', function () {
			hovered = false;
			sync();
		} );
		root.addEventListener( 'focusin', function () {
			hovered = true;
			sync();
		} );
		root.addEventListener( 'focusout', function ( event ) {
			if ( ! root.contains( event.relatedTarget ) ) {
				hovered = false;
				sync();
			}
		} );
		document.addEventListener( 'visibilitychange', sync );

		controls.hidden = false;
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
