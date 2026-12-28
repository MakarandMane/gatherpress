/**
 * External dependencies
 */
import { afterEach, describe, expect, it, jest } from '@jest/globals';

/**
 * Internal dependencies
 */
import { getVisibleElements, isElementVisible } from '@src/helpers/dom-utils';

/**
 * Creates a button, with the offset parent jsdom never computes.
 *
 * @since TBD
 *
 * @param {Object}           options              Options.
 * @param {HTMLElement|null} options.offsetParent What `offsetParent` gives, null as for `display: none`.
 * @param {Object}           options.style        Inline styles.
 *
 * @return {HTMLButtonElement} The button.
 */
const createButton = ( { offsetParent = document.body, style = {} } = {} ) => {
	const button = document.createElement( 'button' );

	Object.assign( button.style, style );
	Object.defineProperty( button, 'offsetParent', { get: () => offsetParent } );
	document.body.append( button );

	return button;
};

describe( 'isElementVisible', () => {
	afterEach( () => {
		document.body.innerHTML = '';
		jest.restoreAllMocks();
	} );

	it( 'is true for an element that is shown', () => {
		expect( isElementVisible( createButton() ) ).toBe( true );
	} );

	it.each( [
		[ 'with display: none, which has no offset parent', { offsetParent: null } ],
		[ 'with visibility: hidden', { style: { visibility: 'hidden' } } ],
		[ 'that is fully transparent', { style: { opacity: '0' } } ],
	] )( 'is false for an element %s', ( label, options ) => {
		expect( isElementVisible( createButton( options ) ) ).toBe( false );
	} );

	it( 'reads the computed style once', () => {
		const spy = jest.spyOn( window, 'getComputedStyle' );

		isElementVisible( createButton() );

		expect( spy ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'getVisibleElements', () => {
	afterEach( () => {
		document.body.innerHTML = '';
	} );

	it( 'keeps the visible elements of an array, in their order', () => {
		const first = createButton();
		const hidden = createButton( { style: { visibility: 'hidden' } } );
		const last = createButton();

		expect( getVisibleElements( [ first, hidden, last ] ) ).toEqual( [ first, last ] );
	} );

	it( 'takes a NodeList', () => {
		const shown = createButton();

		createButton( { offsetParent: null } );

		expect( getVisibleElements( document.querySelectorAll( 'button' ) ) ).toEqual( [ shown ] );
	} );

	it( 'gives an empty array for no elements', () => {
		expect( getVisibleElements( [] ) ).toEqual( [] );
	} );
} );
