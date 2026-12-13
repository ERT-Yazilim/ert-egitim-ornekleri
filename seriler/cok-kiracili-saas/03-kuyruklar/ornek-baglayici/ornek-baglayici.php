<?php
/**
 * Plugin Name:       Örnek Bağlayıcı
 * Description:       Çok kiracılı SaaS eğitim serisinin örnek bağlayıcısı. Yönetim panelinden gelen imzalı istekle bir eklentiyi günceller.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            ERT Yazılım
 * License:           GPL-2.0-or-later
 * Text Domain:       ornek-baglayici
 *
 * Kurulum: wp-config.php dosyasına panelde bu site için üretilen anahtarı ekleyin:
 *     define( 'ORNEK_BAGLAYICI_ANAHTAR', '...' );
 * Anahtar tanımlı değilse eklenti hiçbir isteği kabul etmez.
 */

defined( 'ABSPATH' ) || exit;

/** İmzanın geçerli sayıldığı süre (saniye). Saatleri birkaç dakika kayık sunucuları da kapsar. */
const ORNEK_BAGLAYICI_SURE = 300;

add_action( 'rest_api_init', 'ornek_baglayici_rotalar' );

function ornek_baglayici_rotalar(): void {
	register_rest_route(
		'ornek-baglayici/v1',
		'/eklenti-guncelle',
		array(
			'methods'             => 'POST',
			'callback'            => 'ornek_baglayici_eklenti_guncelle',
			'permission_callback' => 'ornek_baglayici_imza_dogrula',
			'args'                => array(
				'plugin' => array(
					'type'     => 'string',
					'required' => true,
					'pattern'  => '^[a-z0-9][a-z0-9_-]*$',
				),
			),
		)
	);
}

/**
 * İsteği panelin gönderdiğini doğrular.
 * İmza: HMAC-SHA256( "{zaman}.{tek kullanımlık değer}.{gövde}", anahtar ), onaltılık.
 */
function ornek_baglayici_imza_dogrula( WP_REST_Request $request ) {
	if ( ! defined( 'ORNEK_BAGLAYICI_ANAHTAR' ) || strlen( (string) ORNEK_BAGLAYICI_ANAHTAR ) < 32 ) {
		return new WP_Error( 'anahtar_yok', 'Bağlayıcı anahtarı tanımlanmamış.', array( 'status' => 503 ) );
	}

	$zaman = (string) $request->get_header( 'x-ornek-zaman' );
	$tekil = (string) $request->get_header( 'x-ornek-tekil' );
	$imza  = (string) $request->get_header( 'x-ornek-imza' );

	if ( ! ctype_digit( $zaman ) || ! preg_match( '/^[A-Za-z0-9]{16,64}$/', $tekil ) || '' === $imza
		|| abs( time() - (int) $zaman ) > ORNEK_BAGLAYICI_SURE ) {
		return new WP_Error( 'imza_gecersiz', 'İstek doğrulanamadı.', array( 'status' => 401 ) );
	}

	$beklenen = hash_hmac( 'sha256', $zaman . '.' . $tekil . '.' . $request->get_body(), ORNEK_BAGLAYICI_ANAHTAR );

	if ( ! hash_equals( $beklenen, $imza ) ) {
		return new WP_Error( 'imza_gecersiz', 'İstek doğrulanamadı.', array( 'status' => 401 ) );
	}

	// Aynı istek ikinci kez gönderilirse (tekrar saldırısı) reddet. Zaman sınırı
	// geçmiş istekler yukarıda zaten reddedildiği için kaydı o kadar tutmak yeterli.
	$anahtar = 'ornek_baglayici_' . $tekil;
	if ( get_transient( $anahtar ) ) {
		return new WP_Error( 'imza_kullanildi', 'Bu istek daha önce işlendi.', array( 'status' => 409 ) );
	}
	set_transient( $anahtar, 1, ORNEK_BAGLAYICI_SURE * 2 );

	return true;
}

/** Kısa addan (klasör adı) eklenti dosyasını bulur: "akismet" → "akismet/akismet.php". */
function ornek_baglayici_eklenti_dosyasi( string $slug ): ?string {
	foreach ( array_keys( get_plugins() ) as $dosya ) {
		if ( dirname( $dosya ) === $slug || $dosya === $slug . '.php' ) {
			return $dosya;
		}
	}

	return null;
}

function ornek_baglayici_eklenti_guncelle( WP_REST_Request $request ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	require_once ABSPATH . 'wp-includes/update.php';

	$dosya = ornek_baglayici_eklenti_dosyasi( $request['plugin'] );
	if ( null === $dosya ) {
		return new WP_Error( 'eklenti_yok', 'Bu eklenti sitede kurulu değil.', array( 'status' => 404 ) );
	}

	$eski = get_plugin_data( WP_PLUGIN_DIR . '/' . $dosya, false, false )['Version'];

	// Güncelleme bilgisini tazele; yönetim panelindeki "Güncelle" düğmesi de bunu yapar.
	wp_update_plugins();
	$guncellemeler = get_site_transient( 'update_plugins' );

	if ( empty( $guncellemeler->response[ $dosya ] ) ) {
		return array(
			'updated'     => false,
			'old_version' => $eski,
			'new_version' => $eski,
		);
	}

	// bulk_upgrade etkin eklentiyi kapatmadan günceller (WordPress'in kendi Ajax güncellemesi gibi).
	$skin     = new WP_Ajax_Upgrader_Skin();
	$upgrader = new Plugin_Upgrader( $skin );
	$sonuc    = $upgrader->bulk_upgrade( array( $dosya ) );

	if ( false === $sonuc ) {
		return new WP_Error( 'dosya_sistemi', 'Sunucu eklenti dosyalarını yazmaya izin vermiyor.', array( 'status' => 500 ) );
	}

	if ( is_wp_error( $skin->result ) ) {
		return new WP_Error( 'guncelleme_hatasi', $skin->result->get_error_message(), array( 'status' => 500 ) );
	}

	if ( $skin->get_errors()->has_errors() ) {
		return new WP_Error( 'guncelleme_hatasi', $skin->get_error_messages(), array( 'status' => 500 ) );
	}

	if ( empty( $sonuc[ $dosya ] ) || true === $sonuc[ $dosya ] ) {
		return new WP_Error( 'guncelleme_hatasi', 'Güncelleme tamamlanamadı.', array( 'status' => 500 ) );
	}

	$yeni = get_plugin_data( WP_PLUGIN_DIR . '/' . $dosya, false, false )['Version'];

	return array(
		'updated'     => true,
		'old_version' => $eski,
		'new_version' => $yeni,
	);
}
