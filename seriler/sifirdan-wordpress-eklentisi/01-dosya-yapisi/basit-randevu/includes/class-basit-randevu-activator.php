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
	}

	/**
	 * Eklenti devre dışı bırakıldığında çalışır.
	 * Veriler burada silinmez; kullanıcı eklentiyi yeniden açabilir.
	 */
	public static function deactivate() {
		// Şimdilik yapılacak bir şey yok. Zamanlanmış görevler olsaydı burada silerdik.
	}
}
