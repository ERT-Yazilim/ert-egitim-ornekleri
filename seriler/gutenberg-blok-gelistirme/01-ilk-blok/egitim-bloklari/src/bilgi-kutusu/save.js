import { useBlockProps, RichText } from '@wordpress/block-editor';

// save, yazı kaydedilirken veritabanına yazılacak HTML'i üretir.
// Düzenleyici her açılışta bunu yeniden çalıştırıp kayıttakiyle karşılaştırır;
// farklıysa "Bu blok beklenmeyen veya geçersiz içerik içeriyor" uyarısı çıkar.
export default function save( { attributes } ) {
	const { title, content, showIcon } = attributes;

	const blockProps = useBlockProps.save( {
		className: showIcon ? 'has-icon' : undefined,
	} );

	return (
		<div { ...blockProps }>
			{ title && (
				<RichText.Content
					tagName="p"
					className="wp-block-egitim-bilgi-kutusu__baslik"
					value={ title }
				/>
			) }
			<RichText.Content
				tagName="div"
				className="wp-block-egitim-bilgi-kutusu__icerik"
				value={ content }
			/>
		</div>
	);
}
