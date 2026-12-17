/**
 * Links in WordPress's media window, and on the screens it uploads from.
 *
 * Four things: the box under "Select Files" adds a link to the library and
 * puts it in the window as an upload is; a window for pictures has no box,
 * unless what opened it takes links as well and says so (TAKES_LINKS); a link
 * has its site's logo on it in the list; and a link's details show its player,
 * where a file's would be, until the window is closed.
 *
 * What it is told is `sugarcommerceMediaLinks` (Screens\MediaWindow).
 *
 * @since 1.0.0
 */
( function ( $, wp, settings ) {
	'use strict';

	const { media } = wp;

	/**
	 * The class a window has that takes pictures and links both, such as a
	 * gallery's: WordPress's `MediaUpload` gives it one as `modalClass`.
	 */
	const TAKES_LINKS = 'takes-media-links';

	/**
	 * A part of the box.
	 *
	 * @param {Element} box  The box.
	 * @param {string}  name `address`, `add`, `said` or `sites`.
	 * @return {?Element} It.
	 */
	const part = ( box, name ) =>
		box.querySelector( `[data-media-link-${ name }]` );

	/**
	 * What each of a window's states was made to take, before anybody
	 * narrowed its list to look for something.
	 *
	 * @type {WeakMap<Object, string|string[]|undefined>}
	 */
	const takes = new WeakMap();

	/**
	 * What a window takes, as a kind of link. The Media Library takes
	 * everything.
	 *
	 * @param {?Object} frame The window.
	 * @return {?string} `video` or `audio`; empty for either; null for a
	 *                   window that takes something a link can't be, as a
	 *                   block that puts pictures and videos behind its text
	 *                   does, and doesn't say that it takes links.
	 */
	const kindOf = ( frame ) => {
		const { Manage } = media.view.MediaFrame;
		const types =
			Manage && frame instanceof Manage
				? []
				: [].concat( takes.get( frame?.state() ) || [] );

		if ( ! types.length ) {
			return '';
		}

		const played = types.filter( ( one ) =>
			/^(video|audio)(\/|$)/.test( one )
		);

		if (
			! played.length ||
			( played.length < types.length &&
				! frame.el.classList.contains( TAKES_LINKS ) )
		) {
			return null;
		}

		const kinds = new Set( played.map( ( one ) => one.split( '/' )[ 0 ] ) );

		return 1 === kinds.size ? [ ...kinds ][ 0 ] : '';
	};

	/**
	 * Make a box a window's own: its sites, or no box.
	 *
	 * @param {?Element} box   The box.
	 * @param {Object}   frame The window.
	 */
	const fit = ( box, frame ) => {
		if ( ! box ) {
			return;
		}

		const kind = kindOf( frame );

		box.hidden = null === kind;
		box.dataset.kind = kind || '';
		part( box, 'sites' ).textContent = settings.sites[ kind || '' ];
	};

	/**
	 * Say something in a box, or nothing.
	 *
	 * @param {Element} box     The box.
	 * @param {string}  message What.
	 * @param {boolean} refused Whether it was refused.
	 */
	const say = ( box, message, refused = false ) => {
		const said = part( box, 'said' );

		said.textContent = message;
		said.hidden = '' === message;
		said.classList.toggle( 'is-refused', refused );
		// A refusal names the sites that will do.
		part( box, 'sites' ).hidden = refused;
	};

	/**
	 * Put a link in the window, as WordPress puts an upload: in the list,
	 * and chosen where the window chooses uploads.
	 *
	 * @param {Object} attachment The attachment, as the window has one.
	 */
	const show = ( attachment ) => {
		const model = media.model.Attachment.get( attachment.id );

		model.set( attachment );
		wp.Uploader.queue.add( model );
		wp.Uploader.queue.reset();
	};

	/**
	 * Put a link in Add Media's list of what was uploaded, which WordPress
	 * draws for any attachment it is asked about.
	 *
	 * @param {Object} attachment The attachment, as the window has one.
	 */
	const list = ( { id, image } ) => {
		const item = $( '<div class="media-item child-of-0"></div>' );

		$( '#media-items' ).append( item );
		item.load( 'async-upload.php', { attachment_id: id, fetch: 3 }, () => {
			// It draws a picture only for a file that is one.
			if ( image?.src ) {
				item.find( '.pinkynail' ).attr( 'src', image.src );
			}
		} );
	};

	/**
	 * Add what is in a box.
	 *
	 * @param {Element} box The box.
	 */
	const add = async ( box ) => {
		const address = part( box, 'address' );
		const button = part( box, 'add' );

		if ( button.disabled ) {
			return;
		}

		if ( '' === address.value.trim() ) {
			address.focus();

			return;
		}

		button.disabled = true;
		box.classList.add( 'is-adding' );
		say( box, '' );

		try {
			const { attachment, existing } = await wp.apiFetch( {
				path: settings.route,
				method: 'POST',
				data: { url: address.value.trim(), kind: box.dataset.kind || '' },
			} );
			const message = settings.words[ existing ? 'existing' : 'added' ].replace(
				'{title}',
				() => $( '<div>' ).html( attachment.title ).text()
			);

			address.value = '';
			say( box, message );

			if ( media?.model && wp.Uploader?.queue ) {
				wp.a11y.speak( message );
				show( attachment );
			} else {
				list( attachment );
			}
		} catch ( error ) {
			say( box, error?.message || settings.words.failed, true );
			address.focus();
		} finally {
			button.disabled = false;
			box.classList.remove( 'is-adding' );
		}
	};

	/**
	 * Put its site's logo on a link in a list, which is also what tells it
	 * from the copy of its picture beside it.
	 *
	 * @param {Element} preview The tile's picture, as WordPress drew it.
	 * @param {Object}  link    The attachment's `mediaLink`.
	 */
	const mark = ( preview, { platform, site } ) => {
		const logo = new Image();

		logo.src = settings.logos[ platform ];
		logo.alt = '';
		logo.title = site;
		logo.className = 'media-link-logo';
		logo.draggable = false;
		preview.append( logo );
	};

	/**
	 * A view's details, with a link's player in them where a file's would
	 * be, and its site where a file's name is.
	 *
	 * @param {string} html What WordPress draws.
	 * @param {Object} link The attachment's `mediaLink`.
	 * @return {string} What to draw.
	 */
	const withPlayer = ( html, link ) => {
		const holder = document.createElement( 'template' );

		holder.innerHTML = html;

		const { content } = holder;
		const preview = content.querySelector( '.wp-media-wrapper' );
		const name = content.querySelector( '.filename' );

		if ( preview ) {
			preview.className = 'media-link-player';
			preview.removeAttribute( 'style' );
			preview.innerHTML = link.player;
		}

		if ( name ) {
			const label = name.querySelector( 'strong' );

			name.textContent = link.site;

			if ( label ) {
				label.textContent = settings.words.site;
				name.prepend( label, ' ' );
			}
		}

		// What only a file has: `video/youtube` is nothing anybody need
		// read, it has no size, and there is nothing to download.
		content.querySelector( '.file-type' )?.remove();
		content.querySelector( '.file-size' )?.remove();

		const download = content.querySelector( '.actions a[download]' );

		download?.previousElementSibling?.remove();
		download?.remove();

		return holder.innerHTML;
	};

	$( document )
		.on( 'click', '[data-media-link-add]', ( event ) =>
			add( event.target.closest( '[data-media-link]' ) )
		)
		.on( 'keydown', '[data-media-link-address]', ( event ) => {
			if ( 'Enter' === event.key ) {
				// The uploader's own form is around it.
				event.preventDefault();
				add( event.target.closest( '[data-media-link]' ) );
			}
		} );

	// Add Media has an uploader, and no window.
	if ( ! media?.view?.UploaderInline ) {
		return;
	}

	const { initialize } = media.controller.Library.prototype;

	media.controller.Library.prototype.initialize = function ( ...args ) {
		initialize.apply( this, args );
		takes.set( this, this.get( 'library' )?.props?.get( 'type' ) );
	};

	const { close } = media.view.Modal.prototype;

	// WordPress hides a window it closes, and pauses only a player of its
	// own. One put back afresh has stopped, and waits to be seen to load.
	media.view.Modal.prototype.close = function ( ...args ) {
		const closed = close.apply( this, args );

		this.el
			.querySelectorAll( '.media-link-player iframe' )
			.forEach( ( frame ) => frame.replaceWith( frame.cloneNode() ) );

		return closed;
	};

	const { render, getAriaLabel } = media.view.Attachment.prototype;

	media.view.Attachment.prototype.render = function ( ...args ) {
		const drawn = render.apply( this, args );
		const link = this.model.get( 'mediaLink' );
		const preview = this.el.querySelector( '.attachment-preview' );

		if ( preview && settings.logos[ link?.platform ] ) {
			mark( preview, link );
		}

		return drawn;
	};

	// What a tile is called to somebody who cannot see the logo.
	media.view.Attachment.prototype.getAriaLabel = function ( ...args ) {
		return [
			getAriaLabel.apply( this, args ),
			this.model.get( 'mediaLink' )?.site,
		]
			.filter( Boolean )
			.join( ', ' );
	};

	const { ready } = media.view.UploaderInline.prototype;

	media.view.UploaderInline.prototype.ready = function ( ...args ) {
		fit( this.el.querySelector( '[data-media-link]' ), this.controller );

		return ready.apply( this, args );
	};

	[
		media.view.Attachment.Details,
		media.view.Attachment.Details.TwoColumn,
	]
		.filter( Boolean )
		.forEach( ( view ) => {
			const { template } = view.prototype;

			view.prototype.template = function ( data ) {
				const html = template.call( this, data );

				return data?.mediaLink
					? withPlayer( html, data.mediaLink )
					: html;
			};
		} );
} )( window.jQuery, window.wp, window.sugarcommerceMediaLinks );
