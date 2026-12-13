<?php
/**
 * Plugin Name:       Eğitim Blokları
 * Description:       ertyazilim.com Gutenberg blok geliştirme serisinin örnek eklentisi.
 * Version:           0.2.0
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

	// Dinamik blok: HTML'i her sayfa açılışında PHP üretir.
	register_block_type(
		__DIR__ . '/build/canli-onizleme',
		array(
			'render_callback' => 'egitim_canli_onizleme_render',
		)
	);
}
add_action( 'init', 'egitim_bloklari_register' );

/**
 * Önizleme çerçevesine konacak HTML belgesini kurar.
 * JavaScript tarafındaki onizlemeBelgesi() ile aynı işi yapar.
 *
 * @param string $html Kullanıcının yazdığı HTML.
 * @param string $css  Kullanıcının yazdığı CSS.
 * @return string
 */
function egitim_canli_onizleme_belgesi( $html, $css ) {
	return '<!doctype html><html><head><meta charset="utf-8">'
		. '<style>body{margin:0;padding:1rem;font-family:system-ui,sans-serif}</style>'
		. '<style>' . $css . '</style></head><body>'
		. $html
		. '</body></html>';
}

/**
 * Canlı Önizleme bloğunun sitedeki HTML'ini üretir.
 *
 * @param array $attributes Blok özellikleri (block.json'daki varsayılanlarla doldurulmuş).
 * @return string
 */
function egitim_canli_onizleme_render( $attributes ) {
	$html   = isset( $attributes['html'] ) ? (string) $attributes['html'] : '';
	$css    = isset( $attributes['css'] ) ? (string) $attributes['css'] : '';
	$height = isset( $attributes['height'] ) ? absint( $attributes['height'] ) : 240;
	$height = min( 1200, max( 80, $height ) );

	if ( '' === trim( $html ) ) {
		return '';
	}

	// Belgenin tamamı srcdoc özelliğine kaçışlanarak girer: tırnak ve < işaretleri
	// zararsız hale gelir, içerik çerçevenin dışına taşamaz. sandbox="" ise
	// çerçevede betik, form ve açılır pencereyi kapatır, sayfayı ayrı bir köken yapar.
	$iframe = sprintf(
		'<iframe class="egitim-canli-onizleme__cerceve" title="%1$s" sandbox="" loading="lazy" style="height:%2$dpx" srcdoc="%3$s"></iframe>',
		esc_attr__( 'Canlı önizleme', 'egitim-bloklari' ),
		$height,
		esc_attr( egitim_canli_onizleme_belgesi( $html, $css ) )
	);

	$kaynak = '<details class="egitim-canli-onizleme__kaynak"><summary>'
		. esc_html__( 'Kodu göster', 'egitim-bloklari' )
		. '</summary><pre><code>' . esc_html( $html ) . '</code></pre>';
	if ( '' !== trim( $css ) ) {
		$kaynak .= '<pre><code>' . esc_html( $css ) . '</code></pre>';
	}
	$kaynak .= '</details>';

	// get_block_wrapper_attributes(): wp-block-egitim-canli-onizleme sınıfı ve
	// kenar boşluğu gibi "supports" ayarlarından gelen stiller.
	return sprintf(
		'<div %1$s>%2$s%3$s</div>',
		get_block_wrapper_attributes(),
		$iframe,
		$kaynak
	);
}
