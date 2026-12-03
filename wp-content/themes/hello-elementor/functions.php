<?php
/**
 * Theme functions and definitions
 *
 * @package HelloElementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'HELLO_ELEMENTOR_VERSION', '3.4.9' );
define( 'EHP_THEME_SLUG', 'hello-elementor' );

define( 'HELLO_THEME_PATH', get_template_directory() );
define( 'HELLO_THEME_URL', get_template_directory_uri() );
define( 'HELLO_THEME_ASSETS_PATH', HELLO_THEME_PATH . '/assets/' );
define( 'HELLO_THEME_ASSETS_URL', HELLO_THEME_URL . '/assets/' );
define( 'HELLO_THEME_SCRIPTS_PATH', HELLO_THEME_ASSETS_PATH . 'js/' );
define( 'HELLO_THEME_SCRIPTS_URL', HELLO_THEME_ASSETS_URL . 'js/' );
define( 'HELLO_THEME_STYLE_PATH', HELLO_THEME_ASSETS_PATH . 'css/' );
define( 'HELLO_THEME_STYLE_URL', HELLO_THEME_ASSETS_URL . 'css/' );
define( 'HELLO_THEME_IMAGES_PATH', HELLO_THEME_ASSETS_PATH . 'images/' );
define( 'HELLO_THEME_IMAGES_URL', HELLO_THEME_ASSETS_URL . 'images/' );

if ( ! isset( $content_width ) ) {
	$content_width = 800; // Pixels.
}

if ( ! function_exists( 'hello_elementor_setup' ) ) {
	/**
	 * Set up theme support.
	 *
	 * @return void
	 */
	function hello_elementor_setup() {
		if ( is_admin() ) {
			hello_maybe_update_theme_version_in_db();
		}

		if ( apply_filters( 'hello_elementor_register_menus', true ) ) {
			register_nav_menus( [ 'menu-1' => esc_html__( 'Header', 'hello-elementor' ) ] );
			register_nav_menus( [ 'menu-2' => esc_html__( 'Footer', 'hello-elementor' ) ] );
		}

		if ( apply_filters( 'hello_elementor_post_type_support', true ) ) {
			add_post_type_support( 'page', 'excerpt' );
		}

		if ( apply_filters( 'hello_elementor_add_theme_support', true ) ) {
			add_theme_support( 'post-thumbnails' );
			add_theme_support( 'automatic-feed-links' );
			add_theme_support( 'title-tag' );
			add_theme_support(
				'html5',
				[
					'search-form',
					'comment-form',
					'comment-list',
					'gallery',
					'caption',
					'script',
					'style',
					'navigation-widgets',
				]
			);
			add_theme_support(
				'custom-logo',
				[
					'height'      => 100,
					'width'       => 350,
					'flex-height' => true,
					'flex-width'  => true,
				]
			);
			add_theme_support( 'align-wide' );
			add_theme_support( 'responsive-embeds' );

			/*
			 * Editor Styles
			 */
			add_theme_support( 'editor-styles' );
			add_editor_style( 'assets/css/editor-styles.css' );

			/*
			 * WooCommerce.
			 */
			if ( apply_filters( 'hello_elementor_add_woocommerce_support', true ) ) {
				// WooCommerce in general.
				add_theme_support( 'woocommerce' );
				// Enabling WooCommerce product gallery features (are off by default since WC 3.0.0).
				// zoom.
				add_theme_support( 'wc-product-gallery-zoom' );
				// lightbox.
				add_theme_support( 'wc-product-gallery-lightbox' );
				// swipe.
				add_theme_support( 'wc-product-gallery-slider' );
			}
		}
	}
}
add_action( 'after_setup_theme', 'hello_elementor_setup' );

function hello_maybe_update_theme_version_in_db() {
	$theme_version_option_name = 'hello_theme_version';
	// The theme version saved in the database.
	$hello_theme_db_version = get_option( $theme_version_option_name );

	// If the 'hello_theme_version' option does not exist in the DB, or the version needs to be updated, do the update.
	if ( ! $hello_theme_db_version || version_compare( $hello_theme_db_version, HELLO_ELEMENTOR_VERSION, '<' ) ) {
		update_option( $theme_version_option_name, HELLO_ELEMENTOR_VERSION );
	}
}

if ( ! function_exists( 'hello_elementor_display_header_footer' ) ) {
	/**
	 * Check whether to display header footer.
	 *
	 * @return bool
	 */
	function hello_elementor_display_header_footer() {
		$hello_elementor_header_footer = true;

		return apply_filters( 'hello_elementor_header_footer', $hello_elementor_header_footer );
	}
}

if ( ! function_exists( 'hello_elementor_scripts_styles' ) ) {
	/**
	 * Theme Scripts & Styles.
	 *
	 * @return void
	 */
	function hello_elementor_scripts_styles() {
		if ( apply_filters( 'hello_elementor_enqueue_style', true ) ) {
			wp_enqueue_style(
				'hello-elementor',
				HELLO_THEME_STYLE_URL . 'reset.css',
				[],
				HELLO_ELEMENTOR_VERSION
			);
		}

		if ( apply_filters( 'hello_elementor_enqueue_theme_style', true ) ) {
			wp_enqueue_style(
				'hello-elementor-theme-style',
				HELLO_THEME_STYLE_URL . 'theme.css',
				[],
				HELLO_ELEMENTOR_VERSION
			);
		}

		if ( hello_elementor_display_header_footer() ) {
			wp_enqueue_style(
				'hello-elementor-header-footer',
				HELLO_THEME_STYLE_URL . 'header-footer.css',
				[],
				HELLO_ELEMENTOR_VERSION
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'hello_elementor_scripts_styles' );

if ( ! function_exists( 'hello_elementor_register_elementor_locations' ) ) {
	/**
	 * Register Elementor Locations.
	 *
	 * @param ElementorPro\Modules\ThemeBuilder\Classes\Locations_Manager $elementor_theme_manager theme manager.
	 *
	 * @return void
	 */
	function hello_elementor_register_elementor_locations( $elementor_theme_manager ) {
		if ( apply_filters( 'hello_elementor_register_elementor_locations', true ) ) {
			$elementor_theme_manager->register_all_core_location();
		}
	}
}
add_action( 'elementor/theme/register_locations', 'hello_elementor_register_elementor_locations' );

if ( ! function_exists( 'hello_elementor_content_width' ) ) {
	/**
	 * Set default content width.
	 *
	 * @return void
	 */
	function hello_elementor_content_width() {
		$GLOBALS['content_width'] = apply_filters( 'hello_elementor_content_width', 800 );
	}
}
add_action( 'after_setup_theme', 'hello_elementor_content_width', 0 );

if ( ! function_exists( 'hello_elementor_add_description_meta_tag' ) ) {
	/**
	 * Add description meta tag with excerpt text.
	 *
	 * @return void
	 */
	function hello_elementor_add_description_meta_tag() {
		if ( ! apply_filters( 'hello_elementor_description_meta_tag', true ) ) {
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( empty( $post->post_excerpt ) ) {
			return;
		}

		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $post->post_excerpt ) ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'hello_elementor_add_description_meta_tag' );

// Settings page
require get_template_directory() . '/includes/settings-functions.php';

// Header & footer styling option, inside Elementor
require get_template_directory() . '/includes/elementor-functions.php';

if ( ! function_exists( 'hello_elementor_customizer' ) ) {
	// Customizer controls
	function hello_elementor_customizer() {
		if ( ! is_customize_preview() ) {
			return;
		}

		if ( ! hello_elementor_display_header_footer() ) {
			return;
		}

		require get_template_directory() . '/includes/customizer-functions.php';
	}
}
add_action( 'init', 'hello_elementor_customizer' );

if ( ! function_exists( 'hello_elementor_check_hide_title' ) ) {
	/**
	 * Check whether to display the page title.
	 *
	 * @param bool $val default value.
	 *
	 * @return bool
	 */
	function hello_elementor_check_hide_title( $val ) {
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			$current_doc = Elementor\Plugin::instance()->documents->get( get_the_ID() );
			if ( $current_doc && 'yes' === $current_doc->get_settings( 'hide_title' ) ) {
				$val = false;
			}
		}
		return $val;
	}
}
add_filter( 'hello_elementor_page_title', 'hello_elementor_check_hide_title' );

/**
 * BC:
 * In v2.7.0 the theme removed the `hello_elementor_body_open()` from `header.php` replacing it with `wp_body_open()`.
 * The following code prevents fatal errors in child themes that still use this function.
 */
if ( ! function_exists( 'hello_elementor_body_open' ) ) {
	function hello_elementor_body_open() {
		wp_body_open();
	}
}

require HELLO_THEME_PATH . '/theme.php';

HelloTheme\Theme::instance();

/**
 * Elementor 4.x & Elementor Pro 3.11.x Compatibility & Layout Fix
 */
if ( ! defined( 'ELEMENTOR_COMPAT_FIX_LOADED' ) ) {
	define( 'ELEMENTOR_COMPAT_FIX_LOADED', true );

	if ( ! defined( 'WP_DEBUG_DISPLAY' ) ) {
		define( 'WP_DEBUG_DISPLAY', false );
	}
	@ini_set( 'display_errors', 0 );

	add_action( 'wp_enqueue_scripts', function() {
		if ( wp_script_is( 'elementor-frontend', 'registered' ) || wp_script_is( 'elementor-frontend', 'enqueued' ) ) {
			wp_enqueue_script( 'swiper' );
			wp_enqueue_style( 'swiper' );
		}

		$nested_tabs_polyfill = "
			(function() {
				if (typeof window.elementorModules !== 'undefined' && window.elementorModules.frontend) {
					if (!window.elementorModules.frontend.handlers) {
						window.elementorModules.frontend.handlers = {};
					}
					if (!window.elementorModules.frontend.handlers.NestedTabs) {
						window.elementorModules.frontend.handlers.NestedTabs = class NestedTabs extends (window.elementorModules.frontend.handlers.Base || class {}) {
							getDefaultSettings() {
								return { selectors: {}, classes: {} };
							}
						};
					}
				}
			})();
		";

		if ( wp_script_is( 'elementor-frontend', 'registered' ) ) {
			wp_add_inline_script( 'elementor-frontend', $nested_tabs_polyfill, 'after' );
		}
		if ( wp_script_is( 'elementor-pro-frontend', 'registered' ) ) {
			wp_add_inline_script( 'elementor-pro-frontend', $nested_tabs_polyfill, 'before' );
		}
	}, 99 );

	add_action( 'wp_head', function() {
		?>
		<script id="elementor-pro-compat-polyfill">
			(function() {
				function applyPolyfill() {
					if (window.elementorModules && window.elementorModules.frontend) {
						if (!window.elementorModules.frontend.handlers) {
							window.elementorModules.frontend.handlers = {};
						}
						if (!window.elementorModules.frontend.handlers.NestedTabs) {
							window.elementorModules.frontend.handlers.NestedTabs = class NestedTabs extends (window.elementorModules.frontend.handlers.Base || class {}) {
								getDefaultSettings() {
									return { selectors: {}, classes: {} };
								}
							};
						}
					}
				}
				applyPolyfill();
				document.addEventListener('DOMContentLoaded', applyPolyfill);

				window.addEventListener('load', function() {
					setTimeout(function() {
						if (window.jQuery && typeof window.Swiper !== 'undefined') {
							jQuery('.elementor-widget-slides').each(function() {
								var $widget = jQuery(this);
								var $slider = $widget.find('.elementor-slides-wrapper');
								if ($slider.length && !$slider.hasClass('swiper-initialized') && !$slider.data('swiper')) {
									var rawSettings = $widget.attr('data-settings') || '{}';
									var settings = {};
									try { settings = JSON.parse(rawSettings); } catch(e) {}
									var swiperInstance = new window.Swiper($slider[0], {
										slidesPerView: 1,
										loop: settings.infinite === 'yes',
										speed: parseInt(settings.transition_speed) || 500,
										effect: settings.transition || 'slide',
										autoplay: settings.autoplay === 'yes' ? {
											delay: parseInt(settings.autoplay_speed) || 4500,
											disableOnInteraction: settings.pause_on_interaction === 'yes'
										} : false
									});
									$slider.data('swiper', swiperInstance);
								}
							});
						}
					}, 300);
				});
			})();
		</script>
		<style id="elementor-cards-hero-custom-fix">
			/* Cor da legenda no hero (Escola de idiomas... Desde de 1998) */
			.elementor-element.elementor-element-fbecdbd .widget-image-caption,
			.elementor-element.elementor-element-fbecdbd figcaption {
				color: #FFFFFF !important;
				text-shadow: 0 1px 4px rgba(0, 0, 0, 0.6);
			}

			/* Correção dos cards de Notícias e proporções */
			.elementor-posts--skin-cards .elementor-posts-container {
				align-items: stretch !important;
			}
			.elementor-posts--skin-cards .elementor-post {
				display: flex !important;
				flex-direction: column !important;
				height: 100% !important;
			}
			.elementor-posts--skin-cards .elementor-post__card {
				display: flex !important;
				flex-direction: column !important;
				flex: 1 1 auto !important;
				width: 100% !important;
				height: 100% !important;
			}
			.elementor-posts--skin-cards .elementor-post__thumbnail__link {
				position: relative !important;
				display: block !important;
				width: 100% !important;
				overflow: hidden !important;
			}
			.elementor-posts--skin-cards .elementor-post__thumbnail {
				position: relative !important;
				width: 100% !important;
				padding-bottom: 60% !important;
				overflow: hidden !important;
				background-color: transparent !important;
			}
			.elementor-posts--skin-cards .elementor-post__thumbnail img {
				position: absolute !important;
				top: 0 !important;
				left: 0 !important;
				width: 100% !important;
				height: 100% !important;
				max-width: none !important;
				max-height: none !important;
				object-fit: cover !important;
				object-position: center !important;
				transform: none !important;
				margin: 0 !important;
			}
			.elementor-posts__hover-gradient .elementor-post__card .elementor-post__thumbnail__link:after {
				pointer-events: none;
			}
			.elementor-posts--skin-cards .elementor-post__text {
				display: flex !important;
				flex-direction: column !important;
				flex-grow: 1 !important;
			}
			.elementor-posts--skin-cards .elementor-post__excerpt {
				flex-grow: 1 !important;
			}
			.elementor-posts--skin-cards .elementor-post__read-more {
				margin-top: auto !important;
				padding-top: 15px !important;
			}

			/* Correção do slider / hero animado */
			.elementor-widget-slides .elementor-swiper {
				position: relative;
				overflow: hidden;
			}
			.elementor-slides-wrapper.swiper-container,
			.elementor-slides-wrapper.swiper {
				overflow: hidden;
				position: relative;
			}
		</style>
		<?php
	}, 1 );
}

