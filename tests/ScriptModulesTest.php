<?php
/**
 * Asset Manager Tests: Script modules.
 *
 * @package Asset_Manager
 */

declare(strict_types=1);

namespace Alley\WP\Asset_Manager\Tests;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\Group;

use function Mantle\Support\Helpers\capture;

/**
 * Script Modules API integration tests.
 */
#[CoversFunction( 'am_enqueue_script_module' )]
#[Group( 'assets' )]
class ScriptModulesTest extends TestCase {
	protected function tearDown(): void {
		if ( function_exists( 'wp_deregister_script_module' ) ) {
			foreach ( [ 'am-test-module', 'am-conditional-module', 'am-requeued-module', '@test/static', '@test/dynamic' ] as $id ) {
				wp_deregister_script_module( $id );
			}
		}

		wp_deregister_script( 'am-test-module' );

		parent::tearDown();
	}

	public function test_module_dependencies_are_rendered_by_wordpress(): void {
		if ( function_exists( 'wp_register_script_module' ) ) {
			wp_register_script_module( '@test/static', '/static.js', version: '2.0' );
			wp_register_script_module( '@test/dynamic', '/dynamic.js', version: null );
		}

		am_enqueue_script(
			'am-test-module',
			'/classic.js',
			load_method: 'defer'
		);
		am_enqueue_script_module(
			[
				'handle'  => 'am-test-module',
				'src'     => '/entry.js',
				'deps'    => [
					'@test/static',
					[
						'id'     => '@test/dynamic',
						'import' => 'dynamic',
					],
				],
				'version' => null,
			]
		);

		$classic = capture( fn () => wp_print_scripts( 'am-test-module' ) );
		$this->assertStringContainsString( '/classic.js', $classic );
		$this->assertStringContainsString( ' defer', $classic );
		$this->assertStringNotContainsString( 'type="module"', $classic );

		if ( ! function_exists( 'wp_script_modules' ) ) {
			return;
		}

		$modules = wp_script_modules();
		$scripts = capture( [ $modules, 'print_enqueued_script_modules' ] );
		$this->assertStringContainsString( 'type="module"', $scripts );
		$this->assertStringContainsString( '/entry.js"', $scripts );
		$this->assertStringNotContainsString( '/static.js', $scripts );
		$this->assertStringNotContainsString( '/dynamic.js', $scripts );

		$import_map = capture( [ $modules, 'print_import_map' ] );
		$this->assertSame( 1, preg_match( '~<script\b[^>]*>(.*?)</script>~s', $import_map, $matches ) );
		$imports = json_decode( $matches[1], true, flags: JSON_THROW_ON_ERROR )['imports'];
		$this->assertStringEndsWith( '/static.js?ver=2.0', $imports['@test/static'] );
		$this->assertStringEndsWith( '/dynamic.js', $imports['@test/dynamic'] );

		$preloads = capture( [ $modules, 'print_script_module_preloads' ] );
		$this->assertStringContainsString( '/static.js?ver=2.0', $preloads );
		$this->assertStringNotContainsString( '/dynamic.js', $preloads );
	}

	public function test_enqueue_by_id_respects_conditions_and_asset_filter(): void {
		if ( ! function_exists( 'wp_script_modules' ) ) {
			am_enqueue_script_module( 'am-conditional-module', '/entry.js' );
			$this->assertFalse( wp_script_is( 'am-conditional-module', 'registered' ) );
			return;
		}

		wp_register_script_module( 'am-conditional-module', '/entry.js', version: null );
		$print = [ wp_script_modules(), 'print_enqueued_script_modules' ];

		am_enqueue_script_module( 'am-conditional-module', condition: 'archive' );
		$this->assertStringNotContainsString( '/entry.js', capture( $print ) );

		$filter = static fn ( $add, $asset ) => 'script_module' === $asset['type'] ? false : $add;
		add_filter( 'am_asset_should_add', $filter, 10, 2 );
		am_enqueue_script_module( 'am-conditional-module' );
		remove_filter( 'am_asset_should_add', $filter );
		$this->assertStringNotContainsString( '/entry.js', capture( $print ) );

		am_enqueue_script_module(
			'am-conditional-module',
			condition: [
				'include' => 'global',
				'exclude' => 'archive',
			]
		);
		$this->assertStringContainsString( '/entry.js"', capture( $print ) );
		$this->assertFalse( wp_script_is( 'am-conditional-module', 'registered' ) );
	}

	public function test_a_dequeued_module_can_be_enqueued_again(): void {
		am_enqueue_script_module( 'am-requeued-module', '/requeued.js', version: null );

		if ( ! function_exists( 'wp_dequeue_script_module' ) ) {
			$this->assertFalse( wp_script_is( 'am-requeued-module', 'registered' ) );
			return;
		}

		wp_dequeue_script_module( 'am-requeued-module' );
		$print = [ wp_script_modules(), 'print_enqueued_script_modules' ];
		$this->assertStringNotContainsString( '/requeued.js', capture( $print ) );

		am_enqueue_script_module( 'am-requeued-module' );
		$this->assertStringContainsString( '/requeued.js"', capture( $print ) );
	}
}
