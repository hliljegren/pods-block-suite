<?php
/**
 * Standalone regression tests for Smart Field editor previews.
 *
 * Run with: php tests/smart-field-preview.php [src|build]
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'REST_REQUEST', true );
$render_dir = $argv[1] ?? 'src';
if ( ! in_array( $render_dir, array( 'src', 'build' ), true ) ) {
	fwrite( STDERR, "Expected src or build.\n" );
	exit( 1 );
}

class WP_Post {
	public $ID;
	public $post_type;
	public function __construct( $id, $type ) {
		$this->ID = $id;
		$this->post_type = $type;
	}
}
class Preview_Test_Pod {
	private $id;
	public function __construct( $id ) {
		$this->id = $id;
	}
	public function exists() {
		return true;
	}
	public function fields( $name ) {
		return array( 'type' => 'text' );
	}
	public function display( $name ) {
		return $name . '-' . $this->id;
	}
}
$posts = array(
	1 => new WP_Post( 1, 'page' ),
	2 => new WP_Post( 2, 'book' ),
	3 => new WP_Post( 3, 'book' ),
);
$samples = array( $posts[2] );
$queries = array();
function pods( $name, $id ) { return new Preview_Test_Pod( $id ); }
function sanitize_key( $value ) { return strtolower( $value ); }
function sanitize_text_field( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function get_post( $id ) { global $posts; return $posts[$id] ?? null; }
function get_the_ID() { return 1; }
function get_post_type( $id ) { return get_post( $id )->post_type; }
function post_type_exists( $type ) { return in_array( $type, array( 'page', 'book' ), true ); }
function post_password_required( $post ) { return false; }
function is_post_publicly_viewable( $post ) { return true; }
function get_posts( $args ) { global $queries, $samples; $queries[] = $args; return $samples; }
function wp_kses_post( $value ) { return $value; }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $value, $domain ) { return $value; }
function get_block_wrapper_attributes( $attributes ) { return 'class="' . $attributes['class'] . '"'; }

require dirname( __DIR__ ) . '/includes/render-helpers.php';

function render_preview_field( $context, $query, $field = 'isbn' ) {
	global $render_dir;
	$_GET = $query;
	$attributes = array( 'selectedPod' => 'book', 'fieldName' => $field );
	$block = (object) array( 'context' => $context );
	ob_start();
	include dirname( __DIR__ ) . '/' . $render_dir . '/smart-field/render.php';
	return ob_get_clean();
}
function expect_preview( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: $message\n" );
		exit( 1 );
	}
}

$page_context = array( 'postId' => 1, 'postType' => 'page' );
$list_context = array( 'context_post_id' => 1, 'context_post_type' => 'book' );
$output = render_preview_field( $page_context, $list_context );
expect_preview( false !== strpos( $output, 'isbn-2' ), 'A list context with a page ID must preview the first book.' );
expect_preview(
	$queries[0] === array( 'post_type' => 'book', 'posts_per_page' => 1, 'post_status' => 'publish', 'has_password' => false ),
	'The sample query must select one published, unprotected book.'
);
$output = render_preview_field( $page_context, $list_context, 'author' );
expect_preview( false !== strpos( $output, 'author-2' ), 'Different fields must use the same sample item.' );
$output = render_preview_field( $page_context, array( 'context_post_id' => 3, 'context_post_type' => 'book' ) );
expect_preview( false !== strpos( $output, 'isbn-3' ) && 2 === count( $queries ), 'An explicit matching item must override the page context without a sample query.' );
$output = render_preview_field( array( 'postId' => 3, 'postType' => 'book' ), array( 'context_post_id' => 0, 'context_post_type' => '' ) );
expect_preview( false !== strpos( $output, 'isbn-3' ), 'An empty editor context must preserve the matching current post.' );
$output = render_preview_field( array(), array( 'context_post_id' => 0, 'context_post_type' => 'book' ) );
expect_preview( false !== strpos( $output, 'isbn-2' ), 'A selected post type with no post ID must use a sample.' );
$samples = array();
$output = render_preview_field( $page_context, $list_context );
expect_preview( false !== strpos( $output, 'No published, unprotected items' ), 'An empty POD must show an explicit preview message.' );
$count = count( $queries );
$output = render_preview_field( $page_context, array() );
expect_preview( false !== strpos( $output, 'isbn-1' ) && $count === count( $queries ), 'Other REST rendering must preserve the original context without querying a sample.' );

echo "Smart Field preview tests passed ($render_dir).\n";
