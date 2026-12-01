import { __, sprintf } from '@wordpress/i18n';

/**
 * Cascading field selector for single-step and multi-step PODS relationship paths.
 *
 * @param {Object}   props
 * @param {Object}   props.schema        Full schema map from usePodsSchema().
 * @param {string}   props.rootPod       Starting POD slug.
 * @param {string[]} props.value         Current field path array (e.g. ['course', 'post_title']).
 * @param {Function} props.onChange      Called with the updated fieldPath array.
 * @param {boolean}  props.relationsOnly Restrict options to relationship ('pick') fields only.
 * @param {number}   props.maxDepth      Maximum allowed traversal depth.
 */
export function FieldPathSelector( {
	schema,
	rootPod,
	value = [],
	onChange,
	relationsOnly = false,
	maxDepth = 4,
} ) {
	if ( ! schema || ! rootPod || ! schema[ rootPod ] ) {
		return null;
	}

	// Build the list of dropdown levels based on the current value array
	const levels = [];
	let currentPodSlug = rootPod;

	for ( let depth = 0; depth < maxDepth; depth++ ) {
		const podData = schema[ currentPodSlug ];
		if ( ! podData ) {
			break;
		}

		const selectedSlug = value[ depth ] || '';
		const podsFields = relationsOnly
			? podData.fields.filter( ( f ) => f.type === 'pick' && f.relatedPod )
			: podData.fields;
		const standardFields = relationsOnly ? [] : podData.standardFields || [];

		levels.push( {
			depth,
			podSlug: currentPodSlug,
			podLabel: podData.label || currentPodSlug,
			selectedSlug,
			podsFields,
			standardFields,
		} );

		if ( ! selectedSlug ) {
			break;
		}

		const chosenField = [ ...podData.fields, ...( podData.standardFields || [] ) ].find(
			( f ) => f.name === selectedSlug
		);

		// Stop cascading if the chosen field is not a relationship to another known POD
		if ( ! chosenField || chosenField.type !== 'pick' || ! chosenField.relatedPod ) {
			break;
		}

		currentPodSlug = chosenField.relatedPod;
	}

	const handleLevelChange = ( depth, newSlug ) => {
		const nextPath = value.slice( 0, depth );
		if ( newSlug ) {
			nextPath.push( newSlug );
		}
		onChange( nextPath );
	};

	return (
		<div className="pods-field-path-selector">
			{ levels.map( ( level ) => {
				const isNested = level.depth > 0;
				const selectId = `pods-field-path-${ level.depth }`;

				return (
					<div
						key={ `${ level.podSlug }-${ level.depth }` }
						className="components-base-control"
						style={
							isNested
								? {
										marginTop: '10px',
										paddingLeft: '12px',
										borderLeft: '2px solid #2271b1',
								  }
								: undefined
						}
					>
						<label
							className="components-base-control__label"
							htmlFor={ selectId }
							style={ { display: 'block', marginBottom: '6px' } }
						>
							{ level.depth === 0
								? __( '2. Select Field', 'pods-block-suite' )
								: sprintf(
										/* translators: %s: Related POD label */
										__( 'Field in %s', 'pods-block-suite' ),
										level.podLabel
								  ) }
						</label>

						<select
							id={ selectId }
							className="components-select-control__input"
							style={ { width: '100%', height: '36px' } }
							value={ level.selectedSlug }
							onChange={ ( e ) => handleLevelChange( level.depth, e.target.value ) }
						>
							<option value="">
								{ relationsOnly
									? __( '— Select relationship —', 'pods-block-suite' )
									: __( '— Select a field —', 'pods-block-suite' ) }
							</option>

							{ level.podsFields.length > 0 && (
								<optgroup label={ __( 'PODS Fields', 'pods-block-suite' ) }>
									{ level.podsFields.map( ( f ) => {
										const isRel = f.type === 'pick' && f.relatedPod;
										return (
											<option key={ f.name } value={ f.name }>
												{ isRel
													? `${ f.label } [→ ${ f.relatedPod }]`
													: `${ f.label } [${ f.type }]` }
											</option>
										);
									} ) }
								</optgroup>
							) }

							{ level.standardFields.length > 0 && (
								<optgroup label={ __( 'WordPress Standard Fields', 'pods-block-suite' ) }>
									{ level.standardFields.map( ( f ) => (
										<option key={ f.name } value={ f.name }>
											{ f.label }
										</option>
									) ) }
								</optgroup>
							) }
						</select>
					</div>
				);
			} ) }

			{ value.length > 1 && (
				<p
					style={ {
						marginTop: '8px',
						marginBottom: '12px',
						fontSize: '11px',
						color: '#50575e',
						fontFamily: 'monospace',
					} }
				>
					{ [ rootPod, ...value ].join( ' → ' ) }
				</p>
			) }
		</div>
	);
}