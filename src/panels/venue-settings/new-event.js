/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useSelect } from '@wordpress/data';
import { Button } from '@wordpress/components';
import { PluginPostPublishPanel } from '@wordpress/editor';
import { registerPlugin } from '@wordpress/plugins';
import { addQueryArgs } from '@wordpress/url';

/**
 * Internal dependencies
 */
import { usePostTypeLabel } from '../../helpers/editor';

/**
 * The link that opens a new event at the venue being edited.
 *
 * Empty until the venue is published, as it has no term to choose before,
 * and when no event post type takes this venue post type or the user can't
 * create events. The server chooses the venue from `gatherpress_venue_id`
 * (`Venue\New_Event::set_venue_of_new_event()`).
 *
 * @since TBD
 *
 * @return {{url: string, eventPostType: string}} The link, and the event post type it opens.
 */
export function useNewEventUrl() {
	return useSelect( ( select ) => {
		const editor = select( 'core/editor' );
		const map =
			editor.getEditorSettings()?.gatherpress?.config?.venuePostTypes ??
			{};
		const venuePostType = editor.getCurrentPostType();
		const eventPostType =
			Object.keys( map ).find(
				( type ) => map[ type ] === venuePostType,
			) ?? '';
		const canCreate =
			'' !== eventPostType &&
			select( 'core' ).canUser( 'create', {
				kind: 'postType',
				name: eventPostType,
			} );

		if (
			! canCreate ||
			'publish' !== editor.getCurrentPostAttribute( 'status' )
		) {
			return { url: '', eventPostType };
		}

		return {
			url: addQueryArgs( 'post-new.php', {
				post_type: eventPostType,
				gatherpress_venue_id: editor.getCurrentPostId(),
			} ),
			eventPostType,
		};
	}, [] );
}

/**
 * Offers to create an event at the venue once it is published.
 *
 * @since TBD
 *
 * @return {JSX.Element|null} The post-publish panel, or nothing.
 */
export default function NewEventPanel() {
	const { url, eventPostType } = useNewEventUrl();
	const label = usePostTypeLabel(
		'singular_name',
		eventPostType || null,
		__( 'Event', 'gatherpress' ),
	);

	if ( '' === url ) {
		return null;
	}

	/* translators: %s: Singular post type label, e.g. "Event". */
	const action = sprintf( __( 'Create %s', 'gatherpress' ), label );

	return (
		<PluginPostPublishPanel title={ action } initialOpen>
			<p>
				{ sprintf(
					/* translators: %s: Singular post type label, e.g. "Event". */
					__(
						'Start a new %s with this venue already chosen.',
						'gatherpress',
					),
					label,
				) }
			</p>
			<Button variant="secondary" href={ url }>
				{ action }
			</Button>
		</PluginPostPublishPanel>
	);
}

registerPlugin( 'gatherpress-venue-new-event', {
	render: NewEventPanel,
} );
