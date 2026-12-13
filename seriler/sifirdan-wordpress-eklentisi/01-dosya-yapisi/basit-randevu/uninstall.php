<?php
/**
 * Eklenti "Sil" düğmesiyle kaldırıldığında WordPress bu dosyayı çalıştırır.
 *
 * @package Basit_Randevu
 */

// Bu sabit yoksa dosya WordPress dışından açılmıştır.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'basit_randevu_version' );
delete_option( 'basit_randevu_settings' );
