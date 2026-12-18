<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Orexfi_API {
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route( 'orexfi/v1', '/research', array(
			'methods' => 'POST',
			'callback' => array( __CLASS__, 'run_research' ),
			'permission_callback' => function() { return is_user_logged_in(); },
			'args' => array(
				'query' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field' ),
				'type' => array( 'required' => false, 'type' => 'string', 'default' => 'market', 'sanitize_callback' => 'sanitize_key' ),
			),
		) );

		register_rest_route( 'orexfi/v1', '/history', array(
			'methods' => 'GET',
			'callback' => array( __CLASS__, 'get_history' ),
			'permission_callback' => function() { return is_user_logged_in(); },
		) );
	}

	public static function run_research( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$query = trim( (string) $request->get_param( 'query' ) );
		$type = (string) $request->get_param( 'type' );

		if ( strlen( $query ) < 8 ) {
			return new WP_Error( 'orexfi_short_query', 'Please enter a more detailed research question.', array( 'status' => 400 ) );
		}
		if ( strlen( $query ) > 1500 ) {
			return new WP_Error( 'orexfi_long_query', 'Your research question must be 1,500 characters or fewer.', array( 'status' => 400 ) );
		}

		$allowed_types = array( 'market', 'competitor', 'industry', 'business_idea' );
		if ( ! in_array( $type, $allowed_types, true ) ) { $type = 'market'; }

		$limit_key = 'orexfi_limit_' . $user_id;
		$count = (int) get_transient( $limit_key );
		if ( $count >= 5 ) {
			return new WP_Error( 'orexfi_rate_limit', 'You have reached the current research limit. Please try again later.', array( 'status' => 429 ) );
		}

		$api_key = trim( (string) get_option( 'orexfi_api_key', '' ) );
		if ( '' === $api_key ) {
			return new WP_Error( 'orexfi_not_configured', 'The AI service is not configured yet. The administrator can configure it under Settings → Orexfi Research.', array( 'status' => 503 ) );
		}

		$instructions = array(
			'market' => 'Prepare a practical market research report.',
			'competitor' => 'Prepare a competitor research report.',
			'industry' => 'Prepare an industry trends research report.',
			'business_idea' => 'Evaluate this business idea and its market opportunity.',
		);
		$system = "You are Orexfi, an analytical market research assistant. " . $instructions[ $type ] . " Be balanced and specific. Separate verified facts from estimates and assumptions. Do not invent statistics, market sizes, citations, sources, or company facts. If no live source material is supplied, clearly label the report preliminary and explain that current facts need verification. Use headings, opportunities, risks, and practical next steps.";

		$payload = array(
			'model' => get_option( 'orexfi_model', 'gpt-4.1-mini' ),
			'input' => array(
				array( 'role' => 'system', 'content' => array( array( 'type' => 'input_text', 'text' => $system ) ) ),
				array( 'role' => 'user', 'content' => array( array( 'type' => 'input_text', 'text' => $query ) ) ),
			),
			'max_output_tokens' => 1800,
		);

		$response = wp_remote_post( 'https://api.openai.com/v1/responses', array(
			'timeout' => 60,
			'headers' => array( 'Authorization' => 'Bearer ' . $api_key, 'Content-Type' => 'application/json' ),
			'body' => wp_json_encode( $payload ),
		) );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'orexfi_api_connection', 'Could not connect to the AI service. Please try again later.', array( 'status' => 502 ) );
		}

		$status = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status < 200 || $status >= 300 ) {
			$message = isset( $body['error']['message'] ) ? sanitize_text_field( $body['error']['message'] ) : 'The AI provider returned an error.';
			return new WP_Error( 'orexfi_provider_error', $message, array( 'status' => 502 ) );
		}

		$result = '';
		if ( ! empty( $body['output_text'] ) ) {
			$result = (string) $body['output_text'];
		} elseif ( ! empty( $body['output'] ) && is_array( $body['output'] ) ) {
			foreach ( $body['output'] as $item ) {
				if ( empty( $item['content'] ) || ! is_array( $item['content'] ) ) { continue; }
				foreach ( $item['content'] as $content ) {
					if ( isset( $content['text'] ) && is_string( $content['text'] ) ) { $result .= $content['text'] . "\n"; }
				}
			}
		}
		$result = trim( $result );
		if ( '' === $result ) {
			return new WP_Error( 'orexfi_empty_result', 'The AI service returned an empty report. Please try again.', array( 'status' => 502 ) );
		}

		set_transient( $limit_key, $count + 1, HOUR_IN_SECONDS );

		global $wpdb;
		$wpdb->insert( Orexfi_DB::table_name(), array(
			'user_id' => $user_id,
			'research_type' => $type,
			'query_text' => $query,
			'result' => $result,
			'created_at' => current_time( 'mysql' ),
		), array( '%d', '%s', '%s', '%s', '%s' ) );

		return rest_ensure_response( array( 'success' => true, 'report' => $result, 'message' => 'Research completed.' ) );
	}

	public static function get_history() {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, research_type, query_text, result, created_at FROM ' . Orexfi_DB::table_name() . ' WHERE user_id = %d ORDER BY id DESC LIMIT 20',
				get_current_user_id()
			),
			ARRAY_A
		);
		return rest_ensure_response( array( 'items' => $rows ) );
	}
}
