<?php
/**
 * Links in the library: added, found, named and pictured.
 *
 * @package SugarCommerce\MediaLinks
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Tests\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use SugarCommerce\Embeds\Models\Platform;
use SugarCommerce\MediaLinks\Links;
use SugarCommerce\MediaLinks\Models\Details;

/**
 * Class LinksTest
 */
final class LinksTest extends TestCase {

	/**
	 * Each site's link, as it is kept.
	 *
	 * @param string $pasted  What is pasted.
	 * @param string $address What is kept.
	 * @param string $type    Its type in the library.
	 */
	#[DataProvider( 'sites' )]
	public function test_a_link_is_an_attachment_with_its_address( string $pasted, string $address, string $type ): void {
		$id = Links::add( $pasted );

		$this->assertIsInt( $id );
		$this->assertSame( 'attachment', get_post_type( $id ) );
		$this->assertSame( 'inherit', get_post( $id )->post_status );
		$this->assertSame( $type, get_post_mime_type( $id ) );
		$this->assertSame( $address, Links::get( $id )->url );
		$this->assertSame( strtok( $type, '/' ), Links::get( $id )->kind );

		// WordPress's own answer, with nothing of this package's hooked.
		$this->assertSame( $address, wp_get_attachment_url( $id ) );
		$this->assertFalse( has_filter( 'wp_get_attachment_url' ) );
		$this->assertSame( '', (string) get_attached_file( $id ) );
	}

	/**
	 * What people paste.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public static function sites(): array {
		return [
			'YouTube'             => [ self::YOUTUBE, self::YOUTUBE, 'video/youtube' ],
			'a short YouTube one' => [ ' https://youtu.be/dQw4w9WgXcQ?si=abc&t=42 ', self::YOUTUBE, 'video/youtube' ],
			'without https'       => [ 'youtube.com/watch?v=dQw4w9WgXcQ', self::YOUTUBE, 'video/youtube' ],
			'over http'           => [ 'http://www.youtube.com/watch?v=dQw4w9WgXcQ', self::YOUTUBE, 'video/youtube' ],
			'its embed code'      => [ '<iframe width="560" height="315" src="https://www.youtube.com/embed/dQw4w9WgXcQ?si=a&amp;b=c" title="YouTube"></iframe>', self::YOUTUBE, 'video/youtube' ],
			'Vimeo'               => [ self::VIMEO, self::VIMEO, 'video/vimeo' ],
			'SoundCloud'          => [ self::SOUNDCLOUD . '?utm_source=x', self::SOUNDCLOUD, 'audio/soundcloud' ],
			'Spotify'             => [ self::SPOTIFY . '?si=abc', self::SPOTIFY, 'audio/spotify' ],
			'TikTok'              => [ self::TIKTOK . '?is_from_webapp=1', self::TIKTOK, 'video/tiktok' ],
			'Loom'                => [ self::LOOM . '?sid=abc', self::LOOM, 'video/loom' ],
			'TED'                 => [ 'https://www.ted.com/talks/a_talk?language=en', 'https://www.ted.com/talks/a_talk', 'video/ted' ],
			'Mixcloud'            => [ 'https://www.mixcloud.com/someone/a-show/', 'https://www.mixcloud.com/someone/a-show/', 'audio/mixcloud' ],
			'Apple Music'         => [ 'https://music.apple.com/us/album/discovery/697194953?i=697195462', 'https://music.apple.com/us/album/697194953?i=697195462', 'audio/apple-music' ],
			'Apple Podcasts'      => [ 'https://podcasts.apple.com/us/podcast/the-daily/id1200361736', 'https://podcasts.apple.com/us/podcast/id1200361736', 'audio/apple-podcasts' ],
			'Deezer'              => [ 'https://www.deezer.com/en/track/3135556', self::DEEZER, 'audio/deezer' ],
		];
	}

	public function test_bandcamp_is_added_from_its_embed_code(): void {
		$id = Links::add( '<iframe style="border: 0;" src="' . self::BANDCAMP . '" seamless><a href="https://x.bandcamp.com/album/y">Y</a></iframe>' );

		$this->assertIsInt( $id );
		$this->assertSame( 'audio/bandcamp', get_post_mime_type( $id ) );
		$this->assertSame( 'Bandcamp audio', get_the_title( $id ) );
		$this->assertStringContainsString( 'bandcamp.com/EmbeddedPlayer/album=1234567890', Links::get( $id )->player() );
		$this->assertSame( $id, Links::add( self::BANDCAMP ) );
	}

	/**
	 * What can't be played says why, and adds nothing.
	 *
	 * @param string $pasted What is pasted.
	 * @param string $kind   What it has to be.
	 * @param string $says   What is said.
	 */
	#[DataProvider( 'refused' )]
	public function test_what_is_refused_says_why( string $pasted, string $kind, string $says ): void {
		$refused = Links::add( $pasted, [ 'kind' => $kind ] );

		$this->assertWPError( $refused );
		$this->assertSame( $says, $refused->get_error_message() );
		$this->assertSame( [ 'status' => 422 ], $refused->get_error_data() );
		$this->assertSame( [], get_posts( [
			'post_type' => 'attachment',
			'post_status' => 'any',
		] ) );
		$this->assertSame( [], $this->asked );
	}

	/**
	 * What is refused.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public static function refused(): array {
		return [
			'nothing'              => [ '  ', '', self::ANY_SITE . self::ANY_FILE ],
			'another site'         => [ 'https://example.com/video', '', self::ANY_SITE . self::ANY_FILE ],
			'a look-alike'         => [ 'https://notyoutube.com/watch?v=dQw4w9WgXcQ', '', self::ANY_SITE . self::ANY_FILE ],
			'a script'             => [ 'javascript:alert(1)', '', self::ANY_SITE . self::ANY_FILE ],
			'a site with no player' => [ 'https://www.instagram.com/p/abc/', '', self::ANY_SITE . self::ANY_FILE ],
			'another, for a video' => [ 'https://example.com/video', 'video', 'Links work from YouTube, Vimeo, TikTok, Loom or TED. Or paste the address of a file, such as an MP4, to copy it to your library.' ],
			'a channel'            => [ 'https://www.youtube.com/@someone', '', 'That YouTube link can’t be played. Open the video in your browser and copy the address from there.' ],
			'what a phone shares'  => [ 'https://vm.tiktok.com/ZMabcdefg/', 'video', 'That TikTok link can’t be played. Open the video in your browser and copy the address from there.' ],
			'a profile'            => [ 'https://soundcloud.com/some-artist', '', 'That SoundCloud link can’t be played. Open the track, show or playlist in your browser and copy the address from there.' ],
			'a Bandcamp page'      => [ 'https://someone.bandcamp.com/album/first', '', 'Bandcamp’s page links can’t be played. On Bandcamp, choose Share, then Embed, and paste the code it gives you.' ],
			'audio for a video'    => [ self::SPOTIFY, 'video', 'That link is to audio. For a video, use YouTube, Vimeo, TikTok, Loom or TED.' ],
			'a video for audio'    => [ self::YOUTUBE, 'audio', 'That link is to a video. For audio, use SoundCloud, Spotify, Bandcamp, Mixcloud, Apple Music, Apple Podcasts or Deezer.' ],
		];
	}

	public function test_it_is_named_and_pictured_as_its_site_has_it(): void {
		$this->youtube_knows( 'Rock &amp; Roll \\o/ <b>Live</b>' );

		$id      = Links::add( self::YOUTUBE );
		$picture = (int) get_post_thumbnail_id( $id );

		// As WordPress keeps it for somebody who may not write HTML.
		$this->assertSame( 'Rock &amp; Roll \\o/ Live', get_post( $id )->post_title );
		$this->assertTrue( wp_attachment_is_image( $picture ) );
		$this->assertFileExists( (string) get_attached_file( $picture ) );
		$this->assertStringEndsWith( '.jpg', (string) get_attached_file( $picture ) );
		$this->assertSame( 'Rock &amp; Roll \\o/ Live', get_post( $picture )->post_title );

		// The one in the video's own shape, before the one with bars on it.
		$this->assertCount( 2, $this->asked );
		$this->assertSame( 'https://i.ytimg.com/vi/dQw4w9WgXcQ/maxresdefault.jpg', $this->asked[1] );
	}

	/**
	 * At its own address, as WordPress has none for it.
	 */
	public function test_a_site_wordpress_does_not_know_names_its_link(): void {
		$this->answers['loom.com/v1/oembed'] = [ 'title' => 'How we ship' ];

		$id = Links::add( self::LOOM );

		$this->assertSame( 'How we ship', get_the_title( $id ) );
		$this->assertCount( 1, $this->asked );
		$this->assertStringStartsWith( 'https://www.loom.com/v1/oembed?', $this->asked[0] );
		$this->assertStringContainsString( rawurlencode( self::LOOM ), $this->asked[0] );
	}

	/**
	 * Deezer turns WordPress away, so it isn't asked.
	 */
	public function test_a_site_that_can_not_be_asked_is_not(): void {
		$this->assertSame( 'Deezer audio', get_the_title( Links::add( self::DEEZER ) ) );
		$this->assertSame( [], $this->asked );
	}

	public function test_an_older_video_has_the_picture_there_is(): void {
		$this->youtube_knows();
		$this->answers['maxresdefault.jpg'] = 404;
		$this->answers['hqdefault.jpg']     = self::picture();

		$this->assertGreaterThan( 0, get_post_thumbnail_id( Links::add( self::YOUTUBE ) ) );
	}

	public function test_what_is_no_picture_is_not_kept(): void {
		$this->youtube_knows();
		$this->answers['maxresdefault.jpg'] = '<?php echo 1;';
		$this->answers['hqdefault.jpg']     = '<html></html>';

		$id = Links::add( self::YOUTUBE );

		$this->assertSame( 'Never Gonna Give You Up', get_the_title( $id ) );
		$this->assertSame( 0, get_post_thumbnail_id( $id ) );
		$this->assertCount( 1, get_posts( [
			'post_type' => 'attachment',
			'post_status' => 'any',
		] ) );
	}

	public function test_a_site_that_does_not_answer_leaves_it_added(): void {
		$id = Links::add( self::YOUTUBE );

		$this->assertSame( 'YouTube video', get_the_title( $id ) );
		$this->assertSame( 0, get_post_thumbnail_id( $id ) );

		// Asked again, it is named then.
		$this->youtube_knows();
		Links::describe( $id );

		$this->assertSame( 'Never Gonna Give You Up', get_the_title( $id ) );
		$this->assertGreaterThan( 0, get_post_thumbnail_id( $id ) );
	}

	public function test_what_somebody_gave_it_stays(): void {
		$this->youtube_knows();

		$id = Links::add(
			self::YOUTUBE,
			[
				'title'   => 'The kit, “played”',
				'caption' => "A walk \\ through.\nTwo lines.",
			]
		);

		$this->assertSame( 'The kit, “played”', get_post( $id )->post_title );
		$this->assertSame( "A walk \\ through.\nTwo lines.", get_post( $id )->post_excerpt );
		$this->assertGreaterThan( 0, get_post_thumbnail_id( $id ) );

		$asked = count( $this->asked );

		Links::describe( $id );
		$this->assertCount( $asked, $this->asked, 'Nothing to ask.' );
	}

	public function test_many_at_once_are_asked_about_later(): void {
		$this->youtube_knows();

		$id = Links::add( self::YOUTUBE, [ 'now' => false ] );

		$this->assertSame( [], $this->asked );
		$this->assertIsInt( wp_next_scheduled( Links::EVENT, [ $id ] ) );

		do_action( Links::EVENT, $id );

		$this->assertSame( 'Never Gonna Give You Up', get_the_title( $id ) );
	}

	public function test_a_link_is_in_the_library_once(): void {
		$id = Links::add( self::YOUTUBE );

		$this->assertSame( $id, Links::add( 'https://youtu.be/dQw4w9WgXcQ' ) );
		$this->assertSame( $id, Links::find( 'https://youtu.be/dQw4w9WgXcQ' ) );
		$this->assertSame( 0, Links::find( self::VIMEO ) );
		$this->assertSame( 0, Links::find( 'nothing' ) );
	}

	public function test_addresses_that_differ_in_case_are_different_videos(): void {
		$one   = Links::add( self::YOUTUBE );
		$other = Links::add( 'https://www.youtube.com/watch?v=DQw4w9WgXcQ' );

		$this->assertNotSame( $one, $other );
		$this->assertSame( $one, Links::find( self::YOUTUBE ) );
		$this->assertSame( $other, Links::find( 'https://www.youtube.com/watch?v=DQw4w9WgXcQ' ) );
	}

	public function test_several_are_found_in_one_query(): void {
		global $wpdb;

		$one = Links::add( self::YOUTUBE );
		$two = Links::add( self::SPOTIFY );

		$before = $wpdb->num_queries;

		$this->assertSame(
			[
				'https://youtu.be/dQw4w9WgXcQ' => $one,
				self::SPOTIFY                  => $two,
			],
			Links::find_many( [ 'https://youtu.be/dQw4w9WgXcQ', self::VIMEO, 'nothing', self::SPOTIFY ] )
		);
		$this->assertSame( $before + 1, $wpdb->num_queries );
		$this->assertSame( [], Links::find_many( [ 'nothing' ] ) );
		$this->assertSame( $before + 1, $wpdb->num_queries );
	}

	public function test_a_file_is_no_link(): void {
		$this->assertTrue( Links::is( Links::add( self::YOUTUBE ) ) );
		$this->assertFalse( Links::is( self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' ) ) );
		$this->assertFalse( Links::is( self::factory()->post->create( [ 'meta_input' => [ Links::META => self::YOUTUBE ] ] ) ) );
		$this->assertFalse( Links::is( 0 ) );
	}

	public function test_deleting_one_touches_no_file(): void {
		$this->youtube_knows();

		$id      = Links::add( self::YOUTUBE );
		$picture = (int) get_post_thumbnail_id( $id );

		add_filter( 'wp_delete_file', fn( $file ) => $this->fail( 'Deleted ' . $file ) );

		$this->assertNotFalse( wp_delete_attachment( $id, true ) );
		$this->assertSame( 0, Links::find( self::YOUTUBE ) );
		$this->assertNotNull( get_post( $picture ), 'It may be in use: it stays, as cover art does.' );
	}

	public function test_a_plugin_can_take_a_site_out(): void {
		$there = Links::add( self::SPOTIFY );

		add_filter( 'sugarcommerce_media_links_platforms', static fn( array $sites ): array => array_filter( $sites, static fn( Platform $site ): bool => Platform::Spotify !== $site ) );

		$refused = Links::add( 'https://open.spotify.com/album/4uLU6hMCjMI75M1A2tKUQC' );

		$this->assertWPError( $refused );
		$this->assertSame( str_replace( 'Spotify, ', '', self::ANY_SITE . self::ANY_FILE ), $refused->get_error_message() );
		$this->assertSame( 'Spotify', Links::get( $there )->site(), 'One there already plays.' );
	}

	public function test_a_plugin_can_change_what_is_made(): void {
		$added = [];

		$this->youtube_knows();

		add_filter(
			'sugarcommerce_media_links_attachment',
			static fn( array $attachment, $embed, array $args ): array => [
				'post_content'   => 'From ' . $embed->platform->label(),
				'post_mime_type' => 'image/png',
				'guid'           => 'https://example.com/',
				'meta_input'     => [
					'mine'      => $args['mine'],
					Links::META => 'https://example.com/',
				],
			] + $attachment,
			10,
			3
		);
		add_filter( 'sugarcommerce_media_links_details', static fn( Details $details ): Details => new Details( strtoupper( $details->title ), $details->pictures ) );
		add_filter( 'sugarcommerce_media_links_copy_picture', '__return_false' );
		add_action(
			'sugarcommerce_media_links_added',
			static function ( int $id, string $address ) use ( &$added ): void {
				$added = [ $id, $address ];
			},
			10,
			2
		);

		$id = Links::add( self::YOUTUBE, [ 'mine' => 'yes' ] );

		$this->assertSame( [ $id, self::YOUTUBE ], $added );
		$this->assertSame( 'From YouTube', get_post( $id )->post_content );
		$this->assertSame( 'yes', get_post_meta( $id, 'mine', true ) );
		$this->assertSame( 'NEVER GONNA GIVE YOU UP', get_the_title( $id ) );
		$this->assertSame( 0, get_post_thumbnail_id( $id ) );

		// What makes it a link is not a plugin's to change.
		$this->assertSame( 'video/youtube', get_post_mime_type( $id ) );
		$this->assertSame( self::YOUTUBE, wp_get_attachment_url( $id ) );
		$this->assertTrue( Links::is( $id ) );
	}
}
