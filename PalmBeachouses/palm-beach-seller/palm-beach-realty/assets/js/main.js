/**
 * Palm Beach Realty — front-end behavior.
 *
 * Mobile navigation, scroll-aware header, smooth anchor scrolling,
 * form field auto-height, and reveal-on-scroll. No dependencies.
 *
 * @package PalmBeach
 */
( function () {
	'use strict';

	var doc = document;

	/* ------------------------------------------------------------------
	 * Mobile navigation toggle
	 * ------------------------------------------------------------------ */
	function initNav() {
		var toggle = doc.getElementById( 'nav-toggle' );
		var nav = doc.getElementById( 'site-nav' );

		if ( ! toggle || ! nav ) {
			return;
		}

		toggle.addEventListener( 'click', function () {
			var expanded = toggle.getAttribute( 'aria-expanded' ) === 'true';
			toggle.setAttribute( 'aria-expanded', expanded ? 'false' : 'true' );
			nav.classList.toggle( 'is-open', ! expanded );
		} );

		// Close the menu when a link inside it is chosen.
		nav.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a' ) ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
				nav.classList.remove( 'is-open' );
			}
		} );

		// Reset state when resizing up to desktop width.
		var mq = window.matchMedia( '(min-width: 900px)' );
		var onChange = function ( ev ) {
			if ( ev.matches ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
				nav.classList.remove( 'is-open' );
			}
		};
		if ( mq.addEventListener ) {
			mq.addEventListener( 'change', onChange );
		} else if ( mq.addListener ) {
			mq.addListener( onChange );
		}
	}

	/* ------------------------------------------------------------------
	 * Header: add .is-scrolled after a little scroll (shadow/condense)
	 * ------------------------------------------------------------------ */
	function initHeaderScroll() {
		var header = doc.querySelector( '.site-header' );
		if ( ! header ) {
			return;
		}

		var ticking = false;
		function update() {
			header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
			ticking = false;
		}

		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}, { passive: true } );

		update();
	}

	/* ------------------------------------------------------------------
	 * Smooth anchor scrolling (respects reduced motion)
	 * ------------------------------------------------------------------ */
	function initSmoothAnchors() {
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		if ( reduce ) {
			return;
		}

		doc.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( 'a[href^="#"]' );
			if ( ! link ) {
				return;
			}
			var id = link.getAttribute( 'href' );
			if ( id.length < 2 ) {
				return;
			}
			var target = doc.querySelector( id );
			if ( ! target ) {
				return;
			}
			e.preventDefault();
			var top = target.getBoundingClientRect().top + window.scrollY - 90;
			window.scrollTo( { top: top, behavior: 'smooth' } );
			if ( history.pushState ) {
				history.pushState( null, '', id );
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Auto-growing textareas (comments, contact, valuation)
	 * ------------------------------------------------------------------ */
	function initTextareas() {
		var areas = doc.querySelectorAll( 'textarea[name="pbr_comments"], textarea[name="pbr_message"]' );
		Array.prototype.forEach.call( areas, function ( ta ) {
			function resize() {
				ta.style.height = 'auto';
				ta.style.height = ta.scrollHeight + 'px';
			}
			ta.addEventListener( 'input', resize );
			resize();
		} );
	}

	/* ------------------------------------------------------------------
	 * Reveal-on-scroll for .reveal elements (subtle, one-shot)
	 * ------------------------------------------------------------------ */
	function initReveal() {
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		if ( reduce ) {
			return;
		}

		var els = doc.querySelectorAll( '.reveal' );
		if ( ! els.length ) {
			return;
		}

		if ( 'IntersectionObserver' in window ) {
			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						entry.target.classList.add( 'is-visible' );
						io.unobserve( entry.target );
					}
				} );
			}, { threshold: 0.12 } );
			Array.prototype.forEach.call( els, function ( el ) {
				io.observe( el );
			} );
		} else {
			// No IO support: show everything immediately.
			Array.prototype.forEach.call( els, function ( el ) {
				el.classList.add( 'is-visible' );
			} );
		}
	}

	/* ------------------------------------------------------------------
	 * Boot
	 * ------------------------------------------------------------------ */
	function boot() {
		initNav();
		initHeaderScroll();
		initSmoothAnchors();
		initTextareas();
		initReveal();
	}

	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
