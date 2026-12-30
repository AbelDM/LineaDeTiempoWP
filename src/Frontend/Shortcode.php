<?php
/**
 * Shortcode inteligente `[linea_tiempo ...]` para LineaDeTiempoWP.
 *
 * @package LineaDeTiempoWP\Frontend
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra el shortcode `[linea_tiempo]` y su alias `[linea_de_tiempo]`.
 */
final class Shortcode {

	/**
	 * Registra los shortcodes en WordPress.
	 *
	 * @return void
	 */
	public function register(): void {
		add_shortcode( 'linea_tiempo', [ $this, 'handle' ] );
		add_shortcode( 'linea_de_tiempo', [ $this, 'handle' ] );
	}

	/**
	 * Callback del shortcode.
	 *
	 * @param array<string, mixed>|string $atts Atributos pasados al shortcode.
	 * @return string
	 */
	public function handle( array|string $atts = [] ): string {
		$atts = is_array( $atts ) ? $atts : [];
		return Renderer::render( $atts );
	}
}
