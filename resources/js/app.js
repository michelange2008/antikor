import './antikor';
import './matomo';
import { Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';

import.meta.glob([
    '../images/**',
    '../fonts/**',
]);

Livewire.start();
