<?php
/**
 * Orquestador principal del plugin LineaDeTiempoWP.
 *
 * @package LineaDeTiempoWP
 */

declare(strict_types=1);

namespace LineaDeTiempoWP;

use LineaDeTiempoWP\Admin\GeneratorPage;
use LineaDeTiempoWP\Admin\ImportExport;
use LineaDeTiempoWP\Admin\Menu;
use LineaDeTiempoWP\Admin\SettingsPage;
use LineaDeTiempoWP\Builders\ElementorWidget;
use LineaDeTiempoWP\Builders\GutenbergBlock;
use LineaDeTiempoWP\Builders\WPBakeryElement;
use LineaDeTiempoWP\Core\Assets;
use LineaDeTiempoWP\Core\Metaboxes;
use LineaDeTiempoWP\Core\PostType;
use LineaDeTiempoWP\Core\SampleData;
use LineaDeTiempoWP\Core\Updater;
use LineaDeTiempoWP\Frontend\Ajax;
use LineaDeTiempoWP\Frontend\Shortcode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton principal que inicializa todos los módulos del plugin.
 */
final class Plugin {

	/**
	 * Instancia única.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Evita inicialización duplicada.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Devuelve la instancia única del plugin.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor privado (Singleton).
	 */
	private function __construct() {}

	/**
	 * Arranca todos los servicios del plugin.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		add_action( 'init', [ $this, 'load_textdomain' ], 1 );

		// Núcleo.
		( new PostType() )->register();
		( new Metaboxes() )->register();
		( new Assets() )->register();
		( new Updater() )->register();
		( new SampleData() )->register();

		// Frontend.
		( new Shortcode() )->register();
		( new Ajax() )->register();

		// Administración.
		if ( is_admin() ) {
			( new Menu() )->register();
			( new SettingsPage() )->register();
			( new GeneratorPage() )->register();
			( new ImportExport() )->register();
		}

		// Constructores visuales (Gutenberg siempre; Elementor y WPBakery de forma condicional).
		( new GutenbergBlock() )->register();
		( new ElementorWidget() )->register();
		( new WPBakeryElement() )->register();
	}

	/**
	 * Carga archivos de traducción.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			LDTWP_TEXT_DOMAIN,
			false,
			dirname( LDTWP_BASENAME ) . '/languages'
		);
	}
}
