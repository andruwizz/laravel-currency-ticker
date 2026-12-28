import { createInertiaApp } from '@inertiajs/svelte';
import { configureEcho } from '@laravel/echo-svelte';

configureEcho({ broadcaster: 'reverb' });

createInertiaApp(); // pages load from ./pages