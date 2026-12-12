<template>
    <li class="e-tree-item" :class="{'e-folder': isFolder, 'e-file': !isFolder}">
        <div
            class="e-tree-item-title"
            :class="{selected: isSelected}"
            tabindex="0"
            @click="onClick"
            @dblclick="onDblclick"
            @keydown.enter.prevent.stop="activate"
            @keydown.shift.f10.prevent.stop="openContextMenu"
            @keydown.context-menu.prevent.stop="openContextMenu"
            @contextmenu.stop.prevent="openContextMenu"
        >
            <span v-if="isFolder">[{{ isOpen ? '-' : '+' }}]</span> {{ item.name }}
        </div>

        <ul v-show="isOpen" v-if="isFolder">
            <ETreeItem
                v-for="child in item.children"
                :key="child.path"
                :item="child"
            />
        </ul>
    </li>
</template>

<script>
import { mapStores } from 'pinia';
import { EventBus } from '../event-bus';
import { useExplorerStore } from '../store';
import { arrange } from '../utils';

export default {
    name: 'ETreeItem',

    props: {
        item: Object
    },

    data() {
        return {
            isOpen: this.item.path === '\\' ? true : false,
            fetching: false,
        }
    },

    computed: {
        ...mapStores(useExplorerStore),
        isFolder() {
            return this.item.type === 'folder';
        },

        isSelected() {
            return this.item.path === this.explorerStore.selectedPath;
        },

        isRoot() {
            return this.item.path === '\\';
        },

        isImage() {
            if (this.isFolder) {
                return false;
            }

            const pieces = this.item.name.split('.');
            if (pieces.length < 2) {
                return false;
            }

            const ext = pieces.pop().toLowerCase();
            const imageExt = ['jpg', 'jpeg', 'gif', 'png', 'bmp', 'webp'];

            if (imageExt.indexOf(ext) !== -1) {
                return true;
            }

            return false;
        }
    },

    methods: {
        openContextMenu(event) {
            this.explorerStore.selectedPath = this.item.path;

            EventBus.emit('openContextMenu', {event, item: this.item});
        },

        activate() {
            if (this.isFolder) {
                this.onClick();
            } else {
                this.onDblclick();
            }
        },

        onDblclick() {
            if (this.isFolder) {
                return;
            }

            if (this.isImage) {
                return EventBus.emit('openImage', this.item);
            }

            const {lockedFiles} = this.explorerStore;
            const isLocked = lockedFiles.indexOf(this.item.path) > -1;

            if (isLocked) {
                alert('File is locked for opening or saving. Please try again later.');
                return;
            }

            EventBus.emit('openFileEditor', {
                item: this.item,
                force: true
            });
        },

        onClick() {
            const path = this.isFolder ? '' : this.item.path;

            this.explorerStore.selectedPath = path;

            if (this.fetching || !this.isFolder || this.isRoot) {
                return;
            }

            this.isOpen = !this.isOpen;

            if (!this.item.children) {
                this.fetching = true;

                this.$ajax({
                    task: 'explorer.explodeFolder',
                    path: this.item.path,
                })
                .then(res => {
                    if (res.error) {
                        this.isOpen = false;
                        alert(res.error);
                        return;
                    }

                    this.item.children = arrange(res);
                })
                .catch(error => {
                    this.isOpen = false;
                    alert('Could not load the folder.');
                    console.log(error);
                })
                .finally(() => {
                    this.fetching = false;
                });
            }
        },
    }
}
</script>

<style lang="scss">
.e-tree-item-title {
    white-space: nowrap;
    cursor: pointer;
    user-select: none;
    transition: background-color 300ms;

    &.selected {
        background-color: #cacaca !important;
    }

    &:hover {
        background-color: #ddd;
    }
}
</style>
