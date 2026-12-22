<?php
namespace WP_Stream;

use Brain\Monkey\Functions;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

class Date_Interval_Unit_Test extends TestCase {
	public function test_today_preserves_a_fixed_site_offset() {
		$this->stubTranslationFunctions();
		Functions\when( 'get_option' )->alias(
			static function ( $option ) {
				return 'gmt_offset' === $option ? '5.75' : '';
			}
		);

		$today = ( new Date_Interval() )->intervals['today'];

		$this->assertSame( '+05:45', $today['start']->format( 'P' ) );
		$this->assertSame( '+05:45', $today['end']->format( 'P' ) );
	}
}
