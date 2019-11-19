<?php

/**
 * The Acme Themes theme hooks callback functionality of the plugin.
 *
 * @link       https://cosmoswp.com/
 * @since      1.0.0
 *
 * @package    Acme Themes
 * @subpackage Acme_Demo_Setup
 */

/**
 * The Acme Themes theme hooks callback functionality of the plugin.
 *
 * Since Acme Themes theme is hooks base theme, this file is main callback to add/remove/edit the functionality of the CosmosWP Theme
 *
 * @package    Acme Themes
 * @subpackage Acme_Demo_Setup
 * @author     Acme Themes <info@cosmoswp.com>
 */
class Acme_Demo_Setup_Hooks {

    /**
     * current added Menu hook_suffix
     *
     * @since    1.0.0
     * @access   public
     * @var      array    $logs    Store logs and errors.
     */
    private $hook_suffix;


    /**
     * theme author name
     *
     * @since    1.0.0
     * @access   public
     * @var      array    $logs    Store logs and errors.
     */
    private $theme_author = 'acmethemes';

    /**
     * Main Instance
     *
     * Insures that only one instance of CosmosWP Pro exists in memory at any one
     * time. Also prevents needing to define globals all over the place.
     *
     * @since    1.0.0
     * @access   public
     *
     * @return object
     */
    public static function instance() {

        // Store the instance locally to avoid private static replication
        static $instance = null;

        // Only run these methods if they haven't been ran previously
        if ( null === $instance ) {
            $instance = new self();
        }

        // Always return the instance
        return $instance;
    }

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {}

    /**
     * Redirect to plugin page when plugin activated
     *
     * @since 1.0.0
     */
    public static function redirect(){
        if ( get_option( '__acme_demo_setup_do_redirect' ) ) {
            update_option( '__acme_demo_setup_do_redirect', false );
            if ( ! is_multisite() ) {
                exit( wp_redirect( admin_url( 'themes.php?page=advanced-import' )));
            }
        }
    }
    /**
     * Add admin menus
     * @access public
     */
    public function import_menu() {
        if( !class_exists('Advanced_Import')){
            $this->hook_suffix[] = add_theme_page( esc_html__( 'Demo Import ','acme-demo-setup' ), esc_html__( 'Demo Import' ), 'manage_options', 'advanced-import', array( $this, 'demo_import_screen' ) );
        }
    }
    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles( $hook_suffix ) {
        if ( !is_array($this->hook_suffix) || !in_array( $hook_suffix, $this->hook_suffix )){
            return;
        }
        wp_enqueue_style( ACME_DEMO_SETUP_PLUGIN_NAME, ACME_DEMO_SETUP_URL . 'assets/acme-demo-setup.css',array( 'wp-admin', 'dashicons' ), ACME_DEMO_SETUP_VERSION, 'all' );
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts( $hook_suffix ) {
        if ( !is_array($this->hook_suffix) || !in_array( $hook_suffix, $this->hook_suffix )){
            return;
        }

        wp_enqueue_script( ACME_DEMO_SETUP_PLUGIN_NAME, ACME_DEMO_SETUP_URL . 'assets/acme-demo-setup.js', array( 'jquery'), ACME_DEMO_SETUP_VERSION, true );
        wp_localize_script( ACME_DEMO_SETUP_PLUGIN_NAME, 'acme_demo_setup', array(
            'btn_text' => esc_html__( 'Processing...', 'acme-demo-setup' ),
            'nonce'    => wp_create_nonce( 'acme_demo_setup_nonce' )
        ) );
    }

    /**
     * Show the plugin recommended screen
     * @access public
     * @return void
     */
    public function demo_import_screen() {
        ?>
        <div id="ads-notice">
            <div class="ads-container">
                <img class="ads-screenshot" src="<?php echo esc_url(acme_demo_setup_get_theme_screenshot() )?>" alt="<?php esc_html( acme_demo_setup_get_theme_name() ); ?>" />
                <div class="ads-notice">
                    <h2>
                        <?php
                        printf(
                        /* translators: 1: welcome page link starting html tag, 2: welcome page link ending html tag. */
                            esc_html__( 'Welcome! Thank you for choosing %1$s! To get started with ready-made starter site templates. Install the Advanced Import plugin and install Demo Starter Site within a single click', 'acme-demo-setup' ), '<strong>'. wp_get_theme()->get('Name'). '</strong>');
                        ?>
                    </h2>

                    <p class="plugin-install-notice"><?php esc_html_e( 'Clicking the button below will install and activate the Advanced Import plugin.', 'acme-demo-setup' ); ?></p>

                    <a class="ads-gsm-btn button button-primary button-hero" href="#" data-name="" data-slug="" aria-label="<?php esc_html_e( 'Get started with the Theme', 'acme-demo-setup' ); ?>">
                        <?php esc_html_e( 'Get Started', 'acme-demo-setup' );?>
                    </a>
                </div>
            </div>
        </div>
        <?php

    }

    /**
     * Get Started Notice
     * Active callback of wp_ajax
     * return void
     */
    public function install_advanced_import() {

        check_ajax_referer( 'acme_demo_setup_nonce', 'security' );

        $slug   = 'advanced-import';
        $plugin = 'advanced-import/advanced-import.php';

        $status = array(
            'install' => 'plugin',
            'slug'    => sanitize_key( wp_unslash( $slug ) ),
        );
        $status['redirect'] = admin_url( '/themes.php?page=advanced-import&browse=all&at-gsm-hide-notice=welcome' );

        if ( is_plugin_active_for_network( $plugin ) || is_plugin_active( $plugin ) ) {
            // Plugin is activated
            wp_send_json_success($status);
        }


        if ( ! current_user_can( 'install_plugins' ) ) {
            $status['errorMessage'] = __( 'Sorry, you are not allowed to install plugins on this site.', 'acme-demo-setup' );
            wp_send_json_error( $status );
        }

        include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        include_once ABSPATH . 'wp-admin/includes/plugin-install.php';

        // Looks like a plugin is installed, but not active.
        if ( file_exists( WP_PLUGIN_DIR . '/' . $slug ) ) {
            $plugin_data          = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
            $status['plugin']     = $plugin;
            $status['pluginName'] = $plugin_data['Name'];

            if ( current_user_can( 'activate_plugin', $plugin ) && is_plugin_inactive( $plugin ) ) {
                $result = activate_plugin( $plugin );

                if ( is_wp_error( $result ) ) {
                    $status['errorCode']    = $result->get_error_code();
                    $status['errorMessage'] = $result->get_error_message();
                    wp_send_json_error( $status );
                }

                wp_send_json_success( $status );
            }
        }

        $api = plugins_api(
            'plugin_information',
            array(
                'slug'   => sanitize_key( wp_unslash( $slug ) ),
                'fields' => array(
                    'sections' => false,
                ),
            )
        );

        if ( is_wp_error( $api ) ) {
            $status['errorMessage'] = $api->get_error_message();
            wp_send_json_error( $status );
        }

        $status['pluginName'] = $api->name;

        $skin     = new WP_Ajax_Upgrader_Skin();
        $upgrader = new Plugin_Upgrader( $skin );
        $result   = $upgrader->install( $api->download_link );

        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $status['debug'] = $skin->get_upgrade_messages();
        }

        if ( is_wp_error( $result ) ) {
            $status['errorCode']    = $result->get_error_code();
            $status['errorMessage'] = $result->get_error_message();
            wp_send_json_error( $status );
        } elseif ( is_wp_error( $skin->result ) ) {
            $status['errorCode']    = $skin->result->get_error_code();
            $status['errorMessage'] = $skin->result->get_error_message();
            wp_send_json_error( $status );
        } elseif ( $skin->get_errors()->get_error_code() ) {
            $status['errorMessage'] = $skin->get_error_messages();
            wp_send_json_error( $status );
        } elseif ( is_null( $result ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            WP_Filesystem();
            global $wp_filesystem;

            $status['errorCode']    = 'unable_to_connect_to_filesystem';
            $status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.', 'acme-demo-setup' );

            // Pass through the error from WP_Filesystem if one was raised.
            if ( $wp_filesystem instanceof WP_Filesystem_Base && is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->get_error_code() ) {
                $status['errorMessage'] = esc_html( $wp_filesystem->errors->get_error_message() );
            }

            wp_send_json_error( $status );
        }

        $install_status = install_plugin_install_status( $api );

        if ( current_user_can( 'activate_plugin', $install_status['file'] ) && is_plugin_inactive( $install_status['file'] ) ) {
            $result = activate_plugin( $install_status['file'] );

            if ( is_wp_error( $result ) ) {
                $status['errorCode']    = $result->get_error_code();
                $status['errorMessage'] = $result->get_error_message();
                wp_send_json_error( $status );
            }
        }

        wp_send_json_success( $status );

    }

    /**
     * Function to fetch templates.
     *
     * @return array
     */
    public function add_demo_lists( $current_demo_list ) {

        if( acme_demo_setup_get_current_theme_author() != $this->theme_author){
            return  $current_demo_list;
        }

        $theme_slug = acme_demo_setup_get_current_theme_slug();

        switch ($theme_slug):
            case "acmeblog":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmeblog/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "acmeblogpro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmeblogpro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmeblogpro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmeblogpro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmeblogpro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "supermag":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supermag/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supermag/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "supermagpro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supermagpro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supermagpro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supermagpro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-4' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supermagpro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "corporate-plus":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'business' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/corporate-plus/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "corporate-plus-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'business' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/corporate-plus-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array(  'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'business' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://demo.acmethemes.com/corporate-plus-pro/store-demo/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array(  'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'business' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://demo.acmethemes.com/corporate-plus-pro/medical/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "infinite-photography":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/infinite-photography/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      =>__( 'Gutentor','acmethemes' ),
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => __( 'Contact Form 7','acmethemes' ),
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "infinite-photography-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/infinite-photography-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      =>__( 'Gutentor','acmethemes' ),
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => __( 'Contact Form 7','acmethemes' ),
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/infinite-photography-pro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      =>__( 'Gutentor','acmethemes' ),
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => __( 'Contact Form 7','acmethemes' ),
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/infinite-photography-pro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      =>__( 'Gutentor','acmethemes' ),
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => __( 'Contact Form 7','acmethemes' ),
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo 4' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/infinite-photography-pro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      =>__( 'Gutentor','acmethemes' ),
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => __( 'Contact Form 7','acmethemes' ),
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "supernews":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supernews/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "supernewspro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supernewspro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supernewspro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supernewspro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-4' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/supernewspro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file' => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "weblog":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/master/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/master/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/master/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/master/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/weblog/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "weblogpro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/weblogpro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Easy Twitter Feed Widget Plugin',
                                'slug'      => 'easy-twitter-feed-widget',
                            ),
                            array(
                                'name'      => 'Smash Balloon Social Photo Feed',
                                'slug'      => 'instagram-feed',
                            ),
                            array(
                                'name'      => 'Widget for Social Page Feeds',
                                'slug'      => 'facebook-pagelike-widget',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/weblogpro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Easy Twitter Feed Widget Plugin',
                                'slug'      => 'easy-twitter-feed-widget',
                            ),
                            array(
                                'name'      => 'Smash Balloon Social Photo Feed',
                                'slug'      => 'instagram-feed',
                            ),
                            array(
                                'name'      => 'Widget for Social Page Feeds',
                                'slug'      => 'facebook-pagelike-widget',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/weblogpro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Easy Twitter Feed Widget Plugin',
                                'slug'      => 'easy-twitter-feed-widget',
                            ),
                            array(
                                'name'      => 'Smash Balloon Social Photo Feed',
                                'slug'      => 'instagram-feed',
                            ),
                            array(
                                'name'      => 'Widget for Social Page Feeds',
                                'slug'      => 'facebook-pagelike-widget',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-4' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/weblogpro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Easy Twitter Feed Widget Plugin',
                                'slug'      => 'easy-twitter-feed-widget',
                            ),
                            array(
                                'name'      => 'Smash Balloon Social Photo Feed',
                                'slug'      => 'instagram-feed',
                            ),
                            array(
                                'name'      => 'Widget for Social Page Feeds',
                                'slug'      => 'facebook-pagelike-widget',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-5' =>array(
                        'title' => __( 'Demo 5', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-5' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/weblogpro/home-4',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Easy Twitter Feed Widget Plugin',
                                'slug'      => 'easy-twitter-feed-widget',
                            ),
                            array(
                                'name'      => 'Smash Balloon Social Photo Feed',
                                'slug'      => 'instagram-feed',
                            ),
                            array(
                                'name'      => 'Widget for Social Page Feeds',
                                'slug'      => 'facebook-pagelike-widget',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-6' =>array(
                        'title' => __( 'Demo 6', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-5' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/weblogpro/home-5',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Easy Twitter Feed Widget Plugin',
                                'slug'      => 'easy-twitter-feed-widget',
                            ),
                            array(
                                'name'      => 'Smash Balloon Social Photo Feed',
                                'slug'      => 'instagram-feed',
                            ),
                            array(
                                'name'      => 'Widget for Social Page Feeds',
                                'slug'      => 'facebook-pagelike-widget',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),

                );
                break;
            case "dupermag":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/dupermag/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "dupermagpro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/dupermagpro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/dupermagpro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                        )
                    ),
                );
                break;
            case "acmephoto":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephoto/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WordPress Gallery Plugin – NextGEN Gallery',
                                'slug'      => 'nextgen-gallery',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephoto/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WordPress Gallery Plugin – NextGEN Gallery',
                                'slug'      => 'nextgen-gallery',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "acmephotopro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephotopro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WordPress Gallery Plugin – NextGEN Gallery',
                                'slug'      => 'nextgen-gallery',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephotopro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WordPress Gallery Plugin – NextGEN Gallery',
                                'slug'      => 'nextgen-gallery',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephotopro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WordPress Gallery Plugin – NextGEN Gallery',
                                'slug'      => 'nextgen-gallery',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-4' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephotopro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WordPress Gallery Plugin – NextGEN Gallery',
                                'slug'      => 'nextgen-gallery',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-5' =>array(
                        'title' => __( 'Demo 5', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-5' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephotopro/home-4',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-6' =>array(
                        'title' => __( 'Demo 6', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-6' ),/*Search keyword*/
                        'categories' => array( 'photo' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-6/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/acmephotopro/home-5',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WordPress Gallery Plugin – NextGEN Gallery',
                                'slug'      => 'nextgen-gallery',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "mercantile":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantile/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantile/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantile/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantile/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "mercantilepro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantilepro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantilepro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantilepro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-4' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantilepro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-5' =>array(
                        'title' => __( 'Demo 5', 'acmethemes' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-5' ),/*Search keyword*/
                        'categories' => array( 'mercantile' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-5/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/mercantilepro/home-4',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "read-more":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'woocommerce' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-4' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "read-more-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes','acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-2' ),/*Search keyword*/
                        'categories' => array( 'woocommerce' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more-pro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-3' ),/*Search keyword*/
                        'categories' => array( 'magazine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more-pro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmethemes' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmethemes' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-4' ),/*Search keyword*/
                        'categories' => array( 'personal-blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/read-more-pro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "education-base":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'education' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/education-base/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                            array(
                                'name'      => 'Honeypot for Contact Form 7',
                                'slug'      => 'contact-form-7-honeypot',
                            ),
                        )
                    ),
                );
                break;
            case "education-base-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-2'  ),/*Search keyword*/
                        'categories' => array( 'education' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/education-base-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main','demo', 'demo-2' ),/*Search keyword*/
                        'categories' => array( 'education' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/education-base-pro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-3' ),/*Search keyword*/
                        'categories' => array( 'multipurpose' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/education-base-pro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                        )
                    ),
                    'demo-4' =>array(
                        'title' => __( 'Demo 4', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main',  'demo','demo-4'),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-4/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/education-base-pro/home-3',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                        )
                    ),
                );
                break;
            case "prolific":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/prolific/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "prolificpro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/prolificpro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo', 'demo-2'),/*Search keyword*/
                        'categories' => array( 'blog' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/prolificpro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "medical-circle":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'medical' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/medical-circle/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "medical-circle-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ),/*Search keyword*/
                        'categories' => array( 'medical' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/medical-circle-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "online-shop":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1'),/*Search keyword*/
                        'categories' => array( 'shop' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/online-shop/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo', 'demo-2' ),/*Search keyword*/
                        'categories' => array( 'shop' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/online-shop/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'YITH WooCommerce Wishlist',
                                'slug'      => 'yith-woocommerce-wishlist'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "online-shop-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo' ,'demo-1'),/*Search keyword*/
                        'categories' => array( 'shop' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/online-shop-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'YITH WooCommerce Wishlist',
                                'slug'      => 'yith-woocommerce-wishlist'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-2' =>array(
                        'title' => __( 'Demo 2', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo', 'demo-2' ),/*Search keyword*/
                        'categories' => array( 'shop' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-2/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/online-shop-pro/home-1',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'YITH WooCommerce Wishlist',
                                'slug'      => 'yith-woocommerce-wishlist'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                    'demo-3' =>array(
                        'title' => __( 'Demo 3', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo', 'demo-3' ),/*Search keyword*/
                        'categories' => array( 'shop' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-3/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/online-shop-pro/home-2',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Acme Fix Images',
                                'slug'      => 'acme-fix-images',
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'YITH WooCommerce Wishlist',
                                'slug'      => 'yith-woocommerce-wishlist'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "event-star-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'event' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/event-star-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "event-star":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'event' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/event-star/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "construction-field-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'construction' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/construction-field-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "construction-field":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'construction' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/construction-field/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "beauty-studio-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'beauty' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/beauty-studio-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
                break;
            case "beauty-studio":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'beauty' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/beauty-studio/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
                break;
            case "lawyer-zone-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'lawyer' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/lawyer-zone-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "lawyer-zone":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'lawyer' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/lawyer-zone/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "travel-way-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'Travel' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/travel-way-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'WPForms Lite',
                                'slug'      => 'wpforms-lite',
                            ),
                        )
                    ),
                );
                break;
            case "travel-way":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'travel' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/travel-way/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'WooCommerce',
                                'slug'      => 'woocommerce'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "fitness-hub-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'Fitness' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/fitness-hub-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "fitness-hub":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'fitness' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/fitness-hub/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "restaurant-recipe-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'restaurant' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/restaurant-recipe-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "restaurant-recipe":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'restaurant' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/restaurant-recipe/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "portfolio-web-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'portfolio' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/portfolio-web-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "portfolio-web":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'portfolio' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/portfolio-web/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "feminine-style-pro":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => true,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'feminine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/feminine-style-pro/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            case "feminine-style":
                $demo_list = array(
                    'demo-1' =>array(
                        'title' => __( 'Demo 1', 'acmeblog' ),/*Title*/
                        'is_premium' => false,/*Premium*/
                        'type' => 'normal',/*Optional eg gutentor, elementor or other page builders*/
                        'author' => __( 'Acme Themes', 'acmeblog' ),/*Author Name*/
                        'keywords' => array( 'main', 'demo','demo-1'),/*Search keyword*/
                        'categories' => array( 'feminine' ),/*Categories*/
                        'template_url' => array(
                            'content' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/content.json',
                            'options' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/options.json',
                            'widgets' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/widgets.json'
                        ),
                        'screenshot_url' => ACME_DEMO_SETUP_TEMPLATE_URL.$theme_slug.'/demo-1/screenshot.jpg',/*Screenshot of block*/
                        'demo_url' => 'http://www.demo.acmethemes.com/feminine-style/',/*Demo Url*/
                        /**/
                        'plugins' => array(
                            array(
                                'name'      => 'Gutentor',
                                'slug'      => 'gutentor',
                            ),
                            array(
                                'name'      => 'Page Builder by SiteOrigin',
                                'slug'      => 'siteorigin-panels'
                            ),
                            array(
                                'name'      => __('Breadcrumb NavXT','acmethemes' ),
                                'slug'      => 'breadcrumb-navxt',
                            ),
                            array(
                                'name'      => 'Contact Form 7',
                                'slug'      => 'contact-form-7',
                                'main_file'      => 'wp-contact-form-7.php',
                            ),
                        )
                    ),
                );
                break;
            default:
                $demo_list = array();
        endswitch;

        return array_merge( $current_demo_list, $demo_list );

    }
}

/**
 * Begins execution of the hooks.
 *
 * @since    1.0.0
 */
function acme_demo_setup_hooks( ) {
    return Acme_Demo_Setup_Hooks::instance();
}