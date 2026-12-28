<?php
/**
 * Etkinleştirme ve devre dışı bırakma işlemleri.
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Basit_Randevu_Activator {

	/**
	 * Eklenti etkinleştirildiğinde bir kez çalışır.
	 */
	public static function activate() {
		// Kurulu sürümü kaydet; ileride güncelleme adımları için kullanacağız.
		update_option( 'basit_randevu_version', BASIT_RANDEVU_VERSION );

		// Ayarlar daha önce yoksa varsayılanları yaz. add_option mevcut değeri ezmez.
		add_option(
			'basit_randevu_settings',
			array(
				'baslangic' => '09:00',
				'bitis'     => '18:00',
				'sure'      => 30,
			)
		);

		// Yazı türünü kaydedip bağlantı kurallarını yenile. Böylece yazı türü
		// herkese açık yapılırsa adresleri 404 vermez.
		Basit_Randevu_Post_Type::register();
		flush_rewrite_rules();
	}

	/**
	 * Eklenti devre dışı bırakıldığında çalışır.
	 * Veriler burada silinmez; kullanıcı eklentiyi yeniden açabilir.
	 */
	public static function deactivate() {
		// Yazı türü bu istekte hâlâ kayıtlı. Önce kaydını silmezsek
		// flush_rewrite_rules() onun kurallarını yeniden yazar.
		unregister_taxonomy( Basit_Randevu_Post_Type::TAXONOMY );
		unregister_post_type( Basit_Randevu_Post_Type::POST_TYPE );
		flush_rewrite_rules();
	}
}
