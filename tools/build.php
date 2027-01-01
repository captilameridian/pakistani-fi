<?php
/** Builds the two zips and update.json into dist/. Prints the release's tag. Usage: php tools/build.php */
$root = dirname( __DIR__ );
$repo = 'https://github.com/captilameridian/pakistani-fi/releases/download/';
$stop = static function ( string $why ) {
	fwrite( STDERR, "$why\n" );
	exit( 1 );
};
$head = static fn( string $file, string $name ) => preg_match( '/^[ *]*' . $name . ':\s*(\S+)/m', file_get_contents( "$root/$file" ), $m ) ? $m[1] : $stop( "No $name in $file" );

$parts = array(
	'plugin' => array( 'pakistani-fi-portal', 'pakistani-fi-portal/pakistani-fi-portal.php' ),
	'theme'  => array( 'pakistani-fi', 'pakistani-fi/style.css' ),
);
$plugin = $head( $parts['plugin'][1], 'Version' );
$theme  = $head( $parts['theme'][1], 'Version' );
if ( ! str_contains( file_get_contents( "$root/{$parts['plugin'][1]}" ), "PF_VERSION = '$plugin'" ) ) {
	$stop( 'PF_VERSION and the plugin header differ.' );
}
$tag = "plugin-$plugin-theme-$theme";

// The newest section of the change list, as HTML.
preg_match( '/^## (.+?)\n(.*?)(?=^## |\z)/ms', file_get_contents( "$root/CHANGELOG.md" ), $m ) || $stop( 'CHANGELOG.md has no section.' );
preg_match_all( '/^- (.+)$/m', $m[2], $items );
$notes = '<h4>' . htmlspecialchars( $m[1] ) . '</h4><ul><li>' . implode( '</li><li>', array_map( 'htmlspecialchars', $items[1] ) ) . '</li></ul>';

is_dir( "$root/dist" ) || mkdir( "$root/dist" );
$out = array( 'notes' => $notes );
foreach ( $parts as $which => list( $dir, $main ) ) {
	$zip = new ZipArchive();
	$zip->open( "$root/dist/$dir.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE );
	$files = iterator_to_array( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) );
	ksort( $files );
	foreach ( $files as $path => $f ) {
		if ( 'invite.php' === $f->getFilename() || preg_match( '~chat\.whatsapp\.com/(?:invite/)?[A-Za-z0-9]{10,}~', file_get_contents( $path ) ) ) {
			$stop( "WhatsApp invite link in $path" );
		}
		$zip->addFile( $path, substr( $path, strlen( $root ) + 1 ) );
	}
	$zip->close();
	$out[ $which ] = array( 'version' => $head( $main, 'Version' ), 'package' => "$repo$tag/$dir.zip", 'requires' => $head( $main, 'Requires at least' ), 'requires_php' => $head( $main, 'Requires PHP' ) );
}
file_put_contents( "$root/dist/update.json", json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
echo "$tag\n";
