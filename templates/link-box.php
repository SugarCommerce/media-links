<?php
/**
 * The box a link is pasted in, under "Select Files" in the media window and
 * on the Media Library and Add Media screens.
 *
 * No form element: the uploader it is under is in one already. The script
 * (assets/js/media-window.js) finds its parts by their `data-` names.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 *
 * @var string $sites What will do, in a sentence or two.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="media-link-box" data-media-link>
	<p class="media-link-box__or"><?php echo esc_html_x( 'or', 'between uploading a file and adding a link', 'sugarcommerce' ); ?></p>
	<div class="media-link-box__row">
		<input type="text" class="media-link-box__address" inputmode="url" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Paste a link', 'sugarcommerce' ); ?>" aria-label="<?php esc_attr_e( 'Link to a video or audio', 'sugarcommerce' ); ?>" data-media-link-address>
		<button type="button" class="button media-link-box__add" data-media-link-add><?php esc_html_e( 'Add link', 'sugarcommerce' ); ?></button>
	</div>
	<p class="media-link-box__said" data-media-link-said role="alert" hidden></p>
	<p class="media-link-box__sites" data-media-link-sites><?php echo esc_html( $sites ); ?></p>
</div>
