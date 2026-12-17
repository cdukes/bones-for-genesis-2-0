<?php

if ( !defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Disable view counting.
 *
 * @since 20180730
 */
// add_filter( 'gform_disable_view_counter', '__return_true' );

/**
 * Disable legacy markup.
 *
 * @since 20220627
 */
// add_filter( 'gform_enable_legacy_markup', '__return_false' );

/**
 * Remove all 'tabindex' attributes from Gravity Forms.
 *
 * @since 20180726
 */
// add_filter( 'gform_tabindex', '__return_false' );

/**
 * Disable Gravity Forms CSS.
 *
 * @since 20240201
 */
// add_filter( 'gform_disable_css', '__return_true' );

// add_filter( 'gform_field_content', 'bfg_gform_filter_textarea_rows', 10, 5 );
/**
 * Change the 'rows' attribute for Gravity Forms <textarea>s.
 *
 * @since 20180726
 */
function bfg_gform_filter_textarea_rows($content, $field, $value, $lead_id, $form_id) {

	if ( is_admin() ) {
		return $content;
	}

	return str_replace( "rows='10'", "rows='8'", $content );
}

// add_filter( 'gform_field_content', 'bfg_gform_filter_select_field_html', 10, 2 );
/**
 * Wrap Gravity Forms <select>s with a <div> and SVG icon.
 *
 * @since 20180726
 */
function bfg_gform_filter_select_field_html($html, $field) {

	if ( is_admin() ) {
		return $html;
	}

	$html = str_replace( '<select', '<div class="styled-select"><select', $html );

	return str_replace( '</select>', '</select>' . bfg_get_icon( 'angle-down' ) . '</div>', $html );
}

// add_filter( 'gform_submit_button', 'bfg_gform_filter_submit_button_tag', 10, 2 );
/**
 * Switch the Gravity Forms <input type="submit"> button to a <button type="submit">, for easier styling.
 *
 * @since 20180726
 */
function bfg_gform_filter_submit_button_tag($button_input, $form) {

	if ( is_admin() ) {
		return $button_input;
	}

	preg_match( '/(<button[^>]*>)(.*?)(<\/button>)/is', $button_input, $matches );

	if ( $matches ) {
		$button_input = str_replace( $matches[0], $matches[1] . '<span>' . $matches[2] . '</span>' . $matches[3], $button_input );
	}

	return str_replace( 'gform_button', 'gform_button btn', $button_input );

	// Also remove inline JS
	// $button_input = preg_replace( '/onclick=\'(.+?)\'/', '', $button_input );
	// $button_input = preg_replace( '/onkeypress=\'(.+?)\'/', '', $button_input );
}

// add_filter( 'gform_form_validation_errors_markup', 'bfg_gform_form_validation_errors_markup', 10, 2 );
/**
 * Replace validation errors <h2> with <p>.
 *
 * @since 20210728
 */
function bfg_gform_form_validation_errors_markup($html, $form) {

	return str_replace( 'h2', 'p', $html );
}

/**
 * Remove Gravity Forms inline <script> tags. To remove all GF JS, remove the submit JS in 'bfg_gform_filter_submit_button_tag' and consider deregistering jQuery.
 *
 * @since 20180726
 */
// add_filter( 'gform_init_scripts_footer', '__return_true' );
// add_filter( 'gform_footer_init_scripts_filter', '__return_false' );

// add_action( 'gform_after_save_form', 'bfg_gform_after_save_form', 10, 3 );
/**
 * Apply data management defaults when a form is first created.
 *
 * @since 20260909
 */
function bfg_gform_after_save_form($form_meta, $is_new, $deleted_fields) {

	if ( !$is_new ) {
		return;
	}

	$form_meta['personalData']['retention'] = array(
		'policy'              => 'delete',
		'retain_entries_days' => '90',
	);

	GFAPI::update_form( $form_meta );
}

// add_filter( 'gform_entry_is_spam', 'bfg_gform_entry_is_spam', 10, 3 );
/**
 * Flag submissions as spam when they contain Cyrillic characters or marketing/SEO keywords in a textarea.
 *
 * @since 20240313
 */
function bfg_gform_entry_is_spam($is_spam, $form, $entry) {

	foreach ( $entry as $value ) {
		foreach ( (array) $value as $field_value ) {
			if ( !is_string( $field_value ) || $field_value === '' ) {
				continue;
			}

			if ( preg_match( '/[\p{Cyrillic}]/u', $field_value ) ) {
				return true;
			}
		}
	}

	$spam_keywords = array(
		'seo',
		'backlink',
		'guest post',
		'link building',
		'link insertion',
		'domain authority',
		'search engine',
		'first page of google',
		'rank higher',
		'digital marketing',
		'social media marketing',
		'content writing',
		'copywriting',
		'web design',
		'web development',
		'website redesign',
		'app development',
		'lead generation',
		'email marketing',
		'bulk email',
		'cold email',
		'conversion rate',
		'sales funnel',
		'advertise on your',
		'sponsor',
		'guest article',
		'brand collaboration',
		'influencer',
	);

	$spam_pattern = '/\b(?:' . implode( '|', array_map( 'preg_quote', $spam_keywords ) ) . ')/i';

	foreach ( (array) rgar( $form, 'fields' ) as $field ) {
		if ( $field->type !== 'textarea' ) {
			continue;
		}

		$message = rgar( $entry, (string) $field->id );

		if ( !is_string( $message ) || $message === '' ) {
			continue;
		}

		if ( preg_match( $spam_pattern, $message ) ) {
			return true;
		}
	}

	return $is_spam;
}
