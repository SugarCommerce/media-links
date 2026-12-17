/**
 * Media → Add Media Links: adds a list of links to the library, one at a
 * time, and says what became of each.
 *
 * What it is told is `sugarcommerceAddMediaLinks` (Screens\AddLinks).
 *
 * @since 1.0.0
 */
( function ( wp, settings ) {
	'use strict';

	const { words } = settings;

	/**
	 * What to send, of what was pasted: an embed code, with the credits a
	 * site puts after it; a line that is a file's address, spaces in its name
	 * and all; an address, wherever it is in its line; and a line with none of
	 * them, whole, to be told why it won't do.
	 */
	const LINKS =
		/(<iframe\b[\s\S]*?<\/iframe>).*(?:\s*<p>.*)?|^[ \t]*https?:\/\/[^\s"<>]+(?:[ \t]+[^\s"<>:]+)*\.\w{3,4}[ \t]*$|https?:\/\/[^\s"'<>]+|^(?!.*(?:https?:\/\/|<iframe\b)).*\S.*$/gim;

	/**
	 * The links in what was pasted, each once.
	 *
	 * @param {string} text What was pasted.
	 * @return {string[]} Them, in order.
	 */
	const linksIn = ( text ) => [
		...new Set(
			[ ...text.matchAll( LINKS ) ].map( ( [ found, code ] ) =>
				( code || found.replace( /[,;]+$/, '' ) ).trim()
			)
		),
	];

	/**
	 * A part of the page, or of a row.
	 *
	 * @param {Element} within Where to look.
	 * @param {string}  name   Its `data-` name.
	 * @return {Element} It.
	 */
	const part = ( within, name ) => within.querySelector( `[data-${ name }]` );

	/**
	 * Put numbers in some words.
	 *
	 * @param {string} text   The words.
	 * @param {Object} values What goes in each {place}.
	 * @return {string} Them.
	 */
	const fill = ( text, values ) =>
		text.replace( /\{(\w+)\}/g, ( place, name ) => values[ name ] ?? place );

	/**
	 * A row for a link.
	 *
	 * @param {Element} form The page's form.
	 * @param {string}  link The link.
	 * @return {Element} It, in the list.
	 */
	const rowFor = ( form, link ) => {
		const row = part( form, 'media-links-row' ).content
			.cloneNode( true )
			.querySelector( 'li' );

		part( row, 'title' ).textContent = link;
		part( row, 'result' ).textContent = words.waiting;
		part( form, 'media-links-list' ).append( row );

		return row;
	};

	/**
	 * Show a link, or a file, as the library has it.
	 *
	 * @param {Element} row        Its row.
	 * @param {Object}  attachment The attachment, as the media window has one.
	 */
	const show = ( row, { type, title, image, icon, editLink } ) => {
		const name = wp.htmlEntities.decodeEntities( title );
		const holder = part( row, 'title' );

		if ( editLink ) {
			const link = document.createElement( 'a' );

			link.href = editLink;
			link.textContent = name;
			holder.replaceChildren( link );
		} else {
			holder.textContent = name;
		}

		// With no picture of its own, a file has one of its type.
		if ( image?.src && image.src !== icon ) {
			const picture = document.createElement( 'img' );

			picture.src = image.src;
			picture.alt = '';
			part( row, 'picture' ).replaceChildren( picture );
		} else {
			part( row, 'icon' ).className = `dashicons dashicons-format-${ type }`;
		}
	};

	/**
	 * Add one.
	 *
	 * @param {string}  link The link.
	 * @param {Element} row  Its row.
	 * @return {Promise<string>} `added`, `existing` or `refused`.
	 */
	const add = async ( link, row ) => {
		const result = part( row, 'result' );
		let became = 'refused';

		row.classList.add( 'is-adding' );
		result.textContent = words.adding;

		try {
			const { attachment, existing } = await wp.apiFetch( {
				path: settings.route,
				method: 'POST',
				data: { url: link },
			} );

			became = existing ? 'existing' : 'added';
			result.textContent = attachment.mediaLink
				? fill( words[ became ], { site: attachment.mediaLink.site } )
				: fill( existing ? words.copyThere : words.copied, {
						size: attachment.filesizeHumanReadable,
				  } );
			show( row, attachment );
		} catch ( error ) {
			result.textContent = error?.message || words.failed;
			part( row, 'icon' ).className = 'dashicons dashicons-warning';
		}

		row.classList.replace( 'is-adding', `is-${ became }` );

		return became;
	};

	/**
	 * Add them all, and leave those refused in the box.
	 *
	 * @param {Element} form The page's form.
	 */
	const addAll = async ( form ) => {
		const pasted = part( form, 'media-links-pasted' );
		const send = part( form, 'media-links-send' );
		const status = part( form, 'media-links-status' );
		const list = part( form, 'media-links-list' );
		const links = linksIn( pasted.value );

		if ( send.disabled ) {
			return;
		}

		if ( ! links.length ) {
			pasted.focus();

			return;
		}

		const stay = ( event ) => event.preventDefault();
		const became = { added: [], existing: [], refused: [] };

		window.addEventListener( 'beforeunload', stay );
		send.disabled = true;
		pasted.readOnly = true;
		list.replaceChildren();
		list.hidden = false;

		const rows = links.map( ( link ) => rowFor( form, link ) );

		for ( const [ index, link ] of links.entries() ) {
			status.textContent = fill( words.progress, {
				number: index + 1,
				total: links.length,
			} );

			// One at a time: each waits for another site, and the same
			// video twice has to find itself.
			// eslint-disable-next-line no-await-in-loop
			became[ await add( link, rows[ index ] ) ].push( link );
		}

		status.textContent = [
			[ became.added, words.allAdded ],
			[ became.existing, words.allExisting ],
			[ became.refused, words.allRefused ],
		]
			.filter( ( [ some ] ) => some.length )
			.map( ( [ some, text ] ) => fill( text, { number: some.length } ) )
			.join( ' ' );

		pasted.value = became.refused.join( '\n' );
		pasted.readOnly = false;
		send.disabled = false;
		window.removeEventListener( 'beforeunload', stay );
	};

	document
		.querySelector( '[data-media-links-form]' )
		?.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			addAll( event.currentTarget );
		} );
} )( window.wp, window.sugarcommerceAddMediaLinks );
