<?php
if ( ! class_exists( 'Kava_Theme_Setup' ) ) {

	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 *
	 * @since 1.0.0
	 */
	class Kava_Theme_Setup {

		/**
		 * A reference to an instance of this class.
		 *
		 * @since 1.0.0
		 * @var   Kava_Theme_Setup
		 */
		private static $instance = null;

		/**
		 * True if the page is a blog or archive.
		 *
		 * @since 1.0.0
		 * @var   Boolean
		 */
		private $is_blog = false;

		/**
		 * Sidebar position.
		 *
		 * @since 1.0.0
		 * @var   String
		 */
		public $sidebar_position = 'none';

		/**
		 * Loaded modules
		 *
		 * @var array
		 */
		public $modules = array();

		/**
		 * Theme version
		 *
		 * @var string
		 */
		public $version;

		/**
		 * Framework component
		 *
		 * @since  1.0.0
		 * @access public
		 * @var    object
		 */
		public $framework;

		/**
		 * Holder for current Customizer module instance.
		 *
		 * @since 1.0.0
		 * @var   CX_Customizer
		 */
		public $customizer = null;

		/**
		 * Holder for current Dynamic CSS module instance.
		 *
		 * @since 1.0.0
		 * @var   CX_Dynamic_CSS
		 */
		public $dynamic_css = null;

		/**
		 * Sets up needed actions/filters for the theme to initialize.
		 *
		 * @since 1.0.0
		 */
		public function __construct() {

			$template      = get_template();
			$theme_obj     = wp_get_theme( $template );
			$this->version = $theme_obj->get( 'Version' );

			// Load the theme modules.
			add_action( 'after_setup_theme', array( $this, 'framework_loader' ), -20 );

			// Init properties.
			add_action( 'wp_head', array( $this, 'init_theme_properties' ) );

			// Language functions and translations setup.
			add_action( 'after_setup_theme', array( $this, 'l10n' ), 2 );

			// Handle theme supported features.
			add_action( 'after_setup_theme', array( $this, 'theme_support' ), 3 );

			// Load the theme includes.
			add_action( 'after_setup_theme', array( $this, 'includes' ), 4 );

			// Load theme modules.
			add_action( 'after_setup_theme', array( $this, 'load_modules' ), 5 );

			// Initialization of customizer.
			add_action( 'after_setup_theme', array( $this, 'init_customizer' ) );

			// Register public assets.
			add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 9 );

			// Enqueue scripts.
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 10 );

			// Enqueue styles.
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 10 );

			// Enqueue admin assets.
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

			// Maybe register Elementor Pro locations.
			add_action( 'elementor/theme/register_locations', array( $this, 'elementor_locations' ) );

		}

		/**
		 * Retuns theme version
		 *
		 * @return string
		 */
		public function version() {
			return apply_filters( 'kava-theme/version', $this->version );
		}

		/**
		 * Load the theme modules.
		 *
		 * @since  1.0.0
		 */
		public function framework_loader() {

			require get_theme_file_path( 'framework/loader.php' );

			$this->framework = new Kava_CX_Loader(
				array(
					get_theme_file_path( 'framework/modules/customizer/cherry-x-customizer.php' ),
					get_theme_file_path( 'framework/modules/fonts-manager/cherry-x-fonts-manager.php' ),
					get_theme_file_path( 'framework/modules/dynamic-css/cherry-x-dynamic-css.php' ),
					get_theme_file_path( 'framework/modules/breadcrumbs/cherry-x-breadcrumbs.php' ),
					get_theme_file_path( 'framework/modules/post-meta/cherry-x-post-meta.php' ),
					get_theme_file_path( 'framework/modules/interface-builder/cherry-x-interface-builder.php' ),
					get_theme_file_path( 'framework/modules/vue-ui/cherry-x-vue-ui.php' ),
				)
			);

		}

		/**
		 * Run initialization of customizer.
		 *
		 * @since 1.0.0
		 */
		public function init_customizer() {

			$enable_customize_options = kava_settings()->get( 'enable_theme_customize_options', true );
			$enqueue_dynamic_css      = kava_settings()->get( 'enqueue_dynamic_css', true );

			// Init CX_Customizer
			$customizer_options = kava_get_customizer_options();

			if ( ! filter_var( $enable_customize_options, FILTER_VALIDATE_BOOLEAN ) ) {
				$customizer_options['just_fonts'] = true;
			}

			$this->customizer = new CX_Customizer( $customizer_options );

			// Init CX_Dynamic_CSS
			if ( filter_var( $enqueue_dynamic_css, FILTER_VALIDATE_BOOLEAN ) ) {
				$this->dynamic_css = new CX_Dynamic_CSS( kava_get_dynamic_css_options() );
			}

		}

		/**
		 * Run init init properties.
		 *
		 * @since 1.0.0
		 */
		public function init_theme_properties() {

			$this->is_blog = is_home() || ( is_archive() && ! is_tax() && ! is_post_type_archive() ) ? true : false;

			// Blog list properties init
			if ( $this->is_blog ) {
				$this->sidebar_position = kava_theme()->customizer->get_value( 'blog_sidebar_position' );
			}

			// Single blog properties init
			if ( is_singular( 'post' ) ) {
				$this->sidebar_position = kava_theme()->customizer->get_value( 'single_sidebar_position' );
			}

		}

		/**
		 * Loads the theme translation file.
		 *
		 * @since 1.0.0
		 */
		public function l10n() {

			/*
			 * Make theme available for translation.
			 * Translations can be filed in the /languages/ directory.
			 */
			load_theme_textdomain( 'kava', get_theme_file_path( 'languages' ) );

		}

		/**
		 * Adds theme supported features.
		 *
		 * @since 1.0.0
		 */
		public function theme_support() {

			global $content_width;

			if ( ! isset( $content_width ) ) {
				$content_width = 1200;
			}

			// Add support for core custom logo.
			add_theme_support( 'custom-logo', array(
				'height'      => 35,
				'width'       => 135,
				'flex-width'  => true,
				'flex-height' => true
			) );

			// Enable support for Post Thumbnails on posts and pages.
			add_theme_support( 'post-thumbnails' );

			// Enable HTML5 markup structure.
			add_theme_support( 'html5', array(
				'comment-list', 'comment-form', 'search-form', 'gallery', 'caption',
			) );

			// Enable default title tag.
			add_theme_support( 'title-tag' );

			// Enable custom background.
			add_theme_support( 'custom-background', array( 'default-color' => 'ffffff', ) );

			// Add default posts and comments RSS feed links to head.
			add_theme_support( 'automatic-feed-links' );

		}

		/**
		 * Loads the theme files supported by themes and template-related functions/classes.
		 *
		 * @since 1.0.0
		 */
		public function includes() {

			/**
			 * Configurations.
			 */
			require_once get_theme_file_path( 'config/layout.php' );
			require_once get_theme_file_path( 'config/menus.php' );
			require_once get_theme_file_path( 'config/sidebars.php' );
			require_once get_theme_file_path( 'config/modules.php' );

			require_if_theme_supports( 'post-thumbnails', get_theme_file_path( 'config/thumbnails.php' ) );

			require_once get_theme_file_path( 'inc/modules/base.php' );

			/**
			 * Classes.
			*/
			require_once get_theme_file_path( 'inc/classes/class-widget-area.php' );
			require_once get_theme_file_path( 'inc/classes/class-post-meta.php' );
			require_once get_theme_file_path( 'inc/classes/class-settings.php' );
			require_once get_theme_file_path( 'inc/classes/class-dynamic-css-file.php' );

			/**
			 * Functions.
			 */
			require_once get_theme_file_path( 'inc/template-tags.php' );
			require_once get_theme_file_path( 'inc/template-menu.php' );
			require_once get_theme_file_path( 'inc/template-comment.php' );
			require_once get_theme_file_path( 'inc/template-related-posts.php' );
			require_once get_theme_file_path( 'inc/extras.php' );
			require_once get_theme_file_path( 'inc/customizer.php' );
			require_once get_theme_file_path( 'inc/context.php' );
			require_once get_theme_file_path( 'inc/hooks.php' );

		}

		/**
		 * Modules base path
		 *
		 * @return string
		 */
		public function modules_base() {
			return 'inc/modules/';
		}

		/**
		 * Returns module class by name
		 * @return string
		 */
		public function get_module_class( $name ) {

			$module = str_replace( ' ', '_', ucwords( str_replace( '-', ' ', $name ) ) );
			return 'Kava_' . $module . '_Module';

		}

		/**
		 * Load theme and child theme modules
		 *
		 * @return void
		 */
		public function load_modules() {
			foreach ( kava_get_allowed_modules() as $module => $childs ) {
				$this->load_module( $module, $childs );
			}
		}

		/**
		 * Load theme and child theme module
		 *
		 * @param string $module
		 * @param array  $childs
		 */
		public function load_module( $module = '', $childs = array() ) {

			$available_modules = kava_settings()->get( 'available_modules' );
			$enabled = isset( $available_modules[ $module ] ) ? $available_modules[ $module ] : true;

			if ( ! filter_var( $enabled, FILTER_VALIDATE_BOOLEAN ) ) {
				return;
			}

			if ( ! file_exists( get_theme_file_path( $this->modules_base() . $module . '/module.php' ) ) ) {
				return;
			}

			require_once get_theme_file_path( $this->modules_base() . $module . '/module.php' );
			$class = $this->get_module_class( $module );

			if ( ! class_exists( $class ) ) {
				return;
			}

			$instance = new $class( $childs );

			$this->modules[ $instance->module_id() ] = $instance;
		}

		/**
		 * Register assets.
		 *
		 * @since 1.0.0
		 */
		public function register_assets() {
			// Register style
			wp_register_style(
				'font-awesome',
				get_theme_file_uri( 'assets/lib/font-awesome/font-awesome.min.css' ),
				array(),
				'4.7.0'
			);
		}

		/**
		 * Enqueue scripts.
		 *
		 * @since 1.0.0
		 */
		public function enqueue_scripts() {

			/**
			 * Filter the depends on main theme script.
			 *
			 * @since 1.0.0
			 * @var   array
			 */
			$scripts_depends = apply_filters( 'kava-theme/assets-depends/script', array(
				'jquery'
			) );

			$enqueue_js_scripts = kava_settings()->get( 'enqueue_theme_js_scripts', true );

			if ( filter_var( $enqueue_js_scripts, FILTER_VALIDATE_BOOLEAN ) ) {
				wp_enqueue_script(
					'kava-theme-script',
					get_theme_file_uri( 'assets/js/theme-script.js' ),
					$scripts_depends,
					$this->version(),
					true
				);

				wp_localize_script( 'kava-theme-script', 'kavaConfig', array(
					'toTop' => kava_theme()->customizer->get_value( 'totop_visibility' ),
				) );
			}

			// Threaded Comments.
			if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
				wp_enqueue_script( 'comment-reply' );
			}

		}

		/**
		 * Enqueue styles.
		 *
		 * @since 1.0.0
		 */
		public function enqueue_styles() {

			/**
			 * Filter the depends on main theme styles.
			 *
			 * @since 1.0.0
			 * @var   array
			 */
			$styles_depends = apply_filters( 'kava-theme/assets-depends/styles', array(
				'font-awesome',
			) );

			wp_enqueue_style(
				'kava-theme-style',
				get_stylesheet_uri(),
				$styles_depends,
				$this->version()
			);

			$enqueue_styles = kava_settings()->get( 'enqueue_theme_styles', true );

			if ( filter_var( $enqueue_styles, FILTER_VALIDATE_BOOLEAN ) ) {
				wp_enqueue_style(
					'kava-theme-main-style',
					get_theme_file_uri( 'theme.css' ),
					array( 'kava-theme-style' ),
					$this->version()
				);

				if ( is_rtl() ) {
					wp_enqueue_style(
						'kava-theme-main-rtl-style',
						get_theme_file_uri( 'theme-rtl.css' ),
						false,
						$this->version()
					);
				}
			}
		}

		/**
		 * Enqueue admin assets
		 *
		 * @return void
		 */
		public function enqueue_admin_assets() {
			wp_enqueue_style(
				'kava-theme-admin-css',
				get_parent_theme_file_uri( 'assets/css/admin.css' ),
				false,
				$this->version()
			);
		}

		/**
		 * Do Elementor or Jet Theme Core location
		 *
		 * @param string $location
		 * @param string $fallback
		 *
		 * @return bool
		 */
		public function do_location( $location = null, $fallback = null ) {

			$handler = false;
			$done    = false;

			// Choose handler
			if ( function_exists( 'jet_theme_core' ) ) {
				$handler = array( jet_theme_core()->locations, 'do_location' );
			} elseif ( function_exists( 'elementor_theme_do_location' ) ) {
				$handler = 'elementor_theme_do_location';
			}

			// If handler is found - try to do passed location
			if ( false !== $handler ) {
				$done = call_user_func( $handler, $location );
			}

			if ( true === $done ) {
				// If location successfully done - return true
				return true;
			} elseif ( null !== $fallback ) {
				// If for some reasons location coludn't be done and passed fallback template name - include this template and return
				if ( is_array( $fallback ) ) {
					// fallback in name slug format
					get_template_part( $fallback[0], $fallback[1] );
				} else {
					// fallback with just a name
					get_template_part( $fallback );
				}
				return true;
			}

			// In other cases - return false
			return false;

		}

		/**
		 * Register Elementor Pro locations
		 *
		 * @param object $elementor_theme_manager
		 */
		public function elementor_locations( $elementor_theme_manager ) {

			// Do nothing if Jet Theme Core is active.
			if ( function_exists( 'jet_theme_core' ) ) {
				return;
			}

			$elementor_theme_manager->register_all_core_location();
		}

		/**
		 * Returns the instance.
		 *
		 * @since  1.0.0
		 * @return Kava_Theme_Setup
		 */
		public static function get_instance() {

			// If the single instance hasn't been set, set it now.
			if ( null == self::$instance ) {
				self::$instance = new self;
			}

			return self::$instance;

		}
	}
}

/**
 * Returns instance of main theme configuration class.
 *
 * @since  1.0.0
 * @return Kava_Theme_Setup
 */
function kava_theme() {
	return Kava_Theme_Setup::get_instance();
}

kava_theme();

function devvn_product_category_base_same_shop_base( $flash = false ){
    $terms = get_terms(array(
        'taxonomy' => 'product_cat',
        'post_type' => 'product',
        'hide_empty' => false,
    ));
    if ($terms && !is_wp_error($terms)) {
        $siteurl = esc_url(home_url('/'));
        foreach ($terms as $term) {
            $term_slug = $term->slug;
            $baseterm = str_replace($siteurl, '', get_term_link($term->term_id, 'product_cat'));
            add_rewrite_rule($baseterm . '?$','index.php?product_cat=' . $term_slug,'top');
            add_rewrite_rule($baseterm . 'page/([0-9]{1,})/?$', 'index.php?product_cat=' . $term_slug . '&paged=$matches[1]','top');
            add_rewrite_rule($baseterm . '(?:feed/)?(feed|rdf|rss|rss2|atom)/?$', 'index.php?product_cat=' . $term_slug . '&feed=$matches[1]','top');
        }
    }
    if ($flash == true)
        flush_rewrite_rules(false);
}
add_filter( 'init', 'devvn_product_category_base_same_shop_base');

add_action( 'create_term', 'devvn_product_cat_same_shop_edit_success', 10, 2 );
function devvn_product_cat_same_shop_edit_success( $term_id, $taxonomy ) {
    devvn_product_category_base_same_shop_base(true);
}
add_action('woocommerce_thankyou', 'thankyou_event', 10, 1);
function thankyou_event( $order_id ) {
    if ( ! $order_id )
        return; ?>
 
   	<script type="text/javascript">
   		ym(71414686,'reachGoal','order-success');
   		console.log('order-success');
    </script>
<?php 
	
	
	//Added Scripts WSP24
	
add_action( 'elementor_pro/posts/query', function( $query ) {
	if ( isset( $query->query_vars['post_type'] ) && $query->query_vars['post_type'] === 'product' ) {
		$query->set( 'posts_per_page', -1 );
	}
});

add_action( 'pre_get_posts', function( $query ) {
	if ( ! is_admin() && isset( $query->query_vars['post_type'] ) && $query->query_vars['post_type'] === 'product' ) {
		$query->set( 'posts_per_page', -1 );
	}
});


}

add_action('wp_head', function () {
	
	/* Родительская категория */
if (is_product_category('poliamidnyj-krepezh')) {
    ?>
    <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": "Полиамидный крепёж",
  "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/",
  "numberOfItems": 5,
  "itemListElement": [

    {
      "@type": "ListItem",
      "position": 1,
      "name": "Полиамидные шпильки",
      "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-shpilki/"
    },

    {
      "@type": "ListItem",
      "position": 2,
      "name": "Полиамидные шайбы",
      "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-shajby/"
    },

    {
      "@type": "ListItem",
      "position": 3,
      "name": "Полиамидные гайки",
      "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-gajki/"
    },

    {
      "@type": "ListItem",
      "position": 4,
      "name": "Полиамидные винты",
      "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/"
    },

    {
      "@type": "ListItem",
      "position": 5,
      "name": "Полиамидные болты",
      "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-bolty/"
    }

  ]
}
    </script>
    <?php
}

    /* Полиамидные болты */
    if (is_product_category('poliamidnye-bolty')) {
        ?>
        <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": "Полиамидные болты",
  "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-bolty/",
  "numberOfItems": 2,
  "itemListElement": [

    {
      "@type": "ListItem",
      "position": 1,
      "item": {
        "@type": "Product",
        "name": "Болт полиамидный (пластиковый) мебельный с квадратным подголовком DIN 603",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-bolty/bolt-poliamidnyj-plastikovyj-mebelnyj-s-kvadratnym-podgolovkom-din-603/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/Болт-полиамидный-пластиковый-мебельный-квадратныЙ-подголовок-DIN-603.jpg",
        "description": "Полиамидные болты DIN 603 с полукруглой головкой и квадратным подголовком.",
        "offers": {
  			"@type": "Offer",
  			"price": "5.24",
  			"priceCurrency": "RUB",
  			"availability": "https://schema.org/InStock"
		}
      }
    },

    {
      "@type": "ListItem",
      "position": 2,
      "item": {
        "@type": "Product",
        "name": "Болт полиамидный (пластиковый) с полной резьбой DIN 933",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-bolty/bolt-poliamidnyj-plastikovyj-s-polnoj-rezboj-din-933/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/Болт-полиамидный-пластиковый-полной-резьбой-DIN-933.jpg",
        "description": "Полиамидные болты DIN 933 с полной резьбой для крепежных соединений.",
        "offers": {
  			"@type": "Offer",
  			"price": 23.59,
  			"priceCurrency": "RUB",
  			"availability": "https://schema.org/InStock"
		}
      }
    }

  ]
}
        </script>
        <?php
    }

    /* Полиамидные винты */
    if (is_product_category('poliamidnye-vinty')) {
        ?>
        <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": "Полиамидные винты",
  "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный цилиндрическая головка и прямой шлиц DIN 84",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-polukruglaya-golovka-i-pryamoj-shlic-din-84/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/DIN-84-Т.jpg",
        "description": "Полиамидный винт DIN 84 с цилиндрической головкой и прямым шлицем",
        "offers": {
  			"@type": "Offer",
  			"price": 23.59,
  			"priceCurrency": "RUB",
  			"availability": "https://schema.org/InStock"
		}
      }
    },
    {
      "@type": "ListItem",
      "position": 2,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный скругленная головка и прямой шлиц DIN 85",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-skruglennaya-golovka-i-pryamoj-shlic-din-85/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/Винт-полиамидный-пластиковый-скругленная-головка-прямой-шлиц-DIN-85.jpg",
        "description": "Полиамидный винт DIN 85 со скругленной головкой",
        "offers": {
          "@type": "Offer",
          "price": "3.20",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 3,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный потайная головка и прямой шлиц DIN 963",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-potajnaya-golovka-i-pryamoj-shlic-din-963/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/DIN-963-Т.jpg",
        "description": "Полиамидный винт DIN 963 с потайной головкой",
        "offers": {
          "@type": "Offer",
          "price": "7.56",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 4,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный цилиндрическая головка и внутренний шестигранник DIN 912",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-cilindricheskaya-golovka-i-vnutrennij-shestigrannik-din-912/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/DIN-912-Т.jpg",
        "description": "Полиамидный винт DIN 912 с внутренним шестигранником",
        "offers": {
          "@type": "Offer",
          "price": "33.65",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 5,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный потайная головка и крестообразный шлиц DIN 965",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-potajnaya-golovka-i-krestoobraznyj-shlic-din-965/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/Винт-полиамидный-пластиковый-потайная-головка-и-крестообразный-шлиц-DIN-965.jpg",
        "description": "Полиамидный винт DIN 965",
        "offers": {
          "@type": "Offer",
          "price": "30.00",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 6,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный полуцилиндрическая головка и крестообразный шлиц DIN 7985",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-polucilindricheskaya-golovka-i-krestoobraznyj-shlic-din-7985/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/7985-Т.jpg",
        "description": "Полиамидный винт DIN 7985",
        "offers": {
          "@type": "Offer",
          "price": "13.56",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 7,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный установочный внутренний шестигранник DIN 913",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-ustanovochnyj-vnutrennij-shestigrannik-i-ploskij-konec-din-913/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/913-Т.jpg",
        "description": "Полиамидный винт DIN 913",
        "offers": {
          "@type": "Offer",
          "price": "4.68",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 8,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный барашковый DIN 316",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-barashkovyj-din-316/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/916-Т.jpg",
        "description": "Полиамидный барашковый винт",
        "offers": {
          "@type": "Offer",
          "price": "8.18",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 9,
      "item": {
        "@type": "Product",
        "name": "Винт полиамидный потайная головка и внутренний шестигранник DIN 7991",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-vinty/vint-poliamidnyj-plastikovyj-potajnaya-golovka-i-vnutrennij-shestigrannik-din-7991/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2021/03/DIN-7991-Т.jpg",
        "description": "Полиамидный винт DIN 7991",
        "offers": {
          "@type": "Offer",
          "price": "5.15",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    }
  ]
}
        </script>
        <?php
    }

    /* Полиамидные шпильки */
    if (is_product_category('poliamidnye-shpilki')) {
        ?>
        <script type="application/ld+json">
{"@context": "https://schema.org",
  "@type": "ItemList",
  "name": "Полиамидные шпильки",
  "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-shpilki/",
  "numberOfItems": 1,
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "item": {
        "@type": "Product",
        "name": "Шпилька полиамидная (пластиковая) полнорезьбовая DIN 975",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-shpilki/shpilka-poliamidnaya-plastikovaya-polnorezbovaya-din-975/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/Шпилька-полиамидная-пластиковая-полнорезьбовая-DIN-975.jpg",
        "description": "Полиамидная (пластиковая) резьбовая шпилька DIN 975 для крепежных соединений. Используется в электротехнике, машиностроении и промышленном монтаже.",
        "offers": {
          "@type": "Offer",
          "price": "983.33",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    }
  ]
 }
        </script>
        <?php
    }

    /* Полиамидные гайки */
    if (is_product_category('poliamidnye-gajki')) {
        ?>
        <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": "Полиамидные гайки",
  "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-gajki/",
  "numberOfItems": 2,
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "item": {
        "@type": "Product",
        "name": "Гайка полиамидная (пластиковая) колпачковая/глухая DIN 1587",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-gajki/gajka-poliamidnaya-plastikovaya-kolpachkovaya-gluhaya-din-1587/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/Гайка-полиамидная-пластиковая-колпачковая-DIN-1587.jpg",
        "description": "Полиамидные колпачковые гайки DIN 1587 для промышленного применения.",
        "offers": {
          "@type": "Offer",
          "price": "17.83",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 2,
      "item": {
        "@type": "Product",
        "name": "Гайка полиамидная (пластиковая) шестигранная DIN 555 / DIN 934",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-gajki/gajka-poliamidnaya-plastikovaya-shestigrannaya-din-555-din-934/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2020/10/Гайка-полиамидная-пластиковая-шестигранная-DIN-555.jpg",
        "description": "Полиамидные шестигранные гайки DIN 555 / DIN 934 для крепежных соединений.",
        "offers": {
          "@type": "Offer",
          "price": "7.36",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    }
  ]
}
        </script>
        <?php
    }

    /* Полиамидные шайбы */
    if (is_product_category('poliamidnye-shajby')) {
        ?>
        <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": "Полиамидные шайбы",
  "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-shajby/",
  "numberOfItems": 2,
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "item": {
        "@type": "Product",
        "name": "Шайба полиамидная (пластиковая) плоская без фаски DIN 125",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-shajby/shajba-poliamidnaya-plastikovaya-ploskaya-bez-faski-din-125/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2022/05/125-00.jpg",
        "description": "Полиамидная плоская шайба DIN 125 для монтажа с винтами и шпильками.",
        "offers": {
          "@type": "Offer",
          "price": "3.12",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    },
    {
      "@type": "ListItem",
      "position": 2,
      "item": {
        "@type": "Product",
        "name": "Шайба полиамидная (пластиковая) увеличенная/кузовная DIN 9021",
        "url": "https://www.dinfix.ru/katalog/poliamidnyj-krepezh/poliamidnye-shajby/shajba-poliamidnaya-din-9021/",
        "image": "https://www.dinfix.ru/wp-content/uploads/2022/05/9021-00.jpg",
        "description": "Увеличенная полиамидная шайба DIN 9021 для крепежа с большой опорной поверхностью.",
        "offers": {
          "@type": "Offer",
          "price": "5.25",
          "priceCurrency": "RUB",
          "availability": "https://schema.org/InStock"
        }
      }
    }
  ]
}
        </script>
        <?php
    }

});

add_action('wp_head', function () {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    global $product;

    if (!$product || !is_a($product, 'WC_Product')) {
        return;
    }

    $name = $product->get_name();
    $url = get_permalink($product->get_id());
    $description = wp_strip_all_tags($product->get_short_description());

    if (empty($description)) {
        $description = wp_strip_all_tags($product->get_description());
    }

    $image_id = $product->get_image_id();
    $image_url = $image_id ? wp_get_attachment_url($image_id) : '';

    $schema = [
        '@context' => 'https://schema.org',
        '@type'    => 'Product',
        'name'     => $name,
        'url'      => $url,
    ];

    if (!empty($image_url)) {
        $schema['image'] = [$image_url];
    }

    if (!empty($description)) {
        $schema['description'] = $description;
    }

    $schema['brand'] = [
        '@type' => 'Brand',
        'name'  => 'DINFIX'
    ];

    // Для вариативного товара
    if ($product->is_type('variable')) {
        $variation_prices = $product->get_variation_prices(true);

        if (!empty($variation_prices['price'])) {
            $prices = array_values($variation_prices['price']);
            $prices = array_filter($prices, function($price) {
                return $price !== '' && $price !== null;
            });

            if (!empty($prices)) {
                $schema['offers'] = [
                    '@type'         => 'AggregateOffer',
                    'lowPrice'      => (float) min($prices),
                    'highPrice'     => (float) max($prices),
                    'priceCurrency' => get_woocommerce_currency(),
                    'offerCount'    => count($prices),
                    'availability'  => $product->is_in_stock()
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                ];
            }
        }
    } else {
        // Для обычного товара
        $price = $product->get_price();

        if ($price !== '' && $price !== null) {
            $schema['offers'] = [
                '@type'         => 'Offer',
                'price'         => (float) $price,
                'priceCurrency' => get_woocommerce_currency(),
                'availability'  => $product->is_in_stock()
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ];
        }
    }

    echo '<script type="application/ld+json">' .
        wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
        '</script>';
});