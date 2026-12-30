<?php
/**
 * Autoloader PSR-4 para LineaDeTiempoWP.
 *
 * @package LineaDeTiempoWP
 */

declare(strict_types=1);

namespace LineaDeTiempoWP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase encargada de cargar automáticamente las clases bajo el namespace LineaDeTiempoWP\.
 */
final class Autoloader {

	/**
	 * Prefijo de namespace raíz.
	 */
	private const PREFIX = 'LineaDeTiempoWP\\';

	/**
	 * Registra el autoloader en SPL.
	 *
	 * @return void
	 */
	public static function register(): void {
		spl_autoload_register( [ self::class, 'autoload' ] );
	}

	/**
	 * Resuelve y requiere el archivo de la clase solicitada.
	 *
	 * @param string $class_name Nombre completo de la clase con namespace.
	 * @return void
	 */
	public static function autoload( string $class_name ): void {
		if ( ! str_starts_with( $class_name, self::PREFIX ) ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( self::PREFIX ) );
		$file           = LDTWP_PATH . 'src/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
