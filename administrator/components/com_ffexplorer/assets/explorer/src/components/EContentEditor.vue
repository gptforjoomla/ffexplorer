<template>
    <div class="e-content-editor" :style="{height: editorHeight}"></div>
</template>

<script>
import {EventBus} from '../event-bus';
import debounce from 'lodash/debounce';

let editor = null;
let editorModule;
let eData = {};
let modelNumber = 0;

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
    data() {
        return {
            editorHeight: '0px',
            current: '',
            initedSnippet: false,
        }
    },

    mounted() {
        eData = {};
        editor = null;

        EventBus.$on('fileNameChanged', (newFile, oldFile) => {
            if (eData[oldFile.path]) {
                const data = eData[oldFile.path];

                data.path = newFile.path;
                eData[newFile.path] = data;

                delete eData[oldFile.path];

                if (this.current === oldFile.path) {
                    this.current = newFile.path;
                }
            }
        });

        EventBus.$on('fileDeleted', deletedFile => {
            const data = eData[deletedFile.path];

            if (!data) {
                return;
            }

            data.readOnly = true;

            if (this.current === deletedFile.path) {
                editor.updateOptions({readOnly: true});
            }
        });

        EventBus.$on('folderNameChanged', (newFolder, oldFolder) => {
            for (const key in eData) {
                const idx = key.indexOf(oldFolder.path);

                if (idx !== 0) {
                    return;
                }

                const tail = key.slice(oldFolder.path.length - key.length);
                const newKey = newFolder.path + tail;

                eData[newKey] = eData[key];
                delete eData[key];

                if (this.current === key) {
                    this.current = newKey;
                }
            }
        });

        EventBus.$on('folderDeleted', deletedFolder => {
            for (const key in eData) {
                const idx = key.indexOf(deletedFolder.path);

                if (idx !== 0) {
                    return;
                }

                eData[key].readOnly = true;

                if (this.current === key) {
                    editor.updateOptions({readOnly: true});
                }
            }
        });

        jQuery(window).on('resize.ffexplorer', () => {
            this.computeEditorHeight();
            this.resizeEditorLayout();
        });

        setTimeout(() => {
            this.computeEditorHeight();
        });
    },

    methods: {
        async initEditor(file, force) {
            const path = file.path;
            let monaco;

            try {
                monaco = await this.createEditor();
            } catch (error) {
                console.error('Could not load the code editor.', error);
                alert('Could not load the code editor.');
                this.emitEditorStatus({status: 'normal', path});
                this.$emit('removeFile', path);
                return;
            }

            if (this.current === path && !force) {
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
            this.$store.commit('lock', path);
            this.updateEditor(data);

            try {
                const {content} = await this.getFileContent(path);
                data.model.setValue(content);
                data.lastSaved = data.model.getAlternativeVersionId();
                data.status = 'normal';
                data.readOnly = !FF_EXPLORER_DATA.permissions.filesWrite;
                this.emitEditorStatus(data);

                if (this.current === data.path) {
                    editor.updateOptions({readOnly: data.readOnly});
                }
            } catch {
                alert('Could not open this file.');
                data.readOnly = wasReadOnly;
                this.checkDirty(data);
                this.emitEditorStatus(data);

                if (!existing) {
                    this.$emit('removeFile', data.path);
                } else if (this.current === data.path) {
                    editor.updateOptions({readOnly: data.readOnly});
                }
            } finally {
                this.$store.commit('unlock', path);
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
            this.$emit('statusChange', {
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
                                    documentation: "Print Result",
                                    insertText: "echo '<pre>' . print_r(${1:true}, 1) . '</pre>';",
                                    insertTextRules: monaco.languages.CompletionItemInsertTextRule.InsertAsSnippet,
                                    range: range
                                },
                                {
                                    label: 'd',
                                    kind: monaco.languages.CompletionItemKind.Function,
                                    documentation: "Print Result and Die",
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
            if (editor) {
                return monaco;
            }

            if (!this.initedSnippet) {
                this.addSnippet(monaco);
                this.initedSnippet = true;
            }

            editor = monaco.editor.create(this.$el, {model: null});
            editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyS, async () => {
                const path = this.current;
                const data = eData[path];

                if (!data || data.status === 'saving' || data.readOnly) {
                    return;
                }

                data.status = 'saving';
                this.emitEditorStatus(data);
                this.$store.commit('lock', path);

                const content = data.model.getValue();
                const savedVersion = data.model.getAlternativeVersionId();

                try {
                    const response = await this.saveContent(path, content);
                    if (response.error) {
                        alert(response.error);
                    } else {
                        data.lastSaved = savedVersion;
                    }
                } catch (error) {
                    alert('Could not save this file.');
                    console.error(error);
                } finally {
                    this.$store.commit('unlock', path);
                    this.checkDirty(data);
                    this.emitEditorStatus(data);
                }
            });

            editor.addAction({
                id: 'copy-relative-path',
                label: 'Copy Relative Path',
                contextMenuGroupId: 'navigation',
                run: () => navigator.clipboard.writeText(this.current).then(() => {
                    this.$message({type: 'success', message: 'Copied'});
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

        resizeEditorLayout: debounce(function() {
            editor && editor.layout();
        }, 100),

        computeEditorHeight: debounce(function() {
            const $ = jQuery;
            const wHeight = $(window).height();

            if ($('.e-folders').length) {
                this.editorHeight = (wHeight - $('.e-folders').offset().top - 35) + 'px';
            }
        }, 100),
    }
}
</script>

<style lang="scss">
.e-content-editor {
    border: solid 1px #ddd;
}
</style>
