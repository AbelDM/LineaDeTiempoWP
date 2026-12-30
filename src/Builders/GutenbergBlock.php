<?php
/**
 * Bloque nativo de Gutenberg (`linea-de-tiempo-wp/timeline`) con renderizado dinámico en servidor.
 *
 * @package LineaDeTiempoWP\Builders
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Builders;

use LineaDeTiempoWP\Core\Options;
use LineaDeTiempoWP\Core\PostType;
use LineaDeTiempoWP\Frontend\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra el bloque Gutenberg y sus opciones en el editor de bloques.
 */
final class GutenbergBlock {

	/**
	 * Registra los hooks del bloque.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'register_block' ] );
	}

	/**
	 * Registra el script del editor y el tipo de bloque dinámico.
	 *
	 * @return void
	 */
	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'ldtwp-block-editor',
			LDTWP_URL . 'assets/js/block.js',
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ],
			LDTWP_VERSION,
			true
		);

		$terms = get_terms(
			[
				'taxonomy'   => PostType::TAXONOMY,
				'hide_empty' => false,
			]
		);
		$timeline_opts = [ [ 'label' => __( 'Todas las líneas de tiempo', 'linea-de-tiempo-wp' ), 'value' => '' ] ];
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$timeline_opts[] = [
					'label' => $term->name,
					'value' => $term->slug,
				];
			}
		}

		$layouts = [];
		foreach ( Options::get_allowed_layouts() as $k => $v ) {
			$layouts[] = [ 'label' => $v, 'value' => $k ];
		}

		$skins = [];
		foreach ( Options::get_allowed_skins() as $k => $v ) {
			$skins[] = [ 'label' => $v, 'value' => $k ];
		}

		$animations = [];
		foreach ( Options::get_allowed_animations() as $k => $v ) {
			$animations[] = [ 'label' => $v, 'value' => $k ];
		}

		wp_localize_script(
			'ldtwp-block-editor',
			'ldtwpBlockData',
			[
				'timelines'  => $timeline_opts,
				'layouts'    => $layouts,
				'skins'      => $skins,
				'animations' => $animations,
			]
		);

		register_block_type(
			'linea-de-tiempo-wp/timeline',
			[
				'api_version'     => 2,
				'editor_script'   => 'ldtwp-block-editor',
				'editor_style'    => 'ldtwp-frontend',
				'render_callback' => [ $this, 'render_block' ],
				'attributes'      => [
					'source'           => [ 'type' => 'string', 'default' => 'ldtwp_story' ],
					'timeline'         => [ 'type' => 'string', 'default' => '' ],
					'layout'           => [ 'type' => 'string', 'default' => 'vertical-both' ],
					'skin'             => [ 'type' => 'string', 'default' => 'modern' ],
					'order'            => [ 'type' => 'string', 'default' => 'DESC' ],
					'orderby'          => [ 'type' => 'string', 'default' => 'date_meta' ],
					'per_page'           => [ 'type' => 'number', 'default' => 10 ],
					'horizontal_visible' => [ 'type' => 'number', 'default' => 3 ],
					'dark_mode'        => [ 'type' => 'string', 'default' => 'auto' ],
					'animation'        => [ 'type' => 'string', 'default' => 'fade-up' ],
					'scroll_progress'  => [ 'type' => 'boolean', 'default' => true ],
					'year_navigator'   => [ 'type' => 'boolean', 'default' => true ],
					'live_search'      => [ 'type' => 'boolean', 'default' => true ],
					'category_filters' => [ 'type' => 'boolean', 'default' => true ],
					'modal'            => [ 'type' => 'boolean', 'default' => true ],
				],
			]
		);
	}

	/**
	 * Renderiza el bloque en frontend y en ServerSideRender del editor.
	 *
	 * @param array<string, mixed> $attributes Atributos del bloque.
	 * @return string
	 */
	public function render_block( array $attributes ): string {
		$is_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;
		if ( $is_editor ) {
			$attributes['schema'] = '0';
		}
		return Renderer::render( $attributes );
	}
}
