import { __, sprintf } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	SelectControl,
	CheckboxControl,
	Spinner,
} from '@wordpress/components';
import { useCallback } from '@wordpress/element';
import { usePodsSchema } from '../shared/hooks/usePodsSchema';
import { FieldPathSelector } from '../shared/components/FieldPathSelector';
import { preventEditorLinkNavigation } from '../shared/preventEditorLinkNavigation';
import './editor.scss';

const OPERATOR_LABELS = {
	not_empty: __( 'is not empty', 'pods-block-suite' ),
	empty: __( 'is empty', 'pods-block-suite' ),
	equals: __( 'equals', 'pods-block-suite' ),
	not_equals: __( 'does not equal', 'pods-block-suite' ),
	greater_than: __( '>', 'pods-block-suite' ),
	greater_or_equal: __( '>=', 'pods-block-suite' ),
	less_than: __( '<', 'pods-block-suite' ),
	less_or_equal: __( '<=', 'pods-block-suite' ),
	contains: __( 'contains', 'pods-block-suite' ),
};

const OPERATORS_WITH_VALUE = [
	'equals',
	'not_equals',
	'greater_than',
	'greater_or_equal',
	'less_than',
	'less_or_equal',
	'contains',
];

export default function Edit( { attributes, setAttributes, context } ) {
	const {
		selectedPod,
		fieldPath,
		excludeCurrent,
		operator,
		compareValue,
	} = attributes;

	const handleAutoSelectPod = useCallback(
		( podSlug ) => {
			setAttributes( { selectedPod: podSlug } );
		},
		[ setAttributes ]
	);

	const { schema, isLoadingSchema, podOptions, activePodData } = usePodsSchema( {
		selectedPod,
		contextPostType: context.postType,
		onAutoSelectPod: handleAutoSelectPod,
	} );

	const effectivePath = Array.isArray( fieldPath ) ? fieldPath : [];

	// Determine whether the path traverses a relationship that lands back on selectedPod
	let returnsToRootPod = false;
	if ( schema && activePodData && effectivePath.length > 0 && selectedPod ) {
		let walkPod = activePodData;
		for ( let i = 0; i < effectivePath.length; i++ ) {
			const slug = effectivePath[ i ];
			const allFields = [ ...walkPod.fields, ...( walkPod.standardFields || [] ) ];
			const meta = allFields.find( ( f ) => f.name === slug );
			if ( ! meta ) {
				break;
			}
			if ( meta.type === 'pick' && meta.relatedPod && schema[ meta.relatedPod ] ) {
				walkPod = schema[ meta.relatedPod ];
				// True if this relationship step (either the final step itself, or the step right before a leaf field) lands on selectedPod
				if (
					( i === effectivePath.length - 1 || i === effectivePath.length - 2 ) &&
					walkPod.name === selectedPod
				) {
					returnsToRootPod = true;
				}
			} else {
				break;
			}
		}
	}

	const needsCompareValue = OPERATORS_WITH_VALUE.includes( operator );
	const pathLabel = effectivePath.join( ' → ' );
	const opLabel = OPERATOR_LABELS[ operator ] || operator;

	const editorLabel = pathLabel
		? needsCompareValue
			? sprintf(
					/* translators: 1: Field path, 2: Operator, 3: Comparison value */
					__( 'PODS IF: %1$s %2$s "%3$s"', 'pods-block-suite' ),
					pathLabel,
					opLabel,
					compareValue
			  )
			: sprintf(
					/* translators: 1: Field path, 2: Operator */
					__( 'PODS IF: %1$s %2$s', 'pods-block-suite' ),
					pathLabel,
					opLabel
			  )
		: __( 'PODS Conditional Container (configure condition in sidebar)', 'pods-block-suite' );

	const blockProps = useBlockProps( {
		className: 'pods-conditional-container-editor',
		'data-editor-label': editorLabel,
		onClickCapture: preventEditorLinkNavigation,
		onAuxClickCapture: preventEditorLinkNavigation,
	} );

	const innerBlocksProps = useInnerBlocksProps( blockProps );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Condition Settings', 'pods-block-suite' ) }
					initialOpen={ true }
				>
					{ isLoadingSchema ? (
						<div style={ { display: 'flex', alignItems: 'center', gap: '8px' } }>
							<Spinner />
							<span>{ __( 'Loading PODS...', 'pods-block-suite' ) }</span>
						</div>
					) : (
						<>
							<SelectControl
								label={ __( '1. POD', 'pods-block-suite' ) }
								value={ selectedPod }
								options={ podOptions }
								onChange={ ( val ) => {
									setAttributes( {
										selectedPod: val,
										fieldPath: [],
										excludeCurrent: false,
									} );
								} }
							/>

							{ activePodData && (
								<FieldPathSelector
									schema={ schema }
									rootPod={ selectedPod }
									value={ effectivePath }
									onChange={ ( nextPath ) => {
										setAttributes( {
											fieldPath: nextPath,
										} );
									} }
								/>
							) }
						</>
					) }

					{ returnsToRootPod && (
						<CheckboxControl
							label={ __( 'Exclude current post', 'pods-block-suite' ) }
							help={ __(
								'Ignores the current post when evaluating a relationship path that loops back to the starting POD.',
								'pods-block-suite'
							) }
							checked={ Boolean( excludeCurrent ) }
							onChange={ ( val ) => setAttributes( { excludeCurrent: val } ) }
						/>
					) }

					{ effectivePath.length > 0 && (
						<>
							<SelectControl
								label={ __( 'Condition', 'pods-block-suite' ) }
								value={ operator }
								options={ [
									{ label: __( 'Is not empty (has value)', 'pods-block-suite' ), value: 'not_empty' },
									{ label: __( 'Is empty (no value / 0 items)', 'pods-block-suite' ), value: 'empty' },
									{ label: __( 'Equals (=)', 'pods-block-suite' ), value: 'equals' },
									{ label: __( 'Does not equal (!=)', 'pods-block-suite' ), value: 'not_equals' },
									{ label: __( 'Greater than (>)', 'pods-block-suite' ), value: 'greater_than' },
									{ label: __( 'Greater than or equal (>=)', 'pods-block-suite' ), value: 'greater_or_equal' },
									{ label: __( 'Less than (<)', 'pods-block-suite' ), value: 'less_than' },
									{ label: __( 'Less than or equal (<=)', 'pods-block-suite' ), value: 'less_or_equal' },
									{ label: __( 'Contains text', 'pods-block-suite' ), value: 'contains' },
								] }
								onChange={ ( val ) => setAttributes( { operator: val } ) }
							/>

							{ needsCompareValue && (
								<TextControl
									label={ __( 'Compare Value', 'pods-block-suite' ) }
									help={ __(
										'For boolean fields, use 1 (true) or 0 (false).',
										'pods-block-suite'
									) }
									value={ compareValue }
									onChange={ ( val ) => setAttributes( { compareValue: val } ) }
								/>
							) }
						</>
					) }
				</PanelBody>
			</InspectorControls>

			<div { ...innerBlocksProps } />
		</>
	);
}