<?php
/**
 * Gestión condicional de assets (CSS y JS) para frontend y admin.
 * Zero-jQuery en frontend; carga estrictamente condicional donde exista el shortcode, bloque o widget.
 *
 * @package LineaDeTiempoWP\Core
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra y encola assets de LineaDeTiempoWP.
 */
final class Assets {

	/**
	 * Bandera para saber si ya se encolaron los assets en frontend.
	 *
	 * @var bool
	 */
	private static bool $frontend_enqueued = false;

	/**
	 * Registra los hooks de encolado.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'register_frontend_assets' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
	}

	/**
	 * Registra (sin encolar todavía) los assets de frontend para carga condicional.
	 *
	 * @return void
	 */
	public function register_frontend_assets(): void {
		wp_register_style(
			'ldtwp-frontend',
			LDTWP_URL . 'assets/css/frontend.css',
			[],
			LDTWP_VERSION
		);

		wp_register_script(
			'ldtwp-frontend',
			LDTWP_URL . 'assets/js/frontend.js',
			[],
			LDTWP_VERSION,
			true
		);

		wp_localize_script(
			'ldtwp-frontend',
			'ldtwpFrontend',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ldtwp_frontend_nonce' ),
				'i18n'    => [
					'loading'       => __( 'Cargando historias...', 'linea-de-tiempo-wp' ),
					'noResults'     => __( 'No se encontraron historias que coincidan con tu búsqueda.', 'linea-de-tiempo-wp' ),
					'loadMore'      => __( 'Cargar más historias', 'linea-de-tiempo-wp' ),
					'closeModal'    => __( 'Cerrar ventana', 'linea-de-tiempo-wp' ),
					'prevSlide'     => __( 'Anterior', 'linea-de-tiempo-wp' ),
					'nextSlide'     => __( 'Siguiente', 'linea-de-tiempo-wp' ),
					'darkModeOn'    => __( 'Cambiar a modo claro', 'linea-de-tiempo-wp' ),
					'darkModeOff'   => __( 'Cambiar a modo oscuro', 'linea-de-tiempo-wp' ),
					'playVideo'     => __( 'Reproducir video', 'linea-de-tiempo-wp' ),
				],
			]
		);
	}

	/**
	 * Encola los assets de frontend de forma condicional cuando se renderiza una línea de tiempo.
	 *
	 * @return void
	 */
	public static function enqueue_frontend(): void {
		if ( self::$frontend_enqueued ) {
			return;
		}
		self::$frontend_enqueued = true;

		if ( ! wp_style_is( 'ldtwp-frontend', 'registered' ) ) {
			( new self() )->register_frontend_assets();
		}

		wp_enqueue_style( 'ldtwp-frontend' );
		wp_enqueue_script( 'ldtwp-frontend' );

		$font_family = (string) Options::get( 'font_family', 'inter' );
		$google_fonts = [
			'inter'        => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
			'poppins'      => 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap',
			'plus-jakarta' => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
		];
		if ( isset( $google_fonts[ $font_family ] ) ) {
			wp_enqueue_style( 'ldtwp-google-font', $google_fonts[ $font_family ], [], null );
		}

		$custom_css = (string) Options::get( 'custom_css', '' );
		if ( '' !== trim( $custom_css ) ) {
			wp_add_inline_style( 'ldtwp-frontend', $custom_css );
		}
	}

	/**
	 * Encola assets modernos de administración únicamente en pantallas del plugin y CPT.
	 *
	 * @param string $hook_suffix Sufijo de la pantalla actual.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_plugin_page = str_contains( $hook_suffix, 'ldtwp-' );
		$is_story_cpt   = PostType::POST_TYPE === $screen->post_type;
		$is_plugins_tbl = 'plugins.php' === $hook_suffix;

		if ( ! $is_plugin_page && ! $is_story_cpt && ! $is_plugins_tbl ) {
			return;
		}

		wp_enqueue_style(
			'ldtwp-admin',
			LDTWP_URL . 'assets/css/admin.css',
			[],
			LDTWP_VERSION
		);

		if ( $is_plugin_page ) {
			wp_enqueue_style(
				'ldtwp-frontend',
				LDTWP_URL . 'assets/css/frontend.css',
				[],
				LDTWP_VERSION
			);
			wp_enqueue_script(
				'ldtwp-frontend',
				LDTWP_URL . 'assets/js/frontend.js',
				[],
				LDTWP_VERSION,
				true
			);
		}

		if ( $is_story_cpt ) {
			wp_enqueue_media();
		}

		wp_enqueue_script(
			'ldtwp-admin',
			LDTWP_URL . 'assets/js/admin.js',
			[],
			LDTWP_VERSION,
			true
		);

		wp_localize_script(
			'ldtwp-admin',
			'ldtwpAdmin',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ldtwp_admin_nonce' ),
				'i18n'    => [
					'copied'           => __( '¡Shortcode copiado al portapapeles!', 'linea-de-tiempo-wp' ),
					'checkingUpdates'  => __( 'Comprobando actualizaciones en GitHub...', 'linea-de-tiempo-wp' ),
					'confirmReset'     => __( '¿Seguro que deseas restablecer toda la configuración a sus valores por defecto?', 'linea-de-tiempo-wp' ),
					'confirmSample'    => __( '¿Deseas crear 6 historias de ejemplo (incluyendo fechas A.C., anteriores a 1970 y pasos) para probar LineaDeTiempoWP?', 'linea-de-tiempo-wp' ),
					'orderSaved'       => __( 'Orden guardado.', 'linea-de-tiempo-wp' ),
					'selectImages'     => __( 'Seleccionar imágenes para la galería', 'linea-de-tiempo-wp' ),
					'selectImage'      => __( 'Seleccionar imagen', 'linea-de-tiempo-wp' ),
					'useSelected'      => __( 'Usar selección', 'linea-de-tiempo-wp' ),
				],
			]
		);
	}
}
