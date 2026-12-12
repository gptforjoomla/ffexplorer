const fs = require('fs');
const path = require('path');
const VueLoaderPlugin = require('vue-loader/lib/plugin');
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
                for (const filename of ['LICENSE', 'ThirdPartyNotices.txt']) {
                    const source = path.resolve(__dirname, 'node_modules', 'monaco-editor', filename);
                    compilation.fileDependencies.add(source);
                    compilation.emitAsset('monaco/' + filename, new compiler.webpack.sources.RawSource(fs.readFileSync(source)));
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
            path: path.resolve(__dirname, 'dist'),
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
                {
                    test: /\.m?js$/,
                    exclude: /[\\/]node_modules[\\/]monaco-editor[\\/]/,
                    loader: 'babel-loader',
                    options: {
                        plugins: [
                            [
                                'component',
                                {
                                    libraryName: 'element-ui',
                                    styleLibraryName: 'theme-chalk',
                                },
                            ],
                        ],
                    },
                },
            ]
        },



        plugins: [
            new VueLoaderPlugin(),
            new MiniCssExtractPlugin({
                filename: 'app.css',
                chunkFilename: 'chunks/[name].[contenthash:8].css',
            }),
            monacoNotices,
        ],
    }
}
