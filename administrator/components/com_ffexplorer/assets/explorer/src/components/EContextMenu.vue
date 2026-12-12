<template>
    <ul v-if="visible" ref="menu" class="e-context-menu" role="menu" :aria-label="$t('FILE_ACTIONS')"
        :style="{ left: x + 'px', top: y + 'px' }" @click="close" @keydown="onKeydown">
        <slot />
    </ul>
</template>

<script>
export default {
    data() {
        return { visible: false, x: 0, y: 0, anchor: null };
    },

    mounted() {
        document.addEventListener('pointerdown', this.dismissOutside);
        window.addEventListener('resize', this.close);
    },

    beforeUnmount() {
        document.removeEventListener('pointerdown', this.dismissOutside);
        window.removeEventListener('resize', this.close);
    },

    methods: {
        async open(event) {
            this.anchor = event.currentTarget;
            const keyboard = !event.clientX && !event.clientY;
            const anchorBox = this.anchor.getBoundingClientRect();
            this.x = keyboard ? anchorBox.left : event.clientX;
            this.y = keyboard ? anchorBox.bottom : event.clientY;
            this.visible = true;

            await this.$nextTick();

            const menu = this.$refs.menu;
            if (menu) {
                this.x = Math.max(0, Math.min(this.x, document.documentElement.clientWidth - menu.offsetWidth));
                this.y = Math.max(0, Math.min(this.y, document.documentElement.clientHeight - menu.offsetHeight));
                menu.querySelector('button')?.focus({ preventScroll: true });
            }
        },

        close() {
            this.visible = false;
        },

        dismissOutside(event) {
            if (this.visible && !this.$refs.menu?.contains(event.target)) {
                this.close();
            }
        },

        onKeydown(event) {
            if (event.key === 'Escape') {
                event.stopPropagation();
                this.close();
                this.anchor.focus({ preventScroll: true });
            }

            if (event.key === 'Tab') {
                this.close();
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                const items = Array.from(this.$refs.menu.querySelectorAll('button'));
                const index = items.indexOf(document.activeElement);
                const step = event.key === 'ArrowDown' ? 1 : -1;
                event.preventDefault();
                items[(index + step + items.length) % items.length]?.focus();
            }
        },
    },
};
</script>

<style lang="scss">
.e-context-menu {
    position: fixed;
    z-index: 100;
    max-height: 100vh;
    overflow: auto;
    min-width: 10rem;
    margin: 0;
    padding: 4px 0;
    list-style: none;
    background: var(--el-bg-color-overlay, #fff);
    border: 1px solid var(--el-border-color-light, #ddd);
    border-radius: 4px;
    box-shadow: var(--el-box-shadow-light);

    .menu-divider {
        border-bottom: 1px dashed var(--el-border-color-light, #ddd);
    }

    button {
        display: block;
        width: 100%;
        border: 0;
        padding: 4px 12px;
        background: transparent;
        color: var(--el-text-color-primary, #303133);
        text-align: start;
        white-space: nowrap;

        &:hover,
        &:focus-visible {
            background: var(--el-fill-color-light, #f5f7fa);
            outline-offset: -2px;
        }
    }
}
</style>
