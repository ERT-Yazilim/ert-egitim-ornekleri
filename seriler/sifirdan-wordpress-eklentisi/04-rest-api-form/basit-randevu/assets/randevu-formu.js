/* global basitRandevu */
( function () {
	'use strict';

	document.querySelectorAll( '.basit-randevu-formu' ).forEach( function ( form ) {
		var tarih = form.querySelector( '[name="tarih"]' );
		var saat = form.querySelector( '[name="saat"]' );
		var mesaj = form.querySelector( '.br-mesaj' );
		var dugme = form.querySelector( 'button[type="submit"]' );

		function yaz( metin, hata ) {
			mesaj.textContent = metin;
			mesaj.classList.toggle( 'br-hata', !! hata );
		}

		function secenek( deger, metin ) {
			var o = document.createElement( 'option' );
			o.value = deger;
			o.textContent = metin;
			return o;
		}

		// Tarih değişince o günün boş saatlerini getir.
		function saatleriGetir() {
			saat.disabled = true;
			saat.replaceChildren( secenek( '', basitRandevu.metin.yukleniyor ) );
			yaz( '' );

			fetch( basitRandevu.api + 'musait-saatler?tarih=' + encodeURIComponent( tarih.value ) )
				.then( function ( r ) {
					return r.json().then( function ( veri ) {
						if ( ! r.ok ) {
							throw new Error( veri.message || basitRandevu.metin.hata );
						}
						return veri;
					} );
				} )
				.then( function ( veri ) {
					if ( ! veri.saatler.length ) {
						saat.replaceChildren( secenek( '', basitRandevu.metin.bosYok ) );
						return;
					}
					saat.replaceChildren( secenek( '', basitRandevu.metin.saatSec ) );
					veri.saatler.forEach( function ( s ) {
						saat.appendChild( secenek( s, s ) );
					} );
					saat.disabled = false;
				} )
				.catch( function ( e ) {
					saat.replaceChildren( secenek( '', '—' ) );
					yaz( e.message, true );
				} );
		}

		tarih.addEventListener( 'change', function () {
			if ( tarih.value ) {
				saatleriGetir();
			}
		} );

		form.addEventListener( 'submit', function ( olay ) {
			olay.preventDefault();
			if ( ! form.reportValidity() ) {
				return;
			}

			var veri = Object.fromEntries( new FormData( form ) );
			dugme.disabled = true;
			yaz( '' );

			fetch( basitRandevu.api + 'randevular', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( veri ),
			} )
				.then( function ( r ) {
					return r.json().then( function ( cevap ) {
						if ( ! r.ok ) {
							// 409: saat bu arada doldu. Listeyi yenile.
							if ( 409 === r.status ) {
								saatleriGetir();
							}
							throw new Error( cevap.message || basitRandevu.metin.hata );
						}
						return cevap;
					} );
				} )
				.then( function ( cevap ) {
					form.reset();
					saat.disabled = true;
					yaz( cevap.mesaj );
				} )
				.catch( function ( e ) {
					yaz( e.message, true );
				} )
				.finally( function () {
					dugme.disabled = false;
				} );
		} );
	} );
}() );
