<?php
/**
 * Bir gün için boş randevu saatlerini hesaplar.
 *
 * @package Basit_Randevu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Basit_Randevu_Slots {

	/** Bugünden en fazla kaç gün sonrasına randevu alınabilir. */
	const MAX_DAYS = 60;

	/**
	 * Tarih randevu alınabilecek aralıkta mı? (Geçmiş değil, çok ileri değil.)
	 *
	 * @param string $date YYYY-AA-GG.
	 * @return bool
	 */
	public static function in_range( $date ) {
		if ( ! Basit_Randevu_Meta_Box::valid_date( $date ) ) {
			return false;
		}
		$tz    = wp_timezone();
		$day   = new DateTimeImmutable( $date, $tz );
		$today = new DateTimeImmutable( 'today', $tz );
		return $day >= $today && $day <= $today->modify( '+' . self::MAX_DAYS . ' days' );
	}

	/**
	 * Ayarlara göre o günün tüm saatleri (doluluğa bakmadan).
	 *
	 * @param string $date YYYY-AA-GG.
	 * @return string[] Örnek: [ '09:00', '09:30', ... ]
	 */
	public static function all( $date ) {
		$s   = Basit_Randevu_Settings::get();
		$tz  = wp_timezone();
		$day = new DateTimeImmutable( $date, $tz );

		// Çalışma günü değilse boş liste. (N: 1 = Pazartesi … 7 = Pazar)
		if ( ! in_array( (int) $day->format( 'N' ), array_map( 'intval', (array) $s['gunler'] ), true ) ) {
			return array();
		}

		$step  = (int) $s['sure'] * MINUTE_IN_SECONDS;
		$start = new DateTimeImmutable( $date . ' ' . $s['baslangic'], $tz );
		$end   = new DateTimeImmutable( $date . ' ' . $s['bitis'], $tz );
		$now   = new DateTimeImmutable( 'now', $tz );
		$slots = array();

		// Randevu, bitiş saatini aşmayacak şekilde sığmalı.
		for ( $t = $start; $t->getTimestamp() + $step <= $end->getTimestamp(); $t = $t->modify( '+' . (int) $s['sure'] . ' minutes' ) ) {
			if ( $t > $now ) { // Bugünün geçmiş saatlerini atla.
				$slots[] = $t->format( 'H:i' );
			}
		}
		return $slots;
	}

	/**
	 * O gün dolu olan saatler (iptal edilenler hariç).
	 *
	 * @param string $date YYYY-AA-GG.
	 * @return string[]
	 */
	public static function booked( $date ) {
		$ids = get_posts(
			array(
				'post_type'      => Basit_Randevu_Post_Type::POST_TYPE,
				'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'   => '_br_tarih',
						'value' => $date,
					),
					array(
						'key'     => '_br_durum',
						'value'   => 'iptal',
						'compare' => '!=',
					),
				),
			)
		);

		$times = array();
		foreach ( $ids as $id ) {
			$times[] = (string) get_post_meta( $id, '_br_saat', true );
		}
		return $times;
	}

	/**
	 * O günün boş saatleri.
	 *
	 * @param string $date YYYY-AA-GG.
	 * @return string[]
	 */
	public static function available( $date ) {
		return array_values( array_diff( self::all( $date ), self::booked( $date ) ) );
	}
}
