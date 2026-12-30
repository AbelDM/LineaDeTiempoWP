<?php
/**
 * Gestión centralizada de opciones y sanitización estricta.
 *
 * @package LineaDeTiempoWP\Core
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Administra los ajustes globales del plugin con validación por lista blanca.
 */
final class Options {

	/**
	 * Clave de opción en wp_options.
	 */
	public const OPTION_KEY = 'ldtwp_settings';

	/**
	 * Layouts permitidos.
	 *
	 * @return array<string, string>
	 */
	public static function get_allowed_layouts(): array {
		return [
			'vertical-both'    => __( 'Vertical a dos lados (Alternado)', 'linea-de-tiempo-wp' ),
			'vertical-left'    => __( 'Vertical a un lado (Izquierda)', 'linea-de-tiempo-wp' ),
			'vertical-right'   => __( 'Vertical a un lado (Derecha)', 'linea-de-tiempo-wp' ),
			'vertical-compact' => __( 'Vertical compacto (Masonry)', 'linea-de-tiempo-wp' ),
			'horizontal'       => __( 'Horizontal (Carrusel táctil)', 'linea-de-tiempo-wp' ),
			'roadmap'          => __( 'Paso a paso / Roadmap', 'linea-de-tiempo-wp' ),
			'tabs'             => __( 'Tarjetas cronológicas con pestañas', 'linea-de-tiempo-wp' ),
		];
	}

	/**
	 * Skins permitidos.
	 *
	 * @return array<string, string>
	 */
	public static function get_allowed_skins(): array {
		return [
			'modern'     => __( 'Moderno', 'linea-de-tiempo-wp' ),
			'minimal'    => __( 'Minimalista', 'linea-de-tiempo-wp' ),
			'classic'    => __( 'Clásico', 'linea-de-tiempo-wp' ),
			'flat'       => __( 'Flat', 'linea-de-tiempo-wp' ),
			'elegant'    => __( 'Elegante', 'linea-de-tiempo-wp' ),
			'glass'      => __( 'Glass / Dark Mode', 'linea-de-tiempo-wp' ),
		];
	}

	/**
	 * Animaciones permitidas.
	 *
	 * @return array<string, string>
	 */
	public static function get_allowed_animations(): array {
		return [
			'fade-up' => __( 'Desvanecer hacia arriba', 'linea-de-tiempo-wp' ),
			'fade'    => __( 'Desvanecer suave', 'linea-de-tiempo-wp' ),
			'slide'   => __( 'Deslizar lateral', 'linea-de-tiempo-wp' ),
			'zoom'    => __( 'Zoom progresivo', 'linea-de-tiempo-wp' ),
			'none'    => __( 'Sin animaciones', 'linea-de-tiempo-wp' ),
		];
	}

	/**
	 * Badges (etiquetas destacadas) por defecto configurables.
	 *
	 * @return array<int, array{slug: string, label: string, color: string, text_color: string, description: string}>
	 */
	public static function get_default_badges(): array {
		return [
			[
				'slug'        => 'interno',
				'label'       => 'INTERNO',
				'color'       => '#D4AF37',
				'text_color'  => '#1e293b',
				'description' => 'Hitos, decisiones y avances originados dentro de la organización.',
			],
			[
				'slug'        => 'externo',
				'label'       => 'EXTERNO',
				'color'       => '#38BDF8',
				'text_color'  => '#0f172a',
				'description' => 'Eventos, alianzas y factores del entorno externo que impactan el proceso.',
			],
			[
				'slug'        => 'contexto',
				'label'       => 'CONTEXTO',
				'color'       => '#F472B6',
				'text_color'  => '#0f172a',
				'description' => 'Antecedentes históricos y marco general que ayudan a comprender la evolución.',
			],
			[
				'slug'        => 'acciones',
				'label'       => 'ACCIONES',
				'color'       => '#84CC16',
				'text_color'  => '#0f172a',
				'description' => 'Iniciativas concretas, lanzamientos y medidas ejecutadas en cada etapa.',
			],
		];
	}

	/**
	 * Valores por defecto de la configuración.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return [
			// General y Fuentes de datos.
			'default_source'       => 'ldtwp_story',
			'default_layout'       => 'vertical-both',
			'default_skin'         => 'modern',
			'default_order'        => 'DESC',
			'default_orderby'      => 'date_meta',
			'default_per_page'     => 10,
			'horizontal_visible'   => 3,
			'pagination_type'      => 'load_more',
			'date_format'          => 'd M Y',
			'content_mode'         => 'excerpt',
			'excerpt_length'       => 28,
			'read_more_text'       => 'Leer hito',
			'open_in_modal'        => true,

			// Diseño, Skins, Colores y Modo Oscuro.
			'primary_color'        => '#4f46e5',
			'secondary_color'      => '#06b6d4',
			'line_color'           => '#cbd5e1',
			'line_progress_color'  => '#4f46e5',
			'card_bg'              => '#ffffff',
			'card_text'            => '#0f172a',
			'card_muted'           => '#475569',
			'card_radius'          => 16,
			'dark_mode'            => 'light',
			'show_dark_toggle'     => true,

			// Botón Leer Hito.
			'btn_bg'               => '#4f46e5',
			'btn_text'             => '#ffffff',
			'btn_hover_bg'         => '#3730a3',
			'btn_hover_text'       => '#ffffff',
			'btn_font_size'        => 14,
			'btn_font_weight'      => 700,

			// Flechas de navegación (Previo / Siguiente).
			'nav_arrow_bg'         => '#4f46e5',
			'nav_arrow_icon'       => '#ffffff',
			'nav_arrow_hover_bg'   => '#3730a3',
			'nav_arrow_hover_icon' => '#ffffff',

			// Badges configurables (4 por defecto + personalizables).
			'show_badges_bar'      => true,
			'badges'               => self::get_default_badges(),

			// Tipografía y Espaciado.
			'font_family'          => 'inter',
			'title_size'           => 20,
			'body_size'            => 15,
			'date_size'            => 13,
			'item_spacing'         => 32,
			'container_max_width'  => 1440,

			// Funcionalidades superiores y Avanzado.
			'scroll_progress'      => true,
			'year_navigator'       => true,
			'live_search'          => true,
			'category_filters'     => false,
			'year_range_filter'    => false,
			'animation'            => 'fade-up',
			'enable_schema'        => true,
			'schema_type'          => 'ItemList',
			'custom_css'           => '',

			// Actualizaciones y Limpieza.
			'github_repo'          => LDTWP_GITHUB_REPO,
			'delete_data_uninstall'=> false,
		];
	}

	/**
	 * Obtiene todas las opciones mezcladas con los valores por defecto.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION_KEY, [] );
		if ( ! is_array( $saved ) ) {
			$saved = [];
		}

		return array_merge( self::get_defaults(), $saved );
	}

	/**
	 * Obtiene una opción específica.
	 *
	 * @param string $key     Clave de la opción.
	 * @param mixed  $default Valor por defecto alternativo.
	 * @return mixed
	 */
	public static function get( string $key, mixed $default = null ): mixed {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Sanitiza y guarda un arreglo de opciones.
	 *
	 * @param array<string, mixed> $input Datos sin sanitizar.
	 * @return array<string, mixed> Datos sanitizados y guardados.
	 */
	public static function save( array $input ): array {
		$sanitized = self::sanitize( $input );
		update_option( self::OPTION_KEY, $sanitized, false );
		return $sanitized;
	}

	/**
	 * Restablece las opciones a los valores por defecto.
	 *
	 * @return array<string, mixed>
	 */
	public static function reset(): array {
		$defaults = self::get_defaults();
		update_option( self::OPTION_KEY, $defaults, false );
		return $defaults;
	}

	/**
	 * Calcula automáticamente el color de texto de mayor contraste (WCAG) para un color de fondo HEX/RGB.
	 *
	 * @param string $bg_color Color de fondo.
	 * @return array{text: string, muted: string, chip_bg: string, border: string, is_light: bool}
	 */
	public static function get_adaptive_palette( string $bg_color ): array {
		$r = 79;
		$g = 70;
		$b = 229;

		$bg_color = trim( $bg_color );
		if ( preg_match( '/^#([a-f0-9]{6})$/i', $bg_color, $m ) ) {
			$r = hexdec( substr( $m[1], 0, 2 ) );
			$g = hexdec( substr( $m[1], 2, 2 ) );
			$b = hexdec( substr( $m[1], 4, 2 ) );
		} elseif ( preg_match( '/^#([a-f0-9]{3})$/i', $bg_color, $m ) ) {
			$r = hexdec( str_repeat( $m[1][0], 2 ) );
			$g = hexdec( str_repeat( $m[1][1], 2 ) );
			$b = hexdec( str_repeat( $m[1][2], 2 ) );
		} elseif ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/i', $bg_color, $m ) ) {
			$r = min( 255, (int) $m[1] );
			$g = min( 255, (int) $m[2] );
			$b = min( 255, (int) $m[3] );
		}

		// Luminancia relativa sRGB (WCAG 2.1).
		$to_linear = static function ( int $c ): float {
			$s = $c / 255;
			return $s <= 0.03928 ? $s / 12.92 : pow( ( $s + 0.055 ) / 1.055, 2.4 );
		};
		$luminance = ( 0.2126 * $to_linear( $r ) ) + ( 0.7152 * $to_linear( $g ) ) + ( 0.0722 * $to_linear( $b ) );
		$is_light  = $luminance > 0.32;

		if ( $is_light ) {
			return [
				'text'     => '#0f172a',
				'muted'    => 'rgba(15, 23, 42, 0.80)',
				'chip_bg'  => 'rgba(15, 23, 42, 0.12)',
				'border'   => 'rgba(15, 23, 42, 0.18)',
				'is_light' => true,
			];
		}

		return [
			'text'     => '#ffffff',
			'muted'    => 'rgba(255, 255, 255, 0.88)',
			'chip_bg'  => 'rgba(255, 255, 255, 0.18)',
			'border'   => 'rgba(255, 255, 255, 0.24)',
			'is_light' => false,
		];
	}

	/**
	 * Sanitiza un color HEX o RGBA seguro.
	 *
	 * @param mixed  $value    Valor recibido.
	 * @param string $fallback Valor de respaldo.
	 * @return string
	 */
	public static function sanitize_color( mixed $value, string $fallback ): string {
		if ( ! is_string( $value ) ) {
			return $fallback;
		}
		$value = trim( $value );
		$hex   = sanitize_hex_color( $value );
		if ( is_string( $hex ) && '' !== $hex ) {
			return $hex;
		}

		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|1|0?\.\d+))?\s*\)$/i', $value, $m ) ) {
			$r = min( 255, (int) $m[1] );
			$g = min( 255, (int) $m[2] );
			$b = min( 255, (int) $m[3] );
			if ( isset( $m[4] ) && '' !== $m[4] ) {
				$a = max( 0.0, min( 1.0, (float) $m[4] ) );
				return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, rtrim( rtrim( sprintf( '%.2f', $a ), '0' ), '.' ) );
			}
			return sprintf( 'rgb(%d, %d, %d)', $r, $g, $b );
		}

		return $fallback;
	}

	/**
	 * Sanitiza todos los campos de configuración contra listas blancas estrictas.
	 *
	 * @param array<string, mixed> $input Entrada sin sanitizar.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input ): array {
		$defaults = self::get_defaults();
		$clean    = [];

		$post_types        = get_post_types( [ 'public' => true ], 'names' );
		$post_types['ldtwp_story'] = 'ldtwp_story';
		$source            = sanitize_key( (string) ( $input['default_source'] ?? $defaults['default_source'] ) );
		$clean['default_source'] = in_array( $source, $post_types, true ) ? $source : 'ldtwp_story';

		$layout = sanitize_key( (string) ( $input['default_layout'] ?? $defaults['default_layout'] ) );
		$clean['default_layout'] = array_key_exists( $layout, self::get_allowed_layouts() ) ? $layout : $defaults['default_layout'];

		$skin = sanitize_key( (string) ( $input['default_skin'] ?? $defaults['default_skin'] ) );
		$clean['default_skin'] = array_key_exists( $skin, self::get_allowed_skins() ) ? $skin : $defaults['default_skin'];

		$order = strtoupper( sanitize_key( (string) ( $input['default_order'] ?? $defaults['default_order'] ) ) );
		$clean['default_order'] = in_array( $order, [ 'ASC', 'DESC' ], true ) ? $order : 'DESC';

		$orderby = sanitize_key( (string) ( $input['default_orderby'] ?? $defaults['default_orderby'] ) );
		$clean['default_orderby'] = in_array( $orderby, [ 'date_meta', 'manual', 'post_date', 'title' ], true ) ? $orderby : 'date_meta';

		$clean['default_per_page']   = max( 1, min( 200, absint( $input['default_per_page'] ?? $defaults['default_per_page'] ) ) );
		$clean['horizontal_visible'] = max( 1, min( 6, absint( $input['horizontal_visible'] ?? $defaults['horizontal_visible'] ) ) );

		$pagination = sanitize_key( (string) ( $input['pagination_type'] ?? $defaults['pagination_type'] ) );
		$clean['pagination_type'] = in_array( $pagination, [ 'load_more', 'classic', 'none' ], true ) ? $pagination : 'load_more';

		$clean['date_format']    = sanitize_text_field( (string) ( $input['date_format'] ?? $defaults['date_format'] ) );
		$content_mode            = sanitize_key( (string) ( $input['content_mode'] ?? $defaults['content_mode'] ) );
		$clean['content_mode']   = in_array( $content_mode, [ 'excerpt', 'full', 'none' ], true ) ? $content_mode : 'excerpt';
		$clean['excerpt_length'] = max( 5, min( 200, absint( $input['excerpt_length'] ?? $defaults['excerpt_length'] ) ) );
		$clean['read_more_text'] = sanitize_text_field( (string) ( $input['read_more_text'] ?? $defaults['read_more_text'] ) );
		$clean['open_in_modal']  = ! empty( $input['open_in_modal'] );

		// Colores y diseño.
		$clean['primary_color']       = self::sanitize_color( $input['primary_color'] ?? $defaults['primary_color'], $defaults['primary_color'] );
		$clean['secondary_color']     = self::sanitize_color( $input['secondary_color'] ?? $defaults['secondary_color'], $defaults['secondary_color'] );
		$clean['line_color']          = self::sanitize_color( $input['line_color'] ?? $defaults['line_color'], $defaults['line_color'] );
		$clean['line_progress_color'] = self::sanitize_color( $input['line_progress_color'] ?? $defaults['line_progress_color'], $defaults['line_progress_color'] );
		$clean['card_bg']             = self::sanitize_color( $input['card_bg'] ?? $defaults['card_bg'], $defaults['card_bg'] );
		$clean['card_text']           = self::sanitize_color( $input['card_text'] ?? $defaults['card_text'], $defaults['card_text'] );
		$clean['card_muted']          = self::sanitize_color( $input['card_muted'] ?? $defaults['card_muted'], $defaults['card_muted'] );
		$clean['card_radius']         = max( 0, min( 40, absint( $input['card_radius'] ?? $defaults['card_radius'] ) ) );

		$dark_mode = sanitize_key( (string) ( $input['dark_mode'] ?? $defaults['dark_mode'] ) );
		$clean['dark_mode']        = in_array( $dark_mode, [ 'auto', 'light', 'dark' ], true ) ? $dark_mode : 'light';
		$clean['show_dark_toggle'] = ! empty( $input['show_dark_toggle'] );

		// Botón Leer Hito.
		$clean['btn_bg']         = self::sanitize_color( $input['btn_bg'] ?? $defaults['btn_bg'], $defaults['btn_bg'] );
		$clean['btn_text']       = self::sanitize_color( $input['btn_text'] ?? $defaults['btn_text'], $defaults['btn_text'] );
		$clean['btn_hover_bg']   = self::sanitize_color( $input['btn_hover_bg'] ?? $defaults['btn_hover_bg'], $defaults['btn_hover_bg'] );
		$clean['btn_hover_text'] = self::sanitize_color( $input['btn_hover_text'] ?? $defaults['btn_hover_text'], $defaults['btn_hover_text'] );
		$clean['btn_font_size']  = max( 11, min( 24, absint( $input['btn_font_size'] ?? $defaults['btn_font_size'] ) ) );
		$btn_weight              = absint( $input['btn_font_weight'] ?? $defaults['btn_font_weight'] );
		$clean['btn_font_weight'] = in_array( $btn_weight, [ 400, 500, 600, 700, 800, 900 ], true ) ? $btn_weight : 700;

		// Flechas de navegación (Previo / Siguiente).
		$clean['nav_arrow_bg']         = self::sanitize_color( $input['nav_arrow_bg'] ?? $defaults['nav_arrow_bg'], $defaults['nav_arrow_bg'] );
		$clean['nav_arrow_icon']       = self::sanitize_color( $input['nav_arrow_icon'] ?? $defaults['nav_arrow_icon'], $defaults['nav_arrow_icon'] );
		$clean['nav_arrow_hover_bg']   = self::sanitize_color( $input['nav_arrow_hover_bg'] ?? $defaults['nav_arrow_hover_bg'], $defaults['nav_arrow_hover_bg'] );
		$clean['nav_arrow_hover_icon'] = self::sanitize_color( $input['nav_arrow_hover_icon'] ?? $defaults['nav_arrow_hover_icon'], $defaults['nav_arrow_hover_icon'] );

		// Badges configurables.
		$clean['show_badges_bar'] = array_key_exists( 'show_badges_bar', $input ) ? ! empty( $input['show_badges_bar'] ) : true;
		$clean_badges             = [];
		if ( isset( $input['badges'] ) && is_array( $input['badges'] ) ) {
			foreach ( $input['badges'] as $badge ) {
				if ( ! is_array( $badge ) ) {
					continue;
				}
				$label = trim( sanitize_text_field( (string) ( $badge['label'] ?? '' ) ) );
				if ( '' === $label ) {
					continue;
				}
				$slug        = sanitize_title( (string) ( $badge['slug'] ?? $label ) );
				$color       = self::sanitize_color( $badge['color'] ?? '#4f46e5', '#4f46e5' );
				$text_color  = self::sanitize_color( $badge['text_color'] ?? '#ffffff', '#ffffff' );
				$description = sanitize_textarea_field( (string) ( $badge['description'] ?? '' ) );
				if ( '' === $slug ) {
					continue;
				}
				$clean_badges[] = [
					'slug'        => $slug,
					'label'       => $label,
					'color'       => $color,
					'text_color'  => $text_color,
					'description' => $description,
				];
			}
		}
		$clean['badges'] = ! empty( $clean_badges ) ? $clean_badges : self::get_default_badges();

		// Tipografía y espaciado.
		$font = sanitize_key( (string) ( $input['font_family'] ?? $defaults['font_family'] ) );
		$clean['font_family']         = in_array( $font, [ 'system', 'inter', 'poppins', 'plus-jakarta', 'serif', 'mono', 'inherit' ], true ) ? $font : 'inter';
		$clean['title_size']          = max( 14, min( 40, absint( $input['title_size'] ?? $defaults['title_size'] ) ) );
		$clean['body_size']           = max( 12, min( 24, absint( $input['body_size'] ?? $defaults['body_size'] ) ) );
		$clean['date_size']           = max( 10, min( 20, absint( $input['date_size'] ?? $defaults['date_size'] ) ) );
		$clean['item_spacing']        = max( 12, min( 96, absint( $input['item_spacing'] ?? $defaults['item_spacing'] ) ) );
		$clean['container_max_width'] = max( 600, min( 2400, absint( $input['container_max_width'] ?? $defaults['container_max_width'] ) ) );

		// Funciones avanzadas y SEO.
		$clean['scroll_progress']   = ! empty( $input['scroll_progress'] );
		$clean['year_navigator']    = ! empty( $input['year_navigator'] );
		$clean['live_search']       = ! empty( $input['live_search'] );
		$clean['category_filters']  = ! empty( $input['category_filters'] );
		$clean['year_range_filter'] = ! empty( $input['year_range_filter'] );

		$animation = sanitize_key( (string) ( $input['animation'] ?? $defaults['animation'] ) );
		$clean['animation'] = array_key_exists( $animation, self::get_allowed_animations() ) ? $animation : 'fade-up';

		$clean['enable_schema'] = ! empty( $input['enable_schema'] );
		$schema_type            = sanitize_text_field( (string) ( $input['schema_type'] ?? $defaults['schema_type'] ) );
		$clean['schema_type']   = in_array( $schema_type, [ 'ItemList', 'Event' ], true ) ? $schema_type : 'ItemList';

		$raw_css             = isset( $input['custom_css'] ) ? (string) $input['custom_css'] : '';
		$clean['custom_css'] = wp_strip_all_tags( $raw_css );

		// GitHub Repo y desinstalación.
		$repo = trim( sanitize_text_field( (string) ( $input['github_repo'] ?? $defaults['github_repo'] ) ) );
		$clean['github_repo']           = preg_match( '/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repo ) ? $repo : LDTWP_GITHUB_REPO;
		$clean['delete_data_uninstall'] = ! empty( $input['delete_data_uninstall'] );

		return $clean;
	}
}
