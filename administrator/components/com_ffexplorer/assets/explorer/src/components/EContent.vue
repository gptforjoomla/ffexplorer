<template>
    <div class="e-content">
        <draggable
            ref="tabs"
            class="e-content-tabs"
            v-model="files"
            item-key="path"
            ghost-class="ghost"
            @wheel.prevent="scrollTabs"
        >
            <template #item="{ element: file }">
              <div
                class="e-content-tab-item"
                :class="{active: file.path === current, deleted: file.status === 'deleted'}"
                :title="file.path"
                @click="open(file)"
            >
                <div class="file-status is-saving" v-if="file.status === 'opening' || file.status === 'saving'">•</div>
                <div class="file-status is-dirty" v-if="file.status === 'dirty'">•</div>
                <div class="tab-item-title">{{file.name}}</div>
                <svg 
                    aria-hidden="true" 
                    focusable="false" 
                    data-prefix="fas" 
                    data-icon="times" 
                    class="svg-inline--fa fa-times fa-w-11" 
                    role="img" 
                    xmlns="http://www.w3.org/2000/svg" 
                    license="https://fontawesome.com/license" 
                    viewBox="0 0 352 512"
                    :style="{visibility: file.path === current ? 'visible' : 'hidden'}" 
                    @click.prevent.stop="close(file.path)"
                >
                    <path fill="currentColor" d="M242.72 256l100.07-100.07c12.28-12.28 12.28-32.19 0-44.48l-22.24-22.24c-12.28-12.28-32.19-12.28-44.48 0L176 189.28 75.93 89.21c-12.28-12.28-32.19-12.28-44.48 0L9.21 111.45c-12.28 12.28-12.28 32.19 0 44.48L109.28 256 9.21 356.07c-12.28 12.28-12.28 32.19 0 44.48l22.24 22.24c12.28 12.28 32.2 12.28 44.48 0L176 322.72l100.07 100.07c12.28 12.28 32.2 12.28 44.48 0l22.24-22.24c12.28-12.28 12.28-32.19 0-44.48L242.72 256z"></path>
                </svg>
              </div>
            </template>
        </draggable>
        <EContentEditor 
            ref="editor"
            @remove-file="close"
            @status-change="onStatusChange" />
    </div>
</template>

<script>
import draggable from "vuedraggable";
import { mapStores } from 'pinia';
import {EventBus} from '../event-bus';
import { useExplorerStore } from '../store';
import EContentEditor from "./EContentEditor.vue";

export default {
    components: {
        EContentEditor,
        draggable,
    },

    data() {
        return {
            files: [],
            stopListening: [],
            current: '',
        };
    },

    mounted() {
        this.stopListening = [
            EventBus.on('openFileEditor', this.openFileEditor),
            EventBus.on('fileNameChanged', this.onFileNameChanged),
            EventBus.on('fileDeleted', this.onFileDeleted),
            EventBus.on('folderNameChanged', this.onFolderNameChanged),
            EventBus.on('folderDeleted', this.onFolderDeleted),
        ];
    },

    beforeUnmount() {
        this.stopListening.forEach(stop => stop());
    },

    computed: {
        ...mapStores(useExplorerStore),
    },

    methods: {
        scrollTabs(event) {
            event.currentTarget.scrollLeft += event.deltaX || Math.sign(event.deltaY) * 20;
        },

        async openFileEditor({item, force}) {
            const inList = this.files.find(file => file.path === item.path);
            const currentIdx = this.files.findIndex(file => file.path === this.current);

            if (!inList) {
                const idx = currentIdx === -1 ? 0 : currentIdx + 1;

                this.files.splice(idx, 0, {
                    name: item.name,
                    path: item.path,
                    status: 'opening',
                });
            }

            this.open(item, force);

            if (force) {
                await this.$nextTick();
                const tabs = this.$refs.tabs?.$el;
                const active = tabs?.querySelector('.active');
                if (active && active.offsetLeft < tabs.scrollLeft) {
                    tabs.scrollLeft = active.offsetLeft;
                } else if (active && active.offsetLeft + active.offsetWidth > tabs.scrollLeft + tabs.clientWidth) {
                    tabs.scrollLeft = active.offsetLeft + active.offsetWidth - tabs.clientWidth;
                }
            }
        },

        onFileNameChanged(newFile, oldFile) {
            const item = this.files.find(file => file.path === oldFile.path);

            if (item) {
                this.updateTabPath(item, newFile.path);
                item.name = newFile.name;
            }
        },

        onFileDeleted(deletedFile) {
            const item = this.files.find(file => file.path === deletedFile.path);

            if (item) {
                item.status = 'deleted';
            }
        },

        onFolderNameChanged(newFolder, oldFolder) {
            this.files.forEach(file => {
                if (file.path.startsWith(oldFolder.path + '\\')) {
                    this.updateTabPath(file, newFolder.path + file.path.slice(oldFolder.path.length));
                }
            });
        },

        onFolderDeleted(deletedFolder) {
            this.files.forEach(file => {
                if (file.path.startsWith(deletedFolder.path + '\\')) {
                    file.status = 'deleted';
                }
            });
        },

        updateTabPath(file, newPath) {
            const oldPath = file.path;
            file.path = newPath;
            this.explorerStore.history = this.explorerStore.history.map(path => path === oldPath ? newPath : path);
            if (this.current === oldPath) {
                this.current = newPath;
            }
        },

        open(file, force) {
            this.current = file.path;
            this.$refs.editor.initEditor(file, force);

            this.explorerStore.setHistory(file.path);
        },

        close(path) {
            const current = this.files.find(file => file.path === path);
            if (!current) {
                return;
            }
            if (current.status === 'saving') {
                alert('Saving. Can not close for now.')
                return;
            }

            if (current.status === 'opening') {
                alert('Opening. Can not close for now.')
                return;
            }

            if (current.status === 'dirty') {
                const ok = confirm("Your content haven't saved yet. Do you want to close without saving?");
                if (!ok) {
                    return;
                }
            }

            const idx = this.files.findIndex(file => file.path === path);

            if (idx !== -1) {
                this.files.splice(idx, 1);
                this.$refs.editor.removeFile(path);
                this.explorerStore.deleteHistory(path);

                const {history} = this.explorerStore;
                if (this.current === path && history.length) {
                    const prevFile = this.files.find(file => file.path === history[history.length - 1]);

                    if (prevFile) {
                        this.open(prevFile);
                    } else {
                        this.current = '';
                    }
                }

                if (!this.files.length) {
                    this.current = '';
                    this.$refs.editor.resetEditor();
                }
            }
        },

        onStatusChange({status, path}) {
            const file = this.files.find(file => file.path === path);

            if (file) {
                file.status = status;
            }
        }
    }
}
</script>

<style lang="scss">
.e-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    margin-left: 10px;
    overflow: hidden;

    .e-content-tabs {
        flex: none;
        position: relative;
        min-height: 43px;
        line-height: 15px;
        display: flex;
        overflow: hidden;

        .e-content-tab-item {
            position: relative;
            padding-top: 12px;
            padding-bottom: 12px;
            padding-left: 10px;
            padding-right: 17px;
            user-select: none;
            white-space: nowrap;
            cursor: pointer;

            .file-status {
                position: absolute;
                top: 5px;
                left: 2px;
                font-size: 18px;

                &.is-dirty {
                    color: #ff0000;
                }

                &.is-saving {
                    color:#9e9e9e;
                }
            }

            svg.fa-times {
                position: absolute;
                top: 12px;
                right: 3px;
                width: 10px;
                height: 10px;
                opacity: 0.7;

                &:hover {
                    outline: solid 1px;
                }
            }

            &:hover {
                border-bottom: solid 1px rgb(199, 199, 199);

                svg {
                    visibility: visible !important;
                }
            }

            &.active {
                color: #409eff !important;
                border-bottom: solid 1px #409eff;
            }

            &.deleted {
                text-decoration: line-through;
            }
        }
    }

    .ghost {
        opacity: 0.5;
        background: #c8ebfb;
    }
}
</style>
