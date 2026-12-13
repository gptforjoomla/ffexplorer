<template>
    <div class="d-sidebar d-flex flex-column">
        <div class="d-sidebar-header d-flex flex-shrink-0 align-items-center">
            <input
                type="text"
                class="form-control form-control-sm"
                :placeholder="$t('SEARCH_TABLE')"
                :aria-label="$t('SEARCH_TABLE')"
                v-model="explorerStore.databaseKeyword" />
        </div>
        <DSidebarItems />
    </div>
</template>

<script>
import DSidebarItems from './DSidebarItems.vue';
import { mapStores } from 'pinia';
import { useExplorerStore } from '../store';

export default {
    components: {
        DSidebarItems,
    },

    computed: {
        ...mapStores(useExplorerStore),
    },
}
</script>

<style lang="scss">
.d-sidebar {
    width: 300px;

    .d-sidebar-header {
        min-height: 40px;
        padding-bottom: 3px;
    }
}

</style>
