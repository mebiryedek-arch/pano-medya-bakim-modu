<?php
/**
 * Plugin Name: Pano Medya Web Tasarımı
 * Description: Pano Medya sinematik ana sayfa tasarımını kısa kodla WordPress sayfalarına ekler. Çekim Takip bağlantısını içerir.
 * Version: 1.0.0
 * Author: Pano Medya
 * Text Domain: pano-medya
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Pano_Medya_Web_Plugin {
    const VERSION = '1.0.0';
    public function __construct() {
        add_shortcode( 'pano_medya', array( $this, 'render_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
    }
    public function register_assets() {
        $base = plugin_dir_url( __FILE__ );
        wp_register_style( 'pano-medya-site', $base . 'assets/site.css', array(), self::VERSION );
        wp_register_script( 'pano-medya-site', $base . 'assets/site.js', array(), self::VERSION, true );
        if ( is_singular() ) {
            $post = get_queried_object();
            if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'pano_medya' ) ) {
                wp_enqueue_style( 'pano-medya-site' );
                wp_enqueue_script( 'pano-medya-site' );
            }
        }
    }
    public function render_shortcode( $atts = array(), $content = null ) {
        if ( ! wp_style_is( 'pano-medya-site', 'registered' ) ) { $this->register_assets(); }
        wp_enqueue_style( 'pano-medya-site' );
        wp_enqueue_script( 'pano-medya-site' );
        ob_start();
        echo '<div class="pano-medya-site">';
        include plugin_dir_path( __FILE__ ) . 'templates/site-content.php';
        echo '</div>';
        return ob_get_clean();
    }
}
new Pano_Medya_Web_Plugin();
