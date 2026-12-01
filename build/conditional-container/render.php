<?php
/**
 * Renders the PODS Conditional Container block on the frontend.
 *
 * @var array    $attributes Saved block attributes.
 * @var string   $content    Fallback inner content.
 * @var WP_Block $block      Full block instance.
 */

if ( ! function_exists( 'pods' ) ) {
	return;
}

$field_path = pods_block_suite_normalize_field_path( $attributes, 'fieldName' );
if ( empty( $field_path ) ) {
	return;
}

$exclude_current = ! empty( $attributes['excludeCurrent'] );
$allowed_ops     = array(
	'not_empty',
	'empty',
	'equals',
	'not_equals',
	'greater_than',
	'greater_or_equal',
	'less_than',
	'less_or_equal',
	'contains',
);
$raw_operator  = isset( $attributes['operator'] ) ? sanitize_key( $attributes['operator'] ) : 'not_empty';
$operator      = in_array( $raw_operator, $allowed_ops, true ) ? $raw_operator : 'not_empty';
$compare_value = isset( $attributes['compareValue'] ) ? (string) $attributes['compareValue'] : '';

$post_id   = $block->context['postId'] ?? get_the_ID();
$post_type = $block->context['postType'] ?? ( $post_id ? get_post_type( $post_id ) : '' );

if ( ! $post_id || ! $post_type ) {
	return;
}

$root_post = get_post( $post_id );
if ( post_type_exists( $post_type ) ) {
	if ( ! $root_post || $root_post->post_type !== $post_type || ! pods_block_suite_can_render_post( $root_post ) ) {
		return;
	}
} elseif ( $root_post && ! pods_block_suite_can_render_post( $root_post ) ) {
	return;
}

// Check if the final step in $field_path is itself a relationship field
$leaf_field     = end( $field_path );
$relation_steps = array_slice( $field_path, 0, -1 );

$check_ids = array( absint( $post_id ) );
$check_pod = $post_type;

if ( ! empty( $relation_steps ) ) {
	$resolved  = pods_block_suite_resolve_relation_path( $post_type, $post_id, $relation_steps, false );
	$check_ids = $resolved['ids'];
	$check_pod = $resolved['pod'];
}

// Inspect the leaf field on $check_pod to see if it is a relationship ('pick') field
$sample_pod     = ! empty( $check_pod ) ? pods( $check_pod ) : null;
$leaf_field_type = pods_block_suite_get_field_type( $sample_pod, $leaf_field );

$collected_values = array();

if ( 'pick' === $leaf_field_type && ! empty( $check_ids ) && ! empty( $check_pod ) ) {
	// Entire path ends on a relationship: resolve the full path (applying $exclude_current)
	$full_resolved = pods_block_suite_resolve_relation_path( $post_type, $post_id, $field_path, $exclude_current );
	$accessible_ids = array_values(
		array_filter(
			$full_resolved['ids'],
			static function ( $rel_id ) {
				$rel_post = get_post( $rel_id );
				return ! $rel_post || pods_block_suite_can_render_post( $rel_post );
			}
		)
	);

	foreach ( $accessible_ids as $rel_id ) {
		$collected_values[] = (string) $rel_id;
	}
} elseif ( ! empty( $check_ids ) && ! empty( $check_pod ) ) {
	// Path ends on a standard or PODS value field
	if ( $exclude_current && $check_pod === $post_type ) {
		$check_ids = array_values(
			array_filter(
				$check_ids,
				static function ( $id ) use ( $post_id ) {
					return $id !== absint( $post_id );
				}
			)
		);
	}

	foreach ( $check_ids as $target_id ) {
		$target_post = get_post( $target_id );
		if ( $target_post && ! pods_block_suite_can_render_post( $target_post ) ) {
			continue;
		}

		$val = null;
		switch ( $leaf_field ) {
			case 'post_title':
				$val = get_the_title( $target_id );
				break;
			case 'post_content':
				$val = get_post_field( 'post_content', $target_id );
				break;
			case 'post_excerpt':
				$val = get_post_field( 'post_excerpt', $target_id );
				break;
			case 'post_date':
				$val = get_the_date( 'Y-m-d', $target_id );
				break;
			case 'ID':
				$val = (string) $target_id;
				break;
			case 'post_thumbnail':
				$val = get_post_thumbnail_id( $target_id ) ? '1' : '';
				break;
			case 'permalink':
				$val = get_permalink( $target_id );
				break;
			default:
				$item_pod = pods( $check_pod, $target_id );
				if ( $item_pod && $item_pod->exists() ) {
					$val = $item_pod->field( $leaf_field );
				}
				break;
		}

		if ( is_array( $val ) ) {
			foreach ( $val as $sub_val ) {
				if ( is_scalar( $sub_val ) && '' !== trim( (string) $sub_val ) ) {
					$collected_values[] = trim( (string) $sub_val );
				}
			}
		} elseif ( is_bool( $val ) ) {
			if ( $val ) {
				$collected_values[] = '1';
			}
		} elseif ( null !== $val && '' !== trim( (string) $val ) ) {
			$collected_values[] = trim( (string) $val );
		}
	}
}

// Evaluate the condition against $collected_values
$condition_met = false;

switch ( $operator ) {
	case 'not_empty':
		$condition_met = ! empty( $collected_values );
		break;

	case 'empty':
		$condition_met = empty( $collected_values );
		break;

	case 'equals':
		foreach ( $collected_values as $v ) {
			if ( 0 === strcasecmp( $v, trim( $compare_value ) ) ) {
				$condition_met = true;
				break;
			}
		}
		break;

	case 'not_equals':
		$condition_met = true;
		foreach ( $collected_values as $v ) {
			if ( 0 === strcasecmp( $v, trim( $compare_value ) ) ) {
				$condition_met = false;
				break;
			}
		}
		break;

	case 'greater_than':
		foreach ( $collected_values as $v ) {
			if ( is_numeric( $v ) && is_numeric( $compare_value ) && (float) $v > (float) $compare_value ) {
				$condition_met = true;
				break;
			}
		}
		break;

	case 'greater_or_equal':
		foreach ( $collected_values as $v ) {
			if ( is_numeric( $v ) && is_numeric( $compare_value ) && (float) $v >= (float) $compare_value ) {
				$condition_met = true;
				break;
			}
		}
		break;

	case 'less_than':
		foreach ( $collected_values as $v ) {
			if ( is_numeric( $v ) && is_numeric( $compare_value ) && (float) $v < (float) $compare_value ) {
				$condition_met = true;
				break;
			}
		}
		break;

	case 'less_or_equal':
		foreach ( $collected_values as $v ) {
			if ( is_numeric( $v ) && is_numeric( $compare_value ) && (float) $v <= (float) $compare_value ) {
				$condition_met = true;
				break;
			}
		}
		break;

	case 'contains':
		foreach ( $collected_values as $v ) {
			if ( '' !== $compare_value && false !== stripos( $v, $compare_value ) ) {
				$condition_met = true;
				break;
			}
		}
		break;
}

if ( ! $condition_met ) {
	return;
}

$inner_html = pods_block_suite_render_contextual_inner_blocks( $block, $post_id, $post_type );
if ( '' === $inner_html ) {
	return;
}

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'pods-conditional-container',
	)
);

printf(
	'<div %1$s>%2$s</div>',
	$wrapper_attributes,
	$inner_html
);