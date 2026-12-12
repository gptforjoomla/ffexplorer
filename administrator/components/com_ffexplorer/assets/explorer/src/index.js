import { createApp } from 'vue';
import { createPinia } from 'pinia';
import {
    ElButton,
    ElDialog,
    ElInput,
    ElLoading,
    ElMessage,
    ElMessageBox,
    ElPagination,
    ElSelect,
    ElUpload,
} from 'element-plus';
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

document.addEventListener('DOMContentLoaded', () => {
    __webpack_public_path__ = FF_EXPLORER_DATA.path.root + 'administrator/components/com_ffexplorer/assets/explorer/dist/';

    const app = createApp(App);
    app.use(createPinia());

    for (const plugin of [
        ElButton, ElDialog, ElInput, ElLoading, ElMessage, ElMessageBox,
        ElPagination, ElSelect, ElUpload,
    ]) {
        app.use(plugin);
    }

    app.config.globalProperties.$ajax = (options, method = 'post') => {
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
