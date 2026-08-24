<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe orchestratrice : enregistre tous les hooks du plugin.
 */
class Bloomin_Stats {

	/** @var BS_Admin */
	protected $admin;

	/** @var BS_Tracker */
	protected $tracker;

	/** @var BS_Rest */
	protected $rest;

	/** @var BS_Dashboard_Widget */
	protected $dashboard_widget;

	/** @var BS_Cron */
	protected $cron;

	public function __construct() {
		$this->admin            = new BS_Admin();
		$this->tracker           = new BS_Tracker();
		$this->rest              = new BS_Rest();
		$this->dashboard_widget  = new BS_Dashboard_Widget();
		$this->cron              = new BS_Cron();
	}

	public function run() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ) );

		$this->tracker->register_hooks();
		$this->rest->register_hooks();
		$this->cron->register_hooks();

		if ( is_admin() ) {
			$this->admin->register_hooks();
			$this->dashboard_widget->register_hooks();
			BS_Export::register_hooks();
		}

		add_filter( 'plugin_action_links_' . BLOOMIN_STATS_BASENAME, array( $this, 'add_action_links' ) );
		add_action( 'wp_add_privacy_policy_content', array( $this, 'add_privacy_policy_content' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'bloomin-stats', false, dirname( BLOOMIN_STATS_BASENAME ) . '/languages' );
	}

	/**
	 * Met à jour le schéma de la base de données si nécessaire (après une mise à jour du plugin).
	 */
	public function maybe_upgrade() {
		$installed = get_option( 'bloomin_stats_db_version' );
		if ( $installed !== BLOOMIN_STATS_DB_VERSION ) {
			BS_Activator::create_table();
			update_option( 'bloomin_stats_db_version', BLOOMIN_STATS_DB_VERSION );
		}
	}

	public function add_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=bloomin-stats-settings' ) ) . '">' . esc_html__( 'Réglages', 'bloomin-stats' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Ajoute un texte suggéré à la page « Politique de confidentialité » de WordPress.
	 */
	public function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content = '<p class="privacy-policy-tutorial">' . esc_html__( 'Le plugin Bloomin Stats suggère le texte suivant pour votre politique de confidentialité.', 'bloomin-stats' ) . '</p>'
			. '<p>' . esc_html__( 'Ce site utilise Bloomin Stats, un outil de mesure d’audience auto-hébergé et respectueux de la vie privée. Aucun cookie n’est déposé, aucune adresse IP n’est conservée : lors de chaque visite, l’adresse IP est utilisée uniquement de façon temporaire, combinée à un identifiant secret propre au site, pour produire une empreinte anonyme à usage unique qui expire chaque jour. Il est donc impossible de relier une visite à une personne identifiable ou de suivre un visiteur d’un jour à l’autre.', 'bloomin-stats' ) . '</p>';

		wp_add_privacy_policy_content( 'Bloomin Stats', wp_kses_post( wpautop( $content, false ) ) );
	}
}
