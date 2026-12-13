<?php
/**
 * REST API: /wp-json/basit-randevu/v1/...
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Basit_Randevu_Rest {

	const NAMESPACE = 'basit-randevu/v1';

	/** Bir IP adresinden saatte en fazla kaç randevu isteği kabul edilir. */
	const RATE_LIMIT = 5;

	public static function register_routes() {
		// GET /musait-saatler?tarih=2027-01-12
		register_rest_route(
			self::NAMESPACE,
			'/musait-saatler',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_slots' ),
				'permission_callback' => '__return_true', // Herkese açık: yalnız boş saatleri gösterir.
				'args'                => array(
					'tarih' => array(
						'required'          => true,
						'type'              => 'string',
						'validate_callback' => array( __CLASS__, 'validate_date' ),
					),
				),
			)
		);

		// POST /randevular
		register_rest_route(
			self::NAMESPACE,
			'/randevular',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create' ),
				'permission_callback' => '__return_true', // Ziyaretçiler de randevu alabilmeli; güvenliği aşağıda sağlıyoruz.
				'args'                => array(
					'tarih'   => array(
						'required'          => true,
						'type'              => 'string',
						'validate_callback' => array( __CLASS__, 'validate_date' ),
					),
					'saat'    => array(
						'required' => true,
						'type'     => 'string',
						'pattern'  => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
					),
					'ad'      => array(
						'required'          => true,
						'type'              => 'string',
						'minLength'         => 2,
						'maxLength'         => 100,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'eposta'  => array(
						'required' => true,
						'type'     => 'string',
						'format'   => 'email',
					),
					'telefon' => array(
						'type'              => 'string',
						'maxLength'         => 30,
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => '',
					),
					'web'     => array( // Bal küpü: gerçek kullanıcı bu gizli alanı boş bırakır.
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Tarih geçerli ve randevu alınabilir aralıkta mı?
	 *
	 * @param mixed $value Gelen değer.
	 * @return true|WP_Error
	 */
	public static function validate_date( $value ) {
		if ( ! is_string( $value ) || ! Basit_Randevu_Slots::in_range( $value ) ) {
			return new WP_Error(
				'br_gecersiz_tarih',
				/* translators: %d: gün sayısı */
				sprintf( __( 'Bugün ile %d gün sonrası arasında bir tarih seçin.', 'basit-randevu' ), Basit_Randevu_Slots::MAX_DAYS ),
				array( 'status' => 400 )
			);
		}
		return true;
	}

	/**
	 * GET /musait-saatler
	 *
	 * @param WP_REST_Request $request İstek.
	 * @return WP_REST_Response
	 */
	public static function get_slots( WP_REST_Request $request ) {
		$date = $request['tarih'];
		return rest_ensure_response(
			array(
				'tarih'   => $date,
				'saatler' => Basit_Randevu_Slots::available( $date ),
			)
		);
	}

	/**
	 * POST /randevular
	 *
	 * @param WP_REST_Request $request İstek.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create( WP_REST_Request $request ) {
		// 1. Bal küpü doluysa bu bir bottur.
		if ( '' !== trim( (string) $request['web'] ) ) {
			return new WP_Error( 'br_reddedildi', __( 'İstek reddedildi.', 'basit-randevu' ), array( 'status' => 400 ) );
		}

		// 2. Aynı adresten çok fazla istek geldiyse bekletelim.
		$key   = 'br_limit_' . md5( self::client_ip() );
		$count = (int) get_transient( $key );
		if ( $count >= self::RATE_LIMIT ) {
			return new WP_Error( 'br_cok_istek', __( 'Çok fazla deneme yapıldı. Lütfen bir süre sonra tekrar deneyin.', 'basit-randevu' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		$date = $request['tarih'];
		$time = $request['saat'];

		// 3. Çakışma kontrolü: saat hâlâ boş mu?
		if ( ! in_array( $time, Basit_Randevu_Slots::available( $date ), true ) ) {
			return new WP_Error( 'br_saat_dolu', __( 'Bu saat dolu ya da artık seçilemiyor. Lütfen başka bir saat seçin.', 'basit-randevu' ), array( 'status' => 409 ) );
		}

		// 4. Randevuyu kaydet.
		$name  = $request['ad'];
		$email = sanitize_email( $request['eposta'] );

		$post_id = wp_insert_post(
			array(
				'post_type'   => Basit_Randevu_Post_Type::POST_TYPE,
				'post_status' => 'publish',
				/* translators: 1: ad, 2: tarih, 3: saat */
				'post_title'  => sprintf( __( '%1$s – %2$s %3$s', 'basit-randevu' ), $name, $date, $time ),
				'meta_input'  => array(
					'_br_tarih'   => $date,
					'_br_saat'    => $time,
					'_br_ad'      => $name,
					'_br_eposta'  => $email,
					'_br_telefon' => preg_replace( '/[^0-9+\s()-]/', '', $request['telefon'] ),
					'_br_durum'   => 'beklemede',
				),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return new WP_Error( 'br_kayit_hatasi', __( 'Randevu kaydedilemedi. Lütfen tekrar deneyin.', 'basit-randevu' ), array( 'status' => 500 ) );
		}

		self::notify( $post_id, $name, $email, $date, $time );

		$response = rest_ensure_response(
			array(
				'mesaj' => sprintf(
					/* translators: 1: tarih, 2: saat */
					__( 'Randevu isteğiniz alındı: %1$s, saat %2$s. Onaylandığında size haber vereceğiz.', 'basit-randevu' ),
					date_i18n( get_option( 'date_format' ), strtotime( $date ) ),
					$time
				),
			)
		);
		$response->set_status( 201 );
		return $response;
	}

	/**
	 * Site yöneticisine yeni randevu e-postası gönderir.
	 */
	private static function notify( $post_id, $name, $email, $date, $time ) {
		$settings = Basit_Randevu_Settings::get();
		$to       = $settings['eposta'] ?: get_option( 'admin_email' );

		$subject = sprintf(
			/* translators: %s: site adı */
			__( '[%s] Yeni randevu isteği', 'basit-randevu' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);
		$body = sprintf(
			/* translators: 1: ad, 2: e-posta, 3: tarih, 4: saat, 5: düzenleme bağlantısı */
			__( "Ad: %1\$s\nE-posta: %2\$s\nTarih: %3\$s %4\$s\n\nRandevuyu görmek için: %5\$s", 'basit-randevu' ),
			$name,
			$email,
			$date,
			$time,
			admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' )
		);

		wp_mail( $to, $subject, $body, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );
	}

	/**
	 * İstek yapan IP adresi. Vekil sunucu başlıklarına (X-Forwarded-For) güvenmiyoruz,
	 * çünkü ziyaretçi onları istediği gibi yazabilir.
	 *
	 * @return string
	 */
	private static function client_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}
}
