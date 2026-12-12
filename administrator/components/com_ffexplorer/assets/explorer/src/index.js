import { createApp, h } from 'vue';
import { createPinia } from 'pinia';
import {
    ElButton,
    ElConfigProvider,
    ElDialog,
    ElInput,
    ElLoading,
    ElMessage,
    ElMessageBox,
    ElPagination,
    ElSelect,
    ElUpload,
} from 'element-plus';
import fa from 'element-plus/es/locale/lang/fa';
import 'element-plus/es/components/button/style/css';
import 'element-plus/es/components/dialog/style/css';
import 'element-plus/es/components/input/style/css';
import 'element-plus/es/components/loading/style/css';
import 'element-plus/es/components/message/style/css';
import 'element-plus/es/components/message-box/style/css';
import 'element-plus/es/components/pagination/style/css';
import 'element-plus/es/components/select/style/css';
import 'element-plus/es/components/upload/style/css';
import App from './App.vue';
import { translate } from './utils';

document.addEventListener('DOMContentLoaded', () => {
    __webpack_public_path__ = FF_EXPLORER_DATA.path.root + 'administrator/components/com_ffexplorer/assets/explorer/dist/';

    const overlays = document.createElement('div');
    overlays.dir = 'ltr';
    document.body.append(overlays);
    const locale = FF_EXPLORER_DATA.locale === 'fa-IR' ? fa : undefined;
    const app = createApp({
        render: () => h(ElConfigProvider, { locale }, () => h(App)),
    });
    app.use(createPinia());

    for (const plugin of [
        ElButton, ElDialog, ElInput, ElLoading, ElMessage, ElMessageBox,
        ElPagination, ElSelect, ElUpload,
    ]) {
        app.use(plugin);
    }

    const globals = app.config.globalProperties;
    globals.$t = translate;
    globals.$overlayTarget = overlays;
    globals.$message = options => ElMessage({ ...options, appendTo: overlays });
    for (const action of ['prompt', 'confirm']) {
        globals['$' + action] = (message, title, options) => ElMessageBox[action](message, title, {
            confirmButtonText: translate('OK'),
            cancelButtonText: translate('CANCEL'),
            ...options,
            appendTo: overlays,
        });
    }

    globals.$ajax = (options, method = 'post') => {
        const { path, params } = FF_EXPLORER_DATA;

        return new Promise((resolve, reject) => {
            jQuery.ajax({
                method,
                url: path.ajax,
                dataType: 'json',
                data: { ...params, ...options },
            })
            .done(resolve)
            .fail(error => {
                if (error.responseJSON && error.responseJSON.error) {
                    resolve(error.responseJSON);
                } else {
                    reject(error);
                }
            });
        });
    };

    app.mount('#explorer-app');
});
