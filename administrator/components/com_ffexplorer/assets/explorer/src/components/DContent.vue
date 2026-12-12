<template>
    <div class="d-content" 
        v-loading="loading">
        <div class="d-content-header">
            <div class="header-toolbar" v-if="table">
                <div class="header-toolbar-col" style="margin-right: 10px; flex-grow: 1;">
                    <el-button 
                        size="small"
                        v-if="databaseWrite"
                        :disabled="!canInsert || loading || saving"
                        type="success"
                        @click="openDialogInsert">{{ $t('INSERT') }}</el-button>
                    <el-button 
                        size="small" 
                        v-if="databaseWrite"
                        :disabled="!canModifySelection || saving"
                        type="danger"
                        @click="openDialogDelete">{{ $t('DELETE') }}</el-button>
                </div>
                <div class="header-toolbar-col filter-bar">
                    <div class="filter-col" style="margin-right: 5px; display: flex;">
                        <!-- Atum hides tooltip poppers without the show class. -->
                        <el-select size="small" clearable v-model="filterCol" popper-class="show" :append-to="$overlayTarget">
                            <el-option 
                                v-for="col in filterColumns" 
                                :key="col"
                                :value="col"
                                :label="col" />
                        </el-select>
                        <el-select size="small" v-model="filterMethod" popper-class="show" :append-to="$overlayTarget">
                            <el-option :key="'equal'" :value="'equal'"  :label="'='"></el-option>
                            <el-option :key="'like_both'" :value="'like_both'" :label="$t('LIKE_BOTH')"></el-option>
                            <el-option :key="'like_start'" :value="'like_start'" :label="$t('LIKE_START')"></el-option>
                            <el-option :key="'like_end'" :value="'like_end'" :label="$t('LIKE_END')"></el-option>
                        </el-select>
                        <el-input size="small" :placeholder="$t('FILTER_VALUE')" v-model="filterValue" />
                    </div>
                    <div class="filter-col">
                        <el-button size="small" type="primary" @click="doFilter">{{ $t('FILTER') }}</el-button>
                        <el-button size="small" @click="clearFilter">{{ $t('CLEAR') }}</el-button>
                    </div>
                </div>
            </div>
            
        </div>
        <div class="d-content-inner" :style="{overflow: loading ? 'hidden' : 'auto'}">
            <table class="d-content-table">
                <thead>
                    <tr>
                        <th v-for="column in columns" :key="column.name">{{column.name}}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, row) in items"
                        :key="row" 
                        :class="{selected: activeRow === row}">
                        <td v-for="column in columns"
                            :key="column.name"
                            :class="{selected: activeRow === row && activeColumn === column.name}"
                            @click="selectNode(row, column.name)">{{formatCell(item[column.name])}}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-content-pagination">
            <el-pagination
                layout="jumper, prev, pager, next"
                :page-size="50"
                :hide-on-single-page="true"
                :current-page="currentPage"
                :total="total"
                @update:current-page="changePage">
            </el-pagination>
        </div>
        <el-dialog
            width="60%"
            :append-to="$overlayTarget"
            :close-on-click-modal="false"
            :close-on-press-escape="!saving"
            :show-close="!saving"
            :destroy-on-close="true"
            class="dialog-edit"
            :title="$t('DB_EDIT_TITLE', activeColumn)"
            v-model="dialogEdit">
            <textarea 
                v-model="dialogValue" 
                style="width: 100%; box-sizing: border-box;" 
                rows="15"
                :disabled="saving"></textarea>
            <template #footer>
                <el-button 
                    size="small" 
                    :disabled="saving"
                    @click="dialogEdit = false">{{ $t('CLOSE') }}</el-button>
                <el-button 
                    size="small" 
                    type="primary" 
                    :loading="saving"
                    @click="saveNode">{{ $t('SAVE') }}</el-button>
            </template>
        </el-dialog>
        <el-dialog
            width="60%"
            :append-to="$overlayTarget"
            :close-on-click-modal="false"
            :close-on-press-escape="!saving"
            :show-close="!saving"
            :destroy-on-close="true"
            class="dialog-insert"
            :title="$t('DB_INSERT_TITLE', table)"
            v-model="dialogInsert">
            <form ref="insertForm" class="form-insert" v-loading="saving" @submit.prevent="insertRecord">
                <table><tbody>
                    <tr v-for="column in cloneColumns" :key="column.name">
                        <th>{{column.name}}</th>
                        <td>{{column.type}}</td>
                        <td>
                            <span v-if="column.extra === 'auto_increment'">{{ $t('AUTO_INCREMENT') }}</span>
                            <span v-else-if="column.default === 'CURRENT_TIMESTAMP'">{{ $t('CURRENT_TIMESTAMP') }}</span>
                            <input 
                                type="text"
                                v-else 
                                v-model="column.default"
                                :name="column.name">
                        </td>
                    </tr>
                </tbody></table>
            </form>
            <template #footer>
                <el-button 
                    size="small" 
                    :disabled="saving"
                    @click="dialogInsert = false">{{ $t('CLOSE') }}</el-button>
                <el-button 
                    size="small" 
                    type="primary" 
                    :loading="saving"
                    @click="insertRecord">{{ $t('INSERT') }}</el-button>
            </template>
        </el-dialog>
        <el-dialog
            width="50%"
            :append-to="$overlayTarget"
            :close-on-click-modal="false"
            :close-on-press-escape="!saving"
            :show-close="!saving"
            :destroy-on-close="true"
            class="dialog-insert"
            :title="$t('DB_DELETE_TITLE', table)"
            v-model="dialogDelete">
            <table><tbody>
                <tr v-for="(value, key) in activeItem" :key="key">
                    <th>{{key}}</th>
                    <td>{{formatCell(value)}}</td>
                </tr>
            </tbody></table>
            <template #footer>
                <el-button 
                    size="small" 
                    :disabled="saving"
                    @click="dialogDelete = false">{{ $t('CLOSE') }}</el-button>
                <el-button 
                    size="small" 
                    type="primary" 
                    :loading="saving"
                    @click="deleteRecord">{{ $t('DELETE') }}</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script>
import { mapStores } from 'pinia';
import { useExplorerStore } from '../store';

export default {
    data() {
        return {
            databaseWrite: FF_EXPLORER_DATA.permissions.databaseWrite,
            columns: [],
            cloneColumns: [],
            items: [],
            recordKeys: [],
            loadedTable: '',
            requestId: 0,
            canEditRows: false,
            canInsert: false,
            total: 0,
            loading: false,
            currentPage: 1,
            activeColumn: '',
            activeRow: -1,
            dialogValue: '',
            dialogEdit: false,
            saving: false,
            dialogInsert: false,
            dialogDelete: false,
            filterCol: '',
            filterValue: '',
            filterMethod: 'equal',
            appliedFilter: {},
        };
    },

    beforeUnmount() {
        ++this.requestId;
    },

    computed: {
        ...mapStores(useExplorerStore),
        table() {
            return this.explorerStore.activeTable;
        },

        filterColumns() {
            return this.columns.map(column => column.name);
        },

        activeItem() {
            return this.items[this.activeRow] || {};
        },

        canModifySelection() {
            return this.databaseWrite && this.canEditRows && !this.loading &&
                this.loadedTable === this.table && typeof this.recordKeys[this.activeRow] === 'string';
        },
    },

    watch: {
        table() {
            this.loadedTable = '';
            this.columns = [];
            this.items = [];
            this.recordKeys = [];
            this.total = 0;
            this.canInsert = false;
            this.canEditRows = false;
            this.dialogInsert = false;
            this.clearFilter();
        },
    },

    methods: {
        clearFilter() {
            this.filterCol = '';
            this.filterValue = '';
            this.filterMethod = 'equal';
            this.doFilter();
        },

        doFilter() {
            const { filterCol, filterValue, filterMethod } = this;
            this.appliedFilter = { filterCol: filterCol || '', filterValue, filterMethod };
            this.currentPage = 1;
            this.resetScrollPosition();
            this.initTable();
        },

        openDialogDelete() {
            if (this.canModifySelection && !this.saving) {
                this.dialogDelete = true;
            }
        },

        deleteRecord() {
            if (this.dialogDelete && this.canModifySelection) {
                this.mutate('db.deleteRecord', {
                    recordKey: this.recordKeys[this.activeRow],
                }, this.$t('DB_DELETED'));
            }
        },

        openDialogInsert() {
            if (this.databaseWrite && this.canInsert && !this.loading && !this.saving) {
                this.cloneColumns = this.columns.map(column => ({ ...column }));
                this.dialogInsert = true;
            }
        },

        insertRecord() {
            if (this.dialogInsert && this.databaseWrite && this.canInsert && !this.loading) {
                const data = jQuery(this.$refs.insertForm).serializeArray();
                this.mutate('db.insertRecord', { data: JSON.stringify(data) }, this.$t('DB_INSERTED'));
            }
        },

        saveNode() {
            if (this.dialogEdit && this.canModifySelection) {
                this.mutate('db.saveNode', {
                    recordKey: this.recordKeys[this.activeRow],
                    column: this.activeColumn,
                    value: this.dialogValue,
                }, this.$t('DB_SAVED'));
            }
        },

        async mutate(task, data, message) {
            if (this.saving || this.loadedTable !== this.table) {
                return;
            }

            const table = this.table;
            this.saving = true;

            try {
                const response = await this.$ajax({ task, table, ...data });

                if (!response.success) {
                    alert(response.error || this.$t('DB_FAILED'));
                    return;
                }

                this.$message({ type: 'success', message });

                if (table === this.table) {
                    this.dialogInsert = false;
                    await this.initTable();
                }
            } catch {
                alert(this.$t('DB_FAILED'));
            } finally {
                this.saving = false;
            }
        },

        resetActiveNode() {
            this.activeRow = -1;
            this.activeColumn = '';
            this.dialogValue = '';
            this.dialogEdit = false;
            this.dialogDelete = false;
        },

        changePage(page) {
            if (this.currentPage !== page) {
                this.currentPage = page;
                this.resetScrollPosition();
                this.initTable();
            }
        },

        selectNode(row, column) {
            if (this.loading || this.saving || this.loadedTable !== this.table) {
                return;
            }

            const sameCell = this.activeRow === row && this.activeColumn === column;
            this.activeRow = row;
            this.activeColumn = column;

            if (sameCell && this.canModifySelection) {
                const value = this.activeItem[column];
                this.dialogValue = value === null ? '' : String(value);
                this.dialogEdit = true;
            }
        },

        formatCell(value) {
            return value === null || value === undefined ? '' : String(value).substring(0, 100);
        },

        async initTable() {
            const table = this.table;
            const request = ++this.requestId;
            this.resetActiveNode();

            if (!table) {
                this.loading = false;
                return;
            }

            this.loading = true;
            this.loadedTable = '';
            const isCurrent = () => request === this.requestId && table === this.table;

            try {
                const response = await this.$ajax({
                    task: 'db.initTable',
                    name: table,
                    page: this.currentPage,
                    ...this.appliedFilter,
                });

                if (!isCurrent()) {
                    return;
                }

                if (!response.data) {
                    alert(response.error || this.$t('TABLE_LOAD_FAILED'));
                    return;
                }

                const { columns, total, items, page, recordKeys, canEditRows, canInsert } = response.data;
                Object.assign(this, { columns, total, items, recordKeys, canEditRows, canInsert });
                this.currentPage = page;
                this.loadedTable = table;
            } catch {
                if (isCurrent()) {
                    alert(this.$t('TABLE_LOAD_FAILED'));
                }
            } finally {
                if (isCurrent()) {
                    this.loading = false;
                }
            }
        },

        resetScrollPosition() {
            const scroll = this.$el.querySelector('.d-content-inner');
            scroll.scrollTop = 0;
            scroll.scrollLeft = 0;
        },
    },
};
</script>

<style lang="scss">
.d-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    margin-left: 10px;
    overflow: hidden;

    .el-loading-mask {
        z-index: 1000;
    }

    .d-content-header {
        flex: none;
        min-height: 38px;
        display: flex;

        .header-toolbar {
            flex: 1;
            display: flex;
            flex-wrap: wrap;

            .header-toolbar-col {
                margin-bottom: 5px;
            }

            .filter-bar {
                display: flex;
                flex-wrap: wrap;

                .filter-col {
                    margin-bottom: 5px;
                }
            }

            .filter-col > .el-select {
                width: 120px;
                margin-inline-end: 4px;
            }

            .filter-col > .el-input {
                width: 150px;
            }
        }
    }

    .d-content-inner {
        flex: 1;
        min-height: 0;
        overflow: auto;
        border: solid 1px #ddd;
    }

    .d-content-table {
        position: relative;

        th {
            text-align: unset;
            max-width: 300px;
            padding: 3px 10px;
            word-break: normal;
            position: sticky;
            top: 0;
            background-color: #eee;
            box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.4);
            border-right: solid 1px #ddd;
            border-bottom: solid 1px #ddd;
        }

        tr {
            transition: background-color 300ms;

            &.selected {
                background-color: rgba(0, 0, 0, 0.1);
            }

            > td {
                max-width: 300px;
                padding: 3px 10px;
                overflow: hidden;
                white-space: nowrap;
                text-overflow: ellipsis;
                user-select: none;
                transition: background-color 300ms;
                border-right: solid 1px #ddd;
                border-bottom: solid 1px #ddd;

                &.selected {
                    background-color: rgba(103, 186, 224, 0.73);
                    outline: dashed 1px #3a8ee6;
                }
            }
        }
    }

    .d-content-pagination {
        display: flex;
        flex: none;
        justify-content: flex-end;
        margin-top: 5px;
    }

    .el-button + .el-button {
        margin-inline-start: 4px;
    }
}

.dialog-edit {
    .el-dialog__body {
        padding: 10px;
    }
    
    .el-dialog__footer {
        padding: 10px;
    }
}

.dialog-insert {
    table {
        width: 100%;

        > tbody > tr {
            border-bottom: dashed 1px #ddd;

            th {
                text-align: unset;
                padding: 5px;
                white-space: nowrap;
            }

            td {
                padding: 5px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                max-width: 300px;

                input {
                    margin: 0;
                }
            }
        }
    }
}
</style>
