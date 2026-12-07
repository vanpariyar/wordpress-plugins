<?php
/**
 * Counter Functions.
 *
 * @package WP Post Views
 */

/**
 * Counts post views and shows them in the admin post lists.
 */
class WP_Post_Views_Counter_Functions {
	/**
	 * Saved plugin settings.
	 *
	 * @var array|false
	 */
	public $options;

	/**
	 * Post meta key that stores the view count.
	 *
	 * @var string
	 */
	public $meta_key;

	/**
	 * Transient prefix for the per post type totals.
	 *
	 * @var string
	 */
	public $total_views_transient_key;

	/**
	 * Lifetime of the cached totals, in seconds.
	 *
	 * @var int
	 */
	public $total_views_transient_expiration;

	/**
	 * Set up the counter.
	 */
	public function __construct() {
		$this->load();
	}

	/**
	 * Initialize the plugin.
	 *
	 * @return void
	 */
	public function load() {

		$this->options                          = get_option( 'wppv_api_settings' );
		$this->meta_key                         = 'entry_views';
		$this->total_views_transient_key        = 'wppv_post_total_views';
		$this->total_views_transient_expiration = 1 * MINUTE_IN_SECONDS;

		add_filter( 'manage_posts_columns', array( $this, 'wppv_posts_column_views' ) );
		add_filter( 'manage_pages_columns', array( $this, 'wppv_posts_column_views' ) );
		add_action( 'manage_posts_custom_column', array( $this, 'wppv_posts_custom_column_views' ) );
		add_action( 'manage_pages_custom_column', array( $this, 'wppv_posts_custom_column_views' ) );
		add_filter( 'manage_edit-post_sortable_columns', array( $this, 'wppv_posts_sortable_column_views' ) );
		add_filter( 'manage_edit-page_sortable_columns', array( $this, 'wppv_posts_sortable_column_views' ) );
		add_action( 'pre_get_posts', array( $this, 'wppv_posts_views_orderby' ) );
		add_action( 'wp_ajax_wppv_counter', array( $this, 'ajax_functions' ) );
		add_action( 'wp_ajax_nopriv_wppv_counter', array( $this, 'ajax_functions' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_scripts' ) );
		add_filter( 'sanitize_post_meta_entry_views', 'absint' );
	}

	/**
	 * Add the Views column when it is enabled.
	 *
	 * @param array $columns List table columns.
	 * @return array
	 */
	public function wppv_posts_column_views( $columns ) {

		if ( ! empty( $this->options['wppv_api_text_field_0'] ) ) {
			$columns['post_views'] = __( 'Views', 'wp-post-views' );
		}
		return $columns;
	}

	/**
	 * Print the view count in the Views column.
	 *
	 * @param string $column Name of the column being printed.
	 * @return void
	 */
	public function wppv_posts_custom_column_views( $column ) {
		$this->options = get_option( 'wppv_api_settings' );
		if ( ! empty( $this->options['wppv_api_text_field_0'] ) ) {
			if ( 'post_views' === $column ) {
				$view_post_meta = get_post_meta( get_the_ID(), 'entry_views', true );
				echo esc_html( $view_post_meta );
			}
		}
	}

	/**
	 * Get the visitor IP address used by the IP filter.
	 *
	 * @return string Public IP address, or an empty string.
	 */
	public function get_ip_address() {
		// Check for shared internet/ISP IP.
		if ( isset( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$client_ip = filter_var( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ), FILTER_VALIDATE_IP );
			if ( ! empty( $client_ip ) && $this->validate_ip( $client_ip ) ) {
				return $client_ip;
			}
		}

		// Sanitize HTTP_X_FORWARDED_FOR variable.
		if ( isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$x_forwarded_for = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
			$iplist          = explode( ',', $x_forwarded_for );
			foreach ( $iplist as $ip ) {
				$ip = trim( $ip ); // Remove any leading/trailing spaces.
				if ( $this->validate_ip( $ip ) ) {
					return $ip;
				}
			}
		}

		// Check for IPs passing through proxies.
		$proxy_vars = array(
			'HTTP_X_FORWARDED',
			'HTTP_X_CLUSTER_CLIENT_IP',
			'HTTP_FORWARDED_FOR',
			'HTTP_FORWARDED',
		);

		foreach ( $proxy_vars as $var ) {
			if ( isset( $_SERVER[ $var ] ) && ! empty( $_SERVER[ $var ] ) ) {
				$ip = filter_var( wp_unslash( $_SERVER[ $var ] ), FILTER_VALIDATE_IP );
				if ( false !== $ip && $this->validate_ip( $ip ) ) {
					return $ip;
				}
			}
		}

		// Sanitize and validate REMOTE_ADDR variable.
		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$remote_addr = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP );
			if ( false !== $remote_addr && $this->validate_ip( $remote_addr ) ) {
				return $remote_addr;
			}
		}

		// Return an empty string since all else failed.
		return '';
	}

	/**
	 * Check that a value is a public IP address.
	 *
	 * @param string $ip Value to check.
	 * @return bool False for invalid, private and reserved addresses.
	 */
	public function validate_ip( $ip ) {
		if (
			filter_var(
				$ip,
				FILTER_VALIDATE_IP,
				FILTER_FLAG_IPV4 |
				FILTER_FLAG_IPV6 |
				FILTER_FLAG_NO_PRIV_RANGE |
				FILTER_FLAG_NO_RES_RANGE
			) === false
		) {
			return false;
		}
		return true;
	}

	/**
	 * Add one view to a post of a tracked post type.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function counter( $post_id ) {
		$post                = get_post( $post_id );
		$stored_ip_addresses = 0;
		$selected_type       = isset( $this->options['wppv_api_post_checkbox_1'] ) && is_array( $this->options['wppv_api_post_checkbox_1'] ) ? $this->options['wppv_api_post_checkbox_1'] : array();

		if ( is_object( $post ) && in_array( $post->post_type, $selected_type, true ) ) {
			if ( ! empty( $this->options['wppv_api_text_field_1'] ) ) {
				$stored_ip_addresses = get_post_meta( $post->ID, 'view_ip', true );

				$current_ip = $this->get_ip_address();
				if ( $stored_ip_addresses ) {
					if ( ! in_array( $current_ip, $stored_ip_addresses, true ) ) {
						$view_post_meta   = get_post_meta( $post->ID, $this->meta_key, true );
						$new_viewed_count = intval( $view_post_meta ) + 1;
						update_post_meta( $post->ID, $this->meta_key, $new_viewed_count );
						$stored_ip_addresses[] = $current_ip;
						update_post_meta( $post->ID, 'view_ip', $stored_ip_addresses );
					}
				} else {
					$stored_ip_addresses = array();
					$view_post_meta      = get_post_meta( $post->ID, $this->meta_key, true );
					$new_viewed_count    = intval( $view_post_meta ) + 1;
					update_post_meta( $post->ID, $this->meta_key, $new_viewed_count );
					$stored_ip_addresses[] = $current_ip;
					update_post_meta( $post->ID, 'view_ip', $stored_ip_addresses );
				}
			} else {
				$view_post_meta   = get_post_meta( $post->ID, $this->meta_key, true );
				$new_viewed_count = intval( $view_post_meta ) + 1;
				update_post_meta( $post->ID, $this->meta_key, $new_viewed_count );
			}
		}
	}

	/**
	 * Sum the views of a post type, cached in a transient.
	 *
	 * @param string $post_type Post type name.
	 * @return int|string Total views; a cached value can be a numeric string.
	 */
	private function count_total_view( $post_type = 'post' ) {
		$total = 0;

		$total = get_transient( $this->total_views_transient_key . $post_type );
		if ( false !== $total ) {
			return $total;
		}

		$total = 0;

		$arguments         = array(
			'post_type'      => $post_type,
			'posts_per_page' => '-1',
			'status'         => 'publish',
		);
		$total_count_query = new WP_Query( $arguments );

		if ( $total_count_query->have_posts() ) {
			while ( $total_count_query->have_posts() ) {
				$total_count_query->the_post();
				$view_post_meta = get_post_meta( get_the_ID(), $this->meta_key, true );
				$total         += intval( $view_post_meta );
			}
		}
		set_transient( $this->total_views_transient_key . $post_type, $total, $this->total_views_transient_expiration );

		return $total;
	}

	/**
	 * Get the total views of a post type.
	 *
	 * @param string $post_type Post type name.
	 * @return int|string
	 */
	public function get_total_views( $post_type = 'post' ) {
		return $this->count_total_view( $post_type );
	}

	/**
	 * Enqueue the script that reports a view over AJAX.
	 *
	 * @return void
	 */
	public function register_scripts() {
		wp_register_script(
			'wp-posts-view-script',
			WP_POST_VIEW_URL . 'assets/js/ajax.js',
			array(),
			'1.1',
			true
		);
		wp_enqueue_script( 'wp-posts-view-script' );

		$localised_array = array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wp-post-view-nonce' ),
		);

		if ( get_the_ID() && in_array( get_post_type( get_the_ID() ), get_post_types(), true ) ) {
			$localised_array['post_id'] = get_the_ID();
		}

		wp_localize_script(
			'wp-posts-view-script',
			'wp_post_views_ajax_object',
			$localised_array,
		);
	}

	/**
	 * Handle the wppv_counter AJAX request.
	 *
	 * @return void
	 */
	public function ajax_functions() {
		if ( ! isset( $_POST['post_id'] ) || ! isset( $_POST['nonce'] ) ) {
			wp_send_json_error( 'Missing parameters' );
		}

		$post_id = intval( wp_unslash( $_POST['post_id'] ) );
		$nonce   = sanitize_key( wp_unslash( $_POST['nonce'] ) );

		if ( ! wp_verify_nonce( $nonce, 'wp-post-view-nonce' ) ) {
			wp_send_json_error( 'Invalid nonce' );
		}
		$this->counter( $post_id );
		wp_send_json_success( '1' );
	}

	/**
	 * Make the post views column sortable.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function wppv_posts_sortable_column_views( $columns ) {
		$columns['post_views'] = 'post_views';
		return $columns;
	}

	/**
	 * Handle the orderby for post views.
	 *
	 * @param WP_Query $query The query object.
	 * @return void
	 */
	public function wppv_posts_views_orderby( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$orderby = $query->get( 'orderby' );

		if ( 'post_views' === $orderby ) {
			$query->set( 'meta_key', 'entry_views' );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}
}
