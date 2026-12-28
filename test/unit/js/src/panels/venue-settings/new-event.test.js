/**
 * External dependencies
 */
import { beforeEach, describe, expect, it, jest } from '@jest/globals';
import { render, screen } from '@testing-library/react';
import '@testing-library/jest-dom';

/**
 * WordPress dependencies
 */
import { registerPlugin } from '@wordpress/plugins';

/**
 * Internal dependencies
 */
import NewEventPanel from '@src/panels/venue-settings/new-event';

/**
 * The venue being edited, and what the user may do.
 *
 * @since TBD
 * @type {Object}
 */
const mockState = {};

jest.mock( '@wordpress/plugins', () => ( { registerPlugin: jest.fn() } ) );
jest.mock( '@wordpress/data', () => {
	const stores = {
		'core/editor': () => ( {
			getEditorSettings: () => mockState.settings,
			getCurrentPostType: () => mockState.postType,
			getCurrentPostAttribute: ( key ) => mockState[ key ],
			getCurrentPostId: () => 12,
		} ),
		core: () => ( {
			canUser: ( action, { name } ) => mockState.canCreate && 'create' === action && 'gatherpress_event' === name,
		} ),
	};

	return { useSelect: ( callback ) => callback( ( store ) => stores[ store ]() ) };
} );
jest.mock( '@wordpress/editor', () => ( {
	PluginPostPublishPanel: ( { title, children } ) => <section aria-label={ title }>{ children }</section>,
} ) );
jest.mock( '@wordpress/components', () => ( {
	Button: ( { href, children } ) => <a href={ href }>{ children }</a>,
} ) );
jest.mock( '@src/helpers/editor', () => ( {
	usePostTypeLabel: ( key, postType, fallback ) => ( 'gatherpress_event' === postType ? 'Meetup' : fallback ),
} ) );

describe( 'NewEventPanel', () => {
	beforeEach( () => {
		mockState.settings = {
			gatherpress: { config: { venuePostTypes: { gatherpress_event: 'gatherpress_venue' } } },
		};
		mockState.postType = 'gatherpress_venue';
		mockState.status = 'publish';
		mockState.canCreate = true;
	} );

	it( 'is registered as a plugin', () => {
		expect( registerPlugin ).toHaveBeenCalledWith( 'gatherpress-venue-new-event', { render: NewEventPanel } );
	} );

	it( 'links a published venue to a new event with the venue chosen', () => {
		render( <NewEventPanel /> );

		expect( screen.getByRole( 'region', { name: 'Create Meetup' } ) ).toBeInTheDocument();
		expect( screen.getByText( 'Start a new Meetup with this venue already chosen.' ) ).toBeInTheDocument();
		expect( screen.getByRole( 'link', { name: 'Create Meetup' } ) ).toHaveAttribute(
			'href',
			'post-new.php?post_type=gatherpress_event&gatherpress_venue_id=12',
		);
	} );

	it.each( [
		[ 'the venue is not published yet', { status: 'draft' } ],
		[ 'the user cannot create events', { canCreate: false } ],
		[ 'no event post type takes this venue post type', { postType: 'my_location' } ],
		[ 'the editor settings have no venue post types', { settings: {} } ],
		[ 'the editor settings are missing', { settings: undefined } ],
	] )( 'shows nothing when %s', ( label, state ) => {
		Object.assign( mockState, state );

		const { container } = render( <NewEventPanel /> );

		expect( container ).toBeEmptyDOMElement();
	} );
} );
