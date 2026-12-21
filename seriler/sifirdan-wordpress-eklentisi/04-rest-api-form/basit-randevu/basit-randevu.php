<?php
/**
 * Plugin Name:       Basit Randevu
 * Plugin URI:        https://github.com/ERT-Yazilim/ert-egitim-ornekleri
 * Description:       "Sıfırdan WordPress Eklentisi" eğitim serisinin örnek randevu eklentisi.
 * Version:           0.4.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ERT Yazılım
 * Author URI:        https://www.ertyazilim.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       basit-randevu
 * Domain Path:       /languages
 */

// Dosya doğrudan açılırsa (WordPress yüklenmeden) hiçbir şey yapma.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Eklentinin her yerde kullanacağımız sabitleri.
define( 'BASIT_RANDEVU_VERSION', '0.4.0' );
define( 'BASIT_RANDEVU_FILE', __FILE__ );
define( 'BASIT_RANDEVU_DIR', plugin_dir_path( __FILE__ ) );
define( 'BASIT_RANDEVU_URL', plugin_dir_url( __FILE__ ) );

require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu-activator.php';
require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu-post-type.php';
require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu-meta-box.php';
require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu-settings.php';
require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu-slots.php';
require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu-rest.php';
require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu-form.php';
require_once BASIT_RANDEVU_DIR . 'includes/class-basit-randevu.php';

// Etkinleştirme ve devre dışı bırakma kancaları ana dosyada kaydedilmeli.
register_activation_hook( __FILE__, array( 'Basit_Randevu_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Basit_Randevu_Activator', 'deactivate' ) );

// Tüm eklentiler yüklendikten sonra eklentimizi başlat.
add_action( 'plugins_loaded', array( 'Basit_Randevu', 'instance' ) );
