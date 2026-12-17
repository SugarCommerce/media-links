/**
 * A link chosen in a block that plays files.
 *
 * The Video and Audio blocks write a `<video>` or `<audio>` element, which
 * plays nothing from YouTube. One given a link becomes WordPress's Embed
 * block; Cover and Media & Text, which have no place for a player, put it
 * back and say why.
 *
 * What it is told is `sugarcommerceMediaLinksBlocks` (Content\BlockEditor).
 *
 * @since 1.0.0
 */
( function ( wp, settings ) {
	'use strict';

	const { createBlock } = wp.blocks;
	const { createHigherOrderComponent } = wp.compose;
	const { useDispatch } = wp.data;
	const { createElement, useEffect } = wp.element;

	/** The attribute each block keeps its file's address in. */
	const ADDRESS = {
		'core/video': 'src',
		'core/audio': 'src',
		'core/cover': 'url',
		'core/media-text': 'mediaUrl',
	};

	/** What the blocks that can't play a link forget of one. */
	const FORGET = {
		'core/cover': { url: undefined, id: undefined },
		'core/media-text': {
			mediaUrl: undefined,
			mediaId: undefined,
			mediaLink: undefined,
			mediaType: undefined,
		},
	};

	/**
	 * Whether an address is to one of the sites.
	 *
	 * @param {*} address The address.
	 * @return {boolean} Whether it is.
	 */
	const isLink = ( address ) => {
		try {
			return settings.hosts.includes(
				new URL( address ).hostname.replace( /^www\./, '' )
			);
		} catch {
			return false;
		}
	};

	/**
	 * Watches one block's address. Draws nothing.
	 *
	 * @param {Object} props The block's.
	 * @return {null} Nothing.
	 */
	const Watch = ( { name, clientId, attributes, setAttributes } ) => {
		const { replaceBlock } = useDispatch( 'core/block-editor' );
		const { createErrorNotice } = useDispatch( 'core/notices' );
		const address = attributes[ ADDRESS[ name ] ];

		useEffect( () => {
			if ( ! isLink( address ) ) {
				return;
			}

			if ( FORGET[ name ] ) {
				setAttributes( FORGET[ name ] );
				createErrorNotice( settings.refused, { type: 'snackbar' } );

				return;
			}

			const { caption, align, anchor, className } = attributes;

			replaceBlock(
				clientId,
				createBlock( 'core/embed', {
					url: address,
					caption,
					align,
					anchor,
					className,
				} )
			);
			// eslint-disable-next-line react-hooks/exhaustive-deps -- Asked when the address changes, and only then.
		}, [ address ] );

		return null;
	};

	wp.hooks.addFilter(
		'editor.BlockEdit',
		'sugarcommerce/media-links',
		createHigherOrderComponent(
			( BlockEdit ) => ( props ) =>
				ADDRESS[ props.name ]
					? createElement(
							wp.element.Fragment,
							null,
							createElement( Watch, props ),
							createElement( BlockEdit, props )
					  )
					: createElement( BlockEdit, props ),
			'withMediaLinks'
		)
	);
} )( window.wp, window.sugarcommerceMediaLinksBlocks );
