<?php
/**
 * Generador Visual de Shortcodes con vista previa interactiva en tiempo real y copiado en un clic.
 *
 * @package LineaDeTiempoWP\Admin
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Admin;

use LineaDeTiempoWP\Core\Options;
use LineaDeTiempoWP\Core\PostType;
use LineaDeTiempoWP\Frontend\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pantalla de Generador Visual de `[linea_tiempo ...]`.
 */
final class GeneratorPage {

	/**
	 * Registra hooks si fueran necesarios.
	 *
	 * @return void
	 */
	public function register(): void {
		// Renderizado vía Menu::register_menus().
	}

	/**
	 * Renderiza el generador visual con vista previa en vivo.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Acceso denegado.', 'linea-de-tiempo-wp' ), 403 );
		}

		$opts       = Options::all();
		$post_types = get_post_types( [ 'public' => true ], 'objects' );
		$terms      = get_terms(
			[
				'taxonomy'   => PostType::TAXONOMY,
				'hide_empty' => false,
			]
		);
		if ( is_wp_error( $terms ) ) {
			$terms = [];
		}
		?>
		<div class="wrap ldtwp-admin-wrap">
			<?php
			Menu::render_saas_header(
				__( 'Generador Visual de Shortcodes', 'linea-de-tiempo-wp' ),
				__( 'Construye tu shortcode [linea_tiempo] visualmente, copia en un clic y previsualiza los cambios al instante.', 'linea-de-tiempo-wp' )
			);
			?>

			<div class="ldtwp-generator-layout" id="ldtwp_generator_root">
				<aside class="ldtwp-card-box ldtwp-gen-controls">
					<h2><?php esc_html_e( 'Parámetros de la línea de tiempo', 'linea-de-tiempo-wp' ); ?></h2>

					<div class="ldtwp-field">
						<label for="gen_source"><strong><?php esc_html_e( 'Fuente de datos', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="gen_source" data-gen-attr="source" class="ldtwp-select">
							<option value="ldtwp_story"><?php esc_html_e( 'Historias (LineaDeTiempoWP)', 'linea-de-tiempo-wp' ); ?></option>
							<?php foreach ( $post_types as $pt ) : ?>
								<?php if ( 'ldtwp_story' === $pt->name || 'attachment' === $pt->name ) continue; ?>
								<option value="<?php echo esc_attr( $pt->name ); ?>"><?php echo esc_html( $pt->labels->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ldtwp-field">
						<label for="gen_timeline"><strong><?php esc_html_e( 'Línea de tiempo / Categoría', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="gen_timeline" data-gen-attr="timeline" class="ldtwp-select">
							<option value=""><?php esc_html_e( '— Todas las líneas de tiempo —', 'linea-de-tiempo-wp' ); ?></option>
							<?php foreach ( $terms as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name . ' (' . $term->count . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ldtwp-field">
						<label for="gen_layout"><strong><?php esc_html_e( 'Layout', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="gen_layout" data-gen-attr="layout" class="ldtwp-select">
							<?php foreach ( Options::get_allowed_layouts() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $opts['default_layout'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ldtwp-field">
						<label for="gen_skin"><strong><?php esc_html_e( 'Skin visual', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="gen_skin" data-gen-attr="skin" class="ldtwp-select">
							<?php foreach ( Options::get_allowed_skins() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $opts['default_skin'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ldtwp-field-grid">
						<div class="ldtwp-field">
							<label for="gen_orderby"><strong><?php esc_html_e( 'Ordenar por', 'linea-de-tiempo-wp' ); ?></strong></label>
							<select id="gen_orderby" data-gen-attr="orderby" class="ldtwp-select">
								<option value="date_meta"><?php esc_html_e( 'Fecha histórica', 'linea-de-tiempo-wp' ); ?></option>
								<option value="manual"><?php esc_html_e( 'Orden manual', 'linea-de-tiempo-wp' ); ?></option>
								<option value="post_date"><?php esc_html_e( 'Fecha WP', 'linea-de-tiempo-wp' ); ?></option>
								<option value="title"><?php esc_html_e( 'Título', 'linea-de-tiempo-wp' ); ?></option>
							</select>
						</div>
						<div class="ldtwp-field">
							<label for="gen_order"><strong><?php esc_html_e( 'Orden', 'linea-de-tiempo-wp' ); ?></strong></label>
							<select id="gen_order" data-gen-attr="order" class="ldtwp-select">
								<option value="DESC" <?php selected( $opts['default_order'], 'DESC' ); ?>>DESC</option>
								<option value="ASC" <?php selected( $opts['default_order'], 'ASC' ); ?>>ASC</option>
							</select>
						</div>
					</div>

					<div class="ldtwp-field-grid">
						<div class="ldtwp-field">
							<label for="gen_per_page"><strong><?php esc_html_e( 'Por página', 'linea-de-tiempo-wp' ); ?></strong></label>
							<input type="number" id="gen_per_page" data-gen-attr="per_page" value="<?php echo esc_attr( (string) $opts['default_per_page'] ); ?>" min="1" max="100" class="ldtwp-input" />
						</div>
						<div class="ldtwp-field">
							<label for="gen_horizontal_visible"><strong><?php esc_html_e( 'Tarjetas en Horizontal (1–6)', 'linea-de-tiempo-wp' ); ?></strong></label>
							<input type="number" id="gen_horizontal_visible" data-gen-attr="horizontal_visible" value="<?php echo esc_attr( (string) $opts['horizontal_visible'] ); ?>" min="1" max="6" class="ldtwp-input" />
						</div>
					</div>
					<div class="ldtwp-field">
						<label for="gen_dark_mode"><strong><?php esc_html_e( 'Modo Oscuro', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="gen_dark_mode" data-gen-attr="dark_mode" class="ldtwp-select">
							<option value="auto" <?php selected( $opts['dark_mode'], 'auto' ); ?>><?php esc_html_e( 'Automático', 'linea-de-tiempo-wp' ); ?></option>
							<option value="light" <?php selected( $opts['dark_mode'], 'light' ); ?>><?php esc_html_e( 'Claro', 'linea-de-tiempo-wp' ); ?></option>
							<option value="dark" <?php selected( $opts['dark_mode'], 'dark' ); ?>><?php esc_html_e( 'Oscuro', 'linea-de-tiempo-wp' ); ?></option>
						</select>
					</div>

					<div class="ldtwp-field">
						<label for="gen_animation"><strong><?php esc_html_e( 'Animación', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="gen_animation" data-gen-attr="animation" class="ldtwp-select">
							<?php foreach ( Options::get_allowed_animations() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $opts['animation'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ldtwp-gen-checks">
						<label><input type="checkbox" data-gen-attr="scroll_progress" <?php checked( (bool) $opts['scroll_progress'] ); ?> /> <?php esc_html_e( 'Barra de progreso en scroll', 'linea-de-tiempo-wp' ); ?></label>
						<label><input type="checkbox" data-gen-attr="year_navigator" <?php checked( (bool) $opts['year_navigator'] ); ?> /> <?php esc_html_e( 'Navegador por años', 'linea-de-tiempo-wp' ); ?></label>
						<label><input type="checkbox" data-gen-attr="live_search" <?php checked( (bool) $opts['live_search'] ); ?> /> <?php esc_html_e( 'Buscador en vivo', 'linea-de-tiempo-wp' ); ?></label>
						<label><input type="checkbox" data-gen-attr="category_filters" <?php checked( (bool) $opts['category_filters'] ); ?> /> <?php esc_html_e( 'Filtros de categoría', 'linea-de-tiempo-wp' ); ?></label>
						<label><input type="checkbox" data-gen-attr="modal" <?php checked( (bool) $opts['open_in_modal'] ); ?> /> <?php esc_html_e( 'Abrir historias en modal', 'linea-de-tiempo-wp' ); ?></label>
					</div>
				</aside>

				<main class="ldtwp-gen-stage">
					<div class="ldtwp-card-box ldtwp-shortcode-output-box">
						<label for="ldtwp_generated_shortcode"><strong><?php esc_html_e( 'Shortcode generado', 'linea-de-tiempo-wp' ); ?></strong></label>
						<div class="ldtwp-copy-row">
							<input type="text" id="ldtwp_generated_shortcode" class="ldtwp-input ldtwp-code-input" readonly value="[linea_tiempo]" />
							<button type="button" class="ldtwp-btn ldtwp-btn-primary" id="ldtwp_copy_shortcode_btn">
								<?php esc_html_e( 'Copiar Shortcode', 'linea-de-tiempo-wp' ); ?>
							</button>
						</div>
					</div>

					<div class="ldtwp-card-box ldtwp-preview-box">
						<div class="ldtwp-preview-head">
							<h2><?php esc_html_e( 'Vista previa interactiva en tiempo real', 'linea-de-tiempo-wp' ); ?></h2>
							<span class="ldtwp-preview-status" id="ldtwp_preview_status"></span>
						</div>
						<div class="ldtwp-preview-canvas" id="ldtwp_preview_canvas">
							<?php echo Renderer::render( [ 'schema' => '0' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>
				</main>
			</div>
		</div>
		<?php
	}
}
