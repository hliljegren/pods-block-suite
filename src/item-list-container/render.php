<?php
/**
 * Renders the PODS Item List Container block on the frontend, including visitor filters and pagination.
 *
 * @var array    $attributes Saved block attributes.
 * @var string   $content    Fallback inner content.
 * @var WP_Block $block      Full block instance.
 */

if ( ! function_exists( 'pods' ) ) {
	return;
}

global $wpdb;

$selected_pod      = isset( $attributes['selectedPod'] ) ? sanitize_key( $attributes['selectedPod'] ) : '';
$limit             = isset( $attributes['limit'] ) ? intval( $attributes['limit'] ) : 12;
$order_by          = isset( $attributes['orderBy'] ) ? sanitize_text_field( $attributes['orderBy'] ) : 'post_date';
$raw_order_dir     = isset( $attributes['orderDir'] ) ? strtoupper( $attributes['orderDir'] ) : 'DESC';
$order_dir         = in_array( $raw_order_dir, array( 'ASC', 'DESC', 'RAND' ), true ) ? $raw_order_dir : 'DESC';
$enable_pagination = isset( $attributes['enablePagination'] ) ? (bool) $attributes['enablePagination'] : true;
$filter_fields     = isset( $attributes['filterFields'] ) && is_array( $attributes['filterFields'] ) ? array_map( 'sanitize_key', $attributes['filterFields'] ) : array();
$color_swatch_fields = isset( $attributes['colorSwatchFields'] ) && is_array( $attributes['colorSwatchFields'] ) ? array_map( 'sanitize_key', $attributes['colorSwatchFields'] ) : array();
$enable_search     = ! empty( $attributes['enableSearch'] );

$layout          = pods_block_suite_sanitize_layout_attributes( $attributes, 'row' );
$flex_direction  = $layout['flex_direction'];
$justify_content = $layout['justify_content'];
$columns         = $layout['columns'];
$link_to_post    = $layout['link_to_post'];
$background_image_field = isset( $attributes['backgroundImageField'] ) ? sanitize_key( $attributes['backgroundImageField'] ) : '';

if ( empty( $selected_pod ) ) {
	return;
}

// Initialize POD object to inspect schema & field definitions
$pod = pods( $selected_pod );
if ( ! $pod || ! $pod->valid() ) {
	return;
}

$background_field_is_media = '' !== $background_image_field
	&& 'post_thumbnail' !== $background_image_field
	&& in_array( pods_block_suite_get_field_type( $pod, $background_image_field ), array( 'file', 'media', 'avatar' ), true );

// 1. PROCESS INCOMING VISITOR FILTER VALUES & BUILD WHERE CLAUSES
$where_clauses   = array();
$active_filters  = array();
$has_active_form = false;
$filter_errors   = array();
$color_list      = null;
$color_ranges    = null;
$search_param    = 'pods_search_' . $selected_pod;
$search_value    = isset( $_GET[ $search_param ] ) ? sanitize_text_field( wp_unslash( $_GET[ $search_param ] ) ) : '';

// Exclude password-protected posts from search, filters, pagination, and results.
if ( post_type_exists( $selected_pod ) ) {
	$where_clauses[] = "t.post_status = 'publish'";
	$where_clauses[] = "t.post_password = ''";
}

if ( $enable_search && '' !== $search_value ) {
	$has_active_form = true;
	$like_term       = '%' . $wpdb->esc_like( $search_value ) . '%';

	$search_conditions = array(
		$wpdb->prepare( 't.post_title LIKE %s', $like_term ),
		$wpdb->prepare( 't.post_content LIKE %s', $like_term ),
	);

	// Include PODS text, paragraph, and WYSIWYG fields in keyword search
	$searchable_meta_keys = array();
	$all_pod_fields       = $pod->fields();
	if ( is_array( $all_pod_fields ) ) {
		foreach ( $all_pod_fields as $pf_slug => $pf_obj ) {
			$pf_type = is_object( $pf_obj ) && method_exists( $pf_obj, 'get_type' )
				? $pf_obj->get_type()
				: ( $pf_obj['type'] ?? '' );

			if ( in_array( $pf_type, array( 'text', 'paragraph', 'wysiwyg' ), true ) ) {
				$searchable_meta_keys[] = sanitize_key( $pf_slug );
			}
		}
	}

	if ( ! empty( $searchable_meta_keys ) ) {
		$placeholders        = implode( ', ', array_fill( 0, count( $searchable_meta_keys ), '%s' ) );
		$query_args          = array_merge( $searchable_meta_keys, array( $like_term ) );
		$search_conditions[] = $wpdb->prepare(
			"EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm_search
				WHERE pm_search.post_id = t.ID
				AND pm_search.meta_key IN ( {$placeholders} )
				AND pm_search.meta_value LIKE %s
			)",
			$query_args
		);
	}

	$where_clauses[] = '( ' . implode( ' OR ', $search_conditions ) . ' )';
}

$allowed_operators = array( '=', '>', '>=', '<', '<=' );

foreach ( $filter_fields as $f_slug ) {
	$field_obj = $pod->fields( $f_slug );
	if ( ! $field_obj ) {
		continue;
	}

	$f_type = is_object( $field_obj ) && method_exists( $field_obj, 'get_type' )
		? $field_obj->get_type()
		: ( $field_obj['type'] ?? 'text' );

	if ( 'color' === $f_type && null === $color_list ) {
		$color_list   = pods_block_suite_get_color_list();
		$color_ranges = pods_block_suite_get_color_ranges();
	}

	$param_name = 'pods_filter_' . $selected_pod . '_' . $f_slug;
	$op_param   = $param_name . '_op';

	$raw_val = isset( $_GET[ $param_name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param_name ] ) ) : '';
	$raw_op  = isset( $_GET[ $op_param ] ) && is_string( $_GET[ $op_param ] ) ? wp_unslash( $_GET[ $op_param ] ) : '=';

	if ( ! in_array( $raw_op, $allowed_operators, true ) ) {
		$raw_op = '=';
	}

	$active_filters[ $f_slug ] = array(
		'value' => $raw_val,
		'op'    => $raw_op,
	);

	if ( '' === $raw_val ) {
		continue;
	}

	$has_active_form = true;

	if ( 'color' === $f_type ) {
		if ( ! isset( $color_list[ $raw_val ], $color_ranges[ $raw_val ] ) || ! pods_block_suite_valid_color_ranges( $color_ranges[ $raw_val ] ) ) {
			$filter_errors[] = __( 'The selected color is not available for filtering.', 'pods-block-suite' );
			$where_clauses[] = '1 = 0';
			continue;
		}
		$colors = pods_block_suite_get_field_colors( $pod, $f_slug );
		if ( is_wp_error( $colors ) ) {
			$filter_errors[] = $colors->get_error_message();
			$where_clauses[] = '1 = 0';
			continue;
		}
		$matching_colors = array();
		foreach ( $colors as $value => $hsl ) {
			if ( pods_block_suite_color_matches_ranges( $hsl, $color_ranges[ $raw_val ] ) ) {
				$matching_colors[] = (string) $value;
			}
		}
		if ( empty( $matching_colors ) ) {
			$where_clauses[] = '1 = 0';
		} else {
			$pod_data = $pod->pod_data;
			if ( 'table' === $pod_data->get_storage() ) {
				$alias = in_array( $pod_data->get_type(), array( 'pod', 'table' ), true ) ? 't' : 'd';
				$column = "`{$alias}`.`{$f_slug}`";
			} else {
				$column = "`{$f_slug}`.meta_value";
			}
			$placeholders    = implode( ', ', array_fill( 0, count( $matching_colors ), '%s' ) );
			$where_clauses[] = $wpdb->prepare( "{$column} IN ({$placeholders})", $matching_colors );
		}
	} elseif ( 'comment_count' === $f_slug && is_numeric( $raw_val ) ) {
		$where_clauses[] = $wpdb->prepare(
			"t.comment_count {$raw_op} %d",
			absint( $raw_val )
		);
	} elseif ( in_array( $f_type, array( 'number', 'currency' ), true ) && is_numeric( $raw_val ) ) {
		$num_val         = floatval( $raw_val );
		$where_clauses[] = $wpdb->prepare(
			"CAST( {$f_slug}.meta_value AS DECIMAL(12,2) ) {$raw_op} %f",
			$num_val
		);
	} elseif ( 'pick' === $f_type ) {
		$pick_object = is_object( $field_obj ) ? $field_obj->get_arg( 'pick_object', '' ) : ( $field_obj['pick_object'] ?? '' );
		if ( 'post_type' === $pick_object || 'taxonomy' === $pick_object || 'user' === $pick_object ) {
			$where_clauses[] = $wpdb->prepare( "{$f_slug}.ID = %d", absint( $raw_val ) );
		} else {
			$where_clauses[] = $wpdb->prepare( "{$f_slug}.meta_value = %s", $raw_val );
		}
	} elseif ( 'taxonomy' === $f_type ) {
		$where_clauses[] = $wpdb->prepare( "{$f_slug}.term_id = %d", absint( $raw_val ) );
	} elseif ( 'boolean' === $f_type ) {
		$bool_val        = ( '1' === $raw_val ) ? 1 : 0;
		$where_clauses[] = $wpdb->prepare( "{$f_slug}.meta_value = %d", $bool_val );
	} else {
		$like_val        = '%' . $wpdb->esc_like( $raw_val ) . '%';
		$where_clauses[] = $wpdb->prepare( "{$f_slug}.meta_value LIKE %s", $like_val );
	}
}

// 2. PAGINATION & QUERY EXECUTION
$page_param   = 'pods_page_' . $selected_pod;
$current_page = ( $enable_pagination && isset( $_GET[ $page_param ] ) ) ? max( 1, absint( $_GET[ $page_param ] ) ) : 1;

// Build safe SQL ORDER BY expression (supporting WP standard fields, PODS numeric/text fields, and RAND)
$clean_order_by  = preg_replace( '/^t\./', '', $order_by );
$wp_standard_map = array(
	'post_date'   => 't.post_date',
	'post_title'  => 't.post_title',
	'post_author' => 't.post_author',
	'menu_order'  => 't.menu_order',
	'ID'          => 't.ID',
);

if ( 'RAND' === $order_dir || 'RAND()' === $order_by ) {
	$orderby_sql = 'RAND()';
} elseif ( isset( $wp_standard_map[ $clean_order_by ] ) ) {
	$orderby_sql = "{$wp_standard_map[ $clean_order_by ]} {$order_dir}";
} else {
	$sort_field_slug = sanitize_key( $clean_order_by );
	$sort_field_type = pods_block_suite_get_field_type( $pod, $sort_field_slug );

	if ( '' !== $sort_field_type ) {
		if ( in_array( $sort_field_type, array( 'number', 'currency' ), true ) ) {
			$orderby_sql = "CAST( {$sort_field_slug}.meta_value AS DECIMAL(12,2) ) {$order_dir}";
		} elseif ( 'pick' === $sort_field_type ) {
			$sort_field_obj = $pod->fields( $sort_field_slug );
			$pick_obj       = is_object( $sort_field_obj ) ? $sort_field_obj->get_arg( 'pick_object', '' ) : ( $sort_field_obj['pick_object'] ?? '' );
			if ( in_array( $pick_obj, array( 'post_type', 'taxonomy', 'user' ), true ) ) {
				$orderby_sql = "{$sort_field_slug}.post_title {$order_dir}";
			} else {
				$orderby_sql = "{$sort_field_slug}.meta_value {$order_dir}";
			}
		} else {
			$orderby_sql = "{$sort_field_slug}.meta_value {$order_dir}";
		}
	} else {
		$orderby_sql = "t.post_date {$order_dir}";
	}
}

$find_params = array(
	'limit'      => $limit,
	'page'       => $current_page,
	'pagination' => $enable_pagination,
	'orderby'    => $orderby_sql,
);

if ( ! empty( $where_clauses ) ) {
	$find_params['where'] = implode( ' AND ', $where_clauses );
}

$pod->find( $find_params );

// 3. BUILD FRONTEND VISITOR FILTER FORM HTML (IF ENABLED)
$filter_form_html = '';
$filter_option_labels = array();
$filter_labels = array();
if ( ! empty( $filter_fields ) || $enable_search ) {
	ob_start();
	?>
	<form method="get" class="pods-list-filters-form" data-wp-init="callbacks.markLive" data-wp-class--is-live="state.isLive" data-wp-on--submit="actions.submit" data-wp-on--change="actions.change" data-wp-on--input="actions.input" action="<?php echo esc_url( strtok( $_SERVER['REQUEST_URI'], '?' ) ); ?>">
		<?php
		foreach ( $filter_errors as $filter_error ) {
			printf( '<p class="pods-filter-error" role="alert">%s</p>', esc_html( $filter_error ) );
		}
		foreach ( $_GET as $g_key => $g_val ) {
			if ( is_string( $g_val ) && strpos( $g_key, 'pods_filter_' . $selected_pod ) !== 0 && $g_key !== $search_param && $g_key !== $page_param ) {
				printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $g_key ), esc_attr( wp_unslash( $g_val ) ) );
			}
		}

		foreach ( $filter_fields as $f_slug ) {
			$field_obj = $pod->fields( $f_slug );
			if ( ! $field_obj ) {
				continue;
			}

			$f_label = is_object( $field_obj ) && method_exists( $field_obj, 'get_label' )
				? $field_obj->get_label()
				: ( $field_obj['label'] ?? $f_slug );

			$f_type = is_object( $field_obj ) && method_exists( $field_obj, 'get_type' )
				? $field_obj->get_type()
				: ( $field_obj['type'] ?? 'text' );

			$param_name = 'pods_filter_' . $selected_pod . '_' . $f_slug;
			$op_param   = $param_name . '_op';
			$cur_val    = $active_filters[ $f_slug ]['value'] ?? '';
			$cur_op     = $active_filters[ $f_slug ]['op'] ?? '=';
			$input_id   = 'filter-' . esc_attr( $selected_pod . '-' . $f_slug );
			$filter_labels[ $f_slug ] = $f_label;
			$use_swatches = 'color' === $f_type && in_array( $f_slug, $color_swatch_fields, true );
			?>
			<div class="pods-filter-control">
				<?php if ( ! $use_swatches ) : ?>
					<label for="<?php echo $input_id; ?>"><?php echo esc_html( $f_label ); ?></label>
				<?php endif; ?>

				<?php if ( $use_swatches ) : ?>
					<fieldset class="pods-color-swatches">
						<legend><?php echo esc_html( $f_label ); ?></legend>
						<div class="pods-color-swatches-options">
							<label class="pods-color-swatch pods-color-swatch-all">
								<input type="radio" name="<?php echo esc_attr( $param_name ); ?>" value="" <?php checked( $cur_val, '' ); ?> />
								<span><?php esc_html_e( 'All', 'pods-block-suite' ); ?></span>
							</label>
							<?php foreach ( $color_list as $color_id => $color_label ) : ?>
								<?php $swatch_color = pods_block_suite_color_swatch( $color_ranges[ $color_id ] ?? null ); ?>
								<label class="pods-color-swatch" title="<?php echo esc_attr( $color_label ); ?>">
									<input type="radio" name="<?php echo esc_attr( $param_name ); ?>" value="<?php echo esc_attr( $color_id ); ?>" <?php checked( (string) $cur_val, (string) $color_id ); ?> />
									<?php if ( $swatch_color ) : ?>
										<span class="pods-color-swatch-color" style="background-color: <?php echo esc_attr( $swatch_color ); ?>" aria-hidden="true"></span>
										<span class="pods-color-swatch-name"><?php echo esc_html( $color_label ); ?></span>
									<?php else : ?>
										<span><?php echo esc_html( $color_label ); ?></span>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php elseif ( 'color' === $f_type ) : ?>
					<select id="<?php echo $input_id; ?>" name="<?php echo esc_attr( $param_name ); ?>">
						<option value=""><?php echo esc_html( sprintf( __( 'All (%s)', 'pods-block-suite' ), $f_label ) ); ?></option>
						<?php foreach ( $color_list as $color_id => $color_label ) : ?>
							<option value="<?php echo esc_attr( $color_id ); ?>" <?php selected( (string) $cur_val, (string) $color_id ); ?>><?php echo esc_html( $color_label ); ?></option>
						<?php endforeach; ?>
					</select>

				<?php elseif ( in_array( $f_type, array( 'pick', 'taxonomy', 'boolean' ), true ) ) : ?>
					<?php
					$options = array();

					if ( 'boolean' === $f_type ) {
						$options = array(
							'1' => __( 'Yes', 'pods-block-suite' ),
							'0' => __( 'No', 'pods-block-suite' ),
						);
					} elseif ( 'pick' === $f_type ) {
						$pick_object = is_object( $field_obj ) ? $field_obj->get_arg( 'pick_object', '' ) : ( $field_obj['pick_object'] ?? '' );
						$pick_val    = is_object( $field_obj ) ? $field_obj->get_arg( 'pick_val', '' ) : ( $field_obj['pick_val'] ?? '' );

						if ( 'custom-simple' === $pick_object ) {
							$custom_raw = is_object( $field_obj ) ? $field_obj->get_arg( 'pick_custom', '' ) : ( $field_obj['pick_custom'] ?? '' );
							$lines      = preg_split( '/\r\n|\r|\n/', (string) $custom_raw );
							foreach ( $lines as $line ) {
								$line = trim( $line );
								if ( '' === $line ) {
									continue;
								}
								if ( false !== strpos( $line, '|' ) ) {
									list( $opt_val, $opt_lbl ) = explode( '|', $line, 2 );
									$options[ trim( $opt_val ) ] = trim( $opt_lbl );
								} else {
									$options[ $line ] = $line;
								}
							}
						} elseif ( 'post_type' === $pick_object && ! empty( $pick_val ) ) {
							$rel_posts = get_posts(
								array(
									'post_type'      => $pick_val,
									'posts_per_page' => 200,
									'orderby'        => 'title',
									'order'          => 'ASC',
								)
							);
							foreach ( $rel_posts as $rp ) {
								$options[ (string) $rp->ID ] = $rp->post_title;
							}
						} elseif ( 'taxonomy' === $pick_object && ! empty( $pick_val ) ) {
							$terms = get_terms( array( 'taxonomy' => $pick_val, 'hide_empty' => true ) );
							if ( ! is_wp_error( $terms ) ) {
								foreach ( $terms as $term ) {
									$options[ (string) $term->term_id ] = $term->name;
								}
							}
						}

						if ( empty( $options ) ) {
							$distinct_vals = $wpdb->get_col(
								$wpdb->prepare(
									"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
									 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
									 WHERE p.post_type = %s AND p.post_status = 'publish' AND p.post_password = ''
									 AND pm.meta_key = %s AND pm.meta_value != ''
									 ORDER BY pm.meta_value ASC",
									$selected_pod,
									$f_slug
								)
							);
							foreach ( $distinct_vals as $dv ) {
								$options[ $dv ] = $dv;
							}
						}
					} elseif ( 'taxonomy' === $f_type ) {
						$terms = get_terms( array( 'taxonomy' => $f_slug, 'hide_empty' => true ) );
						if ( ! is_wp_error( $terms ) ) {
							foreach ( $terms as $term ) {
								$options[ (string) $term->term_id ] = $term->name;
							}
						}
					}
					$filter_option_labels[ $f_slug ] = $options;
					?>
					<select id="<?php echo $input_id; ?>" name="<?php echo esc_attr( $param_name ); ?>">
						<option value=""><?php echo esc_html( sprintf( __( 'All (%s)', 'pods-block-suite' ), $f_label ) ); ?></option>
						<?php foreach ( $options as $opt_value => $opt_label ) : ?>
							<option value="<?php echo esc_attr( $opt_value ); ?>" <?php selected( (string) $cur_val, (string) $opt_value ); ?>>
								<?php echo esc_html( $opt_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>

				<?php elseif ( in_array( $f_type, array( 'number', 'currency' ), true ) ) : ?>
					<div class="pods-filter-numeric-group">
						<select class="pods-filter-operator" name="<?php echo esc_attr( $op_param ); ?>" aria-label="<?php esc_attr_e( 'Comparison operator', 'pods-block-suite' ); ?>">
							<option value="=" <?php selected( $cur_op, '=' ); ?>>=</option>
							<option value="&gt;" <?php selected( $cur_op, '>' ); ?>>&gt;</option>
							<option value="&gt;=" <?php selected( $cur_op, '>=' ); ?>>&ge;</option>
							<option value="&lt;" <?php selected( $cur_op, '<' ); ?>>&lt;</option>
							<option value="&lt;=" <?php selected( $cur_op, '<=' ); ?>>&le;</option>
						</select>
						<input
							id="<?php echo $input_id; ?>"
							type="number"
							step="any"
							name="<?php echo esc_attr( $param_name ); ?>"
							value="<?php echo esc_attr( $cur_val ); ?>"
							placeholder="<?php esc_attr_e( 'Value...', 'pods-block-suite' ); ?>"
						/>
					</div>

				<?php else : ?>
					<input
						id="<?php echo $input_id; ?>"
						type="text"
						name="<?php echo esc_attr( $param_name ); ?>"
						value="<?php echo esc_attr( $cur_val ); ?>"
						placeholder="<?php echo esc_attr( sprintf( __( 'Filter %s...', 'pods-block-suite' ), $f_label ) ); ?>"
					/>
				<?php endif; ?>
			</div>
			<?php
		}

		if ( $enable_search ) :
			?>
			<div class="pods-filter-control">
				<label for="search-<?php echo esc_attr( $selected_pod ); ?>"><?php esc_html_e( 'Keyword Search', 'pods-block-suite' ); ?></label>
				<input
					id="search-<?php echo esc_attr( $selected_pod ); ?>"
					type="text"
					name="<?php echo esc_attr( $search_param ); ?>"
					value="<?php echo esc_attr( $search_value ); ?>"
					placeholder="<?php esc_attr_e( 'Search...', 'pods-block-suite' ); ?>"
				/>
			</div>
		<?php endif; ?>

		<div class="pods-filter-actions">
			<button type="submit" class="pods-filter-submit"><?php esc_html_e( 'Filter', 'pods-block-suite' ); ?></button>
		</div>
	</form>
	<?php
	$filter_form_html = ob_get_clean();
}

// 3b. BUILD ACTIVE FILTER PILLS
$pills_html = '';
if ( $has_active_form ) {
	$pill_items = array();
	$reset_args = array( $search_param, $page_param );

	if ( $enable_search && '' !== $search_value ) {
		$pill_items[] = array(
			'label' => sprintf( '%s: %s', __( 'Search', 'pods-block-suite' ), $search_value ),
			'url'   => remove_query_arg( array( $search_param, $page_param ) ),
		);
	}

	foreach ( $filter_fields as $f_slug ) {
		$param_name   = 'pods_filter_' . $selected_pod . '_' . $f_slug;
		$reset_args[] = $param_name;
		$reset_args[] = $param_name . '_op';

		$pill_val = $active_filters[ $f_slug ]['value'] ?? '';
		if ( '' === $pill_val || ! isset( $filter_labels[ $f_slug ] ) ) {
			continue;
		}

		$pill_op   = $active_filters[ $f_slug ]['op'];
		$pill_text = $pill_val;
		if ( isset( $color_list[ $pill_val ] ) && isset( $color_ranges ) && is_array( $color_list ) ) {
			$pill_text = $color_list[ $pill_val ];
		} elseif ( isset( $filter_option_labels[ $f_slug ][ $pill_val ] ) ) {
			$pill_text = $filter_option_labels[ $f_slug ][ $pill_val ];
		}
		if ( '=' !== $pill_op ) {
			$pill_text = $pill_op . ' ' . $pill_text;
		}

		$pill_items[] = array(
			'label' => sprintf( '%s: %s', $filter_labels[ $f_slug ], $pill_text ),
			'url'   => remove_query_arg( array( $param_name, $param_name . '_op', $page_param ) ),
		);
	}

	ob_start();
	?>
	<div class="pods-active-filters" role="group" aria-label="<?php esc_attr_e( 'Active filters', 'pods-block-suite' ); ?>">
		<?php foreach ( $pill_items as $pill ) : ?>
			<a href="<?php echo esc_url( $pill['url'] ); ?>" class="pods-filter-pill" data-wp-on--click="actions.navigateLink" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: filter description */ __( 'Remove filter %s', 'pods-block-suite' ), $pill['label'] ) ); ?>">
				<span class="pods-filter-pill-label"><?php echo esc_html( $pill['label'] ); ?></span>
				<span class="pods-filter-pill-remove" aria-hidden="true">&times;</span>
			</a>
		<?php endforeach; ?>
		<a href="<?php echo esc_url( remove_query_arg( $reset_args ) ); ?>" class="pods-filter-reset" data-wp-on--click="actions.navigateLink">
			<?php esc_html_e( 'Reset filters', 'pods-block-suite' ); ?>
		</a>
	</div>
	<?php
	$pills_html = ob_get_clean();
}

// 4. LOOP THROUGH MATCHING POD ITEMS AND RENDER INNER BLOCKS
$items_html = '';

if ( $pod->total() > 0 ) {
	while ( $pod->fetch() ) {
		$item_id = absint( $pod->id() );
		if ( ! $item_id ) {
			continue;
		}

		$single_item_html = pods_block_suite_render_contextual_inner_blocks( $block, $item_id, $selected_pod );

		if ( ! empty( $single_item_html ) ) {
			$permalink = $link_to_post ? get_permalink( $item_id ) : '';
			$background_style = '';
			$background_class = '';
			$image_values = array();
			if ( 'post_thumbnail' === $background_image_field && post_type_exists( $selected_pod ) ) {
				$image_values = array( get_post_thumbnail_id( $item_id ) );
			} elseif ( $background_field_is_media ) {
				$raw_images = $pod->field( $background_image_field );
				$image_values = is_array( $raw_images ) && ! isset( $raw_images['ID'] )
					? $raw_images
					: array( $raw_images );
			}
			foreach ( $image_values as $image ) {
				if ( is_array( $image ) ) {
					$image = $image['ID'] ?? 0;
				}
				if ( is_string( $image ) && ! is_numeric( $image ) ) {
					$image = attachment_url_to_postid( $image );
				}
				$image_id = is_numeric( $image ) ? absint( $image ) : 0;
				if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
					continue;
				}
				$image_url = wp_get_attachment_image_url( $image_id, 'full' );
				if ( $image_url ) {
					$image_url = str_replace( array( '"', "'", '(', ')', '\\' ), array( '%22', '%27', '%28', '%29', '%5C' ), esc_url_raw( $image_url ) );
					if ( '' !== $image_url ) {
						$background_class = ' pods-list-item-has-background';
						$background_style = ' style="' . esc_attr( 'background-image: url("' . $image_url . '");' ) . '"';
						break;
					}
				}
			}
			if ( $link_to_post && $permalink ) {
				$card_title  = get_the_title( $item_id );
				$items_html .= sprintf(
					'<div class="pods-list-item pods-list-item-link%6$s" data-item-id="%1$d"%5$s>%2$s<a href="%3$s" class="pods-card-overlay-link" aria-label="%4$s"></a></div>',
					$item_id,
					$single_item_html,
					esc_url( $permalink ),
					esc_attr( $card_title ),
					$background_style,
					$background_class
				);
			} else {
				$items_html .= sprintf(
					'<div class="pods-list-item%4$s" data-item-id="%1$d"%3$s>%2$s</div>',
					$item_id,
					$single_item_html,
					$background_style,
					$background_class
				);
			}
		}
	}
} else {
	$items_html = '<p class="pods-list-empty">' . esc_html__( 'No items matched your filter criteria.', 'pods-block-suite' ) . '</p>';
}

// 5. BUILD PAGINATION HTML
$pagination_html = '';
if ( $enable_pagination && $limit > 0 ) {
	$total_found = $pod->total_found();
	$total_pages = (int) ceil( $total_found / $limit );

	if ( $total_pages > 1 ) {
		$prev_url = ( $current_page > 1 ) ? add_query_arg( $page_param, $current_page - 1 ) : '';
		$next_url = ( $current_page < $total_pages ) ? add_query_arg( $page_param, $current_page + 1 ) : '';

		ob_start();
		?>
		<nav class="pods-list-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'pods-block-suite' ); ?>">
			<span class="pods-pagination-status">
				<?php
				printf(
					/* translators: 1: Current page number, 2: Total number of pages */
					esc_html__( 'Page %1$d of %2$d', 'pods-block-suite' ),
					$current_page,
					$total_pages
				);
				?>
			</span>
			<div class="pods-pagination-links">
				<?php if ( $prev_url ) : ?>
					<a href="<?php echo esc_url( $prev_url ); ?>" class="pods-pagination-prev" data-wp-on--click="actions.navigateLink">&laquo; <?php esc_html_e( 'Previous', 'pods-block-suite' ); ?></a>
				<?php endif; ?>
				<?php if ( $next_url ) : ?>
					<a href="<?php echo esc_url( $next_url ); ?>" class="pods-pagination-next" data-wp-on--click="actions.navigateLink"><?php esc_html_e( 'Next', 'pods-block-suite' ); ?> &raquo;</a>
				<?php endif; ?>
			</div>
		</nav>
		<?php
		$pagination_html = ob_get_clean();
	}
}

// 6. OUTPUT COMPLETE BLOCK
wp_interactivity_state( 'pods-block-suite/item-list', array(
		'isLoading' => false,
		'isLive'    => false,
	) );
$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'                  => 'pods-item-list-container',
		'data-wp-interactive'    => 'pods-block-suite/item-list',
		'data-wp-router-region'  => 'pods-item-list-' . $selected_pod,
		'data-wp-class--is-loading' => 'state.isLoading',
		'data-wp-bind--aria-busy'   => 'state.isLoading',
		'style' => sprintf( '--pods-columns: %d; --pods-justify-content: %s;', $columns, esc_attr( $justify_content ) ),
	)
);

printf(
	'<div %1$s>%2$s%6$s<div class="pods-item-list-grid is-direction-%3$s">%4$s</div>%5$s</div>',
	$wrapper_attributes,
	$filter_form_html,
	esc_attr( $flex_direction ),
	$items_html,
	$pagination_html,
	$pills_html
);