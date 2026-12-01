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
import { SortControls } from '../shared/components/SortControls';
import { LayoutControls } from '../shared/components/LayoutControls';
import { preventEditorLinkNavigation } from '../shared/preventEditorLinkNavigation';

export default function Edit( { attributes, setAttributes, context } ) {
	const {
		selectedPod,
		relationshipField,
		relationField,
		fieldPath,
		excludeCurrent,
		limit,
		orderBy,
		orderDir,
		flexDirection,
		justifyContent,
		columns,
		linkToPost,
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

	const legacyField = relationshipField || relationField;
	const effectivePath =
		Array.isArray( fieldPath ) && fieldPath.length > 0
			? fieldPath
			: legacyField
			? [ legacyField ]
			: [];

	const relationshipFields = activePodData
		? activePodData.fields.filter( ( f ) => f.type === 'pick' )
		: [];

	// Walk the relationship path to resolve the final target POD (for SortControls & excludeCurrent)
	let targetPodSlug = '';
	if ( schema && activePodData && effectivePath.length > 0 ) {
		let currentPod = activePodData;
		for ( const slug of effectivePath ) {
			const relMeta = currentPod.fields.find( ( f ) => f.name === slug && f.type === 'pick' );
			if ( ! relMeta || ! relMeta.relatedPod || ! schema[ relMeta.relatedPod ] ) {
				targetPodSlug = '';
				break;
			}
			targetPodSlug = relMeta.relatedPod;
			currentPod = schema[ targetPodSlug ];
		}
	}

	const targetPodData = schema && targetPodSlug ? schema[ targetPodSlug ] || null : null;

	// Show "Exclude current post" only when the final relationship lands back on the starting POD
	const returnsToRootPod =
		effectivePath.length >= 1 &&
		Boolean( selectedPod ) &&
		targetPodSlug === selectedPod;

	const pathLabel = effectivePath.join( ' → ' );

	const editorLabel = pathLabel
		? sprintf(
				/* translators: 1: Relationship field path, 2: Layout description */
				__( 'PODS Related Items: %1$s (%2$s)', 'pods-block-suite' ),
				pathLabel,
				flexDirection === 'row'
					? sprintf( __( 'Row, %d cols', 'pods-block-suite' ), columns )
					: __( 'Column', 'pods-block-suite' )
		  )
		: __( 'PODS Related Item Container (select relationship field in sidebar)', 'pods-block-suite' );

	const blockProps = useBlockProps( {
		className: 'pods-related-item-container-editor',
		'data-editor-label': editorLabel,
		onClickCapture: preventEditorLinkNavigation,
		onAuxClickCapture: preventEditorLinkNavigation,
	} );

	const innerBlocksProps = useInnerBlocksProps( blockProps );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Relationship Settings', 'pods-block-suite' ) }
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
								label={ __( '1. Parent POD', 'pods-block-suite' ) }
								value={ selectedPod }
								options={ podOptions }
								onChange={ ( val ) => {
									setAttributes( {
										selectedPod: val,
										targetPod: '',
										relationshipField: '',
										relationField: '',
										fieldPath: [],
										excludeCurrent: false,
										orderBy: 'post_date',
									} );
								} }
							/>

							{ activePodData && relationshipFields.length > 0 ? (
								<FieldPathSelector
									schema={ schema }
									rootPod={ selectedPod }
									value={ effectivePath }
									relationsOnly={ true }
									onChange={ ( nextPath ) => {
										// Check if the updated path still returns to selectedPod
										let nextTargetSlug = '';
										let walkPod = activePodData;
										for ( const slug of nextPath ) {
											const meta = walkPod?.fields.find(
												( f ) => f.name === slug && f.type === 'pick'
											);
											if ( ! meta?.relatedPod || ! schema?.[ meta.relatedPod ] ) {
												nextTargetSlug = '';
												break;
											}
											nextTargetSlug = meta.relatedPod;
											walkPod = schema[ nextTargetSlug ];
										}

										const stillReturnsToRoot =
											nextPath.length >= 1 && nextTargetSlug === selectedPod;

										setAttributes( {
											fieldPath: nextPath,
											relationshipField: nextPath[ 0 ] || '',
											targetPod: nextTargetSlug,
											relationField: '',
											orderBy: 'post_date',
											...( ! stillReturnsToRoot ? { excludeCurrent: false } : {} ),
										} );
									} }
								/>
							) : (
								<TextControl
									label={ __( 'Relationship Field Slug', 'pods-block-suite' ) }
									help={ __(
										'Enter the slug of your PODS relationship (pick) field.',
										'pods-block-suite'
									) }
									value={ legacyField }
									onChange={ ( val ) => {
										const trimmed = val.trim();
										setAttributes( {
											relationshipField: trimmed,
											relationField: '',
											fieldPath: trimmed ? [ trimmed ] : [],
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
								'Removes the current post when a relationship path loops back to the starting POD.',
								'pods-block-suite'
							) }
							checked={ Boolean( excludeCurrent ) }
							onChange={ ( val ) => setAttributes( { excludeCurrent: val } ) }
						/>
					) }

					<TextControl
						label={ __( 'Max Items (0 = Unlimited)', 'pods-block-suite' ) }
						type="number"
						value={ limit }
						onChange={ ( val ) => {
							const parsed = parseInt( val, 10 );
							setAttributes( { limit: isNaN( parsed ) ? 0 : Math.max( 0, parsed ) } );
						} }
					/>

					<SortControls
						orderBy={ orderBy }
						orderDir={ orderDir }
						podData={ targetPodData }
						onChange={ setAttributes }
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Layout & Card Settings', 'pods-block-suite' ) }
					initialOpen={ true }
				>
					<LayoutControls
						flexDirection={ flexDirection }
						justifyContent={ justifyContent }
						columns={ columns }
						linkToPost={ linkToPost }
						onChange={ setAttributes }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...innerBlocksProps } />
		</>
	);
}