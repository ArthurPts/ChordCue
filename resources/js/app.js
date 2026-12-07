import './bootstrap';

import Alpine from 'alpinejs';
import { playerChordSheet } from './alpine/player';
import { editorSimple } from './alpine/simple-editor';
import { editorBeat } from './alpine/beat-editor';

window.Alpine = Alpine;

Alpine.data('playerChordSheet', playerChordSheet);
Alpine.data('editorSimple', editorSimple);
Alpine.data('editorBeat', editorBeat);

Alpine.start();
