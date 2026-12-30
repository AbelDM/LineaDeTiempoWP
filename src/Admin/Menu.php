<?php
/**
 * Menú de administración con ícono SVG base64, cabecera SaaS compartida
 * y metadatos de soporte/actualización en plugins.php.
 *
 * @package LineaDeTiempoWP\Admin
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Admin;

use LineaDeTiempoWP\Core\PostType;
use LineaDeTiempoWP\Core\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra el menú principal y enlaces de acción en la tabla de plugins.
 */
final class Menu {

	/**
	 * Registra los hooks del menú.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', [ $this, 'register_menus' ] );
		add_filter( 'plugin_action_links_' . LDTWP_BASENAME, [ $this, 'plugin_action_links' ] );
		add_filter( 'plugin_row_meta', [ $this, 'plugin_row_meta' ], 10, 2 );
	}

	/**
	 * Devuelve el ícono SVG del menú lateral codificado en base64.
	 *
	 * @return string
	 */
	public static function get_menu_icon_base64(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">'
			. '<line x1="12" y1="3" x2="12" y2="21" stroke="black" stroke-width="2" stroke-linecap="round"/>'
			. '<circle cx="12" cy="6" r="2.2" fill="black"/>'
			. '<circle cx="12" cy="12" r="2.2" fill="black"/>'
			. '<circle cx="12" cy="18" r="2.2" fill="black"/>'
			. '<rect x="15.5" y="4.5" width="5.5" height="3" rx="1" fill="black"/>'
			. '<rect x="3" y="10.5" width="5.5" height="3" rx="1" fill="black"/>'
			. '<rect x="15.5" y="16.5" width="5.5" height="3" rx="1" fill="black"/>'
			. '</svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Registra el menú principal y sus submenús en WordPress.
	 *
	 * @return void
	 */
	public function register_menus(): void {
		add_menu_page(
			__( 'LineaDeTiempoWP', 'linea-de-tiempo-wp' ),
			__( 'LineaDeTiempoWP', 'linea-de-tiempo-wp' ),
			'edit_posts',
			'edit.php?post_type=' . PostType::POST_TYPE,
			'',
			self::get_menu_icon_base64(),
			26
		);

		add_submenu_page(
			'edit.php?post_type=' . PostType::POST_TYPE,
			__( 'Todas las historias', 'linea-de-tiempo-wp' ),
			__( 'Todas las historias', 'linea-de-tiempo-wp' ),
			'edit_posts',
			'edit.php?post_type=' . PostType::POST_TYPE
		);

		add_submenu_page(
			'edit.php?post_type=' . PostType::POST_TYPE,
			__( 'Añadir nueva historia', 'linea-de-tiempo-wp' ),
			__( 'Añadir nueva', 'linea-de-tiempo-wp' ),
			'edit_posts',
			'post-new.php?post_type=' . PostType::POST_TYPE
		);

		add_submenu_page(
			'edit.php?post_type=' . PostType::POST_TYPE,
			__( 'Líneas de tiempo / Categorías', 'linea-de-tiempo-wp' ),
			__( 'Líneas de tiempo', 'linea-de-tiempo-wp' ),
			'manage_categories',
			'edit-tags.php?taxonomy=' . PostType::TAXONOMY . '&post_type=' . PostType::POST_TYPE
		);

		add_submenu_page(
			'edit.php?post_type=' . PostType::POST_TYPE,
			__( 'Generador Visual de Shortcodes', 'linea-de-tiempo-wp' ),
			__( 'Generador Visual', 'linea-de-tiempo-wp' ),
			'manage_options',
			'ldtwp-generator',
			[ GeneratorPage::class, 'render' ]
		);

		add_submenu_page(
			'edit.php?post_type=' . PostType::POST_TYPE,
			__( 'Ajustes de LineaDeTiempoWP', 'linea-de-tiempo-wp' ),
			__( 'Ajustes', 'linea-de-tiempo-wp' ),
			'manage_options',
			'ldtwp-settings',
			[ SettingsPage::class, 'render' ]
		);
	}

	/**
	 * Añade enlaces rápidos en la fila del plugin en plugins.php.
	 *
	 * @param array<int, string> $links Enlaces existentes.
	 * @return array<int, string>
	 */
	public function plugin_action_links( array $links ): array {
		$settings_url  = admin_url( 'admin.php?page=ldtwp-settings' );
		$generator_url = admin_url( 'admin.php?page=ldtwp-generator' );

		array_unshift(
			$links,
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Ajustes', 'linea-de-tiempo-wp' ) . '</a>',
			'<a href="' . esc_url( $generator_url ) . '">' . esc_html__( 'Generador', 'linea-de-tiempo-wp' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Añade soporte directo por WhatsApp y botón "Buscar actualizaciones ahora" en plugins.php.
	 *
	 * @param array<int, string> $meta        Metadatos actuales.
	 * @param string             $plugin_file Archivo del plugin.
	 * @return array<int, string>
	 */
	public function plugin_row_meta( array $meta, string $plugin_file ): array {
		if ( LDTWP_BASENAME !== $plugin_file ) {
			return $meta;
		}

		$check_url = wp_nonce_url(
			add_query_arg( 'ldtwp_check_update', '1', admin_url( 'plugins.php' ) ),
			'ldtwp_manual_update_check'
		);

		$meta[] = '<a href="' . esc_url( $check_url ) . '">' . esc_html__( 'Buscar actualizaciones ahora', 'linea-de-tiempo-wp' ) . '</a>';
		$meta[] = '<a href="' . esc_url( LDTWP_SUPPORT_WHATSAPP ) . '" target="_blank" rel="noopener noreferrer" style="color:#16a34a;font-weight:600;">'
			. esc_html__( 'Soporte WhatsApp', 'linea-de-tiempo-wp' ) . ' (' . esc_html( LDTWP_SUPPORT_PHONE ) . ')</a>';

		return $meta;
	}

	/**
	 * Renderiza la cabecera moderna tipo SaaS compartida por las pantallas del plugin.
	 *
	 * @param string $title    Título de la pantalla.
	 * @param string $subtitle Subtítulo descriptivo.
	 * @return void
	 */
	public static function render_saas_header( string $title, string $subtitle ): void {
		$cached_update = get_transient( Updater::TRANSIENT_KEY );
		$has_update    = is_array( $cached_update ) && ! empty( $cached_update['version'] )
			&& version_compare( LDTWP_VERSION, (string) $cached_update['version'], '<' );
		?>
		<header class="ldtwp-saas-header">
			<div class="ldtwp-saas-brand">
				<img src="<?php echo esc_url( LDTWP_URL . 'assets/images/icon.svg' ); ?>" alt="LineaDeTiempoWP" width="44" height="44" />
				<div>
					<h1><?php echo esc_html( $title ); ?></h1>
					<p><?php echo esc_html( $subtitle ); ?></p>
				</div>
			</div>
			<div class="ldtwp-saas-actions">
				<span class="ldtwp-version-badge">v<?php echo esc_html( LDTWP_VERSION ); ?></span>
				<?php if ( $has_update ) : ?>
					<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>" class="ldtwp-status-pill is-update">
						<?php
						printf(
							/* translators: %s: version */
							esc_html__( 'Actualización v%s disponible', 'linea-de-tiempo-wp' ),
							esc_html( (string) $cached_update['version'] )
						);
						?>
					</a>
				<?php else : ?>
					<span class="ldtwp-status-pill is-ok"><?php esc_html_e( 'Al día', 'linea-de-tiempo-wp' ); ?></span>
				<?php endif; ?>
				<a href="<?php echo esc_url( LDTWP_SUPPORT_WHATSAPP ); ?>" target="_blank" rel="noopener noreferrer" class="ldtwp-btn ldtwp-btn-whatsapp">
					<?php esc_html_e( 'Soporte WhatsApp', 'linea-de-tiempo-wp' ); ?>
				</a>
			</div>
		</header>
		<?php
	}
}
