const fs = require('fs');
const path = require('path');
const { VueLoaderPlugin } = require('vue-loader');
const { DefinePlugin } = require('webpack');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');

const extractCss = {
    loader: MiniCssExtractPlugin.loader,
    options: { esModule: false },
};

const monacoNotices = {
    apply(compiler) {
        const plugin = 'MonacoNotices';
        compiler.hooks.thisCompilation.tap(plugin, compilation => {
            compilation.hooks.processAssets.tap({
                name: plugin,
                stage: compiler.webpack.Compilation.PROCESS_ASSETS_STAGE_ADDITIONAL,
            }, () => {
                const notices = {
                    'monaco/LICENSE': 'monaco-editor/LICENSE',
                    'monaco/ThirdPartyNotices.txt': 'monaco-editor/ThirdPartyNotices.txt',
                    'monaco/DOMPurify-LICENSE': 'dompurify/LICENSE',
                };
                for (const [asset, filename] of Object.entries(notices)) {
                    const source = path.resolve(__dirname, 'node_modules', filename);
                    compilation.fileDependencies.add(source);
                    compilation.emitAsset(asset, new compiler.webpack.sources.RawSource(fs.readFileSync(source)));
                }
            });
        });
    },
};

module.exports = env => {
    const isDev = env && env.dev;

    return {
        watch: isDev ? true : false,

        mode: isDev ? 'development' : 'production',

        entry: './src/index.js',

        output: {
            filename: 'app.js',
            chunkFilename: 'chunks/[name].[contenthash:8].js',
            path: path.resolve(__dirname, '../../media/com_ffexplorer/explorer'),
            uniqueName: 'ffexplorer',
            workerChunkLoading: false,
            clean: true,
        },

        optimization: {
            splitChunks: {
                // A worker's CSP can forbid importing shared chunks after it starts.
                chunks: chunk => !chunk.canBeInitial() && !chunk.name?.endsWith('.worker'),
            },
        },

        module: {
            rules: [
                {
                    // Monaco imports a vendored DOMPurify copy that npm overrides cannot replace.
                    test: /[\\/]monaco-editor[\\/]esm[\\/]vs[\\/]base[\\/]browser[\\/]domSanitize\.js$/,
                    resolve: {
                        alias: { './dompurify/dompurify.js$': 'dompurify' },
                    },
                },
                {
                    test: /\.vue$/,
                    loader: 'vue-loader',
                },
                {
                    test: /\.css$/,
                    use: [extractCss, 'css-loader'],
                },
                {
                    test: /\.scss$/,
                    use: [
                        extractCss,
                        'css-loader',
                        'sass-loader',
                    ]
                },
                {
                    test: /\.(ttf|woff2?)$/i,
                    type: 'asset/resource',
                    generator: {
                        filename: 'fonts/[name][ext]'
                    }
                },
            ]
        },



        plugins: [
            new VueLoaderPlugin(),
            new DefinePlugin({
                __VUE_OPTIONS_API__: true,
                __VUE_PROD_DEVTOOLS__: false,
                __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: false,
            }),
            new MiniCssExtractPlugin({
                filename: 'app.css',
                chunkFilename: 'chunks/[name].[contenthash:8].css',
            }),
            monacoNotices,
        ],
    }
}
