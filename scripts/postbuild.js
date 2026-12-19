const fs = require( 'fs' );
const path = require( 'path' );

for ( const name of [ 'admin', 'frontend' ] ) {
	const source = path.resolve( __dirname, `../build/${ name }-rtl.css` );
	const target = path.resolve( __dirname, `../build/${ name }/index-rtl.css` );
	if ( fs.existsSync( source ) ) {
		fs.renameSync( source, target );
	}
}
