import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
} from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';

export default function Edit( { attributes, setAttributes } ) {
	const { title, content, showIcon } = attributes;

	// useBlockProps: bloğun sınıflarını (seçilen stil dahil) ve
	// düzenleyicinin ihtiyaç duyduğu özellikleri dış kutuya ekler.
	const blockProps = useBlockProps( {
		className: showIcon ? 'has-icon' : undefined,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Ayarlar', 'egitim-bloklari' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Simgeyi göster', 'egitim-bloklari' ) }
						checked={ showIcon }
						onChange={ ( value ) =>
							setAttributes( { showIcon: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<RichText
					tagName="p"
					className="wp-block-egitim-bilgi-kutusu__baslik"
					value={ title }
					onChange={ ( value ) => setAttributes( { title: value } ) }
					placeholder={ __( 'Başlık', 'egitim-bloklari' ) }
					allowedFormats={ [] }
				/>
				<RichText
					tagName="div"
					className="wp-block-egitim-bilgi-kutusu__icerik"
					value={ content }
					onChange={ ( value ) =>
						setAttributes( { content: value } )
					}
					placeholder={ __( 'Kutunun içeriği…', 'egitim-bloklari' ) }
					allowedFormats={ [
						'core/bold',
						'core/italic',
						'core/link',
						'core/code',
					] }
				/>
			</div>
		</>
	);
}
