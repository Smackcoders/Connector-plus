module.exports = {
  webpack: {
    configure: (webpackConfig, { env, paths }) => {
      const webpack = require('webpack');

      // Force a single chunk
      webpackConfig.plugins.push(
        new webpack.optimize.LimitChunkCountPlugin({
          maxChunks: 1,
        })
      );

      // Disable code splitting to get a single JS file
      webpackConfig.optimization.runtimeChunk = false;
      webpackConfig.optimization.splitChunks = {
        cacheGroups: {
          default: false,
        },
      };

      // Set fixed filenames for JS
      webpackConfig.output.filename = 'static/js/smack-ccp.js';
      webpackConfig.output.chunkFilename = 'static/js/[name].chunk.js';

      // Set fixed filenames for CSS
      const miniCssExtractPlugin = webpackConfig.plugins.find(
        (plugin) => plugin.constructor.name === 'MiniCssExtractPlugin'
      );
      if (miniCssExtractPlugin) {
        miniCssExtractPlugin.options.filename = 'static/css/smack-ccp.css';
        miniCssExtractPlugin.options.chunkFilename = 'static/css/[name].chunk.css';
      }

      return webpackConfig;
    },
  },
};
