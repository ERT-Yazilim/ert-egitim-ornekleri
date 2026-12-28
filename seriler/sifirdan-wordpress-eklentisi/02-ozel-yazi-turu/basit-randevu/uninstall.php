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

// Eklenti şu an etkin değil, WordPress taksonomimizi tanımıyor. Hizmetleri ve
// randevularla bağlarını silebilmek için kısaca kaydediyoruz.
register_taxonomy( 'br_hizmet', 'br_randevu' );

// Randevuları, hizmetleri ve bilgilerini sil. Gerçek bir eklentide bunu bir ayara
// bağlamak iyi olur: kullanıcı eklentiyi kaldırırken verisini kaybetmek istemeyebilir.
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

$basit_randevu_term_ids = get_terms(
	array(
		'taxonomy'   => 'br_hizmet',
		'hide_empty' => false, // Hiçbir randevuda kullanılmayanlar dahil.
		'fields'     => 'ids',
	)
);
foreach ( $basit_randevu_term_ids as $basit_randevu_term_id ) {
	wp_delete_term( $basit_randevu_term_id, 'br_hizmet' );
}
delete_option( 'br_hizmet_children' ); // WordPress'in hizmet hiyerarşisi için tuttuğu önbellek.
