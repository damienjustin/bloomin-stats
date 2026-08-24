<?php
/**
 * Nettoyage à la désinstallation du plugin.
 * Ne supprime les données que si l'utilisateur l'a explicitement demandé dans les réglages.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'bloomin_stats_settings', array() );

if ( empty( $settings['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;
$table = $wpdb->prefix . 'bloomin_stats_visits';
$wpdb->query( "DROP TABLE IF EXISTS {$table}" );

delete_option( 'bloomin_stats_settings' );
delete_option( 'bloomin_stats_salt' );
delete_option( 'bloomin_stats_db_version' );

$timestamp = wp_next_scheduled( 'bloomin_stats_daily_prune' );
if ( $timestamp ) {
	wp_unschedule_event( $timestamp, 'bloomin_stats_daily_prune' );
}
