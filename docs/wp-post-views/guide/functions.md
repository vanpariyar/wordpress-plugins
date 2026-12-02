# PHP Functions

For theme developers, WP Post Views provides PHP functions and post meta integration to programmatically retrieve or display view counts within your template files.

## Post Meta Key

View counts are stored in standard WordPress post meta under the `entry_views` key:

```php
<?php
$views = get_post_meta( get_the_ID(), 'entry_views', true );
echo esc_html( $views ? $views : '0' );
?>
```

Or via shortcode in a PHP template:

```php
<?php echo do_shortcode( '[WPPV-TOTAL-VIEWS]' ); ?>
```

## Advanced Tracking

The plugin tracks views using a lightweight AJAX endpoint (`wppv_counter`) to ensure compatibility with full-page caching plugins.

![Custom Post Type Views Column](/wp-post-views/screenshot-3.png)
*Tracking views across custom post types (such as WooCommerce Products).*
