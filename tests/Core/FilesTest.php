<?php
/**
 * Files copied from their address.
 *
 * @package SugarCommerce\MediaLinks
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Tests\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use SugarCommerce\MediaLinks\Files;
use SugarCommerce\MediaLinks\Links;
use WP_Error;
use WP_REST_Request;

/**
 * Addresses are written as numbers, so that checking where one goes asks
 * nobody either.
 */
final class FilesTest extends TestCase {

	private const SITE = 'https://93.184.215.14';
	private const WAV  = self::SITE . '/audio/My%20Demo%20Track.wav';

	/**
	 * Why a file is refused.
	 *
	 * @param int|WP_Error $answer What add() gave.
	 *
	 * @return string
	 */
	private function why( int|WP_Error $answer ): string {
		$this->assertWPError( $answer );
		$this->assertSame( 422, $answer->get_error_data()['status'] );

		return $answer->get_error_message();
	}

	/**
	 * What is taken for a file's address.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function pasted(): array {
		return [
			'audio'               => [ 'https://example.com/a/track.mp3', 'https://example.com/a/track.mp3' ],
			'a WAV'               => [ 'https://example.com/track.wav', 'https://example.com/track.wav' ],
			'an Ogg'              => [ 'https://example.com/track.ogg', 'https://example.com/track.ogg' ],
			'a video'             => [ 'https://example.com/film.mp4', 'https://example.com/film.mp4' ],
			'capitals'            => [ 'https://example.com/TRACK.MP3', 'https://example.com/TRACK.MP3' ],
			'a site without https' => [ 'http://example.com/track.mp3', 'http://example.com/track.mp3' ],
			'no scheme'           => [ ' example.com/track.mp3 ', 'https://example.com/track.mp3' ],
			'spaces in its name'  => [ 'https://example.com/my track.mp3', 'https://example.com/my%20track.mp3' ],
			'more after its name' => [ 'https://example.com/track.mp3?v=2#t=10', 'https://example.com/track.mp3?v=2' ],
			'a picture'           => [ 'https://example.com/photo.jpg', '' ],
			'a program'           => [ 'https://example.com/track.mp3.php', '' ],
			'a page'              => [ 'https://example.com/track', '' ],
			'a link to a site'    => [ self::YOUTUBE, '' ],
			'a file on a disk'    => [ 'file:///etc/track.mp3', '' ],
			'a name alone'        => [ 'track.mp3', '' ],
			'nothing'             => [ ' ', '' ],
		];
	}

	#[DataProvider( 'pasted' )]
	public function test_a_files_address_is_known_by_how_it_ends( string $pasted, string $address ): void {
		$this->assertSame( $address, Files::address( $pasted ) );
		$this->assertSame( [], $this->asked );
	}

	public function test_a_file_is_copied_in_as_an_upload_is(): void {
		$this->answers['My%20Demo'] = self::sound();
		$copied                     = [];

		add_action(
			'sugarcommerce_media_links_copied',
			static function ( int $id, string $from ) use ( &$copied ): void {
				$copied[ $id ] = $from;
			},
			10,
			2
		);

		$id = Files::add( self::WAV, [ 'caption' => 'Recorded at home' ] );

		$this->assertIsInt( $id );
		$this->assertSame( [ $id => self::WAV ], $copied );
		$this->assertSame( 'My Demo Track', get_the_title( $id ) );
		$this->assertSame( 'Recorded at home', wp_get_attachment_caption( $id ) );
		$this->assertSame( 'audio/wav', get_post_mime_type( $id ) );
		$this->assertStringStartsWith( home_url(), (string) wp_get_attachment_url( $id ) );
		$this->assertSame( self::sound(), file_get_contents( (string) get_attached_file( $id ) ) );
		$this->assertSame( 1, wp_get_attachment_metadata( $id )['length'] );
		$this->assertFalse( Links::is( $id ) );
	}

	public function test_the_same_address_twice_is_one_file(): void {
		$this->answers['My%20Demo'] = self::sound();

		$id = Files::add( self::WAV );

		$this->assertSame( $id, Files::find( self::WAV . '#t=5' ) );
		$this->assertSame( $id, Files::add( self::WAV ) );
		$this->assertCount( 1, $this->asked );

		// And what is in the library already is not copied into it again.
		$this->assertSame( $id, Files::add( (string) wp_get_attachment_url( $id ) ) );
		$this->assertCount( 1, $this->asked );
	}

	public function test_a_file_that_is_not_there_is_refused(): void {
		$this->assertSame( 'There is no file at that address. Open it in your browser to check.', $this->why( Files::add( self::WAV ) ) );

		$this->answers['My%20Demo'] = '';

		$this->assertSame( 'There is no file at that address. Open it in your browser to check.', $this->why( Files::add( self::WAV ) ) );
	}

	/**
	 * Held to what its bytes are, whatever its name says.
	 */
	public function test_what_is_no_audio_or_video_is_refused(): void {
		$this->answers['My%20Demo'] = '<!doctype html><title>Not found</title><p>Nothing here.</p>';

		$this->assertStringContainsString( 'isn’t the audio or video', $this->why( Files::add( self::WAV ) ) );

		$this->type = 'text/html; charset=UTF-8';

		$this->assertStringContainsString( 'gives a web page, not a file', $this->why( Files::add( self::WAV ) ) );

		$this->type                 = '';
		$this->answers['My%20Demo'] = self::picture();

		$this->assertStringContainsString( 'isn’t the audio or video', $this->why( Files::add( self::WAV ) ) );
		$this->assertSame( [], get_posts( [ 'post_type' => 'attachment' ] ) );
	}

	public function test_a_file_too_large_to_upload_is_refused(): void {
		$this->answers['My%20Demo'] = self::sound();

		add_filter( 'sugarcommerce_media_links_max_bytes', static fn(): int => 4 * KB_IN_BYTES );

		$this->assertSame( 'That file is larger than 4 KB, the most your site takes.', $this->why( Files::add( self::WAV ) ) );
	}

	public function test_an_address_inside_the_network_is_not_asked(): void {
		foreach ( [ 'http://127.0.0.1/a.wav', 'http://10.0.0.5/a.wav', 'http://169.254.169.254/a.wav', 'http://[::1]/a.wav' ] as $address ) {
			$this->why( Files::add( $address ) );
		}

		$this->assertSame( [], $this->asked );
	}

	public function test_only_the_kind_wanted_is_copied(): void {
		$this->assertSame( 'That is an audio file. Use a video file, such as an MP4.', $this->why( Files::add( self::WAV, [ 'kind' => Links::VIDEO ] ) ) );
		$this->assertSame( 'That is a video file. Use an audio file, such as an MP3.', $this->why( Files::add( self::SITE . '/a.mp4', [ 'kind' => Links::AUDIO ] ) ) );
		$this->assertSame( [], $this->asked );
	}

	public function test_the_route_takes_a_file_as_it_does_a_link(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'author' ] ) );

		$this->answers['My%20Demo'] = self::sound();

		$ask = static function (): \WP_REST_Response {
			$request = new WP_REST_Request( 'POST', '/sugarcommerce-media-links/v1/links' );
			$request->set_param( 'url', self::WAV );

			return rest_do_request( $request );
		};

		$made  = $ask();
		$again = $ask();

		$this->assertSame( [ 201, 200 ], [ $made->get_status(), $again->get_status() ] );
		$this->assertSame( [ false, true ], [ $made->get_data()['existing'], $again->get_data()['existing'] ] );
		$this->assertSame( 'My Demo Track', $made->get_data()['attachment']['title'] );
		$this->assertSame( 'audio', $made->get_data()['attachment']['type'] );
		$this->assertArrayNotHasKey( 'mediaLink', $made->get_data()['attachment'] );
	}

	public function test_copying_can_be_switched_off(): void {
		add_filter( 'sugarcommerce_media_links_copy_files', '__return_false' );

		$this->assertSame( '', Files::address( self::WAV ) );

		$this->why( Files::add( self::WAV ) );

		$this->assertSame( [], $this->asked );
		$this->assertSame( self::ANY_SITE, $this->why( Links::check( self::WAV ) ) );
	}
}
