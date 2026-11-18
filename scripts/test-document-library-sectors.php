<?php
// Isolated contract checks: no WordPress installation or database writes.
$hooks = $routes = $terms = $options = $post_terms = $writes = [];
function add_action($name, $callback, $priority = 10, $args = 1) { $GLOBALS['hooks'][$name][] = $callback; }
function add_filter($name, $callback, $priority = 10, $args = 1) { add_action($name, $callback, $priority, $args); }
function remove_filter($name, $callback, $priority = 10) {
    foreach ($GLOBALS['hooks'][$name] ?? [] as $key => $registered) {
        if ($registered === $callback) unset($GLOBALS['hooks'][$name][$key]);
    }
}
function run_hook($name, ...$args) { foreach ($GLOBALS['hooks'][$name] ?? [] as $callback) $callback(...$args); }
function register_rest_route($namespace, $route, $args) { $GLOBALS['routes'][$route] = $args['callback']; }
function current_user_can(...$args) { return true; }
function taxonomy_exists($name) { return true; }
function get_option($name) { return $GLOBALS['options'][$name] ?? false; }
function update_option($name, $value, $autoload = null) { $GLOBALS['options'][$name] = $value; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function sanitize_title($value) { return strtolower(trim($value)); }
function sanitize_text_field($value) { return trim($value); }
function sanitize_key($value) { return $value; }
if (!function_exists('mb_substr')) { function mb_substr($value, $start, $length) { return substr($value, $start, $length); } }
function wp_unslash($value) { return $value; }
function absint($value) { return abs((int) $value); }
function wp_verify_nonce($value, $action) { return $value === 'valid'; }
function wp_is_post_revision($id) { return false; }
function is_admin() { return true; }
function rest_ensure_response($data) { return $data; }
function get_term_by($field, $value, $taxonomy) {
    foreach ($GLOBALS['terms'] as $term) if ($term->taxonomy === $taxonomy && $term->$field === $value) return $term;
    return false;
}
function get_term($id, $taxonomy) { return $GLOBALS['terms'][$id] ?? false; }
function wp_insert_term($name, $taxonomy, $args) {
    $id = count($GLOBALS['terms']) + 1;
    $GLOBALS['terms'][$id] = (object) ['term_id' => $id, 'taxonomy' => $taxonomy, 'slug' => $args['slug'], 'name' => $name, 'parent' => 0, 'count' => 0];
    return ['term_id' => $id];
}
function get_terms($args) {
    // Deliberately return reverse order to catch accidental alphabetic ordering.
    return array_reverse(array_values(array_filter($GLOBALS['terms'], function ($term) use ($args) {
        return $term->taxonomy === $args['taxonomy'] && (!isset($args['slug']) || in_array($term->slug, $args['slug'], true)) && (empty($args['hide_empty']) || $term->count > 0);
    })));
}
function wp_get_post_terms($id, $taxonomy, $args = []) { return $GLOBALS['post_terms'][$id][$taxonomy] ?? []; }
function wp_set_object_terms($id, $selected, $taxonomy, $append = false) { $GLOBALS['writes'][] = [$id, $selected, $taxonomy]; }
class WP_Error {
    public function __construct(public $code, public $message, public $data) {}
}
class WP_REST_Request implements ArrayAccess {
    public function __construct(private array $params) {}
    public function get_param($key) { return $this->params[$key] ?? null; }
    public function offsetExists(mixed $offset): bool { return isset($this->params[$offset]); }
    public function offsetGet(mixed $offset): mixed { return $this->get_param($offset); }
    public function offsetSet(mixed $offset, mixed $value): void { $this->params[$offset] = $value; }
    public function offsetUnset(mixed $offset): void { unset($this->params[$offset]); }
}
class WP_Query {
    public $posts = [], $found_posts = 0, $max_num_pages = 0;
    public function __construct(public $args = []) {}
    public function get($key) { return $this->args[$key] ?? null; }
    public function set($key, $value) { $this->args[$key] = $value; }
    public function is_main_query() { return true; }
}
function verify($condition, $message) { if (!$condition) throw new RuntimeException($message); }
// The source is a WPCode snippet without PHP tags, evaluated only in this stub process.
eval(file_get_contents(__DIR__ . '/../docs/wordpress/wpcode-document-library.php'));
$rules = tlu_document_sector_rules();
foreach (tlu_document_type_labels() as $slug => $name) wp_insert_term($name, 'loai-tai-lieu', ['slug' => $slug]);
run_hook('admin_init');
$term_count = count($terms);
run_hook('admin_init');
verify(count($terms) === $term_count, 'Seeding must be idempotent.');
foreach (['van-ban-cua-dang' => 0, 'van-ban-nha-nuoc' => 8, 'van-ban-truong' => 9, 'bieu-mau' => 10] as $category => $count) {
    $choices = tlu_document_sector_choices($category);
    verify(count($choices) === $count, "Wrong choice count for $category, including unused terms.");
    verify(array_column($choices, 'slug') === array_keys($rules[$category]), "Wrong ordering or scope for $category.");
}
verify(!isset($rules['van-ban-truong']['thu-vien']) && isset($rules['bieu-mau']['thu-vien']), 'Library is specific to forms.');
verify(isset($rules['van-ban-nha-nuoc']['quan-li-tai-chinh-va-tai-san']) && !isset($rules['van-ban-truong']['quan-li-tai-chinh-va-tai-san']), 'State and school finance categories must stay distinct.');
$school = get_term_by('slug', 'van-ban-truong', 'loai-tai-lieu');
$state = get_term_by('slug', 'van-ban-nha-nuoc', 'loai-tai-lieu');
$child = wp_insert_term('Child', 'loai-tai-lieu', ['slug' => 'child']);
$terms[$child['term_id']]->parent = $school->term_id;
verify(tlu_document_type_for_terms([$child['term_id']]) === 'van-ban-truong', 'Resolve descendants.');
verify(tlu_document_type_for_terms([$school->term_id, $state->term_id]) === '', 'Reject ambiguous document types.');
run_hook('rest_api_init');
$api = $routes['/document-library'];
foreach (array_keys($rules) as $category) {
    $response = $api(new WP_REST_Request(['category' => $category]));
    verify(!is_wp_error($response), 'Valid category must remain available.');
    verify(array_column($response['sectors'], 'slug') === array_keys($rules[$category]), 'API must use shared scopes.');
}
$error = $api(new WP_REST_Request(['category' => 'van-ban-truong', 'sector' => 'giao-duc-va-dao-tao']));
verify(is_wp_error($error) && $error->data['status'] === 400, 'Reject a state sector on a school request.');
$error = $api(new WP_REST_Request(['category' => 'van-ban-cua-dang', 'sector' => 'linh-vuc-khac']));
verify(is_wp_error($error), 'Party documents do not accept sector filters.');
$save = $hooks['save_post_tai-lieu'][0];
$post_terms[1]['loai-tai-lieu'] = [$school->term_id];
$_POST = ['tlu_document_sectors_nonce' => 'valid', 'tlu_document_sectors_touched' => '0'];
$save(1);
verify(!$writes, 'Normal edits must preserve legacy classifications.');
$_POST['tlu_document_sectors_touched'] = '1';
$_POST['tlu_document_sector_ids'] = [get_term_by('slug', 'giao-duc-va-dao-tao', 'linh-vuc-tai-lieu')->term_id];
$save(1);
verify(!$writes, 'Invalid selections must preserve existing classifications.');
$_POST['tlu_document_sector_ids'] = [get_term_by('slug', 'dao-tao-tuyen-sinh', 'linh-vuc-tai-lieu')->term_id];
$save(1);
verify(count($writes) === 1, 'Valid editor selections must save.');
$rest_validator = $hooks['rest_pre_insert_tai-lieu'][0];
$error = $rest_validator((object) ['ID' => 1], new WP_REST_Request(['linh-vuc-tai-lieu' => [get_term_by('slug', 'thu-vien', 'linh-vuc-tai-lieu')->term_id]]));
verify(is_wp_error($error), 'REST writes must also enforce the scope.');
echo "PASS: 0/8/9/10 choices, ordering, empty terms, descendants, API validation, editor preservation and REST writes.\n";
