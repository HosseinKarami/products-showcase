/**
 * Search control for products and collections in the Elementor editor
 *
 * @package ProductsShowcase
 */

( function ( $, wp ) {
	'use strict';

	const __ = wp.i18n.__;
	const sprintf = wp.i18n.sprintf;

	/**
	 * Create an element. Text is always set as text, never as HTML.
	 *
	 * @param {string} tag       Tag name.
	 * @param {string} className Class name.
	 * @param {string} text      Text content.
	 * @return {HTMLElement} The element.
	 */
	function create( tag, className, text ) {
		const element = document.createElement( tag );
		element.className = className;
		if ( text ) {
			element.textContent = text;
		}
		return element;
	}

	/**
	 * Create a row with the item's image and title
	 *
	 * @param {string} tag       Tag name.
	 * @param {string} className Class name.
	 * @param {Object} item      Product or collection.
	 * @return {HTMLElement} The row.
	 */
	function createRow( tag, className, item ) {
		const row = create( tag, className );
		if ( item.image ) {
			const image = create( 'img', 'prodshow-picker__image' );
			image.src = item.image;
			image.alt = '';
			row.append( image );
		}
		row.append( create( 'span', 'prodshow-picker__title', item.title ) );
		return row;
	}

	/**
	 * Create an icon button
	 *
	 * @param {string}   icon    Elementor icon name.
	 * @param {string}   label   Accessible label.
	 * @param {Function} onClick Click handler.
	 * @return {HTMLElement} The button.
	 */
	function createButton( icon, label, onClick ) {
		const button = create( 'button', 'prodshow-picker__button' );
		button.type = 'button';
		button.title = label;
		button.setAttribute( 'aria-label', label );
		button.append( create( 'i', icon ) );
		button.addEventListener( 'click', onClick );
		return button;
	}

	$( window ).on( 'elementor:init', function () {
		const Picker = window.elementor.modules.controls.BaseData.extend( {
			onReady() {
				this.search = this.el.querySelector( '.prodshow-picker__search' );
				this.results = this.el.querySelector( '.prodshow-picker__results' );
				this.search.addEventListener( 'input', () => {
					clearTimeout( this.searchTimer );
					this.searchTimer = setTimeout( () => this.runSearch(), 300 );
				} );
			},

			onBeforeDestroy() {
				clearTimeout( this.searchTimer );
				this.request = null;
			},

			isSingle() {
				return 'collections' === this.model.get( 'source' );
			},

			getItems() {
				const value = this.getControlValue();
				return Array.isArray( value ) ? value : [];
			},

			// Elementor calls this for the first render, and after undo and redo.
			applySavedValue() {
				const items = this.getItems();
				const list = this.el.querySelector( '.prodshow-picker__selected' );

				list.replaceChildren(
					...items.map( ( item, index ) => {
						const row = createRow( 'li', 'prodshow-picker__item', item );

						if ( items.length > 1 ) {
							const up = createButton(
								'eicon-chevron-up',
								/* translators: %s: Product title */
								sprintf( __( 'Move %s up', 'products-showcase' ), item.title ),
								() => this.move( index, index - 1 )
							);
							const down = createButton(
								'eicon-chevron-down',
								/* translators: %s: Product title */
								sprintf( __( 'Move %s down', 'products-showcase' ), item.title ),
								() => this.move( index, index + 1 )
							);
							up.disabled = 0 === index;
							down.disabled = items.length - 1 === index;
							row.append( up, down );
						}

						row.append(
							createButton(
								'eicon-trash-o',
								/* translators: %s: Product or collection title */
								sprintf( __( 'Remove %s', 'products-showcase' ), item.title ),
								() => this.save( items.filter( ( other ) => other !== item ) )
							)
						);

						return row;
					} )
				);
			},

			// Always a new array: Elementor compares it with the old value.
			save( items ) {
				this.setValue( items );
				this.applySavedValue();
			},

			move( from, to ) {
				const items = [ ...this.getItems() ];
				items.splice( to, 0, items.splice( from, 1 )[ 0 ] );
				this.save( items );
			},

			select( found ) {
				const item = { id: found.id, title: found.title, image: found.image || '' };
				const items = this.getItems();

				if ( this.isSingle() ) {
					this.save( [ item ] );
				} else if ( ! items.some( ( other ) => other.id === item.id ) ) {
					this.save( [ ...items, item ] );
				}

				this.search.value = '';
				this.results.replaceChildren();
				this.search.focus();
			},

			showMessage( text ) {
				this.results.replaceChildren( create( 'p', 'prodshow-picker__message', text ) );
			},

			runSearch() {
				const term = this.search.value.trim();

				if ( term.length < 2 ) {
					this.request = null;
					this.results.replaceChildren();
					return;
				}

				this.showMessage( __( 'Searching...', 'products-showcase' ) );

				const source = this.model.get( 'source' );
				const request = wp.apiFetch( {
					path: '/prodshow-shopify/v1/search-' + source + '?query=' + encodeURIComponent( term ),
				} );
				this.request = request;

				request.then(
					( response ) => {
						// A newer search has started, or the panel was closed.
						if ( this.request !== request ) {
							return;
						}

						const found = response[ source ] || [];

						if ( response.error ) {
							this.showMessage( response.message );
						} else if ( ! found.length ) {
							this.showMessage( __( 'Nothing found. Try a different search term.', 'products-showcase' ) );
						} else {
							this.results.replaceChildren(
								...found.map( ( item ) => {
									const row = createRow( 'button', 'prodshow-picker__result', item );
									row.type = 'button';
									row.addEventListener( 'click', () => this.select( item ) );
									return row;
								} )
							);
						}
					},
					() => {
						if ( this.request === request ) {
							this.showMessage( __( 'The search did not work. Please try again.', 'products-showcase' ) );
						}
					}
				);
			},
		} );

		window.elementor.addControlView( 'prodshow-picker', Picker );
	} );
} )( window.jQuery, window.wp );
