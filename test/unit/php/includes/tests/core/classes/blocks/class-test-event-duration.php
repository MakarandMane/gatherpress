<?php
/**
 * Class handles unit tests for GatherPress\Core\Blocks\Event_Duration.
 *
 * @package GatherPress\Core
 * @since TBD
 */

namespace GatherPress\Tests\Core\Blocks;

use GatherPress\Core\Blocks\Event_Duration;
use GatherPress\Core\Event;
use GatherPress\Tests\Base;

/**
 * Class Test_Event_Duration.
 *
 * @coversDefaultClass \GatherPress\Core\Blocks\Event_Duration
 */
class Test_Event_Duration extends Base {

	/**
	 * Creates an event with dates.
	 *
	 * @since TBD
	 *
	 * @param string               $start The start, in the event's time zone.
	 * @param string               $end   The end, in the event's time zone.
	 * @param array<string, mixed> $post  More post fields.
	 *
	 * @return int The event's post ID.
	 */
	private function create_event( string $start, string $end, array $post = array() ): int {
		$post_id = $this->mock->post( array_merge( array( 'post_type' => Event::POST_TYPE ), $post ) )->get()->ID;

		( new Event( $post_id ) )->save_datetimes(
			array(
				'datetime_start' => $start,
				'datetime_end'   => $end,
				'timezone'       => 'America/New_York',
			)
		);

		return $post_id;
	}

	/**
	 * The block shows the event's length, with an ISO 8601 duration.
	 *
	 * @since TBD
	 *
	 * @covers ::render
	 * @covers ::get_minutes
	 *
	 * @return void
	 */
	public function test_render(): void {
		$post_id = $this->create_event( '2099-05-11 15:00:00', '2099-05-11 17:30:00' );

		$this->go_to( get_permalink( $post_id ) );

		$output = do_blocks( '<!-- wp:gatherpress/event-duration /-->' );

		$this->assertStringContainsString( 'wp-block-gatherpress-event-duration', $output );
		$this->assertStringContainsString( '<time datetime="PT2H30M">2 hours and 30 minutes</time>', $output );
	}

	/**
	 * The block shows the length of the event it names, wherever it is.
	 *
	 * @since TBD
	 *
	 * @covers ::render
	 *
	 * @return void
	 */
	public function test_render_with_post_id(): void {
		$post_id = $this->create_event( '2099-05-11 00:00:00', '2099-05-11 23:59:59' );

		$this->assertStringContainsString(
			'<time datetime="P1D">1 day</time>',
			do_blocks( sprintf( '<!-- wp:gatherpress/event-duration {"postId":%d} /-->', $post_id ) ),
			'An all-day event rounds up to the whole day.'
		);
	}

	/**
	 * The block shows nothing for a post that isn't an event, or one the viewer can't open.
	 *
	 * @since TBD
	 *
	 * @covers ::render
	 * @covers ::get_minutes
	 *
	 * @return void
	 */
	public function test_render_nothing(): void {
		$post_id      = self::factory()->post->create();
		$draft_id     = $this->create_event( '2099-05-11 15:00:00', '2099-05-11 17:00:00', array( 'post_status' => 'draft' ) );
		$protected_id = $this->create_event( '2099-05-11 15:00:00', '2099-05-11 17:00:00', array( 'post_password' => 'secret' ) );
		$undated_id   = $this->mock->post( array( 'post_type' => Event::POST_TYPE ) )->get()->ID;

		$cases = array(
			'a post'                   => $post_id,
			'a draft'                  => $draft_id,
			'a password-protected one' => $protected_id,
			'an event without dates'   => $undated_id,
		);

		wp_set_current_user( 0 );

		foreach ( $cases as $label => $id ) {
			$this->assertSame(
				'',
				trim( do_blocks( sprintf( '<!-- wp:gatherpress/event-duration {"postId":%d} /-->', $id ) ) ),
				sprintf( 'Nothing for %s.', $label )
			);
		}
	}

	/**
	 * The minutes are 0 when the dates can't be read or the end isn't after the start.
	 *
	 * @since TBD
	 *
	 * @covers ::get_minutes
	 *
	 * @return void
	 */
	public function test_get_minutes(): void {
		$instance = Event_Duration::get_instance();
		$post_id  = $this->create_event( '2099-05-11 15:00:00', '2099-05-11 16:15:00' );

		$this->assertSame( 75, $instance->get_minutes( $post_id ) );
		$this->assertSame( 0, $instance->get_minutes( self::factory()->post->create() ), 'Not an event.' );

	}

	/**
	 * The minutes between two dates are 0 when a date can't be read or the end isn't after the start.
	 *
	 * @since TBD
	 *
	 * @covers ::minutes_between
	 *
	 * @return void
	 */
	public function test_minutes_between(): void {
		$this->assertSame( 90, Event_Duration::minutes_between( '2099-05-11 15:00:00', '2099-05-11 16:30:00' ) );
		$this->assertSame( 1440, Event_Duration::minutes_between( '2099-05-11 00:00:00', '2099-05-11 23:59:59' ) );
		$this->assertSame( 0, Event_Duration::minutes_between( 'not a date', '2099-05-11 16:30:00' ) );
		$this->assertSame( 0, Event_Duration::minutes_between( '2099-05-11 15:00:00', 'not a date' ) );
		$this->assertSame( 0, Event_Duration::minutes_between( '2099-05-11 16:30:00', '2099-05-11 15:00:00' ) );
	}

	/**
	 * The duration reads in days, hours and minutes, leaving out the parts that are zero.
	 *
	 * @since TBD
	 *
	 * @covers ::format
	 * @covers ::to_iso
	 * @covers ::split
	 *
	 * @return void
	 */
	public function test_format_and_to_iso(): void {
		$cases = array(
			1                 => array( '1 minute', 'PT1M' ),
			45                => array( '45 minutes', 'PT45M' ),
			60                => array( '1 hour', 'PT1H' ),
			150               => array( '2 hours and 30 minutes', 'PT2H30M' ),
			1440              => array( '1 day', 'P1D' ),
			2940              => array( '2 days and 1 hour', 'P2DT1H' ),
			1440 + 120 + 30   => array( '1 day, 2 hours, and 30 minutes', 'P1DT2H30M' ),
			1441              => array( '1 day and 1 minute', 'P1DT1M' ),
		);

		foreach ( $cases as $minutes => list( $text, $iso ) ) {
			$this->assertSame( $text, Event_Duration::format( $minutes ) );
			$this->assertSame( $iso, Event_Duration::to_iso( $minutes ) );
		}
	}
}
