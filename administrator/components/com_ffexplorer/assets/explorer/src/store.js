import { defineStore } from 'pinia';

export const useExplorerStore = defineStore('explorer', {
    state: () => ({
        selectedPath: '',
        lockedFiles: [],
        history: [],
        databaseKeyword: '',
        activeTable: '',
    }),

    actions: {
        lock(path) {
            if (!this.lockedFiles.includes(path)) {
                this.lockedFiles.push(path);
            }
        },

        unlock(path) {
            this.lockedFiles = this.lockedFiles.filter(file => file !== path);
        },

        setHistory(path) {
            this.deleteHistory(path);
            this.history.push(path);
        },

        deleteHistory(path) {
            this.history = this.history.filter(file => file !== path);
        },
    },
});
