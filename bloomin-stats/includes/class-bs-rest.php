<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Endpoints REST réservés à l'administration, utilisés par le tableau de bord (assets/js/admin.js).
 */
class BS_Rest {

	const NAMESPACE_ = 'bloomin-stats/v1';

	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			self::NAMESPACE_,
			'/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'start' => array( 'required' => true ),
					'end'   => array( 'required' => true ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_,
			'/realtime',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_realtime' ),
				'permission_callback' => array( $this, 'permissions_check' ),
			)
		);
	}

	public function permissions_check() {
		return current_user_can( 'manage_options' );
	}

	protected function sanitize_range( WP_REST_Request $request ) {
		$start = sanitize_text_field( $request->get_param( 'start' ) );
		$end   = sanitize_text_field( $request->get_param( 'end' ) );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ) {
			return null;
		}

		return array(
			'start' => $start . ' 00:00:00',
			'end'   => $end . ' 23:59:59',
		);
	}

	public function get_stats( WP_REST_Request $request ) {
		$range = $this->sanitize_range( $request );
		if ( ! $range ) {
			return new WP_Error( 'bloomin_stats_invalid_range', __( 'Plage de dates invalide.', 'bloomin-stats' ), array( 'status' => 400 ) );
		}

		$start = $range['start'];
		$end   = $range['end'];

		return rest_ensure_response(
			array(
				'summary'    => BS_DB::get_summary( $start, $end ),
				'timeseries' => BS_DB::get_timeseries( $start, $end ),
				'top_pages'  => BS_DB::get_top_pages( $start, $end, 10 ),
				'referrers'  => BS_DB::get_top_referrers( $start, $end, 10 ),
				'devices'    => BS_DB::get_breakdown( 'device', $start, $end, 8 ),
				'browsers'   => BS_DB::get_breakdown( 'browser', $start, $end, 8 ),
				'platforms'  => BS_DB::get_breakdown( 'platform', $start, $end, 8 ),
				'countries'  => BS_DB::get_breakdown( 'country', $start, $end, 8 ),
			)
		);
	}

	public function get_realtime() {
		return rest_ensure_response(
			array(
				'visitors' => BS_DB::get_realtime_visitors( 5 ),
			)
		);
	}
}
