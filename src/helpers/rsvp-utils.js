/**
 * Maps a list of users to an object keyed by username, for token suggestions.
 *
 * @since TBD
 *
 * @param {Object[]|undefined} userList The users, each with a `username`.
 *
 * @return {Object} The users, keyed by their username.
 */
export function mapUsersToSuggestions( userList ) {
	return Object.fromEntries( ( userList ?? [] ).map( ( user ) => [ user.username, user ] ) );
}

/**
 * Gets the attendees that are no longer in the token list.
 *
 * @since TBD
 *
 * @param {Object[]} currentAttendees The attendees on the list, each with a `userId`.
 * @param {Object[]} tokens           The tokens left in the field, each with an `id`.
 *
 * @return {Object[]} The attendees that were removed.
 */
export function getRemovedAttendees( currentAttendees, tokens ) {
	return currentAttendees.filter(
		( attendee ) => ! tokens.some( ( item ) => item.id === attendee.userId ),
	);
}

/**
 * Gets the users that were typed into the token list.
 *
 * The tokens already on the list are objects; a new one is the username
 * picked from the suggestions. A name that isn't a suggestion is left out,
 * and so is one that only matches a property every object has, such as
 * `constructor`.
 *
 * @since TBD
 *
 * @param {Array<string|Object>} tokens          The tokens in the field.
 * @param {Object}               userSuggestions The users, keyed by username, from `mapUsersToSuggestions()`.
 *
 * @return {Object[]} The users that were added.
 */
export function getAddedUsers( tokens, userSuggestions ) {
	return tokens
		.filter( ( token ) => 'string' === typeof token && Object.hasOwn( userSuggestions, token ) )
		.map( ( token ) => userSuggestions[ token ] );
}
