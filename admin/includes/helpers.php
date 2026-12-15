<?php
/**
 * Universal Helper Functions
 */

function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_url')) {
    function esc_url($url) {
        return filter_var((string)$url, FILTER_SANITIZE_URL);
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die("CSRF validation failed.");
    }
}

function set_flash_message($arg1, $arg2 = 'success') {
    if (in_array($arg1, ['success', 'error', 'info', 'warning'])) {
        $type = $arg1;
        $message = $arg2;
    } else {
        $message = $arg1;
        $type = $arg2;
    }
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function set_flash($arg1, $arg2 = 'success') {
    set_flash_message($arg1, $arg2);
}

function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        $class = $flash['type'] === 'error' ? 'alert-error' : ($flash['type'] === 'success' ? 'alert-success' : 'alert-info');
        return '<div class="admin-alert ' . $class . '">' . htmlspecialchars($flash['message']) . '<button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button></div>';
    }
    return '';
}

function get_user_initials($name) {
    $parts = explode(' ', trim($name));
    $initials = '';
    if (!empty($parts[0])) $initials .= strtoupper(substr($parts[0], 0, 1));
    if (isset($parts[1])) $initials .= strtoupper(substr($parts[1], 0, 1));
    return !empty($initials) ? $initials : 'U';
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/**
 * Dynamic Asset URL Resolver
 * Automatically resolves relative paths (e.g., uploads/2026/09/image.png)
 * to current environment base URL (localhost or live domain)
 */
function get_asset_url($path) {
    if (empty($path)) return '';
    $path = trim((string)$path);
    
    // External URLs not on localhost or admin domain (e.g., WordPress CDN, S3, main site)
    if (preg_match('#^https?://#i', $path)) {
        if (strpos($path, 'distanceeducationschool.com') !== false && strpos($path, 'admin.distanceeducationschool.com') === false) {
            return str_replace(' ', '%20', $path);
        }
        if (strpos($path, 'localhost') === false && strpos($path, 'admin.distanceeducationschool.com') === false) {
            return str_replace(' ', '%20', $path);
        }
    }
    
    // Strip domain and leading paths to extract clean subpath under uploads/
    $clean = preg_replace('#^https?://[^/]+(?:/[^/]+)*/(?:admin/)?uploads/#i', '', $path);
    $clean = preg_replace('#^(?:admin/)?uploads/#i', '', $clean);
    $clean = ltrim($clean, '/');
    
    // Determine admin base URL
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'admin.distanceeducationschool.com';
    
    if (strpos($host, 'localhost') !== false) {
        $base = defined('BASE_URL') ? BASE_URL : ($protocol . $host . '/subdomain_universal_codes/admin');
        if (strpos($base, '/admin') === false) {
            $base = rtrim($base, '/') . '/admin';
        }
    } else {
        $base = 'https://admin.distanceeducationschool.com/admin';
    }
    
    if (strpos($clean, 'assets/') === 0) {
        $final_url = rtrim($base, '/') . '/' . $clean;
    } else {
        $final_url = rtrim($base, '/') . '/uploads/' . $clean;
    }
    
    return str_replace(' ', '%20', $final_url);
}

/**
 * Convert any full URL or mixed path to clean relative path for database storage
 */
function get_relative_asset_path($path) {
    if (empty($path)) return '';
    $path = trim((string)$path);
    if (preg_match('#^https?://#i', $path)) {
        if (strpos($path, 'distanceeducationschool.com') !== false && strpos($path, 'admin.distanceeducationschool.com') === false) {
            return $path; // preserve external CDN URLs
        }
        if (strpos($path, 'localhost') === false && strpos($path, 'admin.distanceeducationschool.com') === false) {
            return $path; // preserve external CDN URLs
        }
    }
    $clean = preg_replace('#^https?://[^/]+(?:/[^/]+)*/(?:admin/)?uploads/#i', '', $path);
    $clean = preg_replace('#^(?:admin/)?uploads/#i', '', $clean);
    $clean = ltrim($clean, '/');
    if (strpos($clean, 'assets/') === 0) {
        return $clean;
    }
    return 'uploads/' . $clean;
}

/**
 * Ensures university_course_mappings has composite UNIQUE key (university_id, course_id, mode)
 * allowing the same course to be mapped in multiple modes (e.g., Online, Distance)
 */
if (!function_exists('sode_ensure_mapping_mode_unique_index')) {
    function sode_ensure_mapping_mode_unique_index(PDO $db) {
        static $migrated = false;
        if ($migrated) return;
        try {
            // 1. Ensure 'mode' column exists in university_course_mappings
            $mode_col = $db->query("SHOW COLUMNS FROM university_course_mappings LIKE 'mode'")->fetch();
            if (!$mode_col) {
                $db->exec("ALTER TABLE university_course_mappings ADD COLUMN mode VARCHAR(50) DEFAULT 'Online' AFTER course_id");
            }

            // 2. Ensure standalone index for foreign key so InnoDB doesn't block dropping old unique key
            $uni_idx = $db->query("SHOW INDEX FROM university_course_mappings WHERE Key_name = 'idx_ucm_uni'")->fetch();
            if (!$uni_idx) {
                @$db->exec("ALTER TABLE university_course_mappings ADD INDEX idx_ucm_uni (university_id)");
            }

            // 3. Add composite unique key including mode
            $has_composite = $db->query("SHOW INDEX FROM university_course_mappings WHERE Key_name = 'uniq_uni_course_mode'")->fetch();
            if (!$has_composite) {
                @$db->exec("ALTER TABLE university_course_mappings ADD UNIQUE KEY uniq_uni_course_mode (university_id, course_id, mode)");
            }

            // 4. Safely drop old unique key if it doesn't include mode
            $indexes = $db->query("SHOW INDEX FROM university_course_mappings WHERE Key_name = 'uniq_uni_course'")->fetchAll();
            if ($indexes) {
                $has_mode = false;
                foreach ($indexes as $idx) {
                    if (($idx['Column_name'] ?? '') === 'mode') {
                        $has_mode = true;
                        break;
                    }
                }
                if (!$has_mode) {
                    @$db->exec("ALTER TABLE university_course_mappings DROP INDEX uniq_uni_course");
                }
            }
            $migrated = true;
        } catch (Exception $e) {
            // Log silently
        }
    }
}

/**
 * Flushes local Admin Redis cache immediately.
 * Remote HTTP pings to all 200+ subdomains are DISABLED by default to prevent
 * server self-flooding when traffic is idle, and throttled when explicitly requested.
 */
if (!function_exists('sode_bust_all_subdomain_caches')) {
    function sode_bust_all_subdomain_caches(?PDO $db = null, bool $ping_subdomains = false) {
        $redis_ok = class_exists('Sode_Redis') && Sode_Redis::isAvailable();

        // 1. Flush Local Redis in-memory cache (0 HTTP requests)
        if ($redis_ok) {
            try {
                Sode_Redis::flushPattern('*');
            } catch (Throwable $e) {
                error_log('SODE Redis flush failed: ' . $e->getMessage());
            }
        }

        // Do NOT flood 200+ subdomains with background curl requests automatically
        if (!$ping_subdomains) {
            return;
        }

        // Throttle explicit global remote pings to max once per 5 minutes (300s)
        if ($redis_ok) {
            if (Sode_Redis::get('global_subdomain_ping_lock')) {
                return;
            }
            Sode_Redis::set('global_subdomain_ping_lock', '1', 300);
        }

        // 2. Resolve $db if not passed
        if (!$db) {
            global $db;
            if (!$db) {
                if (function_exists('get_db_connection')) {
                    try {
                        $db = get_db_connection();
                    } catch (Throwable $e) {}
                } elseif (function_exists('getDBConnection')) {
                    try {
                        $db = getDBConnection();
                    } catch (Throwable $e) {}
                }
            }
        }

        // 3. Fire-and-forget remote subdomain flushes (only when explicitly requested)
        if ($db instanceof PDO) {
            try {
                $unis = $db->query("SELECT slug FROM universities WHERE is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($unis as $slug) {
                    $url = 'https://' . $slug . '.distanceeducationschool.com/?sode_flush=sode_flush_2026';
                    sode_fire_and_forget($url);
                }
            } catch (Throwable $e) {
                error_log('SODE cache bust failed: ' . $e->getMessage());
            }
        }
    }
}

/**
 * Targeted cache bust for a single university (does NOT flush or ping the other 200+ subdomains).
 * Updates universities.updated_at, purges only that university's Redis keys + shared SSR cache,
 * and pings only that specific subdomain (throttled to max once per 2 minutes).
 */
if (!function_exists('sode_bust_university_cache')) {
    function sode_bust_university_cache($uni_id_or_slug, ?PDO $db = null) {
        if (!$db) {
            global $db;
            if (!$db) {
                if (function_exists('get_db_connection')) {
                    try {
                        $db = get_db_connection();
                    } catch (Throwable $e) {}
                } elseif (function_exists('getDBConnection')) {
                    try {
                        $db = getDBConnection();
                    } catch (Throwable $e) {}
                }
            }
        }

        $slug = '';
        $uni_id = 0;
        if ($db instanceof PDO && !empty($uni_id_or_slug)) {
            try {
                if (is_numeric($uni_id_or_slug)) {
                    $uni_id = (int)$uni_id_or_slug;
                    $stmt = $db->prepare("SELECT id, slug FROM universities WHERE id = ? LIMIT 1");
                    $stmt->execute([$uni_id]);
                    $u = $stmt->fetch();
                    if ($u) {
                        $slug = $u['slug'];
                    }
                } else {
                    $slug = (string)$uni_id_or_slug;
                    $stmt = $db->prepare("SELECT id, slug FROM universities WHERE slug = ? OR short_name = ? LIMIT 1");
                    $stmt->execute([$slug, $slug]);
                    $u = $stmt->fetch();
                    if ($u) {
                        $uni_id = (int)$u['id'];
                        $slug = $u['slug'];
                    }
                }

                // Touch updated_at timestamp on universities record
                if ($uni_id > 0) {
                    $db->prepare("UPDATE universities SET updated_at = NOW() WHERE id = ?")->execute([$uni_id]);
                }
            } catch (Throwable $e) {
                error_log("sode_bust_university_cache DB error: " . $e->getMessage());
            }
        }

        // 1. Purge targeted Redis keys for this university + SSR components (keep other universities warm)
        $redis_ok = class_exists('Sode_Redis') && Sode_Redis::isAvailable();
        if ($redis_ok) {
            try {
                if (!empty($slug)) {
                    $clean_s = strtolower($slug);
                    Sode_Redis::del("api:keys:" . $clean_s);
                    Sode_Redis::del("courses_data:" . $clean_s);
                    Sode_Redis::del("api:courses:" . $clean_s);
                    Sode_Redis::del("api:university_banner:" . $clean_s);
                    Sode_Redis::del("api:form_config:" . md5($slug));
                    Sode_Redis::del("api:form_config:v2:" . md5($slug));
                    Sode_Redis::del("api:university_programmes:" . md5($slug));
                    Sode_Redis::del("api:university_fees_table:" . md5($slug));
                    Sode_Redis::flushPattern("*" . $clean_s . "*");
                }
                if ($uni_id > 0) {
                    Sode_Redis::del("api:courses:" . (string)$uni_id);
                }
                Sode_Redis::flushPattern("ssr:*");
                Sode_Redis::flushPattern("api:alternate_universities*");
                Sode_Redis::flushPattern("api:course_universities*");
            } catch (Throwable $e) {
                error_log("sode_bust_university_cache Redis error: " . $e->getMessage());
            }
        }

        // 2. Remote ping ONLY for this specific university (throttled to max 1 ping per 120s)
        if (!empty($slug) && function_exists('sode_fire_and_forget')) {
            $lock_key = 'ping_lock:' . strtolower($slug);
            if ($redis_ok && Sode_Redis::get($lock_key)) {
                return;
            }
            if ($redis_ok) {
                Sode_Redis::set($lock_key, '1', 120);
            }
            $url = 'https://' . $slug . '.distanceeducationschool.com/?sode_flush=sode_flush_2026';
            sode_fire_and_forget($url);
        }
    }
}

/**
 * Automatically syncs a mapped course into the university's allowed_courses_json in university_form_configs
 * and ensures it exists in form_courses master, so the new course is immediately available in the form dropdown.
 */
if (!function_exists('sode_sync_mapping_to_form_config')) {
    function sode_sync_mapping_to_form_config($university_id, $course_id, ?PDO $db = null) {
        if (!$db) {
            if (function_exists('get_db_connection')) {
                $db = get_db_connection();
            }
        }
        if (!($db instanceof PDO) || empty($university_id) || empty($course_id)) {
            return;
        }

        try {
            // Fetch course details
            $c_stmt = $db->prepare("SELECT id, full_name, short_name, level FROM courses WHERE id = ? LIMIT 1");
            $c_stmt->execute([(int)$course_id]);
            $course = $c_stmt->fetch(PDO::FETCH_ASSOC);
            if (!$course) return;

            $short_name = trim($course['short_name']);
            $full_name = trim($course['full_name']);
            $level = strtoupper(trim($course['level'] ?? 'PG'));
            $form_key = strtoupper(preg_replace('/[^A-Za-z0-9_]+/', '', $short_name ?: $full_name));

            // 1. Ensure course exists in form_courses master table
            $fc_check = $db->prepare("SELECT id FROM form_courses WHERE UPPER(form_key) = ? OR UPPER(display_label) = ? LIMIT 1");
            $fc_check->execute([$form_key, strtoupper($short_name)]);
            $existing_fc = $fc_check->fetch(PDO::FETCH_ASSOC);
            if (!$existing_fc) {
                $ins_fc = $db->prepare("
                    INSERT INTO form_courses (display_label, form_key, level, sort_order, is_active)
                    VALUES (?, ?, ?, 50, 1)
                ");
                $ins_fc->execute([$short_name, $form_key, $level]);
            }

            // 2. Check university_form_configs for this university
            $ufc_stmt = $db->prepare("SELECT id, allowed_courses_json FROM university_form_configs WHERE university_id = ? LIMIT 1");
            $ufc_stmt->execute([(int)$university_id]);
            $ufc = $ufc_stmt->fetch(PDO::FETCH_ASSOC);

            if ($ufc && !empty($ufc['allowed_courses_json'])) {
                $allowed_raw = trim($ufc['allowed_courses_json']);
                $decoded = json_decode($allowed_raw, true);

                if (is_array($decoded)) {
                    $found = false;
                    foreach ($decoded as &$item) {
                        if (!is_array($item)) continue;
                        $lbl = strtoupper(trim($item['label'] ?? ''));
                        $k = strtoupper(trim($item['key'] ?? ''));
                        if ($lbl === strtoupper($short_name) || $lbl === strtoupper($full_name) || $k === $form_key) {
                            $item['enabled'] = 1; // Auto-enable if it was disabled
                            $found = true;
                            break;
                        }
                    }
                    unset($item);

                    if (!$found) {
                        // Append as enabled
                        $decoded[] = [
                            'label'     => $short_name,
                            'key'       => $form_key,
                            'enabled'   => 1,
                            'level'     => $level,
                            'is_custom' => 0
                        ];
                    }

                    $new_json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $upd_ufc = $db->prepare("UPDATE university_form_configs SET allowed_courses_json = ? WHERE university_id = ?");
                    $upd_ufc->execute([$new_json, (int)$university_id]);
                } else {
                    // Legacy comma-separated format
                    $parts = array_filter(array_map('trim', explode(',', $allowed_raw)));
                    $upper_parts = array_map('strtoupper', $parts);
                    if (!in_array(strtoupper($short_name), $upper_parts) && !in_array($form_key, $upper_parts)) {
                        $parts[] = $short_name;
                        $new_raw = implode(', ', $parts);
                        $upd_ufc = $db->prepare("UPDATE university_form_configs SET allowed_courses_json = ? WHERE university_id = ?");
                        $upd_ufc->execute([$new_raw, (int)$university_id]);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log("sode_sync_mapping_to_form_config error: " . $e->getMessage());
        }
    }
}

/**
 * Truly non-blocking HTTP GET — sends request, does NOT wait for response.
 * Admin page loads instantly regardless of subdomain response time.
 */
if (!function_exists('sode_fire_and_forget')) {
    function sode_fire_and_forget($url) {
        // Method 1: Background shell process (fastest, zero wait)
        if (function_exists('exec') && !in_array('exec', array_map('trim', explode(',', ini_get('disable_functions'))))) {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                @pclose(@popen("start /B curl -k -s --max-time 5 \"" . addslashes($url) . "\" > NUL 2>&1", "r"));
            } else {
                @exec("curl -k -s --max-time 5 '" . addslashes($url) . "' > /dev/null 2>&1 &");
            }
            return;
        }

        // Method 2: cURL with 100ms timeout (effectively fire-and-forget)
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT_MS     => 100,   // 100ms max wait — then move on
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_NOBODY         => true,   // Don't download body
                CURLOPT_FOLLOWLOCATION => true,
            ]);
            @curl_exec($ch);
            curl_close($ch);
            return;
        }

        // Method 3: fsockopen (non-blocking socket, no wait for response)
        $parts = parse_url($url);
        $host  = $parts['host'] ?? '';
        $path  = ($parts['path'] ?? '/') . '?' . ($parts['query'] ?? '');
        $fp = @fsockopen('ssl://' . $host, 443, $errno, $errstr, 1);
        if ($fp) {
            @fwrite($fp, "GET $path HTTP/1.1\r\nHost: $host\r\nConnection: close\r\n\r\n");
            @fclose($fp); // Close immediately — don't wait for response
        }
    }
}

/**
 * Universal Server-Side Pagination Helpers
 */
if (!function_exists('sode_get_pagination_params')) {
    function sode_get_pagination_params($default_per_page = 10, $allowed = [10, 25, 50, 100], $page_key = 'page', $per_page_key = 'per_page') {
        $page = isset($_GET[$page_key]) ? (int)$_GET[$page_key] : 1;
        if ($page < 1) $page = 1;

        $per_page = isset($_GET[$per_page_key]) ? (int)$_GET[$per_page_key] : $default_per_page;
        if (!in_array($per_page, $allowed)) {
            $per_page = $default_per_page;
        }

        $offset = ($page - 1) * $per_page;

        return [
            'page'     => $page,
            'per_page' => $per_page,
            'offset'   => $offset
        ];
    }
}

if (!function_exists('sode_render_pagination')) {
    function sode_render_pagination($total_records, $current_page, $per_page, $allowed = [10, 25, 50, 100], $page_key = 'page', $per_page_key = 'per_page') {
        $total_records = max(0, (int)$total_records);
        $per_page = max(1, (int)$per_page);
        $total_pages = max(1, (int)ceil($total_records / $per_page));
        $current_page = max(1, min((int)$current_page, $total_pages));

        // Build URL generator preserving current query params
        $queryParams = $_GET ?? [];

        $buildUrl = function($p, $pp = null) use ($queryParams, $page_key, $per_page_key, $per_page) {
            $params = $queryParams;
            $params[$page_key] = $p;
            $params[$per_page_key] = ($pp !== null) ? $pp : $per_page;
            return '?' . http_build_query($params);
        };

        // Determine page numbers range with ellipsis
        $pages = [];
        if ($total_pages <= 7) {
            for ($i = 1; $i <= $total_pages; $i++) {
                $pages[] = $i;
            }
        } else {
            if ($current_page <= 4) {
                $pages = [1, 2, 3, 4, 5, '...', $total_pages];
            } elseif ($current_page >= $total_pages - 3) {
                $pages = [1, '...', $total_pages - 4, $total_pages - 3, $total_pages - 2, $total_pages - 1, $total_pages];
            } else {
                $pages = [1, '...', $current_page - 1, $current_page, $current_page + 1, '...', $total_pages];
            }
        }

        ob_start();
        ?>
        <div class="sode-pagination-bar">
            <div class="sode-pagination-left">
                <span class="sode-pagination-total">Total Records: <?php echo number_format($total_records); ?></span>
            </div>
            <div class="sode-pagination-right">
                <!-- Previous Button -->
                <?php if ($current_page > 1): ?>
                    <a href="<?php echo htmlspecialchars($buildUrl($current_page - 1)); ?>" class="sode-page-link sode-page-nav" title="Previous Page">&lt;</a>
                <?php else: ?>
                    <span class="sode-page-link sode-page-nav disabled">&lt;</span>
                <?php endif; ?>

                <!-- Page numbers & ellipsis -->
                <?php foreach ($pages as $p): ?>
                    <?php if ($p === '...'): ?>
                        <span class="sode-page-ellipsis">&hellip;</span>
                    <?php elseif ($p == $current_page): ?>
                        <span class="sode-page-link active"><?php echo $p; ?></span>
                    <?php else: ?>
                        <a href="<?php echo htmlspecialchars($buildUrl($p)); ?>" class="sode-page-link"><?php echo $p; ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <!-- Next Button -->
                <?php if ($current_page < $total_pages): ?>
                    <a href="<?php echo htmlspecialchars($buildUrl($current_page + 1)); ?>" class="sode-page-link sode-page-nav" title="Next Page">&gt;</a>
                <?php else: ?>
                    <span class="sode-page-link sode-page-nav disabled">&gt;</span>
                <?php endif; ?>

                <!-- Per Page Select Dropdown -->
                <div class="sode-per-page-wrap">
                    <select class="sode-per-page-select" onchange="window.location.href=this.value;" title="Records per page">
                        <?php foreach ($allowed as $cnt): ?>
                            <option value="<?php echo htmlspecialchars($buildUrl(1, $cnt)); ?>" <?php echo ($cnt == $per_page) ? 'selected' : ''; ?>>
                                <?php echo $cnt; ?> / page
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('get_site_branding')) {
    function get_site_branding() {
        static $branding = null;
        if ($branding !== null) return $branding;

        $cached = Sode_Redis::get('admin:site_branding');
        if ($cached !== null && is_array($cached)) {
            $branding = $cached;
            return $branding;
        }

        $branding = [
            'site_logo_url'       => '',
            'site_logo_dark_url'  => '',
            'admin_logo_url'      => '',
            'site_name'           => defined('APP_NAME') ? APP_NAME : 'SODE Admin'
        ];

        try {
            $db = get_db_connection();
            $rows = $db->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_group IN ('branding', 'general') OR setting_key LIKE '%logo%'")->fetchAll(PDO::FETCH_KEY_PAIR);
            if ($rows) {
                if (!empty($rows['site_logo_url'])) $branding['site_logo_url'] = $rows['site_logo_url'];
                if (!empty($rows['site_logo_dark_url'])) $branding['site_logo_dark_url'] = $rows['site_logo_dark_url'];
                if (!empty($rows['admin_logo_url'])) $branding['admin_logo_url'] = $rows['admin_logo_url'];
            }
        } catch (Exception $e) {}

        // Fallback to global_keys if empty
        if (empty($branding['site_logo_url'])) {
            try {
                $db = get_db_connection();
                $k = $db->query("SELECT key_value FROM global_keys WHERE key_code IN ('\$SITE_LOGO\$', '\$LOGO_URL\$', 'LOGO_URL') AND is_active = 1 LIMIT 1")->fetch();
                if ($k && !empty($k['key_value'])) {
                    $branding['site_logo_url'] = $k['key_value'];
                }
            } catch (Exception $e) {}
        }

        Sode_Redis::set('admin:site_branding', $branding, 86400);
        return $branding;
    }
}

/**
 * Format date for database storage / display in ordinal format "05th Apr 2027", "01st May 2027", "31st Dec 2026"
 * Preserves placeholder strings containing keys ($YEAR$, etc.)
 */
if (!function_exists('sode_format_admin_date_for_db')) {
    function sode_format_admin_date_for_db($raw)
    {
        $raw = trim($raw ?? '');
        if (empty($raw)) return '';
        if (strpbrk($raw, '${}[]') !== false) {
            return $raw;
        }
        $ts = strtotime($raw);
        if ($ts !== false && $ts > 0) {
            return date('dS M Y', $ts); // e.g. "05th Apr 2027", "01st May 2027", "31st Dec 2026"
        }
        return $raw;
    }
}

/**
 * Format date for HTML5 <input type="date"> (requires YYYY-MM-DD)
 */
if (!function_exists('sode_format_date_for_input')) {
    function sode_format_date_for_input($val)
    {
        $val = trim($val ?? '');
        if (empty($val)) return '';
        $ts = strtotime($val);
        if ($ts !== false && $ts > 0) {
            return date('Y-m-d', $ts);
        }
        return '';
    }
}

/**
 * Format news/announcement date for database storage in standard format "11th Sep 2026"
 */
if (!function_exists('sode_format_news_date_for_db')) {
    function sode_format_news_date_for_db($raw)
    {
        $raw = trim($raw ?? '');
        if (empty($raw)) {
            return date('jS M Y');
        }
        $ts = strtotime($raw);
        if ($ts !== false && $ts > 0) {
            return date('jS M Y', $ts); // e.g. "11th Sep 2026"
        }
        return $raw;
    }
}

/**
 * Get Global Default Dates configured by admin (with standard "15 Nov 2026" formatting)
 */
if (!function_exists('sode_get_default_dates')) {
    function sode_get_default_dates($db = null)
    {
        $current_year = function_exists('get_site_year') ? get_site_year() : date('Y');
        $defaults = [
            'admission_last_date'  => '30th Sep ' . $current_year,
            'exam_date'            => '15th Dec ' . $current_year,
            'extended_exam_date'   => '15th Jan ' . ((int)$current_year + 1),
            'admission_start_date' => '01st Jun ' . $current_year,
            'assignment_date'      => '15th Nov ' . $current_year,
        ];

        if (!$db && function_exists('get_db_connection')) {
            try {
                $db = get_db_connection();
            } catch (Exception $e) {}
        }

        if ($db) {
            try {
                $stmt = $db->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_group = 'dates'");
                $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                $setting_map = [
                    'default_admission_last_date'  => 'admission_last_date',
                    'default_exam_date'            => 'exam_date',
                    'default_extended_exam_date'   => 'extended_exam_date',
                    'default_admission_start_date' => 'admission_start_date',
                    'default_assignment_date'      => 'assignment_date',
                ];
                foreach ($setting_map as $s_key => $d_key) {
                    if (!empty($rows[$s_key])) {
                        $defaults[$d_key] = sode_format_admin_date_for_db($rows[$s_key]);
                    }
                }

                // Prefer Global Keys values if configured in Global Keys module
                $gk_stmt = $db->query("
                    SELECT key_code, key_value 
                    FROM global_keys 
                    WHERE is_active = 1 
                      AND key_code IN (
                          '\$YEAR\$',
                          '\$DEFAULT_ADMISSION_LAST_DATE\$',
                          '\$DEFAULT_EXAM_DATE\$',
                          '\$DEFAULT_EXTENDED_EXAM_DATE\$',
                          '\$DEFAULT_ADMISSION_START_DATE\$',
                          '\$DEFAULT_ASSIGNMENT_DATE\$'
                      )
                ");
                $gk_rows = $gk_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                if (!empty($gk_rows['$YEAR$'])) {
                    $current_year = trim($gk_rows['$YEAR$']);
                }
                $gk_map = [
                    '$DEFAULT_ADMISSION_LAST_DATE$'  => 'admission_last_date',
                    '$DEFAULT_EXAM_DATE$'            => 'exam_date',
                    '$DEFAULT_EXTENDED_EXAM_DATE$'   => 'extended_exam_date',
                    '$DEFAULT_ADMISSION_START_DATE$' => 'admission_start_date',
                    '$DEFAULT_ASSIGNMENT_DATE$'      => 'assignment_date',
                ];
                foreach ($gk_map as $gk_code => $d_key) {
                    if (!empty($gk_rows[$gk_code])) {
                        $defaults[$d_key] = sode_format_admin_date_for_db($gk_rows[$gk_code]);
                    }
                }
            } catch (Exception $e) {}
        }

        foreach ($defaults as $k => $v) {
            $defaults[$k] = str_ireplace(['$YEAR$', '{YEAR}', '{{YEAR}}'], $current_year, $v);
        }

        return $defaults;
    }
}

/**
 * Get Global Default Eligibility criteria configured by admin
 */
if (!function_exists('sode_get_default_eligibility')) {
    function sode_get_default_eligibility($db = null)
    {
        $defaults = [
            'ug'          => 'Passed Higher Secondary (10+2) or an equivalent examination from a recognized board with minimum 45% marks (40% for reserved categories).',
            'pg'          => "Bachelor's degree in any discipline from a recognized university with minimum 50% aggregate marks (45% for SC/ST/OBC categories).",
            'diploma'     => 'Passed 10+2 or equivalent examination from a recognized board.',
            'certificate' => 'Passed 10th standard or 10+2 from a recognized board.',
            'fallback'    => '10+2 / Graduation as per university norms',
        ];

        if (!$db && function_exists('get_db_connection')) {
            try {
                $db = get_db_connection();
            } catch (Exception $e) {}
        }

        if ($db) {
            try {
                $stmt = $db->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_group = 'eligibility'");
                $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                if (!empty($rows['default_eligibility_ug'])) {
                    $defaults['ug'] = trim($rows['default_eligibility_ug']);
                }
                if (!empty($rows['default_eligibility_pg'])) {
                    $defaults['pg'] = trim($rows['default_eligibility_pg']);
                }
                if (!empty($rows['default_eligibility_diploma'])) {
                    $defaults['diploma'] = trim($rows['default_eligibility_diploma']);
                }
                if (!empty($rows['default_eligibility_certificate'])) {
                    $defaults['certificate'] = trim($rows['default_eligibility_certificate']);
                }
                if (!empty($rows['default_eligibility_fallback'])) {
                    $defaults['fallback'] = trim($rows['default_eligibility_fallback']);
                }
            } catch (Exception $e) {}
        }

        return $defaults;
    }
}

/**
 * Resolve eligibility text for a course mapping using 4-tier hierarchy:
 * 1. Mapping-specific eligibility (ucm.eligibility_text)
 * 2. Course-specific master default (c.default_eligibility)
 * 3. Degree-level default (UG, PG, Diploma, etc.)
 * 4. General fallback ("10+2 / Graduation as per university norms")
 */
if (!function_exists('sode_resolve_course_eligibility')) {
    function sode_resolve_course_eligibility($mapping_or_course, $defaults = null, $db = null)
    {
        $custom = trim($mapping_or_course['eligibility_text'] ?? ($mapping_or_course['eligibility'] ?? ''));
        if (!empty($custom)) {
            return $custom;
        }

        $course_default = trim($mapping_or_course['default_eligibility'] ?? '');
        if (!empty($course_default)) {
            return $course_default;
        }

        if (!$defaults) {
            $defaults = sode_get_default_eligibility($db);
        }

        $level = strtoupper(trim($mapping_or_course['level'] ?? ''));
        $course_name = $mapping_or_course['full_name'] ?? ($mapping_or_course['course_name'] ?? ($mapping_or_course['short_name'] ?? ''));
        $tab = $mapping_or_course['tab'] ?? '';

        if ($level === 'PG' || $tab === 'Master' || stripos($course_name, 'Master') !== false || stripos($course_name, 'MBA') !== false || stripos($course_name, 'MCA') !== false || stripos($course_name, 'M.Sc') !== false || stripos($course_name, 'M.Com') !== false || stripos($course_name, 'MA') === 0 || stripos($course_name, 'MA ') !== false) {
            return $defaults['pg'] ?? $defaults['fallback'];
        }

        if ($level === 'UG' || $tab === 'Bachelor' || stripos($course_name, 'Bachelor') !== false || stripos($course_name, 'BBA') !== false || stripos($course_name, 'BCA') !== false || stripos($course_name, 'B.Com') !== false || stripos($course_name, 'B.Sc') !== false || stripos($course_name, 'BA') === 0 || stripos($course_name, 'BA ') !== false) {
            return $defaults['ug'] ?? $defaults['fallback'];
        }

        if (stripos($level, 'DIP') !== false || stripos($course_name, 'Diploma') !== false) {
            return $defaults['diploma'] ?? $defaults['fallback'];
        }

        if (stripos($level, 'CERT') !== false || stripos($course_name, 'Certificate') !== false) {
            return $defaults['certificate'] ?? $defaults['fallback'];
        }

        return $defaults['fallback'] ?? '10+2 / Graduation as per university norms';
    }
}

/**
 * Sync university allowed_courses_json keys/levels with live Form Courses Master table
 */
if (!function_exists('sode_sync_allowed_courses_with_master')) {
    function sode_sync_allowed_courses_with_master($db, $allowed_courses_raw)
    {
        $raw_str = trim((string) $allowed_courses_raw);
        if ($raw_str === '' || $raw_str[0] !== '[') {
            return $allowed_courses_raw;
        }

        $decoded = json_decode($raw_str, true);
        if (!is_array($decoded)) {
            return $allowed_courses_raw;
        }

        static $master_by_label = null;
        if ($master_by_label === null) {
            $master_by_label = [];
            if (!$db && function_exists('get_db_connection')) {
                try {
                    $db = get_db_connection();
                } catch (Exception $e) {}
            }
            if ($db) {
                try {
                    $rows = $db->query("SELECT display_label, form_key, level FROM form_courses WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rows as $r) {
                        $lbl_k = function_exists('mb_strtolower') ? mb_strtolower(trim($r['display_label'] ?? '')) : strtolower(trim($r['display_label'] ?? ''));
                        if ($lbl_k !== '' && !empty($r['form_key'])) {
                            $master_by_label[$lbl_k] = [
                                'key'   => trim($r['form_key']),
                                'level' => trim($r['level'] ?? 'PG'),
                            ];
                        }
                    }
                } catch (Exception $e) {}
            }
        }

        if (empty($master_by_label)) {
            return $allowed_courses_raw;
        }

        $changed = false;
        foreach ($decoded as &$c_row) {
            if (!is_array($c_row) || !empty($c_row['is_custom'])) {
                continue;
            }
            $lbl_raw = trim((string) ($c_row['label'] ?? ''));
            $lbl_k = function_exists('mb_strtolower') ? mb_strtolower($lbl_raw) : strtolower($lbl_raw);
            if ($lbl_k !== '' && isset($master_by_label[$lbl_k])) {
                $m = $master_by_label[$lbl_k];
                if (($c_row['key'] ?? '') !== $m['key'] || ($c_row['level'] ?? '') !== $m['level']) {
                    $c_row['key']   = $m['key'];
                    $c_row['level'] = $m['level'];
                    $changed = true;
                }
            }
        }
        unset($c_row);

        if (!$changed) {
            return $allowed_courses_raw;
        }

        $reencoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $reencoded !== false ? $reencoded : $allowed_courses_raw;
    }
}
