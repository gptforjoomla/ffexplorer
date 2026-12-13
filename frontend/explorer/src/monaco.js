import * as monaco from 'monaco-editor/editor';
import 'monaco-editor/features/register.all';
import 'monaco-editor/languages/definitions/register.all';
import 'monaco-editor/languages/features/register.all';

globalThis.MonacoEnvironment = {
    ...globalThis.MonacoEnvironment,
    getWorker(_moduleId, label) {
        switch (label) {
            case 'json':
                return new Worker(new URL('monaco-editor/languages/features/json/json.worker.js', import.meta.url), {
                    name: 'monaco-json.worker',
                });
            case 'css':
            case 'scss':
            case 'less':
                return new Worker(new URL('monaco-editor/languages/features/css/css.worker.js', import.meta.url), {
                    name: 'monaco-css.worker',
                });
            case 'html':
                return new Worker(new URL('monaco-editor/languages/features/html/html.worker.js', import.meta.url), {
                    name: 'monaco-html.worker',
                });
            case 'javascript':
            case 'typescript':
                return new Worker(new URL('monaco-editor/languages/features/typescript/ts.worker.js', import.meta.url), {
                    name: 'monaco-typescript.worker',
                });
            default:
                return new Worker(new URL('monaco-editor/editor/editor.worker.js', import.meta.url), {
                    name: 'monaco-editor.worker',
                });
        }
    },
};

export default monaco;
