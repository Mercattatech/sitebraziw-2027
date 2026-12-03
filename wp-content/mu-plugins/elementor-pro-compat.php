<?php
/**
 * Plugin Name: Elementor & Elementor Pro Compatibility Fix
 * Description: Corrige incompatibilidades entre Elementor 4.x e Elementor Pro 3.11.x, garantindo carregamento do Swiper, animações de hero, layout de cards de notícias e supressão de avisos PHP.
 * Version: 1.0.0
 * Author: Antigravity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. Supressão de warnings PHP no output HTML
if ( ! defined( 'WP_DEBUG_DISPLAY' ) ) {
	define( 'WP_DEBUG_DISPLAY', false );
}
@ini_set( 'display_errors', 0 );

// 2. Enfileirar Swiper (scripts e estilos)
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

// 3. Script no cabeçalho e estilos de correção visual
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

			// Garantia adicional de inicialização dos slides do hero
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
