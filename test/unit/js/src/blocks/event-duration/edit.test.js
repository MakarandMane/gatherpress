/**
 * External dependencies
 */
import { beforeEach, describe, expect, it, jest } from '@jest/globals';
import { render, screen } from '@testing-library/react';
import '@testing-library/jest-dom';

/**
 * WordPress dependencies
 */
import { useSelect } from '@wordpress/data';
import { useBlockProps } from '@wordpress/block-editor';

/**
 * Internal dependencies
 */
import Edit from '@src/blocks/event-duration/edit';
import { resolveEventDateData } from '@src/blocks/event-date/helpers';
import { isInFSETemplate } from '@src/helpers/editor';

jest.mock( '@wordpress/data', () => ( { useSelect: jest.fn() } ) );
jest.mock( '@wordpress/block-editor', () => ( { useBlockProps: jest.fn( ( props ) => props ) } ) );
jest.mock( '@wordpress/components', () => ( { Spinner: () => <div>spinner</div> } ) );
jest.mock( '@src/helpers/editor', () => ( { isInFSETemplate: jest.fn( () => false ) } ) );
jest.mock( '@src/helpers/event', () => ( { DISABLED_FIELD_OPACITY: 0.3 } ) );
// The real `withOccurrence()` is covered by the Event Date tests. This one keeps its rule: the row's occurrence wins.
jest.mock( '@src/blocks/event-date/helpers', () => ( {
	resolveEventDateData: jest.fn( () => ( {} ) ),
	withOccurrence: ( data, occurrence, postId ) =>
		occurrence?.post_id === postId
			? { ...data, dateTimeStart: occurrence.start, dateTimeEnd: occurrence.end }
			: data,
} ) );

/**
 * The dates `useSelect()` gives the block.
 *
 * @since TBD
 *
 * @param {Object} data The event's date data.
 *
 * @return {void}
 */
const setData = ( data ) => {
	useSelect.mockImplementation( ( callback ) => {
		callback( 'select' );

		return { isLoading: false, isValidEvent: true, ...data };
	} );
};

describe( 'Event Duration edit', () => {
	beforeEach( () => {
		isInFSETemplate.mockReturnValue( false );
	} );

	it( "shows how long the event lasts, from the block's event", () => {
		setData( { dateTimeStart: '2026-08-01 18:00:00', dateTimeEnd: '2026-08-01 20:30:00' } );
		render( <Edit attributes={ {} } context={ { postId: 7, postType: 'gatherpress_event', queryId: 2 } } /> );

		expect( screen.getByText( '2 hours and 30 minutes' ) ).toBeInTheDocument();
		expect( resolveEventDateData ).toHaveBeenCalledWith( 'select', 'gatherpress_event', 2, 7, false );
		expect( useBlockProps ).toHaveBeenLastCalledWith( { style: { opacity: 1 } } );
	} );

	it( "uses the block's own event over the context's", () => {
		setData( { dateTimeStart: '2026-08-01 18:00:00', dateTimeEnd: '2026-08-01 19:00:00' } );
		render( <Edit attributes={ { postId: 9 } } context={ { postId: 7 } } /> );

		expect( screen.getByText( '1 hour' ) ).toBeInTheDocument();
		expect( resolveEventDateData ).toHaveBeenLastCalledWith( 'select', undefined, undefined, 9, true );
	} );

	it( "shows the length of the row's occurrence", () => {
		setData( { dateTimeStart: '2026-08-01 18:00:00', dateTimeEnd: '2026-08-01 19:00:00' } );
		render(
			<Edit
				attributes={ {} }
				context={ {
					postId: 7,
					'gatherpress/occurrence': {
						post_id: 7,
						start: '2026-08-08T18:00:00+00:00',
						end: '2026-08-08T21:00:00+00:00',
					},
				} }
			/>,
		);

		expect( screen.getByText( '3 hours' ) ).toBeInTheDocument();
	} );

	it( 'shows a sample duration, dimmed, without an event', () => {
		setData( { isValidEvent: false } );
		render( <Edit /> );

		expect( screen.getByText( '2 hours' ) ).toBeInTheDocument();
		expect( resolveEventDateData ).toHaveBeenLastCalledWith( 'select', undefined, undefined, null, false );
		expect( useBlockProps ).toHaveBeenLastCalledWith( { style: { opacity: 0.3 } } );
	} );

	it( 'is not dimmed in a template', () => {
		isInFSETemplate.mockReturnValue( true );
		setData( { isValidEvent: false } );
		render( <Edit attributes={ {} } context={ {} } /> );

		expect( useBlockProps ).toHaveBeenLastCalledWith( { style: { opacity: 1 } } );
	} );

	it( 'shows a spinner while the event loads', () => {
		setData( { isLoading: true } );
		render( <Edit attributes={ {} } context={ { postId: 7 } } /> );

		expect( screen.getByText( 'spinner' ) ).toBeInTheDocument();
	} );
} );
