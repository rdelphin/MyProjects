/**
 * Palm Beach Realty — front-end scripts.
 *
 * Progressive enhancement only: the valuation form works fully without JS
 * (server-side validation + redirect-based confirmation).
 */
( function () {
	'use strict';

	/* Mobile navigation ---------------------------------------------------- */
	function initMobileNav() {
		var toggle = document.querySelector( '.site-nav-toggle' );
		var nav = document.querySelector( '.site-nav' );

		if ( ! toggle || ! nav ) {
			return;
		}

		toggle.addEventListener( 'click', function () {
			var open = nav.classList.toggle( 'is-open' );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );

		// Close the menu after choosing a link (small screens).
		nav.querySelectorAll( 'a' ).forEach( function ( link ) {
			link.addEventListener( 'click', function () {
				nav.classList.remove( 'is-open' );
				toggle.setAttribute( 'aria-expanded', 'false' );
			} );
		} );
	}

	/* Valuation form -------------------------------------------------------- */
	function initValuationForm() {
		// Scope to the valuation form by its unique address field (the form
		// itself only has the generic "form" class, shared with the contact
		// form). Field names carry the pbr_ prefix.
		var address = document.querySelector( '#pbr_address' );
		var form = address ? address.closest( 'form' ) : null;

		if ( ! form ) {
			return;
		}

		var email = form.querySelector( '[name="pbr_email"]' );
		var phone = form.querySelector( '[name="pbr_phone"]' );
		var nameField = form.querySelector( '[name="pbr_name"]' );

		// Clear the field-level error state as the visitor fixes things.
		[ email, phone, address, nameField ].forEach( function ( field ) {
			if ( ! field ) {
				return;
			}
			field.addEventListener( 'input', function () {
				field.classList.remove( 'is-invalid' );
			} );
		} );

		// Light client-side checks; the server re-validates everything.
		form.addEventListener( 'submit', function ( event ) {
			var valid = true;
			var firstInvalid = null;

			function flag( field ) {
				if ( field ) {
					field.classList.add( 'is-invalid' );
					if ( ! firstInvalid ) {
						firstInvalid = field;
					}
				}
				valid = false;
			}

			if ( address && ! address.value.trim() ) {
				flag( address );
			}
			if ( nameField && ! nameField.value.trim() ) {
				flag( nameField );
			}
			if ( email && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email.value.trim() ) ) {
				flag( email );
			}
			if ( phone && phone.value.replace( /\D/g, '' ).length < 7 ) {
				flag( phone );
			}

			if ( ! valid ) {
				event.preventDefault();
				if ( firstInvalid ) {
					firstInvalid.focus();
				}
			}
		} );
	}

	/* Smooth scroll for in-page anchors (e.g. #valuation) -------------------- */
	function initSmoothScroll() {
		document.querySelectorAll( 'a[href^="#"]' ).forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				var id = link.getAttribute( 'href' );
				if ( id.length < 2 ) {
					return;
				}
				var target = document.querySelector( id );
				if ( ! target ) {
					return;
				}
				event.preventDefault();
				target.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			} );
		} );
	}

	/* Reveal-on-scroll for hero/section accents (subtle, respects reduced motion) */
	function initReveal() {
		if ( ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			document.querySelectorAll( '.pbr-reveal' ).forEach( function ( el ) {
				el.classList.add( 'is-visible' );
			} );
			return;
		}

		var observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						entry.target.classList.add( 'is-visible' );
						observer.unobserve( entry.target );
					}
				} );
			},
			{ threshold: 0.12 }
		);

		document.querySelectorAll( '.pbr-reveal' ).forEach( function ( el ) {
			observer.observe( el );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initMobileNav();
		initValuationForm();
		initSmoothScroll();
		initReveal();
	} );
}() );
