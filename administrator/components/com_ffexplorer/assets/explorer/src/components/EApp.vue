<template>
    <div class="e-app ffexplorer-workspace d-flex flex-grow-1 gap-2">
        <ESidebar />
        <EContent />
    </div>
</template>

<script>
import ESidebar from './ESidebar.vue';
import EContent from './EContent.vue';

export default {
    components: {
        ESidebar,
        EContent,
    },
}
</script>
