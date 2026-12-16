<script>
    import SvelteRenderer from '@modules/BA_Svelte/npm-src/src/SvelteRenderer.svelte';

    let { config = null } = $props();
</script>

<SvelteRenderer {config} />
