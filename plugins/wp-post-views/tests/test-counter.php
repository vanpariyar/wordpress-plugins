<?php
/**
 * Class Test_Counter
 *
 * @package Wp_Post_Views
 */

/**
 * Tests for WP_Post_Views_Counter_Functions.
 */
class Test_Counter extends WP_UnitTestCase {

	/**
	 * Instance of the counter functions class.
	 *
	 * @var WP_Post_Views_Counter_Functions
	 */
	protected $counter;

	/**
	 * Setup.
	 */
	public function setUp(): void {
		parent::setUp();

		// Mock options to ensure the counter logic knows which post types to track.
		$options = array(
			'wppv_api_post_checkbox_1' => array( 'post' => 'post' ),
		);
		update_option( 'wppv_api_settings', $options );

		$this->counter = new WP_Post_Views_Counter_Functions();
	}

	/**
	 * Test validating IP addresses.
	 */
	public function test_validate_ip() {
		$this->assertFalse( $this->counter->validate_ip( '127.0.0.1' ) );
		$this->assertFalse( $this->counter->validate_ip( '192.168.1.1' ) );
		$this->assertTrue( $this->counter->validate_ip( '8.8.8.8' ) );
		$this->assertFalse( $this->counter->validate_ip( 'invalid-ip' ) );
		$this->assertFalse( $this->counter->validate_ip( '256.256.256.256' ) );
	}

	/**
	 * Test incrementing post views.
	 */
	public function test_counter_increments_views() {
		$post_id = $this->factory->post->create();

		// Initial view count should be empty or 0.
		$this->assertEmpty( get_post_meta( $post_id, 'entry_views', true ) );

		// Simulate view.
		$this->counter->counter( $post_id );

		// Check view count is 1.
		$this->assertEquals( '1', get_post_meta( $post_id, 'entry_views', true ) );

		// Simulate another view.
		$this->counter->counter( $post_id );

		// Check view count is 2.
		$this->assertEquals( '2', get_post_meta( $post_id, 'entry_views', true ) );
	}

	/**
	 * Test that client-supplied headers cannot change the visitor IP.
	 */
	public function test_get_ip_address_ignores_client_headers() {
		$_SERVER['REMOTE_ADDR']          = '8.8.8.8';
		$_SERVER['HTTP_CLIENT_IP']       = '1.1.1.1';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '9.9.9.9';

		$this->assertSame( '8.8.8.8', $this->counter->get_ip_address() );

		unset( $_SERVER['HTTP_CLIENT_IP'], $_SERVER['HTTP_X_FORWARDED_FOR'] );
	}

	/**
	 * Test that a site behind a proxy can supply the IP through the filter.
	 */
	public function test_get_ip_address_is_filterable() {
		$callback = function () {
			return '1.1.1.1';
		};
		add_filter( 'wppv_client_ip', $callback );

		$this->assertSame( '1.1.1.1', $this->counter->get_ip_address() );

		remove_filter( 'wppv_client_ip', $callback );
	}

	/**
	 * Test that unpublished posts are not counted.
	 */
	public function test_counter_skips_unpublished_posts() {
		foreach ( array( 'draft', 'private', 'pending', 'trash' ) as $status ) {
			$post_id = $this->factory->post->create( array( 'post_status' => $status ) );

			$this->counter->counter( $post_id );

			$this->assertEmpty( get_post_meta( $post_id, 'entry_views', true ), $status );
		}
	}

	/**
	 * Test that private posts are left out of the total, even for an administrator.
	 */
	public function test_get_total_views_excludes_private_posts() {
		$public_id  = $this->factory->post->create();
		$private_id = $this->factory->post->create( array( 'post_status' => 'private' ) );
		update_post_meta( $public_id, 'entry_views', 3 );
		update_post_meta( $private_id, 'entry_views', 500 );
		wp_set_current_user( $this->factory->user->create( array( 'role' => 'administrator' ) ) );
		delete_transient( 'wppv_post_total_viewspost' );

		$this->assertEquals( 3, $this->counter->get_total_views( 'post' ) );
	}

	/**
	 * Test that calculating the total keeps the current post.
	 */
	public function test_get_total_views_keeps_current_post() {
		$page_id         = $this->factory->post->create( array( 'post_type' => 'page' ) );
		$GLOBALS['post'] = get_post( $page_id );
		$this->factory->post->create();
		delete_transient( 'wppv_post_total_viewspost' );

		$this->counter->get_total_views( 'post' );

		$this->assertSame( $page_id, get_the_ID() );
	}

	/**
	 * Test getting total views.
	 */
	public function test_get_total_views() {
		$post_id_1 = $this->factory->post->create();
		$post_id_2 = $this->factory->post->create();

		update_post_meta( $post_id_1, 'entry_views', 10 );
		update_post_meta( $post_id_2, 'entry_views', 20 );

		// Clear transient to ensure fresh calculation.
		delete_transient( 'wppv_post_total_viewspost' );

		$total = $this->counter->get_total_views( 'post' );
		$this->assertEquals( 30, $total );
	}

	/**
	 * Test entry_views post meta is sanitized to a non-negative integer on save.
	 */
	public function test_entry_views_meta_sanitizes_xss_on_save() {
		$post_id = $this->factory->post->create();

		update_post_meta( $post_id, 'entry_views', '<script>alert(1)</script>' );

		$this->assertEquals( '0', get_post_meta( $post_id, 'entry_views', true ) );
	}
}
