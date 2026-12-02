<?php
/**
 * Plugin Name: Social Gallery Block
 * Plugin URI: https://github.com/vanpariyar/gutenberg-instagram-post-grid/
 * Description: Social Gallery Block — is a Gutenberg plugin.
 * Author: Ronak Vanpariya
 * Author URI: https://github.com/vanpariyar
 * Version: 2.2.1
 * License: GPL2+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 *
 * @package CGB
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers all block assets so that they can be enqueued through Gutenberg in
 * the corresponding context.
 */
function gutenberg_instagram_post_grid_block_init() {
	wp_register_style( 
		'gutenberg-instagram-post-grid-style', 
		plugins_url( 'build/instagram/style-index.css', __FILE__ ), 
		array(), 
		'2.2.1' 
	);

	register_block_type( __DIR__ . '/build/instagram', array(
		'render_callback' => 'gutenberg_instagram_post_grid_render_block',
	) );
	register_block_type( __DIR__ . '/build/twitter', array(
		'render_callback' => 'gutenberg_instagram_post_grid_render_twitter_block',
	) );
	register_block_type( __DIR__ . '/build/rss', array(
		'render_callback' => 'gutenberg_instagram_post_grid_render_rss_block',
	) );
}
add_action( 'init', 'gutenberg_instagram_post_grid_block_init' );

/**
 * Check if a URL belongs to a social media domain that needs proxying.
 */
function gutenberg_instagram_post_grid_is_social_domain( $url ) {
	$social_domains = array( 'fbcdn.net', 'instagram.com', 'cdninstagram.com', 'twimg.com', 'twitter.com', 'fb.cdn' );
	$parsed_url = parse_url( $url );
	$host = isset( $parsed_url['host'] ) ? $parsed_url['host'] : '';

	foreach ( $social_domains as $domain ) {
		if ( strpos( $host, $domain ) !== false ) {
			return true;
		}
	}
	return false;
}

/**
 * Build an image URL, proxying social CDN domains to avoid CORS/CORP issues.
 */
function gutenberg_instagram_post_grid_get_image_src( $media_url ) {
	if ( empty( $media_url ) ) {
		return '';
	}

	if ( gutenberg_instagram_post_grid_is_social_domain( $media_url ) ) {
		return add_query_arg( array( 'url' => rawurlencode( $media_url ) ), rest_url( 'instagram-post-grid/v1/proxy-image' ) );
	}

	return $media_url;
}

/**
 * Extract the best image URL from a SimplePie feed item.
 */
function gutenberg_instagram_post_grid_extract_feed_item_image( $item ) {
	$enclosure = $item->get_enclosure();
	if ( $enclosure && $enclosure->get_link() ) {
		return $enclosure->get_link();
	}

	$content = $item->get_content();
	if ( ! $content ) {
		$content = $item->get_description();
	}

	if ( $content && preg_match( '/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $content, $matches ) ) {
		return html_entity_decode( $matches[1], ENT_QUOTES, 'UTF-8' );
	}

	return '';
}

/**
 * Register plugin settings page for Instagram Graph API credentials.
 */
function gutenberg_instagram_post_grid_register_settings_menu() {
	add_options_page(
		__( 'Social Gallery Block', 'gutenberg-instagram-post-grid' ),
		__( 'Social Gallery Block', 'gutenberg-instagram-post-grid' ),
		'manage_options',
		'social-gallery-block-settings',
		'gutenberg_instagram_post_grid_render_settings_page'
	);
}
add_action( 'admin_menu', 'gutenberg_instagram_post_grid_register_settings_menu' );

/**
 * Register Social Gallery Block settings.
 */
function gutenberg_instagram_post_grid_register_settings() {
	register_setting(
		'gutenberg_instagram_post_grid_settings',
		'gutenberg_instagram_post_grid_access_token',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		)
	);

	add_settings_section(
		'gutenberg_instagram_post_grid_instagram_section',
		__( 'Instagram Graph API', 'gutenberg-instagram-post-grid' ),
		'gutenberg_instagram_post_grid_settings_section_cb',
		'social-gallery-block-settings'
	);

	add_settings_field(
		'gutenberg_instagram_post_grid_access_token',
		__( 'Access Token', 'gutenberg-instagram-post-grid' ),
		'gutenberg_instagram_post_grid_access_token_field_cb',
		'social-gallery-block-settings',
		'gutenberg_instagram_post_grid_instagram_section'
	);
}
add_action( 'admin_init', 'gutenberg_instagram_post_grid_register_settings' );

/**
 * Settings section description.
 */
function gutenberg_instagram_post_grid_settings_section_cb() {
	echo '<p>' . esc_html__( 'Instagram blocks unauthenticated scraping for most profiles. Connect an Instagram Graph API user access token for your own account, or use an RSS/JSON feed URL in the block settings.', 'gutenberg-instagram-post-grid' ) . '</p>';
}

/**
 * Render the access token field.
 */
function gutenberg_instagram_post_grid_access_token_field_cb() {
	$token = get_option( 'gutenberg_instagram_post_grid_access_token', '' );
	printf(
		'<input type="password" name="gutenberg_instagram_post_grid_access_token" value="%s" class="regular-text" autocomplete="off" />',
		esc_attr( $token )
	);
	echo '<p class="description">' . esc_html__( 'Optional. Used when the Instagram block Data Source is set to Instagram Graph API (or when matching the connected username).', 'gutenberg-instagram-post-grid' ) . '</p>';
}

/**
 * Render the Social Gallery Block settings page.
 */
function gutenberg_instagram_post_grid_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'Social Gallery Block Settings', 'gutenberg-instagram-post-grid' ); ?></h1>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'gutenberg_instagram_post_grid_settings' );
			do_settings_sections( 'social-gallery-block-settings' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}

/**
 * Format large numbers for social display.
 */
function gutenberg_instagram_post_grid_format_number( $x ) {
	if ( ! is_numeric( $x ) ) {
		return $x;
	}
	if ( $x < 9999 ) {
		return $x;
	}
	if ( $x < 1000000 ) {
		return round( $x / 1000 ) . 'K';
	}
	if ( $x < 10000000 ) {
		return number_format( $x / 1000000, 2 ) . 'M';
	}
	if ( $x < 1000000000 ) {
		return round( $x / 1000000 ) . 'M';
	}
	if ( $x < 1000000000000 ) {
		return round( $x / 1000000000 ) . 'B';
	}
	return '1T+';
}

/**
 * Render callback for the RSS block.
 */
function gutenberg_instagram_post_grid_render_rss_block( $attributes ) {
	$url = isset( $attributes['url'] ) ? $attributes['url'] : '';
	$count = isset( $attributes['count'] ) ? (int) $attributes['count'] : 6;
	$columns = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 3;

	if ( empty( $url ) ) {
		return is_admin() ? '<p>' . __( 'Please provide an RSS feed URL.', 'gutenberg-instagram-post-grid' ) . '</p>' : '';
	}

	$feed = fetch_feed( $url );

	if ( is_wp_error( $feed ) ) {
		return '<p>' . sprintf( __( 'Error: %s', 'gutenberg-instagram-post-grid' ), esc_html( $feed->get_error_message() ) ) . '</p>';
	}

	$items = $feed->get_items( 0, $count );

	if ( empty( $items ) ) {
		return '<p>' . __( 'No items found in feed.', 'gutenberg-instagram-post-grid' ) . '</p>';
	}

	wp_enqueue_style( 'gutenberg-instagram-post-grid-style' );

	ob_start();
	?>
	<div class="wp-block-vanpariyar-rss-post-grid">
		<figure class="wp-block-gallery columns-<?php echo esc_attr( $columns ); ?> is-cropped">
			<ul class="blocks-gallery-grid">
				<?php foreach ( $items as $item ) : 
					$media_url = gutenberg_instagram_post_grid_extract_feed_item_image( $item );
					$image_url = gutenberg_instagram_post_grid_get_image_src( $media_url );
					?>
					<li class="blocks-gallery-item">
						<figure>
							<a href="<?php echo esc_url( $item->get_permalink() ); ?>" 
							   target="_blank" 
							   rel="noopener noreferrer" 
							   class="<?php echo ! $image_url ? 'rss-item-link-no-image' : ''; ?>">
								<?php if ( $image_url ) : ?>
									<img src="<?php echo esc_url( $image_url ); ?>" alt="" title="<?php echo esc_attr( $item->get_title() ); ?>" />
								<?php else : ?>
									<div class="rss-item-title">
										<?php echo esc_html( $item->get_title() ); ?>
									</div>
								<?php endif; ?>
							</a>
						</figure>
					</li>
				<?php endforeach; ?>
			</ul>
		</figure>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Render callback for the Twitter block.
 */
function gutenberg_instagram_post_grid_render_twitter_block( $attributes ) {
	$username = isset( $attributes['username'] ) ? $attributes['username'] : '';
	$count = isset( $attributes['count'] ) ? (int) $attributes['count'] : 6;
	$columns = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 3;

	if ( empty( $username ) ) {
		return is_admin() ? '<p>' . __( 'Please provide a Twitter username.', 'gutenberg-instagram-post-grid' ) . '</p>' : '';
	}

	$tweets = gutenberg_instagram_post_grid_fetch_twitter( $username );

	if ( is_wp_error( $tweets ) ) {
		return '<p>' . sprintf( __( 'Error: %s', 'gutenberg-instagram-post-grid' ), esc_html( $tweets->get_error_message() ) ) . '</p>';
	}

	$tweets = array_slice( $tweets, 0, $count );

	if ( empty( $tweets ) ) {
		return '<p>' . __( 'No tweets found.', 'gutenberg-instagram-post-grid' ) . '</p>';
	}

	wp_enqueue_style( 'gutenberg-instagram-post-grid-style' );

	ob_start();
	?>
	<div class="wp-block-vanpariyar-twitter-post-grid">
		<figure class="wp-block-gallery columns-<?php echo esc_attr( $columns ); ?> is-cropped">
			<ul class="blocks-gallery-grid">
				<?php foreach ( $tweets as $tweet ) : 
					$media_url = isset( $tweet['media_url'] ) ? $tweet['media_url'] : '';
					if ( ! $media_url ) continue;
					$proxy_url = add_query_arg( array( 'url' => rawurlencode($media_url) ), rest_url( 'instagram-post-grid/v1/proxy-image' ) );
					?>
					<li class="blocks-gallery-item">
						<figure>
							<a href="<?php echo esc_url( $tweet['url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<img src="<?php echo esc_url( $proxy_url ); ?>" alt="" title="<?php echo esc_attr( $tweet['text'] ); ?>" />
							</a>
						</figure>
					</li>
				<?php endforeach; ?>
			</ul>
		</figure>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Fetch Twitter data using the syndication API workaround.
 */
function gutenberg_instagram_post_grid_fetch_twitter( $username ) {
	$transient_key = 'twitter_grid_' . md5( $username );
	$cached_data = get_transient( $transient_key );
	if ( $cached_data !== false ) {
		return $cached_data;
	}

	$url = "https://syndication.twitter.com/srv/timeline-profile/screen-name/$username";

	$response = wp_remote_get( $url, array(
		'timeout' => 20,
		'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
	) );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$html = wp_remote_retrieve_body( $response );
	if ( empty( $html ) ) {
		return new WP_Error( 'empty_response', 'Empty response from Twitter' );
	}

	// Extract JSON from __NEXT_DATA__ script tag
	if ( preg_match( '/<script id="__NEXT_DATA__" type="application\/json">(.*?)<\/script>/', $html, $matches ) ) {
		$json_data = json_decode( $matches[1], true );
		$tweets_raw = isset( $json_data['props']['pageProps']['timeline']['entries'] ) ? $json_data['props']['pageProps']['timeline']['entries'] : array();

		$tweets = array();
		foreach ( $tweets_raw as $entry ) {
			if ( ! isset( $entry['content']['tweet'] ) ) continue;

			$tweet_data = $entry['content']['tweet'];
			$media = isset( $tweet_data['entities']['media'][0] ) ? $tweet_data['entities']['media'][0] : null;

			if ( $media ) {
				$tweets[] = array(
					'id' => $tweet_data['id_str'],
					'text' => $tweet_data['full_text'],
					'url' => "https://twitter.com/$username/status/" . $tweet_data['id_str'],
					'media_url' => $media['media_url_https'],
				);
			}
		}

		set_transient( $transient_key, $tweets, HOUR_IN_SECONDS );
		return $tweets;
	}

	return new WP_Error( 'parse_error', 'Could not parse Twitter timeline' );
}

/**
 * Register the REST API endpoint for Instagram data.
 */
function gutenberg_instagram_post_grid_register_rest_route() {
	register_rest_route( 'instagram-post-grid/v1', '/fetch', array(
		'methods'  => 'GET',
		'callback' => 'gutenberg_instagram_post_grid_fetch_data',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'args'     => array(
			'username'    => array(
				'required'          => false,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'source_type' => array(
				'required'          => false,
				'default'           => 'username',
				'sanitize_callback' => 'sanitize_key',
			),
			'feed_url'    => array(
				'required'          => false,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			),
			'refresh'     => array(
				'required' => false,
				'default'  => false,
			),
		),
	) );

	register_rest_route( 'instagram-post-grid/v1', '/proxy-image', array(
		'methods'  => 'GET',
		'callback' => 'gutenberg_instagram_post_grid_proxy_image',
		'permission_callback' => '__return_true',
		'args'     => array(
			'url' => array(
				'required' => true,
			),
		),
	) );
}
add_action( 'rest_api_init', 'gutenberg_instagram_post_grid_register_rest_route' );

/**
 * Proxy Instagram images to avoid CORS/CORP issues.
 */
function gutenberg_instagram_post_grid_proxy_image( $request ) {
	$url = '';
	if ( $request instanceof WP_REST_Request ) {
		$url = $request->get_param( 'url' );

		// Fallback for cases where REST parser did not capture full signed URL
		if ( ( empty( $url ) || strpos( $url, 'http' ) === false ) && isset( $_SERVER['REQUEST_URI'] ) ) {
			$full_uri = $_SERVER['REQUEST_URI'];
			$query_pos = strpos( $full_uri, 'url=' );
			if ( $query_pos !== false ) {
				$url = substr( $full_uri, $query_pos + 4 );
			}
		}
	} else {
		$url = $request;
	}

	if ( empty( $url ) ) {
		return new WP_Error( 'empty_url', 'URL is empty', array( 'status' => 400 ) );
	}

	// Recursively decode URL in case of single/double/triple encoding
	while ( strpos( $url, 'http%3A' ) === 0 || strpos( $url, 'https%3A' ) === 0 || strpos( $url, 'http%3a' ) === 0 || strpos( $url, 'https%3a' ) === 0 ) {
		$url = rawurldecode( $url );
	}

	// Basic security check: only proxy from known Social Media domains
	$allowed_domains = array( 'fbcdn.net', 'instagram.com', 'cdninstagram.com', 'twimg.com', 'twitter.com', 'fb.cdn' );

	// Add current site domain to allowed domains
	$site_url = get_site_url();
	$site_domain = parse_url( $site_url, PHP_URL_HOST );
	if ( $site_domain ) {
		$allowed_domains[] = $site_domain;
	}

	$allowed_domains = apply_filters( 'gutenberg_instagram_post_grid_allowed_proxy_domains', $allowed_domains );

	$parsed_url = parse_url( $url );
	$host = isset( $parsed_url['host'] ) ? $parsed_url['host'] : '';

	$is_allowed = false;
	foreach ( $allowed_domains as $domain ) {
		if ( strpos( $host, $domain ) !== false ) {
			$is_allowed = true;
			break;
		}
	}

	if ( ! $is_allowed ) {
		return new WP_Error( 'disallowed_url', 'URL not allowed: ' . esc_html( $host ), array( 'status' => 403 ) );
	}

	$referer = 'https://www.instagram.com/';
	if ( strpos( $host, 'twimg.com' ) !== false || strpos( $host, 'twitter.com' ) !== false ) {
		$referer = 'https://twitter.com/';
	}

	$response = wp_remote_get( $url, array(
		'timeout'    => 60,
		'sslverify'  => false,
		'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
		'headers'    => array(
			'Referer' => $referer,
		),
	) );

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'fetch_error', $response->get_error_message(), array( 'status' => 500 ) );
	}

	$status = wp_remote_retrieve_response_code( $response );
	if ( $status !== 200 ) {
		return new WP_Error( 'fetch_error', 'Proxy failed. Remote server returned status ' . $status, array( 'status' => $status ) );
	}

	$content_type = wp_remote_retrieve_header( $response, 'content-type' );
	$body = wp_remote_retrieve_body( $response );

	if ( empty( $body ) ) {
		return new WP_Error( 'empty_body', 'Image body is empty', array( 'status' => 500 ) );
	}

	// Clean any previous output to avoid corrupted images
	if ( ( $request instanceof WP_REST_Request ) ) {
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		if ( ! $content_type ) {
			$content_type = 'image/jpeg';
		}

		header( 'Content-Type: ' . $content_type );
		header( 'Content-Length: ' . strlen( $body ) );
		header( 'Cache-Control: public, max-age=86400' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'X-Content-Type-Options: nosniff' );

		echo $body;
		exit;
	}

	return $body;
}

/**
 * Normalize a single Instagram post edge structure.
 */
function gutenberg_instagram_post_grid_make_edge( $id, $shortcode, $display_url, $caption_text = '', $permalink = '' ) {
	if ( empty( $permalink ) && ! empty( $shortcode ) ) {
		$permalink = sprintf( 'https://www.instagram.com/p/%s/', rawurlencode( $shortcode ) );
	}

	return array(
		'node' => array(
			'id'          => (string) $id,
			'shortcode'   => (string) $shortcode,
			'code'        => (string) $shortcode,
			'permalink'   => (string) $permalink,
			'display_url' => (string) $display_url,
			'display_uri' => (string) $display_url,
			'caption'     => array( 'text' => (string) $caption_text ),
		),
	);
}

/**
 * Build the normalized GraphQL-shaped payload expected by the block and PHP renderer.
 */
function gutenberg_instagram_post_grid_build_response( $username, $follower_count, $normalized_edges ) {
	return json_decode( json_encode( array(
		'graphql' => array(
			'user' => array(
				'username'                     => (string) $username,
				'edge_followed_by'             => array(
					'count' => (int) $follower_count,
				),
				'follower_count'               => (int) $follower_count,
				'edge_owner_to_timeline_media' => array(
					'edges' => array_values( $normalized_edges ),
				),
			),
		),
	) ) );
}

/**
 * Extract an Instagram shortcode from a post or reel permalink.
 */
function gutenberg_instagram_post_grid_extract_shortcode( $permalink ) {
	if ( empty( $permalink ) ) {
		return '';
	}

	if ( preg_match( '~instagram\.com/(?:p|reel|tv)/([^/?#]+)~i', $permalink, $matches ) ) {
		return $matches[1];
	}

	return '';
}

/**
 * Fetch Instagram posts from the official Instagram Graph API using a saved access token.
 */
function gutenberg_instagram_post_grid_fetch_from_graph_api( $access_token, $requested_username = '' ) {
	if ( empty( $access_token ) ) {
		return new WP_Error(
			'missing_access_token',
			__( 'No Instagram Graph API access token configured. Add one under Settings -> Social Gallery Block.', 'gutenberg-instagram-post-grid' ),
			array( 'status' => 400 )
		);
	}

	$profile_url = add_query_arg(
		array(
			'fields'       => 'id,username,followers_count',
			'access_token' => $access_token,
		),
		'https://graph.instagram.com/me'
	);

	$profile_res = wp_remote_get( $profile_url, array( 'timeout' => 20 ) );
	if ( is_wp_error( $profile_res ) ) {
		return new WP_Error( 'graph_api_error', $profile_res->get_error_message(), array( 'status' => 500 ) );
	}

	$profile_body = json_decode( wp_remote_retrieve_body( $profile_res ), true );
	if ( isset( $profile_body['error']['message'] ) ) {
		return new WP_Error( 'graph_api_error', $profile_body['error']['message'], array( 'status' => 400 ) );
	}

	$api_username   = isset( $profile_body['username'] ) ? $profile_body['username'] : $requested_username;
	$follower_count = isset( $profile_body['followers_count'] ) ? (int) $profile_body['followers_count'] : 0;

	$media_url = add_query_arg(
		array(
			'fields'       => 'id,caption,media_type,media_url,thumbnail_url,permalink',
			'limit'        => 25,
			'access_token' => $access_token,
		),
		'https://graph.instagram.com/me/media'
	);

	$media_res = wp_remote_get( $media_url, array( 'timeout' => 20 ) );
	if ( is_wp_error( $media_res ) ) {
		return new WP_Error( 'graph_api_error', $media_res->get_error_message(), array( 'status' => 500 ) );
	}

	$media_body = json_decode( wp_remote_retrieve_body( $media_res ), true );
	if ( isset( $media_body['error']['message'] ) ) {
		return new WP_Error( 'graph_api_error', $media_body['error']['message'], array( 'status' => 400 ) );
	}

	$items            = isset( $media_body['data'] ) && is_array( $media_body['data'] ) ? $media_body['data'] : array();
	$normalized_edges = array();

	foreach ( $items as $item ) {
		$media_type  = isset( $item['media_type'] ) ? $item['media_type'] : '';
		$display_url = ( 'VIDEO' === $media_type && ! empty( $item['thumbnail_url'] ) )
			? $item['thumbnail_url']
			: ( isset( $item['media_url'] ) ? $item['media_url'] : '' );

		if ( empty( $display_url ) ) {
			continue;
		}

		$permalink = isset( $item['permalink'] ) ? $item['permalink'] : '';
		$shortcode = gutenberg_instagram_post_grid_extract_shortcode( $permalink );

		$normalized_edges[] = gutenberg_instagram_post_grid_make_edge(
			isset( $item['id'] ) ? $item['id'] : '',
			$shortcode,
			$display_url,
			isset( $item['caption'] ) ? $item['caption'] : '',
			$permalink
		);
	}

	if ( empty( $normalized_edges ) ) {
		return new WP_Error( 'no_posts', __( 'No media items returned by the Instagram Graph API.', 'gutenberg-instagram-post-grid' ), array( 'status' => 200 ) );
	}

	return gutenberg_instagram_post_grid_build_response( $api_username, $follower_count, $normalized_edges );
}

/**
 * Fetch Instagram posts from an RSS, Atom, or JSON Feed URL.
 */
function gutenberg_instagram_post_grid_fetch_from_feed( $feed_url, $username = '' ) {
	if ( empty( $feed_url ) || ! wp_http_validate_url( $feed_url ) ) {
		return new WP_Error(
			'invalid_feed_url',
			__( 'Please provide a valid RSS or JSON feed URL.', 'gutenberg-instagram-post-grid' ),
			array( 'status' => 400 )
		);
	}

	$response = wp_remote_get(
		$feed_url,
		array(
			'timeout'    => 20,
			'user-agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'feed_fetch_error', $response->get_error_message(), array( 'status' => 500 ) );
	}

	$status_code  = wp_remote_retrieve_response_code( $response );
	$content_type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
	$body         = wp_remote_retrieve_body( $response );

	if ( $status_code >= 400 ) {
		return new WP_Error(
			'feed_http_error',
			sprintf( __( 'Feed URL returned HTTP %d.', 'gutenberg-instagram-post-grid' ), (int) $status_code ),
			array( 'status' => 502 )
		);
	}

	$normalized_edges = array();
	$trimmed_body     = ltrim( (string) $body );

	// Support JSON Feed (v1/v1.1) and RSS-Bridge JSON output.
	if ( strpos( $content_type, 'json' ) !== false || strpos( $trimmed_body, '{' ) === 0 ) {
		$json = json_decode( $body, true );
		if ( isset( $json['items'] ) && is_array( $json['items'] ) ) {
			foreach ( $json['items'] as $idx => $item ) {
				$display_url = '';
				if ( ! empty( $item['image'] ) ) {
					$display_url = $item['image'];
				} elseif ( ! empty( $item['banner_image'] ) ) {
					$display_url = $item['banner_image'];
				} elseif ( ! empty( $item['attachments'][0]['url'] ) ) {
					$display_url = $item['attachments'][0]['url'];
				} elseif ( ! empty( $item['content_html'] ) && preg_match( '/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $item['content_html'], $matches ) ) {
					$display_url = html_entity_decode( $matches[1], ENT_QUOTES, 'UTF-8' );
				}

				if ( empty( $display_url ) ) {
					continue;
				}

				$permalink = isset( $item['url'] ) ? $item['url'] : ( isset( $item['external_url'] ) ? $item['external_url'] : '' );
				$shortcode = gutenberg_instagram_post_grid_extract_shortcode( $permalink );
				$caption   = isset( $item['title'] ) ? $item['title'] : ( isset( $item['content_text'] ) ? $item['content_text'] : '' );

				$normalized_edges[] = gutenberg_instagram_post_grid_make_edge(
					isset( $item['id'] ) ? $item['id'] : (string) $idx,
					$shortcode,
					$display_url,
					$caption,
					$permalink
				);
			}
		}
	}

	// Fallback to WordPress SimplePie RSS/Atom parser.
	if ( empty( $normalized_edges ) ) {
		$feed = fetch_feed( $feed_url );
		if ( is_wp_error( $feed ) ) {
			return new WP_Error( 'feed_parse_error', $feed->get_error_message(), array( 'status' => 400 ) );
		}

		$items = $feed->get_items( 0, 25 );
		foreach ( $items as $idx => $item ) {
			$display_url = gutenberg_instagram_post_grid_extract_feed_item_image( $item );
			if ( empty( $display_url ) ) {
				continue;
			}

			$permalink = (string) $item->get_permalink();
			$shortcode = gutenberg_instagram_post_grid_extract_shortcode( $permalink );

			$normalized_edges[] = gutenberg_instagram_post_grid_make_edge(
				(string) $item->get_id() ? $item->get_id() : (string) $idx,
				$shortcode,
				$display_url,
				(string) $item->get_title(),
				$permalink
			);
		}
	}

	if ( empty( $normalized_edges ) ) {
		return new WP_Error(
			'no_feed_images',
			__( 'No image posts were found in the provided RSS or JSON feed.', 'gutenberg-instagram-post-grid' ),
			array( 'status' => 200 )
		);
	}

	return gutenberg_instagram_post_grid_build_response( $username, 0, $normalized_edges );
}

/**
 * Fetch Instagram data from a public profile page (best-effort; blocked when Instagram requires login).
 */
function gutenberg_instagram_post_grid_fetch_public_profile( $username ) {
	$url = sprintf( 'https://www.instagram.com/%s/', rawurlencode( $username ) );

	$response = wp_remote_get( $url, array(
		'timeout'   => 20,
		'sslverify' => false,
		'headers'   => array(
			'user-agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
			'accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
			'accept-language' => 'en-US,en;q=0.5',
			'sec-fetch-dest'  => 'document',
			'sec-fetch-mode'  => 'navigate',
			'sec-fetch-site'  => 'none',
			'sec-fetch-user'  => '?1',
		),
	) );

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'fetch_error', $response->get_error_message(), array( 'status' => 500 ) );
	}

	$status_code = wp_remote_retrieve_response_code( $response );
	$html        = wp_remote_retrieve_body( $response );

	if ( 404 === $status_code ) {
		return new WP_Error( 'not_found', sprintf( __( 'Instagram account "%s" was not found.', 'gutenberg-instagram-post-grid' ), esc_html( $username ) ), array( 'status' => 404 ) );
	}

	if ( in_array( (int) $status_code, array( 401, 403, 429 ), true ) ) {
		return new WP_Error(
			'instagram_blocked',
			sprintf(
				__( 'Instagram blocked or rate-limited this server request (HTTP %d). Switch Data Source to Instagram Graph API (Settings -> Social Gallery Block) or use an RSS/JSON Feed URL.', 'gutenberg-instagram-post-grid' ),
				(int) $status_code
			),
			array( 'status' => 502 )
		);
	}

	if ( empty( $html ) ) {
		return new WP_Error( 'empty_response', __( 'Empty response from Instagram.', 'gutenberg-instagram-post-grid' ), array( 'status' => 500 ) );
	}

	$follower_count = 0;
	$edges          = array();
	$is_private     = false;
	$user_found     = false;

	$search_tree = function( $item ) use ( &$search_tree, &$follower_count, &$edges, &$is_private, &$user_found ) {
		if ( ! is_array( $item ) ) {
			return;
		}

		if ( isset( $item['is_private'] ) ) {
			$is_private = (bool) $item['is_private'];
		}
		if ( isset( $item['follower_count'] ) && is_numeric( $item['follower_count'] ) ) {
			$follower_count = (int) $item['follower_count'];
			$user_found     = true;
		}
		foreach ( array( 'polaris_ordered_timeline_connection', 'xdt_api__v1__feed__user_timeline_graphql_connection', 'edge_owner_to_timeline_media' ) as $key ) {
			if ( isset( $item[ $key ]['edges'] ) && is_array( $item[ $key ]['edges'] ) && ! empty( $item[ $key ]['edges'] ) ) {
				$edges      = $item[ $key ]['edges'];
				$user_found = true;
			}
		}
		foreach ( $item as $val ) {
			$search_tree( $val );
		}
	};

	// 1. Search embedded JSON in <script type="application/json" ... data-sjs> tags
	if ( preg_match_all( '/<script type=[\"\\\']application\/json[\"\\\'][^>]*data-sjs>(.*?)<\/script>/is', $html, $matches ) ) {
		foreach ( $matches[1] as $script_content ) {
			if ( strpos( $script_content, 'xig_user_by_username' ) !== false || strpos( $script_content, 'polaris_ordered_timeline_connection' ) !== false || strpos( $script_content, 'xdt_api__v1__feed__user_timeline' ) !== false ) {
				$json = json_decode( $script_content, true );
				if ( $json ) {
					$search_tree( $json );
				}
			}
		}
	}

	// 2. Fallback: window._sharedData
	if ( empty( $edges ) && preg_match( '/window\._sharedData\s*=\s*({.+?});<\/script>/s', $html, $matches ) ) {
		$json = json_decode( $matches[1], true );
		if ( $json ) {
			$search_tree( $json );
		}
	}

	if ( ! $user_found && empty( $edges ) ) {
		if ( strpos( $html, 'is_logged_out_user' ) !== false || strpos( $html, 'accounts/login' ) !== false || strpos( $html, 'PolarisLoggedOut' ) !== false ) {
			return new WP_Error(
				'login_required',
				sprintf(
					__( 'Instagram now requires login to load posts for "@%s" from unauthenticated server requests. Switch Data Source to Instagram Graph API (Settings -> Social Gallery Block) or use an RSS/JSON Feed URL.', 'gutenberg-instagram-post-grid' ),
					esc_html( $username )
				),
				array( 'status' => 502 )
			);
		}

		return new WP_Error( 'no_user_data', sprintf( __( 'Could not find Instagram data for "%s". The account may be restricted or does not exist.', 'gutenberg-instagram-post-grid' ), esc_html( $username ) ), array( 'status' => 404 ) );
	}

	if ( $is_private && empty( $edges ) ) {
		return new WP_Error( 'private_account', sprintf( __( 'The Instagram account "%s" is private. Only public accounts can be displayed.', 'gutenberg-instagram-post-grid' ), esc_html( $username ) ), array( 'status' => 403 ) );
	}

	$normalized_edges = array();
	foreach ( $edges as $edge ) {
		$node = isset( $edge['node'] ) ? $edge['node'] : $edge;
		$shortcode = isset( $node['code'] ) ? $node['code'] : ( isset( $node['shortcode'] ) ? $node['shortcode'] : '' );
		$display_url = isset( $node['display_uri'] ) ? $node['display_uri'] : ( isset( $node['display_url'] ) ? $node['display_url'] : '' );

		if ( ! $shortcode || ! $display_url ) {
			continue;
		}

		$caption_text = '';
		if ( isset( $node['caption']['text'] ) ) {
			$caption_text = (string) $node['caption']['text'];
		} elseif ( isset( $node['edge_media_to_caption']['edges'][0]['node']['text'] ) ) {
			$caption_text = (string) $node['edge_media_to_caption']['edges'][0]['node']['text'];
		}

		$normalized_edges[] = gutenberg_instagram_post_grid_make_edge(
			isset( $node['id'] ) ? $node['id'] : ( isset( $node['pk'] ) ? $node['pk'] : '' ),
			$shortcode,
			$display_url,
			$caption_text
		);
	}

	if ( empty( $normalized_edges ) ) {
		return new WP_Error( 'no_posts', sprintf( __( 'No public posts found for Instagram account "%s".', 'gutenberg-instagram-post-grid' ), esc_html( $username ) ), array( 'status' => 200 ) );
	}

	return gutenberg_instagram_post_grid_build_response( $username, $follower_count, $normalized_edges );
}

/**
 * Fetch Instagram data across supported sources (public profile, Graph API token, or RSS/JSON feed).
 */
function gutenberg_instagram_post_grid_fetch_data( $request ) {
	if ( $request instanceof WP_REST_Request ) {
		$username    = $request->get_param( 'username' );
		$source_type = $request->get_param( 'source_type' );
		$feed_url    = $request->get_param( 'feed_url' );
		$refresh     = (bool) $request->get_param( 'refresh' );
	} elseif ( is_array( $request ) ) {
		$username    = isset( $request['username'] ) ? $request['username'] : '';
		$source_type = isset( $request['source_type'] ) ? $request['source_type'] : 'username';
		$feed_url    = isset( $request['feed_url'] ) ? $request['feed_url'] : '';
		$refresh     = ! empty( $request['refresh'] );
	} else {
		$username    = $request;
		$source_type = 'username';
		$feed_url    = '';
		$refresh     = false;
	}

	$username    = ltrim( trim( (string) $username ), '@' );
	$feed_url    = trim( (string) $feed_url );
	$source_type = in_array( $source_type, array( 'username', 'graph_api', 'feed' ), true ) ? $source_type : 'username';

	$access_token = apply_filters(
		'gutenberg_instagram_post_grid_access_token',
		trim( (string) get_option( 'gutenberg_instagram_post_grid_access_token', '' ) )
	);

	if ( 'feed' === $source_type || ( empty( $username ) && ! empty( $feed_url ) ) ) {
		$cache_identity = 'feed:' . $feed_url;
	} elseif ( 'graph_api' === $source_type ) {
		$cache_identity = 'graph:' . md5( $access_token );
	} else {
		if ( empty( $username ) ) {
			return new WP_Error( 'empty_username', __( 'Please provide an Instagram username.', 'gutenberg-instagram-post-grid' ), array( 'status' => 400 ) );
		}
		$cache_identity = 'user:' . strtolower( $username ) . ':' . md5( $access_token );
	}

	$transient_key = 'insta_grid_v4_' . md5( $cache_identity );

	if ( $refresh ) {
		delete_transient( $transient_key );
	} else {
		$cached_data = get_transient( $transient_key );
		if ( false !== $cached_data ) {
			return ( $request instanceof WP_REST_Request ) ? rest_ensure_response( $cached_data ) : $cached_data;
		}
	}

	if ( 'feed' === $source_type || ( empty( $username ) && ! empty( $feed_url ) ) ) {
		$final_data = gutenberg_instagram_post_grid_fetch_from_feed( $feed_url, $username );
	} elseif ( 'graph_api' === $source_type ) {
		$final_data = gutenberg_instagram_post_grid_fetch_from_graph_api( $access_token, $username );
	} else {
		$final_data = null;
		// If a Graph API token is saved and matches the requested username, prefer the official API.
		if ( ! empty( $access_token ) ) {
			$graph_data = gutenberg_instagram_post_grid_fetch_from_graph_api( $access_token, $username );
			if ( ! is_wp_error( $graph_data ) && isset( $graph_data->graphql->user->username ) && 0 === strcasecmp( $graph_data->graphql->user->username, $username ) ) {
				$final_data = $graph_data;
			}
		}

		if ( null === $final_data ) {
			$final_data = gutenberg_instagram_post_grid_fetch_public_profile( $username );
		}
	}

	if ( is_wp_error( $final_data ) ) {
		return $final_data;
	}

	set_transient( $transient_key, $final_data, HOUR_IN_SECONDS );

	return ( $request instanceof WP_REST_Request ) ? rest_ensure_response( $final_data ) : $final_data;
}

/**
 * Render callback for the Instagram block.
 */
function gutenberg_instagram_post_grid_render_block( $attributes ) {
	$atts = array(
		'sourceType'    => isset( $attributes['sourceType'] ) ? $attributes['sourceType'] : 'username',
		'username'      => isset( $attributes['userName'] ) ? $attributes['userName'] : ( isset( $attributes['username'] ) ? $attributes['username'] : '' ),
		'feedUrl'       => isset( $attributes['feedUrl'] ) ? $attributes['feedUrl'] : '',
		'columns'       => isset( $attributes['column'] ) ? $attributes['column'] : ( isset( $attributes['columns'] ) ? $attributes['columns'] : 4 ),
		'count'         => isset( $attributes['postCount'] ) ? $attributes['postCount'] : ( isset( $attributes['count'] ) ? $attributes['count'] : 12 ),
		'cropped'       => ( isset( $attributes['isCroped'] ) && ! $attributes['isCroped'] ) ? 'no' : 'yes',
		'showFollowers' => isset( $attributes['showFollowers'] ) ? (bool) $attributes['showFollowers'] : false,
	);

	return gutenberg_instagram_post_grid_render_gallery( $atts );
}

/**
 * Shared rendering function for both block and shortcode.
 */
function gutenberg_instagram_post_grid_render_gallery( $atts ) {
	$source_type = isset( $atts['sourceType'] ) ? $atts['sourceType'] : 'username';
	$feed_url    = isset( $atts['feedUrl'] ) ? $atts['feedUrl'] : '';

	if ( 'username' === $source_type && empty( $atts['username'] ) && empty( $feed_url ) ) {
		return is_admin() ? '<p>' . __( 'Please provide an Instagram username.', 'gutenberg-instagram-post-grid' ) . '</p>' : '';
	}

	if ( 'feed' === $source_type && empty( $feed_url ) ) {
		return is_admin() ? '<p>' . __( 'Please provide an RSS or JSON feed URL.', 'gutenberg-instagram-post-grid' ) . '</p>' : '';
	}

	$data = gutenberg_instagram_post_grid_fetch_data( array(
		'username'    => isset( $atts['username'] ) ? $atts['username'] : '',
		'source_type' => $source_type,
		'feed_url'    => $feed_url,
	) );

	if ( is_wp_error( $data ) ) {
		$error_message = $data->get_error_message();
		return '<p>' . sprintf( __( 'Error: %s', 'gutenberg-instagram-post-grid' ), esc_html( $error_message ) ) . '</p>';
	}

	$user = isset( $data->graphql->user ) ? $data->graphql->user : null;

	if ( ! $user ) {
		return '<p>' . __( 'No Instagram data found.', 'gutenberg-instagram-post-grid' ) . '</p>';
	}

	$media = isset( $user->edge_owner_to_timeline_media->edges ) ? $user->edge_owner_to_timeline_media->edges : array();
	$media = array_slice( $media, 0, (int) $atts['count'] );

	if ( empty( $media ) ) {
		return '<p>' . __( 'No posts found for this user.', 'gutenberg-instagram-post-grid' ) . '</p>';
	}

	// Enqueue styles
	wp_enqueue_style( 'gutenberg-instagram-post-grid-style' );

	$columns = (int) $atts['columns'];
	$is_cropped = $atts['cropped'] === 'yes';
	$show_followers = isset( $atts['showFollowers'] ) ? $atts['showFollowers'] : false;

	ob_start();
	?>
	<div class="wp-block-vanpariyar-instagram-post-grid">
		<?php if ( $show_followers && isset( $user->edge_followed_by->count ) && (int) $user->edge_followed_by->count > 0 ) : ?>
			<div class="instagram-follower-count">
				<?php echo sprintf( 
					/* translators: %s: follower count */
					__( 'Followers: %s', 'gutenberg-instagram-post-grid' ), 
					esc_html( gutenberg_instagram_post_grid_format_number( $user->edge_followed_by->count ) ) 
				); ?>
			</div>
		<?php endif; ?>

		<figure class="wp-block-gallery columns-<?php echo esc_attr( $columns ); ?> <?php echo $is_cropped ? 'is-cropped' : ''; ?>">
			<ul class="blocks-gallery-grid">
				<?php foreach ( $media as $post ) : 
					$node = $post->node;
					$display_url = isset( $node->display_url ) ? $node->display_url : ( isset( $node->display_uri ) ? $node->display_uri : '' );
					$shortcode = isset( $node->shortcode ) ? $node->shortcode : ( isset( $node->code ) ? $node->code : '' );
					$permalink = ! empty( $node->permalink )
						? $node->permalink
						: ( $shortcode ? 'https://www.instagram.com/p/' . rawurlencode( $shortcode ) . '/' : '#' );
					$image_url = gutenberg_instagram_post_grid_get_image_src( $display_url );
					?>
					<li class="blocks-gallery-item">
						<figure>
							<a href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer">
								<img src="<?php echo esc_url( $image_url ); ?>" alt="" />
							</a>
						</figure>
					</li>
				<?php endforeach; ?>
			</ul>
		</figure>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Shortcode to display Instagram post grid.
 */
function gutenberg_instagram_post_grid_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'username'      => '',
		'source'        => 'username',
		'feed_url'      => '',
		'columns'       => 4,
		'count'         => 12,
		'cropped'       => 'yes',
		'showFollowers' => false,
	), $atts, 'instagram_post_grid' );

	$atts['sourceType']    = $atts['source'];
	$atts['feedUrl']       = $atts['feed_url'];
	$atts['showFollowers'] = (bool) $atts['showFollowers'];

	return gutenberg_instagram_post_grid_render_gallery( $atts );
}
add_shortcode( 'instagram_post_grid', 'gutenberg_instagram_post_grid_shortcode' );
