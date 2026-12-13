import { registerBlockType } from '@wordpress/blocks';

import Edit from './edit';
import metadata from './block.json';
import './style.scss';
import './editor.scss';

// save yok: dinamik blokta HTML'i sunucu üretir (PHP'deki render_callback).
// Veritabanına yalnızca blok yorumu ve özellikleri yazılır.
registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
