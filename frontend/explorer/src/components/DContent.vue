<template>
    <div class="d-content d-flex flex-column overflow-hidden"
        v-loading="loading">
        <div class="d-content-header d-flex flex-shrink-0">
            <div class="header-toolbar d-flex flex-wrap w-100 align-items-center gap-1 mb-1" v-if="table">
                <div class="d-flex flex-grow-1 flex-wrap gap-1">
                    <button
                        type="button"
                        class="btn btn-sm btn-success"
                        v-if="databaseWrite"
                        :disabled="!canInsert || loading || saving"
                        @click="openDialogInsert">{{ $t('INSERT') }}</button>
                    <button
                        type="button"
                        class="btn btn-sm btn-danger"
                        v-if="databaseWrite"
                        :disabled="!canModifySelection || saving"
                        @click="openDialogDelete">{{ $t('DELETE') }}</button>
                </div>
                <div class="filter-bar d-flex flex-wrap align-items-center gap-1 mw-100">
                    <div class="filter-col d-flex flex-wrap gap-1 mw-100">
                        <select class="form-select form-select-sm w-auto mw-100"
                            :title="filterCol || $t('FILTER_COLUMN')"
                            :aria-label="$t('FILTER_COLUMN')" v-model="filterCol">
                            <option value="">{{ $t('FILTER_COLUMN') }}</option>
                            <option v-for="column in filterColumns" :key="column" :value="column">{{ column }}</option>
                        </select>
                        <select class="form-select form-select-sm w-auto mw-100"
                            :aria-label="$t('FILTER_METHOD')" v-model="filterMethod">
                            <option value="equal">=</option>
                            <option value="like_both">{{ $t('LIKE_BOTH') }}</option>
                            <option value="like_start">{{ $t('LIKE_START') }}</option>
                            <option value="like_end">{{ $t('LIKE_END') }}</option>
                        </select>
                        <input type="text" class="form-control form-control-sm filter-value mw-100"
                            :placeholder="$t('FILTER_VALUE')" :aria-label="$t('FILTER_VALUE')" v-model="filterValue" />
                    </div>
                    <div class="d-flex flex-wrap gap-1 mw-100">
                        <button type="button" class="btn btn-sm btn-primary" @click="doFilter">{{ $t('FILTER') }}</button>
                        <button type="button" class="btn btn-sm btn-secondary" @click="clearFilter">{{ $t('CLEAR') }}</button>
                    </div>
                </div>
            </div>
            
        </div>
        <div class="d-content-inner border" :class="loading ? 'overflow-hidden' : 'overflow-auto'">
            <table class="d-content-table position-relative">
                <thead>
                    <tr>
                        <th v-for="column in columns" :key="column.name" class="position-sticky top-0">{{column.name}}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, row) in items"
                        :key="row" 
                        :class="{selected: activeRow === row}">
                        <td v-for="column in columns"
                            :key="column.name"
                            class="text-truncate user-select-none"
                            :class="{selected: activeRow === row && activeColumn === column.name}"
                            @click="selectNode(row, column.name)">{{formatCell(item[column.name])}}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-content-pagination d-flex flex-shrink-0 justify-content-end mt-1">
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
            body-class="p-2"
            footer-class="d-flex justify-content-end gap-1 p-2"
            :title="$t('DB_EDIT_TITLE', activeColumn)"
            v-model="dialogEdit">
            <textarea
                class="form-control"
                :aria-label="$t('DB_EDIT_TITLE', activeColumn)"
                v-model="dialogValue"
                rows="15"
                :disabled="saving"></textarea>
            <template #footer>
                <button type="button" class="btn btn-sm btn-secondary"
                    :disabled="saving"
                    @click="dialogEdit = false">{{ $t('CLOSE') }}</button>
                <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                    :disabled="saving" :aria-busy="saving" @click="saveNode">
                    <span v-if="saving" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    {{ $t('SAVE') }}
                </button>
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
            footer-class="d-flex justify-content-end gap-1"
            :title="$t('DB_INSERT_TITLE', table)"
            v-model="dialogInsert">
            <form ref="insertForm" class="form-insert" v-loading="saving" @submit.prevent="insertRecord">
                <table class="w-100"><tbody>
                    <tr v-for="column in cloneColumns" :key="column.name">
                        <th class="text-nowrap">{{column.name}}</th>
                        <td class="text-truncate">{{column.type}}</td>
                        <td class="text-truncate">
                            <span v-if="column.extra === 'auto_increment'">{{ $t('AUTO_INCREMENT') }}</span>
                            <span v-else-if="column.default === 'CURRENT_TIMESTAMP'">{{ $t('CURRENT_TIMESTAMP') }}</span>
                            <input
                                class="form-control form-control-sm"
                                type="text"
                                v-else
                                v-model="column.default"
                                :aria-label="column.name"
                                :name="column.name">
                        </td>
                    </tr>
                </tbody></table>
            </form>
            <template #footer>
                <button type="button" class="btn btn-sm btn-secondary"
                    :disabled="saving"
                    @click="dialogInsert = false">{{ $t('CLOSE') }}</button>
                <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                    :disabled="saving" :aria-busy="saving" @click="insertRecord">
                    <span v-if="saving" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    {{ $t('INSERT') }}
                </button>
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
            footer-class="d-flex justify-content-end gap-1"
            :title="$t('DB_DELETE_TITLE', table)"
            v-model="dialogDelete">
            <table class="w-100"><tbody>
                <tr v-for="(value, key) in activeItem" :key="key">
                    <th class="text-nowrap">{{key}}</th>
                    <td class="text-truncate">{{formatCell(value)}}</td>
                </tr>
            </tbody></table>
            <template #footer>
                <button type="button" class="btn btn-sm btn-secondary"
                    :disabled="saving"
                    @click="dialogDelete = false">{{ $t('CLOSE') }}</button>
                <button type="button" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1"
                    :disabled="saving" :aria-busy="saving" @click="deleteRecord">
                    <span v-if="saving" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    {{ $t('DELETE') }}
                </button>
            </template>
        </el-dialog>
    </div>
</template>

<script>
import { mapStores } from 'pinia';
import { useExplorerStore } from '../store';
import { explorerData } from '../utils';

export default {
    data() {
        return {
            databaseWrite: explorerData.permissions.databaseWrite,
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
    flex: 1;

    .el-loading-mask {
        z-index: 1000;
    }

    .d-content-header {
        min-height: 38px;

        .filter-col > .form-select {
            // Atum's RTL stylesheet mirrors the arrow even inside an LTR dialog.
            html[dir='rtl'] & {
                padding-inline: .5rem 1.75rem;
                background-position: right .5rem center;
            }
        }

        .filter-col > .filter-value {
            width: 150px;
        }
    }

    .d-content-inner {
        flex: 1;
        min-height: 0;
    }

    .d-content-table {
        th {
            text-align: unset;
            max-width: 300px;
            padding: 3px 10px;
            word-break: normal;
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
}

.dialog-insert {
    table > tbody > tr {
        border-bottom: dashed 1px #ddd;

        th {
            text-align: unset;
            padding: 5px;
        }

        td {
            padding: 5px;
            max-width: 300px;
        }
    }
}
</style>
