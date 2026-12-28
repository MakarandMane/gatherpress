/**
 * External dependencies
 */
import { expect, it, jest } from '@jest/globals';

/**
 * WordPress dependencies
 */
import { registerBlockType } from '@wordpress/blocks';

jest.mock( '@wordpress/blocks', () => ( { registerBlockType: jest.fn() } ) );
jest.mock( '@src/blocks/event-duration/edit', () => () => null );

it( 'leaves the duration to the page, so a saved post never shows an old one', () => {
	require( '@src/blocks/event-duration' );

	const [ [ { name }, { save } ] ] = registerBlockType.mock.calls;

	expect( name ).toBe( 'gatherpress/event-duration' );
	expect( save() ).toBeNull();
} );
