// WPCode PHP snippet. Paste without an opening PHP tag.
// Adds an editable document-sector taxonomy, a read-only library API and an
// idempotent admin migration of Web18 source-sector metadata.
// Sector choices are shared by the REST API and the WordPress editor.

function tlu_document_sector_rules() {
    $school = [
        'dao-tao-tuyen-sinh' => 'Đào tạo & Tuyển sinh',
        'khcn-htqt' => 'KHCN & HTQT',
        'hanh-chinh-quan-tri' => 'Hành chính & Quản trị',
        'to-chuc-bo-may-cong-tac-can-bo' => 'Tổ chức bộ máy & Công tác cán bộ',
        'kiem-tra-noi-bo-phap-che' => 'Kiểm tra nội bộ - Pháp chế',
        'quan-li-tai-chinh-tai-san' => 'Quản lí tài chính - Tài sản',
        'khao-thi-va-dam-bao-chat-luong' => 'Khảo thí và Đảm bảo chất lượng',
        'cong-tac-sinh-vien' => 'Công tác sinh viên',
        'linh-vuc-khac' => 'Lĩnh vực khác',
    ];
    // Keep the requested ordering, including Library after Science for forms.
    $forms = array_slice($school, 0, 2, true)
        + ['thu-vien' => 'Thư viện'] + array_slice($school, 2, null, true);
    return [
        'van-ban-cua-dang' => [],
        'van-ban-nha-nuoc' => [
            'giao-duc-va-dao-tao' => 'Giáo dục và Đào tạo',
            'noi-chinh-va-phap-luat' => 'Nội chính và Pháp luật',
            'xay-dung-giao-thong-va-moi-truong' => 'Xây dựng, giao thông và môi trường',
            'che-do-chinh-sach-va-cong-tac-can-bo' => 'Chế độ chính sách và Công tác cán bộ',
            'khoa-hoc-cong-nghe-cds-va-htqt' => 'Khoa học công nghê, CĐS và HTQT',
            'quan-li-tai-chinh-va-tai-san' => 'Quản lí tài chính và tài sản',
            'to-chuc-bo-may-hanh-chinh' => 'Tổ chức bộ máy - Hành chính',
            'linh-vuc-khac' => 'Lĩnh vực khác',
        ],
        'van-ban-truong' => $school,
        'bieu-mau' => $forms,
    ];
}

function tlu_document_type_labels() {
    return [
        'van-ban-cua-dang' => 'Văn bản của Đảng',
        'van-ban-nha-nuoc' => 'Văn bản nhà nước',
        'van-ban-truong' => 'Văn bản trường',
        'bieu-mau' => 'Biểu mẫu',
    ];
}

// Create the legacy choices once, beneath the existing top-level document groups.
add_action('admin_init', function () {
    if (get_option('tlu_document_type_schema') === '1') return;
    $taxonomy = get_taxonomy('loai-tai-lieu');
    if (!$taxonomy || !current_user_can($taxonomy->cap->manage_terms)) return;

    $groups = [
        'van-ban-cua-dang' => ['Hiến pháp, Luật, Nghị quyết'],
        'van-ban-nha-nuoc' => [
            'Công văn', 'Luật', 'Hiến pháp', 'Pháp lệnh, Sắc lệnh', 'Nghị quyết',
            'Nghị định', 'Quyết định', 'Thông tư, Thông tư liên tịch', 'Văn bản khác', 'Thông báo',
        ],
    ];
    foreach ($groups as $slug => $names) {
        $parent = get_term_by('slug', $slug, 'loai-tai-lieu');
        if (!$parent) return;
        foreach ($names as $name) {
            if (term_exists($name, 'loai-tai-lieu', (int) $parent->term_id)) continue;
            if (is_wp_error(wp_insert_term($name, 'loai-tai-lieu', ['parent' => (int) $parent->term_id]))) return;
        }
    }
    update_option('tlu_document_type_schema', '1', false);
});

function tlu_document_sector_choices($category) {
    $rules = tlu_document_sector_rules();
    if (empty($rules[$category])) return [];
    $terms = get_terms([
        'taxonomy' => 'linh-vuc-tai-lieu', 'hide_empty' => false,
        'slug' => array_keys($rules[$category]),
    ]);
    if (is_wp_error($terms)) return [];
    $by_slug = [];
    foreach ($terms as $term) $by_slug[$term->slug] = $term;
    $choices = [];
    foreach ($rules[$category] as $slug => $name) {
        if (!isset($by_slug[$slug])) continue;
        $term = $by_slug[$slug];
        $choices[] = ['id' => (int) $term->term_id, 'slug' => $slug, 'name' => $name, 'count' => (int) $term->count];
    }
    return $choices;
}

// Resolve nested document categories to exactly one of the four document types.
function tlu_document_type_for_terms($term_ids) {
    $types = [];
    $rules = tlu_document_sector_rules();
    foreach ((array) $term_ids as $id) {
        $visited = [];
        while ($id && !isset($visited[$id])) {
            $visited[$id] = true;
            $term = get_term((int) $id, 'loai-tai-lieu');
            if (is_wp_error($term) || !$term) break;
            if (isset($rules[$term->slug])) {
                $types[$term->slug] = true;
                break;
            }
            $id = $term->parent;
        }
    }
    return count($types) === 1 ? (string) key($types) : '';
}

function tlu_document_subtype_terms($parent_id) {
    return get_terms([
        'taxonomy' => 'loai-tai-lieu',
        'child_of' => (int) $parent_id,
        'hide_empty' => false,
        'orderby' => 'name',
        'order' => 'ASC',
    ]);
}

add_action('init', function () {
    register_taxonomy('linh-vuc-tai-lieu', ['tai-lieu'], [
        'labels' => [
            'name' => 'Lĩnh vực tài liệu',
            'singular_name' => 'Lĩnh vực',
            'search_items' => 'Tìm lĩnh vực',
            'all_items' => 'Tất cả lĩnh vực',
            'edit_item' => 'Sửa lĩnh vực',
            'add_new_item' => 'Thêm lĩnh vực',
        ],
        'public' => true,
        'show_ui' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'hierarchical' => true,
        'rewrite' => false,
    ]);
}, 20);

add_filter('acf/load_field/name=hieu_luc', function ($field) {
    $field['choices']['chuacohieuluc'] = 'Chưa có hiệu lực';
    return $field;
});

add_filter('acf/prepare_field/key=field_6ad81c9cdea39', function ($field) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    return $screen && $screen->base === 'post' && $screen->post_type === 'tai-lieu' ? false : $field;
});

// Add missing choices once. Existing terms and document assignments are preserved.
add_action('admin_init', function () {
    if (!current_user_can('manage_categories') || get_option('tlu_document_sector_schema') === '20261118-v1') return;
    if (!taxonomy_exists('linh-vuc-tai-lieu')) return;
    foreach (tlu_document_sector_rules() as $choices) {
        foreach ($choices as $slug => $name) {
            if (get_term_by('slug', $slug, 'linh-vuc-tai-lieu')) continue;
            $created = wp_insert_term($name, 'linh-vuc-tai-lieu', ['slug' => $slug]);
            if (is_wp_error($created)) return; // Retry on the next admin request.
        }
    }
    update_option('tlu_document_sector_schema', '20261118-v1', false);
});

function tlu_document_library_file_url($value) {
    if (is_numeric($value)) return wp_get_attachment_url((int) $value) ?: '';
    if (is_array($value)) {
        if (!empty($value['url'])) return esc_url_raw($value['url']);
        if (!empty($value['ID'])) return wp_get_attachment_url((int) $value['ID']) ?: '';
        if (!empty($value['id'])) return wp_get_attachment_url((int) $value['id']) ?: '';
    }
    return is_string($value) && preg_match('~^https?://~i', $value) ? esc_url_raw($value) : '';
}

function tlu_document_library_field($name, $post_id) {
    $value = function_exists('get_field') ? get_field($name, $post_id) : null;
    return $value !== null && $value !== false ? $value : get_post_meta($post_id, $name, true);
}

function tlu_document_effect_date_iso($value) {
    if (!is_string($value)) return '';
    $value = trim($value);
    if (preg_match('/^(\d{4})-([0-9]{2})-([0-9]{2})(?:[T ].*)?$/D', $value, $parts)
        || preg_match('/^(\d{4})(\d{2})(\d{2})$/D', $value, $parts)) {
        [, $year, $month, $day] = $parts;
    } elseif (preg_match('~^(\d{2})/(\d{2})/(\d{4})$~D', $value, $parts)) {
        [, $day, $month, $year] = $parts;
    } else {
        return '';
    }
    return checkdate((int) $month, (int) $day, (int) $year) ? "$year-$month-$day" : '';
}

function tlu_document_effect_date($post_id) {
    if (metadata_exists('post', $post_id, '_tlu_document_effect_date')) {
        return tlu_document_effect_date_iso(get_post_meta($post_id, '_tlu_document_effect_date', true));
    }
    foreach (['ngay_co_hieu_luc', 'ngay_hieu_luc', '_web18_effect_date'] as $key) {
        $date = tlu_document_effect_date_iso(get_post_meta($post_id, $key, true));
        if ($date !== '') return $date;
    }
    return '';
}

function tlu_document_effect_status($saved_status, $effective_date, $today) {
    // An explicit expiration takes priority over the start date.
    if ($saved_status === 'hethieuluc' || $effective_date === '') return $saved_status;
    return $effective_date > $today ? 'chuacohieuluc' : 'conhieuluc';
}

function tlu_document_library_row($post) {
    $id = $post->ID;
    $files = [];
    $repeater = tlu_document_library_field('tai_len_tai_lieu', $id);
    if (is_array($repeater)) {
        foreach ($repeater as $file_row) {
            if (!is_array($file_row)) continue;
            $url = tlu_document_library_file_url($file_row['tai_lieu'] ?? null);
            if ($url) $files[] = [
                'url' => $url,
                'title' => sanitize_text_field((string) ($file_row['ky_hieu'] ?? basename(wp_parse_url($url, PHP_URL_PATH) ?: ''))),
            ];
        }
    }
    $date = (string) tlu_document_library_field('ngay_ban_hanh', $id);
    $effective_date = tlu_document_effect_date($id);
    $saved_status = sanitize_key((string) tlu_document_library_field('hieu_luc', $id));
    $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    $sectors = wp_get_post_terms($id, 'linh-vuc-tai-lieu', ['fields' => 'all']);
    return [
        'id' => $id,
        'slug' => $post->post_name,
        'title' => get_the_title($id),
        'symbol' => sanitize_text_field((string) tlu_document_library_field('ky_hieu', $id)),
        'issued_date' => $date,
        'effective_date' => $effective_date,
        'effect_status' => tlu_document_effect_status($saved_status, $effective_date, $today),
        'sectors' => is_wp_error($sectors) ? [] : array_map(function ($term) {
            return ['id' => $term->term_id, 'slug' => $term->slug, 'name' => html_entity_decode($term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8')];
        }, $sectors),
        'files' => $files,
        'detail_url' => '/tai-lieu/' . rawurlencode($post->post_name),
    ];
}

add_action('rest_api_init', function () {
    register_rest_route('headless/v1', '/document-library/item/(?P<slug>[a-z0-9-]+)', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $request) {
            $post = get_page_by_path(sanitize_title($request['slug']), OBJECT, 'tai-lieu');
            if (!$post || $post->post_status !== 'publish') return new WP_Error('document_missing', 'Document not found.', ['status' => 404]);
            return rest_ensure_response(tlu_document_library_row($post));
        },
    ]);
    register_rest_route('headless/v1', '/document-library', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $request) {
            $category = sanitize_title((string) ($request->get_param('category') ?: 'van-ban-truong'));
            $sector = sanitize_title((string) $request->get_param('sector'));
            $query_text = sanitize_text_field((string) $request->get_param('q'));
            $query_text = mb_substr($query_text, 0, 100);
            $page = max(1, min(1000, (int) ($request->get_param('page') ?: 1)));
            $per_page = max(1, min(50, (int) ($request->get_param('per_page') ?: 20)));
            $rules = tlu_document_sector_rules();
            if (!isset($rules[$category])) return new WP_Error('document_category_invalid', 'Loại văn bản không hợp lệ.', ['status' => 400]);
            if ($sector && !isset($rules[$category][$sector])) {
                return new WP_Error('document_sector_invalid', 'Lĩnh vực không thuộc loại văn bản đã chọn.', ['status' => 400]);
            }
            $category_term = get_term_by('slug', $category, 'loai-tai-lieu');
            if (!$category_term) return new WP_Error('document_category_missing', 'Document category not found.', ['status' => 404]);
            $subtypes = tlu_document_subtype_terms($category_term->term_id);
            if (is_wp_error($subtypes)) return $subtypes;

            $requested_type = $request->get_param('document_type');
            $filter_term_id = (int) $category_term->term_id;
            $include_children = true;
            if ($requested_type !== null && $requested_type !== '') {
                $slug = is_string($requested_type) ? sanitize_title($requested_type) : '';
                $subtypes_by_slug = array_column($subtypes, null, 'slug');
                if (!isset($subtypes_by_slug[$slug])) {
                    return new WP_Error('document_type_invalid', 'Loại văn bản không thuộc nhóm đã chọn.', ['status' => 400]);
                }
                $filter_term_id = (int) $subtypes_by_slug[$slug]->term_id;
                $include_children = false;
            }
            $tax_query = [[
                'taxonomy' => 'loai-tai-lieu', 'field' => 'term_id',
                'terms' => [$filter_term_id], 'include_children' => $include_children,
            ]];
            if ($sector) $tax_query[] = [
                'taxonomy' => 'linh-vuc-tai-lieu', 'field' => 'slug', 'terms' => [$sector], 'include_children' => false,
            ];
            $args = [
                'post_type' => 'tai-lieu', 'post_status' => 'publish',
                'posts_per_page' => $per_page, 'paged' => $page,
                'tax_query' => $tax_query,
                'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
                'suppress_filters' => false,
                'tlu_library_order' => true,
            ];
            $order_filter = function ($clauses, $wp_query) {
                if (!$wp_query->get('tlu_library_order')) return $clauses;
                global $wpdb;
                $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} tlu_issue ON tlu_issue.post_id = {$wpdb->posts}.ID AND tlu_issue.meta_key = 'ngay_ban_hanh'";
                $clauses['orderby'] = "CASE WHEN tlu_issue.meta_value REGEXP '^[0-9]{8}$' THEN 0 ELSE 1 END ASC, tlu_issue.meta_value DESC, {$wpdb->posts}.ID DESC";
                return $clauses;
            };
            add_filter('posts_clauses', $order_filter, 10, 2);
            // The source symbol is an ACF scalar, so include it in keyword search.
            if ($query_text !== '') {
                $search_filter = function ($search, $wp_query) use ($query_text) {
                    if (!$wp_query->get('tlu_library_search')) return $search;
                    global $wpdb;
                    $like = '%' . $wpdb->esc_like($query_text) . '%';
                    return $wpdb->prepare(
                        " AND ({$wpdb->posts}.post_title LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} dm WHERE dm.post_id = {$wpdb->posts}.ID AND dm.meta_key = 'ky_hieu' AND dm.meta_value LIKE %s))",
                        $like, $like
                    );
                };
                add_filter('posts_search', $search_filter, 10, 2);
                $args['tlu_library_search'] = true;
            }
            $posts = new WP_Query($args);
            if (isset($search_filter)) remove_filter('posts_search', $search_filter, 10);
            remove_filter('posts_clauses', $order_filter, 10);
            return rest_ensure_response([
                'category' => ['id' => $category_term->term_id, 'slug' => $category_term->slug, 'name' => $category_term->name],
                'items' => array_map('tlu_document_library_row', $posts->posts),
                'total' => (int) $posts->found_posts,
                'page' => $page,
                'per_page' => $per_page,
                'pages' => (int) $posts->max_num_pages,
                'sectors' => tlu_document_sector_choices($category),
                'document_types' => array_map(function ($term) {
                    return [
                        'id' => (int) $term->term_id,
                        'slug' => $term->slug,
                        'name' => html_entity_decode($term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    ];
                }, $subtypes),
            ]);
        },
    ]);
});

add_action('wp_ajax_tlu_document_sector_backfill', function () {
    if (!current_user_can('manage_options')) wp_send_json_error('Forbidden', 403);
    check_ajax_referer('tlu_document_sector_backfill');
    $after = max(0, (int) ($_POST['after'] ?? 0));
    $posts = get_posts([
        'post_type' => 'tai-lieu', 'post_status' => 'any',
        'posts_per_page' => 40, 'orderby' => 'ID', 'order' => 'ASC',
        'meta_key' => '_web18_source_sector',
        'suppress_filters' => false,
        'fields' => 'ids',
        'tlu_after_id' => $after,
    ]);
    // posts_where is scoped to this one query to avoid a large offset scan.
    $changed = 0;
    $last = $after;
    foreach ($posts as $id) {
        $id = (int) $id;
        $last = max($last, $id);
        $name = trim((string) get_post_meta($id, '_web18_source_sector', true));
        if ($name === '') continue;
        $types = wp_get_post_terms($id, 'loai-tai-lieu', ['fields' => 'ids']);
        $type = is_wp_error($types) ? '' : tlu_document_type_for_terms($types);
        $rules = tlu_document_sector_rules();
        if (!isset($rules[$type][sanitize_title($name)])) continue;
        $current = wp_get_post_terms($id, 'linh-vuc-tai-lieu', ['fields' => 'ids']);
        if (is_wp_error($current) || $current) continue; // Preserve editor-managed classifications.
        $term = term_exists($name, 'linh-vuc-tai-lieu');
        if (!$term) $term = wp_insert_term($name, 'linh-vuc-tai-lieu');
        if (is_wp_error($term)) continue;
        $term_id = (int) (is_array($term) ? $term['term_id'] : $term);
        wp_set_object_terms($id, [$term_id], 'linh-vuc-tai-lieu');
        $changed++;
    }
    wp_send_json_success(['after' => $last, 'scanned' => count($posts), 'changed' => $changed, 'done' => count($posts) < 40]);
});

add_filter('posts_where', function ($where, $query) {
    if (!$query->get('tlu_after_id')) return $where;
    global $wpdb;
    return $where . $wpdb->prepare(" AND {$wpdb->posts}.ID > %d", (int) $query->get('tlu_after_id'));
}, 10, 2);

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=tai-lieu', 'Đồng bộ lĩnh vực Web18', 'Đồng bộ lĩnh vực', 'manage_options', 'tlu-document-sectors', function () {
        $nonce = wp_create_nonce('tlu_document_sector_backfill');
        echo '<div class="wrap"><h1>Đồng bộ lĩnh vực tài liệu Web18</h1><p>Gắn taxonomy Lĩnh vực từ metadata nguồn. Chạy lại an toàn; không xóa dữ liệu cũ.</p><button class="button button-primary" id="tlu-sector-run">Bắt đầu đồng bộ</button><p id="tlu-sector-status" role="status"></p></div>';
        echo '<script>document.getElementById("tlu-sector-run").onclick=async function(){this.disabled=true;let after=0,scanned=0,changed=0;const status=document.getElementById("tlu-sector-status");try{while(true){const body=new URLSearchParams({action:"tlu_document_sector_backfill",_ajax_nonce:' . wp_json_encode($nonce) . ',after:String(after)});const response=await fetch(ajaxurl,{method:"POST",credentials:"same-origin",body});const result=await response.json();if(!result.success)throw new Error(JSON.stringify(result.data));after=result.data.after;scanned+=result.data.scanned;changed+=result.data.changed;status.textContent=`Đã kiểm tra ${scanned} tài liệu, gắn lĩnh vực cho ${changed}.`;if(result.data.done)break;}status.textContent+= " Hoàn tất.";}catch(error){status.textContent="Lỗi: "+error.message;}finally{this.disabled=false;}};</script>';
    });
});

// Use the classic edit form for the shared type and sector save.
add_filter('use_block_editor_for_post_type', function ($enabled, $post_type) {
    return $post_type === 'tai-lieu' ? false : $enabled;
}, 10, 2);

add_action('add_meta_boxes_tai-lieu', function () {
    remove_meta_box('linh-vuc-tai-lieudiv', 'tai-lieu', 'side');
    remove_meta_box('tagsdiv-linh-vuc-tai-lieu', 'tai-lieu', 'side');
    $taxonomy = get_taxonomy('loai-tai-lieu');
    if ($taxonomy && current_user_can($taxonomy->cap->assign_terms)) {
        remove_meta_box('loai-tai-lieudiv', 'tai-lieu', 'side');
        remove_meta_box('tagsdiv-loai-tai-lieu', 'tai-lieu', 'side');
    }
    add_meta_box('tlu-document-sector-picker', 'Phân loại và hiệu lực', function ($post) use ($taxonomy) {
        wp_nonce_field('tlu_document_sectors_save', 'tlu_document_sectors_nonce');
        $effective_date = tlu_document_effect_date($post->ID);
        $expired = get_post_meta($post->ID, 'hieu_luc', true) === 'hethieuluc';
        echo '<p><label for="tlu-document-effect-date"><strong>Ngày có hiệu lực</strong></label></p>';
        echo '<input type="date" class="widefat" id="tlu-document-effect-date" name="tlu_document_effect_date" value="' . esc_attr($effective_date) . '">';
        echo '<p><label><input type="checkbox" name="tlu_document_expired" value="1"' . checked($expired, true, false) . '> Đánh dấu hết hiệu lực</label></p>';
        echo '<p class="description">Nếu bỏ tích, website tính hiệu lực theo ngày. Khi bỏ tích một văn bản đã hết hiệu lực, hãy nhập ngày để website tính lại trạng thái.</p>';
        $types = wp_get_post_terms($post->ID, 'loai-tai-lieu', ['fields' => 'ids']);
        $type = is_wp_error($types) ? '' : tlu_document_type_for_terms($types);
        if ($taxonomy && current_user_can($taxonomy->cap->assign_terms)) {
            $options = [];
            foreach (tlu_document_type_labels() as $slug => $label) {
                $root = get_term_by('slug', $slug, 'loai-tai-lieu');
                if (!$root) continue;
                $options[] = $root;
                $children = tlu_document_subtype_terms($root->term_id);
                if (!is_wp_error($children)) $options = array_merge($options, $children);
            }
            $assigned = is_wp_error($types) ? [] : array_map('intval', $types);
            $assigned_options = array_values(array_intersect($assigned, array_map('intval', array_column($options, 'term_id'))));
            $selected_type = count($assigned_options) === 1 ? $assigned_options[0] : 0;
            echo '<p><label for="tlu-document-type-picker"><strong>Loại văn bản</strong></label></p>';
            echo '<select class="widefat" id="tlu-document-type-picker" name="tlu_document_type_id" data-group="' . esc_attr($type) . '">';
            echo '<option value="">Chọn loại văn bản</option>';
            foreach ($options as $option) {
                $group = tlu_document_type_for_terms([$option->term_id]);
                $prefix = $option->slug === $group ? '' : '— ';
                echo '<option value="' . esc_attr($option->term_id) . '" data-group="' . esc_attr($group) . '"' . selected($selected_type, $option->term_id, false) . '>' . esc_html($prefix . $option->name) . '</option>';
            }
            echo '</select><input type="hidden" name="tlu_document_type_touched" id="tlu-document-type-touched" value="0">';
        }
        $current = wp_get_post_terms($post->ID, 'linh-vuc-tai-lieu');
        $current = is_wp_error($current) ? [] : $current;
        $selected = array_map(function ($term) { return (int) $term->term_id; }, $current);
        $allowed = array_column(tlu_document_sector_choices($type), 'id');
        $legacy = array_filter($current, function ($term) use ($allowed) { return !in_array((int) $term->term_id, $allowed, true); });
        echo '<input type="hidden" name="tlu_document_sectors_touched" id="tlu-document-sectors-touched" value="0">';
        echo '<p><strong>Lĩnh vực văn bản</strong></p><p id="tlu-document-sector-help"></p><div id="tlu-document-sector-options" data-group="' . esc_attr($type) . '" data-selected="' . esc_attr(wp_json_encode($selected)) . '"></div>';
        if ($legacy) {
            echo '<p class="description">Lĩnh vực cũ chưa thuộc bộ lọc của loại này: ' . esc_html(implode(', ', array_map(function ($term) { return $term->name; }, $legacy))) . '. Dữ liệu cũ được giữ cho đến khi bạn thay đổi loại hoặc chọn lại lĩnh vực.</p>';
        }
    }, 'tai-lieu', 'side', 'default');
});

add_action('save_post_tai-lieu', function ($post_id) {
    if (empty($_POST['tlu_document_sectors_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tlu_document_sectors_nonce'])), 'tlu_document_sectors_save')) return;
    if (!current_user_can('edit_post', $post_id) || wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    if (isset($_POST['tlu_document_effect_date']) && is_string($_POST['tlu_document_effect_date'])) {
        $submitted_date = wp_unslash($_POST['tlu_document_effect_date']);
        $date = tlu_document_effect_date_iso($submitted_date);
        // Persist only deliberate changes so an imported date remains the fallback.
        if (($submitted_date === '' || $date === $submitted_date) && $date !== tlu_document_effect_date($post_id)) {
            update_post_meta($post_id, '_tlu_document_effect_date', $date);
        }
        $saved_status = (string) get_post_meta($post_id, 'hieu_luc', true);
        $mark_expired = ($_POST['tlu_document_expired'] ?? '') === '1';
        if ($mark_expired !== ($saved_status === 'hethieuluc')) {
            $status = $mark_expired ? 'hethieuluc' : 'chuacohieuluc';
            if (function_exists('update_field')) {
                update_field('field_6ad81c9cdea39', $status, $post_id);
            } else {
                update_post_meta($post_id, 'hieu_luc', $status);
            }
        }
    }
    $type_changed = ($_POST['tlu_document_type_touched'] ?? '') === '1';
    $sector_changed = ($_POST['tlu_document_sectors_touched'] ?? '') === '1';
    if (!$type_changed && !$sector_changed) return;
    $types = wp_get_post_terms($post_id, 'loai-tai-lieu', ['fields' => 'ids']);
    $type = is_wp_error($types) ? '' : tlu_document_type_for_terms($types);
    $new_type = $type;
    $type_id = 0;
    if ($type_changed) {
        $taxonomy = get_taxonomy('loai-tai-lieu');
        if (!$taxonomy || !current_user_can($taxonomy->cap->assign_terms)) return;
        $type_id = absint($_POST['tlu_document_type_id'] ?? 0);
        $new_type = tlu_document_type_for_terms([$type_id]);
    }
    $save_sectors = $sector_changed || $new_type !== $type;
    $selected = array_values(array_unique(array_map('absint', (array) ($_POST['tlu_document_sector_ids'] ?? []))));
    $allowed = array_column(tlu_document_sector_choices($new_type), 'id');
    if (!$new_type || ($save_sectors && array_diff($selected, $allowed))) {
        add_filter('redirect_post_location', function ($url) { return add_query_arg('tlu_sector_error', '1', $url); });
        return;
    }
    if ($type_changed && is_wp_error(wp_set_object_terms($post_id, [$type_id], 'loai-tai-lieu', false))) return;
    if ($save_sectors) wp_set_object_terms($post_id, $selected, 'linh-vuc-tai-lieu', false);
}, 100);

add_action('admin_notices', function () {
    if (empty($_GET['tlu_sector_error'])) return;
    echo '<div class="notice notice-error"><p>Chưa lưu lĩnh vực: hãy chọn đúng một loại văn bản và các lĩnh vực thuộc loại đó. Lĩnh vực cũ được giữ nguyên.</p></div>';
});

add_filter('rest_pre_insert_tai-lieu', function ($post, $request) {
    $selected = $request->get_param('linh-vuc-tai-lieu');
    if ($selected === null || is_wp_error($post)) return $post;
    $types = $request->get_param('loai-tai-lieu');
    if ($types === null) $types = !empty($post->ID) ? wp_get_post_terms($post->ID, 'loai-tai-lieu', ['fields' => 'ids']) : [];
    $type = is_wp_error($types) ? '' : tlu_document_type_for_terms($types);
    $allowed = array_column(tlu_document_sector_choices($type), 'id');
    if (array_diff(array_map('absint', (array) $selected), $allowed)) {
        return new WP_Error('document_sector_invalid', 'Lĩnh vực không thuộc loại văn bản đã chọn.', ['status' => 400]);
    }
    return $post;
}, 10, 2);

// The list screen uses the same type/sector relationship as the document editor.
add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'tai-lieu') return;
    $type = sanitize_title(wp_unslash($_GET['tlu_doc_type'] ?? ''));
    $sector = sanitize_title(wp_unslash($_GET['tlu_doc_sector'] ?? ''));
    $labels = tlu_document_type_labels();
    echo '<label class="screen-reader-text" for="tlu-doc-type">Loại văn bản</label><select id="tlu-doc-type" name="tlu_doc_type"><option value="">Tất cả loại văn bản</option>';
    foreach ($labels as $slug => $label) echo '<option value="' . esc_attr($slug) . '" ' . selected($type, $slug, false) . '>' . esc_html($label) . '</option>';
    echo '</select><label class="screen-reader-text" for="tlu-doc-sector">Lĩnh vực</label><select id="tlu-doc-sector" name="tlu_doc_sector" data-selected="' . esc_attr($sector) . '"><option value="">Tất cả lĩnh vực</option></select>';
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'tai-lieu') return;
    $type = sanitize_title(wp_unslash($_GET['tlu_doc_type'] ?? ''));
    $sector = sanitize_title(wp_unslash($_GET['tlu_doc_sector'] ?? ''));
    $rules = tlu_document_sector_rules();
    if (!isset($rules[$type])) return;
    $filters = [['taxonomy' => 'loai-tai-lieu', 'field' => 'slug', 'terms' => [$type], 'include_children' => true]];
    if ($sector && isset($rules[$type][$sector])) $filters[] = ['taxonomy' => 'linh-vuc-tai-lieu', 'field' => 'slug', 'terms' => [$sector], 'include_children' => false];
    $existing = $query->get('tax_query');
    if ($existing) $filters[] = $existing;
    $query->set('tax_query', array_merge(['relation' => 'AND'], $filters));
});

add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'tai-lieu' || !in_array($screen->base, ['post', 'edit'], true)) return;
    $choices = [];
    foreach (tlu_document_sector_rules() as $type => $_) $choices[$type] = tlu_document_sector_choices($type);
    wp_enqueue_script('jquery-core');
    $config = wp_json_encode(['choices' => $choices]);
    $script = '(function(config) {
  function init() {
    const typeFilter = document.getElementById(\'tlu-doc-type\');
    const sectorFilter = document.getElementById(\'tlu-doc-sector\');
    function updateFilter(initial) {
      const type = typeFilter.value;
      const choices = config.choices[type] || [];
      const selected = initial ? sectorFilter.dataset.selected : \'\';
      sectorFilter.replaceChildren(new Option(type === \'van-ban-cua-dang\' ? \'Không có lĩnh vực\' : \'Tất cả lĩnh vực\', \'\'));
      choices.forEach(item => sectorFilter.add(new Option(item.name, item.slug)));
      sectorFilter.value = choices.some(item => item.slug === selected) ? selected : \'\';
      sectorFilter.disabled = !choices.length;
    }
    if (typeFilter && sectorFilter) { updateFilter(true); typeFilter.addEventListener(\'change\', () => updateFilter(false)); }
    const box = document.getElementById(\'tlu-document-sector-options\');
    if (!box) return;
    const touched = document.getElementById(\'tlu-document-sectors-touched\');
    const help = document.getElementById(\'tlu-document-sector-help\');
    const typePicker = document.getElementById(\'tlu-document-type-picker\');
    const typeTouched = document.getElementById(\'tlu-document-type-touched\');
    const initialType = typePicker?.value;
    let selected = JSON.parse(box.dataset.selected || \'[]\');
    function render(type) {
      const choices = config.choices[type] || [];
      help.textContent = !type ? \'Chọn loại văn bản để xem lĩnh vực.\' : type === \'van-ban-cua-dang\' ? \'Văn bản của Đảng không phân chia lĩnh vực.\' : \'Chỉ hiển thị lĩnh vực thuộc loại văn bản đang chọn.\';
      box.replaceChildren();
      choices.forEach(item => {
        const label = document.createElement(\'label\'); label.style.display = \'block\'; label.style.marginBottom = \'8px\';
        const input = document.createElement(\'input\'); input.type = \'checkbox\'; input.name = \'tlu_document_sector_ids[]\'; input.value = String(item.id); input.checked = selected.includes(item.id);
        input.addEventListener(\'change\', () => {
          selected = input.checked ? [...selected, item.id] : selected.filter(id => id !== item.id);
          touched.value = \'1\';
        });
        label.append(input, document.createTextNode(\' \' + item.name)); box.append(label);
      });
    }
    typePicker?.addEventListener(\'change\', () => {
      typeTouched.value = typePicker.value === initialType ? \'0\' : \'1\';
      render(typePicker.selectedOptions[0]?.dataset.group || \'\');
    });
    render(box.dataset.group);
  }
  if (document.readyState === \'loading\') document.addEventListener(\'DOMContentLoaded\', init); else init();
})(TLU_DOCUMENT_SECTOR_CONFIG);';
    wp_add_inline_script('jquery-core', str_replace('TLU_DOCUMENT_SECTOR_CONFIG', $config, $script));
});
