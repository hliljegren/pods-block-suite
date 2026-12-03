<?php
/**
 * Renders the PODS Item Container block on the frontend.
 *
 * @var array    $attributes Saved block attributes.
 * @var string   $content    Fallback inner content.
 * @var WP_Block $block      Full block instance.
 */

if ( ! function_exists( 'pods' ) ) {
	return;
}

$raw_manual_id      = isset( $attributes['customPostId'] ) && $attributes['customPostId'] > 0
	? $attributes['customPostId']
	: ( $attributes['postId'] ?? 0 );
$manual_post_id     = absint( $raw_manual_id );
$resolved_post_type = isset( $attributes['resolvedPostType'] ) ? sanitize_key( $attributes['resolvedPostType'] ) : '';
$link_to_post       = ! empty( $attributes['linkToPost'] );
$allow_url_override = ! empty( $attributes['allowUrlOverride'] );
$raw_param_name     = ! empty( $attributes['urlParamName'] ) ? $attributes['urlParamName'] : 'pbs_item';
$url_param_name     = preg_replace( '/[^a-zA-Z0-9_-]/', '', $raw_param_name );

// 1. Check URL override if enabled
$url_override_id = 0;
if ( $allow_url_override && '' !== $url_param_name && isset( $_GET[ $url_param_name ] ) ) {
	$raw_param_val = sanitize_text_field( wp_unslash( $_GET[ $url_param_name ] ) );
	$raw_param_val = trim( $raw_param_val );

	if ( '' !== $raw_param_val ) {
		if ( ctype_digit( $raw_param_val ) ) {
			$candidate_id   = absint( $raw_param_val );
			$candidate_post = $candidate_id > 0 ? get_post( $candidate_id ) : null;
			if (
				$candidate_post &&
				( '' === $resolved_post_type || $candidate_post->post_type === $resolved_post_type )
			) {
				$url_override_id = $candidate_post->ID;
			}
		} elseif ( '' !== $resolved_post_type && post_type_exists( $resolved_post_type ) ) {
			$slug = sanitize_title( $raw_param_val );
			if ( '' !== $slug ) {
				$matching_posts = get_posts(
					array(
						'name'           => $slug,
						'post_type'      => $resolved_post_type,
						'post_status'    => array( 'publish', 'private' ),
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);
				if ( ! empty( $matching_posts ) ) {
					$url_override_id = absint( $matching_posts[0] );
				}
			}
		}
	}
}

// 2. Resolve target post ID (URL override -> manual selection -> current page/loop context)
if ( $url_override_id > 0 ) {
	$target_id = $url_override_id;
} elseif ( $manual_post_id > 0 ) {
	$target_id = $manual_post_id;
} else {
	$target_id = $block->context['postId'] ?? get_the_ID();
}

if ( ! $target_id ) {
	return;
}

$target_post = get_post( $target_id );
if ( ! $target_post || ! pods_block_suite_can_render_post( $target_post ) ) {
	return;
}

$target_type = $target_post->post_type;

// Render all inner blocks within the resolved post context using our shared helper
$inner_html = pods_block_suite_render_contextual_inner_blocks( $block, $target_id, $target_type );

if ( empty( $inner_html ) ) {
	return;
}

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'pods-item-container',
	)
);

if ( $link_to_post ) {
	$permalink = get_permalink( $target_id );
	if ( $permalink ) {
		printf(
			'<div %1$s><a href="%2$s" class="pods-item-container-link">%3$s</a></div>',
			$wrapper_attributes,
			esc_url( $permalink ),
			$inner_html
		);
		return;
	}
}

printf(
	'<div %1$s>%2$s</div>',
	$wrapper_attributes,
	$inner_html
);