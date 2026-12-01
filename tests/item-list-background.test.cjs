const { test } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const babel = require( '@babel/core' );
const React = require( 'react' );
const { renderToStaticMarkup } = require( 'react-dom/server' );
const metadata = require( '../src/item-list-container/block.json' );

let controls = [];
let isPostType = true;
const wrapper = ( { children } ) => React.createElement( React.Fragment, null, children );
const captureControl = ( props ) => {
	controls.push( props );
	return null;
};
const dependencies = {
	'react/jsx-runtime': require( 'react/jsx-runtime' ),
	'@wordpress/i18n': { __: ( text ) => text, sprintf: ( text ) => text },
	'@wordpress/block-editor': {
		useBlockProps: () => ( {} ),
		useInnerBlocksProps: () => ( {} ),
		InspectorControls: wrapper,
	},
	'@wordpress/components': {
		PanelBody: wrapper,
		SelectControl: captureControl,
		TextControl: captureControl,
		CheckboxControl: captureControl,
		Spinner: wrapper,
		Notice: wrapper,
	},
	'../shared/hooks/usePodsSchema': {
		usePodsSchema: () => ( {
			isLoadingSchema: false,
			podOptions: [],
			activePodData: {
				isPostType,
				standardFields: [ { name: 'post_thumbnail', label: 'Featured Image', type: 'media', group: 'wp' } ],
				fields: [
					{ name: 'photos', label: 'Photos', type: 'file' },
					{ name: 'title', label: 'Title', type: 'text' },
				],
			},
		} ),
	},
	'../shared/components/SortControls': { SortControls: () => null },
	'../shared/components/LayoutControls': { LayoutControls: () => null },
	'../shared/preventEditorLinkNavigation': { preventEditorLinkNavigation: () => {} },
	'./editor.scss': {},
};
const source = fs.readFileSync( path.join( __dirname, '../src/item-list-container/edit.js' ), 'utf8' );
const compiled = babel.transformSync( source, {
	babelrc: false,
	configFile: false,
	presets: [ [ '@babel/preset-react', { runtime: 'automatic' } ] ],
	plugins: [ '@babel/plugin-transform-modules-commonjs' ],
} ).code;
const moduleResult = { exports: {} };
vm.runInThisContext( `(function (require, module, exports) { ${ compiled }\n})` )( ( name ) => {
	assert.ok( Object.hasOwn( dependencies, name ), `Unexpected dependency: ${ name }` );
	return dependencies[ name ];
}, moduleResult, moduleResult.exports );

test( 'background selector offers media fields and resets when changing PODs', () => {
	controls = [];
	const updates = [];
	const attributes = Object.fromEntries(
		Object.entries( metadata.attributes ).map( ( [ name, definition ] ) => [ name, definition.default ] )
	);
	attributes.selectedPod = 'post';
	renderToStaticMarkup( React.createElement( moduleResult.exports.default, {
		attributes,
		setAttributes: ( value ) => updates.push( value ),
	} ) );

	const background = controls.find( ( control ) => control.label === 'Card background image' );
	assert.deepEqual( background.options.map( ( option ) => option.value ), [ '', 'post_thumbnail', 'photos' ] );
	background.onChange( 'photos' );
	controls.find( ( control ) => control.label === 'Select POD to list' ).onChange( 'other' );
	assert.deepEqual( updates[ 0 ], { backgroundImageField: 'photos' } );
	assert.equal( updates[ 1 ].backgroundImageField, '' );
} );

test( 'non-post PODs do not offer a featured image', () => {
	isPostType = false;
	controls = [];
	const attributes = Object.fromEntries(
		Object.entries( metadata.attributes ).map( ( [ name, definition ] ) => [ name, definition.default ] )
	);
	attributes.selectedPod = 'custom_pod';
	renderToStaticMarkup( React.createElement( moduleResult.exports.default, {
		attributes,
		setAttributes: () => {},
	} ) );
	const background = controls.find( ( control ) => control.label === 'Card background image' );
	assert.deepEqual( background.options.map( ( option ) => option.value ), [ '', 'photos' ] );
} );
