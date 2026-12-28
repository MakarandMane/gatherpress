<?php
/**
 * Starts a new event at a venue.
 *
 * @package GatherPress\Core\Venue
 * @since TBD
 */

namespace GatherPress\Core\Venue;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit; // @codeCoverageIgnore

use GatherPress\Core\Traits\Singleton;
use GatherPress\Core\Utility;
use GatherPress\Core\Venue;
use WP_Post;

/**
 * Class New_Event.
 *
 * Gives a published venue a "Create Event" action in the venues list and a
 * link after it is published. Both open a new event with the venue already
 * chosen, so an organizer adding a venue for an event goes straight on to it.
 *
 * @since TBD
 */
final class New_Event {

	/**
	 * Enforces a single instance of this class.
	 */
	use Singleton;

	/**
	 * The query arg that carries the venue's post ID to the new event screen.
	 *
	 * @since TBD
	 *
	 * @var string
	 */
	const QUERY_ARG = 'gatherpress_venue_id';

	/**
	 * Class constructor.
	 *
	 * @since TBD
	 */
	protected function __construct() {
		$this->setup_hooks();
	}

	/**
	 * Set up hooks.
	 *
	 * @since TBD
	 *
	 * @return void
	 */
	protected function setup_hooks(): void {
		add_filter( 'post_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_filter( 'page_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_action( 'wp_insert_post', array( $this, 'set_venue_of_new_event' ), 10, 3 );
	}

	/**
	 * The event post types that take venues of a venue post type.
	 *
	 * @since TBD
	 *
	 * @param string $venue_post_type The venue post type.
	 *
	 * @return string[] The event post types.
	 */
	public function get_event_post_types( string $venue_post_type ): array {
		return array_keys( Setup::get_instance()->get_venue_post_type_map(), $venue_post_type, true );
	}

	/**
	 * The link that opens a new event at a venue.
	 *
	 * Empty when the venue can't take events yet: it isn't published, so it
	 * has no term to choose, or no event post type takes it, or the current
	 * user can't create events of that post type.
	 *
	 * @since TBD
	 *
	 * @param int $venue_id The venue's post ID.
	 *
	 * @return string The URL, or an empty string.
	 */
	public function get_url( int $venue_id ): string {
		$venue           = get_post( $venue_id );
		$event_post_type = $venue instanceof WP_Post
			? current( $this->get_event_post_types( $venue->post_type ) )
			: false;

		if (
			! $venue instanceof WP_Post
			|| 'publish' !== $venue->post_status
			|| ! is_string( $event_post_type )
			|| ! current_user_can( get_post_type_object( $event_post_type )->cap->create_posts ?? 'do_not_allow' )
		) {
			return '';
		}

		return add_query_arg(
			array(
				'post_type'     => $event_post_type,
				self::QUERY_ARG => $venue->ID,
			),
			admin_url( 'post-new.php' )
		);
	}

	/**
	 * Adds a "Create Event" action to a venue in the venues list.
	 *
	 * @since TBD
	 *
	 * @param array<string, string> $actions The row actions.
	 * @param WP_Post               $post    The post in the row.
	 *
	 * @return array<string, string> The row actions.
	 */
	public function add_row_action( array $actions, WP_Post $post ): array {
		$url = post_type_supports( $post->post_type, Venue::SUPPORT ) ? $this->get_url( $post->ID ) : '';

		if ( '' !== $url ) {
			$event_post_type = (string) current( $this->get_event_post_types( $post->post_type ) );

			$actions['gatherpress_create_event'] = sprintf(
				'<a href="%1$s" aria-label="%2$s">%3$s</a>',
				esc_url( $url ),
				esc_attr(
					sprintf(
						/* translators: 1: Singular post type label (e.g. "Event"), 2: Venue title. */
						__( 'Create %1$s at &#8220;%2$s&#8221;', 'gatherpress' ),
						Utility::post_type_label( 'singular_name', $event_post_type ),
						get_the_title( $post )
					)
				),
				esc_html(
					sprintf(
						/* translators: %s: Singular post type label (e.g. "Event"). */
						__( 'Create %s', 'gatherpress' ),
						Utility::post_type_label( 'singular_name', $event_post_type )
					)
				)
			);
		}

		return $actions;
	}

	/**
	 * Chooses the venue for a new event opened from its link.
	 *
	 * Runs when the new event screen creates its draft. The venue has to be a
	 * published venue of a post type the event takes, and the user has to be
	 * allowed to edit the new event.
	 *
	 * @since TBD
	 *
	 * @param int     $post_id The ID of the post being saved.
	 * @param WP_Post $post    The post being saved.
	 * @param bool    $update  Whether the post existed before.
	 *
	 * @return void
	 */
	public function set_venue_of_new_event( int $post_id, WP_Post $post, bool $update ): void {
		$venue_id = (int) Utility::get_http_input( INPUT_GET, self::QUERY_ARG, 'absint' );

		if (
			$update
			|| 'auto-draft' !== $post->post_status
			|| 1 > $venue_id
			|| ! current_user_can( 'edit_post', $post_id )
			|| ! in_array( $post->post_type, $this->get_event_post_types( (string) get_post_type( $venue_id ) ), true )
			|| 'publish' !== get_post_status( $venue_id )
		) {
			return;
		}

		$term = ( new Venue( $venue_id ) )->get_term();

		if ( null !== $term ) {
			wp_set_object_terms( $post_id, array( $term->term_id ), $term->taxonomy );
		}
	}
}
