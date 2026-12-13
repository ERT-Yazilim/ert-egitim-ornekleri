import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	TextareaControl,
} from '@wordpress/components';

import onizlemeBelgesi from './onizleme-belgesi';

export default function Edit( { attributes, setAttributes } ) {
	const { html, css, height } = attributes;
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Önizleme', 'egitim-bloklari' ) }>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Yükseklik (px)', 'egitim-bloklari' ) }
						value={ height }
						onChange={ ( value ) =>
							setAttributes( { height: value ?? 240 } )
						}
						min={ 80 }
						max={ 1200 }
						step={ 10 }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<TextareaControl
					__nextHasNoMarginBottom
					label="HTML"
					value={ html }
					onChange={ ( value ) => setAttributes( { html: value } ) }
					rows={ 6 }
					className="egitim-canli-onizleme__kod"
				/>
				<TextareaControl
					__nextHasNoMarginBottom
					label="CSS"
					value={ css }
					onChange={ ( value ) => setAttributes( { css: value } ) }
					rows={ 4 }
					className="egitim-canli-onizleme__kod"
				/>
				{ html.trim() ? (
					<iframe
						className="egitim-canli-onizleme__cerceve"
						title={ __( 'Canlı önizleme', 'egitim-bloklari' ) }
						sandbox=""
						srcDoc={ onizlemeBelgesi( html, css ) }
						style={ { height } }
					/>
				) : (
					<p className="egitim-canli-onizleme__bos">
						{ __( 'Önizleme için HTML yazın.', 'egitim-bloklari' ) }
					</p>
				) }
			</div>
		</>
	);
}
