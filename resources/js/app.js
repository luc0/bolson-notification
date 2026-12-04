import './bootstrap';
import './push';
import './loading';

import Alpine from 'alpinejs';
import { registerPasskeyComponents } from './passkeys';

window.Alpine = Alpine;

registerPasskeyComponents(Alpine);

Alpine.start();
