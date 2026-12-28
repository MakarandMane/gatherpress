<?php
/**
 * The Event Duration block.
 *
 * @package GatherPress\Core
 * @since TBD
 */

namespace GatherPress\Core\Blocks;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit; // @codeCoverageIgnore

use GatherPress\Core\Event;
use GatherPress\Core\Traits\Singleton;
use WP_Block;

/**
 * Class Event_Duration.
 *
 * Shows how long an event lasts, from its start to its end, such as "2 hours"
 * or "1 day and 3 hours". For a repeating event that is the length of the
 * occurrence the block shows.
 *
 * @since TBD
 */
final class Event_Duration {

	/**
	 * Enforces a single instance of this class.
	 */
	use Singleton;

	/**
	 * The block's name.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	const BLOCK_NAME = 'gatherpress/event-duration';

	/**
	 * Renders the block.
	 *
	 * Nothing for a post that isn't an event the viewer can open, or an event
	 * without an end after its start.
	 *
	 * @since TBD
	 *
	 * @param WP_Block $block The block instance.
	 *
	 * @return string The block markup.
	 */
	public function render( WP_Block $block ): string {
		$post_id = Setup::get_instance()->get_post_id( $block->parsed_block );
		$minutes = $this->get_minutes( $post_id );

		if (
			1 > $minutes
			|| ! Event::is_viewable( $post_id )
			|| post_password_required( $post_id )
		) {
			return '';
		}

		return sprintf(
			'<div %1$s><time datetime="%2$s">%3$s</time></div>',
			get_block_wrapper_attributes(),
			esc_attr( self::to_iso( $minutes ) ),
			esc_html( self::format( $minutes ) )
		);
	}

	/**
	 * How long an event lasts, to the nearest minute.
	 *
	 * @since TBD
	 *
	 * @param int $post_id The event's post ID.
	 *
	 * @return int The minutes, or 0 for a post that isn't an event or has no end after its start.
	 */
	public function get_minutes( int $post_id ): int {
		if ( ! post_type_supports( (string) get_post_type( $post_id ), Event::SUPPORT ) ) {
			return 0;
		}

		$datetime = ( new Event( $post_id ) )->get_datetime();

		return self::minutes_between(
			(string) $datetime['datetime_start_gmt'],
			(string) $datetime['datetime_end_gmt']
		);
	}

	/**
	 * The minutes from one date to another, to the nearest minute.
	 *
	 * @since TBD
	 *
	 * @param string $start The start, as `strtotime()` reads it.
	 * @param string $end   The end, as `strtotime()` reads it.
	 *
	 * @return int The minutes, or 0 when a date can't be read or the end isn't after the start.
	 */
	public static function minutes_between( string $start, string $end ): int {
		$start_time = strtotime( $start );
		$end_time   = strtotime( $end );

		if ( false === $start_time || false === $end_time ) {
			return 0;
		}

		// An all-day event ends a second before midnight, which rounds up to the whole day.
		return max( 0, (int) round( ( $end_time - $start_time ) / MINUTE_IN_SECONDS ) );
	}

	/**
	 * The duration as people read it, such as "1 day, 2 hours and 30 minutes".
	 *
	 * @since TBD
	 *
	 * @param int $minutes The duration in minutes.
	 *
	 * @return string The duration.
	 */
	public static function format( int $minutes ): string {
		$parts = array();
		$units = self::split( $minutes );

		if ( 0 < $units['days'] ) {
			$parts[] = sprintf(
				/* translators: %s: Number of days. */
				_n( '%s day', '%s days', $units['days'], 'gatherpress' ),
				number_format_i18n( $units['days'] )
			);
		}

		if ( 0 < $units['hours'] ) {
			$parts[] = sprintf(
				/* translators: %s: Number of hours. */
				_n( '%s hour', '%s hours', $units['hours'], 'gatherpress' ),
				number_format_i18n( $units['hours'] )
			);
		}

		if ( 0 < $units['minutes'] ) {
			$parts[] = sprintf(
				/* translators: %s: Number of minutes. */
				_n( '%s minute', '%s minutes', $units['minutes'], 'gatherpress' ),
				number_format_i18n( $units['minutes'] )
			);
		}

		return wp_sprintf( '%l', $parts );
	}

	/**
	 * The duration as an ISO 8601 duration, for the `datetime` attribute, such as `P1DT2H30M`.
	 *
	 * @since TBD
	 *
	 * @param int $minutes The duration in minutes.
	 *
	 * @return string The duration.
	 */
	public static function to_iso( int $minutes ): string {
		$units = self::split( $minutes );
		$date  = 0 < $units['days'] ? $units['days'] . 'D' : '';
		$time  = ( 0 < $units['hours'] ? $units['hours'] . 'H' : '' )
			. ( 0 < $units['minutes'] ? $units['minutes'] . 'M' : '' );

		return 'P' . $date . ( '' === $time ? '' : 'T' . $time );
	}

	/**
	 * Splits minutes into days, hours and minutes.
	 *
	 * @since TBD
	 *
	 * @param int $minutes The duration in minutes.
	 *
	 * @return array{days: int, hours: int, minutes: int} The parts.
	 */
	private static function split( int $minutes ): array {
		return array(
			'days'    => intdiv( $minutes, 1440 ),
			'hours'   => intdiv( $minutes % 1440, 60 ),
			'minutes' => $minutes % 60,
		);
	}
}
