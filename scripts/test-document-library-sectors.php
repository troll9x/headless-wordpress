<?php
// Isolated contract checks: no WordPress installation or database writes.
$hooks = $routes = $terms = $options = $post_terms = $writes = [];
$post_meta = [];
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
function get_taxonomy($name) { return (object) ['cap' => (object) ['assign_terms' => 'edit_posts', 'manage_terms' => 'manage_categories']]; }
function get_option($name) { return $GLOBALS['options'][$name] ?? false; }
function update_option($name, $value, $autoload = null) { $GLOBALS['options'][$name] = $value; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function sanitize_title($value) { return strtolower(trim($value)); }
function sanitize_text_field($value) { return trim($value); }
function sanitize_key($value) { return $value; }
if (!function_exists('mb_substr')) { function mb_substr($value, $start, $length) { return substr($value, $start, $length); } }
function wp_unslash($value) { return $value; }
function metadata_exists($type, $id, $key) { return isset($GLOBALS['post_meta'][$id][$key]); }
function get_post_meta($id, $key, $single) { return $GLOBALS['post_meta'][$id][$key] ?? ''; }
function update_post_meta($id, $key, $value) { $GLOBALS['post_meta'][$id][$key] = $value; }
function absint($value) { return abs((int) $value); }
function wp_verify_nonce($value, $action) { return $value === 'valid'; }
function wp_is_post_revision($id) { return false; }
function is_admin() { return true; }
function rest_ensure_response($data) { return $data; }
function get_term_by($field, $value, $taxonomy) {
    foreach ($GLOBALS['terms'] as $term) if ($term->taxonomy === $taxonomy && $term->$field === $value) return $term;
    return false;
}
function get_term($id, $taxonomy) {
    $term = $GLOBALS['terms'][$id] ?? null;
    return $term && $term->taxonomy === $taxonomy ? $term : false;
}
function term_exists($name, $taxonomy, $parent) {
    foreach ($GLOBALS['terms'] as $term) {
        if ($term->name === $name && $term->taxonomy === $taxonomy && $term->parent === $parent) return ['term_id' => $term->term_id];
    }
    return null;
}
function wp_insert_term($name, $taxonomy, $args) {
    $id = count($GLOBALS['terms']) + 1;
    $GLOBALS['terms'][$id] = (object) ['term_id' => $id, 'taxonomy' => $taxonomy, 'slug' => $args['slug'] ?? sanitize_title($name), 'name' => $name, 'parent' => $args['parent'] ?? 0, 'count' => 0];
    return ['term_id' => $id];
}
function get_terms($args) {
    // Deliberately return reverse order to catch accidental alphabetic ordering.
    return array_reverse(array_values(array_filter($GLOBALS['terms'], function ($term) use ($args) {
        if ($term->taxonomy !== $args['taxonomy'] || (isset($args['slug']) && !in_array($term->slug, $args['slug'], true)) || (!empty($args['hide_empty']) && !$term->count)) return false;
        if (!isset($args['child_of'])) return true;
        for ($parent = $term->parent; $parent; $parent = $GLOBALS['terms'][$parent]->parent) {
            if ($parent === $args['child_of']) return true;
        }
        return false;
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
    public function __construct(public $args = []) { $GLOBALS['last_query'] = $args; }
    public function get($key) { return $this->args[$key] ?? null; }
    public function set($key, $value) { $this->args[$key] = $value; }
    public function is_main_query() { return true; }
}
function verify($condition, $message) { if (!$condition) throw new RuntimeException($message); }
// The source is a WPCode snippet without PHP tags, evaluated only in this stub process.
eval(file_get_contents(__DIR__ . '/../docs/wordpress/wpcode-document-library.php'));
foreach (['01/12/2026', '20261201', '2026-12-01T00:00:00', '2026-12-01'] as $date) {
    verify(tlu_document_effect_date_iso($date) === '2026-12-01', 'Read CMS and Web18 date formats.');
}
verify(tlu_document_effect_date_iso('31/11/2026') === '', 'Do not roll invalid dates into the following month.');
verify(tlu_document_effect_status('chuacohieuluc', '2026-11-30', '2026-12-01') === 'conhieuluc', 'Past effective dates are active.');
verify(tlu_document_effect_status('chuacohieuluc', '2026-12-01', '2026-12-01') === 'conhieuluc', 'Effective dates are inclusive.');
verify(tlu_document_effect_status('conhieuluc', '2026-12-02', '2026-12-01') === 'chuacohieuluc', 'Future effective dates remain pending.');
verify(tlu_document_effect_status('hethieuluc', '2026-11-30', '2026-12-01') === 'hethieuluc', 'Do not reactivate an expired document.');
verify(tlu_document_effect_status('chuacohieuluc', '', '2026-12-01') === 'chuacohieuluc', 'Missing dates retain the saved status.');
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
$law = term_exists('Luật', 'loai-tai-lieu', $state->term_id)['term_id'];
verify(tlu_document_type_for_terms([$law]) === 'van-ban-nha-nuoc', 'Seed Luật under state documents.');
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
$state_request = ['category' => 'van-ban-nha-nuoc'];
$response = $api(new WP_REST_Request($state_request));
verify(in_array($law, array_column($response['document_types'], 'id'), true), 'Show available subtypes even before documents are assigned.');
verify($last_query['tax_query'][0]['terms'] === [$state->term_id] && $last_query['tax_query'][0]['include_children'], 'All types includes parent-only documents and descendants.');
$law_slug = $terms[$law]->slug;
$response = $api(new WP_REST_Request($state_request + [
    'document_type' => $law_slug, 'sector' => 'giao-duc-va-dao-tao', 'q' => '123', 'page' => 2,
]));
verify(!is_wp_error($response), 'Allow combined subtype, sector and keyword filters.');
verify($last_query['tax_query'][0]['terms'] === [$law] && !$last_query['tax_query'][0]['include_children'], 'A selected subtype matches exact assignments.');
verify($last_query['tax_query'][1]['terms'] === ['giao-duc-va-dao-tao'] && $last_query['tlu_library_search'] && $last_query['paged'] === 2 && $last_query['tlu_library_order'], 'Keep sector, search, pagination and issue date ordering when filtering by subtype.');
foreach ([$law_slug, $school->slug, ['child']] as $invalid_type) {
    $error = $api(new WP_REST_Request(['category' => $school->slug, 'document_type' => $invalid_type]));
    verify(is_wp_error($error) && $error->code === 'document_type_invalid' && $error->data['status'] === 400, 'Reject out-of-group, parent and malformed subtype values.');
}
$response = $api(new WP_REST_Request(['category' => 'bieu-mau']));
verify($response['document_types'] === [], 'Groups without subtypes return an empty list.');
$error = $api(new WP_REST_Request(['category' => 'van-ban-truong', 'sector' => 'giao-duc-va-dao-tao']));
verify(is_wp_error($error) && $error->data['status'] === 400, 'Reject a state sector on a school request.');
$error = $api(new WP_REST_Request(['category' => 'van-ban-cua-dang', 'sector' => 'linh-vuc-khac']));
verify(is_wp_error($error), 'Party documents do not accept sector filters.');
$save = $hooks['save_post_tai-lieu'][0];
$_POST = ['tlu_document_sectors_nonce' => 'valid', 'tlu_document_effect_date' => '2026-11-30'];
$post_meta[300]['hieu_luc'] = 'conhieuluc';
$save(300);
verify(get_post_meta(300, 'hieu_luc', true) === 'conhieuluc' && tlu_document_effect_date(300) === '2026-11-30', 'Date edits preserve the existing ACF status while untreated as expired.');
$_POST['tlu_document_expired'] = '1';
$save(300);
verify(get_post_meta(300, 'hieu_luc', true) === 'hethieuluc' && tlu_document_effect_date(300) === '2026-11-30', 'Checking the box expires the document and preserves the date.');
unset($_POST['tlu_document_expired']);
$save(300);
verify(tlu_document_effect_status(get_post_meta(300, 'hieu_luc', true), tlu_document_effect_date(300), '2026-12-01') === 'conhieuluc', 'Unchecking restores automatic status.');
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
$writes = [];
$_POST = [
    'tlu_document_sectors_nonce' => 'valid',
    'tlu_document_type_touched' => '1',
    'tlu_document_type_id' => $child['term_id'],
];
$save(1);
verify($writes === [[1, [$child['term_id']], 'loai-tai-lieu']], 'Selecting a subtype within the same group must preserve sector assignments.');
$writes = [];
$_POST['tlu_document_type_id'] = $law;
$_POST['tlu_document_sector_ids'] = [get_term_by('slug', 'dao-tao-tuyen-sinh', 'linh-vuc-tai-lieu')->term_id];
$save(1);
verify(!$writes, 'Validate sectors against the newly selected subtype before saving either taxonomy.');
$education = get_term_by('slug', 'giao-duc-va-dao-tao', 'linh-vuc-tai-lieu')->term_id;
$_POST['tlu_document_sector_ids'] = [$education];
$save(1);
verify($writes === [[1, [$law], 'loai-tai-lieu'], [1, [$education], 'linh-vuc-tai-lieu']], 'Save a subtype in a new group and its valid sector together.');
$rest_validator = $hooks['rest_pre_insert_tai-lieu'][0];
$error = $rest_validator((object) ['ID' => 1], new WP_REST_Request(['linh-vuc-tai-lieu' => [get_term_by('slug', 'thu-vien', 'linh-vuc-tai-lieu')->term_id]]));
verify(is_wp_error($error), 'REST writes must also enforce the scope.');
echo "PASS: 0/8/9/10 choices, ordering, empty terms, descendants, API validation, editor preservation and REST writes.\n";
