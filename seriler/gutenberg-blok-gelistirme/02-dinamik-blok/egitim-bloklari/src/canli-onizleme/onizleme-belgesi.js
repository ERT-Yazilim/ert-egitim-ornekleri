/**
 * Önizleme çerçevesine konacak küçük HTML belgesini kurar.
 * PHP tarafındaki egitim_canli_onizleme_belgesi() ile aynı işi yapar,
 * böylece düzenleyicide gördüğünüz sitede gördüğünüzle aynı olur.
 *
 * @param {string} html Kullanıcının yazdığı HTML.
 * @param {string} css  Kullanıcının yazdığı CSS.
 * @return {string} Tam HTML belgesi.
 */
export default function onizlemeBelgesi( html, css ) {
	return (
		'<!doctype html><html><head><meta charset="utf-8">' +
		'<style>body{margin:0;padding:1rem;font-family:system-ui,sans-serif}</style>' +
		'<style>' +
		css +
		'</style></head><body>' +
		html +
		'</body></html>'
	);
}
