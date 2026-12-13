<template>
    <div class="d-sidebar-items overflow-auto border p-1">
        <table class="d-item-list w-100">
            <tbody>
                <tr
                    class="d-item user-select-none"
                    v-for="item in filteredList"
                    :key="item.name"
                    :class="{active: item.name === activeTable}"
                    @click="selectTable(item.name)">
                    <td class="item-label">{{item.name}}</td>
                    <td class="item-size position-relative text-nowrap">
                        <span class="position-relative">{{parseSize(item.size)}}</span>
                        <div class="item-size-percent position-absolute top-0 bottom-0 rounded-1 opacity-50"
                            :style="{ width: getSizePercent(item.size) + '%' }"></div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<script>
import { mapStores } from 'pinia';
import { useExplorerStore } from '../store';

export default {

    data() {
        return {
            list: [],
            maxSize: 0,
        }
    },

    mounted() {
        this.$ajax({
            task: 'db.tableList'
        })
        .then(res => {
            if (res.error) {
                return alert(res.error);
            }

            if (res.data) {
                this.list = res.data;
                
                const sizes = res.data.map(item => +item.size);

                this.maxSize = sizes.reduce((a, b) => Math.max(a, b), 0);
            }
        });
    },

    computed: {
        ...mapStores(useExplorerStore),
        filteredList() {
            const keyword = this.explorerStore.databaseKeyword.toLowerCase();
        
            return this.list.filter(item => {
                return item.name.toLowerCase().indexOf(keyword) > -1;
            });
        },

        activeTable() {
            return this.explorerStore.activeTable;
        }
    },

    methods: {
        selectTable(name) {
            this.explorerStore.activeTable = name;
        },

        parseSize(size) {
            const kb = Math.round(size / 1024);

            if (kb < 1024) {
                return kb + ' kB';
            }
            
            const mb = Math.round(size / 1024 / 1024);
            if (mb < 1024) {
                return mb + ' mB';
            }

            const gB = Math.round(size / 1024 / 1024);
            return gB + ' gB';
        },

        getSizePercent(size) {
            const rouned = Math.round(size * 100 * 100 / this.maxSize);
            return rouned / 100;
        }
    }
}
</script>

<style lang="scss">
.d-sidebar-items {
    flex: 1;
    min-height: 0;

    .d-item-list {
        > tbody > tr {
            border-bottom: dashed 1px #ddd;
            cursor: pointer;
            transition: background-color 300ms;

            &:hover {
                background-color: rgba(221, 221, 221, 0.32);
            }

            &.active {
                background-color: #ccc;

                .item-size-percent {
                    background-color: #03A9F4;
                }
            }

            > td {
                padding: 3px;
            }
        }

        .item-size {
            text-align: right;
            border-left: dashed 1px #eaeaea;

            span {
                z-index: 1;
            }

            .item-size-percent {
                left: 0;
                right: 0;
                background-color: #d4d4d4;
                z-index: 0;
                transition: background-color 300ms;
            }
        }

        .item-label {
            word-break: normal;
        }
    }
}
</style>
