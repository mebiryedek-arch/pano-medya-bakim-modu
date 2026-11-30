<?php
/**
 * Plugin Name: Pano Medya Web Tasarımı
 * Description: Pano Medya ana sayfa tasarımı, bakım modu ve yönetilebilir HTML editörü.
 * Version: 1.1.0
 * Author: Pano Medya
 * Text Domain: pano-medya
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Pano_Medya_Web_Plugin {
    const VERSION = '1.1.0';
    const OPTION_ENABLED = 'pano_medya_maintenance_enabled';
    const OPTION_HTML = 'pano_medya_custom_html';

    public function __construct() {
        add_shortcode( 'pano_medya', array( $this, 'render_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_post_pano_medya_save', array( $this, 'save_settings' ) );
        add_action( 'admin_post_pano_medya_toggle', array( $this, 'toggle_from_toolbar' ) );
        add_action( 'admin_bar_menu', array( $this, 'admin_bar_toggle' ), 100 );
        add_action( 'template_redirect', array( $this, 'maybe_show_maintenance_page' ), 0 );
    }

    private function is_enabled() {
        return '1' === (string) get_option( self::OPTION_ENABLED, '0' );
    }

    private function get_site_html() {
        $html = get_option( self::OPTION_HTML, '' );
        if ( '' !== $html ) { return $html; }
        $file = plugin_dir_path( __FILE__ ) . 'templates/site-content.php';
        if ( is_readable( $file ) ) {
            ob_start();
            include $file;
            return ob_get_clean();
        }
        return '<main><h1>Pano Medya</h1><p>Web sitemiz kısa süre içinde burada olacak.</p></main>';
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

    private function enqueue_site_assets() {
        if ( ! wp_style_is( 'pano-medya-site', 'registered' ) ) {
            $base = plugin_dir_url( __FILE__ );
            wp_register_style( 'pano-medya-site', $base . 'assets/site.css', array(), self::VERSION );
            wp_register_script( 'pano-medya-site', $base . 'assets/site.js', array(), self::VERSION, true );
        }
        wp_enqueue_style( 'pano-medya-site' );
        wp_enqueue_script( 'pano-medya-site' );
    }

    public function render_shortcode( $atts = array(), $content = null ) {
        $this->enqueue_site_assets();
        return '<div class="pano-medya-site">' . $this->get_site_html() . '</div>';
    }

    public function admin_menu() {
        add_options_page(
            'Pano Medya Ayarları',
            'Pano Medya',
            'manage_options',
            'pano-medya',
            array( $this, 'settings_page' )
        );
    }

    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $enabled = $this->is_enabled();
        $html = get_option( self::OPTION_HTML, '' );
        if ( '' === $html ) {
            $file = plugin_dir_path( __FILE__ ) . 'templates/site-content.php';
            $html = is_readable( $file ) ? file_get_contents( $file ) : ''; 
            $html = preg_replace( '/^<\\?php.*?\\?>\\s*/s', '', $html, 1 );
        }
        ?>
        <div class="wrap">
            <h1>Pano Medya Yönetim Paneli</h1>
            <p>Bakım sayfasını ziyaretçilere gösterin veya normal WordPress sitenize geri dönün. Yönetici hesapları ve <code>/takip/</code> adresi bakım modundan etkilenmez.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="pano_medya_save">
                <?php wp_nonce_field( 'pano_medya_save_settings' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Bakım modu</th>
                        <td>
                            <label>
                                <input type="checkbox" name="pano_medya_enabled" value="1" <?php checked( $enabled ); ?>>
                                Bakım modunu etkinleştir — ziyaretçiler Pano Medya sayfasını görsün
                            </label>
                            <p class="description">Kapalı olduğunda ziyaretçiler normal WordPress sitenizi görür.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pano-medya-html">Ana sayfa HTML içeriği</label></th>
                        <td>
                            <textarea id="pano-medya-html" name="pano_medya_html" rows="24" class="large-text code" spellcheck="false"><?php echo esc_textarea( $html ); ?></textarea>
                            <p class="description">HTML içeriğini buradan düzenleyebilirsiniz. Güvenlik için WordPress izinlerinin dışında kalan script ve benzeri kodlar kaydedilirken temizlenebilir.</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button( 'Ayarları Kaydet' ); ?>
            </form>
            <hr>
            <p><strong>Durum:</strong> <?php echo $enabled ? '<span style="color:#16803c">Bakım modu açık</span>' : '<span style="color:#b32d2e">Bakım modu kapalı</span>'; ?></p>
        </div>
        <?php
    }

    public function save_settings() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Bu işlem için yetkiniz yok.' ); }
        check_admin_referer( 'pano_medya_save_settings' );
        update_option( self::OPTION_ENABLED, isset( $_POST['pano_medya_enabled'] ) ? '1' : '0' );
        $html = isset( $_POST['pano_medya_html'] ) ? wp_unslash( $_POST['pano_medya_html'] ) : '';
        if ( current_user_can( 'unfiltered_html' ) ) {
            update_option( self::OPTION_HTML, $html );
        } else {
            update_option( self::OPTION_HTML, wp_kses_post( $html ) );
        }
        $redirect = add_query_arg( 'pano_medya_saved', '1', admin_url( 'options-general.php?page=pano-medya' ) );
        wp_safe_redirect( $redirect );
        exit;
    }

    public function admin_bar_toggle( $admin_bar ) {
        if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) { return; }
        $enabled = $this->is_enabled();
        $url = wp_nonce_url(
            admin_url( 'admin-post.php?action=pano_medya_toggle' ),
            'pano_medya_toggle'
        );
        $admin_bar->add_node( array(
            'id'    => 'pano-medya-toggle',
            'title' => '<span class="ab-icon dashicons dashicons-camera"></span><span class="ab-label">Pano Medya: ' . ( $enabled ? 'AKTİF' : 'PASİF' ) . '</span>',
            'href'  => $url,
            'meta'  => array( 'title' => $enabled ? 'Bakım modunu kapat' : 'Bakım modunu aç' ),
        ) );
        $admin_bar->add_node( array(
            'id'     => 'pano-medya-settings',
            'parent' => 'pano-medya-toggle',
            'title'  => 'Ayarlar ve HTML Düzenleyici',
            'href'   => admin_url( 'options-general.php?page=pano-medya' ),
        ) );
    }

    public function toggle_from_toolbar() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Bu işlem için yetkiniz yok.' ); }
        check_admin_referer( 'pano_medya_toggle' );
        update_option( self::OPTION_ENABLED, $this->is_enabled() ? '0' : '1' );
        $referer = wp_get_referer();
        if ( ! $referer ) { $referer = admin_url(); }
        wp_safe_redirect( $referer );
        exit;
    }

    private function is_tracking_request() {
        $path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
        return (bool) preg_match( '#^/takip(?:/|$)#', $path );
    }

    public function maybe_show_maintenance_page() {
        if ( ! $this->is_enabled() || is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) || is_user_logged_in() && current_user_can( 'manage_options' ) || $this->is_tracking_request() ) {
            return;
        }
        $this->enqueue_site_assets();
        if ( ! headers_sent() ) {
            status_header( 503 );
            header( 'Retry-After: 3600' );
            header( 'X-Robots-Tag: noindex, nofollow', true );
        }
        nocache_headers();
        ?><!doctype html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo( 'charset' ); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <?php wp_head(); ?>
        </head>
        <body <?php body_class( 'pano-medya-maintenance' ); ?>>
            <?php wp_body_open(); ?>
            <div class="pano-medya-site"><?php echo $this->get_site_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            <?php wp_footer(); ?>
        </body>
        </html><?php
        exit;
    }
}

new Pano_Medya_Web_Plugin();
