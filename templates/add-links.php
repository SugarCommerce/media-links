<?php
/**
 * Media → Add Media Links: a box for a list of links, and a row for each once
 * it is sent.
 *
 * The script (assets/js/add-links.js) finds its parts by their `data-` names.
 *
 * @package     SugarCommerce\MediaLinks
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 *
 * @var string   $sites    What will do, in a sentence or two.
 * @var string[] $examples Links that would do, for the empty box.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Add Media Links', 'sugarcommerce' ); ?></h1>

	<div class="notice notice-error hide-if-js"><p><?php esc_html_e( 'This page needs JavaScript. Switch it on in your browser, then reload the page.', 'sugarcommerce' ); ?></p></div>

	<form class="media-links-add hide-if-no-js" data-media-links-form>
		<p>
			<label for="media-links-pasted"><?php esc_html_e( 'Paste links to videos or audio, one on each line.', 'sugarcommerce' ); ?></label>
			<span id="media-links-sites"><?php echo esc_html( $sites ); ?></span>
		</p>

		<textarea id="media-links-pasted" class="large-text code" rows="8" spellcheck="false" placeholder="<?php echo esc_attr( implode( "\n", $examples ) ); ?>" aria-describedby="media-links-sites" data-media-links-pasted></textarea>

		<p class="media-links-add__send">
			<button type="submit" class="button button-primary" data-media-links-send><?php esc_html_e( 'Add links', 'sugarcommerce' ); ?></button>
			<span role="status" data-media-links-status></span>
		</p>

		<ul class="media-links-add__list" data-media-links-list hidden></ul>

		<template data-media-links-row>
			<li class="media-links-add__row">
				<span class="media-links-add__picture" aria-hidden="true" data-picture><span class="dashicons dashicons-admin-links" data-icon></span></span>
				<span class="media-links-add__what">
					<strong class="media-links-add__title" data-title></strong>
					<span class="media-links-add__result" data-result></span>
				</span>
			</li>
		</template>
	</form>
</div>
