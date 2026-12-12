<template>
    <div class="ffexplorer-app">
        <el-button v-if="permissions.filesRead" :disabled="!fileRootLabel" type="primary" icon="el-icon-folder" @click="setApp('explorer')">File Manager</el-button>
        <el-button v-if="permissions.databaseRead" type="primary" icon="el-icon-coin" @click="setApp('database')">Database</el-button>
        <p v-if="!permissions.filesRead && !permissions.databaseRead">You do not have permission to browse files or database tables.</p>
        <p v-if="permissions.filesRead && !fileRootLabel">The File Manager root is unavailable. Check the component options.</p>
        <el-dialog
            v-if="permissions.filesRead && fileRootLabel"
            width="99%"
            class="ffexplorer-dialog explorer-app-dialog"
            :close-on-click-modal="false"
            :close-on-press-escape="false"
            :append-to-body="true"
            :visible.sync="explorerDialog"
            :before-close="handleClose"
            @opened="opened">
            <EApp v-show="app === 'explorer'"/>
        </el-dialog>
        <el-dialog
            v-if="permissions.databaseRead"
            width="99%"
            class="ffexplorer-dialog database-app-dialog"
            :close-on-click-modal="false"
            :close-on-press-escape="false"
            :append-to-body="true"
            :visible.sync="databaseDialog"
            :before-close="handleClose"
            @opened="opened">
            <DApp v-show="app === 'database'"/>
        </el-dialog>
    </div>
</template>

<script>
import EApp from './components/EApp.vue';
import DApp from './components/DApp.vue';

export default {
    components: {
        EApp,
        DApp,
    },

    data() {
        return {
            permissions: FF_EXPLORER_DATA.permissions,
            fileRootLabel: FF_EXPLORER_DATA.fileRootLabel,
            explorerDialog: false,
            databaseDialog: false,
        }
    },

    computed: {
        app() {
            return this.$store.state.app;
        }
    },

    methods: {
        opened() {
            jQuery(window).trigger('resize.ffexplorer');
        },

        setApp(app) {
            if (app === 'explorer') {
                this.explorerDialog = true;
            }
            
            if (app === 'database') {
                this.databaseDialog = true;
            }

            this.$store.dispatch('setApp', app);
        },

        handleClose() {
            this.explorerDialog = false;
            this.databaseDialog = false;
            this.$store.dispatch('setApp', '');
        }
    }
}
</script>

<style lang="scss">
.container-fluid.container-main {
    padding-bottom: 0;
}

.el-message-box__input input {
    height: 30px !important;
}

.ffexplorer-dialog.el-dialog__wrapper {
    overflow: hidden;

    .el-dialog {
        margin-top: 0 !important;
        width: 99%;
        height: 98%;
        top: 1%;
    }

    .el-dialog__body {
        padding: 0 20px;
    }

    .el-dialog__headerbtn {
        top: 4px;
        right: 4px;
    }

    .el-dialog__header {
        padding: 0px 20px 10px;
    }
}

.ffexplorer-dialog.database-app-dialog {
    .el-dialog__header {
        padding: 20px 20px 10px;
    }
}
</style>
