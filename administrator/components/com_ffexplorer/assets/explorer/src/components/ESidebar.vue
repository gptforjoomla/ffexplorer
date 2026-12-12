<template>
    <div class="e-sidebar">
        <div class="e-sidebar-header">
        </div>
        <ETree />
    </div>
</template>

<script>
import ETree from './ETree.vue';

export default {
    components: {
        ETree,
    },
}
</script>

<style lang="scss">
.e-sidebar {
    display: flex;
    flex-direction: column;
    width: 300px;

    .e-sidebar-header {
        flex: 0 0 43px;
    }
}

</style>
