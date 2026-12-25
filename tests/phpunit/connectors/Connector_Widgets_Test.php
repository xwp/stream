<?php
/**
 * Tests for the Widgets Connector class callbacks.
 *
 * @package WP_Stream
 */

namespace WP_Stream;

class Connector_Widgets_Test extends WP_StreamTestCase {
	/**
	 * Runs before each test
	 */
	public function setUp(): void {
		parent::setUp();

		$this->plugin->connectors->unload_connectors();

		// Make partial of Connector_Widgets class, with mocked "log" function.
		$this->mock = $this->getMockBuilder( Connector_Widgets::class )
			->onlyMethods( array( 'log' ) )
			->getMock();

		// Register connector.
		$this->mock->register();
	}

	/**
	 * Store a widget layout without triggering the connector.
	 *
	 * @param array $layout Value for the sidebars_widgets option.
	 */
	private function set_initial_layout( array $layout ): void {
		delete_option( 'sidebars_widgets' );
		add_option( 'sidebars_widgets', $layout );
	}

	/**
	 * Expect exactly one record, for text-2 moving from the first test sidebar to the second.
	 */
	private function expect_moved_log(): void {
		$this->mock->expects( $this->once() )
			->method( 'log' )
			->with(
				$this->equalTo( 'Text widget moved from "test-sidebar-1" to "test-sidebar-2"' ),
				$this->equalTo(
					array(
						'widget_id'      => 'text-2',
						'sidebar_id'     => 'test-sidebar-2',
						'old_sidebar_id' => 'test-sidebar-1',
					)
				),
				$this->equalTo( null ),
				$this->equalTo( 'test-sidebar-2' ),
				$this->equalTo( 'moved' )
			);
	}

	/**
	 * Expect exactly one record, for text-2 being deactivated from the second test sidebar.
	 */
	private function expect_deactivated_log(): void {
		$this->mock->expects( $this->once() )
			->method( 'log' )
			->with(
				$this->equalTo( 'Text widget from "test-sidebar-2" deactivated' ),
				$this->equalTo(
					array(
						'title'      => null,
						'name'       => 'Text',
						'widget_id'  => 'text-2',
						'sidebar_id' => 'test-sidebar-2',
					)
				),
				$this->equalTo( null ),
				$this->equalTo( 'wp_inactive_widgets' ),
				$this->equalTo( 'deactivated' )
			);
	}

	public function test_widget_moved_to_null_sidebar() {
		$this->set_initial_layout(
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => array( 'text-2' ),
				'test-sidebar-2'      => null,
				'array_version'       => 3,
			)
		);

		$this->expect_moved_log();

		update_option(
			'sidebars_widgets',
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => array(),
				'test-sidebar-2'      => array( 'text-2' ),
				'array_version'       => 3,
			)
		);

		$this->assertGreaterThan( 0, did_action( $this->action_prefix . 'callback_update_option_sidebars_widgets' ) );
	}

	public function test_widget_deactivated_with_null_sidebar() {
		$this->set_initial_layout(
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => null,
				'test-sidebar-2'      => array( 'text-2' ),
				'array_version'       => 3,
			)
		);

		$this->expect_deactivated_log();

		update_option(
			'sidebars_widgets',
			array(
				'wp_inactive_widgets' => array( 'text-2' ),
				'test-sidebar-1'      => null,
				'test-sidebar-2'      => array(),
				'array_version'       => 3,
			)
		);
	}

	public function test_widget_deactivated_without_inactive_widgets_key() {
		$this->set_initial_layout(
			array(
				'test-sidebar-1' => array(),
				'test-sidebar-2' => array( 'text-2' ),
				'array_version'  => 3,
			)
		);

		$this->expect_deactivated_log();

		update_option(
			'sidebars_widgets',
			array(
				'wp_inactive_widgets' => array( 'text-2' ),
				'test-sidebar-1'      => array(),
				'test-sidebar-2'      => array(),
				'array_version'       => 3,
			)
		);
	}

	public function test_widget_moved_without_inactive_widgets_key() {
		$this->set_initial_layout(
			array(
				'test-sidebar-1' => array( 'text-2' ),
				'test-sidebar-2' => array(),
				'array_version'  => 3,
			)
		);

		$this->expect_moved_log();

		update_option(
			'sidebars_widgets',
			array(
				'test-sidebar-1' => array(),
				'test-sidebar-2' => array( 'text-2' ),
				'array_version'  => 3,
			)
		);
	}

	public function test_null_sidebar_changed_to_empty_array_is_not_logged() {
		$this->set_initial_layout(
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => array( 'text-2' ),
				'test-sidebar-2'      => null,
				'array_version'       => 3,
			)
		);

		$this->mock->expects( $this->never() )->method( 'log' );

		update_option(
			'sidebars_widgets',
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => array( 'text-2' ),
				'test-sidebar-2'      => array(),
				'array_version'       => 3,
			)
		);

		$this->assertGreaterThan( 0, did_action( $this->action_prefix . 'callback_update_option_sidebars_widgets' ) );
	}

	public function test_widget_moved_to_null_sidebar_in_customizer() {
		$this->set_initial_layout(
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => array( 'text-2' ),
				'test-sidebar-2'      => null,
				'test-sidebar-3'      => null,
				'array_version'       => 3,
			)
		);

		$this->expect_moved_log();

		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$manager = new \WP_Customize_Manager( array() );
		do_action( 'customize_save', $manager );

		// The Customizer saves each sidebar as its own setting, so the option is updated once per sidebar.
		update_option(
			'sidebars_widgets',
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => array(),
				'test-sidebar-2'      => null,
				'test-sidebar-3'      => null,
				'array_version'       => 3,
			)
		);
		update_option(
			'sidebars_widgets',
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => array(),
				'test-sidebar-2'      => array( 'text-2' ),
				'test-sidebar-3'      => null,
				'array_version'       => 3,
			)
		);

		do_action( 'customize_save_after', $manager );
	}

	public function test_widget_settings_updated_with_null_sidebar() {
		$this->set_initial_layout(
			array(
				'wp_inactive_widgets' => array(),
				'test-sidebar-1'      => null,
				'test-sidebar-2'      => array( 'text-2' ),
				'array_version'       => 3,
			)
		);

		delete_option( 'widget_text' );
		add_option(
			'widget_text',
			array(
				2              => array( 'title' => 'Old title' ),
				'_multiwidget' => 1,
			)
		);

		$this->mock->expects( $this->once() )
			->method( 'log' )
			->with(
				$this->equalTo( 'Text widget named "New title" in "test-sidebar-2" updated' ),
				$this->callback(
					function ( $args ) {
						return 'text-2' === $args['widget_id'] && 'test-sidebar-2' === $args['sidebar_id'];
					}
				),
				$this->equalTo( null ),
				$this->equalTo( 'test-sidebar-2' ),
				$this->equalTo( 'updated' )
			);

		update_option(
			'widget_text',
			array(
				2              => array( 'title' => 'New title' ),
				'_multiwidget' => 1,
			)
		);
	}
}
