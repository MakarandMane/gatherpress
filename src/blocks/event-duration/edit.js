/**
 * WordPress dependencies
 */
import { useBlockProps } from '@wordpress/block-editor';
import { Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';

/**
 * Internal dependencies
 */
import { DISABLED_FIELD_OPACITY } from '../../helpers/event';
import { isInFSETemplate } from '../../helpers/editor';
import { resolveEventDateData, withOccurrence } from '../event-date/helpers';
import { formatDuration, getMinutes } from './helpers';

/**
 * Two hours, shown where the block has no event, such as in a template.
 *
 * @since TBD
 *
 * @type {number}
 */
const SAMPLE_MINUTES = 120;

/**
 * Edit component for the GatherPress Event Duration block.
 *
 * Shows how long the event lasts, from the same dates the Event Date block
 * shows, so it follows the date controls as they change.
 *
 * @since TBD
 *
 * @param {Object} props            Component props.
 * @param {Object} props.attributes Block attributes.
 * @param {Object} props.context    Block context.
 *
 * @return {JSX.Element} The block in the editor.
 */
export default function Edit( { attributes, context } ) {
	const postId = attributes?.postId ?? context?.postId ?? null;
	const hasExplicitOverride = !! attributes?.postId;
	const contextPostType = context?.postType;
	const contextQueryId = context?.queryId;
	const data = useSelect(
		( select ) =>
			resolveEventDateData( select, contextPostType, contextQueryId, postId, hasExplicitOverride ),
		[ postId, contextPostType, contextQueryId, hasExplicitOverride ],
	);
	const { dateTimeStart, dateTimeEnd, isLoading, isValidEvent } = withOccurrence(
		data,
		context?.[ 'gatherpress/occurrence' ],
		postId,
	);
	const blockProps = useBlockProps( {
		style: {
			opacity: isInFSETemplate() || isValidEvent ? 1 : DISABLED_FIELD_OPACITY,
		},
	} );

	if ( isLoading ) {
		return (
			<div { ...blockProps }>
				<Spinner />
			</div>
		);
	}

	const minutes = getMinutes( dateTimeStart, dateTimeEnd ) || SAMPLE_MINUTES;

	return <div { ...blockProps }>{ formatDuration( minutes ) }</div>;
}
