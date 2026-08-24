<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Export CSV des visites sur une période donnée.
 */
class BS_Export {

	public static function register_hooks() {
		add_action( 'admin_post_bloomin_stats_export_csv', array( __CLASS__, 'handle_export' ) );
	}

	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'bloomin-stats' ) );
		}

		check_admin_referer( 'bloomin_stats_export_csv' );

		$start = isset( $_GET['start'] ) ? sanitize_text_field( wp_unslash( $_GET['start'] ) ) : gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		$end   = isset( $_GET['end'] ) ? sanitize_text_field( wp_unslash( $_GET['end'] ) ) : gmdate( 'Y-m-d' );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ) {
			wp_die( esc_html__( 'Plage de dates invalide.', 'bloomin-stats' ) );
		}

		$rows = BS_DB::get_rows_for_export( $start . ' 00:00:00', $end . ' 23:59:59' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=bloomin-stats-' . $start . '-au-' . $end . '.csv' );

		$output = fopen( 'php://output', 'w' );
		// BOM UTF-8 pour une ouverture correcte dans Excel.
		fwrite( $output, "\xEF\xBB\xBF" );

		fputcsv( $output, array( 'Date', 'Page', 'Titre', 'Référent', 'Appareil', 'Navigateur', 'Système', 'Pays' ) );

		foreach ( $rows as $row ) {
			fputcsv(
				$output,
				array(
					$row['created_at'],
					$row['url'],
					$row['title'],
					$row['referrer_domain'],
					$row['device'],
					$row['browser'],
					$row['platform'],
					$row['country'],
				)
			);
		}

		fclose( $output );
		exit;
	}
}
