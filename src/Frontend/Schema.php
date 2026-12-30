<?php
/**
 * Generador automático de datos estructurados Schema.org JSON-LD (ItemList / Event).
 *
 * @package LineaDeTiempoWP\Frontend
 */

declare(strict_types=1);

namespace LineaDeTiempoWP\Frontend;

use LineaDeTiempoWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Construye e imprime el bloque JSON-LD SEO para las líneas de tiempo.
 */
final class Schema {

	/**
	 * Genera la etiqueta `<script type="application/ld+json">` segura.
	 *
	 * @param array<int, array<string, mixed>> $items  Historias renderizadas.
	 * @param array<string, mixed>             $config Configuración de la línea de tiempo.
	 * @return string
	 */
	public static function render( array $items, array $config ): string {
		if ( empty( $config['enable_schema'] ) || empty( $items ) ) {
			return '';
		}

		$schema_type = (string) Options::get( 'schema_type', 'ItemList' );
		$elements    = [];
		$position    = 1;

		foreach ( $items as $item ) {
			if ( ! empty( $item['password_locked'] ) ) {
				continue;
			}

			$description = wp_strip_all_tags( (string) ( $item['excerpt'] ?: $item['full_content'] ) );
			$event_node  = [
				'@type'       => 'Event',
				'name'        => (string) $item['title'],
				'description' => wp_trim_words( $description, 35, '…' ),
				'startDate'   => (string) $item['iso_date'],
				'url'         => (string) $item['permalink'],
			];

			if ( ! empty( $item['featured_url'] ) ) {
				$event_node['image'] = (string) $item['featured_url'];
			}

			if ( 'Event' === $schema_type ) {
				$elements[] = $event_node;
			} else {
				$elements[] = [
					'@type'    => 'ListItem',
					'position' => $position,
					'item'     => $event_node,
				];
			}
			++$position;
		}

		if ( empty( $elements ) ) {
			return '';
		}

		if ( 'Event' === $schema_type ) {
			$payload = [
				'@context' => 'https://schema.org',
				'@graph'   => $elements,
			];
		} else {
			$payload = [
				'@context'        => 'https://schema.org',
				'@type'           => 'ItemList',
				'name'            => get_the_title() ?: get_bloginfo( 'name' ),
				'numberOfItems'   => count( $elements ),
				'itemListElement' => $elements,
			];
		}

		$json = wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $json ) ) {
			return '';
		}

		return '<script type="application/ld+json">' . $json . '</script>';
	}
}
