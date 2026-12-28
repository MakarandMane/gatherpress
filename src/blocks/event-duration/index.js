/**
 * WordPress dependencies
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Internal dependencies
 */
import edit from './edit';
import metadata from './block.json';

/**
 * Register the GatherPress Event Duration block.
 *
 * @since TBD
 *
 * @return {void}
 */
registerBlockType( metadata, {
	edit,
	save: () => null,
} );
