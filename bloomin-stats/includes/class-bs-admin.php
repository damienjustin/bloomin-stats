<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface d'administration : menu, tableau de bord, page de réglages.
 */
class BS_Admin {

	protected $dashboard_hook;
	protected $settings_hook;

	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function add_menu() {
		$this->dashboard_hook = add_menu_page(
			__( 'Bloomin Stats', 'bloomin-stats' ),
			__( 'Bloomin Stats', 'bloomin-stats' ),
			'manage_options',
			'bloomin-stats',
			array( $this, 'render_dashboard' ),
			'dashicons-chart-area',
			3
		);

		add_submenu_page(
			'bloomin-stats',
			__( 'Tableau de bord', 'bloomin-stats' ),
			__( 'Tableau de bord', 'bloomin-stats' ),
			'manage_options',
			'bloomin-stats',
			array( $this, 'render_dashboard' )
		);

		$this->settings_hook = add_submenu_page(
			'bloomin-stats',
			__( 'Réglages — Bloomin Stats', 'bloomin-stats' ),
			__( 'Réglages', 'bloomin-stats' ),
			'manage_options',
			'bloomin-stats-settings',
			array( $this, 'render_settings' )
		);
	}

	public function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, array( $this->dashboard_hook, $this->settings_hook ), true ) ) {
			return;
		}

		wp_enqueue_style( 'bloomin-stats-admin', BLOOMIN_STATS_URL . 'assets/css/admin.css', array(), BLOOMIN_STATS_VERSION );

		if ( $hook === $this->dashboard_hook ) {
			wp_enqueue_script( 'bloomin-stats-admin', BLOOMIN_STATS_URL . 'assets/js/admin.js', array(), BLOOMIN_STATS_VERSION, true );

			wp_localize_script(
				'bloomin-stats-admin',
				'bloominStatsAdmin',
				array(
					'restUrl'   => esc_url_raw( rest_url( 'bloomin-stats/v1' ) ),
					'nonce'     => wp_create_nonce( 'wp_rest' ),
					'exportUrl' => esc_url_raw(
						wp_nonce_url( admin_url( 'admin-post.php?action=bloomin_stats_export_csv' ), 'bloomin_stats_export_csv' )
					),
					'i18n'      => array(
						'pageviews'      => __( 'Pages vues', 'bloomin-stats' ),
						'visitors'       => __( 'Visiteurs uniques', 'bloomin-stats' ),
						'pagesPerVisit'  => __( 'Pages / visite', 'bloomin-stats' ),
						'bounceRate'     => __( 'Taux de rebond', 'bloomin-stats' ),
						'noData'         => __( 'Aucune donnée pour cette période.', 'bloomin-stats' ),
						'topPages'       => __( 'Pages les plus vues', 'bloomin-stats' ),
						'referrers'      => __( 'Provenance du trafic', 'bloomin-stats' ),
						'devices'        => __( 'Appareils', 'bloomin-stats' ),
						'browsers'       => __( 'Navigateurs', 'bloomin-stats' ),
						'platforms'      => __( 'Systèmes', 'bloomin-stats' ),
						'countries'      => __( 'Pays', 'bloomin-stats' ),
						'direct'         => __( 'Accès direct', 'bloomin-stats' ),
						'realtime'       => __( 'visiteur(s) actif(s) en ce moment', 'bloomin-stats' ),
						'page'           => __( 'Page', 'bloomin-stats' ),
						'visits'         => __( 'visites', 'bloomin-stats' ),
					),
				)
			);
		}
	}

	public function render_dashboard() {
		include BLOOMIN_STATS_DIR . 'includes/views/dashboard.php';
	}

	public function render_settings() {
		include BLOOMIN_STATS_DIR . 'includes/views/settings.php';
	}

	public function register_settings() {
		register_setting(
			'bloomin_stats_settings_group',
			'bloomin_stats_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => BS_Helpers::default_settings(),
			)
		);
	}

	public function sanitize_settings( $input ) {
		$defaults = BS_Helpers::default_settings();
		$output   = array();

		$all_roles              = array_keys( wp_roles()->roles );
		$output['excluded_roles'] = isset( $input['excluded_roles'] ) && is_array( $input['excluded_roles'] )
			? array_values( array_intersect( $all_roles, $input['excluded_roles'] ) )
			: array();

		$output['respect_dnt']         = ! empty( $input['respect_dnt'] );
		$output['track_query_strings'] = ! empty( $input['track_query_strings'] );
		$output['delete_on_uninstall'] = ! empty( $input['delete_on_uninstall'] );

		$retention = isset( $input['retention_days'] ) ? absint( $input['retention_days'] ) : $defaults['retention_days'];
		$output['retention_days'] = min( 1825, max( 7, $retention ) );

		add_settings_error( 'bloomin_stats_settings', 'bloomin_stats_settings_saved', __( 'Réglages enregistrés.', 'bloomin-stats' ), 'updated' );

		return $output;
	}
}
