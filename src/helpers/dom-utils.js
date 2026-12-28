/**
 * Checks if a DOM element is visible.
 *
 * An element is hidden when it or an ancestor has `display: none` (it then
 * has no offset parent), when it has `visibility: hidden`, or when it is
 * fully transparent.
 *
 * @since TBD
 *
 * @param {HTMLElement} element The element to check.
 *
 * @return {boolean} True if the element is visible, false otherwise.
 */
export function isElementVisible( element ) {
	const style = window.getComputedStyle( element );

	return null !== element.offsetParent && 'hidden' !== style.visibility && '0' !== style.opacity;
}

/**
 * Filters a list of elements to the visible ones.
 *
 * @since TBD
 *
 * @param {HTMLElement[]|NodeList} elements The elements to filter, such as an array or a NodeList.
 *
 * @return {HTMLElement[]} The visible elements, in their order.
 */
export function getVisibleElements( elements ) {
	return Array.from( elements ).filter( isElementVisible );
}
