<?php
/**
 * Plugin Name:       LineaDeTiempoWP
 * Plugin URI:        https://github.com/AbelDM/LineaDeTiempoWP
 * Description:       Plugin profesional de líneas de tiempo interactivas para WordPress con 6 layouts responsivos, 6+ skins, modo oscuro automático, fechas históricas (A.C./D.C. y anteriores a 1970), buscador en vivo, navegador por años, carga diferida multimedia, Schema.org JSON-LD y soporte para Gutenberg, Elementor y WPBakery.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Abel Daza
 * Author URI:        https://wa.me/51994447715
 * Text Domain:       linea-de-tiempo-wp
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package LineaDeTiempoWP
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LDTWP_VERSION', '1.2.0' );
define( 'LDTWP_FILE', __FILE__ );
define( 'LDTWP_BASENAME', plugin_basename( __FILE__ ) );
define( 'LDTWP_PATH', plugin_dir_path( __FILE__ ) );
define( 'LDTWP_URL', plugin_dir_url( __FILE__ ) );
define( 'LDTWP_TEXT_DOMAIN', 'linea-de-tiempo-wp' );
define( 'LDTWP_SUPPORT_WHATSAPP', 'https://wa.me/51994447715?text=' . rawurlencode( 'Hola Abel, necesito soporte con el plugin LineaDeTiempoWP.' ) );
define( 'LDTWP_SUPPORT_PHONE', '+51 994447715' );

if ( ! defined( 'LDTWP_GITHUB_REPO' ) ) {
	/**
	 * Repositorio de GitHub en formato "usuario/repositorio" para el buscador de actualizaciones.
	 * Se puede sobrescribir en wp-config.php mediante define( 'LDTWP_GITHUB_REPO', 'usuario/repo' );
	 */
	define( 'LDTWP_GITHUB_REPO', 'AbelDM/LineaDeTiempoWP' );
}

if ( ! defined( 'LDTWP_UPDATE_JSON_URL' ) ) {
	/**
	 * Endpoint principal de actualizaciones automáticas en wp-plugins-updates.
	 */
	define( 'LDTWP_UPDATE_JSON_URL', 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/linea-de-tiempo-wp/info.json' );
}

require_once LDTWP_PATH . 'src/Autoloader.php';

\LineaDeTiempoWP\Autoloader::register();

/**
 * Inicializa el plugin cuando WordPress ha cargado todos los plugins.
 *
 * @return void
 */
function ldtwp_boot_plugin(): void {
	\LineaDeTiempoWP\Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'ldtwp_boot_plugin' );

/**
 * Activación limpia: registra CPT/taxonomía y refresca reglas de reescritura sin crear datos precargados.
 *
 * @return void
 */
function ldtwp_activate_plugin(): void {
	$post_type = new \LineaDeTiempoWP\Core\PostType();
	$post_type->register_post_type();
	$post_type->register_taxonomy();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ldtwp_activate_plugin' );

/**
 * Desactivación: limpia transients de actualización y refresca reglas de reescritura.
 *
 * @return void
 */
function ldtwp_deactivate_plugin(): void {
	delete_transient( 'ldtwp_github_update_info' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ldtwp_deactivate_plugin' );
