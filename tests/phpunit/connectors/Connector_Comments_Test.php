<?php
namespace WP_Stream;

use PHPUnit\Framework\Attributes\DataProvider;

class Connector_Comments_Test extends WP_StreamTestCase {

	public function setUp(): void {
		parent::setUp();

		// Make partial of Connector_ACF class, with mocked "log" function.
		$this->mock = $this->getMockBuilder( Connector_Comments::class )
			->onlyMethods( array( 'log' ) )
			->getMock();

		// Register connector.
		$this->mock->register();
	}

	public function test_callback_wp_insert_comment() {
		$post_id = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);

		$this->mock->expects( $this->once() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'New %4$s by %1$s on %2$s %3$s',
						'1: Comment author, 2: Post title 3: Comment status, 4: Comment type',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'      => 'Jim Bean',
						'post_title'     => '"Test post"',
						'comment_status' => 'pending approval',
						'comment_type'   => 'comment',
						'post_id'        => $post_id,
						'is_spam'        => false,
					)
				),
				$this->greaterThan( 0 ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'created' ),
				$this->equalTo( 0 )
			);

		wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_wp_insert_comment' ) );
	}

	/**
	 * Every combination of the "require name and e-mail" and "must be logged in" options.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function data_comment_options() {
		return array(
			'name and e-mail required, guests allowed' => array( '1', '0' ),
			'name and e-mail required, login required' => array( '1', '1' ),
			'nothing required'                         => array( '0', '0' ),
			'login required only'                      => array( '0', '1' ),
		);
	}

	#[DataProvider( 'data_comment_options' )]
	public function test_get_comment_author_for_guest_comment( $require_name_email, $comment_registration ) {
		update_option( 'require_name_email', $require_name_email );
		update_option( 'comment_registration', $comment_registration );

		self::factory()->user->create(
			array(
				'role'         => 'editor',
				'user_email'   => 'jim_bean@example.com',
				'display_name' => 'J. Bean',
			)
		);

		$comment_id = self::factory()->comment->create(
			array(
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'user_id'              => 0,
			)
		);

		$this->assertSame( 0, $this->mock->get_comment_author( $comment_id, 'id' ) );
		$this->assertSame( 'Jim Bean', $this->mock->get_comment_author( $comment_id, 'name' ) );
	}

	#[DataProvider( 'data_comment_options' )]
	public function test_get_comment_author_for_user_comment( $require_name_email, $comment_registration ) {
		update_option( 'require_name_email', $require_name_email );
		update_option( 'comment_registration', $comment_registration );

		$user_id = self::factory()->user->create(
			array(
				'role'         => 'author',
				'user_email'   => 'author@example.com',
				'display_name' => 'Registered Author',
			)
		);

		$comment_id = self::factory()->comment->create(
			array(
				'comment_author'       => 'Registered Author',
				'comment_author_email' => 'author@example.com',
				'user_id'              => $user_id,
			)
		);

		$this->assertSame( $user_id, $this->mock->get_comment_author( $comment_id, 'id' ) );
		$this->assertSame( 'Registered Author', $this->mock->get_comment_author( $comment_id, 'name' ) );
	}

	public function test_get_comment_author_falls_back_to_guest_without_a_name() {
		$comment_id = self::factory()->comment->create(
			array(
				'comment_author'       => '',
				'comment_author_email' => '',
				'user_id'              => 0,
			)
		);

		$this->assertSame( 0, $this->mock->get_comment_author( $comment_id, 'id' ) );
		$this->assertSame( 'Guest', $this->mock->get_comment_author( $comment_id, 'name' ) );
	}

	public function test_callback_wp_insert_comment_by_guest() {
		update_option( 'require_name_email', '1' );
		update_option( 'comment_registration', '0' );

		self::factory()->user->create(
			array(
				'role'         => 'editor',
				'user_email'   => 'jim_bean@example.com',
				'display_name' => 'J. Bean',
			)
		);

		$post_id = self::factory()->post->create( array( 'post_title' => 'Test post' ) );

		$this->mock->expects( $this->once() )
			->method( 'log' )
			->willReturnCallback( array( self::class, 'record_log_call' ) );

		wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
				'user_id'              => 0,
			)
		);

		list( , $args, , , $action, $user_id ) = self::$recorded_log_calls[0];

		$this->assertSame( 'created', $action );
		$this->assertSame( 'Jim Bean', $args['user_name'] );
		$this->assertSame( 0, $user_id );
	}

	public function test_callback_wp_insert_comment_by_guest_is_recorded_as_guest() {
		update_option( 'require_name_email', '1' );
		update_option( 'comment_registration', '0' );

		$original_options = $this->plugin->settings->options;

		$this->plugin->settings->options['exclude_rules'] = array(
			'exclude_row'    => array( 0 => '' ),
			'author_or_role' => array( 0 => 'editor' ),
			'connector'      => array( 0 => '' ),
			'context'        => array( 0 => '' ),
			'action'         => array( 0 => '' ),
			'ip_address'     => array( 0 => '' ),
		);

		self::factory()->user->create(
			array(
				'role'         => 'editor',
				'user_email'   => 'jim_bean@example.com',
				'display_name' => 'J. Bean',
			)
		);

		$post_id    = self::factory()->post->create( array( 'post_title' => 'Test post' ) );
		$comment_id = self::factory()->comment->create(
			array(
				'comment_post_ID'      => $post_id,
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'user_id'              => 0,
			)
		);

		$connector = new Connector_Comments();
		$connector->callback_wp_insert_comment( $comment_id, get_comment( $comment_id ) );

		$this->plugin->settings->options = $original_options;

		$records = $this->plugin->db->get_records(
			array(
				'object_id' => $comment_id,
				'connector' => 'comments',
				'action'    => 'created',
			)
		);

		$this->assertNotEmpty( $records );
		foreach ( $records as $record ) {
			$this->assertSame( 0, (int) $record->user_id );
			$this->assertSame( '', $record->user_role );
			$this->assertStringContainsString( 'Jim Bean', $record->summary );
			$this->assertStringNotContainsString( 'J. Bean', $record->summary );
		}
	}

	public function test_callback_wp_insert_comment_reply() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		$this->mock->expects( $this->once() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'Reply to %1$s\'s %5$s by %2$s on %3$s %4$s',
						"1: Parent comment's author, 2: Comment author, 3: Post title, 4: Comment status, 5: Comment type",
						'stream'
					)
				),
				$this->equalTo(
					array(
						'parent_user_name' => 'Jim Bean',
						'user_name'        => 'Jim Bean',
						'post_title'       => '"Test post"',
						'comment_status'   => 'pending approval',
						'comment_type'     => 'comment',
						'post_id'          => "$post_id",
					)
				),
				$this->greaterThan( 0 ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'replied' ),
				$this->equalTo( 0 )
			);

		wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
				'comment_parent'       => $comment_id,
			)
		);

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_wp_insert_comment' ) );
	}

	public function test_callback_edit_comment() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		$this->mock->expects( $this->atLeastOnce() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'%1$s\'s %3$s on %2$s edited',
						'1: Comment author, 2: Post title, 3: Comment type',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'    => 'Jim Bean',
						'post_title'   => '"Test post"',
						'comment_type' => 'comment',
						'post_id'      => "$post_id",
						'user_id'      => 0,
					)
				),
				$this->equalTo( $comment_id ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'edited' )
			);

		// Do stuff.
		wp_update_comment(
			array(
				'comment_ID'      => $comment_id,
				'comment_content' => 'Lorem ipsum dolor... 2',
			)
		);

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_edit_comment' ) );
	}

	public function test_callback_delete_comment() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		$this->mock->expects( $this->atLeastOnce() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'%1$s\'s %3$s on %2$s deleted permanently',
						'1: Comment author, 2: Post title, 3: Comment type',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'    => 'Jim Bean',
						'post_title'   => '"Test post"',
						'comment_type' => 'comment',
						'post_id'      => "$post_id",
						'user_id'      => 0,
					)
				),
				$this->equalTo( $comment_id ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'deleted' )
			);

		// Do stuff.
		wp_delete_comment( $comment_id, true );

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_delete_comment' ) );
	}

	public function test_callback_trash_comment() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		$this->mock->expects( $this->atLeastOnce() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'%1$s\'s %3$s on %2$s trashed',
						'1: Comment author, 2: Post title, 3: Comment type',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'    => 'Jim Bean',
						'post_title'   => '"Test post"',
						'comment_type' => 'comment',
						'post_id'      => "$post_id",
						'user_id'      => 0,
					)
				),
				$this->equalTo( $comment_id ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'trashed' )
			);

		// Do stuff.
		wp_trash_comment( $comment_id );

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_trash_comment' ) );
	}

	public function test_callback_untrash_comment() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);
		wp_trash_comment( $comment_id );

		$this->mock->expects( $this->atLeastOnce() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'%1$s\'s %3$s on %2$s restored',
						'1: Comment author, 2: Post title, 3: Comment type',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'    => 'Jim Bean',
						'post_title'   => '"Test post"',
						'comment_type' => 'comment',
						'post_id'      => "$post_id",
						'user_id'      => 0,
					)
				),
				$this->equalTo( $comment_id ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'untrashed' )
			);

		// Do stuff.
		wp_untrash_comment( $comment_id );

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_untrash_comment' ) );
	}

	public function test_callback_spam_comment() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		$this->mock->expects( $this->atLeastOnce() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'%1$s\'s %3$s on %2$s marked as spam',
						'1: Comment author, 2: Post title, 3: Comment type',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'    => 'Jim Bean',
						'post_title'   => '"Test post"',
						'comment_type' => 'comment',
						'post_id'      => "$post_id",
						'user_id'      => 0,
					)
				),
				$this->equalTo( $comment_id ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'spammed' )
			);

		// Do stuff.
		wp_spam_comment( $comment_id );

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_spam_comment' ) );
	}

	public function test_callback_unspam_comment() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);
		wp_spam_comment( $comment_id );

		$this->mock->expects( $this->atLeastOnce() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'%1$s\'s %3$s on %2$s unmarked as spam',
						'1: Comment author, 2: Post title, 3: Comment type',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'    => 'Jim Bean',
						'post_title'   => '"Test post"',
						'comment_type' => 'comment',
						'post_id'      => "$post_id",
						'user_id'      => 0,
					)
				),
				$this->equalTo( $comment_id ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'unspammed' )
			);

		// Do stuff.
		wp_unspam_comment( $comment_id );

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_unspam_comment' ) );
	}

	public function test_callback_transition_comment_status() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		$this->mock->expects( $this->atLeastOnce() )
			->method( 'log' )
			->with(
				$this->equalTo(
					_x(
						'%1$s\'s %3$s on "%5$s" %2$s',
						'Comment status transition. 1: Comment author, 2: New status, 3: Comment type, 4. Old status, 5. Post title',
						'stream'
					)
				),
				$this->equalTo(
					array(
						'user_name'    => 'Jim Bean',
						'new_status'   => 'unapproved',
						'comment_type' => 'comment',
						'old_status'   => 'pending approval',
						'post_title'   => '"Test post"',
						'post_id'      => "$post_id",
						'user_id'      => 0,
					)
				),
				$this->equalTo( $comment_id ),
				$this->equalTo( 'post' ),
				$this->equalTo( 'unapproved' )
			);

		// Do stuff.
		wp_transition_comment_status( 'hold', 'pending approval', get_comment( $comment_id ) );

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_transition_comment_status' ) );
	}

	public function test_callback_comment_duplicate_trigger() {
		$post_id    = wp_insert_post(
			array(
				'post_title'   => 'Test post',
				'post_content' => 'Lorem ipsum dolor...',
				'post_status'  => 'publish',
			)
		);
		$comment_id = wp_insert_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_url'   => '',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
			)
		);

		// Create duplicate comment and trigger mock.
		wp_new_comment(
			array(
				'comment_content'      => 'Lorem ipsum dolor...',
				'comment_author'       => 'Jim Bean',
				'comment_author_email' => 'jim_bean@example.com',
				'comment_author_url'   => '',
				'comment_author_IP'    => '::1',
				'comment_post_ID'      => $post_id,
				'comment_type'         => 'post',
			),
			true
		);

		$this->assertFalse( 0 === did_action( $this->action_prefix . 'callback_comment_duplicate_trigger' ) );
	}
}
