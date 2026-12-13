<?php
/**
 * Plugin Name:       Eğitim Blokları
 * Description:       ertyazilim.com Gutenberg blok geliştirme serisinin örnek eklentisi.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            ERT Yazılım
 * License:           GPL-2.0-or-later
 * Text Domain:       egitim-bloklari
 */

defined( 'ABSPATH' ) || exit;

/**
 * Blokları kaydeder.
 *
 * register_block_type() klasördeki block.json dosyasını okur; betikleri, stilleri
 * ve özellikleri oradan alır. Klasör "build" çünkü tarayıcının çalıştıracağı
 * derlenmiş dosyalar orada (kaynak kod "src" klasöründe).
 */
function egitim_bloklari_register() {
	register_block_type( __DIR__ . '/build/bilgi-kutusu' );
}
add_action( 'init', 'egitim_bloklari_register' );
