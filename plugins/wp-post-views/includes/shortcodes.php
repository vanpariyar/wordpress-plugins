<?php
/**
 * Shortcodes.
 *
 * @package WP Post Views
 */

add_action( 'init', 'wppv_add_custom_shortcode' );

// The return statements belong to the nested shortcode callbacks, not to this function.
// phpcs:disable Squiz.Commenting.FunctionComment.InvalidReturnVoid
/**
 * Define and register the plugin shortcodes.
 *
 * @return void
 */
function wppv_add_custom_shortcode() {
	// phpcs:enable Squiz.Commenting.FunctionComment.InvalidReturnVoid
	/**
	 * [WPPV-TOTAL-VIEWS]: views of the current post.
	 *
	 * @author Ronak Vanpariya.
	 *
	 * @return string Formatted view count.
	 */
	function wppv_current_post_view_callback() {
		$meta_key       = 'entry_views';
		$view_post_meta = get_post_meta( get_the_ID(), $meta_key, true );
		return esc_html( number_format_i18n( absint( $view_post_meta ) ) );
	}
	if ( ! shortcode_exists( 'WPPV-TOTAL-VIEWS' ) ) {
		add_shortcode( 'WPPV-TOTAL-VIEWS', 'wppv_current_post_view_callback' );
	}

	/**
	 * [WPPV-TOTAL-VIEWS-PER-POST-TYPE]: total views of one post type.
	 *
	 * @author Ronak Vanpariya.
	 *
	 * @param array|string $atts Shortcode attributes. Accepts post_type, default "post".
	 * @return int|string Total views.
	 */
	function wppv_current_post_view_per_post_type_callback( $atts = array() ) {

		$parsed = wp_parse_args(
			$atts,
			array(
				'post_type' => 'post',
			)
		);

		$counter_functions = new WP_Post_Views_Counter_Functions();
		return $counter_functions->get_total_views( $parsed['post_type'] );
	}
	if ( ! shortcode_exists( 'WPPV-TOTAL-VIEWS-PER-POST-TYPE' ) ) {
		add_shortcode( 'WPPV-TOTAL-VIEWS-PER-POST-TYPE', 'wppv_current_post_view_per_post_type_callback' );
	}
}
