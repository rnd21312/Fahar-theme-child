/**
 * Landing pages: scroll reveal, the folding long text, the project route,
 * portfolio rail arrows and the pointer light on cards.
 * Runs on load and after every app-shell view swap.
 */
( function () {
	'use strict';

	var WHOLE = /fahar-section--(tile|cta|note|article)\b/;
	var DIGITS = '۰۱۲۳۴۵۶۷۸۹';
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	function signal() {
		return window.faharApp && window.faharApp.signal ? window.faharApp.signal : undefined;
	}

	function fa( n ) {
		return String( n ).replace( /\d/g, function ( d ) {
			return DIGITS.charAt( +d );
		} );
	}

	function clamp( v, a, b ) {
		return v < a ? a : v > b ? b : v;
	}

	function inView( el ) {
		var r = el.getBoundingClientRect();
		return r.top < window.innerHeight * 0.9 && r.bottom > 0;
	}

	/* Scroll reveal ------------------------------------------------------ */
	function reveal( landing ) {
		if ( reduce.matches || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}

		var targets = [];

		landing.querySelectorAll( '.fahar-section' ).forEach( function ( section ) {
			if ( section.classList.contains( 'fahar-section--hero' ) ) {
				return;
			}

			if ( WHOLE.test( section.className ) ) {
				targets.push( section );
				return;
			}

			section.querySelectorAll( ':scope > *, :scope > .fahar-grid > *' ).forEach( function ( el ) {
				targets.push( el );
			} );
		} );

		targets = targets.filter( function ( el ) {
			return ! inView( el );
		} );

		if ( ! targets.length ) {
			return;
		}

		landing.classList.add( 'fahar-reveal-on' );
		targets.forEach( function ( el ) {
			el.classList.add( 'fahar-reveal' );
		} );

		var io = new IntersectionObserver( function ( entries ) {
			var n = 0;

			entries.forEach( function ( entry ) {
				if ( ! entry.isIntersecting ) {
					return;
				}

				var el = entry.target;
				io.unobserve( el );
				el.style.transitionDelay = Math.min( n * 70, 350 ) + 'ms';
				n++;
				requestAnimationFrame( function () {
					el.classList.add( 'is-revealed' );
				} );
				setTimeout( function () {
					el.classList.remove( 'fahar-reveal', 'is-revealed' );
					el.style.transitionDelay = '';
				}, 1400 );
			} );
		}, { threshold: 0, rootMargin: '0px 0px -10% 0px' } );

		targets.forEach( function ( el ) {
			io.observe( el );
		} );

		var s = signal();

		if ( s ) {
			s.addEventListener( 'abort', function () {
				io.disconnect();
			} );
		}
	}

	/* Long text: the heading and the first paragraph show, the rest fades
	   out; a press anywhere on the text opens it, a second press closes it. */
	function fold( landing ) {
		var uid = 0;

		landing.querySelectorAll( '.fahar-section--article' ).forEach( function ( sec ) {
			if ( sec.dataset.faharFold || ! sec.children.length ) {
				return;
			}

			sec.dataset.faharFold = '1';
			uid++;

			var body = document.createElement( 'div' );
			var btn = document.createElement( 'button' );

			while ( sec.firstChild ) {
				body.appendChild( sec.firstChild );
			}

			body.className = 'fl-seo-b';
			body.id = 'fl-seo-' + uid + '-' + Math.random().toString( 36 ).slice( 2, 6 );
			btn.type = 'button';
			btn.className = 'fl-seo-toggle';
			btn.setAttribute( 'aria-controls', body.id );
			sec.appendChild( body );
			sec.appendChild( btn );

			function closedH() {
				var h = body.querySelector( 'h1, h2, h3' );
				var p = body.querySelector( 'p' );

				return Math.round( ( h ? h.offsetHeight + 14 : 0 ) + ( p ? p.offsetHeight : 120 ) + 36 );
			}

			function fit() {
				body.style.setProperty( '--h', ( sec.classList.contains( 'open' ) ? body.scrollHeight : closedH() ) + 'px' );
			}

			function set( open ) {
				sec.classList.toggle( 'open', open );
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				btn.textContent = open ? 'بستن متن' : 'نمایش متن کامل';
				fit();
			}

			body.addEventListener( 'focusin', function () {
				if ( ! sec.classList.contains( 'open' ) ) {
					set( true );
				}
			} );
			btn.addEventListener( 'click', function () {
				set( ! sec.classList.contains( 'open' ) );
			} );

			set( false );
			window.addEventListener( 'resize', fit, { signal: signal() } );
			window.addEventListener( 'load', fit, { signal: signal() } );

			if ( document.fonts && document.fonts.ready ) {
				document.fonts.ready.then( fit );
			}
		} );
	}

	/* Project route: a curve through the numbered circles that fills as the
	   page scrolls; each circle lights when the line reaches it. */
	function route( grid, items ) {
		var NS = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( NS, 'svg' );
		var track = document.createElementNS( NS, 'path' );
		var line = document.createElementNS( NS, 'path' );
		var pts = [];
		var len = 0;
		var ticking = false;
		var laying = false;
		var lastW = 0;
		var lastH = 0;
		var s = signal();

		svg.setAttribute( 'class', 'fl-path' );
		svg.setAttribute( 'aria-hidden', 'true' );
		track.setAttribute( 'class', 'b' );
		line.setAttribute( 'class', 'f' );
		svg.appendChild( track );
		svg.appendChild( line );
		grid.insertBefore( svg, grid.firstChild );

		function layout() {
			laying = false;
			lastW = window.innerWidth;
			lastH = grid.offsetHeight;

			var R = grid.getBoundingClientRect();
			var vert = lastW < 768;

			pts = items.map( function ( it ) {
				var r = it.querySelector( '.fl-step-n' ).getBoundingClientRect();

				return { x: r.left - R.left + r.width / 2, y: r.top - R.top + r.height / 2 };
			} );

			var d = 'M' + pts[ 0 ].x + ' ' + pts[ 0 ].y;

			for ( var i = 1; i < pts.length; i++ ) {
				var a = pts[ i - 1 ];
				var b = pts[ i ];
				var c1 = vert ? [ a.x, ( a.y + b.y ) / 2 ] : [ ( a.x + b.x ) / 2, a.y ];
				var c2 = vert ? [ b.x, ( a.y + b.y ) / 2 ] : [ ( a.x + b.x ) / 2, b.y ];

				d += ' C' + c1[ 0 ] + ' ' + c1[ 1 ] + ',' + c2[ 0 ] + ' ' + c2[ 1 ] + ',' + b.x + ' ' + b.y;
			}

			track.setAttribute( 'd', d );
			line.setAttribute( 'd', d );
			len = line.getTotalLength();
			line.style.strokeDasharray = len;
			update();
		}

		function relayout() {
			if ( ! laying ) {
				laying = true;
				requestAnimationFrame( layout );
			}
		}

		function update() {
			ticking = false;

			if ( ! pts.length ) {
				return;
			}

			var p = 1;
			var y = window.innerHeight * 0.66 - grid.getBoundingClientRect().top;

			if ( ! reduce.matches ) {
				p = clamp( ( y - pts[ 0 ].y ) / Math.max( 1, pts[ pts.length - 1 ].y - pts[ 0 ].y ), 0, 1 );
			}

			line.style.strokeDashoffset = len * ( 1 - p );

			items.forEach( function ( it, i ) {
				var on = reduce.matches || y >= pts[ i ].y;

				if ( it.classList.contains( 'on' ) !== on ) {
					it.classList.toggle( 'on', on );
				}
			} );
		}

		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				requestAnimationFrame( update );
			}
		}, { passive: true, signal: s } );
		window.addEventListener( 'resize', function () {
			if ( window.innerWidth !== lastW ) {
				relayout();
			} else {
				update();
			}
		}, { signal: s } );
		window.addEventListener( 'load', relayout, { signal: s } );

		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( relayout );
		}

		if ( 'ResizeObserver' in window ) {
			var ro = new ResizeObserver( function () {
				if ( grid.offsetHeight !== lastH ) {
					relayout();
				}
			} );

			ro.observe( grid );

			if ( s ) {
				s.addEventListener( 'abort', function () {
					ro.disconnect();
				} );
			}
		}

		layout();
	}

	function steps( landing ) {
		var n = 0;

		landing.querySelectorAll( '.fahar-section--steps' ).forEach( function ( sec ) {
			sec.querySelectorAll( '.fahar-grid' ).forEach( function ( grid ) {
				var items = [].slice.call( grid.children );

				items.forEach( function ( it ) {
					var num = document.createElement( 'span' );

					n++;
					it.classList.add( 'fl-step' );
					num.className = 'fl-step-n';
					num.setAttribute( 'aria-hidden', 'true' );
					num.textContent = fa( n );
					it.insertBefore( num, it.firstChild );
				} );

				if ( items.length > 1 ) {
					route( grid, items );
				}
			} );
		} );
	}

	/* Portfolio rail arrows ---------------------------------------------- */
	function rails( landing ) {
		landing.addEventListener( 'click', function ( e ) {
			var b = e.target.closest ? e.target.closest( '.fl-ar' ) : null;
			var box = b ? b.closest( '.fahar-portfolio-block' ) : null;
			var list = box ? box.querySelector( '.fahar-portfolio-block__list' ) : null;

			if ( ! list ) {
				return;
			}

			/* In a right-to-left box 'next' is toward the left. */
			list.scrollBy( { left: ( b.getAttribute( 'data-dir' ) === 'next' ? -1 : 1 ) * list.clientWidth * 0.8, behavior: reduce.matches ? 'auto' : 'smooth' } );
		}, { signal: signal() } );
	}

	/* Pointer light ------------------------------------------------------ */
	function pointer( landing ) {
		if ( ! window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches ) {
			return;
		}

		landing.addEventListener( 'pointermove', function ( e ) {
			var card = e.target.closest ? e.target.closest( '.is-style-fahar-card, .fahar-grid > .fahar-feature' ) : null;

			if ( ! card ) {
				return;
			}

			var r = card.getBoundingClientRect();

			card.style.setProperty( '--fl-x', e.clientX - r.left + 'px' );
			card.style.setProperty( '--fl-y', e.clientY - r.top + 'px' );
		}, { passive: true, signal: signal() } );
	}

	function setup() {
		var landing = document.querySelector( '.fahar-landing' );

		if ( ! landing || landing.dataset.faharLanding ) {
			return;
		}

		landing.dataset.faharLanding = '1';
		steps( landing );
		fold( landing );
		rails( landing );
		pointer( landing );
		// Content remains visible while scrolling; only the hero has an entrance.
	}

	setup();

	if ( ! window.__faharLandingBound ) {
		window.__faharLandingBound = true;
		document.addEventListener( 'fahar:view', setup );
	}
}() );
