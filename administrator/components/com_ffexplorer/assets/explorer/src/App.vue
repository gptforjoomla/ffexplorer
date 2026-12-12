<template>
    <div class="ffexplorer-app">
        <el-button v-if="permissions.filesRead" :disabled="!fileRootLabel" type="primary" @click="explorerDialog = true">
            <template #icon><Folder /></template>
            {{ $t('FILE_MANAGER') }}
        </el-button>
        <el-button v-if="permissions.databaseRead" type="primary" @click="databaseDialog = true">
            <template #icon><Coin /></template>
            {{ $t('DATABASE') }}
        </el-button>
        <p v-if="!permissions.filesRead && !permissions.databaseRead">{{ $t('NO_ACCESS') }}</p>
        <p v-if="permissions.filesRead && !fileRootLabel">{{ $t('ROOT_UNAVAILABLE') }}</p>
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
import { Coin, Folder } from '@element-plus/icons-vue';
import EApp from './components/EApp.vue';
import DApp from './components/DApp.vue';

export default {
    components: { Coin, Folder, EApp, DApp },

    data() {
        return {
            permissions: FF_EXPLORER_DATA.permissions,
            fileRootLabel: FF_EXPLORER_DATA.fileRootLabel,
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
