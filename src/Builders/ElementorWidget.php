<?php
/**
 * Integración segura con Elementor Page Builder.
 * Solo registra el widget si Elementor está instalado y activo.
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
 * Conecta el widget de LineaDeTiempoWP con Elementor cuando está disponible.
 */
final class ElementorWidget {

	/**
	 * Registra el hook de widgets de Elementor de forma segura.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'elementor/widgets/register', [ $this, 'register_widget' ] );
	}

	/**
	 * Registra la instancia del widget en el gestor de widgets de Elementor.
	 *
	 * @param object $widgets_manager Gestor de widgets de Elementor.
	 * @return void
	 */
	public function register_widget( object $widgets_manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}

		$widget = new class() extends \Elementor\Widget_Base {
			public function get_name(): string {
				return 'ldtwp_timeline';
			}

			public function get_title(): string {
				return __( 'LineaDeTiempoWP', 'linea-de-tiempo-wp' );
			}

			public function get_icon(): string {
				return 'eicon-time-line';
			}

			public function get_categories(): array {
				return [ 'general' ];
			}

			protected function register_controls(): void {
				$this->start_controls_section(
					'ldtwp_content',
					[
						'label' => __( 'Configuración de Línea de Tiempo', 'linea-de-tiempo-wp' ),
					]
				);

				$terms        = get_terms( [ 'taxonomy' => PostType::TAXONOMY, 'hide_empty' => false ] );
				$term_options = [ '' => __( 'Todas las líneas de tiempo', 'linea-de-tiempo-wp' ) ];
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						$term_options[ $term->slug ] = $term->name;
					}
				}

				$this->add_control(
					'timeline',
					[
						'label'   => __( 'Línea de tiempo / Categoría', 'linea-de-tiempo-wp' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => '',
						'options' => $term_options,
					]
				);

				$this->add_control(
					'layout',
					[
						'label'   => __( 'Layout', 'linea-de-tiempo-wp' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'vertical-both',
						'options' => Options::get_allowed_layouts(),
					]
				);

				$this->add_control(
					'skin',
					[
						'label'   => __( 'Skin visual', 'linea-de-tiempo-wp' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'modern',
						'options' => Options::get_allowed_skins(),
					]
				);

				$this->add_control(
					'order',
					[
						'label'   => __( 'Orden', 'linea-de-tiempo-wp' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'DESC',
						'options' => [
							'DESC' => __( 'Descendente', 'linea-de-tiempo-wp' ),
							'ASC'  => __( 'Ascendente', 'linea-de-tiempo-wp' ),
						],
					]
				);

				$this->add_control(
					'per_page',
					[
						'label'   => __( 'Historias por página', 'linea-de-tiempo-wp' ),
						'type'    => \Elementor\Controls_Manager::NUMBER,
						'default' => 10,
						'min'     => 1,
						'max'     => 100,
					]
				);

				$this->add_control(
					'horizontal_visible',
					[
						'label'   => __( 'Tarjetas visibles en Horizontal (1–6)', 'linea-de-tiempo-wp' ),
						'type'    => \Elementor\Controls_Manager::NUMBER,
						'default' => 3,
						'min'     => 1,
						'max'     => 6,
					]
				);

				$this->add_control(
					'dark_mode',
					[
						'label'   => __( 'Modo Oscuro', 'linea-de-tiempo-wp' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'auto',
						'options' => [
							'auto'  => __( 'Automático', 'linea-de-tiempo-wp' ),
							'light' => __( 'Claro', 'linea-de-tiempo-wp' ),
							'dark'  => __( 'Oscuro', 'linea-de-tiempo-wp' ),
						],
					]
				);

				$this->add_control(
					'live_search',
					[
						'label'        => __( 'Buscador en vivo', 'linea-de-tiempo-wp' ),
						'type'         => \Elementor\Controls_Manager::SWITCHER,
						'return_value' => '1',
						'default'      => '1',
					]
				);

				$this->add_control(
					'year_navigator',
					[
						'label'        => __( 'Navegador por años', 'linea-de-tiempo-wp' ),
						'type'         => \Elementor\Controls_Manager::SWITCHER,
						'return_value' => '1',
						'default'      => '1',
					]
				);

				$this->end_controls_section();
			}

			protected function render(): void {
				$settings = $this->get_settings_for_display();
				echo Renderer::render(
					[
						'timeline'       => (string) ( $settings['timeline'] ?? '' ),
						'layout'         => (string) ( $settings['layout'] ?? 'vertical-both' ),
						'skin'           => (string) ( $settings['skin'] ?? 'modern' ),
						'order'          => (string) ( $settings['order'] ?? 'DESC' ),
						'per_page'           => absint( $settings['per_page'] ?? 10 ),
						'horizontal_visible' => absint( $settings['horizontal_visible'] ?? 3 ),
						'dark_mode'      => (string) ( $settings['dark_mode'] ?? 'auto' ),
						'live_search'    => '1' === (string) ( $settings['live_search'] ?? '0' ) ? '1' : '0',
						'year_navigator' => '1' === (string) ( $settings['year_navigator'] ?? '0' ) ? '1' : '0',
					]
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		};

		$widgets_manager->register( $widget );
	}
}
