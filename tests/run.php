<?php
/**
 * Dependency-free test runner for Acme Demo Setup.
 *
 * @package Acme_Demo_Setup
 */

error_reporting( E_ALL );
date_default_timezone_set( 'UTC' );
set_error_handler(
	function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

define( 'ABSPATH', '/tmp/opencode/ads-tests/' );
define( 'WPINC', 'wp-includes' );
define( 'WP_PLUGIN_DIR', '/tmp/opencode/ads-tests/plugins' );
if ( ! is_dir( ABSPATH . 'wp-admin/includes' ) ) {
	mkdir( ABSPATH . 'wp-admin/includes', 0777, true );
}
if ( ! is_dir( WP_PLUGIN_DIR ) ) {
	mkdir( WP_PLUGIN_DIR, 0777, true );
}
if ( ! file_exists( ABSPATH . 'wp-admin/includes/class-wp-upgrader.php' ) ) {
	file_put_contents( ABSPATH . 'wp-admin/includes/class-wp-upgrader.php', "<?php\n" );
}
if ( ! file_exists( ABSPATH . 'wp-admin/includes/plugin-install.php' ) ) {
	file_put_contents( ABSPATH . 'wp-admin/includes/plugin-install.php', "<?php\n" );
}

$root = dirname( __DIR__ );

$GLOBALS['hooks']       = array();
$GLOBALS['options']     = array();
$GLOBALS['fake_author'] = 'acmethemes';
$GLOBALS['nonce_valid'] = true;
$GLOBALS['can_install'] = true;
$GLOBALS['ai_active']   = false;
$GLOBALS['textdomain_loads'] = array();
$GLOBALS['enqueued_styles'] = array();
$GLOBALS['enqueued_scripts'] = array();
$GLOBALS['theme_pages'] = array();
$GLOBALS['rest_routes'] = array();

class WP_Error {
	private $code;
	private $message;
	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = $code;
		$this->message = $message;
	}
	public function get_error_code() {
		return $this->code;
	}
	public function get_error_message() {
		return $this->message;
	}
}
class Json_Exit extends Exception {
	public $payload;
	public function __construct( $payload ) {
		parent::__construct( 'json-exit' );
		$this->payload = $payload;
	}
}
class Redirect_Exit extends Exception {
	public $url;
	public function __construct( $url ) {
		parent::__construct( 'redirect' );
		$this->url = $url;
	}
}
class Fake_Theme {
	public $stylesheet = 'acmeblog';
	public function get( $field ) {
		if ( 'Author' === $field ) {
			return $GLOBALS['fake_author'];
		}
		if ( 'Name' === $field ) {
			return 'AcmeBlog';
		}
		return '';
	}
	public function get_screenshot() {
		return 'https://example.test/screenshot.jpg';
	}
}
class WP_Widget_Fallback {}
class WP_Rest_Controller {}
class WP_REST_Request {
	private $params;
	public function __construct( $params ) {
		$this->params = $params;
	}
	public function get_param( $key ) {
		return isset( $this->params[ $key ] ) ? $this->params[ $key ] : null;
	}
}
class WP_REST_Server {
	const READABLE = 'GET';
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['hooks'][ $hook ][] = array( 'type' => 'action', 'cb' => $callback, 'priority' => $priority, 'args' => $accepted_args );
	return true;
}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['hooks'][ $hook ][] = array( 'type' => 'filter', 'cb' => $callback, 'priority' => $priority, 'args' => $accepted_args );
	return true;
}
function has_filter_type( $hook, $type ) {
	foreach ( $GLOBALS['hooks'][ $hook ] ?? array() as $h ) {
		if ( $h['type'] === $type ) {
			return $h;
		}
	}
	return null;
}
function fire_hook( $hook ) {
	foreach ( $GLOBALS['hooks'][ $hook ] ?? array() as $h ) {
		call_user_func( $h['cb'] );
	}
}
function __( $s, $d = null ) {
	return $s;
}
function _e( $s, $d = null ) {
	echo $s;
}
function esc_html__( $s, $d = null ) {
	return $s;
}
function esc_html_e( $s, $d = null ) {
	echo $s;
}
function esc_attr( $s ) {
	return htmlspecialchars( is_scalar( $s ) ? (string) $s : '', ENT_QUOTES, 'UTF-8' );
}
function esc_html( $s ) {
	return htmlspecialchars( is_scalar( $s ) ? (string) $s : '', ENT_QUOTES, 'UTF-8' );
}
function esc_url( $s ) {
	return trim( (string) $s );
}
function sanitize_text_field( $s ) {
	return is_scalar( $s ) ? trim( strip_tags( (string) $s ) ) : '';
}
function sanitize_key( $k ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
}
function wp_unslash( $v ) {
	return $v;
}
function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['options'] ) ? $GLOBALS['options'][ $key ] : $default;
}
function update_option( $key, $value ) {
	$GLOBALS['options'][ $key ] = $value;
	return true;
}
function delete_option( $key ) {
	unset( $GLOBALS['options'][ $key ] );
	return true;
}
function wp_get_theme() {
	return new Fake_Theme();
}
function is_multisite() {
	return ! empty( $GLOBALS['is_multisite'] );
}
function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}
function wp_redirect( $url ) {
	throw new Redirect_Exit( $url );
}
function plugin_dir_path( $file ) {
	global $root;
	return $root . '/';
}
function plugin_dir_url( $file ) {
	return 'https://example.test/wp-content/plugins/acme-demo-setup/';
}
function plugin_basename( $file ) {
	global $root;
	return str_replace( $root . '/', '', $file );
}
function load_plugin_textdomain( $domain, $deprecated = false, $path = false ) {
	$GLOBALS['textdomain_loads'][] = array( $domain, $path );
	return true;
}
function register_activation_hook( $file, $cb ) {
	return true;
}
function register_deactivation_hook( $file, $cb ) {
	return true;
}
function register_rest_route( $namespace, $route, $args ) {
	$GLOBALS['rest_routes'][] = array( $namespace, $route, $args );
	return true;
}
function rest_ensure_response( $data ) {
	return $data;
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function add_theme_page( $page_title, $menu_title, $capability, $menu_slug, $cb ) {
	$GLOBALS['theme_pages'][] = compact( 'page_title', 'menu_title', 'capability', 'menu_slug' );
	return 'appearance_page_' . $menu_slug;
}
function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['enqueued_styles'][] = $handle;
}
function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $footer = false ) {
	$GLOBALS['enqueued_scripts'][] = $handle;
}
function wp_localize_script( $handle, $object, $data = array() ) {
	return true;
}
function wp_create_nonce( $action ) {
	return 'testnonce';
}
function check_ajax_referer( $action, $query_arg ) {
	if ( ! $GLOBALS['nonce_valid'] ) {
		throw new Exception( 'bad-nonce' );
	}
	return true;
}
function current_user_can( $cap ) {
	return $GLOBALS['can_install'];
}
function is_plugin_active( $plugin ) {
	return $GLOBALS['ai_active'];
}
function is_plugin_active_for_network( $plugin ) {
	return false;
}
function is_plugin_inactive( $plugin ) {
	return ! $GLOBALS['ai_active'];
}
function get_plugin_data( $file ) {
	return array( 'Name' => 'Advanced Import' );
}
function activate_plugin( $plugin ) {
	return true;
}
function plugins_api( $action, $args ) {
	return new WP_Error( 'not_found', 'Plugin not found.' );
}
function wp_send_json_success( $data ) {
	throw new Json_Exit( array( 'success' => true, 'data' => $data ) );
}
function wp_send_json_error( $data ) {
	throw new Json_Exit( array( 'success' => false, 'data' => $data ) );
}
function menu_page_url( $slug, $echo = true ) {
	return 'https://example.test/wp-admin/themes.php?page=' . $slug;
}
function _doing_it_wrong() {
	return null;
}

require $root . '/acme-demo-setup.php';

$failures = array();
$checks   = 0;
function check( $cond, $label ) {
	global $failures, $checks;
	$checks++;
	if ( ! $cond ) {
		$failures[] = $label;
		echo "FAIL: $label\n";
	}
}
function run_case( $label, $fn ) {
	try {
		$fn();
	} catch ( Throwable $e ) {
		check( false, "$label threw " . get_class( $e ) . ': ' . $e->getMessage() . ' @' . basename( $e->getFile() ) . ':' . $e->getLine() );
	}
}

// --- Hook registration (author matches at load) ---
run_case(
	'hooks',
	function () {
		$f = has_filter_type( 'advanced_import_demo_lists', 'filter' );
		check( null !== $f && 999 === $f['priority'], 'hooks: demo lists registered as FILTER at priority 999' );
		check( null === has_filter_type( 'advanced_import_demo_lists', 'action' ), 'hooks: demo lists NOT registered as action anymore' );
		check( isset( $GLOBALS['hooks']['admin_init'] ), 'hooks: redirect on admin_init' );
		check( isset( $GLOBALS['hooks']['wp_ajax_acme_demo_setup_getting_started'] ), 'hooks: getting-started ajax registered' );
		check( isset( $GLOBALS['hooks']['plugins_loaded'] ), 'hooks: i18n on plugins_loaded' );
		fire_hook( 'plugins_loaded' );
		check( isset( $GLOBALS['textdomain_loads'][0] ) && 'acme-demo-setup' === $GLOBALS['textdomain_loads'][0][0], 'i18n: domain loaded' );
	}
);

// --- Author canonicalization ---
run_case(
	'author-canonical',
	function () {
		$variants = array(
			'acmethemes'  => 'acmethemes',
			'AcmeThemes'  => 'acmethemes',
			'Acme Themes' => 'acmethemes',
			' ACMETHEMES ' => 'acmethemes',
			'Other Inc'   => 'otherinc',
			''            => '',
		);
		foreach ( $variants as $input => $expected ) {
			$GLOBALS['fake_author'] = $input;
			check( $expected === acme_demo_setup_get_current_theme_author(), "author: '$input' -> '$expected'" );
		}
		$GLOBALS['fake_author'] = 'acmethemes';
	}
);

// --- add_demo_lists filter callback ---
run_case(
	'add-demo-lists',
	function () {
		$hooks_obj = acme_demo_setup_hooks();

		$GLOBALS['fake_author'] = 'Acme Themes';
		$merged = $hooks_obj->add_demo_lists( array( 'existing' => 1 ) );
		check( isset( $merged['existing'] ) && isset( $merged['demo-1'] ), 'filter: display-name author now matches and merges' );

		$merged = $hooks_obj->add_demo_lists( 'garbage-string' );
		check( is_array( $merged ) && isset( $merged['demo-1'] ), 'filter: non-array incoming coerced before merge (no TypeError)' );

		$GLOBALS['fake_author'] = 'Some Other Author';
		check( array( 'existing' => 1 ) === $hooks_obj->add_demo_lists( array( 'existing' => 1 ) ), 'filter: author mismatch returns incoming unchanged' );
		check( array() === $hooks_obj->add_demo_lists( 'garbage' ), 'filter: author mismatch + non-array returns empty array (guard at top)' );

		$GLOBALS['fake_author'] = 'acmethemes';
	}
);

// --- REST API contract ---
run_case(
	'rest-api',
	function () {
		$api = Acme_Demo_Setup_Template_Library_Api::get_instance();
		$api->register_routes();
		check( 3 === count( $GLOBALS['rest_routes'] ), 'rest: three routes registered' );

		// Valid slug.
		$resp = $api->fetch_templates( new WP_REST_Request( array( 'theme-slug' => 'acmeblog' ) ) );
		check( is_array( $resp ) && isset( $resp['demo-1'] ) && 'Demo 1' === $resp['demo-1']['title'], 'rest: acmeblog returns demo-1' );

		// Mixed case now resolves via sanitize_key.
		$resp = $api->fetch_templates( new WP_REST_Request( array( 'theme-slug' => 'AcmeBlog' ) ) );
		check( is_array( $resp ) && isset( $resp['demo-1'] ), 'rest: AcmeBlog (mixed case) resolves via sanitize_key' );

		// Unknown well-formed slug stays 200 [].
		$resp = $api->fetch_templates( new WP_REST_Request( array( 'theme-slug' => 'no-such-theme' ) ) );
		check( array() === $resp, 'rest: unknown slug stays 200 empty array' );

		// Invalid shapes -> WP_Error 400.
		foreach ( array( null, '', '***', array( 'x' ) ) as $bad ) {
			$resp = $api->fetch_templates( new WP_REST_Request( array( 'theme-slug' => $bad ) ) );
			check( $resp instanceof WP_Error && 'rest_missing_param' === $resp->get_error_code(), 'rest: invalid slug (' . var_export( $bad, true ) . ') -> WP_Error 400 code' );
		}

		// Catalogs.
		$items = $api->get_all_items( new WP_REST_Request( array() ) );
		check( 47 === count( $items ), 'rest: all-items has 47 themes' );
		$all = $api->get_all_templates( new WP_REST_Request( array() ) );
		check( 99 === count( $all ), 'rest: all-demos has 99 templates' );
	}
);

// --- Demo data integrity (functions.php <-> demo-data/ on disk) ---
run_case(
	'data-integrity',
	function () use ( $root ) {
		$items = acme_demo_setup_get_all_items();
		check( 47 === count( $items ), 'data: 47 items' );
		$slugs = array_column( $items, 'slug' );
		check( $slugs === array_unique( $slugs ), 'data: item slugs unique' );

		$total = 0;
		foreach ( $items as $item ) {
			$slug = $item['slug'];
			$list = acme_demo_setup_get_templates_lists( $slug );
			check( is_array( $list ) && count( $list ) >= 1, "data: case exists for $slug" );
			foreach ( $list as $demo_key => $demo ) {
				$total++;
				foreach ( array( 'content', 'options', 'widgets' ) as $kind ) {
					$url  = $demo['template_url'][ $kind ] ?? '';
					$rel  = str_replace( ACME_DEMO_SETUP_TEMPLATE_URL, '', $url );
					$path = $root . '/includes/demo-data/' . $rel;
					check( file_exists( $path ), "data: $slug/$demo_key $kind file exists" );
					$decoded = json_decode( (string) file_get_contents( $path ), true );
					check( null !== $decoded || 'null' === trim( (string) file_get_contents( $path ) ), "data: $slug/$demo_key $kind JSON parses" );
				}
				$shot_rel  = str_replace( ACME_DEMO_SETUP_TEMPLATE_URL, '', $demo['screenshot_url'] ?? '' );
				$shot_path = $root . '/includes/demo-data/' . $shot_rel;
				check( file_exists( $shot_path ), "data: $slug/$demo_key screenshot exists" );
				check( isset( $demo['demo_url'] ) && 0 === strpos( $demo['demo_url'], 'https://demo.acmethemes.com/' ), "data: $slug/$demo_key demo_url canonical https non-www" );
			}
		}
		check( 99 === $total, "data: 99 demos total (got $total)" );

		$all = acme_demo_setup_get_all_templates();
		check( 99 === count( $all ), 'data: get_all_templates returns 99' );
		$first = $all[0] ?? array();
		check( 'classic' === ( $first['type'] ?? '' ) && isset( $first['theme']['slug'] ), 'data: all_templates entries carry theme + classic type' );
		check( array() === acme_demo_setup_get_templates_lists( 'no-such-theme' ), 'data: unknown slug -> empty array (default case)' );
	}
);

// --- Redirect-once ---
run_case(
	'redirect',
	function () {
		$GLOBALS['options'] = array( '__acme_demo_setup_do_redirect' => true );
		$GLOBALS['is_multisite'] = false;
		$threw = null;
		try {
			Acme_Demo_Setup_Hooks::redirect();
		} catch ( Redirect_Exit $e ) {
			$threw = $e;
		}
		check( null !== $threw && false !== strpos( $threw->url, 'themes.php?page=advanced-import' ), 'redirect: fires once to advanced-import page' );
		check( false === get_option( '__acme_demo_setup_do_redirect' ), 'redirect: option cleared before redirect (no loop)' );

		$GLOBALS['options'] = array( '__acme_demo_setup_do_redirect' => true );
		$GLOBALS['is_multisite'] = true;
		$threw = null;
		try {
			Acme_Demo_Setup_Hooks::redirect();
		} catch ( Redirect_Exit $e ) {
			$threw = $e;
		}
		check( null === $threw && false === get_option( '__acme_demo_setup_do_redirect' ), 'redirect: multisite clears option without redirecting' );
		$GLOBALS['is_multisite'] = false;
	}
);

// --- Getting-started AJAX guard paths ---
run_case(
	'getting-started-ajax',
	function () {
		$hooks_obj = acme_demo_setup_hooks();

		$GLOBALS['nonce_valid'] = false;
		$threw = null;
		try {
			$hooks_obj->install_advanced_import();
		} catch ( Exception $e ) {
			$threw = $e;
		}
		check( null !== $threw && 'bad-nonce' === $threw->getMessage(), 'ajax: bad nonce rejected before anything else' );
		$GLOBALS['nonce_valid'] = true;

		// Already active -> success with redirect target.
		$GLOBALS['ai_active'] = true;
		$payload = null;
		try {
			$hooks_obj->install_advanced_import();
		} catch ( Json_Exit $e ) {
			$payload = $e->payload;
		}
		check( null !== $payload && true === $payload['success'] && false !== strpos( $payload['data']['redirect'], 'advanced-import' ), 'ajax: already-active returns success + redirect' );

		// Not installed + API error -> JSON error, no fatal.
		$GLOBALS['ai_active'] = false;
		$GLOBALS['can_install'] = true;
		$payload = null;
		try {
			$hooks_obj->install_advanced_import();
		} catch ( Json_Exit $e ) {
			$payload = $e->payload;
		} catch ( Throwable $e ) {
			$payload = array( 'threw' => get_class( $e ) . ': ' . $e->getMessage() );
		}
		check( null !== $payload && false === ( $payload['success'] ?? true ), 'ajax: wp.org API error -> JSON error (no fatal)' );
	}
);

// --- Demo import screen output ---
run_case(
	'demo-screen',
	function () {
		$hooks_obj = acme_demo_setup_hooks();
		ob_start();
		$hooks_obj->demo_import_screen();
		$html = ob_get_clean();
		check( false !== strpos( $html, 'alt="AcmeBlog"' ), 'screen: screenshot alt attribute actually output (esc_attr echo fix)' );
		check( false !== strpos( $html, 'ads-gsm-btn' ), 'screen: get-started button present' );
	}
);

// --- Metadata sync ---
run_case(
	'metadata',
	function () use ( $root ) {
		$main   = file_get_contents( $root . '/acme-demo-setup.php' );
		$readme = file_get_contents( $root . '/readme.txt' );
		$header = preg_match( '/^ \* Version:\s+(\S+)/m', $main, $m ) ? $m[1] : '';
		$stable = preg_match( '/^Stable tag: (.+)$/m', $readme, $m ) ? trim( $m[1] ) : '';
		$section = substr( $readme, strpos( $readme, '== Changelog ==' ) );
		$latest  = preg_match( '/^= ([0-9]+\.[0-9]+\.[0-9]+)[^\n]*=$/m', $section, $m ) ? $m[1] : '';
		check( '2.1.3' === $header, "metadata: header 2.1.3 (got $header)" );
		check( defined( 'ACME_DEMO_SETUP_VERSION' ) && '2.1.3' === ACME_DEMO_SETUP_VERSION, 'metadata: constant matches header' );
		check( $stable === $header, 'metadata: Stable tag matches header' );
		check( $latest === $header, 'metadata: newest changelog entry matches header' );
		check( preg_match( '/^Requires PHP: 7\.2$/m', $readme ) === 1, 'metadata: readme Requires PHP 7.2' );
		check( preg_match( '/^Requires at least: 6\.5$/m', $readme ) === 1, 'metadata: readme Requires at least 6.5' );
		check( preg_match( '/^Tested up to: 7\.2$/m', $readme ) === 1, 'metadata: readme Tested up to 7.2' );
		check( preg_match( '/^ \* Requires PHP:\s+7\.2$/m', $main ) === 1, 'metadata: header Requires PHP 7.2' );
		check( file_exists( $root . '/LICENSE' ) && false !== strpos( file_get_contents( $root . '/LICENSE' ), 'Version 2, June 1991' ), 'metadata: GPLv2 LICENSE present' );
		$uninstall = file_exists( $root . '/uninstall.php' ) ? file_get_contents( $root . '/uninstall.php' ) : '';
		check( false !== strpos( $uninstall, "delete_option( '__acme_demo_setup_do_redirect' )" ), 'uninstall: deletes redirect option (entire footprint)' );
		foreach ( glob( $root . '/includes/*.php' ) as $inc ) {
			check( false !== strpos( file_get_contents( $inc ), "defined( 'ABSPATH' )" ), 'guards: ' . basename( $inc ) . ' has ABSPATH guard' );
		}
		$js = file_get_contents( $root . '/assets/acme-demo-setup.js' );
		check( false !== strpos( $js, 'response.success' ), 'js: success checked before redirect' );
		check( false === strpos( $js, 'console.log' ), 'js: no console.log' );
		$funcs = file_get_contents( $root . '/includes/functions.php' );
		check( false === strpos( $funcs, 'http://www.demo.acmethemes.com' ) && false === strpos( $funcs, 'http://demo.acmethemes.com' ), 'data: no http demo hosts remain' );
		$pot = file_exists( $root . '/languages/acme-demo-setup.pot' ) ? file_get_contents( $root . '/languages/acme-demo-setup.pot' ) : '';
		check( false !== strpos( $pot, 'Project-Id-Version: Acme Demo Setup 2.1.3' ), 'metadata: POT regenerated for 2.1.3' );
	}
);

echo "\n$checks checks, " . count( $failures ) . " failures\n";
if ( $failures ) {
	echo "FAILED:\n - " . implode( "\n - ", $failures ) . "\n";
	exit( 1 );
}
echo "ALL TESTS PASSED\n";
