const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const plugins = defaultConfig.plugins.map( ( plugin ) => {
	if ( plugin.constructor.name === 'MiniCssExtractPlugin' ) {
		plugin.options.filename = '[name]/index.css';
	}
	return plugin;
} );

module.exports = {
	...defaultConfig,
	plugins,
	entry: {
		admin: path.resolve( process.cwd(), 'assets/src/admin/index.jsx' ),
		frontend: path.resolve( process.cwd(), 'assets/src/frontend/index.jsx' ),
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( process.cwd(), 'build' ),
		filename: '[name]/index.js',
	},
};
