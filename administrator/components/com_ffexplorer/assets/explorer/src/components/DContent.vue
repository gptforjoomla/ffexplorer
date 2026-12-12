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
                        @click="openDialogInsert">Insert</el-button>
                    <el-button 
                        size="small" 
                        v-if="databaseWrite"
                        :disabled="!canModifySelection || saving"
                        type="danger"
                        @click="openDialogDelete">Delete</el-button>
                </div>
                <div class="header-toolbar-col filter-bar">
                    <div class="filter-col" style="margin-right: 5px; display: flex;">
                        <el-select size="small" clearable v-model="filterCol">
                            <el-option 
                                v-for="col in filterColumns" 
                                :key="col"
                                :value="col" >{{col}}</el-option>
                        </el-select>
                        <el-select size="small" v-model="filterMethod">
                            <el-option :key="'equal'" :value="'equal'"  :label="'='"></el-option>
                            <el-option :key="'like_both'" :value="'like_both'" :label="'like %...%'"></el-option>
                            <el-option :key="'like_start'" :value="'like_start'" :label="'like ...%'"></el-option>
                            <el-option :key="'like_end'" :value="'like_end'" :label="'like %...'"></el-option>
                        </el-select>
                        <el-input size="small" placeholder="value of column" v-model="filterValue" />
                    </div>
                    <div class="filter-col">
                        <el-button size="small" type="primary" @click="doFilter">Filter</el-button>
                        <el-button size="small" @click="clearFilter">Clear</el-button>
                    </div>
                </div>
            </div>
            
        </div>
        <div class="d-content-inner" :style="{height, overflow: loading ? 'hidden' : 'auto'}">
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
        <div style="margin-top: 5px; text-align: right;">
            <el-pagination
                layout="jumper, prev, pager, next"
                :page-size="50"
                :hide-on-single-page="true"
                :current-page="currentPage"
                :total="total"
                @current-change="changePage">
            </el-pagination>
        </div>
        <el-dialog
            width="60%"
            :append-to-body="true"
            :close-on-click-modal="false"
            :close-on-press-escape="!saving"
            :show-close="!saving"
            :destroy-on-close="true"
            :custom-class="'dialog-edit'"
            :title="activeColumn + ' - Editor'"
            :visible.sync="dialogEdit">
            <textarea 
                v-model="dialogValue" 
                style="width: 100%; box-sizing: border-box;" 
                rows="15"
                :disabled="saving"></textarea>
            <span slot="footer" class="dialog-footer">
                <el-button 
                    size="small" 
                    :disabled="saving"
                    @click="dialogEdit = false">Close</el-button>
                <el-button 
                    size="small" 
                    type="primary" 
                    :loading="saving"
                    @click="saveNode">Save</el-button>
            </span>
        </el-dialog>
        <el-dialog
            width="60%"
            :append-to-body="true"
            :close-on-click-modal="false"
            :close-on-press-escape="!saving"
            :show-close="!saving"
            :destroy-on-close="true"
            :custom-class="'dialog-insert'"
            :title="table + ' - Insert record'"
            :visible.sync="dialogInsert">
            <form class="form-insert" v-loading="saving">
                <table>
                    <tr v-for="column in cloneColumns" :key="column.name">
                        <th>{{column.name}}</th>
                        <td>{{column.type}}</td>
                        <td>
                            <span v-if="column.extra === 'auto_increment'">Auto Increment</span>
                            <span v-else-if="column.default === 'CURRENT_TIMESTAMP'">Current Timestamp</span>
                            <input 
                                type="text"
                                v-else 
                                v-model="column.default"
                                :name="column.name">
                        </td>
                    </tr>
                </table>
            </form>
            <span slot="footer" class="dialog-footer">
                <el-button 
                    size="small" 
                    :disabled="saving"
                    @click="dialogInsert = false">Close</el-button>
                <el-button 
                    size="small" 
                    type="primary" 
                    :loading="saving"
                    @click="insertRecord">Insert</el-button>
            </span>
        </el-dialog>
        <el-dialog
            width="50%"
            :append-to-body="true"
            :close-on-click-modal="false"
            :close-on-press-escape="!saving"
            :show-close="!saving"
            :destroy-on-close="true"
            :custom-class="'dialog-insert'"
            :title="'Table `' + table + '`: Do you want to delete this record?'"
            :visible.sync="dialogDelete">
            <table>
                <tr v-for="(value, key) in activeItem" :key="key">
                    <th>{{key}}</th>
                    <td>{{formatCell(value)}}</td>
                </tr>
            </table>
            <span slot="footer" class="dialog-footer">
                <el-button 
                    size="small" 
                    :disabled="saving"
                    @click="dialogDelete = false">Close</el-button>
                <el-button 
                    size="small" 
                    type="primary" 
                    :loading="saving"
                    @click="deleteRecord">Delete</el-button>
            </span>
        </el-dialog>
    </div>
</template>

<script>
import debounce from 'lodash/debounce';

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
            height: '0px',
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

    mounted() {
        this.setContentHeight();
        jQuery(window).on('resize.ffexplorer', this.setContentHeight);
    },

    beforeDestroy() {
        jQuery(window).off('resize.ffexplorer', this.setContentHeight);
        this.setContentHeight.cancel();
    },

    computed: {
        table() {
            return this.$store.state.activeTable;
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
            this.appliedFilter = { filterCol, filterValue, filterMethod };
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
                }, 'Record deleted.');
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
                const data = jQuery('form.form-insert').serializeArray();
                this.mutate('db.insertRecord', { data: JSON.stringify(data) }, 'Record inserted.');
            }
        },

        saveNode() {
            if (this.dialogEdit && this.canModifySelection) {
                this.mutate('db.saveNode', {
                    recordKey: this.recordKeys[this.activeRow],
                    column: this.activeColumn,
                    value: this.dialogValue,
                }, 'Record saved.');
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
                    alert(response.error || 'The database operation failed.');
                    return;
                }

                this.$message({ type: 'success', message });

                if (table === this.table) {
                    this.dialogInsert = false;
                    await this.initTable();
                }
            } catch {
                alert('The database operation failed.');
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

        setContentHeight: debounce(function () {
            const $inner = jQuery(this.$el).find('.d-content-inner');
            if ($inner.length) {
                this.height = (jQuery(window).height() - $inner.offset().top - 50) + 'px';
            }
        }, 100),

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
                    alert(response.error || 'Could not load the table.');
                    return;
                }

                const { columns, total, items, page, recordKeys, canEditRows, canInsert } = response.data;
                Object.assign(this, { columns, total, items, recordKeys, canEditRows, canInsert });
                this.currentPage = page;
                this.loadedTable = table;
                this.setContentHeight();
            } catch {
                if (isCurrent()) {
                    alert('Could not load the table.');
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
    margin-left: 10px;
    overflow: hidden;

    .el-loading-mask {
        z-index: 1000;
    }

    .d-content-header {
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

            select {
                width: unset;
                margin: 0;
            }

            input {
                margin: 0;
                width: 150px;
            }
        }
    }

    .d-content-inner {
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

    .el-select {
        .el-input__inner {
            background-color: unset;
        }
    }

    .el-button + .el-button {
        margin-left: 0;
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

        > tr {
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
