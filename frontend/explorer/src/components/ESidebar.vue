<template>
    <div class="e-sidebar d-flex flex-column">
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
    width: 300px;

    .e-sidebar-header {
        flex: 0 0 43px;
    }
}

</style>
