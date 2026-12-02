<?php
/**
 * Standalone regression tests for post visibility during block rendering.
 *
 * Run with: php tests/render-security.php [src|build]
 */

define( 'ABSPATH', __DIR__ . '/' );

$render_dir = $argv[1] ?? 'src';
if ( ! in_array( $render_dir, array( 'src', 'build' ), true ) ) {
	fwrite( STDERR, "Expected src or build.\n" );
	exit( 1 );
}

class WP_Post {
	public $ID;
	public $post_type = 'post';
	public $post_status;
	public $locked;
	public $content;

	public function __construct( $id, $status, $locked = false ) {
		$this->ID          = $id;
		$this->post_status = $status;
		$this->locked      = $locked;
		$this->content     = 'secret-' . $id;
	}
}

class WP_Block {
	public $context;
	public $inner_blocks;
	public $parsed_block;

	public function __construct( $parsed_block = array(), $context = array() ) {
		$this->parsed_block = $parsed_block;
		$this->context      = $context;
		$this->inner_blocks = array();
	}

	public function render() {
		return get_post( $this->context['postId'] )->content;
	}
}

class Test_Pod {
	private $index = 0;
	private $ids = array( 1, 4 );

	public function valid() {
		return true;
	}

	public function exists() {
		return false;
	}

	public function find( $args ) {
		global $list_where;
		$list_where = $args['where'] ?? '';
		if ( false !== strpos( $list_where, "t.post_password = ''" ) ) {
			$this->ids = array( 1 );
		}
	}

	public function total() {
		return count( $this->ids );
	}

	public function fetch() {
		return $this->index++ < count( $this->ids );
	}

	public function id() {
		return $this->ids[ $this->index - 1 ];
	}

	public function fields( $name ) {
		return array( 'type' => 'photos' === $name ? 'file' : 'text' );
	}

	public function field( $name ) {
		global $test_image_value;
		return $test_image_value;
	}
}

$posts        = array(
	1 => new WP_Post( 1, 'publish' ),
	2 => new WP_Post( 2, 'private' ),
	3 => new WP_Post( 3, 'draft' ),
	4 => new WP_Post( 4, 'publish', true ),
	5 => new WP_Post( 5, 'trash' ),
);
$capabilities = array();
$post         = null;

function get_post( $id ) {
	global $posts;
	return $id instanceof WP_Post ? $id : ( $posts[ $id ] ?? null );
}
function get_post_status( $post ) {
	return $post->post_status;
}
function get_post_status_object( $status ) {
	return (object) array(
		'public'    => 'publish' === $status,
		'private'   => 'private' === $status,
		'protected' => 'draft' === $status,
		'internal'  => 'trash' === $status,
	);
}
function post_password_required( $post ) {
	return $post->locked;
}
function is_post_publicly_viewable( $post ) {
	return 'publish' === $post->post_status;
}
function current_user_can( $capability, $id ) {
	global $capabilities;
	return ! empty( $capabilities[ $capability ][ $id ] );
}
function post_type_exists( $type ) {
	return in_array( $type, array( 'post', 'page' ), true );
}
function absint( $value ) {
	return abs( (int) $value );
}
function sanitize_key( $value ) {
	return strtolower( $value );
}
function sanitize_text_field( $value ) {
	return $value;
}
function pods( ...$args ) {
	return new Test_Pod();
}
function setup_postdata( $post ) {}
function wp_reset_postdata() {}
function add_filter( ...$args ) {}
function remove_filter( ...$args ) {}
function apply_filters( $name, $value ) {
	return $value;
}
function get_post_field( $field, $id ) {
	return get_post( $id )->content;
}
function wp_kses_post( $value ) {
	return $value;
}
function esc_attr( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $value ) {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}
function esc_url_raw( $value ) {
	return 0 === strpos( $value, 'https://' ) ? $value : '';
}
function get_permalink( $id ) {
	return 'https://example.test/post/' . $id;
}
function get_the_title( $id ) {
	return 'Post ' . $id;
}
function get_post_thumbnail_id( $id ) {
	return 10;
}
function attachment_url_to_postid( $url ) {
	return 'https://example.test/photo.jpg' === $url ? 10 : 0;
}
function wp_attachment_is_image( $id ) {
	return 10 === $id;
}
function wp_get_attachment_image_url( $id, $size ) {
	global $test_image_url;
	return $test_image_url ?? 'https://example.test/photo(1).jpg';
}
function get_block_wrapper_attributes( $attributes ) {
	return 'class="' . $attributes['class'] . '"';
}

function wp_interactivity_state( $namespace, $state = array() ) {
	return $state;
}

require dirname( __DIR__ ) . '/includes/render-helpers.php';

function expect_result( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: $message\n" );
		exit( 1 );
	}
}

function render_smart_field( $id, $type = 'post' ) {
	global $render_dir;
	$attributes = array( 'fieldName' => 'post_content' );
	$block      = new WP_Block( array(), array( 'postId' => $id, 'postType' => $type ) );
	ob_start();
	include dirname( __DIR__ ) . '/' . $render_dir . '/smart-field/render.php';
	return ob_get_clean();
}

function render_item_container( $id ) {
	global $render_dir;
	$attributes               = array( 'customPostId' => $id );
	$block                    = new WP_Block();
	$block->inner_blocks      = array( new WP_Block() );
	ob_start();
	include dirname( __DIR__ ) . '/' . $render_dir . '/item-container/render.php';
	return ob_get_clean();
}

function render_item_list( $extra_attributes = array() ) {
	global $render_dir;
	$attributes               = array_merge( array( 'selectedPod' => 'post', 'enablePagination' => false ), $extra_attributes );
	$block                    = new WP_Block();
	$block->inner_blocks      = array( new WP_Block() );
	ob_start();
	include dirname( __DIR__ ) . '/' . $render_dir . '/item-list-container/render.php';
	return ob_get_clean();
}

$container               = new WP_Block();
$container->inner_blocks = array( new WP_Block() );

foreach ( array( 2, 3, 4, 5 ) as $id ) {
	expect_result( '' === pods_block_suite_render_contextual_inner_blocks( $container, $id, 'post' ), "container must not render inaccessible post $id" );
	expect_result( '' === render_smart_field( $id ), "standalone Smart Field must not render inaccessible post $id" );
}
expect_result( 'secret-1' === pods_block_suite_render_contextual_inner_blocks( $container, 1, 'post' ), 'public post should render' );
expect_result( false !== strpos( render_smart_field( 1 ), 'secret-1' ), 'standalone Smart Field should render public content' );
expect_result( '' === render_item_container( 2 ), 'item container must not disclose a private post' );
expect_result( false !== strpos( render_item_container( 1 ), 'secret-1' ), 'item container should render a public post' );
$list_html = render_item_list();
expect_result( false !== strpos( $list_html, 'secret-1' ), 'list should render a public item' );
expect_result( false === strpos( $list_html, 'secret-4' ), 'list must not disclose a locked item' );
expect_result( false !== strpos( $list_where, "t.post_password = ''" ), 'list query must exclude password-protected posts' );
expect_result( false !== strpos( $list_where, "t.post_status = 'publish'" ), 'list query must exclude unpublished posts' );

$image_style = 'background-image: url(&quot;https://example.test/photo%281%29.jpg&quot;);';
expect_result( false === strpos( $list_html, 'background-image:' ), 'background must be disabled by default' );
foreach ( array( 10, array( 'ID' => 10 ), array( 11, array( 'ID' => 10 ) ), 'https://example.test/photo.jpg' ) as $test_image_value ) {
	$image_html = render_item_list( array( 'backgroundImageField' => 'photos' ) );
	expect_result( false !== strpos( $image_html, $image_style ), 'media fields must render the first valid image' );
	expect_result( false !== strpos( $image_html, 'pods-list-item-has-background' ), 'image cards must have background styling' );
}
$test_image_value = array( 11, 0 );
expect_result( false === strpos( render_item_list( array( 'backgroundImageField' => 'photos' ) ), 'background-image:' ), 'non-image and empty media must not create a background' );
expect_result( false === strpos( render_item_list( array( 'backgroundImageField' => 'title' ) ), 'background-image:' ), 'non-media fields must not create a background' );
$linked_image = render_item_list( array( 'backgroundImageField' => 'post_thumbnail', 'linkToPost' => true ) );
expect_result( false !== strpos( $linked_image, $image_style ) && false !== strpos( $linked_image, 'pods-card-overlay-link' ), 'featured images must work on clickable cards' );
expect_result( false === strpos( render_item_list( array( 'selectedPod' => 'custom_pod', 'backgroundImageField' => 'post_thumbnail' ) ), 'background-image:' ), 'non-post PODs must not use a colliding post featured image' );
$test_image_url = 'https://example.test/a");color:red;/*';
$escaped_image = render_item_list( array( 'backgroundImageField' => 'post_thumbnail' ) );
expect_result( false !== strpos( $escaped_image, 'a%22%29;color:red;/*&quot;)' ), 'image URLs must not escape the CSS url string' );
expect_result( '' === render_smart_field( 2, 'custom_pod' ), 'a non-post context must not bypass access checks for WordPress fields' );
expect_result( '' === pods_block_suite_render_contextual_inner_blocks( $container, 2, 'custom_pod' ), 'a non-post context must not expose a colliding private post to inner blocks' );
expect_result( '' === render_smart_field( 1, 'page' ), 'mismatched post type must not render' );

$capabilities['read_post'][2] = true;
$capabilities['edit_post'][3] = true;
$capabilities['edit_post'][4] = true;
expect_result( 'secret-2' === pods_block_suite_render_contextual_inner_blocks( $container, 2, 'post' ), 'authorized private post should render' );
expect_result( false !== strpos( render_smart_field( 3 ), 'secret-3' ), 'authorized draft should render' );
expect_result( '' === render_smart_field( 4 ), 'edit permission must not bypass a post password' );
$posts[4]->locked = false;
expect_result( false !== strpos( render_smart_field( 4 ), 'secret-4' ), 'unlocked password-protected post should render' );
expect_result( false === strpos( render_item_list(), 'secret-4' ), 'list must exclude password-protected posts even when unlocked' );
expect_result( '' === pods_block_suite_render_contextual_inner_blocks( $container, 99, 'post' ), 'missing post should not render' );

echo "Post rendering security tests passed ($render_dir).\n";
