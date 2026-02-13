const path = require("path");
const MiniCssExtractPlugin = require("mini-css-extract-plugin");
const TerserPlugin = require("terser-webpack-plugin");
const CopyWebpackPlugin = require("copy-webpack-plugin");

module.exports = (env, argv) => {
  const isProduction = argv.mode === "production";

  return {
    entry: {
      app: "./assets/js/app.js",
      admin: "./assets/js/admin.js",
      pwa: "./assets/js/pwa.js",
      charts: "./assets/js/charts.js",
      validation: "./assets/js/validation.js",
    },
    output: {
      filename: "[name].js",
      path: path.resolve(__dirname, "dist/js"),
      clean: true,
    },
    module: {
      rules: [
        {
          test: /\.js$/,
          exclude: /node_modules/,
          use: {
            loader: "babel-loader",
            options: {
              presets: ["@babel/preset-env"],
            },
          },
        },
        {
          test: /\.css$/,
          use: [
            isProduction ? MiniCssExtractPlugin.loader : "style-loader",
            "css-loader",
          ],
        },
        {
          test: /\.(png|svg|jpg|jpeg|gif)$/i,
          type: "asset/resource",
          generator: {
            filename: "../images/[name][ext]",
          },
        },
        {
          test: /\.(woff|woff2|eot|ttf|otf)$/i,
          type: "asset/resource",
          generator: {
            filename: "../fonts/[name][ext]",
          },
        },
      ],
    },
    plugins: [
      new MiniCssExtractPlugin({
        filename: "../css/[name].css",
      }),
      new CopyWebpackPlugin({
        patterns: [
          { from: "assets/images", to: "../images" },
          { from: "assets/webfonts", to: "../fonts" },
          { from: "manifest.json", to: "../../manifest.json" },
          { from: "sw.js", to: "../../sw.js" },
        ],
      }),
    ],
    optimization: {
      minimize: isProduction,
      minimizer: [new TerserPlugin()],
      splitChunks: {
        cacheGroups: {
          vendor: {
            test: /[\\/]node_modules[\\/]/,
            name: "vendor",
            chunks: "all",
          },
        },
      },
    },
    devtool: isProduction ? false : "source-map",
  };
};
