import { __, sprintf } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	ComboboxControl,
	CheckboxControl,
	TextControl,
	Spinner,
} from '@wordpress/components';
import { useState, useEffect, useMemo } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { usePodsSchema } from '../shared/hooks/usePodsSchema';
import { preventEditorLinkNavigation } from '../shared/preventEditorLinkNavigation';
import './editor.scss';

export default function Edit( { attributes, setAttributes, context } ) {
	const { customPostId, resolvedPostType, linkToPost, allowUrlOverride, urlParamName } = attributes;

	const [ selectedPod, setSelectedPod ] = useState(
		customPostId > 0 ? resolvedPostType || '' : ''
	);
	const [ searchTerm, setSearchTerm ] = useState( '' );

	const { schema, isLoadingSchema, podOptions } = usePodsSchema( {
		selectedPod,
		contextPostType: '',
	} );

	// Sync local selectedPod if block attributes were loaded asynchronously
	useEffect( () => {
		if ( customPostId > 0 && resolvedPostType && ! selectedPod ) {
			setSelectedPod( resolvedPostType );
		}
	}, [ customPostId, resolvedPostType, selectedPod ] );

	// Fetch matching posts for the chosen POD based on search input
	const { searchResults, isSearching, selectedRecord } = useSelect(
		( select ) => {
			if ( ! selectedPod ) {
				return { searchResults: [], isSearching: false, selectedRecord: null };
			}

			const coreSelect = select( coreStore );
			const query = {
				per_page: 20,
				orderby: searchTerm ? 'relevance' : 'title',
				order: searchTerm ? 'desc' : 'asc',
				...( searchTerm ? { search: searchTerm } : {} ),
			};

			const records = coreSelect.getEntityRecords( 'postType', selectedPod, query );
			const resolving = coreSelect.isResolving( 'getEntityRecords', [
				'postType',
				selectedPod,
				query,
			] );

			// Also fetch the currently saved record so its title always appears in the dropdown
			const currentRec =
				customPostId > 0
					? coreSelect.getEntityRecord( 'postType', selectedPod, customPostId )
					: null;

			return {
				searchResults: records || [],
				isSearching: resolving,
				selectedRecord: currentRec,
			};
		},
		[ selectedPod, searchTerm, customPostId ]
	);

	// Keep resolvedPostType aligned with context when using Current Context
	useEffect( () => {
		if ( ! selectedPod && ! customPostId && context.postType && context.postType !== resolvedPostType ) {
			setAttributes( { resolvedPostType: context.postType } );
		}
	}, [ selectedPod, customPostId, context.postType, resolvedPostType, setAttributes ] );

	const comboboxOptions = useMemo( () => {
		const map = new Map();

		if ( selectedRecord && selectedRecord.id ) {
			const title =
				selectedRecord.title?.rendered ||
				selectedRecord.title?.raw ||
				`#${ selectedRecord.id }`;
			map.set( String( selectedRecord.id ), {
				value: String( selectedRecord.id ),
				label: `${ title } (#${ selectedRecord.id })`,
			} );
		}

		for ( const item of searchResults ) {
			const title =
				item.title?.rendered ||
				item.title?.raw ||
				`#${ item.id }`;
			map.set( String( item.id ), {
				value: String( item.id ),
				label: `${ title } (#${ item.id })`,
			} );
		}

		return Array.from( map.values() );
	}, [ searchResults, selectedRecord ] );

	const podSelectOptions = useMemo( () => {
		const filtered = podOptions.filter( ( opt ) => opt.value !== '' );
		return [
			{ label: __( '— Current Context (inherit) —', 'pods-block-suite' ), value: '' },
			...filtered,
		];
	}, [ podOptions ] );

	const activeId = customPostId > 0 ? customPostId : context.postId || 0;
	const activeType = resolvedPostType || context.postType || '';
	const activeTitle =
		selectedRecord?.title?.rendered || selectedRecord?.title?.raw || '';

	const editorLabel =
		customPostId > 0 && activeTitle
			? sprintf(
					/* translators: 1: Post type label, 2: Post title, 3: Post ID */
					__( 'PODS Item Container: %2$s (%1$s #%3$d)', 'pods-block-suite' ),
					schema?.[ activeType ]?.label || activeType || 'post',
					activeTitle,
					customPostId
			  )
			: activeId
			? sprintf(
					/* translators: 1: Post type slug, 2: Post ID */
					__( 'PODS Item Container (%1$s #%2$d)', 'pods-block-suite' ),
					activeType || 'post',
					activeId
			  )
			: __( 'PODS Item Container (Current Context)', 'pods-block-suite' );

	const blockProps = useBlockProps( {
		className: 'pods-item-container-editor',
		'data-editor-label': editorLabel,
		onClickCapture: preventEditorLinkNavigation,
		onAuxClickCapture: preventEditorLinkNavigation,
	} );

	const innerBlocksProps = useInnerBlocksProps( blockProps );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Item Context Settings', 'pods-block-suite' ) }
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
								label={ __( 'Target POD', 'pods-block-suite' ) }
								help={ __(
									'Choose a specific POD to pick an item by title, or inherit the current page/loop context.',
									'pods-block-suite'
								) }
								value={ selectedPod }
								options={ podSelectOptions }
								onChange={ ( val ) => {
									setSelectedPod( val );
									setSearchTerm( '' );
									if ( ! val ) {
										setAttributes( {
											customPostId: 0,
											resolvedPostType: context.postType || '',
										} );
									} else {
										setAttributes( {
											customPostId: 0,
											resolvedPostType: val,
										} );
									}
								} }
							/>

							{ selectedPod && (
								<ComboboxControl
									label={ __( 'Search & Select Item', 'pods-block-suite' ) }
									help={
										isSearching
											? __( 'Searching…', 'pods-block-suite' )
											: __(
													'Type to search by title, or pick from the list.',
													'pods-block-suite'
											  )
									}
									value={ customPostId > 0 ? String( customPostId ) : '' }
									options={ comboboxOptions }
									onFilterValueChange={ ( inputValue ) => {
										setSearchTerm( inputValue );
									} }
									onChange={ ( val ) => {
										const parsed = parseInt( val, 10 );
										setAttributes( {
											customPostId: isNaN( parsed ) ? 0 : parsed,
											resolvedPostType: selectedPod,
										} );
									} }
								/>
							) }
							<CheckboxControl
								label={ __( 'Allow URL Override', 'pods-block-suite' ) }
								help={ __(
									'Reads a post ID or slug from the URL query string and falls back to the selected item above.',
									'pods-block-suite'
								) }
								checked={ Boolean( allowUrlOverride ) }
								onChange={ ( val ) => setAttributes( { allowUrlOverride: val } ) }
							/>

							{ allowUrlOverride && (
								<TextControl
									label={ __( 'URL Query Parameter', 'pods-block-suite' ) }
									help={ sprintf(
										/* translators: %s: Example URL query parameter name */
										__( 'Example: ?%s=123 or ?%s=my-item-slug', 'pods-block-suite' ),
										urlParamName || 'pbs_item',
										urlParamName || 'pbs_item'
									) }
									value={ urlParamName ?? 'pbs_item' }
									onChange={ ( val ) =>
										setAttributes( {
											urlParamName: val.replace( /[^a-zA-Z0-9_-]/g, '' ),
										} )
									}
								/>
							) }
						</>
					) }

					<CheckboxControl
						label={ __( 'Make entire container clickable (Link to post)', 'pods-block-suite' ) }
						help={ __(
							'Wraps the container content in a link to the target post permalink.',
							'pods-block-suite'
						) }
						checked={ linkToPost }
						onChange={ ( val ) => setAttributes( { linkToPost: val } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...innerBlocksProps } />
		</>
	);
}