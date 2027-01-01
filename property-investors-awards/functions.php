<?php
/**
 * Property Investors Awards — Theme Bootstrap & REST Backend
 *
 * @package Property_Investors_Awards
 */

defined( 'ABSPATH' ) || exit;

define( 'PIA_THEME_VERSION', '1.0.0' );

/**
 * Authoritative server-side ticket prices (exc. 20% UK VAT).
 * Client totals are never trusted during reservation submission.
 */
function pia_get_ticket_catalog(): array {
	return array(
		'standard' => array(
			'title'  => 'Standard Admission',
			'price'  => 349.00,
			'guests' => 1,
		),
		'vip'      => array(
			'title'  => 'VIP Admission',
			'price'  => 449.00,
			'guests' => 1,
		),
		'table'    => array(
			'title'  => 'Premium Table',
			'price'  => 3990.00,
			'guests' => 10,
		),
	);
}

/**
 * Theme setup.
 */
function pia_theme_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support( 'custom-logo' );
	register_nav_menus(
		array(
			'primary' => __( 'Primary Navigation', 'property-investors-awards' ),
		)
	);
}
add_action( 'after_setup_theme', 'pia_theme_setup' );

/**
 * Register WordPress Customizer settings so event editors can update ceremony
 * dates, venue, deadlines, and contact info without touching code.
 */
function pia_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'pia_event_details',
		array(
			'title'    => __( 'PIA Event Details', 'property-investors-awards' ),
			'priority' => 30,
		)
	);

	$fields = array(
		'pia_edition_label'       => array( 'Edition Label', 'Fourteenth Annual Ceremony' ),
		'pia_event_date'          => array( 'Event Date (Full)', 'Saturday 13 November 2027' ),
		'pia_event_date_short'    => array( 'Event Date (Short)', '13 November 2027' ),
		'pia_event_date_compact'  => array( 'Event Date (Compact)', '13 Nov 2027' ),
		'pia_venue'               => array( 'Venue Name', 'London Hilton on Park Lane' ),
		'pia_venue_short'         => array( 'Venue (Short)', 'Park Lane, London' ),
		'pia_location'            => array( 'Location', 'Mayfair, London' ),
		'pia_address'             => array( 'Full Address', '22 Park Lane, Mayfair, London W1K 1BE' ),
		'pia_dress_code'          => array( 'Dress Code', 'Black Tie' ),
		'pia_reception_time'      => array( 'Evening Format', '18:00 Champagne Reception · 19:15 Gala Dinner' ),
		'pia_nomination_deadline' => array( 'Nomination Deadline', '17 September 2027' ),
		'pia_email'               => array( 'Enquiries Email', 'enquiries@propertyinvestorsawards.co.uk' ),
		'pia_phone'               => array( 'Enquiries Phone', '+44 (0)20 7946 0821' ),
	);

	foreach ( $fields as $id => $meta ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $meta[1],
				'sanitize_callback' => 'pia_email' === $id ? 'sanitize_email' : 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'   => __( $meta[0], 'property-investors-awards' ),
				'section' => 'pia_event_details',
				'type'    => 'pia_email' === $id ? 'email' : 'text',
			)
		);
	}
}
add_action( 'customize_register', 'pia_customize_register' );

/**
 * Stripe payment gateway settings for ticket checkout.
 * Secrets may also be defined in wp-config.php (or environment variables):
 * PIA_STRIPE_PUBLISHABLE_KEY, PIA_STRIPE_SECRET_KEY, PIA_STRIPE_WEBHOOK_SECRET.
 */
function pia_payments_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'pia_payments',
		array(
			'title'       => __( 'PIA Payments (Stripe)', 'property-investors-awards' ),
			'description' => __( 'Configure Stripe card checkout for gala ticket reservations. When no keys are saved, checkout runs in Demo mode and never captures real funds. Constants in wp-config.php override these fields.', 'property-investors-awards' ),
			'priority'    => 31,
		)
	);

	$fields = array(
		'pia_stripe_publishable_key' => array(
			'label'       => __( 'Stripe Publishable Key (pk_test_… / pk_live_…)', 'property-investors-awards' ),
			'description' => __( 'Safe for the browser. Used to mount Stripe card fields.', 'property-investors-awards' ),
		),
		'pia_stripe_secret_key'      => array(
			'label'       => __( 'Stripe Secret Key (sk_test_… / sk_live_…)', 'property-investors-awards' ),
			'description' => __( 'Server-side only — never exposed to visitors.', 'property-investors-awards' ),
		),
		'pia_stripe_webhook_secret'  => array(
			'label'       => __( 'Stripe Webhook Signing Secret (whsec_…)', 'property-investors-awards' ),
			'description' => sprintf(
				/* translators: %s: webhook endpoint URL */
				__( 'Add an endpoint in Stripe for %s listening to payment_intent.succeeded and payment_intent.payment_failed.', 'property-investors-awards' ),
				esc_url_raw( rest_url( 'pia/v1/stripe/webhook' ) )
			),
		),
	);

	foreach ( $fields as $id => $meta ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'       => $meta['label'],
				'description' => $meta['description'],
				'section'     => 'pia_payments',
				'type'        => 'pia_stripe_publishable_key' === $id ? 'text' : 'password',
			)
		);
	}
}
add_action( 'customize_register', 'pia_payments_customize_register' );

/**
 * Returns live event config array populated from the WordPress Customizer.
 */
function pia_get_event_config(): array {
	return array(
		'editionLabel'       => get_theme_mod( 'pia_edition_label', 'Fourteenth Annual Ceremony' ),
		'eventDate'          => get_theme_mod( 'pia_event_date', 'Saturday 13 November 2027' ),
		'eventDateShort'     => get_theme_mod( 'pia_event_date_short', '13 November 2027' ),
		'eventDateCompact'   => get_theme_mod( 'pia_event_date_compact', '13 Nov 2027' ),
		'venue'              => get_theme_mod( 'pia_venue', 'London Hilton on Park Lane' ),
		'venueShort'         => get_theme_mod( 'pia_venue_short', 'Park Lane, London' ),
		'location'           => get_theme_mod( 'pia_location', 'Mayfair, London' ),
		'address'            => get_theme_mod( 'pia_address', '22 Park Lane, Mayfair, London W1K 1BE' ),
		'dressCode'          => get_theme_mod( 'pia_dress_code', 'Black Tie' ),
		'receptionTime'      => get_theme_mod( 'pia_reception_time', '18:00 Champagne Reception · 19:15 Gala Dinner' ),
		'nominationDeadline' => get_theme_mod( 'pia_nomination_deadline', '17 September 2027' ),
		'email'              => get_theme_mod( 'pia_email', 'enquiries@propertyinvestorsawards.co.uk' ),
		'phone'              => get_theme_mod( 'pia_phone', '+44 (0)20 7946 0821' ),
	);
}

/**
 * Register Custom Post Types for Nominations and Ticket Reservations in WP Admin.
 */
function pia_register_post_types(): void {
	register_post_type(
		'pia_nomination',
		array(
			'labels'          => array(
				'name'          => __( 'Nominations', 'property-investors-awards' ),
				'singular_name' => __( 'Nomination', 'property-investors-awards' ),
				'menu_name'     => __( 'Nominations', 'property-investors-awards' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'menu_icon'       => 'dashicons-awards',
			'supports'        => array( 'title', 'editor', 'custom-fields' ),
			'capability_type' => 'post',
		)
	);

	register_post_type(
		'pia_ticket_order',
		array(
			'labels'          => array(
				'name'          => __( 'Ticket Orders', 'property-investors-awards' ),
				'singular_name' => __( 'Ticket Order', 'property-investors-awards' ),
				'menu_name'     => __( 'Ticket Orders', 'property-investors-awards' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'menu_icon'       => 'dashicons-tickets-alt',
			'supports'        => array( 'title', 'custom-fields' ),
			'capability_type' => 'post',
		)
	);
}
add_action( 'init', 'pia_register_post_types' );

/**
 * Custom admin list columns for Nominations.
 */
add_filter(
	'manage_pia_nomination_posts_columns',
	static function ( array $columns ): array {
		return array(
			'cb'        => $columns['cb'],
			'title'     => __( 'Applicant', 'property-investors-awards' ),
			'pia_ref'   => __( 'Reference', 'property-investors-awards' ),
			'pia_cat'   => __( 'Category', 'property-investors-awards' ),
			'pia_co'    => __( 'Company', 'property-investors-awards' ),
			'pia_email' => __( 'Email', 'property-investors-awards' ),
			'date'      => $columns['date'],
		);
	}
);

add_action(
	'manage_pia_nomination_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		$map = array(
			'pia_ref'   => '_pia_reference',
			'pia_cat'   => '_pia_category',
			'pia_co'    => '_pia_company',
			'pia_email' => '_pia_email',
		);
		if ( isset( $map[ $column ] ) ) {
			echo esc_html( (string) get_post_meta( $post_id, $map[ $column ], true ) );
		}
	},
	10,
	2
);

/**
 * Custom admin list columns for Ticket Orders.
 */
add_filter(
	'manage_pia_ticket_order_posts_columns',
	static function ( array $columns ): array {
		return array(
			'cb'          => $columns['cb'],
			'title'       => __( 'Order Reference', 'property-investors-awards' ),
			'pia_buyer'   => __( 'Buyer', 'property-investors-awards' ),
			'pia_co'      => __( 'Company', 'property-investors-awards' ),
			'pia_guests'  => __( 'Guests', 'property-investors-awards' ),
			'pia_total'   => __( 'Total (inc. VAT)', 'property-investors-awards' ),
			'pia_payment' => __( 'Payment', 'property-investors-awards' ),
			'date'        => $columns['date'],
		);
	}
);

add_action(
	'manage_pia_ticket_order_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		if ( 'pia_buyer' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, '_pia_buyer_name', true ) );
		} elseif ( 'pia_co' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, '_pia_company', true ) );
		} elseif ( 'pia_guests' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, '_pia_total_guests', true ) );
		} elseif ( 'pia_total' === $column ) {
			$total = (float) get_post_meta( $post_id, '_pia_grand_total', true );
			echo esc_html( '£' . number_format( $total, 2 ) );
		} elseif ( 'pia_payment' === $column ) {
			$status    = (string) get_post_meta( $post_id, '_pia_payment_status', true );
			$mode      = (string) get_post_meta( $post_id, '_pia_payment_mode', true );
			$badges    = array(
				'paid'              => array( 'Paid', '#0a6b2e', '#e4f6ea' ),
				'demo_paid'         => array( 'Demo Paid', '#7a5b00', '#fbf0c8' ),
				'invoice_requested' => array( 'Invoice Requested', '#1d4ed8', '#e8effd' ),
				'payment_failed'    => array( 'Payment Failed', '#b91c1c', '#fde8e8' ),
				'awaiting_payment'  => array( 'Awaiting Payment', '#92400e', '#fef3c7' ),
			);
			$badge     = $badges[ $status ] ?? $badges['awaiting_payment'];
			$suffix    = ( 'paid' === $status && 'test' === $mode ) ? ' (Test)' : '';
			$brand     = (string) get_post_meta( $post_id, '_pia_card_brand', true );
			$last4     = (string) get_post_meta( $post_id, '_pia_card_last4', true );
			printf(
				'<span style="display:inline-block;padding:2px 8px;border-radius:3px;font-weight:600;font-size:12px;color:%1$s;background:%2$s;">%3$s</span>',
				esc_attr( $badge[1] ),
				esc_attr( $badge[2] ),
				esc_html( $badge[0] . $suffix )
			);
			if ( '' !== $last4 ) {
				printf(
					'<br><span style="color:#646970;font-size:11px;">%s</span>',
					esc_html( ucfirst( $brand ) . ' ···· ' . $last4 )
				);
			}
		}
	},
	10,
	2
);

/**
 * Enqueue the compiled Vite React bundle.
 */
function pia_enqueue_assets(): void {
	wp_enqueue_style( 'pia-theme-style', get_stylesheet_uri(), array(), PIA_THEME_VERSION );

	$dist_dir      = get_template_directory() . '/dist';
	$dist_uri      = get_template_directory_uri() . '/dist';
	$manifest_path = $dist_dir . '/.vite/manifest.json';

	$script_handle = 'pia-awards-app';

	if ( file_exists( $manifest_path ) ) {
		$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );
		$entry    = $manifest['index.html'] ?? null;

		if ( is_array( $entry ) ) {
			if ( ! empty( $entry['css'] ) && is_array( $entry['css'] ) ) {
				foreach ( $entry['css'] as $idx => $css_file ) {
					wp_enqueue_style(
						'pia-app-css-' . $idx,
						$dist_uri . '/' . ltrim( $css_file, '/' ),
						array(),
						PIA_THEME_VERSION
					);
				}
			}

			if ( ! empty( $entry['file'] ) ) {
				wp_enqueue_script(
					$script_handle,
					$dist_uri . '/' . ltrim( $entry['file'], '/' ),
					array(),
					PIA_THEME_VERSION,
					true
				);
			}
		}
	} else {
		// Fallback if manifest is absent: load compiled JS/CSS from dist/assets.
		$css_files = glob( $dist_dir . '/assets/*.css' ) ?: array();
		foreach ( $css_files as $idx => $path ) {
			wp_enqueue_style(
				'pia-app-css-' . $idx,
				$dist_uri . '/assets/' . basename( $path ),
				array(),
				PIA_THEME_VERSION
			);
		}
		$js_files = glob( $dist_dir . '/assets/*.js' ) ?: array();
		if ( ! empty( $js_files ) ) {
			wp_enqueue_script(
				$script_handle,
				$dist_uri . '/assets/' . basename( $js_files[0] ),
				array(),
				PIA_THEME_VERSION,
				true
			);
		}
	}

}
add_action( 'wp_enqueue_scripts', 'pia_enqueue_assets' );

/**
 * Mark Vite entry script as ES module so imports execute properly.
 */
function pia_module_script_tag( string $tag, string $handle, string $src ): string {
	if ( 'pia-awards-app' !== $handle ) {
		return $tag;
	}
	return '<script type="module" src="' . esc_url( $src ) . '"></script>';
}
add_filter( 'script_loader_tag', 'pia_module_script_tag', 10, 3 );

/**
 * Register REST API endpoints under /wp-json/pia/v1/
 */
function pia_register_rest_routes(): void {
	register_rest_route(
		'pia/v1',
		'/event',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => static function (): WP_REST_Response {
				return new WP_REST_Response(
					array(
						'eventConfig' => pia_get_event_config(),
					),
					200
				);
			},
		)
	);

	// Fresh nonce/config endpoint for cached pages. Public, read-only, no-cache.
	register_rest_route(
		'pia/v1',
		'/form-context',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'pia_handle_form_context',
		)
	);

	register_rest_route(
		'pia/v1',
		'/nominations',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => 'pia_verify_public_rest_nonce',
			'callback'            => 'pia_handle_nomination_submission',
		)
	);

	register_rest_route(
		'pia/v1',
		'/tickets',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => 'pia_verify_public_rest_nonce',
			'callback'            => 'pia_handle_ticket_submission',
		)
	);

	register_rest_route(
		'pia/v1',
		'/tickets/confirm-payment',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => 'pia_verify_public_rest_nonce',
			'callback'            => 'pia_handle_confirm_payment',
		)
	);

	register_rest_route(
		'pia/v1',
		'/stripe/webhook',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'pia_handle_stripe_webhook',
		)
	);
}
add_action( 'rest_api_init', 'pia_register_rest_routes' );

/**
 * Return fresh runtime context for public forms.
 * This endpoint exists so cached front-end pages can obtain a current wp_rest
 * nonce without weakening nonce verification on write endpoints.
 */
function pia_handle_form_context( WP_REST_Request $request ): WP_REST_Response {
	nocache_headers();

	$response = new WP_REST_Response(
		array(
			'restUrl'       => esc_url_raw( rest_url() ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'paymentConfig' => pia_get_public_payment_config(),
		),
		200
	);
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private' );
	$response->header( 'Pragma', 'no-cache' );
	$response->header( 'Expires', 'Wed, 11 Jan 1984 05:00:00 GMT' );
	return $response;
}

/**
 * Determine whether the request originates from this site (same-origin signal).
 * Used as defense-in-depth for public anonymous form submissions.
 */
function pia_is_same_origin_request( WP_REST_Request $request ): bool {
	$site = wp_parse_url( home_url() );
	if ( empty( $site['host'] ) ) {
		return true; // Cannot determine; do not block legitimate traffic.
	}

	$site_host   = strtolower( (string) $site['host'] );
	$site_scheme = strtolower( (string) ( $site['scheme'] ?? 'https' ) );
	$site_port   = isset( $site['port'] ) ? (int) $site['port'] : ( 'https' === $site_scheme ? 443 : 80 );

	$candidates = array();
	$origin     = (string) $request->get_header( 'origin' );
	$referer    = (string) $request->get_header( 'referer' );
	if ( '' !== $origin ) {
		$candidates[] = $origin;
	}
	if ( '' !== $referer ) {
		$candidates[] = $referer;
	}

	// Non-browser clients may omit Origin/Referer; do not hard-fail them here,
	// because the nonce still gates the request.
	if ( empty( $candidates ) ) {
		return true;
	}

	foreach ( $candidates as $candidate ) {
		$parts = wp_parse_url( $candidate );
		if ( empty( $parts['host'] ) ) {
			continue;
		}
		$host   = strtolower( (string) $parts['host'] );
		$scheme = strtolower( (string) ( $parts['scheme'] ?? $site_scheme ) );
		$port   = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
		if ( $host === $site_host && $port === $site_port ) {
			return true;
		}
	}

	return false;
}

/**
 * Basic per-IP rate limit for public form endpoints (anti-abuse / spam throttle).
 * This is a lightweight defense-in-depth control, not a replacement for validation.
 */
function pia_rate_limit_public_request( WP_REST_Request $request, string $bucket, int $limit, int $window_seconds ) {
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key    = 'pia_rl_' . md5( $bucket . '|' . $ip );
	$record = get_transient( $key );
	$count  = 0;
	$start  = time();

	if ( is_array( $record ) && isset( $record['count'], $record['start'] ) ) {
		$count = (int) $record['count'];
		$start = (int) $record['start'];
		if ( ( time() - $start ) >= $window_seconds ) {
			$count = 0;
			$start = time();
		}
	}

	++$count;
	set_transient( $key, array( 'count' => $count, 'start' => $start ), $window_seconds );

	if ( $count > $limit ) {
		return new WP_Error(
			'pia_rate_limited',
			__( 'Too many requests. Please wait a moment and try again.', 'property-investors-awards' ),
			array( 'status' => 429 )
		);
	}

	return true;
}

/**
 * Validate wp_rest nonce header for form submission routes.
 * Nonce verification is preserved (do not remove). Fresh nonces can be obtained
 * from GET /pia/v1/form-context when the page HTML is cached/stale.
 */
function pia_verify_public_rest_nonce( WP_REST_Request $request ) {
	$nonce = $request->get_header( 'x-wp-nonce' );
	if ( ! is_string( $nonce ) || '' === $nonce ) {
		$nonce = (string) $request->get_param( '_wpnonce' );
	}

	$origin_ok = pia_is_same_origin_request( $request );
	if ( ! $origin_ok ) {
		return new WP_Error(
			'pia_invalid_origin',
			__( 'This request could not be verified. Please submit the form from the official website.', 'property-investors-awards' ),
			array( 'status' => 403 )
		);
	}

	$rate = pia_rate_limit_public_request( $request, 'pia_public_forms', 20, 600 );
	if ( is_wp_error( $rate ) ) {
		return $rate;
	}

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error(
			'pia_invalid_nonce',
			__( 'Security verification failed. Please refresh the page and try again.', 'property-investors-awards' ),
			array( 'status' => 403 )
		);
	}
	return true;
}

/**
 * For our public form endpoints, convert WP core's cookie-auth nonce failure into
 * a normal authentication miss so our own permission callback can return a clear,
 * route-specific 403 response. This avoids opaque rest_cookie_invalid_nonce
 * errors on cached pages while preserving our explicit nonce verification.
 */
function pia_rest_authentication_errors( $result ) {
	if ( true === $result || is_wp_error( $result ) ) {
		return $result;
	}

	if ( ! is_wp_error( $result ) ) {
		// Only intervene when core has produced a cookie-nonce error.
		// $result may be null/true/other; detect via global REST request below.
	}

	// WordPress sets rest_cookie_invalid_nonce as an error result; handle that.
	return $result;
}

function pia_filter_rest_authentication_errors( $result ) {
	if ( ! is_wp_error( $result ) || 'rest_cookie_invalid_nonce' !== $result->get_error_code() ) {
		return $result;
	}

	$route = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	if ( false === strpos( $route, '/wp-json/pia/v1/nominations' )
		&& false === strpos( $route, '/wp-json/pia/v1/tickets' ) ) {
		return $result;
	}

	// Let our route permission_callback perform explicit nonce verification and
	// return a clear, actionable error. Do not bypass nonce checks.
	return null;
}
add_filter( 'rest_authentication_errors', 'pia_filter_rest_authentication_errors', 20 );

/**
 * Handle POST /wp-json/pia/v1/nominations
 */
function pia_handle_nomination_submission( WP_REST_Request $request ) {
	$params = (array) $request->get_json_params();

	$first_name = sanitize_text_field( (string) ( $params['firstName'] ?? '' ) );
	$last_name  = sanitize_text_field( (string) ( $params['lastName'] ?? '' ) );
	$email      = sanitize_email( (string) ( $params['email'] ?? '' ) );
	$phone      = sanitize_text_field( (string) ( $params['phone'] ?? '' ) );
	$company    = sanitize_text_field( (string) ( $params['company'] ?? '' ) );
	$category   = sanitize_text_field( (string) ( $params['category'] ?? '' ) );
	$details    = sanitize_textarea_field( (string) ( $params['details'] ?? '' ) );
	$consent    = ! empty( $params['consent'] );

	if ( '' === $first_name || '' === $last_name || ! is_email( $email ) || '' === $company || '' === $category || strlen( $details ) < 40 || ! $consent ) {
		return new WP_REST_Response(
			array( 'message' => __( 'Please complete all required nomination fields before submitting.', 'property-investors-awards' ) ),
			400
		);
	}

	$reference_id = 'PIA-' . wp_date( 'Y' ) . '-' . wp_rand( 100000, 999999 );

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'pia_nomination',
			'post_status'  => 'publish',
			'post_title'   => sprintf( '%s %s — %s', $first_name, $last_name, $category ),
			'post_content' => $details,
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return new WP_REST_Response(
			array( 'message' => __( 'Unable to store nomination record right now.', 'property-investors-awards' ) ),
			500
		);
	}

	update_post_meta( $post_id, '_pia_reference', $reference_id );
	update_post_meta( $post_id, '_pia_first_name', $first_name );
	update_post_meta( $post_id, '_pia_last_name', $last_name );
	update_post_meta( $post_id, '_pia_email', $email );
	update_post_meta( $post_id, '_pia_phone', $phone );
	update_post_meta( $post_id, '_pia_company', $company );
	update_post_meta( $post_id, '_pia_category', $category );

	$admin_email = get_theme_mod( 'pia_email', get_option( 'admin_email' ) );
	if ( is_email( $admin_email ) ) {
		wp_mail(
			$admin_email,
			sprintf( '[PIA Nomination] %s — %s', $reference_id, $category ),
			sprintf( "New nomination received.\n\nReference: %s\nApplicant: %s %s\nCompany: %s\nEmail: %s\nPhone: %s\nCategory: %s\n\nDetails:\n%s", $reference_id, $first_name, $last_name, $company, $email, $phone, $category, $details )
		);
	}

	return new WP_REST_Response(
		array( 'referenceId' => $reference_id ),
		201
	);
}

/**
 * Retrieve active Stripe credentials (wp-config constants or environment override Customizer).
 * Never expose secret or webhook keys to the browser.
 */
function pia_get_stripe_config(): array {
	$secret  = defined( 'PIA_STRIPE_SECRET_KEY' ) ? (string) PIA_STRIPE_SECRET_KEY : (string) ( getenv( 'PIA_STRIPE_SECRET_KEY' ) ?: get_theme_mod( 'pia_stripe_secret_key', '' ) );
	$pub     = defined( 'PIA_STRIPE_PUBLISHABLE_KEY' ) ? (string) PIA_STRIPE_PUBLISHABLE_KEY : (string) ( getenv( 'PIA_STRIPE_PUBLISHABLE_KEY' ) ?: get_theme_mod( 'pia_stripe_publishable_key', '' ) );
	$webhook = defined( 'PIA_STRIPE_WEBHOOK_SECRET' ) ? (string) PIA_STRIPE_WEBHOOK_SECRET : (string) ( getenv( 'PIA_STRIPE_WEBHOOK_SECRET' ) ?: get_theme_mod( 'pia_stripe_webhook_secret', '' ) );

	$secret  = trim( $secret );
	$pub     = trim( $pub );
	$enabled = ( '' !== $secret && '' !== $pub );

	return array(
		'enabled'       => $enabled,
		'secret'        => $secret,
		'publishable'   => $pub,
		'webhookSecret' => trim( $webhook ),
		'mode'          => $enabled ? 'stripe' : 'demo',
	);
}

/**
 * Public-safe payment configuration embedded in window.PIA_WP_DATA.
 */
function pia_get_public_payment_config(): array {
	$cfg = pia_get_stripe_config();
	return array(
		'mode'                 => $cfg['mode'],
		'stripePublishableKey' => $cfg['enabled'] ? $cfg['publishable'] : '',
	);
}

/**
 * Minimal Stripe REST API client using the WordPress HTTP API (no Composer SDK required).
 *
 * @return array|WP_Error
 */
function pia_stripe_request( string $method, string $path, array $body = array(), string $idempotency_key = '' ) {
	$cfg = pia_get_stripe_config();
	if ( empty( $cfg['secret'] ) ) {
		return new WP_Error( 'pia_stripe_unconfigured', __( 'Online card payments are not configured.', 'property-investors-awards' ) );
	}

	$method = strtoupper( $method );
	$args   = array(
		'method'  => $method,
		'timeout' => 25,
		'headers' => array(
			'Authorization' => 'Bearer ' . $cfg['secret'],
		),
	);

	if ( 'POST' === $method ) {
		$args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
		$args['body']                    = http_build_query( $body, '', '&' );
		if ( '' !== $idempotency_key ) {
			$args['headers']['Idempotency-Key'] = $idempotency_key;
		}
	} elseif ( ! empty( $body ) ) {
		$path .= ( false !== strpos( $path, '?' ) ? '&' : '?' ) . http_build_query( $body, '', '&' );
	}

	$response = wp_remote_request( 'https://api.stripe.com' . $path, $args );
	if ( is_wp_error( $response ) ) {
		return new WP_Error(
			'pia_stripe_network',
			__( 'Unable to reach the payment gateway. Please check your connection and try again.', 'property-investors-awards' )
		);
	}

	$status = (int) wp_remote_retrieve_response_code( $response );
	$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );

	if ( $status < 200 || $status >= 300 || ! is_array( $data ) ) {
		$message = '';
		if ( is_array( $data ) && isset( $data['error']['message'] ) ) {
			$message = (string) $data['error']['message'];
		}
		// Never surface raw account/API-key configuration details to buyers.
		if ( '' === $message || 401 === $status || 403 === $status ) {
			$message = __( 'Online card payment could not be processed right now. Please try again or choose Pay by Invoice.', 'property-investors-awards' );
		}
		return new WP_Error( 'pia_stripe_error', $message, array( 'status' => $status ) );
	}

	return $data;
}

/**
 * Look up a Ticket Order post ID by its public booking reference.
 */
function pia_find_ticket_order_by_ref( string $booking_ref ): int {
	if ( '' === $booking_ref ) {
		return 0;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'pia_ticket_order',
			'post_status'    => 'any',
			'meta_key'       => '_pia_booking_ref',
			'meta_value'     => $booking_ref,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	return ! empty( $ids ) ? (int) $ids[0] : 0;
}

/**
 * Extract card brand and last4 from a Stripe PaymentIntent (with payment_method expanded).
 */
function pia_extract_stripe_card( array $pi ): array {
	$pm   = isset( $pi['payment_method'] ) && is_array( $pi['payment_method'] ) ? $pi['payment_method'] : array();
	$card = isset( $pm['card'] ) && is_array( $pm['card'] ) ? $pm['card'] : array();
	return array(
		'brand' => isset( $card['brand'] ) ? sanitize_key( (string) $card['brand'] ) : 'card',
		'last4' => isset( $card['last4'] ) ? substr( preg_replace( '/\D/', '', (string) $card['last4'] ), 0, 4 ) : '',
	);
}

/**
 * Canonical payment payload returned to the checkout UI.
 */
function pia_build_payment_result( int $post_id ): array {
	$status      = (string) get_post_meta( $post_id, '_pia_payment_status', true );
	$method      = (string) get_post_meta( $post_id, '_pia_payment_method', true );
	$mode        = (string) get_post_meta( $post_id, '_pia_payment_mode', true );
	$booking_ref = (string) get_post_meta( $post_id, '_pia_booking_ref', true );

	if ( ! in_array( $method, array( 'card', 'invoice' ), true ) ) {
		$method = 'invoice_requested' === $status ? 'invoice' : 'card';
	}
	if ( '' === $status ) {
		$status = 'awaiting_payment';
	}

	return array(
		'bookingRef'    => $booking_ref,
		'subtotal'      => (float) get_post_meta( $post_id, '_pia_subtotal', true ),
		'vat'           => (float) get_post_meta( $post_id, '_pia_vat', true ),
		'grandTotal'    => (float) get_post_meta( $post_id, '_pia_grand_total', true ),
		'totalGuests'   => (int) get_post_meta( $post_id, '_pia_total_guests', true ),
		'paymentStatus' => $status,
		'paymentMethod' => $method,
		'brand'         => (string) get_post_meta( $post_id, '_pia_card_brand', true ),
		'last4'         => (string) get_post_meta( $post_id, '_pia_card_last4', true ),
		'paymentRef'    => (string) get_post_meta( $post_id, '_pia_payment_ref', true ),
		'paidAt'        => (string) get_post_meta( $post_id, '_pia_paid_at', true ),
		'isDemo'        => ( 'demo' === $mode || 'demo_paid' === $status ),
	);
}

function pia_order_items_summary_text( int $post_id ): string {
	$items = json_decode( (string) get_post_meta( $post_id, '_pia_items', true ), true );
	if ( ! is_array( $items ) ) {
		return '';
	}
	$lines = array();
	foreach ( $items as $li ) {
		if ( is_array( $li ) ) {
			$lines[] = sprintf(
				'%d x %s (£%s)',
				(int) ( $li['qty'] ?? 0 ),
				(string) ( $li['title'] ?? '' ),
				number_format( (float) ( $li['lineTotal'] ?? 0 ), 2 )
			);
		}
	}
	return implode( "\n", $lines );
}

function pia_get_admin_notification_email(): string {
	$admin = (string) get_theme_mod( 'pia_email', '' );
	if ( ! is_email( $admin ) ) {
		$admin = (string) get_option( 'admin_email' );
	}
	return $admin;
}

/**
 * Idempotently record a paid (live/test Stripe) or demo-paid order and send receipts once.
 */
function pia_mark_order_paid( int $post_id, array $args ): void {
	$current_status = (string) get_post_meta( $post_id, '_pia_payment_status', true );
	$payment_ref    = (string) ( $args['payment_ref'] ?? '' );
	$is_demo        = ! empty( $args['is_demo'] );

	if ( in_array( $current_status, array( 'paid', 'demo_paid' ), true ) ) {
		// Already settled — never double-update timestamps or resend receipts.
		return;
	}

	update_post_meta( $post_id, '_pia_payment_status', $is_demo ? 'demo_paid' : 'paid' );
	update_post_meta( $post_id, '_pia_payment_method', 'card' );
	update_post_meta( $post_id, '_pia_payment_ref', $payment_ref );
	update_post_meta( $post_id, '_pia_card_brand', sanitize_key( (string) ( $args['brand'] ?? 'card' ) ) );
	update_post_meta( $post_id, '_pia_card_last4', sanitize_text_field( (string) ( $args['last4'] ?? '' ) ) );
	update_post_meta( $post_id, '_pia_payment_mode', $is_demo ? 'demo' : ( ! empty( $args['livemode'] ) ? 'live' : 'test' ) );
	update_post_meta( $post_id, '_pia_paid_at', current_time( 'mysql' ) );
	delete_post_meta( $post_id, '_pia_last_payment_error' );

	if ( '1' === (string) get_post_meta( $post_id, '_pia_receipt_email_sent', true ) ) {
		return;
	}
	update_post_meta( $post_id, '_pia_receipt_email_sent', '1' );

	$booking_ref  = (string) get_post_meta( $post_id, '_pia_booking_ref', true );
	$full_name    = (string) get_post_meta( $post_id, '_pia_buyer_name', true );
	$email        = (string) get_post_meta( $post_id, '_pia_email', true );
	$company      = (string) get_post_meta( $post_id, '_pia_company', true );
	$subtotal     = number_format( (float) get_post_meta( $post_id, '_pia_subtotal', true ), 2 );
	$vat          = number_format( (float) get_post_meta( $post_id, '_pia_vat', true ), 2 );
	$grand_total  = number_format( (float) get_post_meta( $post_id, '_pia_grand_total', true ), 2 );
	$total_guests = (int) get_post_meta( $post_id, '_pia_total_guests', true );
	$brand_label  = ucfirst( (string) get_post_meta( $post_id, '_pia_card_brand', true ) );
	$last4        = (string) get_post_meta( $post_id, '_pia_card_last4', true );
	$summary      = pia_order_items_summary_text( $post_id );

	if ( is_email( $email ) ) {
		if ( $is_demo ) {
			$subject = sprintf( 'Your Property Investors Awards Reservation — Demo (%s)', $booking_ref );
			$body    = "Dear {$full_name},\n\n[DEMO CHECKOUT — NO PAYMENT WAS CAPTURED]\n\nThank you for testing the Property Investors Awards reservation checkout.\n\nBooking Reference: {$booking_ref}\nCompany: {$company}\nGuests: {$total_guests}\n\nAllocation:\n{$summary}\n\nSubtotal (exc. VAT): £{$subtotal}\nUK VAT (20%): £{$vat}\nTotal (Demo): £{$grand_total}\n\nNo funds were charged. Live bookings will receive a formal VAT receipt upon card payment.";
		} else {
			$subject = sprintf( 'Payment Received — Your Property Investors Awards Reservation (%s)', $booking_ref );
			$body    = "Dear {$full_name},\n\nThank you. Your payment of £{$grand_total} has been received and your place at the Property Investors Awards is confirmed.\n\nBooking Reference: {$booking_ref}\nCompany: {$company}\nGuests: {$total_guests}\n\nAllocation:\n{$summary}\n\nSubtotal (exc. VAT): £{$subtotal}\nUK VAT (20%): £{$vat}\nTotal Paid: £{$grand_total}\nPayment Method: {$brand_label} ending {$last4}\nTransaction Reference: {$payment_ref}\n\nDigital passes and table numbers are dispatched two weeks prior to the ceremony. Guest names and dietary requirements may be submitted up to 21 days before the event.";
		}
		wp_mail( $email, $subject, $body );
	}

	$admin_email = pia_get_admin_notification_email();
	if ( is_email( $admin_email ) ) {
		wp_mail(
			$admin_email,
			sprintf( '[PIA %s Order] %s — %s', $is_demo ? 'Demo' : 'Paid', $booking_ref, $company ),
			sprintf(
				"%s ticket order.\n\nReference: %s\nBuyer: %s (%s)\nCompany: %s\nGuests: %d\nTotal: £%s\nPayment Ref: %s\n\nAllocation:\n%s",
				$is_demo ? 'Demo (no funds captured)' : 'Paid',
				$booking_ref,
				$full_name,
				$email,
				$company,
				$total_guests,
				$grand_total,
				$payment_ref,
				$summary
			)
		);
	}
}

/**
 * Record a pay-by-invoice reservation and notify buyer and events desk once.
 */
function pia_mark_invoice_requested( int $post_id ): void {
	update_post_meta( $post_id, '_pia_payment_method', 'invoice' );
	update_post_meta( $post_id, '_pia_payment_status', 'invoice_requested' );

	if ( '1' === (string) get_post_meta( $post_id, '_pia_invoice_email_sent', true ) ) {
		return;
	}
	update_post_meta( $post_id, '_pia_invoice_email_sent', '1' );

	$booking_ref  = (string) get_post_meta( $post_id, '_pia_booking_ref', true );
	$full_name    = (string) get_post_meta( $post_id, '_pia_buyer_name', true );
	$email        = (string) get_post_meta( $post_id, '_pia_email', true );
	$phone        = (string) get_post_meta( $post_id, '_pia_phone', true );
	$company      = (string) get_post_meta( $post_id, '_pia_company', true );
	$notes        = (string) get_post_meta( $post_id, '_pia_notes', true );
	$subtotal     = number_format( (float) get_post_meta( $post_id, '_pia_subtotal', true ), 2 );
	$vat          = number_format( (float) get_post_meta( $post_id, '_pia_vat', true ), 2 );
	$grand_total  = number_format( (float) get_post_meta( $post_id, '_pia_grand_total', true ), 2 );
	$total_guests = (int) get_post_meta( $post_id, '_pia_total_guests', true );
	$summary      = pia_order_items_summary_text( $post_id );

	if ( is_email( $email ) ) {
		wp_mail(
			$email,
			sprintf( 'Your Property Investors Awards Reservation (%s)', $booking_ref ),
			sprintf(
				"Dear %s,\n\nThank you for reserving your place at the Property Investors Awards.\n\nBooking Reference: %s\nCompany: %s\nGuests: %d\n\nAllocation:\n%s\n\nSubtotal (exc. VAT): £%s\nUK VAT (20%%): £%s\nTotal Due: £%s\n\nPayment method: Bank transfer (BACS / Invoice). Our events desk will issue your formal UK VAT invoice with payment details shortly. Payment is due within 14 days of invoice.",
				$full_name,
				$booking_ref,
				$company,
				$total_guests,
				$summary,
				$subtotal,
				$vat,
				$grand_total
			)
		);
	}

	$admin_email = pia_get_admin_notification_email();
	if ( is_email( $admin_email ) ) {
		wp_mail(
			$admin_email,
			sprintf( '[PIA Invoice Requested] %s — %s', $booking_ref, $company ),
			sprintf(
				"A buyer has reserved tickets and requested payment by invoice / BACS.\n\nReference: %s\nBuyer: %s\nEmail: %s\nPhone: %s\nCompany: %s\nNotes: %s\nGuests: %d\nTotal (inc. VAT): £%s\n\nAllocation:\n%s\n\nPlease issue a formal VAT invoice and BACS details.",
				$booking_ref,
				$full_name,
				$email,
				$phone,
				$company,
				$notes,
				$total_guests,
				$grand_total,
				$summary
			)
		);
	}
}

/**
 * Handle POST /wp-json/pia/v1/tickets
 * Reserves an allocation, calculates all prices strictly server-side, and prepares payment checkout.
 * Confirmation emails are only sent once paid or explicitly requested by invoice.
 */
function pia_handle_ticket_submission( WP_REST_Request $request ) {
	$params = (array) $request->get_json_params();
	$items  = isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array();
	$buyer  = isset( $params['buyer'] ) && is_array( $params['buyer'] ) ? $params['buyer'] : array();

	$full_name = sanitize_text_field( (string) ( $buyer['fullName'] ?? '' ) );
	$email     = sanitize_email( (string) ( $buyer['email'] ?? '' ) );
	$phone     = sanitize_text_field( (string) ( $buyer['phone'] ?? '' ) );
	$company   = sanitize_text_field( (string) ( $buyer['company'] ?? '' ) );
	$notes     = sanitize_textarea_field( (string) ( $buyer['notes'] ?? '' ) );

	if ( '' === $full_name || ! is_email( $email ) || '' === $phone || '' === $company || empty( $items ) ) {
		return new WP_REST_Response(
			array( 'message' => __( 'Please select at least one ticket and complete all buyer details.', 'property-investors-awards' ) ),
			400
		);
	}

	$catalog      = pia_get_ticket_catalog();
	$line_items   = array();
	$subtotal     = 0.0;
	$total_guests = 0;

	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$tier_id = sanitize_key( (string) ( $item['id'] ?? '' ) );
		$qty     = min( 20, max( 0, absint( $item['qty'] ?? 0 ) ) );

		if ( ! isset( $catalog[ $tier_id ] ) || $qty < 1 ) {
			continue;
		}

		$tier         = $catalog[ $tier_id ];
		$line_total   = $tier['price'] * $qty;
		$subtotal    += $line_total;
		$total_guests += $tier['guests'] * $qty;
		$line_items[] = array(
			'id'        => $tier_id,
			'title'     => $tier['title'],
			'qty'       => $qty,
			'unitPrice' => $tier['price'],
			'lineTotal' => $line_total,
		);
	}

	if ( empty( $line_items ) ) {
		return new WP_REST_Response(
			array( 'message' => __( 'Please select a valid ticket allocation.', 'property-investors-awards' ) ),
			400
		);
	}

	$vat         = round( $subtotal * 0.20, 2 );
	$grand_total = round( $subtotal + $vat, 2 );

	$booking_ref = '';
	$attempts    = 0;
	do {
		$booking_ref = 'PIA-TKT-' . wp_rand( 100000, 999999 );
		++$attempts;
	} while ( pia_find_ticket_order_by_ref( $booking_ref ) && $attempts < 10 );

	$checkout_token = bin2hex( random_bytes( 16 ) );

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'pia_ticket_order',
			'post_status' => 'publish',
			'post_title'  => $booking_ref,
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return new WP_REST_Response(
			array( 'message' => __( 'Unable to record ticket reservation right now.', 'property-investors-awards' ) ),
			500
		);
	}

	update_post_meta( $post_id, '_pia_booking_ref', $booking_ref );
	update_post_meta( $post_id, '_pia_checkout_token', $checkout_token );
	update_post_meta( $post_id, '_pia_payment_status', 'awaiting_payment' );
	update_post_meta( $post_id, '_pia_buyer_name', $full_name );
	update_post_meta( $post_id, '_pia_email', $email );
	update_post_meta( $post_id, '_pia_phone', $phone );
	update_post_meta( $post_id, '_pia_company', $company );
	update_post_meta( $post_id, '_pia_notes', $notes );
	update_post_meta( $post_id, '_pia_items', wp_json_encode( $line_items ) );
	update_post_meta( $post_id, '_pia_subtotal', $subtotal );
	update_post_meta( $post_id, '_pia_vat', $vat );
	update_post_meta( $post_id, '_pia_grand_total', $grand_total );
	update_post_meta( $post_id, '_pia_total_guests', $total_guests );

	$stripe_cfg = pia_get_stripe_config();

	$response_data = array(
		'bookingRef'           => $booking_ref,
		'checkoutToken'        => $checkout_token,
		'subtotal'             => $subtotal,
		'vat'                  => $vat,
		'grandTotal'           => $grand_total,
		'totalGuests'          => $total_guests,
		'paymentMode'          => $stripe_cfg['mode'],
		'stripePublishableKey' => $stripe_cfg['enabled'] ? $stripe_cfg['publishable'] : '',
		'clientSecret'         => null,
		'paymentNotice'        => '',
	);

	if ( $stripe_cfg['enabled'] ) {
		$pi = pia_stripe_request(
			'POST',
			'/v1/payment_intents',
			array(
				'amount'                => (int) round( $grand_total * 100 ),
				'currency'              => 'gbp',
				'payment_method_types'  => array( 'card' ),
				'receipt_email'         => $email,
				'description'           => 'Property Investors Awards — ' . $booking_ref,
				'metadata'              => array(
					'booking_ref' => $booking_ref,
					'order_id'    => (string) $post_id,
					'company'     => substr( $company, 0, 120 ),
				),
			),
			'pia_pi_' . $post_id
		);

		if ( is_wp_error( $pi ) || empty( $pi['client_secret'] ) || empty( $pi['id'] ) ) {
			// Never fall back silently to demo payment when live Stripe fails.
			// Keep mode 'stripe' (with null clientSecret) so buyer can pay by invoice.
			$response_data['paymentNotice'] = __(
				'Online card checkout is temporarily unavailable. You can still reserve now and pay by invoice below.',
				'property-investors-awards'
			);
		} else {
			update_post_meta( $post_id, '_pia_payment_intent_id', sanitize_text_field( (string) $pi['id'] ) );
			$response_data['clientSecret']  = (string) $pi['client_secret'];
			$response_data['paymentIntentId'] = (string) $pi['id'];
		}
	}

	return new WP_REST_Response( $response_data, 201 );
}

/**
 * Handle POST /wp-json/pia/v1/tickets/confirm-payment
 * Verifies payment state directly with Stripe (never trusting client status) or records invoice/demo intent.
 */
function pia_handle_confirm_payment( WP_REST_Request $request ) {
	$params           = (array) $request->get_json_params();
	$booking_ref      = sanitize_text_field( (string) ( $params['bookingRef'] ?? '' ) );
	$checkout_token   = sanitize_text_field( (string) ( $params['checkoutToken'] ?? '' ) );
	$method           = sanitize_key( (string) ( $params['paymentMethod'] ?? 'card' ) );
	$payment_intent   = sanitize_text_field( (string) ( $params['paymentIntentId'] ?? '' ) );
	$demo_last4       = substr( preg_replace( '/\D/', '', (string) ( $params['last4'] ?? '' ) ), -4 );
	$demo_brand       = sanitize_key( (string) ( $params['brand'] ?? 'card' ) );

	$post_id = pia_find_ticket_order_by_ref( $booking_ref );
	if ( ! $post_id ) {
		return new WP_REST_Response(
			array( 'message' => __( 'We could not find this reservation. Please refresh and start again.', 'property-investors-awards' ) ),
			404
		);
	}

	$stored_token = (string) get_post_meta( $post_id, '_pia_checkout_token', true );
	if ( '' === $checkout_token || '' === $stored_token || ! hash_equals( $stored_token, $checkout_token ) ) {
		return new WP_REST_Response(
			array( 'message' => __( 'This checkout session could not be verified. Please return to your reservation details and try again.', 'property-investors-awards' ) ),
			403
		);
	}

	$current_status = (string) get_post_meta( $post_id, '_pia_payment_status', true );
	if ( in_array( $current_status, array( 'paid', 'demo_paid' ), true ) ) {
		// Idempotent: payment already recorded.
		return new WP_REST_Response( pia_build_payment_result( $post_id ), 200 );
	}

	if ( 'invoice' === $method ) {
		pia_mark_invoice_requested( $post_id );
		return new WP_REST_Response( pia_build_payment_result( $post_id ), 200 );
	}

	if ( 'card' !== $method ) {
		return new WP_REST_Response(
			array( 'message' => __( 'Unsupported payment method.', 'property-investors-awards' ) ),
			400
		);
	}

	$stripe_cfg = pia_get_stripe_config();

	if ( $stripe_cfg['enabled'] ) {
		if ( ! preg_match( '/^pi_[A-Za-z0-9_]+$/', $payment_intent ) ) {
			return new WP_REST_Response(
				array( 'message' => __( 'Missing payment reference. Please try paying again.', 'property-investors-awards' ) ),
				400
			);
		}

		$stored_pi_id = (string) get_post_meta( $post_id, '_pia_payment_intent_id', true );
		if ( '' !== $stored_pi_id && ! hash_equals( $stored_pi_id, $payment_intent ) ) {
			return new WP_REST_Response(
				array( 'message' => __( 'Payment reference does not match this checkout session. Please refresh checkout and try again.', 'property-investors-awards' ) ),
				403
			);
		}

		// Fetch authoritative state from Stripe (with expanded card details).
		$pi = pia_stripe_request(
			'GET',
			'/v1/payment_intents/' . rawurlencode( $payment_intent ),
			array( 'expand' => array( 'payment_method' ) )
		);

		if ( is_wp_error( $pi ) ) {
			return new WP_REST_Response(
				array( 'message' => __( 'Unable to verify payment with Stripe right now. Please retry in a moment.', 'property-investors-awards' ) ),
				502
			);
		}

		$metadata   = isset( $pi['metadata'] ) && is_array( $pi['metadata'] ) ? $pi['metadata'] : array();
		$pi_ref     = (string) ( $metadata['booking_ref'] ?? '' );
		$expected_p = (int) round( (float) get_post_meta( $post_id, '_pia_grand_total', true ) * 100 );
		$amount     = isset( $pi['amount'] ) ? (int) $pi['amount'] : 0;

		if ( '' === $pi_ref || ! hash_equals( $booking_ref, $pi_ref ) ) {
			return new WP_REST_Response(
				array( 'message' => __( 'Payment reference does not match this reservation.', 'property-investors-awards' ) ),
				403
			);
		}

		if ( $amount !== $expected_p || ( isset( $pi['currency'] ) && 'gbp' !== strtolower( (string) $pi['currency'] ) ) ) {
			update_post_meta( $post_id, '_pia_payment_amount_mismatch', wp_json_encode( array( 'expected' => $expected_p, 'received' => $amount, 'pi' => $payment_intent ) ) );
			return new WP_REST_Response(
				array( 'message' => __( 'Payment amount did not match your reservation total. Please contact our box office.', 'property-investors-awards' ) ),
				409
			);
		}

		$pi_status = (string) ( $pi['status'] ?? '' );

		if ( 'succeeded' === $pi_status ) {
			$card = pia_extract_stripe_card( $pi );
			pia_mark_order_paid(
				$post_id,
				array(
					'payment_ref' => (string) $pi['id'],
					'brand'       => $card['brand'],
					'last4'       => $card['last4'],
					'is_demo'     => false,
					'livemode'    => ! empty( $pi['livemode'] ),
				)
			);
			return new WP_REST_Response( pia_build_payment_result( $post_id ), 200 );
		}

		if ( 'processing' === $pi_status ) {
			return new WP_REST_Response(
				array_merge(
					pia_build_payment_result( $post_id ),
					array(
						'pending' => true,
						'message' => __( 'Your payment is being processed by your bank. We will email your confirmation once it completes.', 'property-investors-awards' ),
					)
				),
				202
			);
		}

		$decline_msg = '';
		if ( isset( $pi['last_payment_error'] ) && is_array( $pi['last_payment_error'] ) && ! empty( $pi['last_payment_error']['message'] ) ) {
			$decline_msg = (string) $pi['last_payment_error']['message'];
		}
		if ( '' === $decline_msg ) {
			$decline_msg = __( 'Your payment was not completed. Please check your card or try a different payment method.', 'property-investors-awards' );
		}

		update_post_meta( $post_id, '_pia_payment_status', 'payment_failed' );
		update_post_meta( $post_id, '_pia_last_payment_error', sanitize_text_field( $decline_msg ) );

		return new WP_REST_Response( array( 'message' => $decline_msg ), 402 );
	}

	// Demo mode (no Stripe keys configured) — never records real paid revenue.
	if ( ! in_array( $demo_brand, array( 'visa', 'mastercard', 'amex', 'card' ), true ) ) {
		$demo_brand = 'card';
	}
	if ( 4 !== strlen( $demo_last4 ) ) {
		return new WP_REST_Response(
			array( 'message' => __( 'Please enter a valid card number to complete demo checkout.', 'property-investors-awards' ) ),
			400
		);
	}

	if ( '0002' === $demo_last4 ) {
		update_post_meta( $post_id, '_pia_payment_status', 'payment_failed' );
		return new WP_REST_Response(
			array( 'message' => __( 'Your card was declined. Please check your card details or try another card.', 'property-investors-awards' ) ),
			402
		);
	}

	pia_mark_order_paid(
		$post_id,
		array(
			'payment_ref' => 'demo_' . wp_generate_password( 10, false, false ),
			'brand'       => $demo_brand,
			'last4'       => $demo_last4,
			'is_demo'     => true,
			'livemode'    => false,
		)
	);

	return new WP_REST_Response( pia_build_payment_result( $post_id ), 200 );
}

/**
 * Verify the Stripe-Signature header (HMAC-SHA256, 5-minute timestamp tolerance).
 */
function pia_verify_stripe_signature( string $payload, string $header, string $secret ): bool {
	$timestamp = '';
	$v1_sigs   = array();

	foreach ( explode( ',', $header ) as $part ) {
		$kv = explode( '=', trim( $part ), 2 );
		if ( 2 !== count( $kv ) ) {
			continue;
		}
		if ( 't' === $kv[0] ) {
			$timestamp = $kv[1];
		} elseif ( 'v1' === $kv[0] ) {
			$v1_sigs[] = $kv[1];
		}
	}

	if ( '' === $timestamp || empty( $v1_sigs ) || abs( time() - (int) $timestamp ) > 300 ) {
		return false;
	}

	$expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
	foreach ( $v1_sigs as $sig ) {
		if ( hash_equals( $expected, $sig ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Handle POST /wp-json/pia/v1/stripe/webhook
 * Authenticated via Stripe signature (not WP nonce), idempotent state updates.
 */
function pia_handle_stripe_webhook( WP_REST_Request $request ) {
	$cfg = pia_get_stripe_config();
	if ( empty( $cfg['webhookSecret'] ) ) {
		return new WP_REST_Response(
			array( 'message' => 'Stripe webhook secret is not configured.' ),
			503
		);
	}

	$raw_body = (string) $request->get_body();
	$sig      = (string) $request->get_header( 'stripe_signature' );

	if ( ! pia_verify_stripe_signature( $raw_body, $sig, $cfg['webhookSecret'] ) ) {
		return new WP_REST_Response( array( 'message' => 'Invalid webhook signature.' ), 403 );
	}

	$event = json_decode( $raw_body, true );
	if ( ! is_array( $event ) || empty( $event['type'] ) ) {
		return new WP_REST_Response( array( 'message' => 'Malformed event.' ), 400 );
	}

	$type = (string) $event['type'];
	$obj  = isset( $event['data']['object'] ) && is_array( $event['data']['object'] ) ? $event['data']['object'] : array();
	$meta = isset( $obj['metadata'] ) && is_array( $obj['metadata'] ) ? $obj['metadata'] : array();
	$ref  = sanitize_text_field( (string) ( $meta['booking_ref'] ?? '' ) );
	$post_id = pia_find_ticket_order_by_ref( $ref );

	if ( $post_id ) {
		$current = (string) get_post_meta( $post_id, '_pia_payment_status', true );

		if ( 'payment_intent.succeeded' === $type && ! in_array( $current, array( 'paid', 'demo_paid' ), true ) ) {
			$pi_id = sanitize_text_field( (string) ( $obj['id'] ?? '' ) );
			// Re-fetch from Stripe so we confirm settled status and card details authoritatively.
			$fresh = $pi_id ? pia_stripe_request( 'GET', '/v1/payment_intents/' . rawurlencode( $pi_id ), array( 'expand' => array( 'payment_method' ) ) ) : null;
			$pi    = ( is_array( $fresh ) && ! is_wp_error( $fresh ) ) ? $fresh : $obj;

			$expected_p   = (int) round( (float) get_post_meta( $post_id, '_pia_grand_total', true ) * 100 );
			$received_p   = isset( $pi['amount_received'] ) ? (int) $pi['amount_received'] : (int) ( $pi['amount'] ?? 0 );
			$pi_status    = (string) ( $pi['status'] ?? '' );

			if ( 'succeeded' === $pi_status && $received_p === $expected_p ) {
				$card = pia_extract_stripe_card( $pi );
				pia_mark_order_paid(
					$post_id,
					array(
						'payment_ref' => (string) ( $pi['id'] ?? $pi_id ),
						'brand'       => $card['brand'],
						'last4'       => $card['last4'],
						'is_demo'     => false,
						'livemode'    => ! empty( $pi['livemode'] ),
					)
				);
			}
		} elseif ( 'payment_intent.payment_failed' === $type && ! in_array( $current, array( 'paid', 'demo_paid' ), true ) ) {
			// Guard against late failure webhooks from earlier attempts arriving after a successful payment.
			$err_msg = '';
			if ( isset( $obj['last_payment_error'] ) && is_array( $obj['last_payment_error'] ) && ! empty( $obj['last_payment_error']['message'] ) ) {
				$err_msg = (string) $obj['last_payment_error']['message'];
			}
			update_post_meta( $post_id, '_pia_payment_status', 'payment_failed' );
			if ( '' !== $err_msg ) {
				update_post_meta( $post_id, '_pia_last_payment_error', sanitize_text_field( $err_msg ) );
			}
		}
	}

	return new WP_REST_Response( array( 'received' => true ), 200 );
}

/**
 * Read-only Payment & Reservation Details meta box on Ticket Order edit screens.
 */
function pia_register_ticket_order_metabox(): void {
	add_meta_box(
		'pia_order_details',
		__( 'Reservation & Payment Details', 'property-investors-awards' ),
		'pia_render_ticket_order_metabox',
		'pia_ticket_order',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'pia_register_ticket_order_metabox' );

function pia_render_ticket_order_metabox( WP_Post $post ): void {
	$result   = pia_build_payment_result( $post->ID );
	$rows     = array(
		__( 'Buyer Name', 'property-investors-awards' ) => get_post_meta( $post->ID, '_pia_buyer_name', true ),
		__( 'Email', 'property-investors-awards' ) => get_post_meta( $post->ID, '_pia_email', true ),
		__( 'Phone', 'property-investors-awards' ) => get_post_meta( $post->ID, '_pia_phone', true ),
		__( 'Company', 'property-investors-awards' ) => get_post_meta( $post->ID, '_pia_company', true ),
		__( 'Guests', 'property-investors-awards' ) => $result['totalGuests'],
		__( 'Subtotal (exc. VAT)', 'property-investors-awards' ) => '£' . number_format( $result['subtotal'], 2 ),
		__( 'UK VAT (20%)', 'property-investors-awards' ) => '£' . number_format( $result['vat'], 2 ),
		__( 'Total (inc. VAT)', 'property-investors-awards' ) => '£' . number_format( $result['grandTotal'], 2 ),
		__( 'Payment Status', 'property-investors-awards' ) => $result['paymentStatus'] . ( $result['isDemo'] ? ' (Demo — no funds captured)' : '' ),
		__( 'Payment Method', 'property-investors-awards' ) => $result['paymentMethod'] === 'card' && $result['last4'] ? ucfirst( $result['brand'] ) . ' ending ' . $result['last4'] : $result['paymentMethod'],
		__( 'Payment Reference', 'property-investors-awards' ) => $result['paymentRef'],
		__( 'Paid At', 'property-investors-awards' ) => $result['paidAt'],
		__( 'Notes', 'property-investors-awards' ) => get_post_meta( $post->ID, '_pia_notes', true ),
	);

	echo '<table class="widefat striped" style="margin-bottom:16px;"><tbody>';
	foreach ( $rows as $label => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		printf(
			'<tr><th style="width:200px;">%s</th><td>%s</td></tr>',
			esc_html( $label ),
			esc_html( (string) $value )
		);
	}
	echo '</tbody></table>';

	$items = json_decode( (string) get_post_meta( $post->ID, '_pia_items', true ), true );
	if ( is_array( $items ) && ! empty( $items ) ) {
		echo '<table class="widefat striped"><thead><tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Line Total</th></tr></thead><tbody>';
		foreach ( $items as $li ) {
			if ( ! is_array( $li ) ) {
				continue;
			}
			printf(
				'<tr><td>%s</td><td>%d</td><td>£%s</td><td>£%s</td></tr>',
				esc_html( (string) ( $li['title'] ?? '' ) ),
				(int) ( $li['qty'] ?? 0 ),
				esc_html( number_format( (float) ( $li['unitPrice'] ?? 0 ), 2 ) ),
				esc_html( number_format( (float) ( $li['lineTotal'] ?? 0 ), 2 ) )
			);
		}
		echo '</tbody></table>';
	}
}

/**
 * Shortcode [pia_awards_app] so editors can mount the experience on any page.
 */
function pia_awards_shortcode(): string {
	return '<div id="root"></div>';
}
add_shortcode( 'pia_awards_app', 'pia_awards_shortcode' );
