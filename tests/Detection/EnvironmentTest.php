<?php
/**
 * Environment path helpers.
 *
 * @package X7velo
 */

namespace X7velo\Tests\Detection;

use WP_UnitTestCase;
use X7velo\Detection\Environment;

/**
 * Site root resolution (WP.org review: don't assume ABSPATH is the public root).
 */
final class EnvironmentTest extends WP_UnitTestCase {

	/**
	 * WordPress in its own directory: home = siteurl, so the root is the install directory.
	 */
	public function test_root_path_is_abspath_when_home_equals_siteurl(): void {
		update_option( 'home', get_option( 'siteurl' ) );
		$this->assertSame( trailingslashit( ABSPATH ), ( new Environment() )->root_path() );
	}

	/**
	 * WordPress in a subdirectory (home = example.org, siteurl = example.org/<dir>): the root is
	 * the directory above the install, on every kind of request. SCRIPT_FILENAME is set to the
	 * front-end index.php (as on REST/front end), where core's get_home_path() would return "/".
	 * pre_option filters, not update_option(): wp-env pins home/siteurl with WP_HOME/WP_SITEURL.
	 */
	public function test_root_path_follows_home_when_wordpress_is_in_a_subdirectory(): void {
		$install = untrailingslashit( wp_normalize_path( ABSPATH ) );
		$saved   = $_SERVER['SCRIPT_FILENAME'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Test: saved and restored verbatim.

		$this->with_urls( 'https://example.org', 'https://example.org/' . basename( $install ) );
		$_SERVER['SCRIPT_FILENAME'] = dirname( $install ) . '/index.php';
		try {
			$this->assertSame( trailingslashit( dirname( $install ) ), ( new Environment() )->root_path() );
		} finally {
			if ( null === $saved ) {
				unset( $_SERVER['SCRIPT_FILENAME'] );
			} else {
				$_SERVER['SCRIPT_FILENAME'] = $saved;
			}
		}
	}

	/**
	 * Layouts it can't map to a parent directory fall back to the install directory.
	 *
	 * @dataProvider unmappable_layouts
	 *
	 * @param string $home    Home URL.
	 * @param string $siteurl Site URL.
	 */
	public function test_root_path_falls_back_to_install_dir( string $home, string $siteurl ): void {
		$this->with_urls( $home, $siteurl );
		$this->assertSame( trailingslashit( wp_normalize_path( ABSPATH ) ), ( new Environment() )->root_path() );
	}

	/**
	 * Home/siteurl pairs root_path() can't map to a parent of the install directory.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function unmappable_layouts(): array {
		return array(
			'different hosts'        => array( 'https://example.org', 'https://cms.example.org/wp' ),
			'subdir not in ABSPATH'  => array( 'https://example.org', 'https://example.org/no-such-dir-x7' ),
			'siteurl not under home' => array( 'https://example.org/shop', 'https://example.org/wp' ),
		);
	}

	/**
	 * Pins home/siteurl for this test (pre_option filters are removed by WP_UnitTestCase teardown).
	 *
	 * @param string $home    Home URL.
	 * @param string $siteurl Site URL.
	 */
	private function with_urls( string $home, string $siteurl ): void {
		add_filter( 'pre_option_home', static fn() => $home );
		add_filter( 'pre_option_siteurl', static fn() => $siteurl );
	}
}
