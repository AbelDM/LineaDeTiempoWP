<?php
/**
 * Sistema nativo y ligero de verificación de actualizaciones contra GitHub Releases / info.json.
 * Usa caché con transients (12 horas) y permite comprobación manual desde Ajustes y plugins.php.
 *
 * @package LineaDeTiempoWP\Core
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Integra LineaDeTiempoWP con el actualizador nativo de WordPress usando GitHub.
 */
final class Updater {

	/**
	 * Clave del transient para caché de 12 horas.
	 */
	public const TRANSIENT_KEY = 'ldtwp_github_update_info';

	/**
	 * Duración de la caché en segundos (12 horas).
	 */
	private const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/**
	 * Registra los hooks del actualizador.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'pre_set_site_transient_update_plugins', [ $this, 'check_for_update' ] );
		add_filter( 'plugins_api', [ $this, 'plugin_info' ], 20, 3 );
		add_action( 'upgrader_process_complete', [ $this, 'purge_cache' ], 10, 2 );
		add_action( 'wp_ajax_ldtwp_check_updates', [ $this, 'ajax_check_updates' ] );
		add_action( 'admin_init', [ $this, 'handle_manual_check_query' ] );
	}

	/**
	 * Obtiene el repositorio GitHub configurado (usuario/repo).
	 *
	 * @return string
	 */
	public function get_repo(): string {
		$repo = (string) Options::get( 'github_repo', LDTWP_GITHUB_REPO );
		if ( ! preg_match( '/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repo ) ) {
			return LDTWP_GITHUB_REPO;
		}
		return $repo;
	}

	/**
	 * Consulta la versión más reciente en GitHub Releases (o fallback a info.json en rama main).
	 *
	 * @param bool $force Si es true, omite la caché de 12 horas.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function fetch_remote_info( bool $force = false ): array|\WP_Error {
		if ( ! $force ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) && ! empty( $cached['version'] ) ) {
				return $cached;
			}
		}

		$repo = $this->get_repo();
		$info = null;

		// 1. Fuente principal: repositorio centralizado wp-plugins-updates (info.json).
		if ( defined( 'LDTWP_UPDATE_JSON_URL' ) && '' !== LDTWP_UPDATE_JSON_URL && LDTWP_GITHUB_REPO === $repo ) {
			$central = wp_remote_get(
				LDTWP_UPDATE_JSON_URL,
				[
					'timeout' => 10,
					'headers' => [
						'Accept'     => 'application/json',
						'User-Agent' => 'LineaDeTiempoWP/' . LDTWP_VERSION . '; ' . home_url(),
					],
				]
			);

			if ( ! is_wp_error( $central ) && 200 === (int) wp_remote_retrieve_response_code( $central ) ) {
				$data = json_decode( (string) wp_remote_retrieve_body( $central ), true );
				if ( is_array( $data ) && ! empty( $data['version'] ) ) {
					$info = [
						'version'      => ltrim( sanitize_text_field( (string) $data['version'] ), 'vV' ),
						'download_url' => esc_url_raw( (string) ( $data['download_url'] ?? '' ) ),
						'homepage'     => esc_url_raw( (string) ( $data['homepage'] ?? 'https://github.com/' . $repo ) ),
						'changelog'    => wp_kses_post( (string) ( $data['sections']['changelog'] ?? '' ) ),
						'published_at' => sanitize_text_field( (string) ( $data['last_updated'] ?? '' ) ),
						'checked_at'   => current_time( 'mysql' ),
					];
				}
			}
		}

		// 2. Fallback: GitHub Releases del repositorio configurado.
		if ( null === $info ) {
			$api_url = sprintf( 'https://api.github.com/repos/%s/releases/latest', $repo );

			$response = wp_remote_get(
				$api_url,
				[
					'timeout' => 10,
					'headers' => [
						'Accept'     => 'application/vnd.github+json',
						'User-Agent' => 'LineaDeTiempoWP/' . LDTWP_VERSION . '; ' . home_url(),
					],
				]
			);

			if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
				if ( is_array( $body ) && ! empty( $body['tag_name'] ) ) {
					$version      = ltrim( sanitize_text_field( (string) $body['tag_name'] ), 'vV' );
					$download_url = '';

					if ( ! empty( $body['assets'] ) && is_array( $body['assets'] ) ) {
						foreach ( $body['assets'] as $asset ) {
							if ( isset( $asset['browser_download_url'] ) && str_ends_with( (string) $asset['browser_download_url'], '.zip' ) ) {
								$download_url = esc_url_raw( (string) $asset['browser_download_url'] );
								break;
							}
						}
					}

					if ( '' === $download_url && ! empty( $body['zipball_url'] ) ) {
						$download_url = esc_url_raw( (string) $body['zipball_url'] );
					}

					$info = [
						'version'      => $version,
						'download_url' => $download_url,
						'homepage'     => esc_url_raw( (string) ( $body['html_url'] ?? 'https://github.com/' . $repo ) ),
						'changelog'    => wp_kses_post( nl2br( (string) ( $body['body'] ?? '' ) ) ),
						'published_at' => sanitize_text_field( (string) ( $body['published_at'] ?? '' ) ),
						'checked_at'   => current_time( 'mysql' ),
					];
				}
			}
		}

		// Fallback a info.json en la raíz del repositorio (rama main).
		if ( null === $info ) {
			$info_url = sprintf( 'https://raw.githubusercontent.com/%s/main/info.json', $repo );
			$fallback = wp_remote_get(
				$info_url,
				[
					'timeout' => 10,
					'headers' => [
						'Accept'     => 'application/json',
						'User-Agent' => 'LineaDeTiempoWP/' . LDTWP_VERSION,
					],
				]
			);

			if ( ! is_wp_error( $fallback ) && 200 === (int) wp_remote_retrieve_response_code( $fallback ) ) {
				$data = json_decode( (string) wp_remote_retrieve_body( $fallback ), true );
				if ( is_array( $data ) && ! empty( $data['version'] ) ) {
					$info = [
						'version'      => sanitize_text_field( (string) $data['version'] ),
						'download_url' => esc_url_raw( (string) ( $data['download_url'] ?? '' ) ),
						'homepage'     => esc_url_raw( (string) ( $data['homepage'] ?? 'https://github.com/' . $repo ) ),
						'changelog'    => wp_kses_post( (string) ( $data['sections']['changelog'] ?? '' ) ),
						'published_at' => sanitize_text_field( (string) ( $data['last_updated'] ?? '' ) ),
						'checked_at'   => current_time( 'mysql' ),
					];
				}
			}
		}

		if ( null === $info ) {
			return new \WP_Error(
				'ldtwp_update_unreachable',
				sprintf(
					/* translators: %s: GitHub repo */
					__( 'No se pudo obtener información de actualizaciones desde GitHub (%s). Verifica que el repositorio sea público y tenga una Release o archivo info.json.', 'linea-de-tiempo-wp' ),
					$repo
				)
			);
		}

		set_transient( self::TRANSIENT_KEY, $info, self::CACHE_TTL );
		return $info;
	}

	/**
	 * Inyecta información de nueva versión en el transient nativo de WordPress.
	 *
	 * @param mixed $transient Objeto de actualización de plugins.
	 * @return mixed
	 */
	public function check_for_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->fetch_remote_info( false );
		if ( is_wp_error( $remote ) || empty( $remote['version'] ) ) {
			return $transient;
		}

		if ( version_compare( LDTWP_VERSION, (string) $remote['version'], '<' ) && ! empty( $remote['download_url'] ) ) {
			$plugin_data              = new \stdClass();
			$plugin_data->slug        = 'linea-de-tiempo-wp';
			$plugin_data->plugin      = LDTWP_BASENAME;
			$plugin_data->new_version = (string) $remote['version'];
			$plugin_data->url         = (string) $remote['homepage'];
			$plugin_data->package     = (string) $remote['download_url'];
			$plugin_data->icons       = [
				'svg' => LDTWP_URL . 'assets/images/icon.svg',
			];

			$transient->response[ LDTWP_BASENAME ] = $plugin_data;
		}

		return $transient;
	}

	/**
	 * Proporciona los detalles del plugin para el modal "Ver detalles de la versión" en WP.
	 *
	 * @param mixed  $result Resultado actual.
	 * @param string $action Acción solicitada.
	 * @param object $args   Argumentos.
	 * @return mixed
	 */
	public function plugin_info( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'linea-de-tiempo-wp' !== $args->slug ) {
			return $result;
		}

		$remote = $this->fetch_remote_info( false );
		if ( is_wp_error( $remote ) ) {
			return $result;
		}

		$res                = new \stdClass();
		$res->name          = 'LineaDeTiempoWP';
		$res->slug          = 'linea-de-tiempo-wp';
		$res->version       = (string) $remote['version'];
		$res->author        = '<a href="' . esc_url( LDTWP_SUPPORT_WHATSAPP ) . '">Abel Daza</a>';
		$res->homepage      = (string) $remote['homepage'];
		$res->requires      = '6.0';
		$res->requires_php  = '8.0';
		$res->last_updated  = (string) $remote['published_at'];
		$res->download_link = (string) $remote['download_url'];
		$res->sections      = [
			'description' => __( 'Plugin profesional de líneas de tiempo interactivas para WordPress con 6 layouts responsivos, 6+ skins, modo oscuro automático, fechas históricas (A.C./D.C.) y rendimiento Zero-jQuery.', 'linea-de-tiempo-wp' ),
			'changelog'   => '' !== $remote['changelog'] ? (string) $remote['changelog'] : __( 'Consulta las notas de la versión en GitHub Releases.', 'linea-de-tiempo-wp' ),
		];

		return $res;
	}

	/**
	 * Limpia la caché tras completar una actualización.
	 *
	 * @param \WP_Upgrader         $upgrader Instancia del actualizador.
	 * @param array<string, mixed> $options  Opciones de actualización.
	 * @return void
	 */
	public function purge_cache( \WP_Upgrader $upgrader, array $options ): void {
		if ( 'update' === ( $options['action'] ?? '' ) && 'plugin' === ( $options['type'] ?? '' ) ) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}

	/**
	 * Endpoint AJAX para el botón "Buscar actualizaciones ahora".
	 *
	 * @return void
	 */
	public function ajax_check_updates(): void {
		check_ajax_referer( 'ldtwp_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permisos insuficientes.', 'linea-de-tiempo-wp' ) ], 403 );
		}

		delete_transient( self::TRANSIENT_KEY );
		delete_site_transient( 'update_plugins' );

		$remote = $this->fetch_remote_info( true );
		if ( is_wp_error( $remote ) ) {
			wp_send_json_error( [ 'message' => $remote->get_error_message() ] );
		}

		$has_update = version_compare( LDTWP_VERSION, (string) $remote['version'], '<' );
		wp_send_json_success(
			[
				'current_version' => LDTWP_VERSION,
				'latest_version'  => (string) $remote['version'],
				'has_update'      => $has_update,
				'homepage'        => (string) $remote['homepage'],
				'checked_at'      => (string) $remote['checked_at'],
				'message'         => $has_update
					? sprintf(
						/* translators: %s: new version */
						__( '¡Nueva versión disponible: v%s! Puedes actualizar desde la página de Plugins.', 'linea-de-tiempo-wp' ),
						$remote['version']
					)
					: sprintf(
						/* translators: %s: current version */
						__( 'Tienes la versión más reciente instalada (v%s).', 'linea-de-tiempo-wp' ),
						LDTWP_VERSION
					),
			]
		);
	}

	/**
	 * Permite disparar la comprobación manual desde el enlace en plugins.php con nonce verificado.
	 *
	 * @return void
	 */
	public function handle_manual_check_query(): void {
		if ( ! isset( $_GET['ldtwp_check_update'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ldtwp_manual_update_check' ) ) {
			wp_die( esc_html__( 'Enlace de verificación inválido o expirado.', 'linea-de-tiempo-wp' ), 403 );
		}

		delete_transient( self::TRANSIENT_KEY );
		delete_site_transient( 'update_plugins' );
		$remote = $this->fetch_remote_info( true );

		$status = is_wp_error( $remote )
			? 'error'
			: ( version_compare( LDTWP_VERSION, (string) $remote['version'], '<' ) ? 'available' : 'uptodate' );

		wp_safe_redirect(
			add_query_arg(
				[
					'page'               => 'ldtwp-settings',
					'tab'                => 'updates',
					'ldtwp_update_check' => $status,
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
