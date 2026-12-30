<?php
/**
 * Metaboxes avanzados con pestañas internas para las historias de LineaDeTiempoWP.
 * Soporta fechas históricas (anteriores a 1970 y A.C./D.C.), modo paso/etapa,
 * galería, video embebido (YouTube/Vimeo/MP4), personalización visual y enlaces/modal.
 *
 * @package LineaDeTiempoWP\Core
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra, renderiza y guarda de forma segura los metadatos de cada historia.
 */
final class Metaboxes {

	/**
	 * Acción del nonce de guardado.
	 */
	private const NONCE_ACTION = 'ldtwp_save_story_meta';

	/**
	 * Nombre del campo nonce.
	 */
	private const NONCE_NAME = 'ldtwp_story_meta_nonce';

	/**
	 * Íconos SVG predefinidos disponibles para marcadores de nodo.
	 *
	 * @return array<string, array{label: string, path: string}>
	 */
	public static function get_preset_icons(): array {
		return [
			'dot'      => [
				'label' => __( 'Punto clásico', 'linea-de-tiempo-wp' ),
				'path'  => '<circle cx="12" cy="12" r="5" fill="currentColor"/>',
			],
			'star'     => [
				'label' => __( 'Estrella / Hito', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>',
			],
			'flag'     => [
				'label' => __( 'Bandera / Meta', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M5 3h2v18H5V3zm4 1h10l-2 5 2 5H9V4z"/>',
			],
			'rocket'   => [
				'label' => __( 'Lanzamiento', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M12 2c3.5 2 5 5.5 5 9l2 2v3l-3-1-1 3h-6l-1-3-3 1v-3l2-2c0-3.5 1.5-7 5-9zm0 6a2 2 0 100 4 2 2 0 000-4z"/>',
			],
			'award'    => [
				'label' => __( 'Premio / Logro', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M12 2a6 6 0 100 12 6 6 0 000-12zm-4 13.5V22l4-2 4 2v-6.5a7.9 7.9 0 01-8 0z"/>',
			],
			'calendar' => [
				'label' => __( 'Calendario', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M7 2h2v2h6V2h2v2h3v18H4V4h3V2zm-1 7v11h12V9H6z"/>',
			],
			'code'     => [
				'label' => __( 'Tecnología / Código', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M8.7 16.3L4.4 12l4.3-4.3 1.4 1.4L7.2 12l2.9 2.9-1.4 1.4zm6.6 0l-1.4-1.4 2.9-2.9-2.9-2.9 1.4-1.4 4.3 4.3-4.3 4.3z"/>',
			],
			'heart'    => [
				'label' => __( 'Corazón / Historia', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>',
			],
			'book'     => [
				'label' => __( 'Libro / Educación', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M4 4a2 2 0 012-2h12a2 2 0 012 2v16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm4 2v12h8V6H8z"/>',
			],
			'globe'    => [
				'label' => __( 'Mundo / Expansión', 'linea-de-tiempo-wp' ),
				'path'  => '<path fill="currentColor" d="M12 2a10 10 0 100 20 10 10 0 000-20zm7.9 9h-3.1a15.3 15.3 0 00-1.4-5 8 8 0 014.5 5zM12 4c1 1.4 1.8 3.6 2.1 7H9.9c.3-3.4 1.1-5.6 2.1-7zM4.1 13h3.1c.2 1.8.7 3.5 1.4 5a8 8 0 01-4.5-5zm3.1-2H4.1a8 8 0 014.5-5c-.7 1.5-1.2 3.2-1.4 5zm4.8 9c-1-1.4-1.8-3.6-2.1-7h4.2c-.3 3.4-1.1 5.6-2.1 7zm3.4-2c.7-1.5 1.2-3.2 1.4-5h3.1a8 8 0 01-4.5 5z"/>',
			],
		];
	}

	/**
	 * Registra hooks de metaboxes.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );
		add_action( 'save_post_' . PostType::POST_TYPE, [ $this, 'save_meta' ], 10, 2 );
	}

	/**
	 * Añade el metabox principal al editor de historias.
	 *
	 * @return void
	 */
	public function add_meta_boxes(): void {
		add_meta_box(
			'ldtwp_story_settings',
			__( 'Configuración de la Historia — LineaDeTiempoWP', 'linea-de-tiempo-wp' ),
			[ $this, 'render_metabox' ],
			PostType::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Renderiza el metabox moderno con pestañas internas.
	 *
	 * @param \WP_Post $post Post actual.
	 * @return void
	 */
	public function render_metabox( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$meta = self::get_story_meta( $post->ID );
		$months = [
			0  => __( '— Sin mes —', 'linea-de-tiempo-wp' ),
			1  => __( 'Enero', 'linea-de-tiempo-wp' ),
			2  => __( 'Febrero', 'linea-de-tiempo-wp' ),
			3  => __( 'Marzo', 'linea-de-tiempo-wp' ),
			4  => __( 'Abril', 'linea-de-tiempo-wp' ),
			5  => __( 'Mayo', 'linea-de-tiempo-wp' ),
			6  => __( 'Junio', 'linea-de-tiempo-wp' ),
			7  => __( 'Julio', 'linea-de-tiempo-wp' ),
			8  => __( 'Agosto', 'linea-de-tiempo-wp' ),
			9  => __( 'Septiembre', 'linea-de-tiempo-wp' ),
			10 => __( 'Octubre', 'linea-de-tiempo-wp' ),
			11 => __( 'Noviembre', 'linea-de-tiempo-wp' ),
			12 => __( 'Diciembre', 'linea-de-tiempo-wp' ),
		];
		$icons = self::get_preset_icons();
		?>
		<div class="ldtwp-metabox" data-ldtwp-tabs>
			<div class="ldtwp-metabox-tabs" role="tablist">
				<button type="button" class="ldtwp-metabox-tab is-active" role="tab" aria-selected="true" data-tab="chronology">
					<span class="dashicons dashicons-calendar-alt"></span>
					<?php esc_html_e( 'Fecha / Paso y Orden', 'linea-de-tiempo-wp' ); ?>
				</button>
				<button type="button" class="ldtwp-metabox-tab" role="tab" aria-selected="false" data-tab="media">
					<span class="dashicons dashicons-format-gallery"></span>
					<?php esc_html_e( 'Galería y Video', 'linea-de-tiempo-wp' ); ?>
				</button>
				<button type="button" class="ldtwp-metabox-tab" role="tab" aria-selected="false" data-tab="style">
					<span class="dashicons dashicons-art"></span>
					<?php esc_html_e( 'Diseño, Ícono y Enlace', 'linea-de-tiempo-wp' ); ?>
				</button>
			</div>

			<!-- Pestaña 1: Fecha / Paso -->
			<div class="ldtwp-metabox-panel is-active" data-panel="chronology">
				<div class="ldtwp-field-grid">
					<div class="ldtwp-field">
						<label for="ldtwp_date_mode"><strong><?php esc_html_e( 'Tipo de cronología', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="ldtwp_date_mode" name="ldtwp_date_mode" class="ldtwp-select" data-ldtwp-date-mode>
							<option value="date" <?php selected( $meta['date_mode'], 'date' ); ?>><?php esc_html_e( 'Fecha exacta o histórica (soporta A.C. / D.C. y < 1970)', 'linea-de-tiempo-wp' ); ?></option>
							<option value="step" <?php selected( $meta['date_mode'], 'step' ); ?>><?php esc_html_e( 'Paso / Etapa personalizada (ej. Paso 1, Q1 2026)', 'linea-de-tiempo-wp' ); ?></option>
						</select>
					</div>

					<div class="ldtwp-field">
						<label for="ldtwp_manual_order"><strong><?php esc_html_e( 'Orden manual', 'linea-de-tiempo-wp' ); ?></strong></label>
						<input type="number" id="ldtwp_manual_order" name="ldtwp_manual_order" value="<?php echo esc_attr( (string) $meta['manual_order'] ); ?>" class="ldtwp-input" step="1" />
						<p class="description"><?php esc_html_e( 'Usado cuando el orden es Manual (también puedes arrastrar filas en el listado).', 'linea-de-tiempo-wp' ); ?></p>
					</div>
				</div>

				<div class="ldtwp-mode-group" data-mode-group="date" <?php echo 'step' === $meta['date_mode'] ? 'hidden' : ''; ?>>
					<div class="ldtwp-field-grid ldtwp-field-grid-4">
						<div class="ldtwp-field">
							<label for="ldtwp_era"><strong><?php esc_html_e( 'Era', 'linea-de-tiempo-wp' ); ?></strong></label>
							<select id="ldtwp_era" name="ldtwp_era" class="ldtwp-select">
								<option value="AD" <?php selected( $meta['era'], 'AD' ); ?>><?php esc_html_e( 'D.C. (Después de Cristo)', 'linea-de-tiempo-wp' ); ?></option>
								<option value="BC" <?php selected( $meta['era'], 'BC' ); ?>><?php esc_html_e( 'A.C. (Antes de Cristo)', 'linea-de-tiempo-wp' ); ?></option>
							</select>
						</div>
						<div class="ldtwp-field">
							<label for="ldtwp_year"><strong><?php esc_html_e( 'Año', 'linea-de-tiempo-wp' ); ?></strong></label>
							<input type="number" id="ldtwp_year" name="ldtwp_year" value="<?php echo esc_attr( (string) $meta['year'] ); ?>" min="1" max="999999" class="ldtwp-input" placeholder="2026" />
						</div>
						<div class="ldtwp-field">
							<label for="ldtwp_month"><strong><?php esc_html_e( 'Mes (opcional)', 'linea-de-tiempo-wp' ); ?></strong></label>
							<select id="ldtwp_month" name="ldtwp_month" class="ldtwp-select">
								<?php foreach ( $months as $num => $label ) : ?>
									<option value="<?php echo esc_attr( (string) $num ); ?>" <?php selected( (int) $meta['month'], $num ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ldtwp-field">
							<label for="ldtwp_day"><strong><?php esc_html_e( 'Día (opcional)', 'linea-de-tiempo-wp' ); ?></strong></label>
							<input type="number" id="ldtwp_day" name="ldtwp_day" value="<?php echo esc_attr( $meta['day'] > 0 ? (string) $meta['day'] : '' ); ?>" min="1" max="31" class="ldtwp-input" placeholder="15" />
						</div>
					</div>
					<div class="ldtwp-field">
						<label for="ldtwp_custom_date_text"><strong><?php esc_html_e( 'Etiqueta de fecha visible (opcional)', 'linea-de-tiempo-wp' ); ?></strong></label>
						<input type="text" id="ldtwp_custom_date_text" name="ldtwp_custom_date_text" value="<?php echo esc_attr( $meta['custom_date_text'] ); ?>" class="ldtwp-input" placeholder="<?php esc_attr_e( 'Ej: Siglo V A.C., Verano de 1969, 12 Oct 1492', 'linea-de-tiempo-wp' ); ?>" />
						<p class="description"><?php esc_html_e( 'Si se deja vacío, se formatea automáticamente usando el Año, Mes, Día y Era indicados arriba.', 'linea-de-tiempo-wp' ); ?></p>
					</div>
				</div>

				<div class="ldtwp-mode-group" data-mode-group="step" <?php echo 'step' !== $meta['date_mode'] ? 'hidden' : ''; ?>>
					<div class="ldtwp-field-grid">
						<div class="ldtwp-field">
							<label for="ldtwp_step_label"><strong><?php esc_html_e( 'Texto del paso o etapa', 'linea-de-tiempo-wp' ); ?></strong></label>
							<input type="text" id="ldtwp_step_label" name="ldtwp_step_label" value="<?php echo esc_attr( $meta['step_label'] ); ?>" class="ldtwp-input" placeholder="<?php esc_attr_e( 'Ej: Paso 1, Fase Inicial, Q1 2026', 'linea-de-tiempo-wp' ); ?>" />
						</div>
						<div class="ldtwp-field">
							<label for="ldtwp_step_sublabel"><strong><?php esc_html_e( 'Subtítulo de etapa (opcional)', 'linea-de-tiempo-wp' ); ?></strong></label>
							<input type="text" id="ldtwp_step_sublabel" name="ldtwp_step_sublabel" value="<?php echo esc_attr( $meta['step_sublabel'] ); ?>" class="ldtwp-input" placeholder="<?php esc_attr_e( 'Ej: Investigación y Descubrimiento', 'linea-de-tiempo-wp' ); ?>" />
						</div>
					</div>
				</div>
			</div>

			<!-- Pestaña 2: Multimedia -->
			<div class="ldtwp-metabox-panel" data-panel="media">
				<div class="ldtwp-field">
					<label for="ldtwp_media_type"><strong><?php esc_html_e( 'Tipo de multimedia en la tarjeta', 'linea-de-tiempo-wp' ); ?></strong></label>
					<select id="ldtwp_media_type" name="ldtwp_media_type" class="ldtwp-select" data-ldtwp-media-type>
						<option value="featured" <?php selected( $meta['media_type'], 'featured' ); ?>><?php esc_html_e( 'Imagen destacada de WordPress', 'linea-de-tiempo-wp' ); ?></option>
						<option value="gallery" <?php selected( $meta['media_type'], 'gallery' ); ?>><?php esc_html_e( 'Galería / Slideshow de múltiples imágenes', 'linea-de-tiempo-wp' ); ?></option>
						<option value="video" <?php selected( $meta['media_type'], 'video' ); ?>><?php esc_html_e( 'Video embebido (YouTube, Vimeo o MP4 con carga diferida)', 'linea-de-tiempo-wp' ); ?></option>
						<option value="none" <?php selected( $meta['media_type'], 'none' ); ?>><?php esc_html_e( 'Sin multimedia', 'linea-de-tiempo-wp' ); ?></option>
					</select>
				</div>

				<div class="ldtwp-media-group" data-media-group="gallery" <?php echo 'gallery' !== $meta['media_type'] ? 'hidden' : ''; ?>>
					<label><strong><?php esc_html_e( 'Imágenes de la galería', 'linea-de-tiempo-wp' ); ?></strong></label>
					<input type="hidden" id="ldtwp_gallery_ids" name="ldtwp_gallery_ids" value="<?php echo esc_attr( implode( ',', $meta['gallery_ids'] ) ); ?>" />
					<div class="ldtwp-gallery-preview" id="ldtwp_gallery_preview">
						<?php
						foreach ( $meta['gallery_ids'] as $img_id ) {
							$thumb = wp_get_attachment_image_url( $img_id, 'thumbnail' );
							if ( $thumb ) {
								echo '<div class="ldtwp-gallery-item" data-id="' . esc_attr( (string) $img_id ) . '">';
								echo '<img src="' . esc_url( $thumb ) . '" alt="" />';
								echo '<button type="button" class="ldtwp-gallery-remove" aria-label="' . esc_attr__( 'Quitar imagen', 'linea-de-tiempo-wp' ) . '">&times;</button>';
								echo '</div>';
							}
						}
						?>
					</div>
					<button type="button" class="button button-secondary" id="ldtwp_add_gallery_btn">
						<span class="dashicons dashicons-plus-alt2"></span>
						<?php esc_html_e( 'Seleccionar imágenes de la biblioteca', 'linea-de-tiempo-wp' ); ?>
					</button>
				</div>

				<div class="ldtwp-media-group" data-media-group="video" <?php echo 'video' !== $meta['media_type'] ? 'hidden' : ''; ?>>
					<div class="ldtwp-field">
						<label for="ldtwp_video_url"><strong><?php esc_html_e( 'URL del video (YouTube, Vimeo o archivo MP4)', 'linea-de-tiempo-wp' ); ?></strong></label>
						<input type="url" id="ldtwp_video_url" name="ldtwp_video_url" value="<?php echo esc_url( $meta['video_url'] ); ?>" class="ldtwp-input" placeholder="https://www.youtube.com/watch?v=..." />
						<p class="description"><?php esc_html_e( 'Se renderiza con una fachada ligera (Lazy Facade) para no cargar iframes hasta que el usuario haga clic.', 'linea-de-tiempo-wp' ); ?></p>
					</div>
					<div class="ldtwp-field">
						<label for="ldtwp_video_poster"><strong><?php esc_html_e( 'Imagen de portada personalizada del video (opcional)', 'linea-de-tiempo-wp' ); ?></strong></label>
						<div class="ldtwp-inline-upload">
							<input type="url" id="ldtwp_video_poster" name="ldtwp_video_poster" value="<?php echo esc_url( $meta['video_poster'] ); ?>" class="ldtwp-input" placeholder="https://..." />
							<button type="button" class="button" data-ldtwp-media-target="#ldtwp_video_poster"><?php esc_html_e( 'Elegir', 'linea-de-tiempo-wp' ); ?></button>
						</div>
					</div>
				</div>
			</div>

			<!-- Pestaña 3: Diseño, Ícono y Enlace -->
			<div class="ldtwp-metabox-panel" data-panel="style">
				<div class="ldtwp-field-grid">
					<div class="ldtwp-field">
						<label for="ldtwp_accent_color"><strong><?php esc_html_e( 'Color de acento individual', 'linea-de-tiempo-wp' ); ?></strong></label>
						<div class="ldtwp-color-row">
							<input type="color" id="ldtwp_accent_color_picker" value="<?php echo esc_attr( $meta['accent_color'] ?: '#4f46e5' ); ?>" data-sync-input="#ldtwp_accent_color" />
							<input type="text" id="ldtwp_accent_color" name="ldtwp_accent_color" value="<?php echo esc_attr( $meta['accent_color'] ); ?>" class="ldtwp-input" placeholder="<?php esc_attr_e( 'Por defecto del tema', 'linea-de-tiempo-wp' ); ?>" />
						</div>
					</div>
					<div class="ldtwp-field">
						<label for="ldtwp_badge_slug"><strong><?php esc_html_e( 'Etiqueta destacada (Badge)', 'linea-de-tiempo-wp' ); ?></strong></label>
						<?php $configured_badges = Options::get( 'badges', Options::get_default_badges() ); ?>
						<select id="ldtwp_badge_slug" name="ldtwp_badge_slug" class="ldtwp-select" data-ldtwp-badge-select>
							<option value="" data-badge-color=""><?php esc_html_e( '— Ningún badge predefinido —', 'linea-de-tiempo-wp' ); ?></option>
							<?php if ( is_array( $configured_badges ) ) : ?>
								<?php foreach ( $configured_badges as $b ) : ?>
									<option
										value="<?php echo esc_attr( (string) $b['slug'] ); ?>"
										data-badge-color="<?php echo esc_attr( (string) ( $b['color'] ?? '' ) ); ?>"
										<?php selected( $meta['badge_slug'], (string) $b['slug'] ); ?>
									>
										<?php echo esc_html( (string) $b['label'] ); ?>
									</option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
						<p class="description"><?php esc_html_e( 'El color de acento individual y el fondo de la tarjeta se enlazan automáticamente al color del badge elegido.', 'linea-de-tiempo-wp' ); ?></p>
						<input type="text" id="ldtwp_badge_text" name="ldtwp_badge_text" value="<?php echo esc_attr( $meta['badge_text'] ); ?>" class="ldtwp-input" style="margin-top:0.45rem;" placeholder="<?php esc_attr_e( 'O escribe una etiqueta personalizada (opcional)', 'linea-de-tiempo-wp' ); ?>" />
					</div>
				</div>

				<div class="ldtwp-field">
					<label><strong><?php esc_html_e( 'Ícono del marcador en la línea', 'linea-de-tiempo-wp' ); ?></strong></label>
					<div class="ldtwp-icon-grid">
						<?php foreach ( $icons as $key => $icon_data ) : ?>
							<label class="ldtwp-icon-option <?php echo $meta['icon'] === $key ? 'is-selected' : ''; ?>">
								<input type="radio" name="ldtwp_icon" value="<?php echo esc_attr( $key ); ?>" <?php checked( $meta['icon'], $key ); ?> />
								<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><?php echo wp_kses( $icon_data['path'], [ 'path' => [ 'fill' => true, 'd' => true ], 'circle' => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true ] ] ); ?></svg>
								<span><?php echo esc_html( $icon_data['label'] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="ldtwp-field-grid">
					<div class="ldtwp-field">
						<label for="ldtwp_icon_image"><strong><?php esc_html_e( 'O imagen personalizada para el nodo (opcional)', 'linea-de-tiempo-wp' ); ?></strong></label>
						<div class="ldtwp-inline-upload">
							<input type="url" id="ldtwp_icon_image" name="ldtwp_icon_image" value="<?php echo esc_url( $meta['icon_image'] ); ?>" class="ldtwp-input" placeholder="https://..." />
							<button type="button" class="button" data-ldtwp-media-target="#ldtwp_icon_image"><?php esc_html_e( 'Elegir', 'linea-de-tiempo-wp' ); ?></button>
						</div>
					</div>
					<div class="ldtwp-field">
						<label for="ldtwp_custom_link"><strong><?php esc_html_e( 'Enlace externo personalizado (opcional)', 'linea-de-tiempo-wp' ); ?></strong></label>
						<input type="url" id="ldtwp_custom_link" name="ldtwp_custom_link" value="<?php echo esc_url( $meta['custom_link'] ); ?>" class="ldtwp-input" placeholder="https://..." />
					</div>
				</div>

				<div class="ldtwp-field-grid">
					<div class="ldtwp-field">
						<label class="ldtwp-switch-label">
							<input type="checkbox" name="ldtwp_link_new_tab" value="1" <?php checked( $meta['link_new_tab'] ); ?> />
							<span><?php esc_html_e( 'Abrir enlace externo en nueva pestaña', 'linea-de-tiempo-wp' ); ?></span>
						</label>
					</div>
					<div class="ldtwp-field">
						<label for="ldtwp_action_mode"><strong><?php esc_html_e( 'Comportamiento al hacer clic', 'linea-de-tiempo-wp' ); ?></strong></label>
						<select id="ldtwp_action_mode" name="ldtwp_action_mode" class="ldtwp-select">
							<option value="default" <?php selected( $meta['action_mode'], 'default' ); ?>><?php esc_html_e( 'Usar ajuste global', 'linea-de-tiempo-wp' ); ?></option>
							<option value="modal" <?php selected( $meta['action_mode'], 'modal' ); ?>><?php esc_html_e( 'Abrir en Popup / Modal accesible', 'linea-de-tiempo-wp' ); ?></option>
							<option value="link" <?php selected( $meta['action_mode'], 'link' ); ?>><?php esc_html_e( 'Ir a la página o enlace externo', 'linea-de-tiempo-wp' ); ?></option>
							<option value="none" <?php selected( $meta['action_mode'], 'none' ); ?>><?php esc_html_e( 'Sin enlace (solo lectura)', 'linea-de-tiempo-wp' ); ?></option>
						</select>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Guarda los metadatos de la historia con verificación estricta de seguridad.
	 *
	 * @param int      $post_id ID del post.
	 * @param \WP_Post $post    Objeto post.
	 * @return void
	 */
	public function save_meta( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || PostType::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$date_mode = isset( $_POST['ldtwp_date_mode'] ) ? sanitize_key( wp_unslash( $_POST['ldtwp_date_mode'] ) ) : 'date';
		$date_mode = in_array( $date_mode, [ 'date', 'step' ], true ) ? $date_mode : 'date';

		$era = isset( $_POST['ldtwp_era'] ) ? strtoupper( sanitize_key( wp_unslash( $_POST['ldtwp_era'] ) ) ) : 'AD';
		$era = in_array( $era, [ 'AD', 'BC' ], true ) ? $era : 'AD';

		$year  = isset( $_POST['ldtwp_year'] ) && '' !== $_POST['ldtwp_year'] ? max( 1, min( 999999, absint( $_POST['ldtwp_year'] ) ) ) : (int) gmdate( 'Y' );
		$month = isset( $_POST['ldtwp_month'] ) ? max( 0, min( 12, absint( $_POST['ldtwp_month'] ) ) ) : 0;
		$day   = isset( $_POST['ldtwp_day'] ) && '' !== $_POST['ldtwp_day'] ? max( 0, min( 31, absint( $_POST['ldtwp_day'] ) ) ) : 0;

		$custom_date_text = isset( $_POST['ldtwp_custom_date_text'] ) ? sanitize_text_field( wp_unslash( $_POST['ldtwp_custom_date_text'] ) ) : '';
		$step_label       = isset( $_POST['ldtwp_step_label'] ) ? sanitize_text_field( wp_unslash( $_POST['ldtwp_step_label'] ) ) : '';
		$step_sublabel    = isset( $_POST['ldtwp_step_sublabel'] ) ? sanitize_text_field( wp_unslash( $_POST['ldtwp_step_sublabel'] ) ) : '';
		$manual_order     = isset( $_POST['ldtwp_manual_order'] ) ? (int) $_POST['ldtwp_manual_order'] : 0;

		$media_type = isset( $_POST['ldtwp_media_type'] ) ? sanitize_key( wp_unslash( $_POST['ldtwp_media_type'] ) ) : 'featured';
		$media_type = in_array( $media_type, [ 'featured', 'gallery', 'video', 'none' ], true ) ? $media_type : 'featured';

		$gallery_raw = isset( $_POST['ldtwp_gallery_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ldtwp_gallery_ids'] ) ) : '';
		$gallery_ids = array_values( array_filter( array_map( 'absint', explode( ',', $gallery_raw ) ) ) );

		$video_url    = isset( $_POST['ldtwp_video_url'] ) ? esc_url_raw( wp_unslash( $_POST['ldtwp_video_url'] ) ) : '';
		$video_poster = isset( $_POST['ldtwp_video_poster'] ) ? esc_url_raw( wp_unslash( $_POST['ldtwp_video_poster'] ) ) : '';

		$accent_raw   = isset( $_POST['ldtwp_accent_color'] ) ? sanitize_text_field( wp_unslash( $_POST['ldtwp_accent_color'] ) ) : '';
		$accent_color = '' !== $accent_raw ? Options::sanitize_color( $accent_raw, '' ) : '';

		$badge_slug = isset( $_POST['ldtwp_badge_slug'] ) ? sanitize_title( wp_unslash( $_POST['ldtwp_badge_slug'] ) ) : '';
		$badge_text = isset( $_POST['ldtwp_badge_text'] ) ? sanitize_text_field( wp_unslash( $_POST['ldtwp_badge_text'] ) ) : '';

		// Enlazar automáticamente el color de acento individual al color del Badge elegido.
		if ( '' !== $badge_slug ) {
			$configured_badges = Options::get( 'badges', Options::get_default_badges() );
			if ( is_array( $configured_badges ) ) {
				foreach ( $configured_badges as $b ) {
					if ( (string) ( $b['slug'] ?? '' ) === $badge_slug && ! empty( $b['color'] ) ) {
						$accent_color = Options::sanitize_color( $b['color'], $accent_color );
						break;
					}
				}
			}
		}

		$icon = isset( $_POST['ldtwp_icon'] ) ? sanitize_key( wp_unslash( $_POST['ldtwp_icon'] ) ) : 'dot';
		if ( ! array_key_exists( $icon, self::get_preset_icons() ) ) {
			$icon = 'dot';
		}

		$icon_image   = isset( $_POST['ldtwp_icon_image'] ) ? esc_url_raw( wp_unslash( $_POST['ldtwp_icon_image'] ) ) : '';
		$custom_link  = isset( $_POST['ldtwp_custom_link'] ) ? esc_url_raw( wp_unslash( $_POST['ldtwp_custom_link'] ) ) : '';
		$link_new_tab = ! empty( $_POST['ldtwp_link_new_tab'] ) ? '1' : '0';

		$action_mode = isset( $_POST['ldtwp_action_mode'] ) ? sanitize_key( wp_unslash( $_POST['ldtwp_action_mode'] ) ) : 'default';
		$action_mode = in_array( $action_mode, [ 'default', 'modal', 'link', 'none' ], true ) ? $action_mode : 'default';

		$sort_key = self::compute_sort_key( $era, $year, $month, $day );

		update_post_meta( $post_id, '_ldtwp_date_mode', $date_mode );
		update_post_meta( $post_id, '_ldtwp_era', $era );
		update_post_meta( $post_id, '_ldtwp_year', $year );
		update_post_meta( $post_id, '_ldtwp_month', $month );
		update_post_meta( $post_id, '_ldtwp_day', $day );
		update_post_meta( $post_id, '_ldtwp_sort_key', $sort_key );
		update_post_meta( $post_id, '_ldtwp_custom_date_text', $custom_date_text );
		update_post_meta( $post_id, '_ldtwp_step_label', $step_label );
		update_post_meta( $post_id, '_ldtwp_step_sublabel', $step_sublabel );
		update_post_meta( $post_id, '_ldtwp_manual_order', $manual_order );
		update_post_meta( $post_id, '_ldtwp_media_type', $media_type );
		update_post_meta( $post_id, '_ldtwp_gallery_ids', $gallery_ids );
		update_post_meta( $post_id, '_ldtwp_video_url', $video_url );
		update_post_meta( $post_id, '_ldtwp_video_poster', $video_poster );
		update_post_meta( $post_id, '_ldtwp_accent_color', $accent_color );
		update_post_meta( $post_id, '_ldtwp_badge_slug', $badge_slug );
		update_post_meta( $post_id, '_ldtwp_badge_text', $badge_text );
		update_post_meta( $post_id, '_ldtwp_icon', $icon );
		update_post_meta( $post_id, '_ldtwp_icon_image', $icon_image );
		update_post_meta( $post_id, '_ldtwp_custom_link', $custom_link );
		update_post_meta( $post_id, '_ldtwp_link_new_tab', $link_new_tab );
		update_post_meta( $post_id, '_ldtwp_action_mode', $action_mode );
	}

	/**
	 * Calcula una clave numérica de orden cronológico que soporta A.C. (negativo) y D.C. (positivo) sin depender de Unix timestamps.
	 *
	 * @param string $era   'BC' o 'AD'.
	 * @param int    $year  Año positivo.
	 * @param int    $month Mes (0-12).
	 * @param int    $day   Día (0-31).
	 * @return int
	 */
	public static function compute_sort_key( string $era, int $year, int $month, int $day ): int {
		$signed_year = ( 'BC' === $era ) ? -$year : $year;
		return ( $signed_year * 10000 ) + ( $month * 100 ) + $day;
	}

	/**
	 * Obtiene todos los metadatos normalizados de una historia.
	 *
	 * @param int $post_id ID de la historia.
	 * @return array<string, mixed>
	 */
	public static function get_story_meta( int $post_id ): array {
		$gallery = get_post_meta( $post_id, '_ldtwp_gallery_ids', true );
		if ( ! is_array( $gallery ) ) {
			$gallery = [];
		}

		$post_year = (int) get_the_date( 'Y', $post_id );
		$saved_yr  = get_post_meta( $post_id, '_ldtwp_year', true );

		return [
			'date_mode'        => (string) ( get_post_meta( $post_id, '_ldtwp_date_mode', true ) ?: 'date' ),
			'era'              => (string) ( get_post_meta( $post_id, '_ldtwp_era', true ) ?: 'AD' ),
			'year'             => '' !== $saved_yr ? (int) $saved_yr : ( $post_year > 0 ? $post_year : (int) gmdate( 'Y' ) ),
			'month'            => (int) get_post_meta( $post_id, '_ldtwp_month', true ),
			'day'              => (int) get_post_meta( $post_id, '_ldtwp_day', true ),
			'sort_key'         => (int) get_post_meta( $post_id, '_ldtwp_sort_key', true ),
			'custom_date_text' => (string) get_post_meta( $post_id, '_ldtwp_custom_date_text', true ),
			'step_label'       => (string) get_post_meta( $post_id, '_ldtwp_step_label', true ),
			'step_sublabel'    => (string) get_post_meta( $post_id, '_ldtwp_step_sublabel', true ),
			'manual_order'     => (int) get_post_meta( $post_id, '_ldtwp_manual_order', true ),
			'media_type'       => (string) ( get_post_meta( $post_id, '_ldtwp_media_type', true ) ?: 'featured' ),
			'gallery_ids'      => array_values( array_filter( array_map( 'absint', $gallery ) ) ),
			'video_url'        => (string) get_post_meta( $post_id, '_ldtwp_video_url', true ),
			'video_poster'     => (string) get_post_meta( $post_id, '_ldtwp_video_poster', true ),
			'accent_color'     => (string) get_post_meta( $post_id, '_ldtwp_accent_color', true ),
			'badge_slug'       => (string) get_post_meta( $post_id, '_ldtwp_badge_slug', true ),
			'badge_text'       => (string) get_post_meta( $post_id, '_ldtwp_badge_text', true ),
			'icon'             => (string) ( get_post_meta( $post_id, '_ldtwp_icon', true ) ?: 'dot' ),
			'icon_image'       => (string) get_post_meta( $post_id, '_ldtwp_icon_image', true ),
			'custom_link'      => (string) get_post_meta( $post_id, '_ldtwp_custom_link', true ),
			'link_new_tab'     => '1' === (string) get_post_meta( $post_id, '_ldtwp_link_new_tab', true ),
			'action_mode'      => (string) ( get_post_meta( $post_id, '_ldtwp_action_mode', true ) ?: 'default' ),
		];
	}

	/**
	 * Devuelve la etiqueta de fecha o paso formateada para mostrar en el frontend/admin.
	 *
	 * @param int $post_id ID del post.
	 * @return string
	 */
	public static function get_formatted_story_date( int $post_id ): string {
		if ( PostType::POST_TYPE !== get_post_type( $post_id ) ) {
			$format = (string) Options::get( 'date_format', 'd M Y' );
			return (string) get_the_date( $format, $post_id );
		}

		$meta = self::get_story_meta( $post_id );
		if ( 'step' === $meta['date_mode'] ) {
			return '' !== $meta['step_label'] ? $meta['step_label'] : __( 'Etapa', 'linea-de-tiempo-wp' );
		}

		if ( '' !== $meta['custom_date_text'] ) {
			return $meta['custom_date_text'];
		}

		$months_short = [
			1  => __( 'Ene', 'linea-de-tiempo-wp' ),
			2  => __( 'Feb', 'linea-de-tiempo-wp' ),
			3  => __( 'Mar', 'linea-de-tiempo-wp' ),
			4  => __( 'Abr', 'linea-de-tiempo-wp' ),
			5  => __( 'May', 'linea-de-tiempo-wp' ),
			6  => __( 'Jun', 'linea-de-tiempo-wp' ),
			7  => __( 'Jul', 'linea-de-tiempo-wp' ),
			8  => __( 'Ago', 'linea-de-tiempo-wp' ),
			9  => __( 'Sep', 'linea-de-tiempo-wp' ),
			10 => __( 'Oct', 'linea-de-tiempo-wp' ),
			11 => __( 'Nov', 'linea-de-tiempo-wp' ),
			12 => __( 'Dic', 'linea-de-tiempo-wp' ),
		];

		$parts = [];
		if ( $meta['day'] > 0 ) {
			$parts[] = sprintf( '%02d', $meta['day'] );
		}
		if ( $meta['month'] > 0 && isset( $months_short[ $meta['month'] ] ) ) {
			$parts[] = $months_short[ $meta['month'] ];
		}
		$year_str = (string) $meta['year'];
		if ( 'BC' === $meta['era'] ) {
			$year_str .= ' A.C.';
		} elseif ( $meta['year'] < 1000 ) {
			$year_str .= ' D.C.';
		}
		$parts[] = $year_str;

		return implode( ' ', $parts );
	}

	/**
	 * Devuelve la etiqueta de agrupación (Año o Etapa) para el Year Navigator y Tabs Layout.
	 *
	 * @param int $post_id ID del post.
	 * @return string
	 */
	public static function get_story_group_label( int $post_id ): string {
		if ( PostType::POST_TYPE !== get_post_type( $post_id ) ) {
			return (string) get_the_date( 'Y', $post_id );
		}

		$meta = self::get_story_meta( $post_id );
		if ( 'step' === $meta['date_mode'] ) {
			return '' !== $meta['step_label'] ? $meta['step_label'] : __( 'Etapa', 'linea-de-tiempo-wp' );
		}

		$label = (string) $meta['year'];
		if ( 'BC' === $meta['era'] ) {
			$label .= ' A.C.';
		} elseif ( $meta['year'] < 1000 ) {
			$label .= ' D.C.';
		}
		return $label;
	}
}
