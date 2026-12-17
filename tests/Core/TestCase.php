<?php
/**
 * Shared set-up.
 *
 * @package SugarCommerce\MediaLinks
 */

declare( strict_types=1 );

namespace SugarCommerce\MediaLinks\Tests\Core;

use WP_UnitTestCase;

/**
 * Real WordPress, each test in a transaction it rolls back, and an internet
 * that is only what the test says it is.
 */
abstract class TestCase extends WP_UnitTestCase {

	protected const YOUTUBE    = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
	protected const VIMEO      = 'https://vimeo.com/76979871';
	protected const SOUNDCLOUD = 'https://soundcloud.com/some-artist/demo-track';
	protected const SPOTIFY    = 'https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC';
	protected const BANDCAMP   = 'https://bandcamp.com/EmbeddedPlayer/album=1234567890/size=large/';
	protected const TIKTOK     = 'https://www.tiktok.com/@scout2015/video/6718335390845095173';
	protected const LOOM       = 'https://www.loom.com/share/e5b8c04bca094dd8a5507925ab887002';
	protected const DEEZER     = 'https://www.deezer.com/track/3135556';

	/**
	 * What is said of all the sites.
	 */
	protected const ANY_SITE = 'Links work from YouTube, Vimeo, TikTok, Loom, TED, SoundCloud, Spotify, Bandcamp, Mixcloud, Apple Music, Apple Podcasts or Deezer.';

	/**
	 * And of files.
	 */
	protected const ANY_FILE = ' Or paste the address of a file, such as an MP3 or MP4, to copy it to your library.';

	/**
	 * Every address asked for, in order.
	 *
	 * @var string[]
	 */
	protected array $asked = [];

	/**
	 * What answers: by part of the address, an array as JSON, a string as a
	 * picture's contents, or a status.
	 *
	 * @var array<string, array<string, mixed>|string|int>
	 */
	protected array $answers = [];

	/**
	 * What an answer says it is.
	 *
	 * @var string
	 */
	protected string $type = '';

	/**
	 * Nothing leaves the machine.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		$this->asked   = [];
		$this->answers = [];
		$this->type    = '';

		add_filter( 'pre_http_request', [ $this, 'answer' ], 10, 3 );
	}

	/**
	 * Take away the files a test uploaded.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$this->remove_added_uploads();

		parent::tear_down();
	}

	/**
	 * Answer for the internet.
	 *
	 * @param mixed                $answer Nothing yet.
	 * @param array<string, mixed> $args   The request.
	 * @param string               $url    Where to.
	 *
	 * @return array<string, mixed>
	 */
	public function answer( $answer, array $args, string $url ): array {
		$this->asked[] = $url;

		foreach ( $this->answers as $part => $body ) {
			if ( ! str_contains( $url, $part ) ) {
				continue;
			}

			if ( is_int( $body ) ) {
				break;
			}

			$body = is_array( $body ) ? (string) wp_json_encode( $body ) : $body;

			if ( ! empty( $args['filename'] ) ) {
				file_put_contents( $args['filename'], $body );
			}

			return [
				'headers'  => array_filter( [ 'content-type' => $this->type ] ),
				'body'     => $body,
				'response' => [
					'code'    => 200,
					'message' => 'OK',
				],
				'cookies'  => [],
				'filename' => $args['filename'] ?? null,
			];
		}

		return [
			'headers'  => [],
			'body'     => '',
			'response' => [
				'code'    => 404,
				'message' => 'Not Found',
			],
			'cookies'  => [],
			'filename' => null,
		];
	}

	/**
	 * A second of silence, as a WAV file has it.
	 *
	 * @return string
	 */
	protected static function sound(): string {
		$samples = str_repeat( "\x80", 8000 );

		return 'RIFF' . pack( 'V', 36 + strlen( $samples ) ) . 'WAVEfmt ' . pack( 'VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8 ) . 'data' . pack( 'V', strlen( $samples ) ) . $samples;
	}

	/**
	 * A picture's contents.
	 *
	 * @return string
	 */
	protected static function picture(): string {
		$image = imagecreatetruecolor( 64, 36 );

		ob_start();
		imagejpeg( $image );

		return (string) ob_get_clean();
	}

	/**
	 * Have YouTube know the video.
	 *
	 * @param string $title Its title, as oEmbed has it.
	 *
	 * @return void
	 */
	protected function youtube_knows( string $title = 'Never Gonna Give You Up' ): void {
		$this->answers['youtube.com/oembed'] = [
			'version'       => '1.0',
			'type'          => 'video',
			'title'         => $title,
			'html'          => '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>',
			'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
		];
		$this->answers['maxresdefault.jpg']  = self::picture();
	}

	/**
	 * Off: the WordPress test case reads @expectedDeprecated annotations
	 * through a PHPUnit method that PHPUnit 12 no longer has, and nothing
	 * here expects a deprecation.
	 *
	 * @return void
	 */
	public function expectDeprecated(): void {}

	/**
	 * Off, with expectDeprecated().
	 *
	 * @return void
	 */
	public function expectedDeprecated(): void {}
}
