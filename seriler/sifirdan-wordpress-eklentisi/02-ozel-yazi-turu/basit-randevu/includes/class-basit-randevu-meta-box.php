<?php
/**
 * Randevu düzenleme ekranındaki "Randevu bilgileri" kutusu ve liste sütunları.
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Basit_Randevu_Meta_Box {

	const NONCE_ACTION = 'basit_randevu_kaydet';
	const NONCE_NAME   = 'basit_randevu_nonce';

	public function __construct() {
		add_action( 'add_meta_boxes_' . Basit_Randevu_Post_Type::POST_TYPE, array( $this, 'add' ) );
		add_action( 'save_post_' . Basit_Randevu_Post_Type::POST_TYPE, array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_' . Basit_Randevu_Post_Type::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . Basit_Randevu_Post_Type::POST_TYPE . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
	}

	/**
	 * Randevu durumları: kayıt değeri => görünen ad.
	 *
	 * @return array<string,string>
	 */
	public static function statuses() {
		return array(
			'beklemede' => __( 'Beklemede', 'basit-randevu' ),
			'onaylandi' => __( 'Onaylandı', 'basit-randevu' ),
			'iptal'     => __( 'İptal', 'basit-randevu' ),
		);
	}

	public function add() {
		add_meta_box(
			'basit_randevu_bilgiler',
			__( 'Randevu bilgileri', 'basit-randevu' ),
			array( $this, 'render' ),
			Basit_Randevu_Post_Type::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Kutunun içeriği. Her değer ekrana basılmadan önce kaçışlanır (esc_attr).
	 *
	 * @param WP_Post $post Düzenlenen randevu.
	 */
	public function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$tarih  = get_post_meta( $post->ID, '_br_tarih', true );
		$saat   = get_post_meta( $post->ID, '_br_saat', true );
		$ad     = get_post_meta( $post->ID, '_br_ad', true );
		$eposta = get_post_meta( $post->ID, '_br_eposta', true );
		$tel    = get_post_meta( $post->ID, '_br_telefon', true );
		$durum  = get_post_meta( $post->ID, '_br_durum', true ) ?: 'beklemede';
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="br_tarih"><?php esc_html_e( 'Tarih', 'basit-randevu' ); ?></label></th>
				<td><input type="date" id="br_tarih" name="br_tarih" value="<?php echo esc_attr( $tarih ); ?>" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="br_saat"><?php esc_html_e( 'Saat', 'basit-randevu' ); ?></label></th>
				<td><input type="time" id="br_saat" name="br_saat" value="<?php echo esc_attr( $saat ); ?>" step="300" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="br_ad"><?php esc_html_e( 'Müşteri adı', 'basit-randevu' ); ?></label></th>
				<td><input type="text" id="br_ad" name="br_ad" value="<?php echo esc_attr( $ad ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th scope="row"><label for="br_eposta"><?php esc_html_e( 'E-posta', 'basit-randevu' ); ?></label></th>
				<td><input type="email" id="br_eposta" name="br_eposta" value="<?php echo esc_attr( $eposta ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th scope="row"><label for="br_telefon"><?php esc_html_e( 'Telefon', 'basit-randevu' ); ?></label></th>
				<td><input type="tel" id="br_telefon" name="br_telefon" value="<?php echo esc_attr( $tel ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="br_durum"><?php esc_html_e( 'Durum', 'basit-randevu' ); ?></label></th>
				<td>
					<select id="br_durum" name="br_durum">
						<?php foreach ( self::statuses() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $durum, $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Kutudaki bilgileri kaydeder.
	 *
	 * @param int     $post_id Randevu kimliği.
	 * @param WP_Post $post    Randevu.
	 */
	public function save( $post_id, $post ) {
		// 1. İstek bu formdan mı geliyor? Nonce yoksa ya da geçersizse dur.
		if ( ! isset( $_POST[ self::NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		// 2. Otomatik kayıtta formun tamamı gelmez; dokunma.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// 3. Kullanıcı bu randevuyu düzenleyebiliyor mu?
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// 4. Her alanı türüne göre temizle ve doğrula.
		$tarih = isset( $_POST['br_tarih'] ) ? sanitize_text_field( wp_unslash( $_POST['br_tarih'] ) ) : '';
		$saat  = isset( $_POST['br_saat'] ) ? sanitize_text_field( wp_unslash( $_POST['br_saat'] ) ) : '';
		$durum = isset( $_POST['br_durum'] ) ? sanitize_key( wp_unslash( $_POST['br_durum'] ) ) : 'beklemede';

		$data = array(
			'_br_tarih'   => self::valid_date( $tarih ) ? $tarih : '',
			'_br_saat'    => preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $saat ) ? $saat : '',
			'_br_ad'      => isset( $_POST['br_ad'] ) ? sanitize_text_field( wp_unslash( $_POST['br_ad'] ) ) : '',
			'_br_eposta'  => isset( $_POST['br_eposta'] ) ? sanitize_email( wp_unslash( $_POST['br_eposta'] ) ) : '',
			'_br_telefon' => isset( $_POST['br_telefon'] ) ? preg_replace( '/[^0-9+\s()-]/', '', wp_unslash( $_POST['br_telefon'] ) ) : '',
			'_br_durum'   => array_key_exists( $durum, self::statuses() ) ? $durum : 'beklemede',
		);

		foreach ( $data as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}
	}

	/**
	 * YYYY-AA-GG biçiminde geçerli bir tarih mi?
	 *
	 * @param string $date Tarih.
	 * @return bool
	 */
	public static function valid_date( $date ) {
		$d = DateTime::createFromFormat( 'Y-m-d', $date );
		return $d && $d->format( 'Y-m-d' ) === $date;
	}

	/**
	 * Randevu listesine Tarih, Saat ve Durum sütunlarını ekler.
	 *
	 * @param string[] $columns Mevcut sütunlar.
	 * @return string[]
	 */
	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['br_zaman'] = __( 'Tarih ve saat', 'basit-randevu' );
				$new['br_durum'] = __( 'Durum', 'basit-randevu' );
			}
		}
		return $new;
	}

	/**
	 * Eklediğimiz sütunların içeriği.
	 *
	 * @param string $column  Sütun adı.
	 * @param int    $post_id Randevu kimliği.
	 */
	public function column( $column, $post_id ) {
		if ( 'br_zaman' === $column ) {
			$tarih = get_post_meta( $post_id, '_br_tarih', true );
			$saat  = get_post_meta( $post_id, '_br_saat', true );
			echo esc_html( $tarih ? date_i18n( get_option( 'date_format' ), strtotime( $tarih ) ) . ' ' . $saat : '—' );
		} elseif ( 'br_durum' === $column ) {
			$statuses = self::statuses();
			$durum    = get_post_meta( $post_id, '_br_durum', true ) ?: 'beklemede';
			echo esc_html( $statuses[ $durum ] ?? $durum );
		}
	}
}
