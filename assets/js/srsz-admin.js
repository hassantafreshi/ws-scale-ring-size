/**
 * WS Scale Ring Size — settings screen behaviour.
 *
 * Tabs, colour pickers, paired slider/number inputs, the FAQ repeater and the
 * live preview that rewrites custom properties on the rendered sizer.
 */
( function ( $ ) {
	'use strict';

	var strings = window.srszAdmin || {};

	$( function () {
		var form = document.querySelector( '[data-srsz-admin-form]' );

		if ( ! form ) {
			return;
		}

		var preview = document.querySelector( '[data-srsz-preview-stage]' );

		initTabs( form );
		initColors( preview );
		initSliders( preview );
		initRepeater();
		initPreviewModes( preview );
		initReset();
	} );

	/**
	 * Tab switching.
	 *
	 * @param {HTMLElement} form Settings form.
	 * @return {void}
	 */
	function initTabs( form ) {
		var buttons = form.querySelectorAll( '[data-srsz-tab]' );
		var panels = form.querySelectorAll( '[data-srsz-panel]' );

		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				var target = button.getAttribute( 'data-srsz-tab' );

				Array.prototype.forEach.call( buttons, function ( other ) {
					other.classList.toggle( 'nav-tab-active', other === button );
				} );

				Array.prototype.forEach.call( panels, function ( panel ) {
					panel.hidden = panel.getAttribute( 'data-srsz-panel' ) !== target;
				} );

				try {
					window.sessionStorage.setItem( 'srsz:admin:tab', target );
				} catch ( error ) {
					/* Tab memory is a nicety, not a requirement. */
				}
			} );
		} );

		var remembered;

		try {
			remembered = window.sessionStorage.getItem( 'srsz:admin:tab' );
		} catch ( error ) {
			remembered = null;
		}

		if ( remembered ) {
			var match = form.querySelector( '[data-srsz-tab="' + remembered + '"]' );

			if ( match ) {
				match.click();
			}
		}
	}

	/**
	 * Writes a custom property onto every preview instance.
	 *
	 * @param {HTMLElement} preview Preview container.
	 * @param {string}      name    Custom property name.
	 * @param {string}      value   Property value.
	 * @return {void}
	 */
	function setVar( preview, name, value ) {
		if ( ! preview || ! name ) {
			return;
		}

		var roots = preview.querySelectorAll( '[data-srsz-root]' );

		Array.prototype.forEach.call( roots, function ( root ) {
			root.style.setProperty( name, value );
		} );
	}

	/**
	 * Colour pickers bound to the preview.
	 *
	 * @param {HTMLElement} preview Preview container.
	 * @return {void}
	 */
	function initColors( preview ) {
		if ( ! $.fn.wpColorPicker ) {
			return;
		}

		$( '.srsz-color' ).each( function () {
			var input = this;

			$( input ).wpColorPicker( {
				change: function ( event, ui ) {
					setVar( preview, input.getAttribute( 'data-srsz-var' ), ui.color.toString() );
				},
				clear: function () {
					setVar( preview, input.getAttribute( 'data-srsz-var' ), input.getAttribute( 'data-default-color' ) );
				}
			} );
		} );

		$( '[data-srsz-var]' ).not( '.srsz-color' ).on( 'input change', function () {
			setVar( preview, this.getAttribute( 'data-srsz-var' ), this.value );
		} );
	}

	/**
	 * Keeps each range input in step with its number field.
	 *
	 * @param {HTMLElement} preview Preview container.
	 * @return {void}
	 */
	function initSliders( preview ) {
		var groups = document.querySelectorAll( '.srsz-admin__slider' );

		Array.prototype.forEach.call( groups, function ( group ) {
			var range = group.querySelector( '.srsz-admin__slider-range' );
			var number = group.querySelector( '.srsz-admin__slider-num' );

			if ( ! range || ! number ) {
				return;
			}

			var apply = function () {
				var name = number.getAttribute( 'data-srsz-var' );

				if ( ! name ) {
					return;
				}

				var unit = number.getAttribute( 'data-srsz-unit' ) || '';

				setVar( preview, name, number.value + unit );
			};

			range.addEventListener( 'input', function () {
				number.value = range.value;
				apply();
			} );

			number.addEventListener( 'input', function () {
				range.value = number.value;
				apply();
			} );
		} );
	}

	/**
	 * Adding and removing FAQ rows.
	 *
	 * @return {void}
	 */
	function initRepeater() {
		var wrap = document.querySelector( '[data-srsz-repeater]' );
		var add = document.querySelector( '[data-srsz-repeater-add]' );

		if ( ! wrap || ! add ) {
			return;
		}

		wrap.addEventListener( 'click', function ( event ) {
			var remove = event.target.closest( '[data-srsz-repeater-remove]' );

			if ( ! remove ) {
				return;
			}

			if ( ! window.confirm( strings.removeRow || 'Remove?' ) ) {
				return;
			}

			var row = remove.closest( '[data-srsz-repeater-row]' );

			if ( row ) {
				row.parentNode.removeChild( row );
			}
		} );

		add.addEventListener( 'click', function () {
			var option = add.getAttribute( 'data-srsz-option' );
			var index = Date.now();
			var base = option + '[schema][faq_items][' + index + ']';

			var row = document.createElement( 'div' );

			row.className = 'srsz-admin__repeater-row';
			row.setAttribute( 'data-srsz-repeater-row', '' );

			var question = document.createElement( 'p' );

			question.className = 'srsz-admin__field';
			question.appendChild( label( strings.question || 'Question' ) );
			question.appendChild( textInput( base + '[q]' ) );

			var answer = document.createElement( 'p' );

			answer.className = 'srsz-admin__field';
			answer.appendChild( label( strings.answer || 'Answer' ) );
			answer.appendChild( textArea( base + '[a]' ) );

			var button = document.createElement( 'button' );

			button.type = 'button';
			button.className = 'button-link button-link-delete';
			button.setAttribute( 'data-srsz-repeater-remove', '' );
			button.textContent = strings.remove || 'Remove';

			row.appendChild( question );
			row.appendChild( answer );
			row.appendChild( button );
			wrap.appendChild( row );

			row.querySelector( 'input' ).focus();
		} );
	}

	/**
	 * Builds a label element.
	 *
	 * @param {string} text Label text.
	 * @return {HTMLElement} Label.
	 */
	function label( text ) {
		var node = document.createElement( 'label' );

		node.textContent = text;

		return node;
	}

	/**
	 * Builds a text input.
	 *
	 * @param {string} name Field name.
	 * @return {HTMLElement} Input.
	 */
	function textInput( name ) {
		var node = document.createElement( 'input' );

		node.type = 'text';
		node.className = 'large-text';
		node.name = name;

		return node;
	}

	/**
	 * Builds a textarea.
	 *
	 * @param {string} name Field name.
	 * @return {HTMLElement} Textarea.
	 */
	function textArea( name ) {
		var node = document.createElement( 'textarea' );

		node.className = 'large-text';
		node.rows = 3;
		node.name = name;

		return node;
	}

	/**
	 * Full-width and phone-width preview buttons.
	 *
	 * @param {HTMLElement} preview Preview container.
	 * @return {void}
	 */
	function initPreviewModes( preview ) {
		var buttons = document.querySelectorAll( '[data-srsz-preview-width]' );

		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				var width = button.getAttribute( 'data-srsz-preview-width' );
				var roots = preview ? preview.querySelectorAll( '[data-srsz-root]' ) : [];

				Array.prototype.forEach.call( buttons, function ( other ) {
					other.classList.toggle( 'is-active', other === button );
				} );

				Array.prototype.forEach.call( roots, function ( root ) {
					root.style.maxWidth = width;
				} );
			} );
		} );
	}

	/**
	 * Confirms the reset link.
	 *
	 * @return {void}
	 */
	function initReset() {
		var link = document.querySelector( '[data-srsz-reset]' );

		if ( ! link ) {
			return;
		}

		link.addEventListener( 'click', function ( event ) {
			if ( ! window.confirm( strings.confirmReset || 'Reset?' ) ) {
				event.preventDefault();
			}
		} );
	}
} )( window.jQuery );
