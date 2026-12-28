<script>
    import { useConnectionStatus, useEchoPublic } from '@laravel/echo-svelte';

    let { rate: initialRate } = $props();
    // Broadcasts overwrite this; a new prop resets it
    let rate = $derived(initialRate);

    const status = useConnectionStatus();

    useEchoPublic('rates', 'RateUpdated', (event) => (rate = event));
</script>

<svelte:head><title>Currency Ticker</title></svelte:head>

<main class="mx-auto max-w-md p-8">
    <h1 class="text-2xl font-semibold">Currency Ticker</h1>
    <p class="text-sm text-gray-500">Socket: {status()}</p>

    {#if rate}
        <p class="mt-4">Base USD, {rate.date}</p>
        <ul class="mt-2 divide-y">
            {#each ['idr', 'usd', 'aud', 'sgd'] as code}
                <li class="flex justify-between py-2">
                    <span>{code.toUpperCase()}</span>
                    <span class="tabular-nums">{rate[code]}</span>
                </li>
            {/each}
        </ul>
    {:else}
        <p class="mt-4">Waiting for the first rate…</p>
    {/if}
</main>