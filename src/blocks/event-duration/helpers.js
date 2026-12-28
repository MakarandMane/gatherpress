/**
 * External dependencies
 */
import moment from 'moment';

/**
 * WordPress dependencies
 */
import { __, _n, sprintf } from '@wordpress/i18n';

/**
 * How long an event lasts, to the nearest minute.
 *
 * Mirrors `Blocks\Event_Duration::get_minutes()`: an all-day event ends a
 * second before midnight, which rounds up to the whole day.
 *
 * @since TBD
 *
 * @param {string|undefined} start The event's start.
 * @param {string|undefined} end   The event's end.
 *
 * @return {number} The minutes, or 0 without both dates or an end after the start.
 */
export function getMinutes( start, end ) {
	if ( ! start || ! end ) {
		return 0;
	}

	const seconds = moment( end, moment.ISO_8601 ).diff( moment( start, moment.ISO_8601 ), 'seconds' );

	return Math.max( 0, Math.round( seconds / 60 ) ) || 0;
}

/**
 * Joins the parts of a duration the way WordPress's `wp_sprintf_l()` does.
 *
 * A duration has at most three parts: days, hours and minutes.
 *
 * @since TBD
 *
 * @param {string[]} parts The parts, such as "1 day" and "2 hours".
 *
 * @return {string} The list.
 */
function joinParts( parts ) {
	if ( 3 === parts.length ) {
		/* translators: 1: Days, 2: Hours, 3: Minutes, such as "1 day", "2 hours" and "30 minutes". */
		return sprintf( __( '%1$s, %2$s, and %3$s', 'gatherpress' ), ...parts );
	}

	if ( 2 === parts.length ) {
		/* translators: 1: The first part of a duration, 2: The second part, such as "1 day" and "2 hours". */
		return sprintf( __( '%1$s and %2$s', 'gatherpress' ), ...parts );
	}

	return parts.join( '' );
}

/**
 * The duration as people read it, such as "1 day, 2 hours, and 30 minutes".
 *
 * Mirrors `Blocks\Event_Duration::format()`.
 *
 * @since TBD
 *
 * @param {number} minutes The duration in minutes.
 *
 * @return {string} The duration.
 */
export function formatDuration( minutes ) {
	const days = Math.floor( minutes / 1440 );
	const hours = Math.floor( ( minutes % 1440 ) / 60 );
	const rest = minutes % 60;
	const parts = [];

	if ( 0 < days ) {
		/* translators: %s: Number of days. */
		parts.push( sprintf( _n( '%s day', '%s days', days, 'gatherpress' ), days ) );
	}

	if ( 0 < hours ) {
		/* translators: %s: Number of hours. */
		parts.push( sprintf( _n( '%s hour', '%s hours', hours, 'gatherpress' ), hours ) );
	}

	if ( 0 < rest ) {
		/* translators: %s: Number of minutes. */
		parts.push( sprintf( _n( '%s minute', '%s minutes', rest, 'gatherpress' ), rest ) );
	}

	return joinParts( parts );
}
