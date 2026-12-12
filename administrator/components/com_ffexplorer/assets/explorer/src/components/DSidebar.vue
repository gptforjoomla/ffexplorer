<template>
    <div class="d-sidebar">
        <div class="d-sidebar-header">
            <el-input
                class="d-sidebar-table-search" 
                type="text" 
                :placeholder="$t('SEARCH_TABLE')"
                size="small"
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
    display: flex;
    flex-direction: column;
    width: 300px;

    .d-sidebar-header {
        display: flex;
        flex: none;
        min-height: 40px;
        font-size: 14px;
        line-height: 40px;
        font-weight: bold;
        padding-bottom: 3px;
        align-items: center;
    }
}

</style>
