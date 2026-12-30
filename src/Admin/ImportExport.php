<?php
/**
 * Importación y exportación segura de historias (CSV) y configuraciones completas (JSON).
 * Valida estrictamente nonces, capabilities, extensión, tipo MIME y tamaño de archivo.
 *
 * @package LineaDeTiempoWP\Admin
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Admin;

use LineaDeTiempoWP\Core\Metaboxes;
use LineaDeTiempoWP\Core\Options;
use LineaDeTiempoWP\Core\PostType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestiona exportación/importación CSV y JSON.
 */
final class ImportExport {

	/**
	 * Tamaño máximo de CSV (5 MB).
	 */
	private const MAX_CSV_BYTES = 5 * 1024 * 1024;

	/**
	 * Tamaño máximo de JSON (2 MB).
	 */
	private const MAX_JSON_BYTES = 2 * 1024 * 1024;

	/**
	 * Registra los endpoints admin_post.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_post_ldtwp_export_csv', [ $this, 'export_csv' ] );
		add_action( 'admin_post_ldtwp_import_csv', [ $this, 'import_csv' ] );
		add_action( 'admin_post_ldtwp_export_json', [ $this, 'export_json' ] );
		add_action( 'admin_post_ldtwp_import_json', [ $this, 'import_json' ] );
	}

	/**
	 * Exporta todas las historias de LineaDeTiempoWP a un archivo CSV UTF-8.
	 *
	 * @return void
	 */
	public function export_csv(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'linea-de-tiempo-wp' ), 403 );
		}
		check_admin_referer( 'ldtwp_export_csv_action', 'ldtwp_export_csv_nonce' );

		$stories = get_posts(
			[
				'post_type'      => PostType::POST_TYPE,
				'post_status'    => [ 'publish', 'draft', 'private' ],
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			]
		);

		$filename = 'linea-de-tiempo-wp-historias-' . gmdate( 'Y-m-d' ) . '.csv';
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			exit;
		}

		// BOM UTF-8 para compatibilidad con Excel.
		fwrite( $out, "\xEF\xBB\xBF" );

		fputcsv(
			$out,
			[
				'title',
				'content',
				'excerpt',
				'status',
				'timelines',
				'date_mode',
				'era',
				'year',
				'month',
				'day',
				'custom_date_text',
				'step_label',
				'step_sublabel',
				'manual_order',
				'accent_color',
				'badge_text',
				'icon',
				'custom_link',
				'video_url',
			]
		);

		foreach ( $stories as $story ) {
			$meta  = Metaboxes::get_story_meta( $story->ID );
			$terms = wp_get_post_terms( $story->ID, PostType::TAXONOMY, [ 'fields' => 'names' ] );
			$cats  = is_array( $terms ) ? implode( '|', $terms ) : '';

			fputcsv(
				$out,
				[
					$story->post_title,
					$story->post_content,
					$story->post_excerpt,
					$story->post_status,
					$cats,
					$meta['date_mode'],
					$meta['era'],
					$meta['year'],
					$meta['month'],
					$meta['day'],
					$meta['custom_date_text'],
					$meta['step_label'],
					$meta['step_sublabel'],
					$meta['manual_order'],
					$meta['accent_color'],
					$meta['badge_text'],
					$meta['icon'],
					$meta['custom_link'],
					$meta['video_url'],
				]
			);
		}

		fclose( $out );
		exit;
	}

	/**
	 * Importa historias desde un archivo CSV validado estrictamente.
	 *
	 * @return void
	 */
	public function import_csv(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'linea-de-tiempo-wp' ), 403 );
		}
		check_admin_referer( 'ldtwp_import_csv_action', 'ldtwp_import_csv_nonce' );

		if ( empty( $_FILES['ldtwp_csv_file'] ) || ! is_array( $_FILES['ldtwp_csv_file'] ) ) {
			$this->redirect_error( __( 'No se recibió ningún archivo CSV.', 'linea-de-tiempo-wp' ) );
		}

		$file = $_FILES['ldtwp_csv_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK ) {
			$this->redirect_error( __( 'Error al subir el archivo CSV.', 'linea-de-tiempo-wp' ) );
		}

		if ( (int) ( $file['size'] ?? 0 ) > self::MAX_CSV_BYTES ) {
			$this->redirect_error( __( 'El archivo CSV supera el límite permitido de 5 MB.', 'linea-de-tiempo-wp' ) );
		}

		$name = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( 'csv' !== $ext ) {
			$this->redirect_error( __( 'Extensión inválida. Solo se permiten archivos .csv.', 'linea-de-tiempo-wp' ) );
		}

		$tmp  = (string) ( $file['tmp_name'] ?? '' );
		$type = wp_check_filetype_and_ext( $tmp, $name, [ 'csv' => 'text/csv' ] );
		$mime = function_exists( 'mime_content_type' ) ? (string) mime_content_type( $tmp ) : (string) ( $type['type'] ?? '' );
		$allowed_mimes = [ 'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel' ];
		if ( '' !== $mime && ! in_array( $mime, $allowed_mimes, true ) ) {
			$this->redirect_error( __( 'Tipo MIME no permitido para CSV.', 'linea-de-tiempo-wp' ) );
		}

		$handle = fopen( $tmp, 'r' );
		if ( false === $handle ) {
			$this->redirect_error( __( 'No se pudo leer el archivo CSV.', 'linea-de-tiempo-wp' ) );
		}

		$headers = fgetcsv( $handle );
		if ( ! is_array( $headers ) || empty( $headers ) ) {
			fclose( $handle );
			$this->redirect_error( __( 'El archivo CSV está vacío o mal formado.', 'linea-de-tiempo-wp' ) );
		}

		// Limpiar posible BOM UTF-8 en la primera columna.
		$headers[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $headers[0] );
		$headers    = array_map( static fn( mixed $h ): string => sanitize_key( (string) $h ), $headers );

		$imported = 0;
		$allowed_icons = array_keys( Metaboxes::get_preset_icons() );

		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			if ( count( $row ) < 1 ) {
				continue;
			}
			$data = [];
			foreach ( $headers as $idx => $col ) {
				$data[ $col ] = isset( $row[ $idx ] ) ? (string) $row[ $idx ] : '';
			}

			$title = sanitize_text_field( $data['title'] ?? '' );
			if ( '' === $title ) {
				continue;
			}

			$status = sanitize_key( $data['status'] ?? 'publish' );
			if ( ! in_array( $status, [ 'publish', 'draft', 'private' ], true ) ) {
				$status = 'publish';
			}

			$post_id = wp_insert_post(
				[
					'post_type'    => PostType::POST_TYPE,
					'post_status'  => $status,
					'post_title'   => $title,
					'post_content' => wp_kses_post( $data['content'] ?? '' ),
					'post_excerpt' => sanitize_textarea_field( $data['excerpt'] ?? '' ),
				],
				true
			);

			if ( is_wp_error( $post_id ) ) {
				continue;
			}

			$date_mode = in_array( sanitize_key( $data['date_mode'] ?? 'date' ), [ 'date', 'step' ], true ) ? sanitize_key( $data['date_mode'] ) : 'date';
			$era       = in_array( strtoupper( sanitize_key( $data['era'] ?? 'AD' ) ), [ 'AD', 'BC' ], true ) ? strtoupper( sanitize_key( $data['era'] ) ) : 'AD';
			$year      = max( 1, min( 999999, absint( $data['year'] ?? gmdate( 'Y' ) ) ) );
			$month     = max( 0, min( 12, absint( $data['month'] ?? 0 ) ) );
			$day       = max( 0, min( 31, absint( $data['day'] ?? 0 ) ) );
			$icon      = sanitize_key( $data['icon'] ?? 'dot' );
			if ( ! in_array( $icon, $allowed_icons, true ) ) {
				$icon = 'dot';
			}

			update_post_meta( $post_id, '_ldtwp_date_mode', $date_mode );
			update_post_meta( $post_id, '_ldtwp_era', $era );
			update_post_meta( $post_id, '_ldtwp_year', $year );
			update_post_meta( $post_id, '_ldtwp_month', $month );
			update_post_meta( $post_id, '_ldtwp_day', $day );
			update_post_meta( $post_id, '_ldtwp_sort_key', Metaboxes::compute_sort_key( $era, $year, $month, $day ) );
			update_post_meta( $post_id, '_ldtwp_custom_date_text', sanitize_text_field( $data['custom_date_text'] ?? '' ) );
			update_post_meta( $post_id, '_ldtwp_step_label', sanitize_text_field( $data['step_label'] ?? '' ) );
			update_post_meta( $post_id, '_ldtwp_step_sublabel', sanitize_text_field( $data['step_sublabel'] ?? '' ) );
			update_post_meta( $post_id, '_ldtwp_manual_order', (int) ( $data['manual_order'] ?? 0 ) );
			update_post_meta( $post_id, '_ldtwp_accent_color', Options::sanitize_color( $data['accent_color'] ?? '', '' ) );
			update_post_meta( $post_id, '_ldtwp_badge_text', sanitize_text_field( $data['badge_text'] ?? '' ) );
			update_post_meta( $post_id, '_ldtwp_icon', $icon );
			update_post_meta( $post_id, '_ldtwp_custom_link', esc_url_raw( $data['custom_link'] ?? '' ) );

			$video = esc_url_raw( $data['video_url'] ?? '' );
			if ( '' !== $video ) {
				update_post_meta( $post_id, '_ldtwp_media_type', 'video' );
				update_post_meta( $post_id, '_ldtwp_video_url', $video );
			}

			if ( ! empty( $data['timelines'] ) ) {
				$term_names = array_filter( array_map( 'sanitize_text_field', explode( '|', $data['timelines'] ) ) );
				if ( ! empty( $term_names ) ) {
					wp_set_object_terms( $post_id, $term_names, PostType::TAXONOMY );
				}
			}

			++$imported;
		}

		fclose( $handle );
		$this->redirect_success(
			sprintf(
				/* translators: %d: imported count */
				__( 'Importación CSV completada: %d historias creadas.', 'linea-de-tiempo-wp' ),
				$imported
			)
		);
	}

	/**
	 * Exporta toda la configuración global del plugin en JSON.
	 *
	 * @return void
	 */
	public function export_json(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'linea-de-tiempo-wp' ), 403 );
		}
		check_admin_referer( 'ldtwp_export_json_action', 'ldtwp_export_json_nonce' );

		$payload = [
			'plugin'      => 'LineaDeTiempoWP',
			'version'     => LDTWP_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => Options::all(),
		];

		$filename = 'linea-de-tiempo-wp-ajustes-' . gmdate( 'Y-m-d' ) . '.json';
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Importa la configuración global desde un archivo JSON validado.
	 *
	 * @return void
	 */
	public function import_json(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'linea-de-tiempo-wp' ), 403 );
		}
		check_admin_referer( 'ldtwp_import_json_action', 'ldtwp_import_json_nonce' );

		if ( empty( $_FILES['ldtwp_json_file'] ) || ! is_array( $_FILES['ldtwp_json_file'] ) ) {
			$this->redirect_error( __( 'No se recibió ningún archivo JSON.', 'linea-de-tiempo-wp' ) );
		}

		$file = $_FILES['ldtwp_json_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK ) {
			$this->redirect_error( __( 'Error al subir el archivo JSON.', 'linea-de-tiempo-wp' ) );
		}

		if ( (int) ( $file['size'] ?? 0 ) > self::MAX_JSON_BYTES ) {
			$this->redirect_error( __( 'El archivo JSON supera el límite permitido de 2 MB.', 'linea-de-tiempo-wp' ) );
		}

		$name = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
		if ( 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			$this->redirect_error( __( 'Extensión inválida. Solo se permiten archivos .json.', 'linea-de-tiempo-wp' ) );
		}

		$tmp  = (string) ( $file['tmp_name'] ?? '' );
		$mime = function_exists( 'mime_content_type' ) ? (string) mime_content_type( $tmp ) : '';
		$allowed_mimes = [ 'application/json', 'text/plain', 'text/json' ];
		if ( '' !== $mime && ! in_array( $mime, $allowed_mimes, true ) ) {
			$this->redirect_error( __( 'Tipo MIME no permitido para JSON.', 'linea-de-tiempo-wp' ) );
		}

		$raw     = file_get_contents( $tmp );
		$decoded = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( ! is_array( $decoded ) ) {
			$this->redirect_error( __( 'El archivo JSON no es válido.', 'linea-de-tiempo-wp' ) );
		}

		$settings = isset( $decoded['settings'] ) && is_array( $decoded['settings'] ) ? $decoded['settings'] : $decoded;
		Options::save( $settings );

		$this->redirect_success( __( 'Configuración importada y sanitizada correctamente desde JSON.', 'linea-de-tiempo-wp' ) );
	}

	/**
	 * Redirige con mensaje de éxito.
	 *
	 * @param string $message Mensaje.
	 * @return void
	 */
	private function redirect_success( string $message ): void {
		wp_safe_redirect(
			add_query_arg(
				[
					'page'             => 'ldtwp-settings',
					'tab'              => 'import-export',
					'ldtwp_import_msg' => rawurlencode( $message ),
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Redirige con mensaje de error.
	 *
	 * @param string $message Mensaje.
	 * @return void
	 */
	private function redirect_error( string $message ): void {
		wp_safe_redirect(
			add_query_arg(
				[
					'page'             => 'ldtwp-settings',
					'tab'              => 'import-export',
					'ldtwp_import_err' => rawurlencode( $message ),
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
