<?php
/**
 * Render Event Duration block.
 *
 * @package GatherPress
 * @subpackage Core
 * @since TBD
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit; // @codeCoverageIgnore

use GatherPress\Core\Blocks\Event_Duration;

// The block class escapes the markup it builds.
echo Event_Duration::get_instance()->render( $block ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
