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

// Randevuları ve bilgilerini sil. Gerçek bir eklentide bunu bir ayara bağlamak
// iyi olur: kullanıcı eklentiyi kaldırırken verisini kaybetmek istemeyebilir.
$basit_randevu_ids = get_posts(
	array(
		'post_type'   => 'br_randevu',
		'post_status' => array_keys( get_post_stati() ), // Çöp kutusundakiler dahil.
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $basit_randevu_ids as $basit_randevu_id ) {
	wp_delete_post( $basit_randevu_id, true );
}
