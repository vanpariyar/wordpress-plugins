<?php
/**
 * Counter Functions.
 */

class WP_Post_Views_Counter_Functions {
	public $options;
	public $meta_key;
	public $total_views_transient_key;
	public $total_views_transient_expiration;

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

		// add_action( 'wp_head', array( $this, 'counter' ), 10, 1 );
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

	public function wppv_posts_column_views( $columns ) {

		if ( ! empty( $this->options['wppv_api_text_field_0'] ) ) {
			$columns['post_views'] = __( 'Views', 'wp-post-views' );
		}
		return $columns;
	}

	public function wppv_posts_custom_column_views( $column ) {
		$this->options = get_option( 'wppv_api_settings' );
		if ( ! empty( $this->options['wppv_api_text_field_0'] ) ) {
			if ( $column === 'post_views' ) {
				$view_post_meta = get_post_meta( get_the_ID(), 'entry_views', true );
				echo esc_html( $view_post_meta );
			}
		}
	}

	/**
	 * Get the visitor IP address used by the IP filter.
	 *
	 * Only REMOTE_ADDR is read, because request headers such as X-Forwarded-For
	 * can be set to any value by the visitor.
	 *
	 * @return string Public IP address, or an empty string.
	 */
	public function get_ip_address() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) : '';

		/**
		 * Filters the visitor IP address.
		 *
		 * Sites behind a trusted reverse proxy or CDN can return the address from
		 * the header that their proxy sets.
		 *
		 * @param string $ip IP address taken from REMOTE_ADDR.
		 */
		$ip = apply_filters( 'wppv_client_ip', (string) $ip );

		return $this->validate_ip( $ip ) ? $ip : '';
	}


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

	public function counter( $post_id ) {
		$post                = get_post( $post_id );
		$stored_ip_addresses = 0;
		$selected_type       = isset( $this->options['wppv_api_post_checkbox_1'] ) && is_array( $this->options['wppv_api_post_checkbox_1'] ) ? $this->options['wppv_api_post_checkbox_1'] : array();

		// Drafts, private, scheduled and trashed posts are not counted.
		$status = is_object( $post ) ? get_post_status_object( get_post_status( $post ) ) : null;

		if ( $status && $status->public && in_array( $post->post_type, $selected_type ) ) {
			if ( ! empty( $this->options['wppv_api_text_field_1'] ) ) {
				$stored_ip_addresses = get_post_meta( $post->ID, 'view_ip', true );

				$current_ip = $this->get_ip_address();
				if ( $stored_ip_addresses ) {
					if ( ! in_array( $current_ip, $stored_ip_addresses ) ) {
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

	private function count_total_view( $post_type = 'post' ) {
		$total = 0;

		$total = get_transient( $this->total_views_transient_key . $post_type );
		if ( false !== $total ) {
			return $total;
		}

		$total = 0;

		// Published posts only: the cached total is shown to every visitor.
		$arguments         = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		$total_count_query = new WP_Query( $arguments );

		update_meta_cache( 'post', $total_count_query->posts );

		// Read the IDs directly so the current post of the page is left untouched.
		foreach ( $total_count_query->posts as $post_id ) {
			$total += intval( get_post_meta( $post_id, $this->meta_key, true ) );
		}
		set_transient( $this->total_views_transient_key . $post_type, $total, $this->total_views_transient_expiration );

		return $total;
	}

	public function get_total_views( $post_type = 'post' ) {
		return $this->count_total_view( $post_type );
	}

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

		if ( get_the_ID() && in_array( get_post_type( get_the_ID() ), get_post_types() ) ) {
			$localised_array['post_id'] = get_the_ID();
		}

		wp_localize_script(
			'wp-posts-view-script',
			'wp_post_views_ajax_object',
			$localised_array,
		);
	}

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
		// wp_die(); // ajax call must die to avoid trailing 0 in your response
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
