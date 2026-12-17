# Media Links

Keep links to videos and audio on other sites in the WordPress media library,
beside the files.

## What it does

A video that lives on YouTube has no place in WordPress's media library, so
every plugin that wants one grows a "paste a URL" box of its own, with its own
idea of a title and a picture. This makes a link an ordinary attachment: it is
added in the media window under "Select Files", and after that it is listed,
searched, filtered, captioned and chosen as a file is. Whatever opens a media
window can use one, with nothing more to build.

## Features

* Video from YouTube, Vimeo, TikTok, Loom and TED; audio from SoundCloud, Spotify, Bandcamp, Mixcloud, Apple Music, Apple Podcasts and Deezer
* Paste a file's address, such as an `.mp3`, `.wav`, `.ogg` or `.mp4`, and the file is copied in as an upload
* Paste a link, or a site's whole embed code, in any media window, the Media Library or Add Media
* Paste a whole list in Media → Add Media Links, and see what became of each
* Name it and give it a picture as its site has them, kept on your own site
* Play it in the window, in its details and on its edit screen
* See whose it is by the site's logo on it, and narrow the library to links, or find them under Audio and Video
* Choose it in a Video or Audio block, which becomes WordPress's own Embed block, or in the classic editor
* Add, find and read links from code, one or many at a time
* Say why a link was refused, and what to paste instead, with a Help tab on both screens
* Bundle it in several plugins: the newest copy on a site runs

## Installation

```bash
composer require sugarcommerce/media-links
```

## Quick start

Switch it on as your plugin loads:

```php
use SugarCommerce\MediaLinks\MediaLinks;

MediaLinks::register();
```

Every media window that takes video or audio now has the box; one that takes
pictures too needs the class `takes-media-links` (`MediaUpload`'s `modalClass`).
Then play whatever was chosen, file or link:

```php
use SugarCommerce\MediaLinks\Links;

$link = Links::get( $attachment_id ); // Null for a file.

echo null === $link
	? wp_video_shortcode( [ 'src' => wp_get_attachment_url( $attachment_id ) ] )
	: $link->player(); // The iframe, escaped and sandboxed.
```

To show links and leave adding them to another plugin, call
`MediaLinks::read_only()` instead; `MediaLinks::running()` says if one adds them.

## From code

```php
$id = Links::add( 'https://youtu.be/dQw4w9WgXcQ' );         // Its attachment, or a WP_Error that says why
$id = Links::add( $url, [ 'kind' => Links::VIDEO ] );       // Refuses audio
$id = Links::add( $url, [ 'title' => 'Demo', 'now' => false ] ); // Its site asked later: for an import

Links::find( $url );                  // Its attachment, however the link is written, or 0
Links::find_many( $urls );            // The same for a list, in one query
Links::is( $id );                     // A link, rather than a file
Links::check( $url );                 // The player it would make, adding nothing
```

A file's address makes an ordinary upload instead, of any audio or video type
the site takes:

```php
use SugarCommerce\MediaLinks\Files;

Files::address( $pasted );                        // The address, or '' for anything but an audio or video file's
$id = Files::add( 'https://example.com/a.mp3' );  // Its attachment, or a WP_Error that says why
Files::find( $address );                          // The copy already here, or 0
```

A link is an attachment whose type is its kind and its site, such as
`video/youtube` or `audio/apple-music` (`Links::types()` has them all), so
`wp_get_attachment_url()`, `get_the_title()`, `wp_get_attachment_caption()`,
`get_post_thumbnail_id()` and `/wp/v2/media` all answer for it. In a media
window's JavaScript, one has `attachment.mediaLink`:
`{ site, platform, url, player }`.

## Hooks

| Hook | What it is for |
| --- | --- |
| `sugarcommerce_media_links_platforms` | The sites a link may be added from |
| `sugarcommerce_media_links_attachment` | The attachment, as it is made |
| `sugarcommerce_media_links_details` | The title and pictures its site gave |
| `sugarcommerce_media_links_copy_picture` | Whether its picture is copied to the library |
| `sugarcommerce_media_links_copy_files` | Whether files are copied from their address |
| `sugarcommerce_media_links_max_bytes` | The most one may be: the site's upload limit |
| `sugarcommerce_media_links_script_data` | The media window's words |
| `sugarcommerce_media_links_page_data` | The words of Media → Add Media Links |
| `sugarcommerce_media_links_added` | Action: a link is in the library |
| `sugarcommerce_media_links_copied` | Action: a file is copied into the library |
| `sugarcommerce_media_links_loaded` | Action: a copy of the package is running |

## What it does not do

* **No posts.** X, Instagram and Facebook embed a post, not a player. Paste
  its address into a page, where WordPress shows those it can.
* **No short links**, such as `vm.tiktok.com`. They say where they go only
  when asked; the refusal says to open it and copy the address.
* **No titles from Bandcamp or Deezer.** Neither can be asked; theirs is
  typed, as a file's is.
* **No links to files.** An `.mp3` on somebody else's server goes when they
  move it, so it is copied here as it is added, or refused if it isn't there.
* **No downloads from the sites.** A video on YouTube stays on YouTube; only
  its picture is copied.
* **No Cover or Media & Text backgrounds.** Those blocks play files, and refuse
  a link.

## Layout

* `src/MediaLinks.php`: switches the package on. `src/Links.php`: the links.
  `src/Files.php`: files, from their address.
* `src/Services/`: asking a site about a link, copying its picture, and finding
  what is here already.
* `src/Screens/`, `src/Content/`, `src/Rest/`: the media window, the page for
  a list and the edit screen, the editors, and the route they ask.
* `src/Models/`, `src/Support/`: what a link is, reading what was pasted, and
  why it was refused.

## Security

* Adding one takes `upload_files`, as a file does
* Nothing pasted reaches a page: [sugarcommerce/embeds](https://github.com/SugarCommerce/embeds)
  checks the link against a closed list of sites and writes the address again
* Only the sites' own oEmbed addresses are asked anything: WordPress's, and three written here
* A file is fetched by [sugarcommerce/network](https://github.com/SugarCommerce/network)'s
  `Download`: public addresses only, each redirect checked, cut off at the upload
  limit; and kept only if its bytes are audio or video
* A picture is fetched with WordPress's safe request, up to 10 MB, and kept only if it is one

## Requirements

* PHP 8.3 or later
* WordPress 7.2 or later

## License

GPL-2.0-or-later
