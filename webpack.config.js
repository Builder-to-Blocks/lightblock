const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const { getWebpackEntryPoints } = require( '@wordpress/scripts/utils/config' );

const defaultEntry = getWebpackEntryPoints( 'script' );

module.exports = {
	...defaultConfig,
	entry: () => ( {
		...defaultEntry(),
		'admin/settings': './src/admin/index.tsx',
	} ),
};
