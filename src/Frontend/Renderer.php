<?php
/**
 * Motor de renderizado HTML5 accesible para LineaDeTiempoWP.
 * Soporta 6 layouts responsivos, 6+ skins, modo oscuro automático, Scroll Progress Line,
 * Year Navigator, filtros combinados + Live Search, paginación clásica y AJAX Load More,
 * galería, video lazy facade y popup modal accesible.
 *
 * @package LineaDeTiempoWP\Frontend
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Frontend;

use LineaDeTiempoWP\Core\Assets;
use LineaDeTiempoWP\Core\Metaboxes;
use LineaDeTiempoWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renderiza líneas de tiempo completas y fragmentos de historias para AJAX.
 */
final class Renderer {

	/**
	 * Contador interno de instancias por página para IDs únicos accesibles.
	 *
	 * @var int
	 */
	private static int $instance_counter = 0;

	/**
	 * Renderiza una línea de tiempo completa.
	 *
	 * @param array<string, mixed> $atts Atributos de entrada.
	 * @return string HTML renderizado.
	 */
	public static function render( array $atts = [] ): string {
		Assets::enqueue_frontend();

		$config = Query::normalize_atts( $atts );
		if ( 'classic' === $config['pagination'] && isset( $_GET['ldtwp_page'] ) ) {
			$config['paged'] = max( 1, absint( $_GET['ldtwp_page'] ) );
		}

		$query = Query::execute( $config );
		$items = [];
		if ( $query->have_posts() ) {
			foreach ( $query->posts as $post ) {
				if ( $post instanceof \WP_Post ) {
					$items[] = Query::map_post( $post, $config );
				}
			}
		}

		++self::$instance_counter;
		$uid       = 'ldtwp-' . self::$instance_counter;
		$opts      = Options::all();
		$style_var = self::build_css_variables( $config, $opts );

		// Inyectar las variables configuradas vía wp_add_inline_style para garantizar que el tema nunca las elimine ni sobrescriba.
		wp_add_inline_style(
			'ldtwp-frontend',
			sprintf( '#%s.ldtwp-wrapper { %s }', esc_attr( $uid ), $style_var )
		);

		// Recolectar grupos (años/etapas) únicos para Year Navigator y Tabs.
		$groups = [];
		foreach ( $items as $item ) {
			$group_key = sanitize_title( (string) $item['group_label'] );
			if ( '' !== $group_key && ! isset( $groups[ $group_key ] ) ) {
				$groups[ $group_key ] = (string) $item['group_label'];
			}
		}

		$classes = [
			'ldtwp-wrapper',
			'ldtwp-layout-' . $config['layout'],
			'ldtwp-skin-' . $config['skin'],
			'ldtwp-theme-' . $config['dark_mode'],
			'ldtwp-anim-' . $config['animation'],
		];
		if ( 'horizontal' === $config['layout'] && 1 === (int) $config['horizontal_visible'] ) {
			$classes[] = 'ldtwp-h-single';
		}
		if ( '' !== $config['class'] ) {
			$classes[] = $config['class'];
		}

		$ajax_payload = wp_json_encode(
			[
				'source'         => $config['source'],
				'timeline'       => $config['timeline'],
				'taxonomy'       => $config['taxonomy'],
				'terms'          => $config['terms'],
				'layout'         => $config['layout'],
				'skin'           => $config['skin'],
				'order'          => $config['order'],
				'orderby'        => $config['orderby'],
				'per_page'       => $config['per_page'],
				'content'        => $config['content'],
				'excerpt_length' => $config['excerpt_length'],
				'modal'          => $config['open_in_modal'] ? '1' : '0',
				'animation'      => $config['animation'],
			]
		);

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $uid ); ?>"
			class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			style="<?php echo esc_attr( $style_var ); ?>"
			data-ldtwp-instance="<?php echo esc_attr( $uid ); ?>"
			data-layout="<?php echo esc_attr( $config['layout'] ); ?>"
			data-dark-mode="<?php echo esc_attr( $config['dark_mode'] ); ?>"
			data-scroll-progress="<?php echo $config['scroll_progress'] ? '1' : '0'; ?>"
			data-animation="<?php echo esc_attr( $config['animation'] ); ?>"
			data-config="<?php echo esc_attr( (string) $ajax_payload ); ?>"
			data-page="<?php echo esc_attr( (string) $config['paged'] ); ?>"
			data-max-pages="<?php echo esc_attr( (string) $query->max_num_pages ); ?>"
			aria-label="<?php esc_attr_e( 'Línea de tiempo interactiva', 'linea-de-tiempo-wp' ); ?>"
		>
			<?php self::render_toolbar( $uid, $config ); ?>
			<?php self::render_badges_bar( $opts ); ?>

			<?php if ( empty( $items ) ) : ?>
				<div class="ldtwp-empty" role="status">
					<p><?php esc_html_e( 'Aún no hay historias publicadas en esta línea de tiempo.', 'linea-de-tiempo-wp' ); ?></p>
				</div>
			<?php else : ?>
				<div class="ldtwp-stage">
					<?php if ( $config['year_navigator'] && count( $groups ) > 1 && ! in_array( $config['layout'], [ 'horizontal', 'tabs' ], true ) ) : ?>
						<nav class="ldtwp-year-nav" aria-label="<?php esc_attr_e( 'Navegador rápido por años o etapas', 'linea-de-tiempo-wp' ); ?>">
							<ul>
								<?php foreach ( $groups as $g_slug => $g_label ) : ?>
									<li>
										<button type="button" class="ldtwp-year-nav-btn" data-target-group="<?php echo esc_attr( $g_slug ); ?>">
											<?php echo esc_html( $g_label ); ?>
										</button>
									</li>
								<?php endforeach; ?>
							</ul>
						</nav>
					<?php endif; ?>

					<?php if ( 'tabs' === $config['layout'] ) : ?>
						<?php self::render_tabs_layout( $uid, $items, $groups, $config ); ?>
					<?php elseif ( 'horizontal' === $config['layout'] ) : ?>
						<?php self::render_horizontal_layout( $uid, $items, $config ); ?>
					<?php else : ?>
						<div class="ldtwp-track-wrap">
							<div class="ldtwp-axis" aria-hidden="true">
								<span class="ldtwp-axis-progress"></span>
							</div>
							<div class="ldtwp-items" role="list">
								<?php echo self::render_items_html( $items, $config, 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<div class="ldtwp-no-results" role="status" hidden>
					<p><?php esc_html_e( 'No se encontraron historias que coincidan con los filtros activos.', 'linea-de-tiempo-wp' ); ?></p>
				</div>

				<?php self::render_pagination( $query, $config ); ?>
			<?php endif; ?>

			<?php self::render_modal_shell( $uid ); ?>
			<?php echo Schema::render( $items, $config ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza la barra superior compacta con ÚNICAMENTE el cuadro de búsqueda y el botón Dark/Light.
	 *
	 * @param string               $uid    ID único de la instancia.
	 * @param array<string, mixed> $config Configuración normalizada.
	 * @return void
	 */
	private static function render_toolbar( string $uid, array $config ): void {
		$has_search   = (bool) $config['live_search'];
		$has_dark_btn = (bool) $config['show_dark_toggle'];

		if ( ! $has_search && ! $has_dark_btn ) {
			return;
		}
		?>
		<div class="ldtwp-toolbar" role="region" aria-label="<?php esc_attr_e( 'Búsqueda y modo de color', 'linea-de-tiempo-wp' ); ?>">
			<?php if ( $has_search ) : ?>
				<div class="ldtwp-search-box">
					<label class="screen-reader-text" for="<?php echo esc_attr( $uid . '-search' ); ?>"><?php esc_html_e( 'Buscar historias', 'linea-de-tiempo-wp' ); ?></label>
					<svg class="ldtwp-search-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M10 4a6 6 0 104.47 10l4.76 4.77 1.41-1.41-4.77-4.76A6 6 0 0010 4zm0 2a4 4 0 110 8 4 4 0 010-8z"/></svg>
					<input
						type="search"
						id="<?php echo esc_attr( $uid . '-search' ); ?>"
						class="ldtwp-search-input"
						placeholder="<?php esc_attr_e( 'Buscar en la línea de tiempo…', 'linea-de-tiempo-wp' ); ?>"
						autocomplete="off"
					/>
				</div>
			<?php endif; ?>

			<?php if ( $has_dark_btn ) : ?>
				<button type="button" class="ldtwp-dark-toggle" aria-pressed="false" aria-label="<?php esc_attr_e( 'Alternar modo oscuro o claro', 'linea-de-tiempo-wp' ); ?>" title="<?php esc_attr_e( 'Cambiar modo Claro / Oscuro', 'linea-de-tiempo-wp' ); ?>">
					<svg class="ldtwp-icon-sun" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M12 7a5 5 0 100 10 5 5 0 000-10zm0-5h1v3h-2V2h1zm0 17h1v3h-2v-3h1zM2 11h3v2H2v-2zm17 0h3v2h-3v-2zM4.22 5.64l1.42-1.42 2.12 2.12-1.42 1.42-2.12-2.12zm12.02 12.02l1.42-1.42 2.12 2.12-1.42 1.42-2.12-2.12zM18.36 4.22l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12zM6.34 16.24l1.42 1.42-2.12 2.12-1.42-1.42 2.12-2.12z"/></svg>
					<svg class="ldtwp-icon-moon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M12.3 3a9 9 0 109.7 9.7A7 7 0 0112.3 3z"/></svg>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renderiza la barra de Badges (etiquetas destacadas configurables) antes de la línea de tiempo.
	 *
	 * @param array<string, mixed> $opts Opciones globales.
	 * @return void
	 */
	private static function render_badges_bar( array $opts ): void {
		if ( empty( $opts['show_badges_bar'] ) ) {
			return;
		}
		$badges = is_array( $opts['badges'] ?? null ) && ! empty( $opts['badges'] ) ? $opts['badges'] : Options::get_default_badges();
		if ( empty( $badges ) ) {
			return;
		}
		$default_desc_map = [];
		foreach ( Options::get_default_badges() as $db ) {
			$default_desc_map[ $db['slug'] ] = $db['description'];
		}
		?>
		<div class="ldtwp-badges-bar" role="group" aria-label="<?php esc_attr_e( 'Etiquetas destacadas', 'linea-de-tiempo-wp' ); ?>">
			<button type="button" class="ldtwp-badge-pill ldtwp-badge-pill-all is-active" data-badge-filter="all" aria-pressed="true">
				<?php esc_html_e( 'TODOS', 'linea-de-tiempo-wp' ); ?>
			</button>
			<?php foreach ( $badges as $badge ) : ?>
				<?php
				$slug  = sanitize_title( (string) ( $badge['slug'] ?? $badge['label'] ?? '' ) );
				$label = (string) ( $badge['label'] ?? '' );
				$bg    = (string) ( $badge['color'] ?? '#4f46e5' );
				$fg    = (string) ( $badge['text_color'] ?? '#ffffff' );
				$desc  = array_key_exists( 'description', $badge )
					? (string) $badge['description']
					: ( $default_desc_map[ $slug ] ?? '' );
				if ( '' === $slug || '' === $label ) {
					continue;
				}
				?>
				<button
					type="button"
					class="ldtwp-badge-pill"
					data-badge-filter="<?php echo esc_attr( $slug ); ?>"
					data-badge-label="<?php echo esc_attr( $label ); ?>"
					data-badge-desc="<?php echo esc_attr( $desc ); ?>"
					data-badge-bg="<?php echo esc_attr( $bg ); ?>"
					data-badge-fg="<?php echo esc_attr( $fg ); ?>"
					aria-pressed="false"
					style="--ldtwp-badge-bg:<?php echo esc_attr( $bg ); ?>;--ldtwp-badge-fg:<?php echo esc_attr( $fg ); ?>;"
				>
					<span class="ldtwp-badge-dot" aria-hidden="true"></span>
					<span><?php echo esc_html( $label ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Renderiza el layout horizontal con Scroll Snap, flechas configurables y agrupación creativa por año
	 * (cuando un año tiene 2 o más hitos, no repite el año y ofrece un selector interactivo dentro del mismo bloque de año).
	 *
	 * @param string                           $uid    ID único.
	 * @param array<int, array<string, mixed>> $items  Historias.
	 * @param array<string, mixed>             $config Configuración.
	 * @return void
	 */
	private static function render_horizontal_layout( string $uid, array $items, array $config ): void {
		// Agrupar historias por año/etapa sin repetir el año.
		$year_clusters = [];
		foreach ( $items as $item ) {
			$label = (string) $item['group_label'];
			$slug  = sanitize_title( $label );
			if ( ! isset( $year_clusters[ $slug ] ) ) {
				$year_clusters[ $slug ] = [
					'slug'  => $slug,
					'label' => $label,
					'items' => [],
				];
			}
			$year_clusters[ $slug ]['items'][] = $item;
		}
		$clusters = array_values( $year_clusters );
		?>
		<div class="ldtwp-horizontal-shell">
			<div class="ldtwp-horizontal-controls">
				<button type="button" class="ldtwp-h-nav ldtwp-h-prev" aria-label="<?php esc_attr_e( 'Año anterior', 'linea-de-tiempo-wp' ); ?>">
					<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
				</button>
				<div class="ldtwp-h-dots" role="tablist" aria-label="<?php esc_attr_e( 'Navegación por años', 'linea-de-tiempo-wp' ); ?>">
					<?php foreach ( $clusters as $idx => $cluster ) : ?>
						<?php $count = count( $cluster['items'] ); ?>
						<button
							type="button"
							class="ldtwp-h-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>"
							role="tab"
							aria-selected="<?php echo 0 === $idx ? 'true' : 'false'; ?>"
							data-slide-index="<?php echo esc_attr( (string) $idx ); ?>"
							title="<?php echo esc_attr( $cluster['label'] . ( $count > 1 ? ' (' . $count . ' hitos)' : '' ) ); ?>"
						>
							<span><?php echo esc_html( $cluster['label'] ); ?></span>
							<?php if ( $count > 1 ) : ?>
								<span class="ldtwp-h-dot-count" aria-label="<?php echo esc_attr( sprintf( __( '%d hitos', 'linea-de-tiempo-wp' ), $count ) ); ?>"><?php echo esc_html( (string) $count ); ?></span>
							<?php endif; ?>
						</button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="ldtwp-h-nav ldtwp-h-next" aria-label="<?php esc_attr_e( 'Año siguiente', 'linea-de-tiempo-wp' ); ?>">
					<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg>
				</button>
			</div>

			<div class="ldtwp-horizontal-viewport" tabindex="0" role="region" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Carrusel cronológico horizontal', 'linea-de-tiempo-wp' ); ?>">
				<div class="ldtwp-items" role="list">
					<?php
					foreach ( $clusters as $c_idx => $cluster ) {
						$cluster_items = $cluster['items'];
						$count         = count( $cluster_items );

						if ( 1 === $count ) {
							echo self::render_items_html( $cluster_items, $config, $c_idx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							continue;
						}

						// Año con 2 o más hitos: un solo marcador de año y un mazo interactivo creativo con selector de hitos.
						$first_item  = $cluster_items[0];
						$accent_val  = '' !== $first_item['badge_color'] ? (string) $first_item['badge_color'] : (string) $first_item['accent_color'];
						$cluster_var = '';
						if ( '' !== $accent_val ) {
							$palette      = Options::get_adaptive_palette( $accent_val );
							$cluster_var .= '--ldtwp-item-accent:' . $accent_val . ';--ldtwp-node-fg:' . $palette['text'] . ';';
						}

						$all_badges = array_values( array_unique( array_filter( array_map( static fn( array $it ): string => (string) ( $it['badge_slug'] ?? '' ), $cluster_items ) ) ) );
						$all_search = strtolower(
							implode(
								' ',
								array_map(
									static fn( array $it ): string => wp_strip_all_tags( $it['title'] . ' ' . $it['date_label'] . ' ' . $it['badge_text'] . ' ' . $it['excerpt'] ),
									$cluster_items
								)
							)
						);
						?>
						<article
							class="ldtwp-item ldtwp-h-cluster"
							role="listitem"
							style="<?php echo esc_attr( $cluster_var ); ?>"
							data-group="<?php echo esc_attr( $cluster['slug'] ); ?>"
							data-year="<?php echo esc_attr( (string) $first_item['signed_year'] ); ?>"
							data-badge="<?php echo esc_attr( implode( ',', $all_badges ) ); ?>"
							data-search="<?php echo esc_attr( $all_search ); ?>"
							data-ldtwp-cluster
						>
							<div class="ldtwp-node ldtwp-node-cluster" aria-hidden="true">
								<?php echo self::render_node_icon_html( $first_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="ldtwp-node-year"><?php echo esc_html( $cluster['label'] ); ?></span>
								<span class="ldtwp-node-count"><?php echo esc_html( (string) $count ); ?></span>
							</div>

							<div class="ldtwp-cluster-deck">
								<div class="ldtwp-cluster-bar" role="tablist" aria-label="<?php echo esc_attr( sprintf( __( 'Hitos de %s', 'linea-de-tiempo-wp' ), $cluster['label'] ) ); ?>">
									<?php foreach ( $cluster_items as $sub_idx => $sub_item ) : ?>
										<?php
										$dot_color = '' !== $sub_item['badge_color'] ? (string) $sub_item['badge_color'] : ( '' !== $sub_item['accent_color'] ? (string) $sub_item['accent_color'] : '' );
										$tab_label = sprintf( '%02d · %s', $sub_idx + 1, $sub_item['date_label'] );
										?>
										<button
											type="button"
											class="ldtwp-cluster-tab <?php echo 0 === $sub_idx ? 'is-active' : ''; ?>"
											role="tab"
											aria-selected="<?php echo 0 === $sub_idx ? 'true' : 'false'; ?>"
											data-cluster-idx="<?php echo esc_attr( (string) $sub_idx ); ?>"
											data-cluster-color="<?php echo esc_attr( $dot_color ); ?>"
											data-sub-badge="<?php echo esc_attr( (string) ( $sub_item['badge_slug'] ?? '' ) ); ?>"
											title="<?php echo esc_attr( $sub_item['title'] ); ?>"
										>
											<?php if ( '' !== $dot_color ) : ?>
												<span class="ldtwp-cluster-dot" style="background:<?php echo esc_attr( $dot_color ); ?>;" aria-hidden="true"></span>
											<?php endif; ?>
											<span><?php echo esc_html( $tab_label ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>

								<div class="ldtwp-cluster-panels">
									<?php foreach ( $cluster_items as $sub_idx => $sub_item ) : ?>
										<div class="ldtwp-cluster-panel <?php echo 0 === $sub_idx ? 'is-active' : ''; ?>" data-cluster-panel="<?php echo esc_attr( (string) $sub_idx ); ?>" <?php echo 0 === $sub_idx ? '' : 'hidden'; ?>>
											<?php echo self::render_single_card_html( $sub_item, $config ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						</article>
						<?php
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renderiza el layout 6: Tarjetas cronológicas con pestañas por año/etapa.
	 *
	 * @param string                           $uid    ID único.
	 * @param array<int, array<string, mixed>> $items  Historias.
	 * @param array<string, string>            $groups Grupos únicos.
	 * @param array<string, mixed>             $config Configuración.
	 * @return void
	 */
	private static function render_tabs_layout( string $uid, array $items, array $groups, array $config ): void {
		$first_group = (string) array_key_first( $groups );
		?>
		<div class="ldtwp-tabs-shell">
			<div class="ldtwp-tabs-bar" role="tablist" aria-label="<?php esc_attr_e( 'Etapas cronológicas', 'linea-de-tiempo-wp' ); ?>">
				<?php foreach ( $groups as $g_slug => $g_label ) : ?>
					<?php $active = $g_slug === $first_group; ?>
					<button
						type="button"
						class="ldtwp-tab-btn <?php echo $active ? 'is-active' : ''; ?>"
						role="tab"
						id="<?php echo esc_attr( $uid . '-tab-' . $g_slug ); ?>"
						aria-selected="<?php echo $active ? 'true' : 'false'; ?>"
						aria-controls="<?php echo esc_attr( $uid . '-panel-' . $g_slug ); ?>"
						data-tab-group="<?php echo esc_attr( $g_slug ); ?>"
					>
						<?php echo esc_html( $g_label ); ?>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="ldtwp-tabs-panels">
				<?php foreach ( $groups as $g_slug => $g_label ) : ?>
					<?php
					$active      = $g_slug === $first_group;
					$group_items = array_values(
						array_filter(
							$items,
							static fn( array $it ): bool => sanitize_title( (string) $it['group_label'] ) === $g_slug
						)
					);
					?>
					<div
						class="ldtwp-tab-panel <?php echo $active ? 'is-active' : ''; ?>"
						role="tabpanel"
						id="<?php echo esc_attr( $uid . '-panel-' . $g_slug ); ?>"
						aria-labelledby="<?php echo esc_attr( $uid . '-tab-' . $g_slug ); ?>"
						data-tab-panel="<?php echo esc_attr( $g_slug ); ?>"
						<?php echo $active ? '' : 'hidden'; ?>
					>
						<div class="ldtwp-items ldtwp-tabs-grid" role="list">
							<?php echo self::render_items_html( $group_items, $config, 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renderiza el HTML de un conjunto de historias (usado tanto en carga inicial como en AJAX Load More).
	 *
	 * @param array<int, array<string, mixed>> $items        Lista de historias mapeadas.
	 * @param array<string, mixed>             $config       Configuración normalizada.
	 * @param int                              $index_offset Desplazamiento del índice para alternancia.
	 * @return string
	 */
	public static function render_items_html( array $items, array $config, int $index_offset = 0 ): string {
		$icons         = Metaboxes::get_preset_icons();
		$read_more_txt = (string) Options::get( 'read_more_text', __( 'Leer historia completa', 'linea-de-tiempo-wp' ) );
		$allowed_svg   = [
			'path'   => [ 'fill' => true, 'd' => true ],
			'circle' => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true ],
		];

		ob_start();
		foreach ( $items as $i => $item ) {
			$global_idx = $index_offset + $i;
			$side_class = ( 0 === $global_idx % 2 ) ? 'ldtwp-side-left' : 'ldtwp-side-right';
			$group_slug = sanitize_title( (string) $item['group_label'] );
			$badge_slug = (string) ( $item['badge_slug'] ?? '' );
			$search_str = strtolower( wp_strip_all_tags( $item['title'] . ' ' . $item['date_label'] . ' ' . $item['badge_text'] . ' ' . $item['excerpt'] ) );
			$accent_val = '' !== $item['badge_color'] ? (string) $item['badge_color'] : (string) $item['accent_color'];

			// Tarjeta blanca limpia; marcador de línea y etiqueta del badge usan el color del Badge con contraste WCAG.
			$item_vars = '';
			if ( '' !== $accent_val ) {
				$palette    = Options::get_adaptive_palette( $accent_val );
				$item_vars .= '--ldtwp-item-accent:' . $accent_val . ';';
				$item_vars .= '--ldtwp-node-fg:' . $palette['text'] . ';';
			}

			$badge_style = '';
			if ( '' !== $item['badge_color'] ) {
				$badge_palette = Options::get_adaptive_palette( (string) $item['badge_color'] );
				$badge_style   = 'background:' . $item['badge_color'] . ';color:' . $badge_palette['text'] . ';';
			}

			$modal_payload = wp_json_encode(
				[
					'title'        => $item['title'],
					'date'         => $item['date_label'],
					'badge'        => $item['badge_text'],
					'badge_color'  => $item['badge_color'],
					'content'      => $item['full_content'],
					'media_type'   => $item['media_type'],
					'featured_url' => $item['featured_url'],
					'gallery'      => $item['gallery'],
					'video_url'    => $item['video_url'],
					'video_poster' => $item['video_poster'],
				]
			);
			?>
			<article
				class="ldtwp-item <?php echo esc_attr( $side_class ); ?>"
				role="listitem"
				style="<?php echo esc_attr( $item_vars ); ?>"
				data-group="<?php echo esc_attr( $group_slug ); ?>"
				data-year="<?php echo esc_attr( (string) $item['signed_year'] ); ?>"
				data-badge="<?php echo esc_attr( $badge_slug ); ?>"
				data-search="<?php echo esc_attr( $search_str ); ?>"
			>
				<div class="ldtwp-node" aria-hidden="true">
					<?php echo self::render_node_icon_html( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="ldtwp-node-year"><?php echo esc_html( (string) $item['group_label'] ); ?></span>
				</div>

				<?php echo self::render_single_card_html( $item, $config ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</article>
			<?php
		}
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza el ícono SVG o imagen personalizada del marcador sobre la línea.
	 *
	 * @param array<string, mixed> $item Historia mapeada.
	 * @return string
	 */
	private static function render_node_icon_html( array $item ): string {
		if ( '' !== (string) ( $item['icon_image'] ?? '' ) ) {
			return '<img src="' . esc_url( (string) $item['icon_image'] ) . '" alt="" class="ldtwp-node-img" loading="lazy" />';
		}

		$icons       = Metaboxes::get_preset_icons();
		$icon_key    = isset( $icons[ (string) ( $item['icon'] ?? '' ) ] ) ? (string) $item['icon'] : 'dot';
		$allowed_svg = [
			'path'   => [ 'fill' => true, 'd' => true ],
			'circle' => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true ],
		];

		return '<svg class="ldtwp-node-svg" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">'
			. wp_kses( $icons[ $icon_key ]['path'], $allowed_svg )
			. '</svg>';
	}

	/**
	 * Renderiza el interior reutilizable de una tarjeta de hito.
	 *
	 * @param array<string, mixed> $item   Historia mapeada.
	 * @param array<string, mixed> $config Configuración.
	 * @return string
	 */
	private static function render_single_card_html( array $item, array $config ): string {
		$read_more_txt = (string) Options::get( 'read_more_text', __( 'Leer hito', 'linea-de-tiempo-wp' ) );
		$accent_val    = '' !== $item['badge_color'] ? (string) $item['badge_color'] : (string) $item['accent_color'];
		$card_style    = '' !== $accent_val ? '--ldtwp-item-accent:' . $accent_val . ';' : '';

		$badge_style = '';
		if ( '' !== $item['badge_color'] ) {
			$badge_palette = Options::get_adaptive_palette( (string) $item['badge_color'] );
			$badge_style   = 'background:' . $item['badge_color'] . ';color:' . $badge_palette['text'] . ';';
		}

		$modal_payload = wp_json_encode(
			[
				'title'        => $item['title'],
				'date'         => $item['date_label'],
				'badge'        => $item['badge_text'],
				'badge_color'  => $item['badge_color'],
				'content'      => $item['full_content'],
				'media_type'   => $item['media_type'],
				'featured_url' => $item['featured_url'],
				'gallery'      => $item['gallery'],
				'video_url'    => $item['video_url'],
				'video_poster' => $item['video_poster'],
			]
		);

		ob_start();
		?>
		<div
			class="ldtwp-card<?php echo 'modal' === $item['action_mode'] ? ' ldtwp-card-clickable ldtwp-open-modal' : ''; ?>"
			style="<?php echo esc_attr( $card_style ); ?>"
			<?php if ( 'modal' === $item['action_mode'] ) : ?>
				role="button"
				tabindex="0"
				data-modal="<?php echo esc_attr( (string) $modal_payload ); ?>"
				aria-label="<?php echo esc_attr( sprintf( __( 'Ver detalle de %s', 'linea-de-tiempo-wp' ), $item['title'] ) ); ?>"
			<?php endif; ?>
		>
			<header class="ldtwp-card-header">
				<div class="ldtwp-meta-row">
					<time class="ldtwp-date" datetime="<?php echo esc_attr( $item['iso_date'] ); ?>">
						<?php echo esc_html( $item['date_label'] ); ?>
					</time>
					<?php if ( '' !== $item['badge_text'] ) : ?>
						<span class="ldtwp-badge" <?php echo '' !== $badge_style ? 'style="' . esc_attr( $badge_style ) . '"' : ''; ?>><?php echo esc_html( $item['badge_text'] ); ?></span>
					<?php endif; ?>
				</div>
				<?php if ( '' !== $item['step_sublabel'] ) : ?>
					<p class="ldtwp-sublabel"><?php echo esc_html( $item['step_sublabel'] ); ?></p>
				<?php endif; ?>

				<h3 class="ldtwp-title">
					<?php echo esc_html( $item['title'] ); ?>
				</h3>
			</header>

			<?php self::render_media( $item ); ?>

			<?php if ( '' !== $item['excerpt'] ) : ?>
				<div class="ldtwp-body">
					<?php echo wp_kses_post( $item['excerpt'] ); ?>
				</div>
			<?php endif; ?>

			<?php if ( 'modal' === $item['action_mode'] ) : ?>
				<footer class="ldtwp-card-footer">
					<span class="ldtwp-read-more">
						<span><?php echo esc_html( $read_more_txt ); ?></span>
						<span aria-hidden="true">&rarr;</span>
					</span>
				</footer>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renderiza el bloque multimedia de cada historia (Imagen destacada, Galería/Slideshow o Video Lazy Facade).
	 *
	 * @param array<string, mixed> $item Historia mapeada.
	 * @return void
	 */
	private static function render_media( array $item ): void {
		$type = (string) $item['media_type'];
		if ( 'none' === $type ) {
			return;
		}

		if ( 'featured' === $type && '' !== $item['featured_url'] ) {
			?>
			<div class="ldtwp-media ldtwp-media-image">
				<img src="<?php echo esc_url( $item['featured_url'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" decoding="async" />
			</div>
			<?php
			return;
		}

		if ( 'gallery' === $type && ! empty( $item['gallery'] ) ) {
			?>
			<div class="ldtwp-media ldtwp-gallery" data-ldtwp-gallery>
				<div class="ldtwp-gallery-track">
					<?php foreach ( $item['gallery'] as $idx => $img ) : ?>
						<figure class="ldtwp-gallery-slide <?php echo 0 === $idx ? 'is-active' : ''; ?>">
							<img src="<?php echo esc_url( $img['url'] ); ?>" alt="<?php echo esc_attr( $img['alt'] ?: $item['title'] ); ?>" loading="lazy" decoding="async" />
						</figure>
					<?php endforeach; ?>
				</div>
				<?php if ( count( $item['gallery'] ) > 1 ) : ?>
					<button type="button" class="ldtwp-gal-btn ldtwp-gal-prev" aria-label="<?php esc_attr_e( 'Imagen anterior', 'linea-de-tiempo-wp' ); ?>">&#8249;</button>
					<button type="button" class="ldtwp-gal-btn ldtwp-gal-next" aria-label="<?php esc_attr_e( 'Imagen siguiente', 'linea-de-tiempo-wp' ); ?>">&#8250;</button>
					<span class="ldtwp-gal-counter" aria-live="polite">1 / <?php echo esc_html( (string) count( $item['gallery'] ) ); ?></span>
				<?php endif; ?>
			</div>
			<?php
			return;
		}

		if ( 'video' === $type && '' !== $item['video_url'] ) {
			$poster = (string) $item['video_poster'];
			if ( '' === $poster && preg_match( '/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', (string) $item['video_url'], $m ) ) {
				$poster = 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
			}
			?>
			<div class="ldtwp-media ldtwp-video-facade" data-video-url="<?php echo esc_url( $item['video_url'] ); ?>">
				<?php if ( '' !== $poster ) : ?>
					<img src="<?php echo esc_url( $poster ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" decoding="async" />
				<?php endif; ?>
				<button type="button" class="ldtwp-video-play" aria-label="<?php echo esc_attr( sprintf( __( 'Reproducir video: %s', 'linea-de-tiempo-wp' ), $item['title'] ) ); ?>">
					<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>
				</button>
			</div>
			<?php
		}
	}

	/**
	 * Renderiza la paginación clásica o el botón AJAX "Cargar más" con Skeleton Loader.
	 *
	 * @param \WP_Query            $query  Consulta ejecutada.
	 * @param array<string, mixed> $config Configuración.
	 * @return void
	 */
	private static function render_pagination( \WP_Query $query, array $config ): void {
		$max_pages = (int) $query->max_num_pages;
		if ( $max_pages <= 1 || 'none' === $config['pagination'] ) {
			return;
		}

		if ( 'load_more' === $config['pagination'] ) {
			if ( (int) $config['paged'] >= $max_pages ) {
				return;
			}
			?>
			<div class="ldtwp-load-more-wrap">
				<div class="ldtwp-skeleton-grid" hidden aria-hidden="true">
					<div class="ldtwp-skeleton-card"></div>
					<div class="ldtwp-skeleton-card"></div>
				</div>
				<button type="button" class="ldtwp-load-more-btn">
					<?php esc_html_e( 'Cargar más historias', 'linea-de-tiempo-wp' ); ?>
				</button>
			</div>
			<?php
			return;
		}

		// Paginación clásica.
		$current = (int) $config['paged'];
		?>
		<nav class="ldtwp-pagination" aria-label="<?php esc_attr_e( 'Paginación de la línea de tiempo', 'linea-de-tiempo-wp' ); ?>">
			<?php
			for ( $p = 1; $p <= $max_pages; $p++ ) {
				$url = add_query_arg( 'ldtwp_page', $p );
				printf(
					'<a class="ldtwp-page-link %s" href="%s" %s>%d</a>',
					$p === $current ? 'is-current' : '',
					esc_url( $url ),
					$p === $current ? 'aria-current="page"' : '',
					$p
				);
			}
			?>
		</nav>
		<?php
	}

	/**
	 * Renderiza el contenedor accesible del Popup/Modal.
	 *
	 * @param string $uid ID único.
	 * @return void
	 */
	private static function render_modal_shell( string $uid ): void {
		?>
		<div class="ldtwp-modal" id="<?php echo esc_attr( $uid . '-modal' ); ?>" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $uid . '-modal-title' ); ?>" hidden>
			<div class="ldtwp-modal-backdrop" data-modal-close></div>
			<div class="ldtwp-modal-dialog" tabindex="-1">
				<button type="button" class="ldtwp-modal-close" data-modal-close aria-label="<?php esc_attr_e( 'Cerrar ventana', 'linea-de-tiempo-wp' ); ?>">&times;</button>
				<div class="ldtwp-modal-meta">
					<span class="ldtwp-modal-date"></span>
					<span class="ldtwp-modal-badge" hidden></span>
				</div>
				<h2 class="ldtwp-modal-title" id="<?php echo esc_attr( $uid . '-modal-title' ); ?>"></h2>
				<div class="ldtwp-modal-media"></div>
				<div class="ldtwp-modal-content"></div>
			</div>
		</div>
		<div class="ldtwp-modal ldtwp-video-modal" id="<?php echo esc_attr( $uid . '-video-modal' ); ?>" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Reproductor de video', 'linea-de-tiempo-wp' ); ?>" hidden>
			<div class="ldtwp-modal-backdrop" data-video-modal-close></div>
			<div class="ldtwp-video-modal-dialog" tabindex="-1">
				<button type="button" class="ldtwp-modal-close ldtwp-video-modal-close" data-video-modal-close aria-label="<?php esc_attr_e( 'Cerrar video', 'linea-de-tiempo-wp' ); ?>">&times;</button>
				<div class="ldtwp-video-modal-stage"></div>
			</div>
		</div>
		<div class="ldtwp-modal ldtwp-badge-modal" id="<?php echo esc_attr( $uid . '-badge-modal' ); ?>" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $uid . '-badge-modal-title' ); ?>" hidden>
			<div class="ldtwp-modal-backdrop" data-badge-modal-close></div>
			<div class="ldtwp-modal-dialog ldtwp-badge-modal-dialog" tabindex="-1">
				<button type="button" class="ldtwp-modal-close" data-badge-modal-close aria-label="<?php esc_attr_e( 'Cerrar explicación', 'linea-de-tiempo-wp' ); ?>">&times;</button>
				<div class="ldtwp-badge-modal-pill-wrap">
					<span class="ldtwp-badge-modal-pill"></span>
				</div>
				<h3 class="ldtwp-modal-title ldtwp-badge-modal-title" id="<?php echo esc_attr( $uid . '-badge-modal-title' ); ?>"></h3>
				<p class="ldtwp-badge-modal-desc"></p>
				<div class="ldtwp-badge-modal-actions">
					<button type="button" class="ldtwp-read-more ldtwp-badge-modal-ok" data-badge-modal-close>
						<?php esc_html_e( 'Ver hitos filtrados', 'linea-de-tiempo-wp' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Genera las variables CSS `--ldtwp-*` personalizadas para la instancia.
	 *
	 * @param array<string, mixed> $config Configuración de instancia.
	 * @param array<string, mixed> $opts   Opciones globales.
	 * @return string
	 */
	private static function build_css_variables( array $config, array $opts ): string {
		$font_map = [
			'inter'        => '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
			'poppins'      => '"Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
			'plus-jakarta' => '"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
			'system'       => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, sans-serif',
			'serif'        => 'Georgia, "Times New Roman", serif',
			'mono'         => 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
			'inherit'      => 'inherit',
		];
		$font = $font_map[ $opts['font_family'] ] ?? $font_map['inter'];

		$vars = [
			'--ldtwp-primary'       => $config['primary_color'],
			'--ldtwp-secondary'     => $config['secondary_color'],
			'--ldtwp-line'          => $opts['line_color'],
			'--ldtwp-line-progress' => $opts['line_progress_color'],
			'--ldtwp-card-bg'       => $opts['card_bg'],
			'--ldtwp-card-text'     => $opts['card_text'],
			'--ldtwp-card-muted'    => $opts['card_muted'],
			'--ldtwp-radius'        => absint( $opts['card_radius'] ) . 'px',
			'--ldtwp-font'          => $font,
			'--ldtwp-title-size'    => absint( $opts['title_size'] ) . 'px',
			'--ldtwp-body-size'     => absint( $opts['body_size'] ) . 'px',
			'--ldtwp-date-size'     => absint( $opts['date_size'] ) . 'px',
			'--ldtwp-spacing'        => absint( $opts['item_spacing'] ) . 'px',
			'--ldtwp-max-width'      => absint( $opts['container_max_width'] ) . 'px',
			'--ldtwp-h-cols'         => (string) max( 1, min( 6, absint( $config['horizontal_visible'] ?? $opts['horizontal_visible'] ?? 3 ) ) ),
			'--ldtwp-btn-bg'         => (string) ( $opts['btn_bg'] ?? '#4f46e5' ),
			'--ldtwp-btn-text'       => (string) ( $opts['btn_text'] ?? '#ffffff' ),
			'--ldtwp-btn-hover-bg'   => (string) ( $opts['btn_hover_bg'] ?? '#3730a3' ),
			'--ldtwp-btn-hover-text' => (string) ( $opts['btn_hover_text'] ?? '#ffffff' ),
			'--ldtwp-btn-size'       => absint( $opts['btn_font_size'] ?? 14 ) . 'px',
			'--ldtwp-btn-weight'     => (string) absint( $opts['btn_font_weight'] ?? 700 ),
			'--ldtwp-nav-bg'         => (string) ( $opts['nav_arrow_bg'] ?? '#4f46e5' ),
			'--ldtwp-nav-icon'       => (string) ( $opts['nav_arrow_icon'] ?? '#ffffff' ),
			'--ldtwp-nav-hover-bg'   => (string) ( $opts['nav_arrow_hover_bg'] ?? '#3730a3' ),
			'--ldtwp-nav-hover-icon' => (string) ( $opts['nav_arrow_hover_icon'] ?? '#ffffff' ),
		];

		$chunks = [];
		foreach ( $vars as $prop => $val ) {
			$chunks[] = $prop . ':' . $val;
		}
		return implode( ';', $chunks ) . ';';
	}
}
