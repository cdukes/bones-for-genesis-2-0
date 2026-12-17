const webpack = require(`webpack`),
	path = require(`path`),
	{ VueLoaderPlugin } = require(`vue-loader`),
	MiniCssExtractPlugin = require(`mini-css-extract-plugin`),
	RemoveEmptyScriptsPlugin = require(`webpack-remove-empty-scripts`);

module.exports = (_, argv) => {
	const isProduction = argv.mode === `production`;

	const styleLoaders = [
		{
			loader: `css-loader`,
			options: {
				sourceMap: !isProduction,
				url: false,
			},
		},
		{
			loader: `postcss-loader`,
			options: {
				postcssOptions: {
					plugins: {
						autoprefixer: {
							cascade: true,
							flexbox: false,
						},
					},
				},
			},
		},
		{
			loader: `sass-loader`,
			options: {
				api: `modern`,
				sourceMap: !isProduction,
				sassOptions: {
					loadPaths: [`node_modules`],
					style: isProduction ? `compressed` : `expanded`,
				},
			},
		},
	];

	const config = {
		entry: {
			scripts: `./js/scripts.js`,
			admin: [`./js/admin.js`, `./sass/admin.scss`],
			style: `./sass/style.scss`,
		},
		output: {
			path: path.resolve(__dirname, `../build`),
			filename: isProduction ? `js/[name].min.js` : `js/[name].js`,
			chunkFilename: isProduction ? `js/[id].[contenthash].min.js` : `js/[id].js`,
			clean: {
				keep: /svgs\//,
			},
		},
		cache: {
			type: `filesystem`,
			buildDependencies: {
				config: [__filename],
			},
		},
		optimization: {
			minimize: isProduction,
		},
		performance: {
			maxAssetSize: 300000,
			maxEntrypointSize: 300000,
		},
		devtool: isProduction ? false : `eval-cheap-module-source-map`,
		plugins: [
			new webpack.DefinePlugin({
				__VUE_PROD_DEVTOOLS__: JSON.stringify(!isProduction),
				__VUE_PROD_HYDRATION_MISMATCH_DETAILS__: JSON.stringify(!isProduction),
			}),
			new VueLoaderPlugin(),
			new RemoveEmptyScriptsPlugin(),
			new MiniCssExtractPlugin({
				filename: isProduction ? `css/[name].min.css` : `css/[name].css`,
			}),
		],
		module: {
			rules: [
				{
					test: /\.vue$/,
					use: {
						loader: `vue-loader`,
					},
				},
				{
					test: /\.(s?[ac]ss)$/,
					oneOf: [
						{
							test: /\.vue\.(s?[ac]ss)$/,
							use: [`vue-style-loader`, ...styleLoaders],
						},
						{
							use: [MiniCssExtractPlugin.loader, ...styleLoaders],
						},
					],
				},
			],
		},
		watch: !isProduction,
		stats: `errors-warnings`,
	};

	return config;
};
