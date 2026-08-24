<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tâche planifiée quotidienne : purge des visites plus anciennes que la période de rétention.
 */
class BS_Cron {

	public function register_hooks() {
		add_action( 'bloomin_stats_daily_prune', array( $this, 'run_prune' ) );
	}

	public function run_prune() {
		$retention_days = (int) BS_Helpers::get_setting( 'retention_days' );
		if ( $retention_days > 0 ) {
			BS_DB::prune_old_data( $retention_days );
		}
	}
}
