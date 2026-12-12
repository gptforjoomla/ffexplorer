<template>
    <div class="e-content-editor"></div>
</template>

<script>
import {EventBus} from '../event-bus';
import { mapStores } from 'pinia';
import { useExplorerStore } from '../store';
import { translate } from '../utils';

let editor = null;
let editorModule;
let eData = Object.create(null);
let modelNumber = 0;
let snippetsRegistered = false;

const languages = {
    css: 'css',
    gitignore: 'markdown',
    html: 'html',
    ini: 'ini',
    js: 'javascript',
    json: 'json',
    less: 'less',
    md: 'markdown',
    php: 'php',
    scss: 'scss',
    sql: 'mysql',
    svg: 'html',
    ts: 'typescript',
    xml: 'xml',
};

export default {
    emits: ['remove-file', 'status-change'],

    data() {
        return {
            current: '',
            stopListening: [],
            isUnmounted: false,
        }
    },

    mounted() {
        this.stopListening = [
            EventBus.on('fileNameChanged', this.onFileNameChanged),
            EventBus.on('fileDeleted', this.onFileDeleted),
            EventBus.on('folderNameChanged', this.onFolderNameChanged),
            EventBus.on('folderDeleted', this.onFolderDeleted),
        ];
    },

    beforeUnmount() {
        this.isUnmounted = true;
        this.stopListening.forEach(stop => stop());
        this.resetEditor();
        Object.values(eData).forEach(data => data.model.dispose());
        eData = Object.create(null);
    },

    computed: {
        ...mapStores(useExplorerStore),
    },

    methods: {
        renameModel(oldPath, newPath) {
            const data = eData[oldPath];

            if (!data) {
                return;
            }

            data.path = newPath;
            eData[newPath] = data;
            delete eData[oldPath];
            if (this.current === oldPath) {
                this.current = newPath;
            }
        },

        onFileNameChanged(newFile, oldFile) {
            this.renameModel(oldFile.path, newFile.path);
        },

        onFolderNameChanged(newFolder, oldFolder) {
            for (const path of Object.keys(eData)) {
                if (path.startsWith(oldFolder.path + '\\')) {
                    this.renameModel(path, newFolder.path + path.slice(oldFolder.path.length));
                }
            }
        },

        onFileDeleted({ path }) {
            const data = eData[path];
            if (data) {
                data.readOnly = true;
                if (this.current === path) {
                    editor?.updateOptions({readOnly: true});
                }
            }
        },

        onFolderDeleted({ path: folder }) {
            for (const path of Object.keys(eData)) {
                if (path.startsWith(folder + '\\')) {
                    this.onFileDeleted({ path });
                }
            }
        },

        async initEditor(file, force) {
            const path = file.path;
            let monaco;

            try {
                monaco = await this.createEditor();
            } catch (error) {
                if (this.isUnmounted) {
                    return;
                }
                console.error(this.$t('EDITOR_LOAD_FAILED'), error);
                alert(this.$t('EDITOR_LOAD_FAILED'));
                this.emitEditorStatus({status: 'normal', path});
                this.$emit('remove-file', path);
                return;
            }

            if (this.isUnmounted || (this.current === path && !force)) {
                return;
            }

            if (this.current && eData[this.current]) {
                eData[this.current].state = editor.saveViewState();
            }

            this.current = path;
            const existing = eData[path];
            let data = existing;

            if (!data) {
                const language = this.parseLanguage(file.name);
                const uri = monaco.Uri.from({
                    scheme: 'inmemory',
                    path: '/ffexplorer/' + (++modelNumber) + '/' + file.name,
                });
                const model = monaco.editor.createModel('', language, uri);

                data = {
                    model,
                    state: null,
                    lastSaved: model.getAlternativeVersionId(),
                    status: 'normal',
                    readOnly: true,
                    path,
                };

                eData[path] = data;
                model.onDidChangeContent(() => {
                    if (data.status === 'opening' || data.status === 'saving') {
                        return;
                    }

                    this.checkDirty(data);
                    this.emitEditorStatus(data);
                });
            }

            if (data.status === 'opening' || data.status === 'saving' || (existing && !force)) {
                this.updateEditor(data);
                return;
            }

            const wasReadOnly = data.readOnly;
            data.status = 'opening';
            data.readOnly = true;
            this.emitEditorStatus(data);
            const store = this.explorerStore;
            store.lock(path);
            this.updateEditor(data);

            try {
                const {content} = await this.getFileContent(path);
                if (this.isUnmounted) {
                    return;
                }
                data.model.setValue(content);
                data.lastSaved = data.model.getAlternativeVersionId();
                data.status = 'normal';
                data.readOnly = !FF_EXPLORER_DATA.permissions.filesWrite;
                this.emitEditorStatus(data);

                if (this.current === data.path) {
                    editor.updateOptions({readOnly: data.readOnly});
                }
            } catch {
                if (this.isUnmounted) {
                    return;
                }
                alert(this.$t('FILE_OPEN_FAILED'));
                data.readOnly = wasReadOnly;
                this.checkDirty(data);
                this.emitEditorStatus(data);

                if (!existing) {
                    this.$emit('remove-file', data.path);
                } else if (this.current === data.path) {
                    editor.updateOptions({readOnly: data.readOnly});
                }
            } finally {
                store.unlock(path);
            }
        },


        checkDirty(data) {
            const isDirty = data.lastSaved !== data.model.getAlternativeVersionId();
            data.status = isDirty ? 'dirty' : 'normal';
        },

        updateEditor({model, state, readOnly}) {
            editor.setModel(model);
            editor.restoreViewState(state);
            editor.updateOptions({
                readOnly: readOnly
            });

            editor.layout();
            editor.focus();
        },

        parseLanguage(name) {
            const dot = name.lastIndexOf('.');
            const extension = dot === -1 ? '' : name.slice(dot + 1).toLowerCase();
            return languages[extension] || 'plaintext';
        },


        saveContent(path, content) {
            return new Promise((resolve, reject) => {
                this.$ajax({
                    task: 'explorer.saveContent',
                    path,
                    content,
                })
                .then(res => {
                    resolve(res);
                })
                .catch(error => {
                    reject(error);
                });
            });
        },

        emitEditorStatus({status, path}) {
            this.$emit('status-change', {
                status,
                path,
            });
        },

        getFileContent(path) {
            return new Promise((resolve, reject) => {
                this.$ajax({
                    task: 'explorer.openFile',
                    path: path
                })
                .then(res => {
                    if (!res || res.error) {
                        reject();
                    } else {
                        resolve(res);
                    }
                })
                .catch(error => {
                    reject();
                });
            });
        },

        addSnippet(monaco) {
            monaco.languages.registerCompletionItemProvider('php', {
                provideCompletionItems: function(model, position) {
                    const textUntilPosition = model.getValueInRange({startLineNumber: 1, startColumn: 1, endLineNumber: position.lineNumber, endColumn: position.column});
                    const fragsA = textUntilPosition.split('<?php');
                    const fragsB = textUntilPosition.split('?>');
                    if (textUntilPosition.indexOf('<?php') === -1) {
                        return;
                    }

                    if (fragsB.length === 1 || fragsB.pop().length > fragsA.pop().length) {
                        const word = model.getWordUntilPosition(position);
                        const range = {
                            startLineNumber: position.lineNumber,
                            endLineNumber: position.lineNumber,
                            startColumn: word.startColumn,
                            endColumn: word.endColumn
                        };
                        return {
                            suggestions: [
                                {
                                    label: 'pre',
                                    kind: monaco.languages.CompletionItemKind.Function,
                                    documentation: translate('PRINT_RESULT'),
                                    insertText: "echo '<pre>' . print_r(${1:true}, 1) . '</pre>';",
                                    insertTextRules: monaco.languages.CompletionItemInsertTextRule.InsertAsSnippet,
                                    range: range
                                },
                                {
                                    label: 'd',
                                    kind: monaco.languages.CompletionItemKind.Function,
                                    documentation: translate('PRINT_AND_EXIT'),
                                    insertText: "die('<pre>'.print_r(${1:true}, 1).'</pre>');",
                                    insertTextRules: monaco.languages.CompletionItemInsertTextRule.InsertAsSnippet,
                                    range: range
                                }
                            ]
                        };
                    }
                }
            });

            monaco.languages.registerCompletionItemProvider('javascript', {
                provideCompletionItems: function(model, position) {
                    const word = model.getWordUntilPosition(position);
                    const range = {
                        startLineNumber: position.lineNumber,
                        endLineNumber: position.lineNumber,
                        startColumn: word.startColumn,
                        endColumn: word.endColumn
                    };
                    return {
                        suggestions: [
                            {
                                label: 'cl',
                                kind: monaco.languages.CompletionItemKind.Function,
                                documentation: "console.log",
                                insertText: "console.log(${1:true});",
                                insertTextRules: monaco.languages.CompletionItemInsertTextRule.InsertAsSnippet,
                                range: range
                            },
                        ]
                    };
                }
            });
        },

        async createEditor() {
            if (!editorModule) {
                editorModule = import(/* webpackChunkName: "monaco" */ '../monaco').catch(error => {
                    editorModule = null;
                    throw error;
                });
            }

            const {default: monaco} = await editorModule;
            if (this.isUnmounted || editor) {
                return monaco;
            }

            if (!snippetsRegistered) {
                this.addSnippet(monaco);
                snippetsRegistered = true;
            }

            editor = monaco.editor.create(this.$el, {model: null, automaticLayout: true});
            editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyS, async () => {
                const path = this.current;
                const data = eData[path];

                if (!data || data.status === 'saving' || data.readOnly) {
                    return;
                }

                data.status = 'saving';
                this.emitEditorStatus(data);
                const store = this.explorerStore;
                store.lock(path);

                const content = data.model.getValue();
                const savedVersion = data.model.getAlternativeVersionId();

                try {
                    const response = await this.saveContent(path, content);
                    if (this.isUnmounted) {
                        return;
                    }
                    if (response.error) {
                        alert(response.error);
                    } else {
                        data.lastSaved = savedVersion;
                    }
                } catch (error) {
                    if (!this.isUnmounted) {
                        alert(this.$t('FILE_SAVE_FAILED'));
                        console.error(error);
                    }
                } finally {
                    store.unlock(path);
                    if (!this.isUnmounted) {
                        this.checkDirty(data);
                        this.emitEditorStatus(data);
                    }
                }
            });

            editor.addAction({
                id: 'copy-relative-path',
                label: this.$t('COPY_PATH'),
                contextMenuGroupId: 'navigation',
                run: () => navigator.clipboard.writeText(this.current).then(() => {
                    this.$message({type: 'success', message: this.$t('COPIED')});
                }),
            });

            return monaco;
        },


        removeFile(path) {
            if (eData[path]) {
                eData[path].model.dispose();
            }
            delete eData[path];
        },

        resetEditor() {
            editor && editor.dispose();
            editor = null;
            this.current = '';
        },
    }
}
</script>

<style lang="scss">
.e-content-editor {
    flex: 1;
    min-height: 0;
    border: solid 1px #ddd;
}
</style>
