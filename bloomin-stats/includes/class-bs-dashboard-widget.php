<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Petit widget de résumé sur le tableau de bord WordPress natif (index.php).
 */
class BS_Dashboard_Widget {

	public function register_hooks() {
		add_action( 'wp_dashboard_setup', array( $this, 'add_widget' ) );
	}

	public function add_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'bloomin_stats_widget',
			__( 'Bloomin Stats — 7 derniers jours', 'bloomin-stats' ),
			array( $this, 'render_widget' )
		);
	}

	public function render_widget() {
		$start = gmdate( 'Y-m-d 00:00:00', strtotime( '-6 days', current_time( 'timestamp' ) ) );
		$end   = current_time( 'Y-m-d H:i:s' );

		$summary    = BS_DB::get_summary( $start, $end );
		$timeseries = BS_DB::get_timeseries( $start, $end );

		$max = 1;
		foreach ( $timeseries as $day ) {
			$max = max( $max, (int) $day['pageviews'] );
		}
		?>
		<div class="bs-widget">
			<div class="bs-widget-kpis">
				<div>
					<strong><?php echo esc_html( number_format_i18n( $summary['pageviews'] ) ); ?></strong>
					<span><?php esc_html_e( 'pages vues', 'bloomin-stats' ); ?></span>
				</div>
				<div>
					<strong><?php echo esc_html( number_format_i18n( $summary['visitors'] ) ); ?></strong>
					<span><?php esc_html_e( 'visiteurs', 'bloomin-stats' ); ?></span>
				</div>
			</div>
			<div class="bs-widget-sparkline">
				<?php foreach ( $timeseries as $day ) : ?>
					<?php $height = max( 4, round( ( (int) $day['pageviews'] / $max ) * 60 ) ); ?>
					<span
						class="bs-widget-bar"
						style="height:<?php echo esc_attr( $height ); ?>px;"
						title="<?php echo esc_attr( $day['day'] . ' — ' . $day['pageviews'] ); ?>"
					></span>
				<?php endforeach; ?>
				<?php if ( empty( $timeseries ) ) : ?>
					<p><?php esc_html_e( 'Pas encore de données.', 'bloomin-stats' ); ?></p>
				<?php endif; ?>
			</div>
			<p class="bs-widget-footer">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bloomin-stats' ) ); ?>">
					<?php esc_html_e( 'Voir le tableau de bord complet →', 'bloomin-stats' ); ?>
				</a>
			</p>
		</div>
		<style>
			.bs-widget-kpis { display:flex; gap:24px; margin-bottom:12px; }
			.bs-widget-kpis strong { display:block; font-size:20px; line-height:1.2; }
			.bs-widget-kpis span { color:#646970; font-size:12px; }
			.bs-widget-sparkline { display:flex; align-items:flex-end; gap:3px; height:64px; }
			.bs-widget-bar { display:inline-block; width:100%; background:#2271b1; border-radius:2px 2px 0 0; }
			.bs-widget-footer { margin-top:12px; margin-bottom:0; }
		</style>
		<?php
	}
}
