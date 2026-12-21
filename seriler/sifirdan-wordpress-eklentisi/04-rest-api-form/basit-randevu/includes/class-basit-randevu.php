<?php
/**
 * Eklentinin ana sınıfı: parçaları bir araya getirir ve kancaları kaydeder.
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Basit_Randevu {

	/** @var Basit_Randevu|null Tek örnek. */
	private static $instance = null;

	/**
	 * Sınıfın tek örneğini döndürür; ilk çağrıda oluşturur.
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		// Yazı türü ve taksonomi her istekte init'te kaydedilir.
		add_action( 'init', array( 'Basit_Randevu_Post_Type', 'register' ) );

		// REST uç noktaları ve ön yüz formu.
		add_action( 'rest_api_init', array( 'Basit_Randevu_Rest', 'register_routes' ) );
		new Basit_Randevu_Form();

		// Randevu bilgileri kutusu yalnız yönetim panelinde gerekir.
		if ( is_admin() ) {
			new Basit_Randevu_Meta_Box();
			new Basit_Randevu_Settings();
		}
		add_filter( 'plugin_action_links_' . plugin_basename( BASIT_RANDEVU_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Çeviri dosyalarını yükler (languages/basit-randevu-tr_TR.mo gibi).
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'basit-randevu', false, dirname( plugin_basename( BASIT_RANDEVU_FILE ) ) . '/languages' );
	}

	/**
	 * Eklentiler listesinde eklentinin altına bağlantı ekler.
	 *
	 * @param string[] $links Mevcut bağlantılar.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$links[] = '<a href="https://www.ertyazilim.com" target="_blank" rel="noopener">' . esc_html__( 'Belgeler', 'basit-randevu' ) . '</a>';
		return $links;
	}
}
