<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Actions exécutées à la désactivation du plugin (les données ne sont jamais supprimées ici).
 */
class BS_Deactivator {

	public static function deactivate() {
		$timestamp = wp_next_scheduled( 'bloomin_stats_daily_prune' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'bloomin_stats_daily_prune' );
		}
	}
}
