<?php
/**
 * Cargador opcional bajo demanda de datos de ejemplo.
 * Al activar el plugin NO se crea ningún dato automático; solo si el usuario pulsa el botón explícito.
 *
 * @package LineaDeTiempoWP\Core
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Crea historias de demostración únicamente bajo acción explícita del administrador.
 */
final class SampleData {

	/**
	 * Registra el endpoint AJAX para cargar datos de ejemplo.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_ajax_ldtwp_load_sample_data', [ $this, 'ajax_load_sample_data' ] );
	}

	/**
	 * Crea una taxonomía de demostración y 6 historias de ejemplo variadas.
	 *
	 * @return void
	 */
	public function ajax_load_sample_data(): void {
		check_ajax_referer( 'ldtwp_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'No tienes permisos para realizar esta acción.', 'linea-de-tiempo-wp' ) ], 403 );
		}

		$term = term_exists( 'historia-demo', PostType::TAXONOMY );
		if ( ! $term ) {
			$term = wp_insert_term(
				__( 'Historia de Ejemplo', 'linea-de-tiempo-wp' ),
				PostType::TAXONOMY,
				[
					'slug'        => 'historia-demo',
					'description' => __( 'Línea de tiempo de demostración generada manualmente por el usuario.', 'linea-de-tiempo-wp' ),
				]
			);
		}

		$term_id = is_array( $term ) ? (int) $term['term_id'] : 0;

		$samples = [
			[
				'title'   => __( 'Invención de la Escritura Cuneiforme', 'linea-de-tiempo-wp' ),
				'content' => __( 'Uno de los primeros sistemas de escritura de la humanidad en Mesopotamia, demostrando soporte nativo para fechas A.C. sin depender de marcas de tiempo Unix.', 'linea-de-tiempo-wp' ),
				'mode'    => 'date',
				'era'     => 'BC',
				'year'    => 3200,
				'month'   => 0,
				'day'     => 0,
				'order'   => 1,
				'color'      => '#D4AF37',
				'icon'       => 'book',
				'badge_slug' => 'contexto',
				'badge'      => '',
			],
			[
				'title'   => __( 'Imprenta de Gutenberg', 'linea-de-tiempo-wp' ),
				'content' => __( 'Johannes Gutenberg revoluciona la difusión del conocimiento en Europa mediante tipos móviles metálicos, mucho antes del límite de 1970.', 'linea-de-tiempo-wp' ),
				'mode'    => 'date',
				'era'     => 'AD',
				'year'    => 1440,
				'month'   => 5,
				'day'     => 10,
				'order'   => 2,
				'color'      => '#38BDF8',
				'icon'       => 'award',
				'badge_slug' => 'externo',
				'badge'      => '',
			],
			[
				'title'   => __( 'Llegada del Hombre a la Luna', 'linea-de-tiempo-wp' ),
				'content' => __( 'La misión Apolo 11 logra el primer alunizaje tripulado de la historia, un hito científico y tecnológico global.', 'linea-de-tiempo-wp' ),
				'mode'    => 'date',
				'era'     => 'AD',
				'year'    => 1969,
				'month'   => 7,
				'day'     => 20,
				'order'   => 3,
				'color'      => '#F472B6',
				'icon'       => 'rocket',
				'badge_slug' => 'contexto',
				'badge'      => '',
			],
			[
				'title'   => __( 'Nacimiento de la World Wide Web', 'linea-de-tiempo-wp' ),
				'content' => __( 'Tim Berners-Lee publica el primer sitio web y sienta las bases de la comunicación digital moderna.', 'linea-de-tiempo-wp' ),
				'mode'    => 'date',
				'era'     => 'AD',
				'year'    => 1991,
				'month'   => 8,
				'day'     => 6,
				'order'   => 4,
				'color'      => '#38BDF8',
				'icon'       => 'globe',
				'badge_slug' => 'externo',
				'badge'      => '',
			],
			[
				'title'   => __( 'Expansión Global y Arquitectura Moderna', 'linea-de-tiempo-wp' ),
				'content' => __( 'Adopción de interfaces accesibles, modo oscuro adaptativo y diseño responsive mobile-first sin dependencias pesadas.', 'linea-de-tiempo-wp' ),
				'mode'    => 'date',
				'era'     => 'AD',
				'year'    => 2026,
				'month'   => 3,
				'day'     => 15,
				'order'   => 5,
				'color'      => '#D4AF37',
				'icon'       => 'code',
				'badge_slug' => 'interno',
				'badge'      => '',
			],
			[
				'title'   => __( 'Fase Futura: Inteligencia y Automatización', 'linea-de-tiempo-wp' ),
				'content' => __( 'Ejemplo en modo Paso/Etapa personalizado ideal para roadmaps de producto, procesos corporativos y planes estratégicos.', 'linea-de-tiempo-wp' ),
				'mode'    => 'step',
				'era'     => 'AD',
				'year'    => 2027,
				'month'   => 1,
				'day'     => 1,
				'step'    => __( 'Fase 06 — Roadmap', 'linea-de-tiempo-wp' ),
				'order'   => 6,
				'color'      => '#84CC16',
				'icon'       => 'star',
				'badge_slug' => 'acciones',
				'badge'      => '',
			],
		];

		$created = 0;
		foreach ( $samples as $item ) {
			$post_id = wp_insert_post(
				[
					'post_type'    => PostType::POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => $item['title'],
					'post_content' => $item['content'],
					'post_excerpt' => $item['content'],
				],
				true
			);

			if ( is_wp_error( $post_id ) ) {
				continue;
			}

			if ( $term_id > 0 ) {
				wp_set_object_terms( $post_id, [ $term_id ], PostType::TAXONOMY );
			}

			$sort_key = Metaboxes::compute_sort_key( $item['era'], $item['year'], $item['month'], $item['day'] );
			update_post_meta( $post_id, '_ldtwp_date_mode', $item['mode'] );
			update_post_meta( $post_id, '_ldtwp_era', $item['era'] );
			update_post_meta( $post_id, '_ldtwp_year', $item['year'] );
			update_post_meta( $post_id, '_ldtwp_month', $item['month'] );
			update_post_meta( $post_id, '_ldtwp_day', $item['day'] );
			update_post_meta( $post_id, '_ldtwp_sort_key', $sort_key );
			update_post_meta( $post_id, '_ldtwp_step_label', $item['step'] ?? '' );
			update_post_meta( $post_id, '_ldtwp_manual_order', $item['order'] );
			update_post_meta( $post_id, '_ldtwp_accent_color', $item['color'] );
			update_post_meta( $post_id, '_ldtwp_icon', $item['icon'] );
			update_post_meta( $post_id, '_ldtwp_badge_slug', $item['badge_slug'] ?? '' );
			update_post_meta( $post_id, '_ldtwp_badge_text', $item['badge'] );
			update_post_meta( $post_id, '_ldtwp_media_type', 'none' );
			update_post_meta( $post_id, '_ldtwp_action_mode', 'default' );

			++$created;
		}

		wp_send_json_success(
			[
				'created' => $created,
				'message' => sprintf(
					/* translators: %d: count */
					__( 'Se crearon %d historias de ejemplo en la línea de tiempo "historia-demo". Usa [linea_tiempo timeline="historia-demo"] para verlas.', 'linea-de-tiempo-wp' ),
					$created
				),
			]
		);
	}
}
