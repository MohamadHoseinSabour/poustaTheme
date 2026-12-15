<?php
/** Read-only validation of optional hero fields using disposable in-memory data. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 2 );
}
$schema = pousta_settings_schema();
$fields = $schema['hero']['fields'];
$input  = array(
	'slides' => array(
		array(
			'enabled'       => true,
			'heading'       => 'عنوان نمونه',
			'accent'        => 'نمونه',
			'eyebrow'       => 'برچسب',
			'photo_label'   => 'تصویر',
			'secondary_cta' => 'بیشتر',
			'secondary_url' => 'javascript:alert(1)',
		),
	),
);
$clean = pousta_sanitize_fields( $fields, $input );
if ( 'نمونه' !== $clean['slides'][0]['accent'] || 'برچسب' !== $clean['slides'][0]['eyebrow'] || 'تصویر' !== $clean['slides'][0]['photo_label'] || '' !== $clean['slides'][0]['secondary_url'] ) {
	throw new RuntimeException( 'Hero field sanitization failed.' );
}
echo "Hero optional fields and unsafe URL sanitization: passed.\n";
