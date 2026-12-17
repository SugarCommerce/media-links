<?php
/**
 * Links where WordPress shows its media: the window, the edit screen, the
 * editors and the REST API.
 *
 * @package SugarCommerce\MediaLinks
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Tests\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use SugarCommerce\MediaLinks\Content\ClassicEditor;
use SugarCommerce\MediaLinks\Files;
use SugarCommerce\MediaLinks\Links;
use SugarCommerce\MediaLinks\MediaLinks;
use SugarCommerce\MediaLinks\Rest\LinksController;
use SugarCommerce\MediaLinks\Screens\AddLinks;
use SugarCommerce\MediaLinks\Screens\EditScreen;
use SugarCommerce\MediaLinks\Screens\Help;
use SugarCommerce\MediaLinks\Screens\MediaWindow;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class ScreensTest
 */
final class ScreensTest extends TestCase {

	/**
	 * Become somebody.
	 *
	 * @param string $role Who.
	 *
	 * @return int
	 */
	private function become( string $role ): int {
		$user = self::factory()->user->create( [ 'role' => $role ] );

		wp_set_current_user( $user );

		return $user;
	}

	/**
	 * Ask the route to add a link.
	 *
	 * @param array<string, string> $values What is sent.
	 *
	 * @return WP_REST_Response
	 */
	private function ask( array $values ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/' . LinksController::REST_NAMESPACE . LinksController::ROUTE );

		$request->set_body_params( $values );

		return rest_do_request( $request );
	}

	/**
	 * What a callback prints.
	 *
	 * @param callable $prints The callback.
	 *
	 * @return string
	 */
	private static function printed( callable $prints ): string {
		ob_start();
		$prints();

		return (string) ob_get_clean();
	}

	public function test_the_route_adds_a_link_for_the_window(): void {
		$this->become( 'author' );
		$this->youtube_knows();

		$made = $this->ask( [ 'url' => self::YOUTUBE ] );
		$data = $made->get_data();

		$this->assertSame( 201, $made->get_status() );
		$this->assertFalse( $data['existing'] );
		$this->assertSame( 'video', $data['attachment']['type'] );
		$this->assertSame( 'Never Gonna Give You Up', $data['attachment']['title'] );
		$this->assertSame( 'Never Gonna Give You Up', $data['attachment']['filename'] );
		$this->assertSame( self::YOUTUBE, $data['attachment']['url'] );
		$this->assertStringContainsString( '.jpg', $data['attachment']['image']['src'] );
		$this->assertSame( [ 'site', 'platform', 'url', 'player' ], array_keys( $data['attachment']['mediaLink'] ) );
		$this->assertSame( 'YouTube', $data['attachment']['mediaLink']['site'] );
		$this->assertStringContainsString( 'youtube-nocookie.com/embed/dQw4w9WgXcQ', $data['attachment']['mediaLink']['player'] );
		$this->assertStringContainsString( 'Never Gonna Give You Up', $data['attachment']['mediaLink']['player'] );

		$this->assertSame( 'never-gonna-give-you-up', get_post( $data['attachment']['id'] )->post_name );

		$again = $this->ask( [ 'url' => 'https://youtu.be/dQw4w9WgXcQ' ] );

		$this->assertSame( 200, $again->get_status() );
		$this->assertTrue( $again->get_data()['existing'] );
		$this->assertSame( $data['attachment']['id'], $again->get_data()['attachment']['id'] );
	}

	public function test_the_route_says_why_it_refuses(): void {
		$this->become( 'author' );

		$refused = $this->ask(
			[
				'url'  => self::SPOTIFY,
				'kind' => 'video',
			]
		);

		$this->assertSame( 422, $refused->get_status() );
		$this->assertSame( 'That link is to audio. For a video, use YouTube, Vimeo, TikTok, Loom or TED.', $refused->get_data()['message'] );
		$this->assertSame( 400, $this->ask( [
			'url' => self::SPOTIFY,
			'kind' => 'image',
		] )->get_status() );
	}

	/**
	 * Its place is after WordPress's own two, and it is for whoever may
	 * upload.
	 */
	public function test_a_page_for_a_list_is_in_the_media_menu(): void {
		global $submenu;

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$own     = [
			[ 'Library', 'upload_files', 'upload.php' ],
			[ 'Add Media File', 'upload_files', 'media-new.php' ],
			[ 'Folders', 'upload_files', 'edit-tags.php?taxonomy=folder' ],
		];
		$before  = $submenu;
		$submenu = [ 'upload.php' => $own ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The menu, as WordPress makes it.

		$this->become( 'contributor' );
		AddLinks::add_page();
		$this->assertSame( $own, $submenu['upload.php'] );

		$this->become( 'author' );
		AddLinks::add_page();
		$this->assertSame(
			[ 'upload.php', 'media-new.php', AddLinks::SLUG, 'edit-tags.php?taxonomy=folder' ],
			array_column( array_values( $submenu['upload.php'] ), 2 )
		);

		$submenu = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back.

		$page = self::printed( [ AddLinks::class, 'print_page' ] );

		$this->assertStringContainsString( '<h1>Add Media Links</h1>', $page );
		$this->assertStringContainsString( self::ANY_SITE . self::ANY_FILE, $page );
	}

	/**
	 * A line each, and every one taken: the last is a file's address. Of a
	 * site that is switched off, none, nor a file's where none is copied.
	 */
	public function test_the_empty_box_shows_links_that_would_do(): void {
		$shown = static function (): array {
			$page = new \WP_HTML_Tag_Processor( self::printed( [ AddLinks::class, 'print_page' ] ) );

			$page->next_tag( 'textarea' );

			return explode( "\n", (string) $page->get_attribute( 'placeholder' ) );
		};

		$examples = $shown();

		$this->assertCount( 7, $examples );
		$this->assertNotSame( '', Files::address( (string) array_pop( $examples ) ) );

		foreach ( $examples as $example ) {
			$this->assertNotWPError( Links::check( $example ) );
		}

		add_filter( 'sugarcommerce_media_links_platforms', static fn( array $sites ): array => array_slice( $sites, 0, 1 ) );
		add_filter( 'sugarcommerce_media_links_copy_files', '__return_false' );

		$this->assertSame( [ $examples[0] ], $shown() );
	}

	public function test_the_screens_say_what_to_paste_in_their_help(): void {
		$this->become( 'author' );
		set_current_screen( 'media_page_' . AddLinks::SLUG );
		do_action( 'load-media_page_' . AddLinks::SLUG );

		$this->assertSame( [ 'overview', 'links', 'using' ], array_keys( get_current_screen()->get_help_tabs() ) );
		$this->assertStringContainsString( 'Documentation on Embeds', get_current_screen()->get_help_sidebar() );

		// After WordPress's own, whenever it is added.
		set_current_screen( 'media' );
		do_action( 'load-media-new.php' );
		get_current_screen()->add_help_tab(
			[
				'id'    => 'overview',
				'title' => 'Overview',
			]
		);

		$tabs = get_current_screen()->get_help_tabs();

		$this->assertSame( [ 'overview', 'media-links' ], array_keys( $tabs ) );
		$this->assertStringContainsString( self::ANY_SITE, $tabs['media-links']['content'] );
		$this->assertStringContainsString( 'such as one ending in .mp3, .wav, .ogg or .mp4', $tabs['media-links']['content'] );
		$this->assertStringContainsString( 'For Bandcamp, choose Share', $tabs['media-links']['content'] );
		$this->assertStringContainsString( 'upload.php?page=add-media-links', $tabs['media-links']['content'] );

		// A site that is switched off is not in it.
		add_filter( 'sugarcommerce_media_links_platforms', static fn( array $sites ): array => array_slice( $sites, 0, 2 ) );
		do_action( 'load-media-new.php' );
		$this->assertStringNotContainsString( 'Bandcamp', get_current_screen()->get_help_tabs()['media-links']['content'] );

		set_current_screen( 'front' );
	}

	/**
	 * A link from a site that is switched off since still has its logo.
	 */
	public function test_the_window_has_the_logo_of_every_site(): void {
		$this->become( 'author' );
		add_filter( 'sugarcommerce_media_links_platforms', static fn( array $sites ): array => array_slice( $sites, 0, 1 ) );

		$told = [];

		add_filter(
			'sugarcommerce_media_links_script_data',
			static function ( array $data ) use ( &$told ): array {
				$told = $data;

				return $data;
			}
		);
		MediaWindow::enqueue_for_window();

		$sites = array_unique( array_map( static fn( string $type ): string => explode( '/', $type )[1], Links::types() ) );

		$this->assertCount( 12, $sites );
		$this->assertSame( [], array_diff( $sites, array_keys( $told['logos'] ) ) );

		foreach ( $told['logos'] as $site => $logo ) {
			$this->assertStringStartsWith( 'http', $logo );
			$this->assertStringEndsWith( "/assets/logos/$site.svg", $logo );
		}
	}

	public function test_the_page_has_its_script_and_no_other_does(): void {
		AddLinks::enqueue( 'upload.php' );
		$this->assertFalse( wp_script_is( AddLinks::HANDLE, 'enqueued' ) );

		AddLinks::enqueue( 'media_page_' . AddLinks::SLUG );
		$this->assertTrue( wp_script_is( AddLinks::HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_style_is( MediaWindow::HANDLE, 'enqueued' ) );
		$this->assertStringContainsString( LinksController::REST_NAMESPACE . LinksController::ROUTE, (string) wp_scripts()->get_data( AddLinks::HANDLE, 'data' ) );
	}

	public function test_only_somebody_who_uploads_adds_one(): void {
		$this->assertSame( 401, $this->ask( [ 'url' => self::YOUTUBE ] )->get_status() );

		$this->become( 'contributor' );

		$this->assertSame( 403, $this->ask( [ 'url' => self::YOUTUBE ] )->get_status() );
		$this->assertSame( '', self::printed( [ MediaWindow::class, 'print_box' ] ) );
		$this->assertSame( 0, Links::find( self::YOUTUBE ) );
	}

	public function test_the_box_is_under_the_uploader(): void {
		$this->become( 'author' );

		require_once ABSPATH . WPINC . '/media-template.php';

		$box = self::printed( static fn() => wp_print_media_templates() );

		$this->assertMatchesRegularExpression( '~id="tmpl-uploader-inline".*class="browser.*data-media-link-address.*data-media-link-add.*</script>~sU', $box );
		$this->assertStringContainsString( self::ANY_SITE . self::ANY_FILE, $box );
		$this->assertSame( 1, substr_count( $box, 'data-media-link>' ) );
	}

	public function test_the_suite_uploads_to_a_folder_of_its_own(): void {
		$this->assertStringStartsWith( sys_get_temp_dir(), wp_upload_dir()['basedir'] );
		$this->assertStringStartsWith( sys_get_temp_dir(), get_attached_file( self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' ) ) );
	}

	public function test_the_script_is_loaded_with_the_window(): void {
		$this->become( 'author' );

		wp_enqueue_media();

		$this->assertTrue( wp_script_is( MediaWindow::HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_style_is( MediaWindow::HANDLE, 'enqueued' ) );
		$this->assertContains( 'media-views', wp_scripts()->registered[ MediaWindow::HANDLE ]->deps );
		$this->assertStringContainsString( 'Links work from YouTube, Vimeo, TikTok, Loom or TED.', (string) wp_scripts()->get_data( MediaWindow::HANDLE, 'data' ) );
	}

	public function test_a_file_is_left_as_it_is(): void {
		$file = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$js   = wp_prepare_attachment_for_js( $file );

		$this->assertArrayNotHasKey( 'mediaLink', $js );
		$this->assertStringEndsWith( '.jpg', $js['filename'] );
		$this->assertSame( '<a href="x">y</a>', ClassicEditor::insert( '<a href="x">y</a>', $file ) );
	}

	public function test_the_classic_editor_gets_the_address(): void {
		$id = Links::add( self::YOUTUBE );

		$this->assertSame( 10, has_filter( 'media_send_to_editor', [ ClassicEditor::class, 'insert' ] ) );
		$this->assertSame( "\n\n" . self::YOUTUBE . "\n\n", ClassicEditor::insert( '<a href="x">y</a>', $id ) );
	}

	public function test_its_edit_screen_shows_the_player_and_picture_box(): void {
		require_once ABSPATH . 'wp-admin/includes/admin.php';

		$this->become( 'administrator' );
		set_current_screen( 'attachment' );

		$id   = Links::add( self::YOUTUBE );
		$post = get_post( $id );

		$screen = self::printed( static fn() => edit_form_image_editor( $post ) );

		$this->assertStringContainsString( 'youtube-nocookie.com/embed/dQw4w9WgXcQ', $screen );
		$this->assertStringNotContainsString( '<img', $screen );
		$this->assertIsArray( wp_get_attachment_image_src( $id, 'thumbnail', true ), 'Its icon everywhere else.' );

		$this->assertStringContainsString( 'Site: <strong>YouTube</strong>', self::printed( static fn() => EditScreen::print_site( $post ) ) );
		$this->assertSame( 11, has_action( 'attachment_submitbox_misc_actions', [ EditScreen::class, 'print_site' ] ) );

		do_action( 'add_meta_boxes_attachment', $post );

		$this->assertArrayHasKey( 'postimagediv', $GLOBALS['wp_meta_boxes']['attachment']['side']['low'] );

		unset( $GLOBALS['wp_meta_boxes'] );
		set_current_screen( 'front' );
	}

	public function test_its_picture_is_changed_on_its_edit_screen(): void {
		$this->become( 'administrator' );

		$id      = Links::add( self::YOUTUBE );
		$picture = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$_POST = [ '_thumbnail_id' => (string) $picture ];

		do_action( 'edit_attachment', $id );
		$this->assertSame( 0, get_post_thumbnail_id( $id ), 'Not without its nonce.' );

		$_POST['_wpnonce'] = wp_create_nonce( 'update-post_' . $id );

		do_action( 'edit_attachment', $id );
		$this->assertSame( $picture, get_post_thumbnail_id( $id ) );

		$_POST['_thumbnail_id'] = '-1';

		do_action( 'edit_attachment', $id );
		$this->assertSame( 0, get_post_thumbnail_id( $id ) );

		$_POST = [];
	}

	public function test_the_library_finds_links_with_files(): void {
		$video = Links::add( self::YOUTUBE );
		$audio = Links::add( self::SPOTIFY );
		$of    = static fn( string $type ): array => get_posts(
			[
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => $type,
				'fields'         => 'ids',
			]
		);

		$this->assertSame( [ $video ], $of( 'video' ) );
		$this->assertSame( [ $audio ], $of( 'audio' ) );
	}

	public function test_the_library_can_be_narrowed_to_links(): void {
		$kinds = get_post_mime_types();
		$links = (string) array_key_last( $kinds );

		$this->assertSame( 'Links', $kinds[ $links ][0] );
		$this->assertSame( implode( ',', Links::types() ), $links );

		self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$video = Links::add( self::YOUTUBE );
		$audio = Links::add( self::SPOTIFY );
		$found = get_posts(
			[
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => $links,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			]
		);

		$this->assertSame( [ $video, $audio ], $found );
	}

	/**
	 * Those WordPress has no player for, with nobody asked for one.
	 *
	 * @param string $address A link.
	 */
	#[DataProvider( 'unknown_to_wordpress' )]
	public function test_a_site_wordpress_does_not_know_plays_in_a_post( string $address ): void {
		$this->assertStringContainsString( '<iframe', $GLOBALS['wp_embed']->autoembed( $address ) );
		$this->assertSame( [], $this->asked );
	}

	/**
	 * A link to each.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function unknown_to_wordpress(): array {
		return [
			'Bandcamp'       => [ self::BANDCAMP ],
			'Loom'           => [ self::LOOM ],
			'Apple Music'    => [ 'https://music.apple.com/us/album/discovery/697194953' ],
			'Apple Podcasts' => [ 'https://podcasts.apple.com/us/podcast/the-daily/id1200361736' ],
			'Deezer'         => [ self::DEEZER ],
		];
	}

	public function test_a_link_plays_on_its_own_page(): void {
		$shown = static function ( int $id ): string {
			$GLOBALS['post'] = get_post( $id );

			return prepend_attachment( '' );
		};

		$this->assertStringContainsString( '<iframe', $shown( Links::add( self::BANDCAMP ) ) );
		$this->assertStringContainsString( '<img', $shown( self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' ) ) );

		unset( $GLOBALS['post'] );
	}

	/**
	 * A plugin that only shows links: a window's script knows them, whether
	 * or not another copy has told it already.
	 */
	public function test_links_can_be_read_with_no_way_to_add_one(): void {
		$link = get_post( Links::add( self::BANDCAMP, [ 'title' => 'Demo' ] ) );
		$told = static fn(): array => (array) wp_prepare_attachment_for_js( $link );
		$with = $told();

		$this->assertTrue( MediaLinks::running() );

		MediaLinks::read_only();
		$this->assertSame( $with, $told() );

		remove_all_filters( 'wp_prepare_attachment_for_js' );
		unset( $GLOBALS['wp_actions']['sugarcommerce_media_links_loaded'] );

		$this->assertArrayNotHasKey( 'mediaLink', $told() );
		$this->assertFalse( MediaLinks::running() );

		MediaLinks::read_only();

		$this->assertSame( 'Bandcamp', $told()['mediaLink']['site'] );
		$this->assertStringContainsString( '<iframe', $told()['mediaLink']['player'] );
		$this->assertFalse( MediaLinks::running() );
	}

	public function test_the_newest_copy_is_the_one_that_runs(): void {
		$this->assertSame( 1, did_action( 'sugarcommerce_media_links_loaded' ) );

		// The copy the suite started is enough: asked again, none starts.
		$started = [];
		$copy    = static function ( string $version ) use ( &$started ): callable {
			return static function () use ( $version, &$started ): void {
				$started[] = $version;
			};
		};

		add_filter(
			'sugarcommerce_media_links_copies',
			static fn( $copies ): array => (array) $copies + [
				'0.9.0'  => $copy( '0.9.0' ),
				'1.10.0' => $copy( '1.10.0' ),
				'1.9.0'  => $copy( '1.9.0' ),
			]
		);

		MediaLinks::choose();
		$this->assertSame( [], $started );

		$ran = $GLOBALS['wp_actions']['sugarcommerce_media_links_loaded'];

		unset( $GLOBALS['wp_actions']['sugarcommerce_media_links_loaded'] );

		MediaLinks::choose();
		MediaLinks::choose();

		$GLOBALS['wp_actions']['sugarcommerce_media_links_loaded'] = $ran;

		$this->assertSame( [ '1.10.0' ], $started );
	}
}
