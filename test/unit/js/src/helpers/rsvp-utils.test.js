/**
 * External dependencies
 */
import { describe, expect, it } from '@jest/globals';

/**
 * Internal dependencies
 */
import { getAddedUsers, getRemovedAttendees, mapUsersToSuggestions } from '@src/helpers/rsvp-utils';

const ada = { id: 1, username: 'ada' };
const grace = { id: 2, username: 'grace' };

describe( 'mapUsersToSuggestions', () => {
	it( 'keys the users by their username', () => {
		expect( mapUsersToSuggestions( [ ada, grace ] ) ).toEqual( { ada, grace } );
	} );

	it.each( [ [ 'an empty list', [] ], [ 'no list yet', undefined ] ] )( 'gives an empty object for %s', ( label, list ) => {
		expect( mapUsersToSuggestions( list ) ).toEqual( {} );
	} );
} );

describe( 'getRemovedAttendees', () => {
	const attendees = [
		{ userId: 1, name: 'Ada' },
		{ userId: 2, name: 'Grace' },
	];

	it( 'gives the attendees whose token is gone', () => {
		expect( getRemovedAttendees( attendees, [ { id: 1, value: 'Ada' } ] ) ).toEqual( [ attendees[ 1 ] ] );
	} );

	it( 'gives none when every token is there', () => {
		expect( getRemovedAttendees( attendees, [ { id: 2 }, { id: 1 } ] ) ).toEqual( [] );
	} );
} );

describe( 'getAddedUsers', () => {
	const suggestions = { ada, grace };

	it( 'gives the users of the new tokens', () => {
		expect( getAddedUsers( [ { id: 1, value: 'Ada' }, 'grace' ], suggestions ) ).toEqual( [ grace ] );
	} );

	it( 'leaves out a name that is no suggestion', () => {
		expect( getAddedUsers( [ 'linus' ], suggestions ) ).toEqual( [] );
	} );

	it( 'leaves out a name that only matches a property of every object', () => {
		expect( getAddedUsers( [ 'constructor', 'toString' ], suggestions ) ).toEqual( [] );
	} );
} );
