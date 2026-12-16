<script>
    import ContainerRenderer from '@modules/BA_Svelte/npm-src/src/ContainerRenderer.svelte';

    let { items = [] } = $props();
</script>

<ContainerRenderer {items} />
