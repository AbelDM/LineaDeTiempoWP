<?php
/**
 * Registro del Custom Post Type `ldtwp_story`, Taxonomía `ldtwp_timeline`
 * y gestión de columnas y ordenación Drag & Drop en el admin.
 *
 * @package LineaDeTiempoWP\Core
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra el CPT y taxonomía principal de LineaDeTiempoWP.
 */
final class PostType {

	/**
	 * Slug del CPT.
	 */
	public const POST_TYPE = 'ldtwp_story';

	/**
	 * Slug de la taxonomía.
	 */
	public const TAXONOMY = 'ldtwp_timeline';

	/**
	 * Registra los hooks necesarios.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'register_post_type' ] );
		add_action( 'init', [ $this, 'register_taxonomy' ] );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ $this, 'add_admin_columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ $this, 'render_admin_columns' ], 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', [ $this, 'sortable_columns' ] );
		add_action( 'pre_get_posts', [ $this, 'handle_admin_sorting' ] );
		add_action( 'restrict_manage_posts', [ $this, 'render_taxonomy_filter' ] );
		add_action( 'wp_ajax_ldtwp_save_story_order', [ $this, 'ajax_save_story_order' ] );
	}

	/**
	 * Registra el Custom Post Type `ldtwp_story`.
	 *
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = [
			'name'                  => _x( 'Historias', 'Post type general name', 'linea-de-tiempo-wp' ),
			'singular_name'         => _x( 'Historia', 'Post type singular name', 'linea-de-tiempo-wp' ),
			'menu_name'             => _x( 'LineaDeTiempoWP', 'Admin Menu text', 'linea-de-tiempo-wp' ),
			'name_admin_bar'        => _x( 'Historia de Línea de Tiempo', 'Add New on Toolbar', 'linea-de-tiempo-wp' ),
			'add_new'               => __( 'Añadir nueva', 'linea-de-tiempo-wp' ),
			'add_new_item'          => __( 'Añadir nueva historia', 'linea-de-tiempo-wp' ),
			'new_item'              => __( 'Nueva historia', 'linea-de-tiempo-wp' ),
			'edit_item'             => __( 'Editar historia', 'linea-de-tiempo-wp' ),
			'view_item'             => __( 'Ver historia', 'linea-de-tiempo-wp' ),
			'all_items'             => __( 'Todas las historias', 'linea-de-tiempo-wp' ),
			'search_items'          => __( 'Buscar historias', 'linea-de-tiempo-wp' ),
			'not_found'             => __( 'No se encontraron historias.', 'linea-de-tiempo-wp' ),
			'not_found_in_trash'    => __( 'No hay historias en la papelera.', 'linea-de-tiempo-wp' ),
			'featured_image'        => __( 'Imagen principal de la historia', 'linea-de-tiempo-wp' ),
			'set_featured_image'    => __( 'Establecer imagen de la historia', 'linea-de-tiempo-wp' ),
			'remove_featured_image' => __( 'Quitar imagen', 'linea-de-tiempo-wp' ),
		];

		$args = [
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => false, // Se enlaza desde Admin\Menu.
			'query_var'          => true,
			'rewrite'            => [ 'slug' => 'historia-linea-tiempo' ],
			'capability_type'    => 'post',
			'has_archive'        => false,
			'hierarchical'       => false,
			'menu_position'      => 26,
			'show_in_rest'       => true,
			'supports'           => [ 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'page-attributes' ],
		];

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Registra la taxonomía `ldtwp_timeline` para agrupar múltiples líneas de tiempo y categorías.
	 *
	 * @return void
	 */
	public function register_taxonomy(): void {
		$labels = [
			'name'              => _x( 'Líneas de tiempo / Categorías', 'taxonomy general name', 'linea-de-tiempo-wp' ),
			'singular_name'     => _x( 'Línea de tiempo', 'taxonomy singular name', 'linea-de-tiempo-wp' ),
			'search_items'      => __( 'Buscar líneas de tiempo', 'linea-de-tiempo-wp' ),
			'all_items'         => __( 'Todas las líneas de tiempo', 'linea-de-tiempo-wp' ),
			'parent_item'       => __( 'Línea de tiempo padre', 'linea-de-tiempo-wp' ),
			'parent_item_colon' => __( 'Línea de tiempo padre:', 'linea-de-tiempo-wp' ),
			'edit_item'         => __( 'Editar línea de tiempo', 'linea-de-tiempo-wp' ),
			'update_item'       => __( 'Actualizar línea de tiempo', 'linea-de-tiempo-wp' ),
			'add_new_item'      => __( 'Añadir nueva línea de tiempo', 'linea-de-tiempo-wp' ),
			'new_item_name'     => __( 'Nombre de la línea de tiempo', 'linea-de-tiempo-wp' ),
			'menu_name'         => __( 'Líneas de tiempo', 'linea-de-tiempo-wp' ),
		];

		register_taxonomy(
			self::TAXONOMY,
			[ self::POST_TYPE ],
			[
				'hierarchical'      => true,
				'labels'            => $labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => [ 'slug' => 'linea-tiempo' ],
			]
		);
	}

	/**
	 * Define columnas personalizadas en la tabla de historias del admin.
	 *
	 * @param array<string, string> $columns Columnas existentes.
	 * @return array<string, string>
	 */
	public function add_admin_columns( array $columns ): array {
		$new_columns = [];
		foreach ( $columns as $key => $label ) {
			if ( 'cb' === $key ) {
				$new_columns['cb']          = $label;
				$new_columns['ldtwp_drag']  = '<span class="dashicons dashicons-move" title="' . esc_attr__( 'Arrastrar para ordenar', 'linea-de-tiempo-wp' ) . '"></span>';
				$new_columns['ldtwp_thumb'] = __( 'Imagen', 'linea-de-tiempo-wp' );
				continue;
			}
			$new_columns[ $key ] = $label;
			if ( 'title' === $key ) {
				$new_columns['ldtwp_chronology'] = __( 'Fecha / Paso', 'linea-de-tiempo-wp' );
				$new_columns['ldtwp_order']      = __( 'Orden', 'linea-de-tiempo-wp' );
				$new_columns['ldtwp_style']      = __( 'Acento / Badge', 'linea-de-tiempo-wp' );
			}
		}

		return $new_columns;
	}

	/**
	 * Renderiza el contenido de las columnas personalizadas.
	 *
	 * @param string $column  Clave de columna.
	 * @param int    $post_id ID del post.
	 * @return void
	 */
	public function render_admin_columns( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'ldtwp_drag':
				echo '<span class="ldtwp-drag-handle dashicons dashicons-menu" data-post-id="' . esc_attr( (string) $post_id ) . '" title="' . esc_attr__( 'Arrastrar para reordenar', 'linea-de-tiempo-wp' ) . '" aria-label="' . esc_attr__( 'Arrastrar para reordenar', 'linea-de-tiempo-wp' ) . '"></span>';
				break;

			case 'ldtwp_thumb':
				if ( has_post_thumbnail( $post_id ) ) {
					echo get_the_post_thumbnail( $post_id, [ 48, 48 ], [ 'class' => 'ldtwp-admin-thumb' ] );
				} else {
					echo '<span class="ldtwp-admin-thumb-empty dashicons dashicons-format-image"></span>';
				}
				break;

			case 'ldtwp_chronology':
				$mode = (string) get_post_meta( $post_id, '_ldtwp_date_mode', true );
				if ( 'step' === $mode ) {
					$step_label = (string) get_post_meta( $post_id, '_ldtwp_step_label', true );
					echo '<span class="ldtwp-pill ldtwp-pill-step">' . esc_html( $step_label ?: __( 'Sin paso', 'linea-de-tiempo-wp' ) ) . '</span>';
				} else {
					$formatted = Metaboxes::get_formatted_story_date( $post_id );
					echo '<span class="ldtwp-pill ldtwp-pill-date">' . esc_html( $formatted ) . '</span>';
				}
				break;

			case 'ldtwp_order':
				$order = (int) get_post_meta( $post_id, '_ldtwp_manual_order', true );
				echo '<span class="ldtwp-order-badge">' . esc_html( (string) $order ) . '</span>';
				break;

			case 'ldtwp_style':
				$color = (string) get_post_meta( $post_id, '_ldtwp_accent_color', true );
				$badge = (string) get_post_meta( $post_id, '_ldtwp_badge_text', true );
				if ( $color ) {
					echo '<span class="ldtwp-color-dot" style="background:' . esc_attr( $color ) . ';" title="' . esc_attr( $color ) . '"></span>';
				}
				if ( $badge ) {
					echo '<span class="ldtwp-pill ldtwp-pill-badge">' . esc_html( $badge ) . '</span>';
				}
				if ( ! $color && ! $badge ) {
					echo '<span class="ldtwp-muted">—</span>';
				}
				break;
		}
	}

	/**
	 * Define columnas ordenables.
	 *
	 * @param array<string, string> $columns Columnas ordenables.
	 * @return array<string, string>
	 */
	public function sortable_columns( array $columns ): array {
		$columns['ldtwp_chronology'] = 'ldtwp_sort_key';
		$columns['ldtwp_order']      = 'ldtwp_manual_order';
		return $columns;
	}

	/**
	 * Aplica el ordenamiento personalizado en la tabla del admin.
	 *
	 * @param \WP_Query $query Consulta principal.
	 * @return void
	 */
	public function handle_admin_sorting( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		$orderby = $query->get( 'orderby' );
		if ( 'ldtwp_sort_key' === $orderby ) {
			$query->set( 'meta_key', '_ldtwp_sort_key' );
			$query->set( 'orderby', 'meta_value_num' );
		} elseif ( 'ldtwp_manual_order' === $orderby ) {
			$query->set( 'meta_key', '_ldtwp_manual_order' );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}

	/**
	 * Renderiza el selector desplegable de líneas de tiempo en el listado del admin.
	 *
	 * @param string $post_type Tipo de post actual.
	 * @return void
	 */
	public function render_taxonomy_filter( string $post_type ): void {
		if ( self::POST_TYPE !== $post_type ) {
			return;
		}

		$selected = isset( $_GET[ self::TAXONOMY ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::TAXONOMY ] ) ) : '';
		wp_dropdown_categories(
			[
				'show_option_all' => __( 'Todas las líneas de tiempo', 'linea-de-tiempo-wp' ),
				'taxonomy'        => self::TAXONOMY,
				'name'            => self::TAXONOMY,
				'orderby'         => 'name',
				'selected'        => $selected,
				'hierarchical'    => true,
				'show_count'      => true,
				'hide_empty'      => false,
				'value_field'     => 'slug',
			]
		);
	}

	/**
	 * Guarda el nuevo orden manual tras arrastrar y soltar filas en el admin.
	 *
	 * @return void
	 */
	public function ajax_save_story_order(): void {
		check_ajax_referer( 'ldtwp_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [ 'message' => __( 'No tienes permisos para reordenar historias.', 'linea-de-tiempo-wp' ) ], 403 );
		}

		$order = isset( $_POST['order'] ) && is_array( $_POST['order'] ) ? array_map( 'absint', wp_unslash( $_POST['order'] ) ) : [];
		if ( empty( $order ) ) {
			wp_send_json_error( [ 'message' => __( 'Lista de orden vacía.', 'linea-de-tiempo-wp' ) ], 400 );
		}

		foreach ( $order as $index => $post_id ) {
			if ( $post_id > 0 && self::POST_TYPE === get_post_type( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
				update_post_meta( $post_id, '_ldtwp_manual_order', $index + 1 );
			}
		}

		wp_send_json_success( [ 'message' => __( 'Orden guardado correctamente.', 'linea-de-tiempo-wp' ) ] );
	}
}
