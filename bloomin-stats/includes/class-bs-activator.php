<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Actions exécutées à l'activation du plugin.
 */
class BS_Activator {

	public static function activate() {
		self::create_table();

		// Force la génération immédiate du secret de hachage du site.
		BS_Helpers::get_salt();

		if ( false === get_option( 'bloomin_stats_settings', false ) ) {
			add_option( 'bloomin_stats_settings', BS_Helpers::default_settings() );
		}

		update_option( 'bloomin_stats_db_version', BLOOMIN_STATS_DB_VERSION );

		if ( ! wp_next_scheduled( 'bloomin_stats_daily_prune' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bloomin_stats_daily_prune' );
		}
	}

	public static function create_table() {
		BS_DB::create_table();
	}
}
