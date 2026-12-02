const { test } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { chromium } = require( '@playwright/test' );

const executablePath =
	process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH || chromium.executablePath();

test(
	'media respects block max-height in editor and frontend',
	{
		skip: ! fs.existsSync( executablePath )
			? 'Install Playwright Chromium or set PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH'
			: false,
	},
	async () => {
		const browser = await chromium.launch( { executablePath, headless: true } );
		try {
			const page = await browser.newPage();
			const css = fs.readFileSync(
				path.join( __dirname, '../build/smart-field/style-index.css' ),
				'utf8'
			);
			const image =
				'<img width="200" height="400" src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22400%22%3E%3C/svg%3E">';
			const contentByMode = {
				single: image,
				postLink: `<a class="pods-smart-field-post-link">${ image }</a>`,
				mediaLink: `<a class="pods-smart-field-media-link">${ image }</a>`,
				multiple: `<div class="pods-smart-field-item">${ image }</div>`,
				list: `<ul class="pods-smart-field-list"><li><a class="pods-smart-field-media-link">${ image }</a></li></ul>`,
			};

			for ( const [ mode, content ] of Object.entries( contentByMode ) ) {
				for ( const state of [ 'editor', 'loading', 'frontend', 'unlimited' ] ) {
					const rendered = `<div class="wp-block-pods-block-suite-smart-field pods-smart-field is-layout-row">${ content }</div>`;
					let body = rendered;
					if ( state !== 'frontend' ) {
						const preview = `<div class="pods-smart-field-editor-preview-content">${ rendered }</div>`;
						const inside =
							state === 'loading'
								? `<div style="position:relative"><div style="opacity:1">${ preview }</div></div>`
								: preview;
						body = `<div class="wp-block-pods-block-suite-smart-field outer"><div class="pods-smart-field-editor-preview">${ inside }</div></div>`;
					}
					const selector = state === 'frontend' ? '.pods-smart-field' : '.outer';
					const limit = state === 'unlimited' ? '' : 'max-height:60px !important; width:auto !important;';
					await page.setContent( `<style>${ css } ${ selector } { ${ limit } }</style>${ body }` );
					const dimensions = await page.locator( 'img' ).evaluate( async ( element ) => {
						await element.decode();
						const rect = element.getBoundingClientRect();
						return { width: rect.width, height: rect.height };
					} );
					assert.deepEqual(
						dimensions,
						state === 'unlimited' ? { width: 200, height: 400 } : { width: 30, height: 60 },
						`${ mode } in ${ state }`
					);
				}
			}
		} finally {
			await browser.close();
		}
	}
);
