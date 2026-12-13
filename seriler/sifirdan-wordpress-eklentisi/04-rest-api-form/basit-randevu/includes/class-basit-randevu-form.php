<?php
/**
 * [basit_randevu_formu] kısa kodu.
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Basit_Randevu_Form {

	public function __construct() {
		add_shortcode( 'basit_randevu_formu', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Dosyaları kaydeder ama yüklemez; yalnız formun olduğu sayfada yüklenir.
	 */
	public function register_assets() {
		wp_register_style( 'basit-randevu-formu', BASIT_RANDEVU_URL . 'assets/randevu-formu.css', array(), BASIT_RANDEVU_VERSION );
		wp_register_script( 'basit-randevu-formu', BASIT_RANDEVU_URL . 'assets/randevu-formu.js', array(), BASIT_RANDEVU_VERSION, true );
	}

	/**
	 * Formun HTML'i.
	 *
	 * @return string
	 */
	public function render() {
		wp_enqueue_style( 'basit-randevu-formu' );
		wp_enqueue_script( 'basit-randevu-formu' );

		// JavaScript'e REST adresini ve metinleri ver.
		wp_add_inline_script(
			'basit-randevu-formu',
			'window.basitRandevu = ' . wp_json_encode(
				array(
					'api'   => esc_url_raw( rest_url( Basit_Randevu_Rest::NAMESPACE . '/' ) ),
					'metin' => array(
						'yukleniyor' => __( 'Saatler yükleniyor…', 'basit-randevu' ),
						'saatSec'    => __( 'Saat seçin', 'basit-randevu' ),
						'bosYok'     => __( 'Bu gün için boş saat yok.', 'basit-randevu' ),
						'hata'       => __( 'Bir şeyler ters gitti. Lütfen tekrar deneyin.', 'basit-randevu' ),
					),
				)
			) . ';',
			'before'
		);

		$today = wp_date( 'Y-m-d' );
		$max   = wp_date( 'Y-m-d', time() + Basit_Randevu_Slots::MAX_DAYS * DAY_IN_SECONDS );

		ob_start();
		?>
		<form class="basit-randevu-formu" novalidate>
			<p>
				<label for="br-tarih"><?php esc_html_e( 'Tarih', 'basit-randevu' ); ?></label>
				<input type="date" id="br-tarih" name="tarih" min="<?php echo esc_attr( $today ); ?>" max="<?php echo esc_attr( $max ); ?>" required>
			</p>
			<p>
				<label for="br-saat"><?php esc_html_e( 'Saat', 'basit-randevu' ); ?></label>
				<select id="br-saat" name="saat" required disabled>
					<option value=""><?php esc_html_e( 'Önce tarih seçin', 'basit-randevu' ); ?></option>
				</select>
			</p>
			<p>
				<label for="br-ad"><?php esc_html_e( 'Adınız', 'basit-randevu' ); ?></label>
				<input type="text" id="br-ad" name="ad" autocomplete="name" required>
			</p>
			<p>
				<label for="br-eposta"><?php esc_html_e( 'E-posta', 'basit-randevu' ); ?></label>
				<input type="email" id="br-eposta" name="eposta" autocomplete="email" required>
			</p>
			<p>
				<label for="br-telefon"><?php esc_html_e( 'Telefon (isteğe bağlı)', 'basit-randevu' ); ?></label>
				<input type="tel" id="br-telefon" name="telefon" autocomplete="tel">
			</p>
			<p class="br-bal-kupu" aria-hidden="true">
				<label for="br-web">Web sitesi</label>
				<input type="text" id="br-web" name="web" tabindex="-1" autocomplete="off">
			</p>
			<p><button type="submit"><?php esc_html_e( 'Randevu al', 'basit-randevu' ); ?></button></p>
			<p class="br-mesaj" role="status" aria-live="polite"></p>
		</form>
		<?php
		return ob_get_clean();
	}
}
