<?php
/**
 * Panel de Ajustes moderno estilo SaaS con 6 pestañas fluidas.
 *
 * @package LineaDeTiempoWP\Admin
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Admin;

use LineaDeTiempoWP\Core\Options;
use LineaDeTiempoWP\Core\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renderiza y guarda la configuración global de LineaDeTiempoWP.
 */
final class SettingsPage {

	/**
	 * Registra los hooks de guardado y restablecimiento.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_post_ldtwp_save_settings', [ $this, 'handle_save' ] );
		add_action( 'wp_ajax_ldtwp_reset_settings', [ $this, 'ajax_reset_settings' ] );
	}

	/**
	 * Guarda las opciones enviadas desde el formulario con verificación estricta.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos para modificar estos ajustes.', 'linea-de-tiempo-wp' ), 403 );
		}

		check_admin_referer( 'ldtwp_save_settings_action', 'ldtwp_settings_nonce' );

		$raw = isset( $_POST['ldtwp'] ) && is_array( $_POST['ldtwp'] ) ? wp_unslash( $_POST['ldtwp'] ) : [];
		Options::save( $raw );

		$active_tab = isset( $_POST['ldtwp_active_tab'] ) ? sanitize_key( wp_unslash( $_POST['ldtwp_active_tab'] ) ) : 'general';
		wp_safe_redirect(
			add_query_arg(
				[
					'page'    => 'ldtwp-settings',
					'tab'     => $active_tab,
					'updated' => '1',
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Restablece todos los ajustes a los valores por defecto vía AJAX.
	 *
	 * @return void
	 */
	public function ajax_reset_settings(): void {
		check_ajax_referer( 'ldtwp_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permisos insuficientes.', 'linea-de-tiempo-wp' ) ], 403 );
		}

		Options::reset();
		wp_send_json_success( [ 'message' => __( 'Ajustes restablecidos a los valores por defecto.', 'linea-de-tiempo-wp' ) ] );
	}

	/**
	 * Renderiza la página completa de ajustes con 6 pestañas.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Acceso denegado.', 'linea-de-tiempo-wp' ), 403 );
		}

		$opts       = Options::all();
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$post_types = get_post_types( [ 'public' => true ], 'objects' );
		$cached     = get_transient( Updater::TRANSIENT_KEY );

		$tabs = [
			'general'       => __( 'General y Fuentes', 'linea-de-tiempo-wp' ),
			'design'        => __( 'Diseño, Skins y Dark Mode', 'linea-de-tiempo-wp' ),
			'typography'    => __( 'Tipografía y Espaciado', 'linea-de-tiempo-wp' ),
			'advanced'      => __( 'Avanzado y SEO', 'linea-de-tiempo-wp' ),
			'import-export' => __( 'Importar / Exportar', 'linea-de-tiempo-wp' ),
			'updates'       => __( 'Actualizaciones y Soporte', 'linea-de-tiempo-wp' ),
		];
		if ( ! array_key_exists( $active_tab, $tabs ) ) {
			$active_tab = 'general';
		}
		?>
		<div class="wrap ldtwp-admin-wrap">
			<?php
			Menu::render_saas_header(
				__( 'Ajustes de LineaDeTiempoWP', 'linea-de-tiempo-wp' ),
				__( 'Configura layouts, estilos, modo oscuro, SEO Schema.org, importación/exportación y actualizaciones.', 'linea-de-tiempo-wp' )
			);
			?>

			<?php if ( isset( $_GET['updated'] ) ) : ?>
				<div class="ldtwp-notice ldtwp-notice-success">
					<?php esc_html_e( 'Configuración guardada correctamente.', 'linea-de-tiempo-wp' ); ?>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ldtwp_import_msg'] ) ) : ?>
				<div class="ldtwp-notice ldtwp-notice-success">
					<?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['ldtwp_import_msg'] ) ) ); ?>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['ldtwp_import_err'] ) ) : ?>
				<div class="ldtwp-notice ldtwp-notice-error">
					<?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['ldtwp_import_err'] ) ) ); ?>
				</div>
			<?php endif; ?>

			<div class="ldtwp-saas-shell" data-ldtwp-admin-tabs>
				<nav class="ldtwp-saas-tabs" role="tablist">
					<?php foreach ( $tabs as $slug => $label ) : ?>
						<button
							type="button"
							class="ldtwp-saas-tab <?php echo $active_tab === $slug ? 'is-active' : ''; ?>"
							role="tab"
							aria-selected="<?php echo $active_tab === $slug ? 'true' : 'false'; ?>"
							data-admin-tab="<?php echo esc_attr( $slug ); ?>"
						>
							<?php echo esc_html( $label ); ?>
						</button>
					<?php endforeach; ?>
				</nav>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ldtwp-settings-form">
					<input type="hidden" name="action" value="ldtwp_save_settings" />
					<input type="hidden" name="ldtwp_active_tab" id="ldtwp_active_tab" value="<?php echo esc_attr( $active_tab ); ?>" />
					<?php wp_nonce_field( 'ldtwp_save_settings_action', 'ldtwp_settings_nonce' ); ?>

					<!-- TAB 1: General y Fuentes de datos -->
					<div class="ldtwp-admin-panel <?php echo 'general' === $active_tab ? 'is-active' : ''; ?>" data-admin-panel="general">
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Fuente de datos y estructura predeterminada', 'linea-de-tiempo-wp' ); ?></h2>
							<div class="ldtwp-field-grid">
								<div class="ldtwp-field">
									<label for="ldtwp_default_source"><strong><?php esc_html_e( 'Fuente de datos por defecto', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_default_source" name="ldtwp[default_source]" class="ldtwp-select">
										<option value="ldtwp_story" <?php selected( $opts['default_source'], 'ldtwp_story' ); ?>><?php esc_html_e( 'Historias de LineaDeTiempoWP (Recomendado)', 'linea-de-tiempo-wp' ); ?></option>
										<?php foreach ( $post_types as $pt ) : ?>
											<?php if ( 'ldtwp_story' === $pt->name || 'attachment' === $pt->name ) continue; ?>
											<option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $opts['default_source'], $pt->name ); ?>>
												<?php echo esc_html( $pt->labels->name . ' (' . $pt->name . ')' ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_default_layout"><strong><?php esc_html_e( 'Layout predeterminado', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_default_layout" name="ldtwp[default_layout]" class="ldtwp-select">
										<?php foreach ( Options::get_allowed_layouts() as $key => $label ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $opts['default_layout'], $key ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_default_orderby"><strong><?php esc_html_e( 'Ordenar por', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_default_orderby" name="ldtwp[default_orderby]" class="ldtwp-select">
										<option value="date_meta" <?php selected( $opts['default_orderby'], 'date_meta' ); ?>><?php esc_html_e( 'Fecha histórica de la historia', 'linea-de-tiempo-wp' ); ?></option>
										<option value="manual" <?php selected( $opts['default_orderby'], 'manual' ); ?>><?php esc_html_e( 'Orden manual (Drag & Drop)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="post_date" <?php selected( $opts['default_orderby'], 'post_date' ); ?>><?php esc_html_e( 'Fecha de publicación en WordPress', 'linea-de-tiempo-wp' ); ?></option>
										<option value="title" <?php selected( $opts['default_orderby'], 'title' ); ?>><?php esc_html_e( 'Título alfabético', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_default_order"><strong><?php esc_html_e( 'Dirección del orden', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_default_order" name="ldtwp[default_order]" class="ldtwp-select">
										<option value="DESC" <?php selected( $opts['default_order'], 'DESC' ); ?>><?php esc_html_e( 'Descendente (Más reciente primero)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="ASC" <?php selected( $opts['default_order'], 'ASC' ); ?>><?php esc_html_e( 'Ascendente (Cronológico antiguo a nuevo)', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_default_per_page"><strong><?php esc_html_e( 'Historias por página', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_default_per_page" name="ldtwp[default_per_page]" value="<?php echo esc_attr( (string) $opts['default_per_page'] ); ?>" min="1" max="200" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_horizontal_visible"><strong><?php esc_html_e( 'Tarjetas visibles en layout Horizontal (1–6)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_horizontal_visible" name="ldtwp[horizontal_visible]" value="<?php echo esc_attr( (string) $opts['horizontal_visible'] ); ?>" min="1" max="6" class="ldtwp-input" />
									<p class="description"><?php esc_html_e( 'Cantidad de tarjetas visibles simultáneamente en el carrusel horizontal en escritorio.', 'linea-de-tiempo-wp' ); ?></p>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_pagination_type"><strong><?php esc_html_e( 'Tipo de paginación', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_pagination_type" name="ldtwp[pagination_type]" class="ldtwp-select">
										<option value="load_more" <?php selected( $opts['pagination_type'], 'load_more' ); ?>><?php esc_html_e( 'Botón AJAX "Cargar más" con Skeleton', 'linea-de-tiempo-wp' ); ?></option>
										<option value="classic" <?php selected( $opts['pagination_type'], 'classic' ); ?>><?php esc_html_e( 'Paginación numérica clásica', 'linea-de-tiempo-wp' ); ?></option>
										<option value="none" <?php selected( $opts['pagination_type'], 'none' ); ?>><?php esc_html_e( 'Mostrar todas sin paginación', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_content_mode"><strong><?php esc_html_e( 'Contenido de tarjeta', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_content_mode" name="ldtwp[content_mode]" class="ldtwp-select">
										<option value="excerpt" <?php selected( $opts['content_mode'], 'excerpt' ); ?>><?php esc_html_e( 'Extracto resumido', 'linea-de-tiempo-wp' ); ?></option>
										<option value="full" <?php selected( $opts['content_mode'], 'full' ); ?>><?php esc_html_e( 'Contenido completo', 'linea-de-tiempo-wp' ); ?></option>
										<option value="none" <?php selected( $opts['content_mode'], 'none' ); ?>><?php esc_html_e( 'Solo título y fecha', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_excerpt_length"><strong><?php esc_html_e( 'Palabras del extracto', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_excerpt_length" name="ldtwp[excerpt_length]" value="<?php echo esc_attr( (string) $opts['excerpt_length'] ); ?>" min="5" max="200" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_read_more_text"><strong><?php esc_html_e( 'Texto del enlace "Leer más"', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="text" id="ldtwp_read_more_text" name="ldtwp[read_more_text]" value="<?php echo esc_attr( (string) $opts['read_more_text'] ); ?>" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_date_format"><strong><?php esc_html_e( 'Formato de fecha para entradas del blog', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="text" id="ldtwp_date_format" name="ldtwp[date_format]" value="<?php echo esc_attr( (string) $opts['date_format'] ); ?>" class="ldtwp-input" />
								</div>
							</div>

							<div class="ldtwp-toggles-grid">
								<?php self::render_toggle( 'open_in_modal', __( 'Abrir historias en Popup/Modal accesible por defecto', 'linea-de-tiempo-wp' ), (bool) $opts['open_in_modal'] ); ?>
							</div>
						</div>

						<div class="ldtwp-card-box ldtwp-sample-box">
							<div>
								<h3><?php esc_html_e( '¿Deseas probar rápidamente?', 'linea-de-tiempo-wp' ); ?></h3>
								<p><?php esc_html_e( 'LineaDeTiempoWP nunca crea datos automáticamente al activarse. Si lo deseas, puedes generar 6 historias de demostración (incluyendo fechas A.C., anteriores a 1970 y modo Roadmap).', 'linea-de-tiempo-wp' ); ?></p>
							</div>
							<button type="button" class="ldtwp-btn ldtwp-btn-secondary" id="ldtwp_load_sample_btn">
								<?php esc_html_e( 'Cargar datos de ejemplo', 'linea-de-tiempo-wp' ); ?>
							</button>
						</div>
					</div>

					<!-- TAB 2: Diseño, Skins, Colores y Modo Oscuro -->
					<div class="ldtwp-admin-panel <?php echo 'design' === $active_tab ? 'is-active' : ''; ?>" data-admin-panel="design">
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Skins, Paleta de Colores y Modo Oscuro', 'linea-de-tiempo-wp' ); ?></h2>
							<div class="ldtwp-field-grid">
								<div class="ldtwp-field">
									<label for="ldtwp_default_skin"><strong><?php esc_html_e( 'Skin visual', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_default_skin" name="ldtwp[default_skin]" class="ldtwp-select">
										<?php foreach ( Options::get_allowed_skins() as $key => $label ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $opts['default_skin'], $key ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_dark_mode"><strong><?php esc_html_e( 'Modo Oscuro', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_dark_mode" name="ldtwp[dark_mode]" class="ldtwp-select">
										<option value="auto" <?php selected( $opts['dark_mode'], 'auto' ); ?>><?php esc_html_e( 'Automático (Detecta prefers-color-scheme)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="light" <?php selected( $opts['dark_mode'], 'light' ); ?>><?php esc_html_e( 'Siempre Claro', 'linea-de-tiempo-wp' ); ?></option>
										<option value="dark" <?php selected( $opts['dark_mode'], 'dark' ); ?>><?php esc_html_e( 'Siempre Oscuro', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>

								<?php
								$color_fields = [
									'primary_color'       => __( 'Color primario (acento y nodos)', 'linea-de-tiempo-wp' ),
									'secondary_color'     => __( 'Color secundario (degradados y badges)', 'linea-de-tiempo-wp' ),
									'line_color'          => __( 'Color base de la línea central', 'linea-de-tiempo-wp' ),
									'line_progress_color' => __( 'Color de progreso en scroll', 'linea-de-tiempo-wp' ),
									'card_bg'             => __( 'Fondo de tarjetas (acepta HEX o RGBA)', 'linea-de-tiempo-wp' ),
									'card_text'           => __( 'Color de títulos y texto principal', 'linea-de-tiempo-wp' ),
									'card_muted'          => __( 'Color de texto secundario', 'linea-de-tiempo-wp' ),
								];
								foreach ( $color_fields as $key => $label ) :
									$hex_preview = str_starts_with( (string) $opts[ $key ], '#' ) ? (string) $opts[ $key ] : '#4f46e5';
									?>
									<div class="ldtwp-field">
										<label for="ldtwp_<?php echo esc_attr( $key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
										<div class="ldtwp-color-row">
											<input type="color" value="<?php echo esc_attr( $hex_preview ); ?>" data-sync-input="#ldtwp_<?php echo esc_attr( $key ); ?>" />
											<input type="text" id="ldtwp_<?php echo esc_attr( $key ); ?>" name="ldtwp[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $opts[ $key ] ); ?>" class="ldtwp-input" />
										</div>
									</div>
								<?php endforeach; ?>

								<div class="ldtwp-field">
									<label for="ldtwp_card_radius"><strong><?php esc_html_e( 'Radio de bordes de tarjetas (px)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_card_radius" name="ldtwp[card_radius]" value="<?php echo esc_attr( (string) $opts['card_radius'] ); ?>" min="0" max="40" class="ldtwp-input" />
								</div>
							</div>

							<div class="ldtwp-toggles-grid">
								<?php
								self::render_toggle( 'show_dark_toggle', __( 'Mostrar interruptor de Modo Oscuro al visitante', 'linea-de-tiempo-wp' ), (bool) $opts['show_dark_toggle'] );
								self::render_toggle( 'show_badges_bar', __( 'Mostrar barra de Badges destacados antes de la línea de tiempo', 'linea-de-tiempo-wp' ), (bool) $opts['show_badges_bar'] );
								?>
							</div>
						</div>

						<!-- Personalización del botón "Leer Hito" -->
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Botón "Leer Hito"', 'linea-de-tiempo-wp' ); ?></h2>
							<div class="ldtwp-field-grid">
								<?php
								$btn_colors = [
									'btn_bg'         => __( 'Color de fondo del botón', 'linea-de-tiempo-wp' ),
									'btn_text'       => __( 'Color de texto del botón', 'linea-de-tiempo-wp' ),
									'btn_hover_bg'   => __( 'Color de fondo (Hover)', 'linea-de-tiempo-wp' ),
									'btn_hover_text' => __( 'Color de texto (Hover)', 'linea-de-tiempo-wp' ),
								];
								foreach ( $btn_colors as $bkey => $blabel ) :
									$bhex = str_starts_with( (string) $opts[ $bkey ], '#' ) ? (string) $opts[ $bkey ] : '#4f46e5';
									?>
									<div class="ldtwp-field">
										<label for="ldtwp_<?php echo esc_attr( $bkey ); ?>"><strong><?php echo esc_html( $blabel ); ?></strong></label>
										<div class="ldtwp-color-row">
											<input type="color" value="<?php echo esc_attr( $bhex ); ?>" data-sync-input="#ldtwp_<?php echo esc_attr( $bkey ); ?>" />
											<input type="text" id="ldtwp_<?php echo esc_attr( $bkey ); ?>" name="ldtwp[<?php echo esc_attr( $bkey ); ?>]" value="<?php echo esc_attr( (string) $opts[ $bkey ] ); ?>" class="ldtwp-input" />
										</div>
									</div>
								<?php endforeach; ?>

								<div class="ldtwp-field">
									<label for="ldtwp_btn_font_size"><strong><?php esc_html_e( 'Tamaño de texto del botón (px)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_btn_font_size" name="ldtwp[btn_font_size]" value="<?php echo esc_attr( (string) $opts['btn_font_size'] ); ?>" min="11" max="24" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_btn_font_weight"><strong><?php esc_html_e( 'Grosor de texto del botón', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_btn_font_weight" name="ldtwp[btn_font_weight]" class="ldtwp-select">
										<option value="400" <?php selected( (int) $opts['btn_font_weight'], 400 ); ?>><?php esc_html_e( 'Normal (400)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="500" <?php selected( (int) $opts['btn_font_weight'], 500 ); ?>><?php esc_html_e( 'Medio (500)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="600" <?php selected( (int) $opts['btn_font_weight'], 600 ); ?>><?php esc_html_e( 'Semi-negrita (600)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="700" <?php selected( (int) $opts['btn_font_weight'], 700 ); ?>><?php esc_html_e( 'Negrita (700)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="800" <?php selected( (int) $opts['btn_font_weight'], 800 ); ?>><?php esc_html_e( 'Extra-negrita (800)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="900" <?php selected( (int) $opts['btn_font_weight'], 900 ); ?>><?php esc_html_e( 'Black (900)', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>
							</div>
						</div>

						<!-- Personalización de Flechas (Previo / Siguiente) -->
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Flechas de Navegación (Previo / Siguiente)', 'linea-de-tiempo-wp' ); ?></h2>
							<div class="ldtwp-field-grid">
								<?php
								$arrow_colors = [
									'nav_arrow_bg'         => __( 'Color de fondo de las flechas', 'linea-de-tiempo-wp' ),
									'nav_arrow_icon'       => __( 'Color del ícono de las flechas', 'linea-de-tiempo-wp' ),
									'nav_arrow_hover_bg'   => __( 'Color de fondo (Hover)', 'linea-de-tiempo-wp' ),
									'nav_arrow_hover_icon' => __( 'Color del ícono (Hover)', 'linea-de-tiempo-wp' ),
								];
								foreach ( $arrow_colors as $akey => $alabel ) :
									$ahex = str_starts_with( (string) $opts[ $akey ], '#' ) ? (string) $opts[ $akey ] : '#4f46e5';
									?>
									<div class="ldtwp-field">
										<label for="ldtwp_<?php echo esc_attr( $akey ); ?>"><strong><?php echo esc_html( $alabel ); ?></strong></label>
										<div class="ldtwp-color-row">
											<input type="color" value="<?php echo esc_attr( $ahex ); ?>" data-sync-input="#ldtwp_<?php echo esc_attr( $akey ); ?>" />
											<input type="text" id="ldtwp_<?php echo esc_attr( $akey ); ?>" name="ldtwp[<?php echo esc_attr( $akey ); ?>]" value="<?php echo esc_attr( (string) $opts[ $akey ] ); ?>" class="ldtwp-input" />
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- Gestor de Badges (Etiquetas Destacadas) -->
						<div class="ldtwp-card-box">
							<div class="ldtwp-badges-head">
								<div>
									<h2><?php esc_html_e( 'Badges / Etiquetas Destacadas', 'linea-de-tiempo-wp' ); ?></h2>
									<p class="description"><?php esc_html_e( 'Se muestran antes de la línea de tiempo como leyenda y filtro interactivo. Personaliza texto, color de fondo y color de texto, o agrega más badges.', 'linea-de-tiempo-wp' ); ?></p>
								</div>
								<button type="button" class="ldtwp-btn ldtwp-btn-secondary" id="ldtwp_add_badge_btn">
									+ <?php esc_html_e( 'Añadir Badge', 'linea-de-tiempo-wp' ); ?>
								</button>
							</div>
							<div class="ldtwp-badges-editor" id="ldtwp_badges_editor">
								<?php
								$default_badges_map = [];
								foreach ( Options::get_default_badges() as $db ) {
									$default_badges_map[ $db['slug'] ] = $db['description'];
								}
								$badges_list = is_array( $opts['badges'] ?? null ) && ! empty( $opts['badges'] ) ? $opts['badges'] : Options::get_default_badges();
								foreach ( $badges_list as $idx => $badge ) :
									$b_slug  = (string) ( $badge['slug'] ?? sanitize_title( (string) ( $badge['label'] ?? '' ) ) );
									$b_label = (string) ( $badge['label'] ?? '' );
									$b_color = (string) ( $badge['color'] ?? '#4f46e5' );
									$b_text  = (string) ( $badge['text_color'] ?? '#ffffff' );
									$b_desc  = array_key_exists( 'description', $badge )
										? (string) $badge['description']
										: ( $default_badges_map[ $b_slug ] ?? '' );
									?>
									<div class="ldtwp-badge-row" data-badge-row>
										<input type="hidden" name="ldtwp[badges][<?php echo esc_attr( (string) $idx ); ?>][slug]" value="<?php echo esc_attr( $b_slug ); ?>" />
										<div class="ldtwp-badge-col-label">
											<label><?php esc_html_e( 'Texto del badge', 'linea-de-tiempo-wp' ); ?></label>
											<input type="text" name="ldtwp[badges][<?php echo esc_attr( (string) $idx ); ?>][label]" value="<?php echo esc_attr( $b_label ); ?>" class="ldtwp-input" required />
										</div>
										<div class="ldtwp-badge-col-color">
											<label><?php esc_html_e( 'Color fondo', 'linea-de-tiempo-wp' ); ?></label>
											<div class="ldtwp-color-row">
												<input type="color" value="<?php echo esc_attr( str_starts_with( $b_color, '#' ) ? $b_color : '#4f46e5' ); ?>" data-sync-sibling />
												<input type="text" name="ldtwp[badges][<?php echo esc_attr( (string) $idx ); ?>][color]" value="<?php echo esc_attr( $b_color ); ?>" class="ldtwp-input" />
											</div>
										</div>
										<div class="ldtwp-badge-col-color">
											<label><?php esc_html_e( 'Color texto', 'linea-de-tiempo-wp' ); ?></label>
											<div class="ldtwp-color-row">
												<input type="color" value="<?php echo esc_attr( str_starts_with( $b_text, '#' ) ? $b_text : '#ffffff' ); ?>" data-sync-sibling />
												<input type="text" name="ldtwp[badges][<?php echo esc_attr( (string) $idx ); ?>][text_color]" value="<?php echo esc_attr( $b_text ); ?>" class="ldtwp-input" />
											</div>
										</div>
										<div class="ldtwp-badge-col-actions">
											<button type="button" class="ldtwp-btn ldtwp-btn-danger ldtwp-remove-badge" title="<?php esc_attr_e( 'Eliminar badge', 'linea-de-tiempo-wp' ); ?>">&times;</button>
										</div>
										<div class="ldtwp-badge-col-desc">
											<label><?php esc_html_e( 'Explicación en popup (al hacer clic en este badge)', 'linea-de-tiempo-wp' ); ?></label>
											<input type="text" name="ldtwp[badges][<?php echo esc_attr( (string) $idx ); ?>][description]" value="<?php echo esc_attr( $b_desc ); ?>" class="ldtwp-input" placeholder="<?php esc_attr_e( 'Ej: Qué significa esta etiqueta para el visitante...', 'linea-de-tiempo-wp' ); ?>" />
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<!-- TAB 3: Tipografía y Espaciado -->
					<div class="ldtwp-admin-panel <?php echo 'typography' === $active_tab ? 'is-active' : ''; ?>" data-admin-panel="typography">
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Tipografía, Tamaños y Ritmo Visual', 'linea-de-tiempo-wp' ); ?></h2>
							<div class="ldtwp-field-grid">
								<div class="ldtwp-field">
									<label for="ldtwp_font_family"><strong><?php esc_html_e( 'Familia tipográfica', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_font_family" name="ldtwp[font_family]" class="ldtwp-select">
										<option value="inter" <?php selected( $opts['font_family'], 'inter' ); ?>><?php esc_html_e( 'Inter (Google Font moderna — Recomendada)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="poppins" <?php selected( $opts['font_family'], 'poppins' ); ?>><?php esc_html_e( 'Poppins (Google Font geométrica)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="plus-jakarta" <?php selected( $opts['font_family'], 'plus-jakarta' ); ?>><?php esc_html_e( 'Plus Jakarta Sans (Google Font editorial)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="system" <?php selected( $opts['font_family'], 'system' ); ?>><?php esc_html_e( 'System UI nativa (Máximo rendimiento)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="inherit" <?php selected( $opts['font_family'], 'inherit' ); ?>><?php esc_html_e( 'Heredar del tema activo', 'linea-de-tiempo-wp' ); ?></option>
										<option value="serif" <?php selected( $opts['font_family'], 'serif' ); ?>><?php esc_html_e( 'Editorial Serif', 'linea-de-tiempo-wp' ); ?></option>
										<option value="mono" <?php selected( $opts['font_family'], 'mono' ); ?>><?php esc_html_e( 'Monoespaciada Técnica', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_title_size"><strong><?php esc_html_e( 'Tamaño de título (px)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_title_size" name="ldtwp[title_size]" value="<?php echo esc_attr( (string) $opts['title_size'] ); ?>" min="14" max="40" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_body_size"><strong><?php esc_html_e( 'Tamaño del cuerpo de texto (px)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_body_size" name="ldtwp[body_size]" value="<?php echo esc_attr( (string) $opts['body_size'] ); ?>" min="12" max="24" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_date_size"><strong><?php esc_html_e( 'Tamaño de etiqueta de fecha (px)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_date_size" name="ldtwp[date_size]" value="<?php echo esc_attr( (string) $opts['date_size'] ); ?>" min="10" max="20" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_item_spacing"><strong><?php esc_html_e( 'Espaciado vertical entre historias (px)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_item_spacing" name="ldtwp[item_spacing]" value="<?php echo esc_attr( (string) $opts['item_spacing'] ); ?>" min="12" max="96" class="ldtwp-input" />
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_container_max_width"><strong><?php esc_html_e( 'Ancho máximo del contenedor (px)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="number" id="ldtwp_container_max_width" name="ldtwp[container_max_width]" value="<?php echo esc_attr( (string) $opts['container_max_width'] ); ?>" min="600" max="2400" class="ldtwp-input" />
								</div>
							</div>
						</div>
					</div>

					<!-- TAB 4: Avanzado y SEO -->
					<div class="ldtwp-admin-panel <?php echo 'advanced' === $active_tab ? 'is-active' : ''; ?>" data-admin-panel="advanced">
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Interactividad, Animaciones y SEO JSON-LD', 'linea-de-tiempo-wp' ); ?></h2>
							<div class="ldtwp-toggles-grid">
								<?php
								self::render_toggle( 'scroll_progress', __( 'Barra de progreso animada en scroll (Scroll Progress Line)', 'linea-de-tiempo-wp' ), (bool) $opts['scroll_progress'] );
								self::render_toggle( 'year_navigator', __( 'Navegador rápido pegajoso por años / etapas (Year Navigator)', 'linea-de-tiempo-wp' ), (bool) $opts['year_navigator'] );
								self::render_toggle( 'live_search', __( 'Buscador instantáneo en vivo (Live Search)', 'linea-de-tiempo-wp' ), (bool) $opts['live_search'] );
								self::render_toggle( 'category_filters', __( 'Filtros por categoría / línea de tiempo', 'linea-de-tiempo-wp' ), (bool) $opts['category_filters'] );
								self::render_toggle( 'year_range_filter', __( 'Filtro por rango de años (Desde / Hasta)', 'linea-de-tiempo-wp' ), (bool) $opts['year_range_filter'] );
								self::render_toggle( 'enable_schema', __( 'Inyectar datos estructurados Schema.org JSON-LD', 'linea-de-tiempo-wp' ), (bool) $opts['enable_schema'] );
								?>
							</div>

							<div class="ldtwp-field-grid" style="margin-top:1.25rem;">
								<div class="ldtwp-field">
									<label for="ldtwp_animation"><strong><?php esc_html_e( 'Animación de entrada (IntersectionObserver)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_animation" name="ldtwp[animation]" class="ldtwp-select">
										<?php foreach ( Options::get_allowed_animations() as $key => $label ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $opts['animation'], $key ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>

								<div class="ldtwp-field">
									<label for="ldtwp_schema_type"><strong><?php esc_html_e( 'Tipo de Schema.org JSON-LD', 'linea-de-tiempo-wp' ); ?></strong></label>
									<select id="ldtwp_schema_type" name="ldtwp[schema_type]" class="ldtwp-select">
										<option value="ItemList" <?php selected( $opts['schema_type'], 'ItemList' ); ?>><?php esc_html_e( 'ItemList (Lista cronológica de Eventos)', 'linea-de-tiempo-wp' ); ?></option>
										<option value="Event" <?php selected( $opts['schema_type'], 'Event' ); ?>><?php esc_html_e( 'Event Graph (Eventos individuales)', 'linea-de-tiempo-wp' ); ?></option>
									</select>
								</div>
							</div>

							<div class="ldtwp-field" style="margin-top:1rem;">
								<label for="ldtwp_custom_css"><strong><?php esc_html_e( 'CSS Personalizado adicional', 'linea-de-tiempo-wp' ); ?></strong></label>
								<textarea id="ldtwp_custom_css" name="ldtwp[custom_css]" rows="5" class="ldtwp-textarea" placeholder=".ldtwp-card { ... }"><?php echo esc_textarea( (string) $opts['custom_css'] ); ?></textarea>
							</div>
						</div>
					</div>

					<!-- TAB 6: Actualizaciones y Soporte (dentro del formulario para guardar github_repo y delete_data_uninstall) -->
					<div class="ldtwp-admin-panel <?php echo 'updates' === $active_tab ? 'is-active' : ''; ?>" data-admin-panel="updates">
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Buscador de Actualizaciones (GitHub Releases)', 'linea-de-tiempo-wp' ); ?></h2>
							<div class="ldtwp-field-grid">
								<div class="ldtwp-field">
									<label for="ldtwp_github_repo"><strong><?php esc_html_e( 'Repositorio GitHub (usuario/repositorio)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="text" id="ldtwp_github_repo" name="ldtwp[github_repo]" value="<?php echo esc_attr( (string) $opts['github_repo'] ); ?>" class="ldtwp-input" placeholder="AbelDM/LineaDeTiempoWP" />
									<p class="description"><?php esc_html_e( 'Consulta automáticamente wp-plugins-updates (info.json) y GitHub Releases con caché de 12 horas mediante transients.', 'linea-de-tiempo-wp' ); ?></p>
								</div>
								<div class="ldtwp-field">
									<label><strong><?php esc_html_e( 'Estado de actualización', 'linea-de-tiempo-wp' ); ?></strong></label>
									<div class="ldtwp-update-box">
										<p id="ldtwp_update_status">
											<?php
											if ( is_array( $cached ) && ! empty( $cached['version'] ) ) {
												printf(
													/* translators: 1: current, 2: latest, 3: date */
													esc_html__( 'Instalada: v%1$s | Última detectada: v%2$s (verificado: %3$s)', 'linea-de-tiempo-wp' ),
													esc_html( LDTWP_VERSION ),
													esc_html( (string) $cached['version'] ),
													esc_html( (string) ( $cached['checked_at'] ?? '' ) )
												);
											} else {
												printf(
													/* translators: %s: version */
													esc_html__( 'Versión instalada: v%s. Pulsa el botón para comprobar GitHub ahora.', 'linea-de-tiempo-wp' ),
													esc_html( LDTWP_VERSION )
												);
											}
											?>
										</p>
										<button type="button" class="ldtwp-btn ldtwp-btn-primary" id="ldtwp_check_updates_btn">
											<?php esc_html_e( 'Buscar actualizaciones ahora', 'linea-de-tiempo-wp' ); ?>
										</button>
									</div>
								</div>
							</div>

							<div class="ldtwp-toggles-grid" style="margin-top:1.25rem;">
								<?php self::render_toggle( 'delete_data_uninstall', __( 'Eliminar historias y ajustes permanentemente al desinstalar el plugin', 'linea-de-tiempo-wp' ), (bool) $opts['delete_data_uninstall'] ); ?>
							</div>

							<div class="ldtwp-support-grid">
								<div class="ldtwp-support-card">
									<h3><?php esc_html_e( 'Soporte Directo por WhatsApp', 'linea-de-tiempo-wp' ); ?></h3>
									<p><?php esc_html_e( 'Desarrollado por Abel Daza. ¿Necesitas ayuda, personalizaciones o soporte técnico prioritario?', 'linea-de-tiempo-wp' ); ?></p>
									<a href="<?php echo esc_url( LDTWP_SUPPORT_WHATSAPP ); ?>" target="_blank" rel="noopener noreferrer" class="ldtwp-btn ldtwp-btn-whatsapp">
										<?php echo esc_html__( 'Chatear por WhatsApp', 'linea-de-tiempo-wp' ) . ' (' . esc_html( LDTWP_SUPPORT_PHONE ) . ')'; ?>
									</a>
								</div>
								<div class="ldtwp-support-card">
									<h3><?php esc_html_e( 'Restablecer configuración', 'linea-de-tiempo-wp' ); ?></h3>
									<p><?php esc_html_e( 'Devuelve todos los ajustes visuales y técnicos a sus valores de fábrica sin borrar tus historias.', 'linea-de-tiempo-wp' ); ?></p>
									<button type="button" class="ldtwp-btn ldtwp-btn-danger" id="ldtwp_reset_settings_btn">
										<?php esc_html_e( 'Restablecer ajustes por defecto', 'linea-de-tiempo-wp' ); ?>
									</button>
								</div>
							</div>
						</div>
					</div>

					<div class="ldtwp-save-bar">
						<button type="submit" class="ldtwp-btn ldtwp-btn-primary ldtwp-btn-lg">
							<?php esc_html_e( 'Guardar cambios', 'linea-de-tiempo-wp' ); ?>
						</button>
					</div>
				</form>

				<!-- TAB 5: Importar / Exportar (formularios propios con multipart/form-data) -->
				<div class="ldtwp-admin-panel <?php echo 'import-export' === $active_tab ? 'is-active' : ''; ?>" data-admin-panel="import-export">
					<div class="ldtwp-field-grid">
						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Historias (CSV)', 'linea-de-tiempo-wp' ); ?></h2>
							<p><?php esc_html_e( 'Migra masivamente historias con soporte completo de fechas A.C./D.C., pasos, colores, íconos y categorías.', 'linea-de-tiempo-wp' ); ?></p>

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:1.25rem;">
								<input type="hidden" name="action" value="ldtwp_export_csv" />
								<?php wp_nonce_field( 'ldtwp_export_csv_action', 'ldtwp_export_csv_nonce' ); ?>
								<button type="submit" class="ldtwp-btn ldtwp-btn-secondary"><?php esc_html_e( 'Exportar historias a CSV', 'linea-de-tiempo-wp' ); ?></button>
							</form>

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
								<input type="hidden" name="action" value="ldtwp_import_csv" />
								<?php wp_nonce_field( 'ldtwp_import_csv_action', 'ldtwp_import_csv_nonce' ); ?>
								<div class="ldtwp-field">
									<label for="ldtwp_csv_file"><strong><?php esc_html_e( 'Importar archivo CSV (máx. 5 MB)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="file" id="ldtwp_csv_file" name="ldtwp_csv_file" accept=".csv,text/csv" required />
								</div>
								<button type="submit" class="ldtwp-btn ldtwp-btn-primary"><?php esc_html_e( 'Importar historias desde CSV', 'linea-de-tiempo-wp' ); ?></button>
							</form>
						</div>

						<div class="ldtwp-card-box">
							<h2><?php esc_html_e( 'Configuración Completa (JSON)', 'linea-de-tiempo-wp' ); ?></h2>
							<p><?php esc_html_e( 'Respalda o clona todos tus colores, skins, tipografía y opciones avanzadas entre sitios WordPress.', 'linea-de-tiempo-wp' ); ?></p>

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:1.25rem;">
								<input type="hidden" name="action" value="ldtwp_export_json" />
								<?php wp_nonce_field( 'ldtwp_export_json_action', 'ldtwp_export_json_nonce' ); ?>
								<button type="submit" class="ldtwp-btn ldtwp-btn-secondary"><?php esc_html_e( 'Exportar ajustes a JSON', 'linea-de-tiempo-wp' ); ?></button>
							</form>

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
								<input type="hidden" name="action" value="ldtwp_import_json" />
								<?php wp_nonce_field( 'ldtwp_import_json_action', 'ldtwp_import_json_nonce' ); ?>
								<div class="ldtwp-field">
									<label for="ldtwp_json_file"><strong><?php esc_html_e( 'Importar archivo JSON (máx. 2 MB)', 'linea-de-tiempo-wp' ); ?></strong></label>
									<input type="file" id="ldtwp_json_file" name="ldtwp_json_file" accept=".json,application/json" required />
								</div>
								<button type="submit" class="ldtwp-btn ldtwp-btn-primary"><?php esc_html_e( 'Importar ajustes desde JSON', 'linea-de-tiempo-wp' ); ?></button>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renderiza un switch/toggle moderno.
	 *
	 * @param string $key     Clave de opción.
	 * @param string $label   Etiqueta visible.
	 * @param bool   $checked Estado actual.
	 * @return void
	 */
	private static function render_toggle( string $key, string $label, bool $checked ): void {
		?>
		<label class="ldtwp-toggle-card">
			<span class="ldtwp-toggle-text"><?php echo esc_html( $label ); ?></span>
			<span class="ldtwp-switch">
				<input type="checkbox" name="ldtwp[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $checked ); ?> />
				<span class="ldtwp-switch-slider"></span>
			</span>
		</label>
		<?php
	}
}
