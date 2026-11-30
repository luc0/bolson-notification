import './bootstrap';
import './push';

import Alpine from 'alpinejs';
import { registerPasskeyComponents } from './passkeys';

window.Alpine = Alpine;

registerPasskeyComponents(Alpine);

Alpine.start();
