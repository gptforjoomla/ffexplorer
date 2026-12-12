<template>
    <div class="e-tree d-flex flex-column">
        <div class="e-folders overflow-auto border" @contextmenu.prevent @scroll="$refs.menu.close()">
            <ul class="e-folders-list list-unstyled m-0 p-1 font-monospace">
                <ETreeItem
                    v-for="item in treeData"
                    :key="item.path"
                    :item="item"
                />
            </ul>
        </div>
        <EContextMenu ref="menu">
            <li role="none" class="menu-divider" v-if="canWrite && !isRoot">
                <button type="button" role="menuitem" @click="openCompressDialog">{{ $t('COMPRESS') }}</button>
            </li>
            <li role="none" class="menu-divider" v-if="canWrite && isArchive">
                <button type="button" role="menuitem" @click="extract">{{ $t('EXTRACT') }}</button>
            </li>
            <li role="none" v-if="canWrite && contextItem.type === 'folder'">
                <button type="button" role="menuitem" @click="newFile">{{ $t('NEW_FILE') }}</button>
            </li>
            <li role="none" class="menu-divider" v-if="canWrite && contextItem.type === 'folder'">
                <button type="button" role="menuitem" @click="newFolder">{{ $t('NEW_FOLDER') }}</button>
            </li>
            <li role="none" v-if="canWrite && contextItem.type === 'folder' && !isRoot">
                <button type="button" role="menuitem" @click="renameFolder">{{ $t('RENAME_FOLDER') }}</button>
            </li>
            <li role="none" class="menu-divider" v-if="canWrite && contextItem.type === 'folder' && !isRoot">
                <button type="button" role="menuitem" @click="deleteFolder">{{ $t('DELETE_FOLDER') }}</button>
            </li>
            <li role="none" v-if="contextItem.type === 'file'">
                <button type="button" role="menuitem" @click="openFile">{{ $t('OPEN') }}</button>
            </li>
            <li role="none" class="menu-divider" v-if="contextItem.type === 'file'">
                <button type="button" role="menuitem" @click="download">{{ $t('DOWNLOAD') }}</button>
            </li>
            <li role="none" v-if="canWrite && contextItem.type === 'file'">
                <button type="button" role="menuitem" @click="renameFile">{{ $t('RENAME_FILE') }}</button>
            </li>
            <li role="none" class="menu-divider" v-if="canWrite && contextItem.type === 'file'">
                <button type="button" role="menuitem" @click="deleteFile">{{ $t('DELETE_FILE') }}</button>
            </li>
            <li role="none" v-if="canWrite && contextItem.type === 'folder'">
                <button type="button" role="menuitem" @click="uploadDialog = true">{{ $t('UPLOAD') }}</button>
            </li>
            <li role="none" class="menu-divider" v-if="contextItem.type === 'folder'">
                <button type="button" role="menuitem" @click="refresh">{{ $t('REFRESH') }}</button>
            </li>
            <li role="none" v-if="!isRoot">
                <button type="button" role="menuitem" @click="openPermissionDialog">{{ $t('PERMISSION') }}</button>
            </li>
            <li role="none" v-if="!isRoot">
                <button type="button" role="menuitem" @click="copyPathToClipboard">{{ $t('COPY_PATH') }}</button>
            </li>
        </EContextMenu>
        <el-dialog
            :title="$t('COMPRESS')"
            :append-to="$overlayTarget"
            :destroy-on-close="true"
            :close-on-click-modal="false"
            :close-on-press-escape="!compressing"
            :show-close="!compressing"
            footer-class="d-flex justify-content-end gap-1"
            v-model="compressDialog">
            <form v-if="compressDraft" id="ffexplorer-compress-form" class="d-grid gap-3" @submit.prevent="compress">
                <div>
                    <label class="form-label" for="ffexplorer-archive-name">{{ $t('COMPRESS_NAME') }}</label>
                    <input id="ffexplorer-archive-name" type="text" class="form-control" dir="ltr"
                        required :disabled="compressing" v-model.trim="compressDraft.name">
                </div>
                <div>
                    <label class="form-label" for="ffexplorer-archive-target">{{ $t('COMPRESS_TARGET') }}</label>
                    <input id="ffexplorer-archive-target" type="text" class="form-control" dir="ltr"
                        aria-describedby="ffexplorer-archive-target-help ffexplorer-archive-target-warning"
                        required :disabled="compressing" v-model.trim="compressDraft.target">
                    <div id="ffexplorer-archive-target-help" class="form-text">{{ $t('COMPRESS_TARGET_HELP') }}</div>
                </div>
                <div id="ffexplorer-archive-target-warning" class="alert alert-warning mb-0" dir="auto">
                    {{ $t('COMPRESS_TARGET_WARNING') }}
                </div>
                <div v-if="compressError" class="alert alert-danger mb-0" role="alert">{{ compressError }}</div>
            </form>
            <template #footer>
                <button type="button" class="btn btn-sm btn-secondary" :disabled="compressing"
                    @click="compressDialog = false">{{ $t('CANCEL') }}</button>
                <button type="submit" form="ffexplorer-compress-form" class="btn btn-sm btn-primary"
                    :disabled="compressing" :aria-busy="compressing">{{ $t('COMPRESS') }}</button>
            </template>
        </el-dialog>
        <el-dialog 
            :title="$t('UPLOAD')"
            :append-to="$overlayTarget"
            :destroy-on-close="true"
            footer-class="d-flex justify-content-end"
            :show-close="false"
            :close-on-click-modal="false"
            :close-on-press-escape="false"
            v-model="uploadDialog">
            <el-upload
                class="upload-file"
                :action="uploadUrl"
                :data="uploadData"
                :on-success="onSuccessUpload"
                :on-error="onUploadError"
                :multiple="true">
                <span class="btn btn-sm btn-primary">{{ $t('UPLOAD_ACTION') }}</span>
                <template #tip>
                    <div class="el-upload__tip">{{ $t('UPLOAD_LIMIT', maxFileSizeUpload + 'B') }}</div>
                </template>
            </el-upload>
            <template #footer>
                <button type="button" class="btn btn-sm btn-secondary d-inline-flex align-items-center gap-1"
                    :disabled="uploadDialogBusy" :aria-busy="uploadDialogBusy" @click="onCloseUploadDialog">
                    <span v-if="uploadDialogBusy" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    {{ $t('CLOSE') }}
                </button>
            </template>
        </el-dialog>
        <el-dialog 
            class="permission-dialog"
            :title="$t('PERMISSION')"
            width="400px"
            :append-to="$overlayTarget"
            :destroy-on-close="true"
            footer-class="d-flex justify-content-end gap-1"
            :show-close="false"
            :close-on-click-modal="false"
            :close-on-press-escape="false"
            v-model="permissionDialog">
            <div v-loading="permissionLoading">
                <table class="permission-config w-100">
                    <tbody>
                    <tr>
                        <td></td>
                        <td>{{ $t('USER') }}</td>
                        <td>{{ $t('GROUP') }}</td>
                        <td>{{ $t('WORLD') }}</td>
                    </tr>
                    <tr>
                        <td>{{ $t('READ') }}</td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.userRead"></td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.groupRead"></td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.worldRead"></td>
                    </tr>
                    <tr>
                        <td>{{ $t('WRITE') }}</td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.userWrite"></td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.groupWrite"></td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.worldWrite"></td>
                    </tr>
                    <tr>
                        <td>{{ $t('EXECUTE') }}</td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.userExecute"></td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.groupExecute"></td>
                        <td><input class="form-check-input m-0" type="checkbox" v-model="chmod.worldExecute"></td>
                    </tr>
                    <tr>
                        <td>{{ $t('PERMISSION') }}</td>
                        <td>{{permission.user}}</td>
                        <td>{{permission.group}}</td>
                        <td>{{permission.world}}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <template #footer>
                <button type="button" class="btn btn-sm btn-secondary"
                    :disabled="permissionLoading"
                    @click="closePermissionDialog">{{ $t('CLOSE') }}</button>
                <button
                    v-if="canWrite"
                    type="button"
                    class="btn btn-sm btn-primary"
                    :disabled="permissionLoading"
                    @click="savePermission">{{ $t('SAVE') }}</button>
            </template>
        </el-dialog>
        <el-dialog 
            class="text-center"
            :title="previewImage.name"
            :append-to="$overlayTarget"
            @closed="clearPreviewImage"
            v-model="previewImageDialog">
            <img class="shadow-sm"
                :key="previewImage.path"
                :src="previewImage.path">
        </el-dialog>
    </div>
</template>

<script>
import EContextMenu from './EContextMenu.vue';
import ETreeItem from './ETreeItem.vue';
import { mapStores } from 'pinia';
import { EventBus } from '../event-bus';
import { useExplorerStore } from '../store';
import { arrange } from '../utils';

export default {
    components: {
        ETreeItem,
        EContextMenu,
    },

    data() {
        const {
            path, 
            maxFileSizeUpload,
            uploadForm
        } = FF_EXPLORER_DATA;
        const uploadUrl = path.ajax;

        return {
            canWrite: FF_EXPLORER_DATA.permissions.filesWrite,
            treeData: [{
                name: FF_EXPLORER_DATA.fileRootLabel,
                path: '\\',
                type: 'folder',
            }],
            stopListening: [],
            contextItem: {},
            compressDialog: false,
            compressDraft: null,
            compressing: false,
            compressError: '',
            uploadDialog: false,
            uploadDialogBusy: false,
            uploadUrl,
            maxFileSizeUpload,
            uploadForm,
            permissionDialog: false,
            permissionLoading: false,
            chmod: {
                userRead: false,
                userWrite: false,
                userExecute: false,
                groupRead: false,
                groupWrite: false,
                groupExecute: false,
                worldRead: false,
                worldWrite: false,
                worldExecute: false,
            },
            previewImageDialog: false,
            previewRequest: 0,
            previewImage: {
                path: '',
                name: '',
            },
        }
    },

    mounted() {
        this.$ajax({
            task: 'explorer.explodeFolder',
            path: '\\',
        })
        .then(res => {
            if (res.error) {
                return alert(res.error);
            }

            const root = this.treeData.find(item => item.path === '\\');
            root.children = arrange(res);
        })
        .catch(error => {
            alert(this.$t('ROOT_LOAD_FAILED'));
            console.log(error);
        });

        this.stopListening = [
            EventBus.on('openContextMenu', ({ event, item }) => {
                this.contextItem = item;
                this.$refs.menu.open(event);
            }),
            EventBus.on('openImage', this.openImage),
        ];
    },

    beforeUnmount() {
        this.stopListening.forEach(stop => stop());
        ++this.previewRequest;
        this.clearPreviewImage();
    },

    computed: {
        ...mapStores(useExplorerStore),
        isRoot() {
            return this.contextItem.path === '\\';
        },

        uploadData() {
            const {params} = FF_EXPLORER_DATA;
            const uploadData = {
                task: 'explorer.upload',
                path: this.contextItem.path,
            };
            
            return jQuery.extend(uploadData, params);
        },

        isArchive() {
            if (!this.contextItem.type || this.contextItem.type === 'folder') {
                return false;
            }

            const frags = this.contextItem.name.split('.');
            if (frags.length < 2) {
                return false;
            }

            if (frags.length === 2 && frags[0] === '') {
                return false;
            }

            const ext = frags.pop();
            const archiveExt = ['zip', 'tar', 'tgz', 'gz', 'gzip', 'tbz2', 'bz2', 'bzip2'];
            if (archiveExt.indexOf(ext) === -1) {
                return false;
            }
            
            return true;
        },

        permission() {
            let user = 0;
            let group = 0;
            let world = 0;

            for (const key in this.chmod) {
                const val = this.chmod[key];

                if (val) {
                    user = key === 'userRead' ? user + 4 : user;
                    user = key === 'userWrite' ? user + 2 : user;
                    user = key === 'userExecute' ? user + 1 : user;

                    group = key === 'groupRead' ? group + 4 : group;
                    group = key === 'groupWrite' ? group + 2 : group;
                    group = key === 'groupExecute' ? group + 1 : group;

                    world = key === 'worldRead' ? world + 4 : world;
                    world = key === 'worldWrite' ? world + 2 : world;
                    world = key === 'worldExecute' ? world + 1 : world;
                }
            }

            return {user, group, world};
        },
    },

    methods: {
        async openImage({ name, path }) {
            const request = ++this.previewRequest;
            const { path: urls, params } = FF_EXPLORER_DATA;

            try {
                const response = await fetch(urls.ajax, {
                    method: 'POST',
                    body: new URLSearchParams({ ...params, task: 'explorer.previewImage', path }),
                });

                if (!response.ok) {
                    const error = await response.json();
                    throw new Error(error.error || this.$t('PREVIEW_FAILED'));
                }

                const image = await response.blob();
                if (request === this.previewRequest) {
                    this.clearPreviewImage();
                    this.previewImage = { name, path: URL.createObjectURL(image) };
                    this.previewImageDialog = true;
                }
            } catch (error) {
                if (request === this.previewRequest) {
                    alert(error.message);
                }
            }
        },

        clearPreviewImage() {
            if (this.previewImage.path) {
                URL.revokeObjectURL(this.previewImage.path);
                this.previewImage.path = '';
            }
        },

        extract() {
            const source = this.contextItem.path;
            const frags = source.split('\\');
            frags.pop();
            const path = (frags.length === 1 ? '\\' : '') + frags.join('\\');

            this.$prompt('', this.$t('EXTRACT_PATH'), {
                inputPattern: /^[^,:\*\?"<>|]+$/,
                inputValue: path,
                inputErrorMessage: this.$t('INVALID_DESTINATION'),
                showClose: false,
                closeOnClickModal: false,
                closeOnPressEscape: false,
                closeOnHashChange: false,
                confirmButtonLoading: false,
                showCancelButton: true,
                beforeClose: (action, instance, done) => {
                    if (action == 'confirm') {
                        const target = instance.inputValue.replace('/', '\\');
                        instance.showCancelButton = false;
                        instance.confirmButtonLoading = true;

                        this.$ajax({
                            task: 'explorer.extract',
                            source,
                            target,
                        })
                        .then(res => {
                            if (res.error) {
                                return alert(res.error);
                            }

                            const item = this.findItemByPath(this.treeData[0], target);
                            if (item) {
                                return this.refreshNode(item).then(() => {
                                    done();
                                });
                            }

                            done();
                        })
                        .catch(error => {
                            alert(this.$t('EXTRACT_FAILED'));
                        })
                        .finally(() => {
                            instance.showCancelButton = true;
                            instance.confirmButtonLoading = false;
                        });
                    } else {
                        done();
                    }
                }
            }).then(({ value }) => {
                this.$message({
                    type: 'success',
                    message: this.$t('EXTRACT_DONE'),
                });
            }).catch(() => {});;
        },

        download() {
            jQuery('.context-download-file').remove();

            const $body = jQuery('body');
            const $form = jQuery(this.uploadForm);
            $form.find('.file-path').val(this.contextItem.path);

            $body.append($form);
            $form.submit();
        },

        openCompressDialog() {
            const { name, path, type } = this.contextItem;
            const extension = name.lastIndexOf('.');
            const basename = type === 'file' && extension > 0 ? name.slice(0, extension) : name;
            this.compressDraft = {
                path,
                name: `${basename}.zip`,
                target: path.slice(0, path.lastIndexOf('\\')).replaceAll('\\', '/') || '/',
            };
            this.compressError = '';
            this.compressDialog = true;
        },

        async compress() {
            if (this.compressing) {
                return;
            }

            this.compressing = true;
            this.compressError = '';
            const { path, name, target } = this.compressDraft;
            const loading = this.$loading({
                lock: true,
                text: this.$t('COMPRESSING'),
                background: 'rgba(0, 0, 0, 0.7)',
                customClass: 'compress-loading'
            });

            try {
                const response = await this.$ajax({ task: 'explorer.compress', path, name, target });
                if (!response?.success) {
                    this.compressError = response?.error || this.$t('COMPRESS_FAILED');
                    return;
                }

                this.compressDialog = false;
                this.$message({
                    type: 'success',
                    message: this.$t('COMPRESS_DONE', response.path.replaceAll('\\', '/')),
                });

                const destination = response.path.slice(0, response.path.lastIndexOf('\\')) || '\\';
                const folder = this.findItemByPath(this.treeData[0], destination);
                if (folder) {
                    await this.refreshNode(folder).catch(error => {
                        if (typeof error !== 'string') {
                            alert(this.$t('REFRESH_FAILED'));
                        }
                    });
                }
            } catch (error) {
                const interrupted = [502, 504].includes(error?.status);
                this.compressError = this.$t(interrupted ? 'COMPRESS_INTERRUPTED' : 'COMPRESS_FAILED');
            } finally {
                this.compressing = false;
                loading.close();
            }
        },

        savePermission() {
            this.permissionLoading = true;
            
            const {permission} = this;
            const {user, group, world} = permission;
            
            const mode = '0' + user + group + world;
            
            this.$ajax({
                task: 'explorer.setPermission',
                path: this.contextItem.path,
                mode,
            })
            .then(res => {
                if (res.error) {
                    alert(res.error);
                    return;
                }

                this.$message({
                    type: 'success',
                    message: this.$t('PERMISSION_SAVED'),
                });
            })
            .catch(error => {
                console.log(error);
                alert(this.$t('PERMISSION_SAVE_FAILED'));
            })
            .finally(() => {
                this.permissionLoading = false;
            });
        },

        closePermissionDialog() {
            this.permissionDialog = false;
        },

        openPermissionDialog() {
            this.chmod = {
                userRead: false,
                userWrite: false,
                userExecute: false,
                groupRead: false,
                groupWrite: false,
                groupExecute: false,
                worldRead: false,
                worldWrite: false,
                worldExecute: false,
            };

            this.permissionDialog = true;
            this.permissionLoading = true;
            this.$ajax({
                task: 'explorer.getPermission',
                path: this.contextItem.path,
            })
            .then(res => {
                if (res.error) {
                    alert(res.error);
                    return;
                }

                if (res.permission) {
                    const pieces = res.permission.split('');
                    if (pieces.length !== 9) {
                        alert(this.$t('PERMISSION_READ_FAILED'));
                    }
                    
                    pieces.forEach((val, i) => {
                        if (i === 0 && val === 'r') {
                            this.chmod.userRead =  true;
                        }
                        if (i === 1 && val === 'w') {
                            this.chmod.userWrite =  true;
                        }
                        if (i === 2 && val === 'x') {
                            this.chmod.userExecute =  true;
                        }
                        if (i === 3 && val === 'r') {
                            this.chmod.groupRead =  true;
                        }
                        if (i === 4 && val === 'w') {
                            this.chmod.groupWrite =  true;
                        }
                        if (i === 5 && val === 'x') {
                            this.chmod.groupExecute =  true;
                        }
                        if (i === 6 && val === 'r') {
                            this.chmod.worldRead =  true;
                        }
                        if (i === 7 && val === 'w') {
                            this.chmod.worldWrite =  true;
                        }
                        if (i === 8 && val === 'x') {
                            this.chmod.worldExecute =  true;
                        }
                    })
                }
            })
            .catch(error => {
                console.log(error);
                alert(this.$t('PERMISSION_READ_FAILED'));
            })
            .finally(() => {
                this.permissionLoading = false;
            });
        },

        copyPathToClipboard() {
            navigator.clipboard.writeText(this.contextItem.path).then(() => {
                this.$message({
                    type: 'success',
                    message: this.$t('COPIED')
                });
            })
        },

        onSuccessUpload(res, file, fileList) {
            if (res.error) {
                alert(res.error);

                const idx = fileList.findIndex(f => f.uid === file.uid);
                fileList.splice(idx, 1);
            }
        },

        onUploadError(error) {
            try {
                alert(JSON.parse(error.message).error || this.$t('UPLOAD_FAILED'));
            } catch {
                alert(this.$t('UPLOAD_FAILED'));
            }
        },

        onCloseUploadDialog() {
            this.uploadDialogBusy = true;

            this.refreshNode(this.contextItem).then(() => {
                this.uploadDialogBusy = false;
                this.uploadDialog = false;
            });
        },

        isLockedFile(path) {
            const {lockedFiles} = this.explorerStore;
            return lockedFiles.indexOf(path) > -1;
        },

        isLockedFolder(path) {
            const {lockedFiles} = this.explorerStore;

            return lockedFiles.some(file => {
                return file.indexOf(path) === 0;
            });
        },

        refresh() {
            const loading = this.$loading({
                lock: true,
                text: this.$t('REFRESHING'),
                background: 'rgba(0, 0, 0, 0.7)',
                customClass: 'compress-loading'
            });

            this.refreshNode(this.contextItem)
            .catch(error => {
                console.log(error);
                alert(this.$t('REFRESH_FAILED'));
            })
            .finally(() => {
                setTimeout(() => {
                    loading.close();
                }, 300);
            });
        },

        refreshNode(item) {
            return new Promise((resolve, reject) => {
                this.$ajax({
                    task: 'explorer.explodeFolder',
                    path: item.path,
                })
                .then(res => {
                    if (res.error) {
                        alert(res.error)
                        reject(res.error);
                    } else {
                        const children = item.children || [];
                        const newItems = res.filter(r => {
                            return !children.find(child => child.path === r.path );
                        });

                        newItems.forEach(i => children.push(i));

                        const deletedItems = children.filter(child => {
                            return !res.find(r => r.path === child.path);
                        });

                        deletedItems.forEach(i => {
                            const idx = children.findIndex(child => child.path === i.path);
                            children.splice(idx, 1);
                        });

                        item.children = arrange(children);
                    }

                    resolve();
                })
                .catch(error => {
                    reject(error);
                });
            });
        },

        newFile() {
            this.$prompt('', this.$t('NEW_FILE'), {
                inputPattern: /^[^,\\\/:\*\?"<>|]+$/,
                inputErrorMessage: this.$t('INVALID_NAME'),
                showClose: false,
                closeOnClickModal: false,
                closeOnPressEscape: false,
                closeOnHashChange: false,
                confirmButtonLoading: false,
                showCancelButton: true,
                beforeClose: (action, instance, done) => {
                    if (action == 'confirm') {
                        this.doCreateNew('explorer.newFile', instance, done);
                    } else {
                        done();
                    }
                }
            }).then(({ value }) => {
                this.$message({
                    type: 'success',
                    message: this.$t('FILE_CREATED', value)
                });
            }).catch(() => {});
        },

        newFolder() {
            this.$prompt('', this.$t('NEW_FOLDER'), {
                inputPattern: /^[^,\\\/:\*\?"<>|]+$/,
                inputErrorMessage: this.$t('INVALID_NAME'),
                showClose: false,
                closeOnClickModal: false,
                closeOnPressEscape: false,
                closeOnHashChange: false,
                confirmButtonLoading: false,
                showCancelButton: true,
                beforeClose: (action, instance, done) => {
                    if (action == 'confirm') {
                        this.doCreateNew('explorer.newFolder', instance, done);
                    } else {
                        done();
                    }
                }
            }).then(({ value }) => {
                this.$message({
                    type: 'success',
                    message: this.$t('FOLDER_CREATED', value)
                });
            }).catch(() => {});
        },

        renameFolder() {
            if (this.isLockedFolder(this.contextItem.path)) {
                alert(this.$t('FOLDER_BUSY'));
                return;
            }

            this.$prompt(this.$t('RENAME_FOLDER_PROMPT', this.contextItem.name), this.$t('RENAME_FOLDER'), {
                inputValue: this.contextItem.name,
                inputPattern: /^[^,\\\/:\*\?"<>|]+$/,
                inputErrorMessage: this.$t('INVALID_NAME'),
                showClose: false,
                closeOnClickModal: false,
                closeOnPressEscape: false,
                closeOnHashChange: false,
                confirmButtonLoading: false,
                showCancelButton: true,
                beforeClose: (action, instance, done) => {
                    if (action == 'confirm') {
                        this.doRename('explorer.renameFolder', instance, done);
                    } else {
                        done();
                    }
                }
            }).then(({ value }) => {
                this.$message({
                    type: 'success',
                    message: this.$t('FOLDER_RENAMED', value)
                });
            }).catch(() => {});
        },

        deleteFolder() {
            if (this.isLockedFolder(this.contextItem.path)) {
                alert(this.$t('FOLDER_BUSY'));
                return;
            }

            this.$confirm(this.$t('CONFIRM_FOLDER_DELETE'), this.$t('DELETE_FOLDER_PROMPT', this.contextItem.name), {
                showClose: false,
                closeOnClickModal: false,
                closeOnPressEscape: false,
                closeOnHashChange: false,
                confirmButtonLoading: false,
                showCancelButton: true,
                beforeClose: (action, instance, done) => {
                    if (action == 'confirm') {
                        this.doDelete('explorer.deleteFolder', instance, done);
                    } else {
                        done();
                    }
                }
            }).then(() => {
                this.$message({
                    type: 'success',
                    message: this.$t('FOLDER_DELETED')
                });
            }).catch(() => {});
        },

        openFile() {
            if (this.isLockedFile(this.contextItem.path)) {
                alert(this.$t('FILE_BUSY'));
                return;
            }

            EventBus.emit('openFileEditor', {
                item: this.contextItem,
                force: true
            });
        },

        renameFile() {
            if (this.isLockedFile(this.contextItem.path)) {
                alert(this.$t('FILE_BUSY'));
                return;
            }

            this.$prompt(this.$t('RENAME_FILE_PROMPT', this.contextItem.name), this.$t('RENAME_FILE'), {
                inputValue: this.contextItem.name,
                inputPattern: /^[^,\\\/:\*\?"<>|]+$/,
                inputErrorMessage: this.$t('INVALID_NAME'),
                showClose: false,
                closeOnClickModal: false,
                closeOnPressEscape: false,
                closeOnHashChange: false,
                confirmButtonLoading: false,
                showCancelButton: true,
                beforeClose: (action, instance, done) => {
                    if (action == 'confirm') {
                        this.doRename('explorer.renameFile', instance, done);
                    } else {
                        done();
                    }
                }
            }).then(({ value }) => {
                this.$message({
                    type: 'success',
                    message: this.$t('FILE_RENAMED', value)
                });
            }).catch(() => {});
        },

        deleteFile() {
            if (this.isLockedFile(this.contextItem.path)) {
                alert(this.$t('FILE_BUSY'));
                return;
            }

            this.$confirm(this.$t('CONFIRM_FILE_DELETE'), this.$t('DELETE_FILE_PROMPT', this.contextItem.name), {
                showClose: false,
                closeOnClickModal: false,
                closeOnPressEscape: false,
                closeOnHashChange: false,
                confirmButtonLoading: false,
                showCancelButton: true,
                beforeClose: (action, instance, done) => {
                    if (action == 'confirm') {
                        this.doDelete('explorer.deleteFile', instance, done);
                    } else {
                        done();
                    }
                }
            }).then(({ value }) => {
                this.$message({
                    type: 'success',
                    message: this.$t('FILE_DELETED')
                });
            }).catch(() => {});
        },

        doCreateNew(task, instance, done) {
            instance.showCancelButton = false;
            instance.confirmButtonLoading = true;

            this.$ajax({
                task: task,
                name: instance.inputValue,
                path: this.contextItem.path,
            })
            .then(res => {
                if (res.error) {
                    instance.showCancelButton = true;
                    instance.confirmButtonLoading = false;
                    alert(res.error);
                } else {
                    return this.refreshNode(this.contextItem).then(() => done());
                }
            })
            .catch(error => {
                alert(this.$t('CREATE_FAILED'));
            });
        },

        doRename(task, instance, done) {
            instance.showCancelButton = false;
            instance.confirmButtonLoading = true;

            this.$ajax({
                task: task,
                newName: instance.inputValue,
                oldPath: this.contextItem.path,
            })
            .then(res => {
                if (res.error) {
                    instance.showCancelButton = true;
                    instance.confirmButtonLoading = false;
                    alert(res.error);
                } else {
                    const parent = this.getParent(this.treeData[0], this.contextItem.path);

                    this.refreshNode(parent).then(() => {
                        const eventName = this.contextItem.type === 'file' ? 'fileNameChanged' : 'folderNameChanged';

                        EventBus.emit(eventName, res.data, this.contextItem);

                        done();
                    });
                }
            })
            .catch(error => {
                alert(this.$t('RENAME_FAILED'));
            });
        },

        doDelete(task, instance, done) {
            instance.showCancelButton = false;
            instance.confirmButtonLoading = true;

            this.$ajax({
                task: task,
                path: this.contextItem.path,
            })
            .then(res => {
                if (res.error) {
                    instance.showCancelButton = true;
                    instance.confirmButtonLoading = false;
                    alert(res.error);
                } else {
                    const parent = this.getParent(this.treeData[0], this.contextItem.path);
                    const index = parent.children.findIndex(i => i.path === this.contextItem.path);
                    
                    parent.children.splice(index, 1);

                    return this.refreshNode(parent).then(() => { 
                        const eventName = this.contextItem.type === 'file' ? 'fileDeleted' : 'folderDeleted';

                        EventBus.emit(eventName, this.contextItem);
                        done();
                    });
                }
            })
            .catch(error => {
                alert(this.$t('DELETE_FAILED'));
            });
        },

        getParent(root, path) {
            let node;

            root.children.some(n => {
                if (n.path === path) {
                    return node = root;
                }

                if (n.children) {
                    return node = this.getParent(n, path);
                }
            });

            return node;
        },

        findItemByPath(root, path) {
            let node;

            if (root.path === path) {
                return root;
            }

            root.children.some(n => {
                if (n.path === path) {
                    return node = n;
                }

                if (n.children) {
                    return node = this.findItemByPath(n, path);
                }
            });

            return node;
        },
    }
}
</script>

<style lang="scss">
.e-tree {
    flex: 1;
    min-height: 0;
}

.e-folders {
    flex: 1;
    min-height: 0;

    ul.e-folders-list {
        min-width: max-content;

        ul {
            margin-left: 10px;
            padding-left: 10px;
            border-left: dashed 1px #ccc;
        }
    }

}

.permission-dialog {
    .permission-config {
        td {
            padding: 8px;
            line-height: 18px;
            text-align: left;
            vertical-align: top;
            border-bottom: 1px solid #ddd;
        }
    }
}

.el-loading-mask.compress-loading {
    direction: ltr;

    .el-loading-text {
        color: #ccc;
    }

    .el-loading-spinner .path {
        stroke: #ccc;
    }
}
</style>
