<?php
// Exercise the plugin's real functions without booting a WordPress installation.
$source = file_get_contents(dirname(__DIR__) . '/videosow.php');
function load_plugin_function($name) {
    global $source;
    $start = strpos($source, 'function ' . $name . '(');
    $tokens = token_get_all('<?php ' . substr($source, $start));
    array_shift($tokens);
    $code = ''; $depth = 0; $opened = false;
    foreach ($tokens as $token) {
        if (is_array($token)) { $code .= $token[1]; continue; }
        $code .= $token;
        if ($token === '{') { $opened = true; $depth++; }
        if ($token === '}' && --$depth === 0 && $opened) break;
    }
    eval($code);
}
$options = array();
function get_stylesheet() { return 'test-theme'; }
function get_option($key, $default = false) { global $options; return $options[$key] ?? $default; }
function update_option($key, $value, $autoload = null) { global $options; $options[$key] = $value; }
foreach (array('videosow_theme_map_option_key', 'videosow_get_theme_map', 'videosow_save_theme_map', 'videosow_enable_archive_theme_style') as $name) load_plugin_function($name);
function check($condition, $message) { if (!$condition) throw new Exception($message); }
$previous = array('confidence'=>'high','loop_container'=>'#posts','article_selector'=>'article','theme_slug'=>'test-theme','theme_name'=>'Test Theme');
$matched = videosow_enable_archive_theme_style($previous, array());
check($matched['archive_style_enabled'] === true, 'Reliable scan must enable matching');
check(videosow_get_theme_map()['archive_style_enabled'] === true, 'Matching must persist');
check(videosow_enable_archive_theme_style(array('confidence'=>'low'), $matched) === false, 'Unreliable scan must not apply styling');
check(videosow_get_theme_map()['loop_container'] === '#posts', 'Failed scan must preserve previous map');
check(videosow_enable_archive_theme_style(array('confidence'=>'high','article_selector'=>'article'), $matched) === false, 'Missing loop must not apply styling');
videosow_save_theme_map($previous);
check(videosow_get_theme_map()['archive_style_enabled'] === true, 'Diagnostic rescan must preserve matching');
if (empty($argv[1])) { echo "PASS: reliable scan, persistence, low-confidence fallback, missing-loop fallback, rescan preservation\n"; exit; }
// Render actual archive output into an isolated browser fixture.
function is_post_type_archive($type) { return true; }
function videosow_get_sermon_importer_config() { return array('archiveToolbarEnabled'=>true,'archiveShowSearch'=>true,'archiveShowSort'=>true,'archiveShowTags'=>true,'archiveLayout'=>'magazine-2'); }
function get_terms($args) { return array((object)array('name'=>'Tutorials')); }
function is_wp_error($value) { return false; }
function wp_json_encode($value) { return json_encode($value); }
function esc_attr($value) { return htmlspecialchars((string)$value, ENT_QUOTES); }
function esc_html($value) { return htmlspecialchars((string)$value, ENT_QUOTES); }
class WP_Query { public $posts = array(1,2,3); function __construct($args) {} }
function wp_get_object_terms($pid,$tax,$args) { return array('Tutorials'); }
function get_post_thumbnail_id($pid) { return 0; }
function get_post_time($format,$gmt,$pid) { return $format === 'U' ? 10000-$pid : '2026-12-18'; }
function get_post_meta($pid,$key,$single) { return 10; }
function get_the_title($pid) { return 'Example article ' . $pid; }
function get_permalink($pid) { return '#article-' . $pid; }
function get_the_date($format,$pid) { return 'December 18, 2026'; }
function get_post_field($field,$pid) { return 'A helpful example article summary.'; }
function wp_strip_all_tags($value) { return strip_tags($value); }
load_plugin_function('videosow_sermon_archive_toolbar');
load_plugin_function('videosow_sermon_archive_toolbar_js');
ob_start();
echo '<!doctype html><html><head><style>body{font:18px Arial;margin:40px;color:#234054}main{max-width:1400px;margin:auto}#posts{display:grid;gap:36px}article{background:#f8f6f0;border-radius:6px}article h2{font:700 26px Georgia;color:#325d74}article p{font:18px/1.7 Arial;color:#234054}.kp-search input{max-width:700px;border-radius:40px}.kp-sort select{border:1px solid #ccc;padding:20px;background:white}.kp-sort label{margin-bottom:20px}</style></head><body class="post-type-archive-videosow_video"><header>Site navigation</header><main><h1>Video archive</h1><div id="posts">';
foreach (array(1,2,3) as $id) echo '<article id="post-'.$id.'"><h2 class="entry-title"><a href="#article-'.$id.'">Example article '.$id.'</a></h2><div class="entry-summary"><p>A helpful example article summary.</p></div></article>';
echo '</div></main><footer>Site footer</footer>';
videosow_sermon_archive_toolbar();
videosow_sermon_archive_toolbar_js();
echo '</body></html>';
file_put_contents($argv[1], ob_get_clean());
