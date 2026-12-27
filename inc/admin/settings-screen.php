<?php
/** Native admin controls for Pousta settings.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load media and native WC search only on the Pousta screen.
 *
 * @param string $hook Admin screen hook.
 */
function pousta_settings_assets( $hook ) {
	if ( 'toplevel_page_pousta-settings' !== $hook ) {
		return; }
	wp_enqueue_media();
	if ( function_exists( 'WC' ) ) {
		wp_enqueue_script( 'wc-enhanced-select' ); }
	wp_enqueue_script( 'pousta-admin', get_template_directory_uri() . '/assets/js/admin.js', array( 'jquery' ), wp_get_theme()->get( 'Version' ), true );
}
add_action( 'admin_enqueue_scripts', 'pousta_settings_assets' );

/** Render settings tabs and the active group's Settings API form. */
function pousta_settings_screen() {
	$schema = pousta_settings_schema();
	$group  = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'identity'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation.
	$is_sms = ( 'sms' === $group );
	if ( ! $is_sms && ! isset( $schema[ $group ] ) ) {
		$group = 'identity'; }
	settings_errors();
	echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'بخش‌های تنظیمات', 'pousta' ) . '">';
	foreach ( $schema as $key => $definition ) {
		$link = add_query_arg(
			array(
				'page' => 'pousta-settings',
				'tab'  => $key,
			),
			admin_url( 'admin.php' )
		);
		printf( '<a class="nav-tab %1$s" href="%2$s">%3$s</a>', ! $is_sms && $key === $group ? 'nav-tab-active' : '', esc_url( $link ), esc_html( $definition['label'] ) );
	}
	$sms_link = add_query_arg(
		array(
			'page' => 'pousta-settings',
			'tab'  => 'sms',
		),
		admin_url( 'admin.php' )
	);
	printf( '<a class="nav-tab %1$s" href="%2$s">%3$s</a>', $is_sms ? 'nav-tab-active' : '', esc_url( $sms_link ), esc_html__( 'پیامک (ملی‌پیامک)', 'pousta' ) );
	echo '</nav>';
	if ( $is_sms ) {
		if ( function_exists( 'pousta_sms_render_screen' ) ) {
			pousta_sms_render_screen();
		}
		return;
	}
	if ( 'identity' === $group ) {
		printf( '<p><a href="%s">%s</a> | <a href="%s">%s</a></p>', esc_url( admin_url( 'customize.php?autofocus[control]=custom_logo' ) ), esc_html__( 'تنظیم نشان اصلی وردپرس', 'pousta' ), esc_url( admin_url( 'options-general.php' ) ), esc_html__( 'تنظیم نماد سایت وردپرس', 'pousta' ) );
	}
	if ( 'sections' === $group ) {
		echo '<p>' . esc_html__( 'تنها بخش‌های اختیاری را انتخاب کنید؛ محتوای خالی نمایش داده نمی‌شود.', 'pousta' ) . '</p>'; }
	if ( 'chat' === $group ) {
		echo '<p>' . esc_html__( 'اتصال گفتگو در فاز بعدی و پس از تأیید افزونه انجام می‌شود.', 'pousta' ) . '</p>'; }
	printf( '<h2>%s</h2><form method="post" action="%s">', esc_html( $schema[ $group ]['label'] ), esc_url( admin_url( 'options.php' ) ) );
	settings_fields( 'pousta_' . $group );
	printf( '<input type="hidden" name="%s[_present]" value="1">', esc_attr( 'pousta_' . $group ) );
	pousta_render_fields( $schema[ $group ]['fields'], pousta_get_settings( $group ), 'pousta_' . $group );
	submit_button( 'ذخیره تغییرات' );
	echo '</form><hr>';
}

/**
 * Render a fixed collection of schema fields.
 *
 * @param array  $fields Schema fields.
 * @param array  $values Saved values.
 * @param string $prefix Input name prefix.
 */
function pousta_render_fields( $fields, $values, $prefix ) {
	foreach ( $fields as $key => $field ) {
		$value = isset( $values[ $key ] ) ? $values[ $key ] : null;
		$name  = $prefix . '[' . $key . ']';
		$type  = $field['type'];
		echo '<div class="pousta-field" style="margin:1em 0">';
		if ( 'repeater' === $type ) {
			printf( '<fieldset class="pousta-repeater" data-max="%d"><legend><strong>%s</strong> (%d)</legend><div class="pousta-rows">', (int) $field['max'], esc_html( $field['label'] ), (int) $field['max'] );
			if ( is_array( $value ) ) {
				foreach ( $value as $index => $row ) {
					if ( is_array( $row ) ) {
						pousta_render_row( $field['fields'], $row, $name . '[' . (int) $index . ']' ); }
				}
			}
			echo '</div><template>';
			pousta_render_row( $field['fields'], array(), $name . '[__index__]' );
			echo '</template><button type="button" class="button pousta-add">' . esc_html__( 'افزودن', 'pousta' ) . '</button></fieldset>';
		} elseif ( 'video_verified' === $key && 'pousta_media' === $prefix ) {
			printf( '<label><input type="checkbox" name="%s" value="1"> %s</label>', esc_attr( $name ), esc_html( $field['label'] ) );
		} elseif ( 'bool' === $type && 'pousta_chat' === $prefix ) {
			printf( '<label><input type="checkbox" disabled> %s</label>', esc_html( $field['label'] ) );
		} elseif ( 'bool' === $type ) {
			printf( '<label><input type="checkbox" name="%s" value="1" %s> %s</label>', esc_attr( $name ), checked( ! empty( $value ), true, false ), esc_html( $field['label'] ) );
		} else {
			printf( '<label><strong>%s</strong><br>', esc_html( $field['label'] ) );
			pousta_render_control( $field, $name, $value );
			echo '</label>';
		}
		echo '</div>';
	}
}

/**
 * Render one bounded repeater row with order controls.
 *
 * @param array  $fields Schema fields.
 * @param array  $row Row values.
 * @param string $name Input name prefix.
 */
function pousta_render_row( $fields, $row, $name ) {
	echo '<div class="pousta-row" style="border:1px solid #c3c4c7;padding:1em;margin:1em 0">';
	pousta_render_fields( $fields, $row, $name );
	echo '<button class="button pousta-up" type="button">' . esc_html__( 'بالاتر', 'pousta' ) . '</button> <button class="button pousta-down" type="button">' . esc_html__( 'پایین‌تر', 'pousta' ) . '</button> <button class="button pousta-remove" type="button">' . esc_html__( 'حذف', 'pousta' ) . '</button></div>';
}

/**
 * Render a control with contextual escaping.
 *
 * @param array  $field Field schema.
 * @param string $name Input name.
 * @param mixed  $value Saved value.
 */
function pousta_render_control( $field, $name, $value ) {
	$type = $field['type'];
	if ( 'textarea' === $type ) {
		printf( '<textarea class="large-text" rows="3" maxlength="%d" name="%s">%s</textarea>', (int) $field['max'], esc_attr( $name ), esc_textarea( is_string( $value ) ? $value : '' ) );
	} elseif ( in_array( $type, array( 'image', 'video', 'caption' ), true ) ) {
		printf( '<span class="pousta-media"><input type="number" min="0" readonly name="%s" value="%d"> <button type="button" class="button pousta-pick" data-kind="%s">%s</button> <button type="button" class="button pousta-clear">%s</button> <span class="pousta-media-name">%s</span></span>', esc_attr( $name ), (int) $value, esc_attr( 'caption' === $type ? 'text/vtt' : $type ), esc_html__( 'انتخاب رسانه', 'pousta' ), esc_html__( 'پاک کردن', 'pousta' ), esc_html( $value ? get_the_title( (int) $value ) : '' ) );
	} elseif ( 'products' === $type ) {
		printf( '<select class="wc-product-search" multiple="multiple" style="width:100%%" name="%s[]" data-placeholder="%s" data-action="woocommerce_json_search_products" data-limit="24">', esc_attr( $name ), esc_attr__( 'جستجوی محصولات موجود', 'pousta' ) );
		if ( is_array( $value ) && function_exists( 'wc_get_product' ) ) {
			foreach ( $value as $id ) {
				$product = wc_get_product( $id );
				if ( $product ) {
					printf( '<option selected value="%d">%s</option>', (int) $id, esc_html( $product->get_name() ) ); }
			}
		}
		echo '</select>';
	} elseif ( 'brand' === $type ) {
		printf( '<select name="%s"><option value="0">%s</option>', esc_attr( $name ), esc_html__( 'بدون برند منتخب', 'pousta' ) );
		$terms = taxonomy_exists( 'product_brand' ) ? get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => false,
				'number'     => 200,
			)
		) : array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				printf( '<option value="%d" %s>%s</option>', (int) $term->term_id, selected( (int) $value, (int) $term->term_id, false ), esc_html( $term->name ) ); }
		}
		echo '</select>';
	} elseif ( 'integration' === $type ) {
		printf( '<input type="text" name="%s" value="" readonly> <span>%s</span>', esc_attr( $name ), esc_html__( 'هنوز اتصالی تأیید نشده است.', 'pousta' ) );
	} else {
		printf( '<input class="regular-text" type="%s" name="%s" value="%s" %s>', 'url' === $type ? 'url' : 'text', esc_attr( $name ), esc_attr( is_string( $value ) ? $value : '' ), isset( $field['max'] ) ? 'maxlength="' . (int) $field['max'] . '"' : '' );
	}
}
