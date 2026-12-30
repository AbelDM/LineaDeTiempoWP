<?php
/**
 * Endpoints AJAX para carga paginada ("Cargar más") en frontend y vista previa en vivo en backend.
 *
 * @package LineaDeTiempoWP\Frontend
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestiona peticiones AJAX con validación estricta de nonces y permisos.
 */
final class Ajax {

	/**
	 * Registra los hooks AJAX.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_ajax_ldtwp_load_more', [ $this, 'load_more' ] );
		add_action( 'wp_ajax_nopriv_ldtwp_load_more', [ $this, 'load_more' ] );
		add_action( 'wp_ajax_ldtwp_live_preview', [ $this, 'live_preview' ] );
	}

	/**
	 * Carga la siguiente página de historias para el botón "Cargar más".
	 *
	 * @return void
	 */
	public function load_more(): void {
		check_ajax_referer( 'ldtwp_frontend_nonce', 'nonce' );

		$raw_config = isset( $_POST['config'] ) ? wp_unslash( $_POST['config'] ) : '{}';
		$decoded    = is_string( $raw_config ) ? json_decode( $raw_config, true ) : [];
		if ( ! is_array( $decoded ) ) {
			$decoded = [];
		}

		$page               = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 2;
		$offset             = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
		$decoded['paged']   = $page;
		$config             = Query::normalize_atts( $decoded );
		$query              = Query::execute( $config );

		$items = [];
		if ( $query->have_posts() ) {
			foreach ( $query->posts as $post ) {
				if ( $post instanceof \WP_Post ) {
					$items[] = Query::map_post( $post, $config );
				}
			}
		}

		$html = Renderer::render_items_html( $items, $config, $offset );

		wp_send_json_success(
			[
				'html'      => $html,
				'page'      => $page,
				'max_pages' => (int) $query->max_num_pages,
				'has_more'  => $page < (int) $query->max_num_pages,
				'count'     => count( $items ),
			]
		);
	}

	/**
	 * Renderiza una vista previa real para el Generador Visual de Shortcodes en el admin.
	 *
	 * @return void
	 */
	public function live_preview(): void {
		check_ajax_referer( 'ldtwp_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permisos insuficientes.', 'linea-de-tiempo-wp' ) ], 403 );
		}

		$raw_atts = isset( $_POST['atts'] ) ? wp_unslash( $_POST['atts'] ) : '{}';
		$atts     = is_string( $raw_atts ) ? json_decode( $raw_atts, true ) : [];
		if ( ! is_array( $atts ) ) {
			$atts = [];
		}

		$atts['schema'] = '0';
		$html           = Renderer::render( $atts );

		wp_send_json_success( [ 'html' => $html ] );
	}
}
