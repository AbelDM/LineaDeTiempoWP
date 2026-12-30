<?php
/**
 * Desinstalación segura de LineaDeTiempoWP.
 * Limpia transients y opciones; elimina historias y términos ÚNICAMENTE si el usuario
 * activó explícitamente la opción "Eliminar datos al desinstalar".
 *
 * @package LineaDeTiempoWP
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'ldtwp_settings', [] );
$delete_all = is_array( $settings ) && ! empty( $settings['delete_data_uninstall'] );

// Siempre limpiar transients de caché.
delete_transient( 'ldtwp_github_update_info' );
delete_site_transient( 'update_plugins' );

if ( $delete_all ) {
	global $wpdb;

	// Eliminar todas las historias del CPT ldtwp_story.
	$story_ids = get_posts(
		[
			'post_type'      => 'ldtwp_story',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		]
	);

	if ( is_array( $story_ids ) ) {
		foreach ( $story_ids as $story_id ) {
			wp_delete_post( (int) $story_id, true );
		}
	}

	// Eliminar términos de la taxonomía ldtwp_timeline mediante consulta preparada.
	$term_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s",
			'ldtwp_timeline'
		)
	);

	if ( is_array( $term_ids ) ) {
		foreach ( $term_ids as $term_id ) {
			wp_delete_term( (int) $term_id, 'ldtwp_timeline' );
		}
	}

	delete_option( 'ldtwp_settings' );
}
