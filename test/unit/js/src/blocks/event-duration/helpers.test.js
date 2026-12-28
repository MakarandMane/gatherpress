/**
 * External dependencies
 */
import { describe, expect, it } from '@jest/globals';

/**
 * Internal dependencies
 */
import { formatDuration, getMinutes } from '@src/blocks/event-duration/helpers';

describe( 'getMinutes', () => {
	it.each( [
		[ 'two hours', '2026-08-01 18:00:00', '2026-08-01 20:00:00', 120 ],
		[ 'an all-day event, to the whole day', '2026-08-01 00:00:00', '2026-08-01 23:59:59', 1440 ],
		[ 'dates with offsets', '2026-08-01T18:00:00+02:00', '2026-08-01T18:30:00+00:00', 150 ],
		[ 'an end before the start', '2026-08-01 20:00:00', '2026-08-01 18:00:00', 0 ],
		[ 'no start', undefined, '2026-08-01 20:00:00', 0 ],
		[ 'no end', '2026-08-01 18:00:00', '', 0 ],
		[ 'a date that is no date', 'soon', '2026-08-01 20:00:00', 0 ],
	] )( 'gives the minutes of %s', ( label, start, end, expected ) => {
		expect( getMinutes( start, end ) ).toBe( expected );
	} );
} );

describe( 'formatDuration', () => {
	it.each( [
		[ 1, '1 minute' ],
		[ 45, '45 minutes' ],
		[ 60, '1 hour' ],
		[ 120, '2 hours' ],
		[ 150, '2 hours and 30 minutes' ],
		[ 1440, '1 day' ],
		[ 2880 + 60, '2 days and 1 hour' ],
		[ 1440 + 120 + 30, '1 day, 2 hours, and 30 minutes' ],
		[ 1441, '1 day and 1 minute' ],
		[ 0, '' ],
	] )( 'reads %i minutes as "%s"', ( minutes, expected ) => {
		expect( formatDuration( minutes ) ).toBe( expected );
	} );
} );
