<?php
/**
 * Randevu yazı türü ve hizmet taksonomisi.
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Basit_Randevu_Post_Type {

	/** Yazı türü adı: en fazla 20 karakter, küçük harf, ön ekli. */
	const POST_TYPE = 'br_randevu';

	/** Hizmet taksonomisi. */
	const TAXONOMY = 'br_hizmet';

	/**
	 * Yazı türünü ve taksonomiyi kaydeder.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Randevular', 'basit-randevu' ),
					'singular_name'      => __( 'Randevu', 'basit-randevu' ),
					'add_new'            => __( 'Yeni randevu', 'basit-randevu' ),
					'add_new_item'       => __( 'Yeni randevu ekle', 'basit-randevu' ),
					'edit_item'          => __( 'Randevuyu düzenle', 'basit-randevu' ),
					'search_items'       => __( 'Randevu ara', 'basit-randevu' ),
					'not_found'          => __( 'Randevu bulunamadı.', 'basit-randevu' ),
					'not_found_in_trash' => __( 'Çöp kutusunda randevu yok.', 'basit-randevu' ),
					'menu_name'          => __( 'Randevular', 'basit-randevu' ),
				),
				// Randevular müşteri bilgisi içerir: sitede sayfası olmasın,
				// yalnız yönetim panelinde görünsün.
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-calendar-alt',
				'menu_position'   => 25,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'show_in_rest'    => false,
			)
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Hizmetler', 'basit-randevu' ),
					'singular_name' => __( 'Hizmet', 'basit-randevu' ),
					'add_new_item'  => __( 'Yeni hizmet ekle', 'basit-randevu' ),
					'search_items'  => __( 'Hizmet ara', 'basit-randevu' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'hierarchical'      => true, // Kategori gibi onay kutularıyla seçilir.
			)
		);
	}
}
