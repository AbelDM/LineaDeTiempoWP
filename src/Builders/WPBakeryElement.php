<?php
/**
 * Integración segura con WPBakery Page Builder (`vc_map`).
 * Solo se registra si WPBakery está activo.
 *
 * @package LineaDeTiempoWP\Builders
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Builders;

use LineaDeTiempoWP\Core\Options;
use LineaDeTiempoWP\Core\PostType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mapea el shortcode `[linea_tiempo]` como elemento nativo en WPBakery Page Builder.
 */
final class WPBakeryElement {

	/**
	 * Registra el hook de inicialización de WPBakery.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'vc_before_init', [ $this, 'map_element' ] );
	}

	/**
	 * Registra el elemento visual en WPBakery.
	 *
	 * @return void
	 */
	public function map_element(): void {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		$terms    = get_terms( [ 'taxonomy' => PostType::TAXONOMY, 'hide_empty' => false ] );
		$cat_opts = [ __( 'Todas las líneas de tiempo', 'linea-de-tiempo-wp' ) => '' ];
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_opts[ $term->name ] = $term->slug;
			}
		}

		vc_map(
			[
				'name'        => __( 'LineaDeTiempoWP', 'linea-de-tiempo-wp' ),
				'base'        => 'linea_tiempo',
				'category'    => __( 'Contenido', 'linea-de-tiempo-wp' ),
				'description' => __( 'Línea de tiempo interactiva con 6 layouts, skins y modo oscuro.', 'linea-de-tiempo-wp' ),
				'icon'        => LDTWP_URL . 'assets/images/icon.svg',
				'params'      => [
					[
						'type'        => 'dropdown',
						'heading'     => __( 'Línea de tiempo / Categoría', 'linea-de-tiempo-wp' ),
						'param_name'  => 'timeline',
						'value'       => $cat_opts,
						'admin_label' => true,
					],
					[
						'type'        => 'dropdown',
						'heading'     => __( 'Layout', 'linea-de-tiempo-wp' ),
						'param_name'  => 'layout',
						'value'       => array_flip( Options::get_allowed_layouts() ),
						'admin_label' => true,
					],
					[
						'type'       => 'dropdown',
						'heading'    => __( 'Skin visual', 'linea-de-tiempo-wp' ),
						'param_name' => 'skin',
						'value'      => array_flip( Options::get_allowed_skins() ),
					],
					[
						'type'       => 'dropdown',
						'heading'    => __( 'Orden', 'linea-de-tiempo-wp' ),
						'param_name' => 'order',
						'value'      => [
							__( 'Descendente', 'linea-de-tiempo-wp' ) => 'DESC',
							__( 'Ascendente', 'linea-de-tiempo-wp' )  => 'ASC',
						],
					],
					[
						'type'       => 'textfield',
						'heading'    => __( 'Historias por página', 'linea-de-tiempo-wp' ),
						'param_name' => 'per_page',
						'value'      => '10',
					],
					[
						'type'       => 'textfield',
						'heading'    => __( 'Tarjetas visibles en Horizontal (1–6)', 'linea-de-tiempo-wp' ),
						'param_name' => 'horizontal_visible',
						'value'      => '3',
					],
					[
						'type'       => 'dropdown',
						'heading'    => __( 'Modo Oscuro', 'linea-de-tiempo-wp' ),
						'param_name' => 'dark_mode',
						'value'      => [
							__( 'Automático', 'linea-de-tiempo-wp' ) => 'auto',
							__( 'Claro', 'linea-de-tiempo-wp' )      => 'light',
							__( 'Oscuro', 'linea-de-tiempo-wp' )     => 'dark',
						],
					],
				],
			]
		);
	}
}
