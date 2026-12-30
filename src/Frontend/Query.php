<?php
/**
 * Motor de consultas flexible para historias de LineaDeTiempoWP y cualquier CPT/entradas del blog.
 * Soporta orden cronológico histórico (A.C./D.C. y < 1970), orden manual, taxonomías y paginación.
 *
 * @package LineaDeTiempoWP\Frontend
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Frontend;

use LineaDeTiempoWP\Core\Metaboxes;
use LineaDeTiempoWP\Core\Options;
use LineaDeTiempoWP\Core\PostType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Construye y ejecuta consultas seguras para las líneas de tiempo.
 */
final class Query {

	/**
	 * Normaliza los atributos de una instancia de línea de tiempo combinándolos con las opciones globales.
	 *
	 * @param array<string, mixed> $atts Atributos recibidos del shortcode, bloque o widget.
	 * @return array<string, mixed>
	 */
	public static function normalize_atts( array $atts ): array {
		$opts = Options::all();

		$post_types = get_post_types( [ 'public' => true ], 'names' );
		$post_types[ PostType::POST_TYPE ] = PostType::POST_TYPE;

		$source = sanitize_key( (string) ( $atts['source'] ?? $opts['default_source'] ) );
		if ( ! in_array( $source, $post_types, true ) ) {
			$source = PostType::POST_TYPE;
		}

		$layout = sanitize_key( (string) ( $atts['layout'] ?? $opts['default_layout'] ) );
		if ( ! array_key_exists( $layout, Options::get_allowed_layouts() ) ) {
			$layout = (string) $opts['default_layout'];
		}

		$skin = sanitize_key( (string) ( $atts['skin'] ?? $opts['default_skin'] ) );
		if ( ! array_key_exists( $skin, Options::get_allowed_skins() ) ) {
			$skin = (string) $opts['default_skin'];
		}

		$order = strtoupper( sanitize_key( (string) ( $atts['order'] ?? $opts['default_order'] ) ) );
		if ( ! in_array( $order, [ 'ASC', 'DESC' ], true ) ) {
			$order = 'DESC';
		}

		$orderby = sanitize_key( (string) ( $atts['orderby'] ?? $opts['default_orderby'] ) );
		if ( ! in_array( $orderby, [ 'date_meta', 'manual', 'post_date', 'title' ], true ) ) {
			$orderby = 'date_meta';
		}

		$pagination = sanitize_key( (string) ( $atts['pagination'] ?? $opts['pagination_type'] ) );
		if ( ! in_array( $pagination, [ 'load_more', 'classic', 'none' ], true ) ) {
			$pagination = 'load_more';
		}

		$animation = sanitize_key( (string) ( $atts['animation'] ?? $opts['animation'] ) );
		if ( ! array_key_exists( $animation, Options::get_allowed_animations() ) ) {
			$animation = 'fade-up';
		}

		$dark_mode = sanitize_key( (string) ( $atts['dark_mode'] ?? $opts['dark_mode'] ) );
		if ( ! in_array( $dark_mode, [ 'auto', 'light', 'dark' ], true ) ) {
			$dark_mode = 'auto';
		}

		$content_mode = sanitize_key( (string) ( $atts['content'] ?? $opts['content_mode'] ) );
		if ( ! in_array( $content_mode, [ 'excerpt', 'full', 'none' ], true ) ) {
			$content_mode = 'excerpt';
		}

		$bool = static function ( mixed $val, bool $default ): bool {
			if ( null === $val || '' === $val ) {
				return $default;
			}
			if ( is_bool( $val ) ) {
				return $val;
			}
			return in_array( strtolower( (string) $val ), [ '1', 'true', 'yes', 'si', 'on' ], true );
		};

		return [
			'source'            => $source,
			'timeline'          => sanitize_text_field( (string) ( $atts['timeline'] ?? '' ) ),
			'taxonomy'          => sanitize_key( (string) ( $atts['taxonomy'] ?? '' ) ),
			'terms'             => sanitize_text_field( (string) ( $atts['terms'] ?? '' ) ),
			'layout'            => $layout,
			'skin'              => $skin,
			'order'             => $order,
			'orderby'           => $orderby,
			'per_page'           => max( 1, min( 200, absint( $atts['per_page'] ?? $opts['default_per_page'] ) ) ),
			'horizontal_visible' => max( 1, min( 6, absint( $atts['horizontal_visible'] ?? $atts['slides_to_show'] ?? $opts['horizontal_visible'] ) ) ),
			'paged'             => max( 1, absint( $atts['paged'] ?? 1 ) ),
			'pagination'        => $pagination,
			'content'           => $content_mode,
			'excerpt_length'    => max( 5, min( 200, absint( $atts['excerpt_length'] ?? $opts['excerpt_length'] ) ) ),
			'open_in_modal'     => $bool( $atts['modal'] ?? null, (bool) $opts['open_in_modal'] ),
			'scroll_progress'   => $bool( $atts['scroll_progress'] ?? null, (bool) $opts['scroll_progress'] ),
			'year_navigator'    => $bool( $atts['year_navigator'] ?? null, (bool) $opts['year_navigator'] ),
			'live_search'       => $bool( $atts['live_search'] ?? null, (bool) $opts['live_search'] ),
			'category_filters'  => $bool( $atts['category_filters'] ?? null, (bool) $opts['category_filters'] ),
			'year_range_filter' => $bool( $atts['year_range_filter'] ?? null, (bool) $opts['year_range_filter'] ),
			'dark_mode'         => $dark_mode,
			'show_dark_toggle'  => $bool( $atts['dark_toggle'] ?? null, (bool) $opts['show_dark_toggle'] ),
			'animation'         => $animation,
			'enable_schema'     => $bool( $atts['schema'] ?? null, (bool) $opts['enable_schema'] ),
			'primary_color'     => Options::sanitize_color( $atts['primary_color'] ?? $opts['primary_color'], (string) $opts['primary_color'] ),
			'secondary_color'   => Options::sanitize_color( $atts['secondary_color'] ?? $opts['secondary_color'], (string) $opts['secondary_color'] ),
			'search'            => sanitize_text_field( (string) ( $atts['search'] ?? '' ) ),
			'year_from'         => isset( $atts['year_from'] ) && '' !== $atts['year_from'] ? (int) $atts['year_from'] : null,
			'year_to'           => isset( $atts['year_to'] ) && '' !== $atts['year_to'] ? (int) $atts['year_to'] : null,
			'class'             => sanitize_html_class( (string) ( $atts['class'] ?? '' ) ),
		];
	}

	/**
	 * Ejecuta la consulta WP_Query configurada.
	 *
	 * @param array<string, mixed> $config Configuración normalizada.
	 * @return \WP_Query
	 */
	public static function execute( array $config ): \WP_Query {
		$args = [
			'post_type'      => $config['source'],
			'post_status'    => 'publish',
			'posts_per_page' => 'none' === $config['pagination'] ? -1 : (int) $config['per_page'],
			'paged'          => (int) $config['paged'],
			'order'          => $config['order'],
		];

		if ( '' !== $config['search'] ) {
			$args['s'] = $config['search'];
		}

		// Ordenamiento.
		if ( PostType::POST_TYPE === $config['source'] ) {
			if ( 'manual' === $config['orderby'] ) {
				$args['meta_key'] = '_ldtwp_manual_order';
				$args['orderby']  = [
					'meta_value_num' => $config['order'],
					'date'           => 'DESC',
				];
			} elseif ( 'date_meta' === $config['orderby'] ) {
				$args['meta_key'] = '_ldtwp_sort_key';
				$args['orderby']  = [
					'meta_value_num' => $config['order'],
					'date'           => $config['order'],
				];
			} elseif ( 'title' === $config['orderby'] ) {
				$args['orderby'] = 'title';
			} else {
				$args['orderby'] = 'date';
			}
		} else {
			$args['orderby'] = 'title' === $config['orderby'] ? 'title' : 'date';
		}

		// Taxonomía.
		$tax_query = [];
		if ( PostType::POST_TYPE === $config['source'] && '' !== $config['timeline'] ) {
			$slugs = array_filter( array_map( 'sanitize_title', explode( ',', $config['timeline'] ) ) );
			if ( ! empty( $slugs ) ) {
				$tax_query[] = [
					'taxonomy' => PostType::TAXONOMY,
					'field'    => 'slug',
					'terms'    => $slugs,
				];
			}
		} elseif ( '' !== $config['taxonomy'] && '' !== $config['terms'] && taxonomy_exists( $config['taxonomy'] ) ) {
			$slugs = array_filter( array_map( 'sanitize_title', explode( ',', $config['terms'] ) ) );
			if ( ! empty( $slugs ) ) {
				$tax_query[] = [
					'taxonomy' => $config['taxonomy'],
					'field'    => 'slug',
					'terms'    => $slugs,
				];
			}
		}

		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		// Rango de años para CPT propio.
		if ( PostType::POST_TYPE === $config['source'] && ( null !== $config['year_from'] || null !== $config['year_to'] ) ) {
			$meta_query = [ 'relation' => 'AND' ];
			if ( null !== $config['year_from'] ) {
				$meta_query[] = [
					'key'     => '_ldtwp_sort_key',
					'value'   => (int) $config['year_from'] * 10000,
					'compare' => '>=',
					'type'    => 'NUMERIC',
				];
			}
			if ( null !== $config['year_to'] ) {
				$meta_query[] = [
					'key'     => '_ldtwp_sort_key',
					'value'   => ( (int) $config['year_to'] * 10000 ) + 1231,
					'compare' => '<=',
					'type'    => 'NUMERIC',
				];
			}
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		return new \WP_Query( $args );
	}

	/**
	 * Convierte un WP_Post en un arreglo normalizado listo para renderizar.
	 * Respeta estrictamente `post_password_required()`.
	 *
	 * @param \WP_Post             $post   Objeto post.
	 * @param array<string, mixed> $config Configuración normalizada.
	 * @return array<string, mixed>
	 */
	public static function map_post( \WP_Post $post, array $config ): array {
		$post_id            = $post->ID;
		$is_password_locked = post_password_required( $post );
		$is_story           = PostType::POST_TYPE === $post->post_type;
		$meta               = $is_story ? Metaboxes::get_story_meta( $post_id ) : [];

		$date_label  = Metaboxes::get_formatted_story_date( $post_id );
		$group_label = Metaboxes::get_story_group_label( $post_id );

		$signed_year = $is_story
			? ( 'BC' === ( $meta['era'] ?? 'AD' ) ? -(int) ( $meta['year'] ?? 0 ) : (int) ( $meta['year'] ?? 0 ) )
			: (int) get_the_date( 'Y', $post_id );

		// Taxonomía para filtros.
		$tax_name = $is_story ? PostType::TAXONOMY : ( '' !== $config['taxonomy'] ? $config['taxonomy'] : 'category' );
		$terms    = taxonomy_exists( $tax_name ) ? get_the_terms( $post_id, $tax_name ) : [];
		$cat_list = [];
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_list[] = [
					'slug' => $term->slug,
					'name' => $term->name,
				];
			}
		}

		// Contenido respetando contraseñas.
		if ( $is_password_locked ) {
			$excerpt = get_the_password_form( $post );
			$full    = $excerpt;
		} else {
			$raw_content = apply_filters( 'the_content', $post->post_content );
			$full        = is_string( $raw_content ) ? $raw_content : '';

			if ( 'full' === $config['content'] ) {
				$excerpt = $full;
			} elseif ( 'none' === $config['content'] ) {
				$excerpt = '';
			} else {
				$base_text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : wp_strip_all_tags( $post->post_content );
				$excerpt   = wpautop( esc_html( wp_trim_words( $base_text, (int) $config['excerpt_length'], '…' ) ) );
			}
		}

		// Multimedia.
		$media_type   = $is_password_locked ? 'none' : ( $is_story ? (string) ( $meta['media_type'] ?? 'featured' ) : 'featured' );
		$featured_url = ( ! $is_password_locked && has_post_thumbnail( $post_id ) ) ? (string) get_the_post_thumbnail_url( $post_id, 'large' ) : '';
		$gallery      = [];
		if ( ! $is_password_locked && 'gallery' === $media_type && ! empty( $meta['gallery_ids'] ) ) {
			foreach ( $meta['gallery_ids'] as $img_id ) {
				$src = wp_get_attachment_image_url( (int) $img_id, 'large' );
				if ( $src ) {
					$gallery[] = [
						'url' => $src,
						'alt' => (string) get_post_meta( (int) $img_id, '_wp_attachment_image_alt', true ),
					];
				}
			}
		}

		// Al hacer clic en un hito, abrir siempre el popup con información (salvo si está protegido con contraseña).
		$action_mode = $is_password_locked ? 'link' : 'modal';

		$custom_link = $is_story ? (string) ( $meta['custom_link'] ?? '' ) : '';
		$permalink   = '' !== $custom_link ? $custom_link : (string) get_permalink( $post_id );

		// Resolver badge configurado (INTERNO, EXTERNO, CONTEXTO, ACCIONES o personalizados).
		$badge_slug       = $is_story ? (string) ( $meta['badge_slug'] ?? '' ) : '';
		$badge_text       = $is_story ? (string) ( $meta['badge_text'] ?? '' ) : '';
		$badge_color      = '';
		$badge_text_color = '';

		$configured_badges = Options::get( 'badges', Options::get_default_badges() );
		if ( is_array( $configured_badges ) ) {
			foreach ( $configured_badges as $b ) {
				$cfg_slug  = (string) ( $b['slug'] ?? '' );
				$cfg_label = (string) ( $b['label'] ?? '' );
				if ( ( '' !== $badge_slug && $cfg_slug === $badge_slug ) || ( '' === $badge_slug && '' !== $badge_text && sanitize_title( $badge_text ) === $cfg_slug ) ) {
					$badge_slug       = $cfg_slug;
					$badge_text       = '' !== $badge_text ? $badge_text : $cfg_label;
					$badge_color      = (string) ( $b['color'] ?? '' );
					$badge_text_color = (string) ( $b['text_color'] ?? '' );
					break;
				}
			}
		}

		// Color de acento ligado prioritariamente al color del Badge elegido.
		$resolved_accent = '' !== $badge_color
			? $badge_color
			: ( $is_story ? (string) ( $meta['accent_color'] ?? '' ) : '' );

		return [
			'id'                 => $post_id,
			'title'              => get_the_title( $post_id ),
			'date_label'         => $date_label,
			'step_sublabel'      => $is_story ? (string) ( $meta['step_sublabel'] ?? '' ) : '',
			'group_label'        => $group_label,
			'signed_year'        => $signed_year,
			'iso_date'           => $is_story && 'AD' === ( $meta['era'] ?? 'AD' ) && (int) ( $meta['year'] ?? 0 ) >= 1000
				? sprintf( '%04d-%02d-%02d', (int) $meta['year'], max( 1, (int) $meta['month'] ), max( 1, (int) $meta['day'] ) )
				: get_the_date( 'Y-m-d', $post_id ),
			'excerpt'            => $excerpt,
			'full_content'       => $full,
			'password_locked'    => $is_password_locked,
			'media_type'         => $media_type,
			'featured_url'       => $featured_url,
			'gallery'            => $gallery,
			'video_url'          => $is_password_locked ? '' : (string) ( $meta['video_url'] ?? '' ),
			'video_poster'       => $is_password_locked ? '' : (string) ( $meta['video_poster'] ?? $featured_url ),
			'accent_color'       => $resolved_accent,
			'badge_slug'         => $badge_slug,
			'badge_text'         => $badge_text,
			'badge_color'        => $badge_color,
			'badge_text_color'   => $badge_text_color,
			'icon'               => $is_story ? (string) ( $meta['icon'] ?? 'dot' ) : 'dot',
			'icon_image'         => $is_story ? (string) ( $meta['icon_image'] ?? '' ) : '',
			'permalink'          => $permalink,
			'link_new_tab'       => $is_story ? (bool) ( $meta['link_new_tab'] ?? false ) : false,
			'action_mode'        => $action_mode,
			'categories'         => $cat_list,
		];
	}
}
