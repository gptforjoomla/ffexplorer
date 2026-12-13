<template>
    <div class="ffexplorer-app">
        <div class="d-flex flex-wrap gap-2">
            <button v-if="permissions.filesRead" type="button" class="btn btn-primary d-inline-flex align-items-center gap-2"
                :disabled="!fileRootLabel" @click="explorerDialog = true">
                <span class="icon-folder icon-fw" aria-hidden="true"></span>
                {{ $t('FILE_MANAGER') }}
            </button>
            <button v-if="permissions.databaseRead" type="button" class="btn btn-primary d-inline-flex align-items-center gap-2"
                @click="databaseDialog = true">
                <span class="icon-database icon-fw" aria-hidden="true"></span>
                {{ $t('DATABASE') }}
            </button>
        </div>
        <p v-if="!permissions.filesRead && !permissions.databaseRead">{{ $t('NO_ACCESS') }}</p>
        <p v-if="permissions.filesRead && !fileRootLabel">{{ $t('ROOT_UNAVAILABLE') }}</p>
        <section v-if="(permissions.filesRead && fileRootLabel) || permissions.databaseRead"
            class="card mt-3" :dir="isPersian ? 'rtl' : 'ltr'" aria-labelledby="ffexplorer-guide-title">
            <div class="card-body">
                <h2 id="ffexplorer-guide-title" class="h5 mb-3">{{ $t('HELP_TITLE') }}</h2>
                <div class="row row-cols-1 row-cols-lg-2 g-3">
                    <div v-if="permissions.filesRead && fileRootLabel" class="col">
                        <h3 class="h6">{{ $t('FILE_MANAGER') }}</h3>
                        <ul class="d-grid gap-2 mb-0">
                            <li><kbd dir="ltr">Enter</kbd> {{ $t('HELP_FILE_OPEN') }}</li>
                            <li><kbd dir="ltr">Shift + F10</kbd> {{ $t('HELP_FILE_MENU') }}</li>
                            <li v-if="permissions.filesWrite">
                                <span class="d-inline-flex align-items-center gap-1" dir="ltr">
                                    <kbd>Ctrl + S</kbd><span>/</span><kbd>⌘ + S</kbd>
                                </span>
                                {{ $t('HELP_FILE_SAVE') }}
                            </li>
                        </ul>
                    </div>
                    <div v-if="permissions.databaseRead" class="col">
                        <h3 class="h6">{{ $t('DATABASE') }}</h3>
                        <ul class="d-grid gap-2 mb-0">
                            <li>{{ $t('HELP_DB_FILTER') }}</li>
                            <li v-if="permissions.databaseWrite">{{ $t('HELP_DB_EDIT') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
        <el-dialog
            v-if="permissions.filesRead && fileRootLabel"
            v-model="explorerDialog"
            :title="$t('FILE_MANAGER')"
            width="99%"
            top="1vh"
            class="ffexplorer-dialog d-flex flex-column"
            body-class="d-flex flex-column"
            modal-class="ffexplorer-overlay"
            :close-on-click-modal="false"
            :close-on-press-escape="false"
            :append-to="$overlayTarget">
            <EApp />
        </el-dialog>
        <el-dialog
            v-if="permissions.databaseRead"
            v-model="databaseDialog"
            :title="$t('DATABASE')"
            width="99%"
            top="1vh"
            class="ffexplorer-dialog d-flex flex-column"
            body-class="d-flex flex-column"
            modal-class="ffexplorer-overlay"
            :close-on-click-modal="false"
            :close-on-press-escape="false"
            :append-to="$overlayTarget">
            <DApp />
        </el-dialog>
    </div>
</template>

<script>
import EApp from './components/EApp.vue';
import DApp from './components/DApp.vue';
import { explorerData } from './utils';

export default {
    components: { EApp, DApp },

    data() {
        return {
            permissions: explorerData.permissions,
            fileRootLabel: explorerData.fileRootLabel,
            isPersian: explorerData.locale === 'fa-IR',
            explorerDialog: false,
            databaseDialog: false,
        };
    },
};
</script>

<style lang="scss">
.container-fluid.container-main {
    padding-bottom: 0;
}

.el-message-box__input input {
    height: 30px !important;
}

.ffexplorer-overlay .el-overlay-dialog {
    overflow: hidden;
}

.el-dialog.ffexplorer-dialog {
    --el-dialog-padding-primary: 0;
    height: 98vh;

    .el-dialog__body {
        flex: 1;
        min-height: 0;
        padding: 0 20px 12px;
    }

    .el-dialog__header {
        padding: 8px 48px 0 20px;
    }

    .el-dialog__headerbtn {
        top: 0;
        right: 4px;
        width: 36px;
        height: 32px;
    }
}

.ffexplorer-workspace {
    min-height: 0;
}
</style>
