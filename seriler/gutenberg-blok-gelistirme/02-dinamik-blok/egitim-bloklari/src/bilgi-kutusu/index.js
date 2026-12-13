import { registerBlockType } from '@wordpress/blocks';

import Edit from './edit';
import save from './save';
import metadata from './block.json';
import './style.scss';
import './editor.scss';

// Ad, başlık, özellikler block.json'dan gelir; burada yalnız
// düzenleyicideki görünümü (edit) ve kaydedilecek HTML'i (save) veriyoruz.
registerBlockType( metadata.name, {
	edit: Edit,
	save,
} );
