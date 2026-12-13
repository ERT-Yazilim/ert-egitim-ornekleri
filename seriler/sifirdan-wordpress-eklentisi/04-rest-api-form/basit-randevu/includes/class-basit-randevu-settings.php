<?php
/**
 * Randevular → Ayarlar sayfası (Settings API).
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Basit_Randevu_Settings {

	/** Tüm ayarlar tek bir seçenekte, dizi olarak saklanır. */
	const OPTION = 'basit_randevu_settings';

	/** Ayar grubu ve sayfa kimliği. */
	const GROUP = 'basit_randevu';
	const PAGE  = 'basit-randevu-ayarlar';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Varsayılan değerler.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'baslangic' => '09:00',
			'bitis'     => '18:00',
			'sure'      => 30,
			'gunler'    => array( 1, 2, 3, 4, 5 ), // Pazartesi–Cuma (1 = Pazartesi, 7 = Pazar).
			'eposta'    => '',
		);
	}

	/**
	 * Kayıtlı ayarları, eksik anahtarları varsayılanla doldurarak döndürür.
	 * Eklentinin her yerinde ayarları bu fonksiyonla okuyacağız.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Randevular menüsünün altına "Ayarlar" sayfasını ekler.
	 */
	public function menu() {
		add_submenu_page(
			'edit.php?post_type=' . Basit_Randevu_Post_Type::POST_TYPE,
			__( 'Randevu ayarları', 'basit-randevu' ),
			__( 'Ayarlar', 'basit-randevu' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Ayarı, bölümü ve alanları kaydeder.
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section(
			'basit_randevu_calisma',
			__( 'Çalışma düzeni', 'basit-randevu' ),
			function () {
				echo '<p>' . esc_html__( 'Randevu formu yalnız bu gün ve saatlerdeki boşlukları gösterir.', 'basit-randevu' ) . '</p>';
			},
			self::PAGE
		);

		add_settings_field( 'baslangic', __( 'Çalışma saatleri', 'basit-randevu' ), array( $this, 'field_hours' ), self::PAGE, 'basit_randevu_calisma' );
		add_settings_field( 'sure', __( 'Randevu süresi', 'basit-randevu' ), array( $this, 'field_duration' ), self::PAGE, 'basit_randevu_calisma', array( 'label_for' => 'br_sure' ) );
		add_settings_field( 'gunler', __( 'Çalışma günleri', 'basit-randevu' ), array( $this, 'field_days' ), self::PAGE, 'basit_randevu_calisma' );

		add_settings_section( 'basit_randevu_bildirim', __( 'Bildirim', 'basit-randevu' ), '__return_false', self::PAGE );
		add_settings_field( 'eposta', __( 'Bildirim e-postası', 'basit-randevu' ), array( $this, 'field_email' ), self::PAGE, 'basit_randevu_bildirim', array( 'label_for' => 'br_eposta' ) );
	}

	/**
	 * Sayfanın kendisi. settings_fields() gizli alanları ve nonce'u basar,
	 * form options.php'ye gider ve WordPress kaydı kendisi yapar.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php settings_errors(); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public function field_hours() {
		$s = self::get();
		printf(
			'<input type="time" name="%1$s[baslangic]" value="%2$s" aria-label="%3$s"> – <input type="time" name="%1$s[bitis]" value="%4$s" aria-label="%5$s">',
			esc_attr( self::OPTION ),
			esc_attr( $s['baslangic'] ),
			esc_attr__( 'Başlangıç', 'basit-randevu' ),
			esc_attr( $s['bitis'] ),
			esc_attr__( 'Bitiş', 'basit-randevu' )
		);
	}

	public function field_duration() {
		$s = self::get();
		echo '<select id="br_sure" name="' . esc_attr( self::OPTION ) . '[sure]">';
		foreach ( array( 15, 30, 45, 60 ) as $minutes ) {
			/* translators: %d: dakika */
			printf( '<option value="%1$d" %2$s>%3$s</option>', (int) $minutes, selected( (int) $s['sure'], $minutes, false ), esc_html( sprintf( __( '%d dakika', 'basit-randevu' ), $minutes ) ) );
		}
		echo '</select>';
	}

	public function field_days() {
		$s    = self::get();
		$days = array(
			1 => __( 'Pazartesi', 'basit-randevu' ),
			2 => __( 'Salı', 'basit-randevu' ),
			3 => __( 'Çarşamba', 'basit-randevu' ),
			4 => __( 'Perşembe', 'basit-randevu' ),
			5 => __( 'Cuma', 'basit-randevu' ),
			6 => __( 'Cumartesi', 'basit-randevu' ),
			7 => __( 'Pazar', 'basit-randevu' ),
		);
		echo '<fieldset>';
		foreach ( $days as $num => $label ) {
			printf(
				'<label style="margin-right:12px"><input type="checkbox" name="%1$s[gunler][]" value="%2$d" %3$s> %4$s</label>',
				esc_attr( self::OPTION ),
				(int) $num,
				checked( in_array( $num, array_map( 'intval', (array) $s['gunler'] ), true ), true, false ),
				esc_html( $label )
			);
		}
		echo '</fieldset>';
	}

	public function field_email() {
		$s = self::get();
		printf(
			'<input type="email" id="br_eposta" name="%1$s[eposta]" value="%2$s" class="regular-text" placeholder="%3$s"><p class="description">%4$s</p>',
			esc_attr( self::OPTION ),
			esc_attr( $s['eposta'] ),
			esc_attr( get_option( 'admin_email' ) ),
			esc_html__( 'Boş bırakılırsa sitenin yönetici e-postası kullanılır.', 'basit-randevu' )
		);
	}

	/**
	 * Formdan gelen değerleri doğrular. Hatalı bir değerde eski değer korunur
	 * ve sayfanın üstünde hata gösterilir.
	 *
	 * @param mixed $input Formdan gelen dizi.
	 * @return array Kaydedilecek dizi.
	 */
	public function sanitize( $input ) {
		$old   = self::get();
		$input = is_array( $input ) ? $input : array();
		$clean = $old;

		$time = '/^([01]\d|2[0-3]):[0-5]\d$/';
		$from = isset( $input['baslangic'] ) ? sanitize_text_field( $input['baslangic'] ) : '';
		$to   = isset( $input['bitis'] ) ? sanitize_text_field( $input['bitis'] ) : '';

		if ( preg_match( $time, $from ) && preg_match( $time, $to ) && $from < $to ) {
			$clean['baslangic'] = $from;
			$clean['bitis']     = $to;
		} else {
			add_settings_error( self::OPTION, 'saat', __( 'Çalışma saatleri geçersiz: bitiş saati başlangıçtan sonra olmalı. Eski saatler korundu.', 'basit-randevu' ) );
		}

		$sure           = isset( $input['sure'] ) ? absint( $input['sure'] ) : 0;
		$clean['sure'] = in_array( $sure, array( 15, 30, 45, 60 ), true ) ? $sure : $old['sure'];

		$gunler = isset( $input['gunler'] ) ? array_map( 'absint', (array) $input['gunler'] ) : array();
		$gunler = array_values( array_unique( array_filter( $gunler, fn( $d ) => $d >= 1 && $d <= 7 ) ) );
		if ( $gunler ) {
			sort( $gunler );
			$clean['gunler'] = $gunler;
		} else {
			add_settings_error( self::OPTION, 'gunler', __( 'En az bir çalışma günü seçin. Eski günler korundu.', 'basit-randevu' ) );
		}

		$eposta = isset( $input['eposta'] ) ? sanitize_email( $input['eposta'] ) : '';
		if ( '' === $eposta || is_email( $eposta ) ) {
			$clean['eposta'] = $eposta;
		} else {
			add_settings_error( self::OPTION, 'eposta', __( 'E-posta adresi geçersiz.', 'basit-randevu' ) );
		}

		return $clean;
	}
}
