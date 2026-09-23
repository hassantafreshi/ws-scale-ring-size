/**
 * WS Scale Ring Size — front-end behaviour.
 *
 * No dependencies. Every string is rendered by PHP; this file only works out
 * the screen's real pixel density, moves numbers around and toggles panels.
 */
( function () {
	'use strict';

	// The CSS reference pixel: 96 per inch. True on a classic desktop monitor,
	// and what desktop browsers aim for, but not on a phone.
	var CSS_PX_PER_MM = 96 / 25.4;

	// Sanity bounds on how many CSS pixels a millimetre can be.
	var MIN_PPMM = 2;
	var MAX_PPMM = 9;

	var PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
	var ARABIC = '٠١٢٣٤٥٦٧٨٩';

	/* ------------------------------------------------------------------ */
	/* Formatting helpers                                                  */
	/* ------------------------------------------------------------------ */

	/**
	 * Picks the digit set for a locale and an explicit preference.
	 *
	 * @param {string} mode   auto, latin, persian or arabic.
	 * @param {string} locale WordPress locale such as fa_IR.
	 * @return {string|null} Digit set, or null for Latin digits.
	 */
	function digitSet( mode, locale ) {
		if ( 'latin' === mode ) {
			return null;
		}

		if ( 'persian' === mode ) {
			return PERSIAN;
		}

		if ( 'arabic' === mode ) {
			return ARABIC;
		}

		var tag = String( locale || '' ).toLowerCase();

		if ( 0 === tag.indexOf( 'fa' ) || 0 === tag.indexOf( 'prs' ) ) {
			return PERSIAN;
		}

		if ( /^(ar|ckb|ps|ur)/.test( tag ) ) {
			return ARABIC;
		}

		return null;
	}

	/**
	 * Rewrites Latin digits into the instance's digit set.
	 *
	 * @param {string} text Source text.
	 * @param {Object} ctx  Instance context.
	 * @return {string} Localised text.
	 */
	function localise( text, ctx ) {
		if ( ! ctx.digits ) {
			return String( text );
		}

		return String( text )
			.replace( /\d/g, function ( d ) {
				return ctx.digits.charAt( Number( d ) );
			} )
			.replace( '.', '٫' );
	}

	/**
	 * Formats a number with fixed decimals and localised digits.
	 *
	 * @param {number} value    Number to format.
	 * @param {number} decimals Decimal places.
	 * @param {Object} ctx      Instance context.
	 * @return {string} Formatted number.
	 */
	function fmt( value, decimals, ctx ) {
		return localise( Number( value ).toFixed( decimals ), ctx );
	}

	/**
	 * Fills %s / %1$s placeholders coming from PHP.
	 *
	 * @param {string} template Source string.
	 * @param {Array}  values   Replacement values.
	 * @return {string} Filled string.
	 */
	function sprintf( template, values ) {
		var index = 0;

		return String( template ).replace( /%(\d+\$)?s/g, function ( match, position ) {
			if ( position ) {
				return values[ parseInt( position, 10 ) - 1 ];
			}

			return values[ index++ ];
		} );
	}

	/**
	 * Clamps a number.
	 *
	 * @param {number} value Value.
	 * @param {number} min   Lower bound.
	 * @param {number} max   Upper bound.
	 * @return {number} Clamped value.
	 */
	function clamp( value, min, max ) {
		return Math.min( max, Math.max( min, value ) );
	}

	/**
	 * Rounds to the nearest step.
	 *
	 * @param {number} value Value.
	 * @param {number} step  Step size.
	 * @return {number} Snapped value.
	 */
	function snap( value, step ) {
		if ( ! step ) {
			return value;
		}

		return Math.round( value / step ) * step;
	}

	/* ------------------------------------------------------------------ */
	/* Screen detection                                                    */
	/* ------------------------------------------------------------------ */

	/**
	 * Current pinch-zoom factor. Desktop page zoom is not reported here; it is
	 * folded into devicePixelRatio instead.
	 *
	 * @return {number} Visual scale.
	 */
	function visualScale() {
		if ( window.visualViewport && window.visualViewport.scale ) {
			return window.visualViewport.scale;
		}

		return 1;
	}

	/**
	 * Whether this is an Apple device, including iPads that claim to be Macs.
	 *
	 * @return {boolean} True for iOS and iPadOS.
	 */
	function isApple() {
		var ua = navigator.userAgent || '';

		if ( /iPhone|iPad|iPod/.test( ua ) ) {
			return true;
		}

		return 'MacIntel' === navigator.platform && navigator.maxTouchPoints > 1;
	}

	/**
	 * Formats a device pixel ratio the way the profile keys are written.
	 *
	 * @param {number} dpr Device pixel ratio.
	 * @return {string} Normalised ratio.
	 */
	function dprKey( dpr ) {
		return String( Math.round( dpr * 10000 ) / 10000 );
	}

	/**
	 * Works out how many CSS pixels make a millimetre on this display.
	 *
	 * The browser never reports physical size, but it does report the screen in
	 * CSS pixels and the device pixel ratio. Those two identify a handset, and
	 * the profile table turns that into the panel's pixels per inch. From there
	 *
	 *     ppmm = ppi / 25.4 / devicePixelRatio
	 *
	 * which also absorbs desktop browser zoom, because zoom multiplies
	 * devicePixelRatio and therefore divides straight back out.
	 *
	 * @param {Object} devices Profile tables from PHP.
	 * @return {Object} Detection result.
	 */
	function detectScreen( devices ) {
		devices = devices || {};

		var dpr = window.devicePixelRatio || 1;
		var screenW = window.screen && window.screen.width ? window.screen.width : window.innerWidth;
		var screenH = window.screen && window.screen.height ? window.screen.height : window.innerHeight;
		var cssW = Math.round( Math.min( screenW, screenH ) );
		var cssH = Math.round( Math.max( screenW, screenH ) );
		var physW = Math.round( cssW * dpr );
		var physH = Math.round( cssH * dpr );
		var coarse = !! ( window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches );
		var key = cssW + 'x' + cssH + '@' + dprKey( dpr );
		var kind = 'desktop';

		if ( coarse ) {
			kind = ( cssH > 1100 || cssW > 700 ) ? 'tablet' : 'phone';
		}

		var table = isApple() ? devices.apple : devices.generic;
		var ppi = table && table[ key ] ? Number( table[ key ] ) : 0;
		var matched = ppi > 0;
		var ppmm;

		if ( matched ) {
			ppmm = ppi / 25.4 / dpr;
		} else if ( 'desktop' === kind ) {
			// Desktop panels vary too much to guess from resolution, and browsers
			// already target the 96 dpi reference pixel here.
			ppmm = CSS_PX_PER_MM;
			ppi = CSS_PX_PER_MM * 25.4 * dpr;
		} else {
			// No profile: infer the density from the pixel diagonal against a
			// typical diagonal for this class of device. Panels get denser as they
			// get bigger, so this tracks real hardware far better than a constant.
			var priors = devices.priors || {};
			var diagonalPx = Math.sqrt( physW * physW + physH * physH );
			var prior = 'tablet' === kind
				? priors.tablet || 10.5
				: ( diagonalPx > 2900 ? priors.phone_wide || 6.7 : priors.phone || 6.3 );

			ppi = diagonalPx / prior;
			ppmm = ppi / 25.4 / dpr;
		}

		return {
			ppmm: clamp( ppmm, MIN_PPMM, MAX_PPMM ),
			ppi: Math.round( ppi ),
			matched: matched,
			kind: kind,
			key: key,
			dpr: dpr
		};
	}

	/**
	 * Whether the browser looks zoomed away from 100%.
	 *
	 * Pinch zoom is reported exactly. Desktop page zoom is not, so the window
	 * chrome ratio is used as a soft signal with a wide tolerance.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {boolean} True when the page appears zoomed.
	 */
	function isZoomed( ctx ) {
		if ( Math.abs( visualScale() - 1 ) > 0.02 ) {
			return true;
		}

		if ( 'desktop' !== ctx.screen.kind || ! window.outerWidth || ! window.innerWidth ) {
			return false;
		}

		return Math.abs( window.outerWidth / window.innerWidth - 1 ) > 0.1;
	}

	/* ------------------------------------------------------------------ */
	/* Size conversion                                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * Converts an inner circumference to the supported size systems.
	 *
	 * @param {number} mm      Inner circumference in millimetres.
	 * @param {Object} ukTable UK letters keyed to circumference.
	 * @return {Object} Size per system slug.
	 */
	function convert( mm, ukTable ) {
		var diameter = mm / Math.PI;
		var us = Math.round( ( ( diameter - 11.63 ) / 0.8128 ) * 4 ) / 4;
		var best = '';
		var bestDelta = Infinity;
		var letter;

		for ( letter in ukTable ) {
			if ( Object.prototype.hasOwnProperty.call( ukTable, letter ) ) {
				var delta = Math.abs( ukTable[ letter ] - mm );

				if ( delta < bestDelta ) {
					bestDelta = delta;
					best = letter;
				}
			}
		}

		return {
			iso: String( Math.round( mm ) ),
			us: String( Math.max( 0.25, us ) ),
			uk: best,
			jp: String( Math.max( 1, Math.round( ( diameter - 13 ) * 3 + 1 ) ) ),
			ch: String( Math.max( 0, Math.round( ( mm - 39.8 ) * 4 ) ) )
		};
	}

	/* ------------------------------------------------------------------ */
	/* Instance                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Boots one sizer.
	 *
	 * @param {HTMLElement} root Wrapper element.
	 * @return {void}
	 */
	function init( root ) {
		if ( root.getAttribute( 'data-srsz-ready' ) ) {
			return;
		}

		root.setAttribute( 'data-srsz-ready', '1' );

		var holder = root.querySelector( '.srsz-config' );
		var config;

		try {
			config = JSON.parse( holder ? holder.textContent : '{}' );
		} catch ( error ) {
			return;
		}

		var ctx = {
			root: root,
			config: config,
			digits: digitSet( config.digits, config.locale ),
			mm: config.defaultMm,
			screen: detectScreen( config.devices )
		};

		ctx.ppmm = ctx.screen.ppmm;

		bindNavigation( ctx );
		bindMethodTabs( ctx );
		bindMeasure( ctx );

		var refresh = function () {
			ctx.screen = detectScreen( ctx.config.devices );
			ctx.ppmm = ctx.screen.ppmm / visualScale();
			update( ctx );
			checkZoom( ctx );
		};

		window.addEventListener( 'resize', refresh );
		window.addEventListener( 'orientationchange', refresh );

		if ( window.visualViewport ) {
			window.visualViewport.addEventListener( 'resize', refresh );
		}

		applyUnknownPolicy( ctx );
		refresh();
	}

	/**
	 * When the device is not in the profile table the circle cannot be trusted,
	 * so the shop can choose to steer the visitor to the thread method instead.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {void}
	 */
	function applyUnknownPolicy( ctx ) {
		if ( ctx.screen.matched || 'thread' !== ctx.config.onUnknown ) {
			return;
		}

		if ( ! ctx.root.querySelector( '[data-srsz-method-panel="thread"]' ) ) {
			return;
		}

		var ringTab = ctx.root.querySelector( '[data-srsz-tab="ring"]' );
		var ringPanel = ctx.root.querySelector( '[data-srsz-method-panel="ring"]' );

		if ( ringTab ) {
			ringTab.hidden = true;
		}

		if ( ringPanel ) {
			ringPanel.hidden = true;
		}

		setMethod( ctx, 'thread' );
		notice( ctx, ctx.config.i18n.unknownThread );
	}

	/**
	 * Adds a message to the alert strip.
	 *
	 * @param {Object} ctx  Instance context.
	 * @param {string} text Message.
	 * @return {void}
	 */
	function notice( ctx, text ) {
		var strip = ctx.root.querySelector( '[data-srsz-alerts]' );

		if ( ! strip || ! text ) {
			return;
		}

		var node = document.createElement( 'p' );

		node.className = 'srsz__alert srsz__alert--warn';
		node.textContent = text;
		strip.appendChild( node );
	}

	/* ------------------------------------------------------------------ */
	/* Panels                                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Lists the panels in document order.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {Array} Panel elements.
	 */
	function panels( ctx ) {
		return Array.prototype.slice.call( ctx.root.querySelectorAll( '[data-srsz-panel]' ) );
	}

	/**
	 * Shows one panel and syncs the stepper.
	 *
	 * @param {Object} ctx  Instance context.
	 * @param {string} name Panel slug.
	 * @return {void}
	 */
	function goTo( ctx, name ) {
		var list = panels( ctx );
		var found = false;

		list.forEach( function ( panel ) {
			var match = panel.getAttribute( 'data-srsz-panel' ) === name;

			panel.hidden = ! match;
			found = found || match;
		} );

		if ( ! found ) {
			return;
		}

		var steps = ctx.root.querySelectorAll( '[data-srsz-step]' );
		var reachedActive = false;

		Array.prototype.forEach.call( steps, function ( step ) {
			var slug = step.getAttribute( 'data-srsz-step' );

			step.classList.toggle( 'is-active', slug === name );
			step.classList.toggle( 'is-done', ! reachedActive && slug !== name );
			step.setAttribute( 'aria-current', slug === name ? 'step' : 'false' );

			if ( slug === name ) {
				reachedActive = true;
			}
		} );

		update( ctx );
	}

	/**
	 * Wires the next and jump buttons.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {void}
	 */
	function bindNavigation( ctx ) {
		ctx.root.addEventListener( 'click', function ( event ) {
			var next = event.target.closest( '[data-srsz-next]' );

			if ( next && ctx.root.contains( next ) ) {
				var list = panels( ctx );
				var current = list.filter( function ( panel ) {
					return ! panel.hidden;
				} )[ 0 ];
				var index = list.indexOf( current );

				if ( index > -1 && list[ index + 1 ] ) {
					goTo( ctx, list[ index + 1 ].getAttribute( 'data-srsz-panel' ) );

					if ( 'function' === typeof list[ index + 1 ].scrollIntoView ) {
						list[ index + 1 ].scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
					}
				}

				return;
			}

			var jump = event.target.closest( '[data-srsz-goto]' );

			if ( jump && ctx.root.contains( jump ) ) {
				var method = jump.getAttribute( 'data-srsz-method' );

				if ( method ) {
					setMethod( ctx, method );
				}

				goTo( ctx, jump.getAttribute( 'data-srsz-goto' ) );
			}
		} );

		var steps = ctx.root.querySelectorAll( '[data-srsz-step]' );

		Array.prototype.forEach.call( steps, function ( step ) {
			step.addEventListener( 'click', function () {
				goTo( ctx, step.getAttribute( 'data-srsz-step' ) );
			} );
		} );
	}

	/**
	 * Switches between the ring and thread methods.
	 *
	 * @param {Object} ctx  Instance context.
	 * @param {string} name Method slug.
	 * @return {void}
	 */
	function setMethod( ctx, name ) {
		var tabs = ctx.root.querySelectorAll( '[data-srsz-tab]' );
		var methodPanels = ctx.root.querySelectorAll( '[data-srsz-method-panel]' );

		Array.prototype.forEach.call( tabs, function ( tab ) {
			tab.setAttribute( 'aria-selected', tab.getAttribute( 'data-srsz-tab' ) === name ? 'true' : 'false' );
		} );

		Array.prototype.forEach.call( methodPanels, function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-srsz-method-panel' ) !== name;
		} );
	}

	/**
	 * Wires the method tabs.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {void}
	 */
	function bindMethodTabs( ctx ) {
		var tabs = ctx.root.querySelectorAll( '[data-srsz-tab]' );

		Array.prototype.forEach.call( tabs, function ( tab ) {
			tab.addEventListener( 'click', function () {
				setMethod( ctx, tab.getAttribute( 'data-srsz-tab' ) );
			} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Measuring                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Wires the slider, steppers, thread input and circle handle.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {void}
	 */
	function bindMeasure( ctx ) {
		var range = ctx.root.querySelector( '[data-srsz-mm-range]' );

		if ( range ) {
			range.addEventListener( 'input', function () {
				setMm( ctx, parseFloat( range.value ), range );
			} );
		}

		ctx.root.addEventListener( 'click', function ( event ) {
			var step = event.target.closest( '[data-srsz-mm-step]' );

			if ( ! step || ! ctx.root.contains( step ) ) {
				return;
			}

			setMm( ctx, ctx.mm + parseFloat( step.getAttribute( 'data-srsz-mm-step' ) ) * ctx.config.stepMm );
		} );

		var thread = ctx.root.querySelector( '[data-srsz-thread-input]' );

		if ( thread ) {
			thread.addEventListener( 'input', function () {
				var value = parseFloat( thread.value );

				if ( ! isNaN( value ) ) {
					setMm( ctx, value, thread );
				}
			} );
		}

		bindCircleDrag( ctx );
	}

	/**
	 * Lets the visitor drag the circle edge to resize it.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {void}
	 */
	function bindCircleDrag( ctx ) {
		var handle = ctx.root.querySelector( '[data-srsz-circle-handle]' );
		var circle = ctx.root.querySelector( '[data-srsz-circle]' );

		if ( ! handle || ! circle ) {
			return;
		}

		handle.addEventListener( 'pointerdown', function ( event ) {
			event.preventDefault();
			handle.setPointerCapture( event.pointerId );

			var rect = circle.getBoundingClientRect();
			var centreX = rect.left + rect.width / 2;
			var centreY = rect.top + rect.height / 2;

			var move = function ( moveEvent ) {
				var dx = moveEvent.clientX - centreX;
				var dy = moveEvent.clientY - centreY;
				var radius = Math.sqrt( dx * dx + dy * dy );

				setMm( ctx, ( ( radius * 2 ) / ctx.ppmm ) * Math.PI );
			};

			var up = function () {
				handle.removeEventListener( 'pointermove', move );
				handle.removeEventListener( 'pointerup', up );
				handle.removeEventListener( 'pointercancel', up );
			};

			handle.addEventListener( 'pointermove', move );
			handle.addEventListener( 'pointerup', up );
			handle.addEventListener( 'pointercancel', up );
		} );
	}

	/**
	 * Stores a new circumference and repaints.
	 *
	 * @param {Object}      ctx    Instance context.
	 * @param {number}      value  Circumference in millimetres.
	 * @param {HTMLElement} source Control that triggered the change, if any.
	 * @return {void}
	 */
	function setMm( ctx, value, source ) {
		ctx.mm = clamp( snap( value, ctx.config.stepMm ), ctx.config.minMm, ctx.config.maxMm );

		update( ctx, source );
	}

	/* ------------------------------------------------------------------ */
	/* Painting                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Writes text into every matching node.
	 *
	 * @param {HTMLElement} scope    Container.
	 * @param {string}      selector CSS selector.
	 * @param {string}      text     Text content.
	 * @return {void}
	 */
	function setText( scope, selector, text ) {
		Array.prototype.forEach.call( scope.querySelectorAll( selector ), function ( node ) {
			node.textContent = text;
		} );
	}

	/**
	 * Repaints every readout.
	 *
	 * @param {Object}      ctx    Instance context.
	 * @param {HTMLElement} source Control that triggered the change, if any.
	 * @return {void}
	 */
	function update( ctx, source ) {
		var config = ctx.config;
		var diameter = ctx.mm / Math.PI;
		var sizes = convert( ctx.mm, config.ukTable || {} );
		var primary = sizes[ config.system ] || sizes.iso;

		var circle = ctx.root.querySelector( '[data-srsz-circle]' );

		if ( circle ) {
			var px = diameter * ctx.ppmm;

			circle.style.width = px.toFixed( 1 ) + 'px';
			circle.style.height = px.toFixed( 1 ) + 'px';
		}

		var board = ctx.root.querySelector( '[data-srsz-board]' );

		if ( board ) {
			board.style.minHeight = Math.ceil( ( config.maxMm / Math.PI ) * ctx.ppmm + 48 ) + 'px';
		}

		setText( ctx.root, '[data-srsz-out="size"]', localise( primary, ctx ) );
		setText( ctx.root, '[data-srsz-out="size-short"]', localise( primary, ctx ) );

		setText(
			ctx.root,
			'[data-srsz-out="dims"]',
			sprintf( config.i18n.dims, [ fmt( diameter, 1, ctx ), fmt( ctx.mm, 1, ctx ) ] )
		);

		paintScreenPanel( ctx );

		Array.prototype.forEach.call(
			ctx.root.querySelectorAll( '[data-srsz-out="system"]' ),
			function ( node ) {
				node.textContent = localise( sizes[ node.getAttribute( 'data-srsz-system' ) ] || '', ctx );
			}
		);

		var range = ctx.root.querySelector( '[data-srsz-mm-range]' );

		if ( range && range !== source ) {
			range.value = ctx.mm;
		}

		var thread = ctx.root.querySelector( '[data-srsz-thread-input]' );

		if ( thread && thread !== source ) {
			thread.value = ctx.mm;
		}

		Array.prototype.forEach.call(
			ctx.root.querySelectorAll( '[data-srsz-row-mm]' ),
			function ( row ) {
				row.classList.toggle(
					'is-current',
					Math.abs( parseFloat( row.getAttribute( 'data-srsz-row-mm' ) ) - ctx.mm ) < 1
				);
			}
		);
	}

	/**
	 * Reports what was detected about the screen.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {void}
	 */
	function paintScreenPanel( ctx ) {
		var i18n = ctx.config.i18n;
		var kinds = {
			phone: i18n.classPhone,
			tablet: i18n.classTablet,
			desktop: i18n.classDesktop
		};

		setText(
			ctx.root,
			'[data-srsz-out="screen-title"]',
			ctx.screen.matched ? i18n.matched : i18n.estimated
		);

		setText(
			ctx.root,
			'[data-srsz-out="ppmm"]',
			ctx.screen.matched
				? sprintf( i18n.ppmmMatched, [
					kinds[ ctx.screen.kind ] || ctx.screen.kind,
					localise( ctx.screen.ppi, ctx ),
					fmt( ctx.ppmm, 2, ctx )
				] )
				: sprintf( i18n.ppmmEstimated, [ fmt( ctx.ppmm, 2, ctx ) ] )
		);

		var panel = ctx.root.querySelector( '[data-srsz-screen]' );

		if ( panel ) {
			panel.classList.toggle( 'is-estimated', ! ctx.screen.matched );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Zoom guard                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Warns when the browser is not at 100%.
	 *
	 * @param {Object} ctx Instance context.
	 * @return {void}
	 */
	function checkZoom( ctx ) {
		var alert = ctx.root.querySelector( '[data-srsz-zoom]' );

		if ( ! alert || ! ctx.config.zoomWarning ) {
			return;
		}

		alert.hidden = ! isZoomed( ctx );
	}

	/* ------------------------------------------------------------------ */
	/* Boot                                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Boots every sizer in the document.
	 *
	 * @return {void}
	 */
	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-srsz-root]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	window.srszBoot = boot;
} )();
