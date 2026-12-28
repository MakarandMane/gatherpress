<?php
/**
 * Class handles unit tests for GatherPress\Core\Venue\New_Event.
 *
 * @package GatherPress\Core
 * @since TBD
 */

namespace GatherPress\Tests\Core\Venue;

use GatherPress\Core\Event;
use GatherPress\Core\Venue;
use GatherPress\Core\Venue\New_Event;
use GatherPress\Tests\Base;

/**
 * Class Test_New_Event.
 *
 * @coversDefaultClass \GatherPress\Core\Venue\New_Event
 */
class Test_New_Event extends Base {

	/**
	 * Coverage for __construct and setup_hooks.
	 *
	 * @since TBD
	 *
	 * @covers ::__construct
	 * @covers ::setup_hooks
	 *
	 * @return void
	 */
	public function test_setup_hooks(): void {
		$instance = New_Event::get_instance();
		$hooks    = array(
			array(
				'type'     => 'filter',
				'name'     => 'post_row_actions',
				'priority' => 10,
				'callback' => array( $instance, 'add_row_action' ),
			),
			array(
				'type'     => 'filter',
				'name'     => 'page_row_actions',
				'priority' => 10,
				'callback' => array( $instance, 'add_row_action' ),
			),
			array(
				'type'     => 'action',
				'name'     => 'wp_insert_post',
				'priority' => 10,
				'callback' => array( $instance, 'set_venue_of_new_event' ),
			),
		);

		$this->assert_hooks( $hooks, $instance );
	}

	/**
	 * Creates a published venue.
	 *
	 * @since TBD
	 *
	 * @param string $status The venue's post status.
	 *
	 * @return int The venue's post ID.
	 */
	private function create_venue( string $status = 'publish' ): int {
		return self::factory()->post->create(
			array(
				'post_type'   => Venue::POST_TYPE,
				'post_status' => $status,
				'post_title'  => 'Town Hall',
				'post_name'   => 'town-hall',
			)
		);
	}

	/**
	 * The event post types that take the venue post type.
	 *
	 * @since TBD
	 *
	 * @covers ::get_event_post_types
	 *
	 * @return void
	 */
	public function test_get_event_post_types(): void {
		$instance = New_Event::get_instance();

		$this->assertContains( Event::POST_TYPE, $instance->get_event_post_types( Venue::POST_TYPE ) );
		$this->assertSame( array(), $instance->get_event_post_types( 'post' ) );
	}

	/**
	 * A published venue links to a new event, for a user who can create events.
	 *
	 * @since TBD
	 *
	 * @covers ::get_url
	 *
	 * @return void
	 */
	public function test_get_url(): void {
		$instance = New_Event::get_instance();
		$venue_id = $this->create_venue();
		$draft_id = self::factory()->post->create(
			array(
				'post_type'   => Venue::POST_TYPE,
				'post_status' => 'draft',
			)
		);
		$post_id  = self::factory()->post->create();

		$this->assertSame( '', $instance->get_url( $venue_id ), 'Nothing for a user who cannot create events.' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertSame(
			admin_url( 'post-new.php?post_type=gatherpress_event&gatherpress_venue_id=' . $venue_id ),
			$instance->get_url( $venue_id )
		);
		$this->assertSame( '', $instance->get_url( $draft_id ), 'Nothing for a draft venue.' );
		$this->assertSame( '', $instance->get_url( $post_id ), 'Nothing for a post no event takes.' );
		$this->assertSame( '', $instance->get_url( 0 ), 'Nothing for no post.' );
	}

	/**
	 * A venue in the list gets a "Create Event" action, and other posts don't.
	 *
	 * @since TBD
	 *
	 * @covers ::add_row_action
	 *
	 * @return void
	 */
	public function test_add_row_action(): void {
		$instance = New_Event::get_instance();
		$venue_id = $this->create_venue();
		$actions  = array( 'edit' => 'Edit' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$with = $instance->add_row_action( $actions, get_post( $venue_id ) );

		$this->assertSame( 'Edit', $with['edit'] );
		$this->assertStringContainsString( 'gatherpress_venue_id=' . $venue_id, $with['gatherpress_create_event'] );
		$this->assertStringContainsString( '>Create Event</a>', $with['gatherpress_create_event'] );
		$this->assertStringContainsString(
			'aria-label="Create Event at &#8220;Town Hall&#8221;"',
			$with['gatherpress_create_event']
		);

		$this->assertSame(
			$actions,
			$instance->add_row_action( $actions, get_post( self::factory()->post->create() ) ),
			'A post that is no venue gets no action.'
		);
		$this->assertSame(
			$actions,
			$instance->add_row_action( $actions, get_post( $this->create_venue( 'draft' ) ) ),
			'A draft venue gets no action.'
		);
	}

	/**
	 * A new event opened from the link has the venue chosen.
	 *
	 * @since TBD
	 *
	 * @covers ::set_venue_of_new_event
	 *
	 * @return void
	 */
	public function test_new_event_gets_the_venue(): void {
		$venue_id = $this->create_venue();
		$term     = ( new Venue( $venue_id ) )->get_term();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->set_url_params( array( New_Event::QUERY_ARG => (string) $venue_id ) );

		$event = get_default_post_to_edit( Event::POST_TYPE, true );

		$this->assertSame(
			array( $term->term_id ),
			wp_get_object_terms( $event->ID, Venue::TAXONOMY, array( 'fields' => 'ids' ) )
		);
	}

	/**
	 * The venue is left out when the link doesn't name a usable venue, or the post isn't a new event.
	 *
	 * @since TBD
	 *
	 * @covers ::set_venue_of_new_event
	 *
	 * @return void
	 */
	public function test_new_event_without_a_usable_venue(): void {
		$instance = New_Event::get_instance();
		$draft_id = $this->create_venue( 'draft' );
		$post_id  = self::factory()->post->create();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$cases = array(
			'no venue'           => array( '', Event::POST_TYPE ),
			'a draft venue'      => array( (string) $draft_id, Event::POST_TYPE ),
			'a post no venue'    => array( (string) $post_id, Event::POST_TYPE ),
			'a post, not events' => array( (string) $this->create_venue(), 'post' ),
		);

		foreach ( $cases as $label => list( $venue_id, $post_type ) ) {
			$this->set_url_params( array( New_Event::QUERY_ARG => $venue_id ) );

			$post = get_default_post_to_edit( $post_type, true );

			$this->assertSame(
				array(),
				wp_get_object_terms( $post->ID, Venue::TAXONOMY, array( 'fields' => 'ids' ) ),
				sprintf( 'No venue for %s.', $label )
			);
		}

		// A published venue whose term is gone has nothing to choose.
		$termless_id = $this->create_venue();

		wp_delete_term( ( new Venue( $termless_id ) )->get_term()->term_id, Venue::TAXONOMY );
		$this->set_url_params( array( New_Event::QUERY_ARG => (string) $termless_id ) );
		$this->assertSame(
			array(),
			wp_get_object_terms(
				get_default_post_to_edit( Event::POST_TYPE, true )->ID,
				Venue::TAXONOMY,
				array( 'fields' => 'ids' )
			)
		);

		// A saved event, or one this user can't edit, keeps its terms.
		$venue_id = $this->create_venue();
		$this->set_url_params( array( New_Event::QUERY_ARG => (string) $venue_id ) );

		$event = get_post( self::factory()->post->create( array( 'post_type' => Event::POST_TYPE ) ) );

		$instance->set_venue_of_new_event( $event->ID, $event, true );
		$this->assertSame( array(), wp_get_object_terms( $event->ID, Venue::TAXONOMY, array( 'fields' => 'ids' ) ) );

		$draft = get_default_post_to_edit( Event::POST_TYPE, true );

		wp_delete_object_term_relationships( $draft->ID, Venue::TAXONOMY );
		wp_set_current_user( 0 );

		$instance->set_venue_of_new_event( $draft->ID, $draft, false );
		$this->assertSame( array(), wp_get_object_terms( $draft->ID, Venue::TAXONOMY, array( 'fields' => 'ids' ) ) );
	}
}
