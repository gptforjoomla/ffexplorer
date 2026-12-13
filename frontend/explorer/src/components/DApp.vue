<template>
    <div class="d-app ffexplorer-workspace d-flex flex-grow-1 gap-2">
        <DSidebar />
        <DContent />
    </div>
</template>

<script>
import DSidebar from './DSidebar.vue';
import DContent from './DContent.vue';

export default {
    components: {
        DSidebar,
        DContent,
    }
}
</script>
