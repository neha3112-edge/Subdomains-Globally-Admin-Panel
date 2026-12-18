<?php
/**
 * ====================================================================
 * ALTERNATIVE UNIVERSITIES SHOWCASE - UNIVERSAL COMPONENT
 * File: alternate-universities-universal.php
 * 
 * Renders a responsive list of alternative universities with:
 *  - University Info, Location & Approvals
 *  - "View Sample Degree" (Eye icon popup with certificate preview)
 *  - "Get Help" (Green button popup with customized lead inquiry form)
 *  - "View course List ▾" (Accordion button that slides down the courses table)
 * 
 * Shortcodes:
 *  [alternative_universities]
 *  [alternate_universities]
 *  [alternatives_universities]
 *  [alternate_university_list]
 *  [alternative_university_list]
 * ====================================================================
 */

if (defined('SODE_ALTERNATE_UNIVERSITIES_UNIVERSAL_LOADED')) {
    return;
}
define('SODE_ALTERNATE_UNIVERSITIES_UNIVERSAL_LOADED', true);

// --------------------------------------------------------------------
// Fallback Polyfills for Standalone / Remote Execution
// --------------------------------------------------------------------
if (!function_exists('shortcode_atts')) {
    function shortcode_atts($pairs, $atts, $shortcode = '')
    {
        $atts = (array) $atts;
        $out = [];
        foreach ($pairs as $name => $default) {
            if (array_key_exists($name, $atts)) {
                $out[$name] = $atts[$name];
            } else {
                $out[$name] = $default;
            }
        }
        return $out;
    }
}
if (!function_exists('esc_html')) {
    function esc_html($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url($url)
    {
        return filter_var((string) $url, FILTER_SANITIZE_URL);
    }
}
if (!function_exists('sanitize_title')) {
    function sanitize_title($title)
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', (string) $title), '-'));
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
 * Format fees string cleanly with ₹ currency symbol
 */
if (!function_exists('sode_alt_format_fee')) {
    function sode_alt_format_fee($raw_fee)
    {
        $raw = trim((string) $raw_fee);
        if ($raw === '' || $raw === '-' || strtolower($raw) === 'n/a') {
            return 'Contact Counselor';
        }
        // Remove existing currency marks
        $cleaned = preg_replace('/^(₹|rs\.?|inr)\s*/i', '', $raw);
        $cleaned = trim($cleaned);
        if ($cleaned === '') {
            return 'Contact Counselor';
        }

        // Handle ranges like "16,750 – 19,750"
        if (strpos($cleaned, '–') !== false || strpos($cleaned, '-') !== false) {
            $parts = preg_split('/\s*[–-]\s*/u', $cleaned);
            if (count($parts) === 2) {
                $p1 = trim(preg_replace('/^(₹|rs\.?|inr)\s*/i', '', $parts[0]));
                $p2 = trim(preg_replace('/^(₹|rs\.?|inr)\s*/i', '', $parts[1]));
                return '₹' . $p1 . ' – ₹' . $p2;
            }
        }

        // Check if trailing slash exists
        $has_slash = (substr($cleaned, -1) === '/');
        $num_part = rtrim($cleaned, '/');

        return '₹' . trim($num_part) . ($has_slash ? '/' : '');
    }
}

/**
 * Helper to cleanly format a single university row for Alternate Universities listing
 */
if (!function_exists('sode_format_single_alt_uni_row')) {
    function sode_format_single_alt_uni_row($u, $acc_stmt, $course_stmt)
    {
        $acc_stmt->execute([$u['id']]);
        $accs = $acc_stmt->fetchAll(PDO::FETCH_ASSOC);
        $acc_titles = array_column($accs, 'title');

        $course_stmt->execute([$u['id']]);
        $courses = $course_stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format course list placeholder in description
        $c_names = array_values(array_unique(array_column($courses, 'short_name')));
        $c_text_list = '';
        if (!empty($c_names)) {
            if (count($c_names) === 1) {
                $c_text_list = $c_names[0];
            } else {
                $last_c = array_pop($c_names);
                $c_text_list = implode(', ', $c_names) . ' and ' . $last_c;
            }
        }

        $desc = $u['alt_description'] ?? '';
        if (empty($desc) && !empty($u['description'])) {
            $desc = $u['description'];
        }
        if (!empty($desc)) {
            $desc = str_replace(
                ['[university_courses_list and="true"]', '[university_courses_list]', '[courses_list]'],
                $c_text_list,
                $desc
            );
        } elseif (!empty($c_text_list)) {
            $desc = 'Explore top-rated online & distance degree programs offered by ' . $u['full_name'] . ', featuring ' . $c_text_list . '.';
        }

        foreach ($courses as &$crs) {
            if (isset($crs['per_semester_fee'])) {
                $f = trim($crs['per_semester_fee']);
                $f = str_replace(['₹', 'Rs.', 'Rs'], '', $f);
                $crs['per_semester_fee'] = trim($f);
            }

            // Resolve eligibility if blank
            if (empty($crs['eligibility_text']) && function_exists('sode_resolve_course_eligibility')) {
                $crs['eligibility_text'] = sode_resolve_course_eligibility($crs);
            }

            // Determine mode and prefix to course name
            $c_mode = !empty($crs['mode']) ? trim($crs['mode']) : (!empty($u['mode']) ? trim($u['mode']) : 'Online');
            if (stripos($c_mode, 'Distance') !== false && stripos($c_mode, 'Online') === false) {
                $clean_mode = 'Distance';
            } elseif (stripos($c_mode, 'Online') !== false && stripos($c_mode, 'Distance') === false) {
                $clean_mode = 'Online';
            } else {
                $clean_mode = $c_mode;
            }
            $crs['mode'] = $clean_mode;
            $crs['main_domain_course_link'] = trim((string) ($crs['main_domain_course_link'] ?? ''));
            $c_name = trim($crs['short_name'] ?? '');
            if (!empty($clean_mode) && stripos($c_name, $clean_mode) !== 0) {
                $crs['display_name'] = $clean_mode . ' ' . $c_name;
            } else {
                $crs['display_name'] = $c_name;
            }
        }
        unset($crs);

        $desktop_img = !empty($u['alt_desktop_img']) 
            ? (function_exists('get_asset_url') ? get_asset_url($u['alt_desktop_img']) : $u['alt_desktop_img']) 
            : (!empty($u['campus_mobile_img']) ? (function_exists('get_asset_url') ? get_asset_url($u['campus_mobile_img']) : $u['campus_mobile_img']) : (!empty($u['logo_url']) ? (function_exists('get_asset_url') ? get_asset_url($u['logo_url']) : $u['logo_url']) : ''));

        $mobile_img = !empty($u['alt_mobile_img']) 
            ? (function_exists('get_asset_url') ? get_asset_url($u['alt_mobile_img']) : $u['alt_mobile_img']) 
            : $desktop_img;

        $sample_img = !empty($u['sample_degree_img']) ? (function_exists('get_asset_url') ? get_asset_url($u['sample_degree_img']) : $u['sample_degree_img']) : '';
        $logo_img = !empty($u['logo_url']) ? (function_exists('get_asset_url') ? get_asset_url($u['logo_url']) : $u['logo_url']) : '';
        $campus_img = !empty($u['campus_mobile_img']) ? (function_exists('get_asset_url') ? get_asset_url($u['campus_mobile_img']) : $u['campus_mobile_img']) : '';

        return [
            'id' => (int) $u['id'],
            'full_name' => $u['full_name'],
            'short_name' => $u['short_name'],
            'slug' => $u['slug'],
            'mode' => $u['mode'],
            'location' => $u['location'] ?? '',
            'advantage_text' => $u['advantage_text'] ?? '',
            'alt_desktop_img' => $desktop_img,
            'alt_mobile_img' => $mobile_img,
            'sample_degree_img' => $sample_img,
            'logo_url' => $logo_img,
            'campus_img' => $campus_img,
            'alt_description' => $desc,
            'alt_learn_more_url' => trim((string) ($u['alt_learn_more_url'] ?? '')),
            'approvals' => $acc_titles,
            'approvals_string' => implode(' | ', $acc_titles),
            'courses' => $courses,
            'courses_count' => count($courses),
        ];
    }
}

/**
 * Fetch Alternate Universities from Local Database or Central API
 * Always places the current subdomain's university at position 1 (top of list)
 */
if (!function_exists('sode_get_alternate_universities_list')) {
    function sode_get_alternate_universities_list($current_uni_identifier = '')
    {
        static $cached_lists = [];

        // Auto-detect current subdomain university if not explicitly passed
        if (empty($current_uni_identifier)) {
            if (!empty($_GET['uni'])) {
                $current_uni_identifier = $_GET['uni'];
            } elseif (!empty($_POST['uni'])) {
                $current_uni_identifier = $_POST['uni'];
            } elseif (!empty($_GET['university'])) {
                $current_uni_identifier = $_GET['university'];
            } elseif (!empty($_POST['university'])) {
                $current_uni_identifier = $_POST['university'];
            } elseif (defined('SODE_UNIVERSITY_SLUG') && SODE_UNIVERSITY_SLUG) {
                $current_uni_identifier = SODE_UNIVERSITY_SLUG;
            } else {
                $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
                $parts = explode('.', $host);
                if (count($parts) >= 3 && !in_array($parts[0], ['www', 'mail', 'admin', 'cpanel', 'webmail'])) {
                    $current_uni_identifier = $parts[0];
                } elseif (!empty($_SERVER['HTTP_REFERER'])) {
                    $ref_host = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
                    if ($ref_host) {
                        $parts = explode('.', strtolower($ref_host));
                        if (count($parts) >= 3 && !in_array($parts[0], ['www', 'mail', 'admin', 'cpanel', 'webmail'])) {
                            $current_uni_identifier = $parts[0];
                        }
                    }
                }
            }
        }
        $current_uni_identifier = function_exists('sanitize_title') ? sanitize_title($current_uni_identifier) : strtolower(trim($current_uni_identifier));

        $cache_bucket = !empty($current_uni_identifier) ? $current_uni_identifier : '__all__';
        if (isset($cached_lists[$cache_bucket])) {
            return $cached_lists[$cache_bucket];
        }

        // 1. Try Local Database Connection
        if (!function_exists('get_db_connection')) {
            $possible_configs = [
                __DIR__ . '/admin/config/config.php',
                dirname(__DIR__) . '/admin/config/config.php',
                dirname(__DIR__, 2) . '/admin/config/config.php',
            ];
            foreach ($possible_configs as $cfg_file) {
                if (file_exists($cfg_file)) {
                    require_once $cfg_file;
                    break;
                }
            }
        }

        if (function_exists('get_db_connection')) {
            try {
                $db = get_db_connection();
                if ($db) {
                    $has_uni_learn_url = (bool) $db->query("SHOW COLUMNS FROM universities LIKE 'alt_learn_more_url'")->fetch();
                    if (!$has_uni_learn_url) {
                        try {
                            $db->exec("ALTER TABLE universities ADD COLUMN alt_learn_more_url VARCHAR(500) NULL AFTER alt_description");
                            $has_uni_learn_url = true;
                        } catch (Exception $e) {}
                    }

                    $has_map_main_link = (bool) $db->query("SHOW COLUMNS FROM university_course_mappings LIKE 'main_domain_course_link'")->fetch();
                    if (!$has_map_main_link) {
                        try {
                            $db->exec("ALTER TABLE university_course_mappings ADD COLUMN main_domain_course_link TEXT NULL AFTER course_link");
                            $has_map_main_link = true;
                        } catch (Exception $e) {}
                    }

                    $uni_learn_col = $has_uni_learn_url ? ', alt_learn_more_url' : '';
                    $map_main_col = $has_map_main_link ? ', ucm.main_domain_course_link' : '';

                    $acc_stmt = $db->prepare("
                        SELECT a.id, a.title, a.image_url
                        FROM accreditations a
                        JOIN university_accreditations ua ON a.id = ua.accreditation_id
                        WHERE ua.university_id = ?
                        ORDER BY a.id ASC
                    ");

                    $course_stmt = $db->prepare("
                        SELECT c.id AS course_id, c.short_name, c.full_name, c.level, c.default_eligibility,
                               ucm.mode, ucm.eligibility_text, ucm.per_semester_fee{$map_main_col}
                        FROM university_course_mappings ucm
                        JOIN courses c ON ucm.course_id = c.id
                        WHERE ucm.university_id = ?
                        ORDER BY ucm.id ASC
                    ");

                    $current_uni_item = null;
                    $current_uni_id = 0;

                    // 1. Fetch current subdomain university for position 1
                    if (!empty($current_uni_identifier)) {
                        $curr_stmt = $db->prepare("
                            SELECT id, full_name, short_name, slug, mode, location, advantage_text,
                                   logo_url, campus_mobile_img, alt_desktop_img, alt_mobile_img, sample_degree_img,
                                   alt_description{$uni_learn_col}, rating, is_active
                            FROM universities
                            WHERE (LOWER(slug) = ? OR LOWER(short_name) = ? OR id = ?) AND is_active = 1
                            LIMIT 1
                        ");
                        $curr_stmt->execute([$current_uni_identifier, $current_uni_identifier, (int) $current_uni_identifier]);
                        $curr_row = $curr_stmt->fetch(PDO::FETCH_ASSOC);
                        if ($curr_row) {
                            $current_uni_id = (int) $curr_row['id'];
                            $current_uni_item = sode_format_single_alt_uni_row($curr_row, $acc_stmt, $course_stmt);
                        }
                    }

                    // 2. Fetch alternative universities marked with show_in_alternate = 1
                    $stmt = $db->query("
                        SELECT id, full_name, short_name, slug, mode, location, advantage_text,
                               logo_url, campus_mobile_img, alt_desktop_img, alt_mobile_img, sample_degree_img,
                               alt_description{$uni_learn_col}, rating, is_active
                        FROM universities
                        WHERE show_in_alternate = 1 AND is_active = 1
                        ORDER BY id ASC
                    ");
                    $unis = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $result = [];
                    // Position 1: Current subdomain university
                    if ($current_uni_item !== null) {
                        $result[] = $current_uni_item;
                    }

                    // Subsequent positions: checked alternative universities
                    foreach ($unis as $u) {
                        // Skip if it is already placed at the top
                        if ($current_uni_id > 0 && (int) $u['id'] === $current_uni_id) {
                            continue;
                        }
                        $result[] = sode_format_single_alt_uni_row($u, $acc_stmt, $course_stmt);
                    }

                    if (!empty($result)) {
                        $cached_lists[$cache_bucket] = $result;
                        return $result;
                    }
                }
            } catch (Exception $e) {
                // proceed to API fallback
            }
        }

        // 2. Fallback: Central API (Live & Real-Time)
        $api_url = (defined('SODE_CENTRAL_ADMIN_URL') ? rtrim(SODE_CENTRAL_ADMIN_URL, '/') : 'https://admin.distanceeducationschool.com') . '/admin/api/get_alternate_universities.php?_t=' . time();
        if (!empty($current_uni_identifier)) {
            $api_url .= '&uni=' . urlencode($current_uni_identifier);
        }

        $data = null;
        if (function_exists('wp_remote_get')) {
            $resp = wp_remote_get($api_url, [
                'timeout' => 8, 
                'headers' => [
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'Pragma' => 'no-cache'
                ]
            ]);
            if (!is_wp_error($resp) && wp_remote_retrieve_response_code($resp) === 200) {
                $body = json_decode(wp_remote_retrieve_body($resp), true);
                if (!empty($body['data'])) {
                    $data = $body['data'];
                }
            }
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'header' => "Cache-Control: no-cache, no-store, must-revalidate\r\nPragma: no-cache\r\n"
                ]
            ]);
            $raw = @file_get_contents($api_url, false, $ctx);
            if ($raw) {
                $body = json_decode($raw, true);
                if (!empty($body['data'])) {
                    $data = $body['data'];
                }
            }
        }

        $res = is_array($data) ? $data : [];
        if (!empty($res)) {
            $cached_lists[$cache_bucket] = $res;
        }
        return $res;
    }
}

/**
 * Main Render Function for Alternative Universities
 */
if (!function_exists('sode_alternate_universities_render')) {
    function sode_alternate_universities_render($atts = [])
    {
        $atts = shortcode_atts([
            'limit' => 10,
            'visible_items' => '',
            'visible' => '',
            'max' => -1,
            'total' => -1,
            'exclude' => '',
            'course' => '',
            'state' => '',
            'heading' => '',
            'subheading' => '',
            'class' => '',
            'prefix' => 'auto',
            'uni' => '',
            'university' => '',
        ], $atts, 'alternative_universities');

        $curr_uni = !empty($atts['uni']) ? $atts['uni'] : (!empty($atts['university']) ? $atts['university'] : '');
        $universities = sode_get_alternate_universities_list($curr_uni);

        if (empty($universities)) {
            return '';
        }

        // Filter: Exclude IDs or slugs (useful when displayed on a specific university's page)
        // Note: The current subdomain university is intentionally positioned at index 0.
        // We preserve the current subdomain university at the top and apply 'exclude' only to the alternative universities.
        if (!empty($atts['exclude'])) {
            $exclude_parts = array_map('trim', explode(',', strtolower($atts['exclude'])));
            $first_uni = null;
            $rest_unis = $universities;
            if (!empty($universities)) {
                $first_uni = array_shift($rest_unis);
            }

            $rest_unis = array_filter($rest_unis, function ($u) use ($exclude_parts) {
                $id = (string) $u['id'];
                $slug = strtolower($u['slug'] ?? '');
                $short = strtolower($u['short_name'] ?? '');
                return !in_array($id, $exclude_parts) && !in_array($slug, $exclude_parts) && !in_array($short, $exclude_parts);
            });

            $universities = $first_uni !== null ? array_merge([$first_uni], array_values($rest_unis)) : array_values($rest_unis);
        } else {
            $universities = array_values($universities);
        }

        // Filter: Specific Course
        if (!empty($atts['course'])) {
            $course_filter = strtolower(trim($atts['course']));
            $universities = array_filter($universities, function ($u) use ($course_filter) {
                if (empty($u['courses']))
                    return false;
                foreach ($u['courses'] as $c) {
                    if (strtolower($c['short_name']) === $course_filter || stripos($c['full_name'], $course_filter) !== false) {
                        return true;
                    }
                }
                return false;
            });
        }

        // Filter: State / Location
        if (!empty($atts['state'])) {
            $state_filter = strtolower(trim($atts['state']));
            $universities = array_filter($universities, function ($u) use ($state_filter) {
                return stripos(strtolower($u['location']), $state_filter) !== false;
            });
        }

        // Hard Total Cap (if max/total specified)
        $max_limit = -1;
        if (!empty($atts['max']) && (int) $atts['max'] > 0) {
            $max_limit = (int) $atts['max'];
        } elseif (!empty($atts['total']) && (int) $atts['total'] > 0) {
            $max_limit = (int) $atts['total'];
        }
        if ($max_limit > 0 && count($universities) > $max_limit) {
            $universities = array_slice($universities, 0, $max_limit);
        }

        if (empty($universities)) {
            return '';
        }

        // Visible Items Limit (Default 10, supports visible_items, visible, limit)
        $visible_limit = 10;
        if (!empty($atts['visible_items']) && (int) $atts['visible_items'] > 0) {
            $visible_limit = (int) $atts['visible_items'];
        } elseif (!empty($atts['visible']) && (int) $atts['visible'] > 0) {
            $visible_limit = (int) $atts['visible'];
        } elseif (!empty($atts['limit']) && (int) $atts['limit'] > 0) {
            $visible_limit = (int) $atts['limit'];
        }
        $total_unis = count($universities);
        $uid = 'sode_alt_' . substr(md5($current_uni_slug ?? 'dsu'), 0, 6);

        // Preload states for the inquiry popup
        $indian_states = [
            "Andhra Pradesh",
            "Arunachal Pradesh",
            "Assam",
            "Bihar",
            "Chhattisgarh",
            "Delhi",
            "Goa",
            "Gujarat",
            "Haryana",
            "Himachal Pradesh",
            "Jharkhand",
            "Karnataka",
            "Kerala",
            "Madhya Pradesh",
            "Maharashtra",
            "Manipur",
            "Meghalaya",
            "Mizoram",
            "Nagaland",
            "Odisha",
            "Punjab",
            "Rajasthan",
            "Sikkim",
            "Tamil Nadu",
            "Telangana",
            "Tripura",
            "Uttar Pradesh",
            "Uttarakhand",
            "West Bengal",
            "Chandigarh",
            "Jammu and Kashmir",
            "Ladakh",
            "Puducherry"
        ];

        ob_start();
        ?>
        <!-- SODE ALTERNATIVE UNIVERSITIES STYLES -->
        <style data-nowprocket="1" data-no-optimize="1">
            .sode-alt-container {
                width: 100%;
                max-width: 1180px;
                margin: 0 auto;
                box-sizing: border-box;
                color: #1f2937;
            }

            .sode-alt-container *,
            .sode-alt-container *::before,
            .sode-alt-container *::after {
                box-sizing: border-box;
            }

            .sode-alt-header-area {
                margin-bottom: 28px;
                text-align: center;
            }

            .sode-alt-main-heading {
                font-size: 28px;
                font-weight: 800;
                color: #0c2340;
                margin: 0 0 8px;
                line-height: 1.3;
            }

            .sode-alt-sub-heading {
                font-size: 15px;
                color: #4b5563;
                margin: 0;
            }

            .sode-alt-list {
                display: flex;
                flex-direction: column;
                gap: 26px;
            }

            .sode-alt-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
                padding: 24px;
                position: relative;
                transition: box-shadow 0.25s ease, border-color 0.25s ease;
            }

            .sode-alt-card:hover {
                box-shadow: 0 8px 24px rgba(12, 35, 64, 0.08);
                border-color: #cbd5e1;
            }

            /* Extra cards hidden by default (beyond visible limit) */
            .sode-alt-card.sode-alt-card-extra,
            .sode-alt-card-extra {
                display: none !important;
            }

            /* Extra cards visible when container is expanded */
            .sode-alt-container.is-expanded .sode-alt-card.sode-alt-card-extra,
            .sode-alt-container.is-expanded .sode-alt-card-extra,
            .sode-alt-card.sode-alt-card-extra.is-expanded-card {
                display: block !important;
            }

            /* Sample Degree Link (Top Right) */
            .sode-alt-top-actions {
                position: absolute;
                top: 20px;
                right: 24px;
                z-index: 2;
            }

            .sode-alt-sample-btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                color: #0c2340;
                font-size: 13.5px;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                background: none;
                border: none;
                padding: 4px 6px;
                border-radius: 4px;
                transition: color 0.2s ease, background 0.2s ease;
            }

            .sode-alt-sample-btn:hover {
                color: #0284c7;
                background: #f0f9ff;
                text-decoration: underline;
            }

            .sode-alt-sample-btn svg {
                width: 17px;
                height: 17px;
                flex-shrink: 0;
                stroke: currentColor;
            }

            /* Main Card Body */
            .sode-alt-card-main {
                display: flex;
                align-items: flex-start;
                gap: 24px;
            }

            .sode-alt-img-box {
                width: 240px;
                min-width: 240px;
                border: 1px solid #e2e8f0;
                border-radius: 6px;
                overflow: hidden;
                background-color: #f8fafc;
                display: flex;
                align-items: center;
                justify-content: center;
                position: relative;
                flex-shrink: 0;
            }

            .sode-alt-picture {
                width: 100%;
                height: 100%;
                display: block;
            }

            .sode-alt-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }

            .sode-alt-placeholder {
                width: 100%;
                height: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 16px;
                background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
                text-align: center;
            }

            .sode-alt-placeholder-logo {
                max-width: 120px;
                max-height: 60px;
                object-fit: contain;
                margin-bottom: 8px;
            }

            .sode-alt-placeholder-badge {
                width: 52px;
                height: 52px;
                border-radius: 50%;
                background: #0c2340;
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                font-weight: 800;
                letter-spacing: 0.5px;
                margin-bottom: 8px;
                box-shadow: 0 4px 10px rgba(12, 35, 64, 0.2);
            }

            .sode-alt-placeholder-name {
                font-size: 13px;
                font-weight: 700;
                color: #0c2340;
                line-height: 1.3;
            }

            .sode-alt-info-box {
                flex: 1;
                min-width: 0;
            }

            .sode-alt-uni-title {
                font-size: 22px;
                font-weight: 700;
                color: #0c2340;
                margin: 0 0 10px 0;
                line-height: 1.3;
                padding-right: 170px;
            }

            .sode-alt-uni-desc {
                font-size: 13.5px;
                color: #374151;
                line-height: 1.6;
                margin: 0 0 14px 0;
                padding-right: 0px;
            }

            .sode-alt-meta-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 20px;
                font-size: 13px;
                margin-bottom: 18px;
                line-height: 1.5;
            }

            .sode-alt-meta-item {
                display: inline-flex;
                align-items: center;
                gap: 5px;
            }

            .sode-alt-meta-label {
                color: #0c2340;
                font-weight: 700;
            }

            .sode-alt-meta-val {
                color: #e11d48;
                font-weight: 600;
            }

            /* Action Buttons */
            .sode-alt-btn-group {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 14px;
                margin-top: 6px;
            }

            .sode-alt-btn-learn {
                background: #00a8e8;
                color: #ffffff !important;
                font-size: 14px;
                font-weight: 700;
                padding: 10px 24px;
                border-radius: 6px;
                border: none;
                cursor: pointer;
                text-decoration: none !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: background 0.2s ease, transform 0.1s ease;
                box-shadow: 0 2px 6px rgba(0, 168, 232, 0.25);
            }

            .sode-alt-btn-learn:hover {
                background: #0284c7;
                color: #ffffff !important;
                text-decoration: none !important;
            }

            .sode-alt-btn-help {
                background: #2e7d32;
                color: #ffffff !important;
                font-size: 14px;
                font-weight: 700;
                padding: 10px 24px;
                border-radius: 6px;
                border: none;
                cursor: pointer;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: background 0.2s ease, transform 0.1s ease;
                box-shadow: 0 2px 6px rgba(46, 125, 50, 0.25);
            }

            .sode-alt-btn-help:hover {
                background: #256628;
                color: #ffffff !important;
            }

            .sode-alt-btn-courses {
                background: #f59e0b;
                color: #111827 !important;
                font-size: 14px;
                font-weight: 700;
                padding: 10px 20px;
                border-radius: 6px;
                border: none;
                cursor: pointer;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                justify-content: center;
                transition: background 0.2s ease, transform 0.1s ease;
                box-shadow: 0 2px 6px rgba(245, 158, 11, 0.25);
            }

            .sode-alt-btn-courses:hover {
                background: #e9830fff;
                color: #111827 !important;
            }

            .sode-alt-btn-courses .sode-chevron {
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                display: inline-block;
                width: 14px;
                height: 14px;
            }

            .sode-alt-btn-courses.is-active .sode-chevron {
                transform: rotate(180deg);
            }

            /* Courses Table Accordion */
            .sode-alt-courses-wrap {
                max-height: 0;
                opacity: 0;
                overflow: hidden;
                transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
                margin-top: 0;
            }

            .sode-alt-courses-wrap.is-open {
                max-height: 2500px;
                opacity: 1;
                margin-top: 22px;
            }

            .sode-alt-table-scroll {
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                border: 1px solid #e2e8f0;
                border-radius: 6px;
                margin: 0px;
            }

            .sode-alt-table {
                width: 100%;
                border-collapse: collapse !important;
                background: #ffffff;
                font-size: 13.5px;
                text-align: left;
                margin: 0px !important;
                border: 1px solid #cbd5e1 !important;
            }

            .sode-alt-table thead th {
                background: #e9f5fe !important;
                color: #0c2340 !important;
                font-size: 13px;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.6px;
                padding: 13px 16px;
                border: 1px solid #cbd5e1 !important;
                white-space: nowrap;
            }

            .sode-alt-table th:nth-child(1) {
                width: 18%;
            }

            .sode-alt-table th:nth-child(2) {
                width: 46%;
            }

            .sode-alt-table th:nth-child(3) {
                width: 18%;
            }

            .sode-alt-table th:nth-child(4) {
                width: 18%;
            }

            .sode-alt-table tbody td {
                padding: 12px 16px;
                border: 1px solid #e2e8f0 !important;
                vertical-align: middle;
                color: #374151;
            }

            .sode-alt-course-name {
                font-weight: 700;
                color: #0c2340;
            }

            .sode-alt-course-elig {
                color: #4b5563;
                line-height: 1.5;
            }

            .sode-alt-course-fee {
                font-weight: 600;
                color: #111827;
                white-space: nowrap;
            }

            .sode-alt-course-details {
                white-space: nowrap;
                text-align: left;
            }

            .sode-alt-course-learn-btn {
                background: #00a8e8;
                color: #ffffff !important;
                font-size: 13px;
                font-weight: 700;
                padding: 8px 18px;
                border-radius: 6px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                text-decoration: none !important;
                transition: background 0.2s ease, transform 0.1s ease;
                box-shadow: 0 2px 5px rgba(0, 168, 232, 0.22);
            }

            .sode-alt-course-learn-btn:hover {
                background: #0284c7;
                color: #ffffff !important;
                text-decoration: none !important;
            }

            .sode-alt-course-no-link {
                color: #94a3b8;
                font-weight: 500;
            }

            /* Responsive Breakpoints */
            @media (max-width: 900px) {
                .sode-alt-info-box {
                    padding-right: 0;
                }

                .sode-alt-uni-title {
                    padding-right: 0;
                }

                .sode-alt-top-actions {
                    position: static;
                    margin-bottom: 12px;
                    display: flex;
                    justify-content: flex-end;
                }
            }

            @media (max-width: 768px) {
                .sode-alt-card {
                    padding: 18px;
                }

                .sode-alt-card-main {
                    flex-direction: column;
                    gap: 16px;
                }

                .sode-alt-img-box {
                    width: 100%;
                    min-width: 100%;
                    height: auto;
                }

                .sode-alt-picture {
                    width: 100%;
                    display: block;
                }

                .sode-alt-img {
                    width: 100%;
                    height: auto;
                    object-fit: cover;
                    display: block;
                }

                .sode-alt-top-actions {
                    position: static;
                    margin-bottom: 8px;
                    display: flex;
                    justify-content: flex-end;
                }

                .sode-alt-uni-title {
                    font-size: 19px;
                }

                .sode-alt-meta-row {
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 6px;
                }

                .sode-alt-btn-group {
                    width: 100%;
                    flex-wrap: wrap;
                    gap: 10px;
                }

                .sode-alt-btn-learn,
                .sode-alt-btn-help {
                    flex: 1 1 calc(50% - 5px);
                    padding: 10px 12px;
                    font-size: 13.5px;
                    text-align: center;
                    white-space: nowrap;
                }

                .sode-alt-btn-courses {
                    flex: 1 1 100%;
                    width: 100%;
                    padding: 10px 14px;
                    font-size: 13.5px;
                    text-align: center;
                }

                .sode-alt-table th,
                .sode-alt-table td {
                    padding: 10px 12px;
                    font-size: 12.5px;
                }

                .sode-alt-uni-desc {
                    padding-right: 0px;
                }
            }

            /* Popups / Modals */
            .sode-alt-modal-overlay {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(12, 35, 64, 0.72);
                backdrop-filter: blur(4px);
                z-index: 999999;
                align-items: center;
                justify-content: center;
                padding: 16px;
            }

            .sode-alt-modal-overlay.is-visible {
                display: flex;
            }

            .sode-alt-modal-box {
                background: #ffffff;
                border-radius: 12px;
                width: 100%;
                max-width: 520px;
                max-height: 92vh;
                overflow-y: auto;
                box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
                position: relative;
                animation: sodeAltModalPop 0.25s ease-out;
            }

            .sode-alt-modal-box.is-wide {
                max-width: 780px;
            }

            @keyframes sodeAltModalPop {
                from {
                    transform: scale(0.95);
                    opacity: 0;
                }

                to {
                    transform: scale(1);
                    opacity: 1;
                }
            }

            .sode-alt-modal-close {
                position: absolute;
                top: 14px;
                right: 18px;
                font-size: 28px;
                font-weight: 300;
                color: #64748b;
                background: none;
                border: none;
                cursor: pointer;
                line-height: 1;
                z-index: 10;
                transition: color 0.15s ease;
            }

            .sode-alt-modal-close:hover {
                color: #e11d48;
            }

            .sode-alt-modal-head {
                padding: 24px 24px 16px;
                border-bottom: 1px solid #f1f5f9;
            }

            .sode-alt-modal-title {
                font-size: 20px;
                font-weight: 800;
                color: #0c2340;
                margin: 0;
                line-height: 1.3;
                padding-right: 28px;
            }

            .sode-alt-modal-body {
                padding: 20px 24px 24px;
            }

            /* Sample Degree Modal Content */
            .sode-degree-preview-container {
                text-align: center;
                background: #f8fafc;
                border: 1px dashed #cbd5e1;
                border-radius: 8px;
                padding: 16px;
                min-height: 220px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                position: relative;
            }

            .sode-degree-img {
                max-width: 100%;
                max-height: 72vh;
                width: auto;
                height: auto;
                object-fit: contain;
                border-radius: 6px;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
                display: block;
                margin: 0 auto;
                opacity: 0;
                transition: opacity 0.2s ease-in-out;
            }

            .sode-degree-img.is-loaded {
                opacity: 1;
            }

            .sode-degree-spinner {
                position: absolute;
                width: 36px;
                height: 36px;
                border: 3px solid #e2e8f0;
                border-top-color: #0c2340;
                border-radius: 50%;
                animation: sodeDegreeSpin 0.7s linear infinite;
            }

            @keyframes sodeDegreeSpin {
                to {
                    transform: rotate(360deg);
                }
            }

            /* View More / View Less Toggle */
            .sode-alt-view-more-wrap {
                margin-top: 32px;
                text-align: center;
                display: flex;
                justify-content: center;
            }

            .sode-alt-view-more-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 10px 20px;
                background: #2563eb;
                color: #fff;
                font-size: 15px;
                font-weight: 700;
                border: 2px solid #2563eb;
                border-radius: 8px;
                cursor: pointer;
                transition: all 0.2s ease;
                box-shadow: 0 2px 8px rgba(12, 35, 64, 0.08);
            }

            .sode-alt-view-more-btn:hover {
                background: #1d4ed8;
                box-shadow: 0 4px 8px rgba(37, 99, 235, 0.3);
                transform: translateY(-1px);
                color: #ffffff;
                border: 2px solid #2563eb;
            }

            .sode-alt-view-more-btn svg {
                width: 18px;
                height: 18px;
                transition: transform 0.25s ease;
            }

            .sode-alt-view-more-btn.is-expanded svg {
                transform: rotate(180deg);
            }
        </style>


        <div class="sode-alt-container <?php echo esc_attr($atts['class']); ?>" id="<?php echo esc_attr($uid); ?>">
            <?php foreach ($universities as $u_pre): ?>
                <?php if (!empty($u_pre['sample_degree_img'])): ?>
                    <link rel="prefetch" href="<?php echo esc_url($u_pre['sample_degree_img']); ?>" as="image">
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if (!empty($atts['heading'])): ?>
                <div class="sode-alt-header-area">
                    <h2 class="sode-alt-main-heading"><?php echo esc_html($atts['heading']); ?></h2>
                    <?php if (!empty($atts['subheading'])): ?>
                        <p class="sode-alt-sub-heading"><?php echo esc_html($atts['subheading']); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="sode-alt-list">
                <?php
                $uni_idx = 0;
                foreach ($universities as $uni):
                    $uni_idx++;
                    $is_extra = ($total_unis > $visible_limit && $uni_idx > $visible_limit);
                    $card_class = 'sode-alt-card' . ($is_extra ? ' sode-alt-card-extra' : '');
                    $card_style = $is_extra ? 'style="display: none !important;"' : '';
                    $uni_id = $uni['id'];
                    $uni_name = $uni['full_name'];
                    $uni_slug = $uni['slug'];
                    $sample_img = $uni['sample_degree_img'];
                    $courses = $uni['courses'] ?? [];

                    $prefix_opt = isset($atts['prefix']) ? trim($atts['prefix']) : 'auto';
                    if ($prefix_opt === '' || $prefix_opt === 'none' || $prefix_opt === 'false' || $prefix_opt === 'no') {
                        $prefix = '';
                    } elseif ($prefix_opt === 'auto' || $prefix_opt === 'number' || $prefix_opt === 'rank' || $prefix_opt === 'count' || $prefix_opt === '1' || $prefix_opt === '#1' || $prefix_opt === 'dot') {
                        $prefix = $uni_idx . '.';
                    } else {
                        $prefix = $prefix_opt;
                    }
                    $display_uni_name = ($prefix !== '' ? $prefix . ' ' : '') . $uni_name;

                    // Desktop / Mobile image determination
                    $desktop_img = !empty($uni['alt_desktop_img']) ? $uni['alt_desktop_img'] : (!empty($uni['campus_img']) ? $uni['campus_img'] : '');
                    $mobile_img = !empty($uni['alt_mobile_img']) ? $uni['alt_mobile_img'] : $desktop_img;
                    $fallback_img = !empty($desktop_img) ? $desktop_img : $mobile_img;
                    $logo_src = !empty($uni['logo_url']) ? $uni['logo_url'] : '';

                    // Format course names for JSON data attribute
                    $courses_json = htmlspecialchars(json_encode(array_map(function ($c) use ($uni) {
                        $display_c_name = !empty($c['display_name']) ? $c['display_name'] : '';
                        if (empty($display_c_name)) {
                            $c_mode = !empty($c['mode']) ? trim($c['mode']) : (!empty($uni['mode']) ? trim($uni['mode']) : 'Online');
                            if (stripos($c_mode, 'Distance') !== false && stripos($c_mode, 'Online') === false) {
                                $clean_mode = 'Distance';
                            } elseif (stripos($c_mode, 'Online') !== false && stripos($c_mode, 'Distance') === false) {
                                $clean_mode = 'Online';
                            } else {
                                $clean_mode = $c_mode;
                            }
                            $c_name = trim($c['short_name'] ?? '');
                            if (!empty($clean_mode) && stripos($c_name, $clean_mode) !== 0) {
                                $display_c_name = $clean_mode . ' ' . $c_name;
                            } else {
                                $display_c_name = $c_name;
                            }
                        }
                        return [
                            'name' => $display_c_name,
                            'full' => $c['full_name']
                        ];
                    }, $courses)), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="<?php echo esc_attr($card_class); ?>" id="uni-alt-card-<?php echo esc_attr($uni_id); ?>" <?php echo $card_style; ?>>
                        <!-- Top-Right View Sample Degree Link -->
                        <div class="sode-alt-top-actions">
                            <button type="button" class="sode-alt-sample-btn sode-open-sample-modal"
                                data-uni-name="<?php echo esc_attr($uni_name); ?>"
                                data-sample-img="<?php echo esc_url($sample_img); ?>"
                                data-uni-slug="<?php echo esc_attr($uni_slug); ?>" data-courses='<?php echo $courses_json; ?>'>
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>View Sample Degree</span>
                            </button>
                        </div>

                        <div class="sode-alt-card-main">
                            <!-- Left: Image Box -->
                            <div class="sode-alt-img-box">
                                <?php if (!empty($fallback_img)): ?>
                                    <picture class="sode-alt-picture">
                                        <?php if (!empty($mobile_img)): ?>
                                            <source media="(max-width: 768px)" srcset="<?php echo esc_url($mobile_img); ?>">
                                        <?php endif; ?>
                                        <?php if (!empty($desktop_img)): ?>
                                            <source media="(min-width: 769px)" srcset="<?php echo esc_url($desktop_img); ?>">
                                        <?php endif; ?>
                                        <img src="<?php echo esc_url($fallback_img); ?>"
                                            alt="<?php echo esc_attr($display_uni_name); ?>" class="sode-alt-img" loading="lazy">
                                    </picture>
                                <?php else: ?>
                                    <div class="sode-alt-placeholder">
                                        <?php if (!empty($logo_src)): ?>
                                            <img src="<?php echo esc_url($logo_src); ?>" alt="<?php echo esc_attr($display_uni_name); ?>"
                                                class="sode-alt-placeholder-logo">
                                        <?php else: ?>
                                            <div class="sode-alt-placeholder-badge">
                                                <?php echo esc_html(substr($uni['short_name'] ?: $uni_name, 0, 3)); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="sode-alt-placeholder-name"><?php echo esc_html($display_uni_name); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Right: Info Box -->
                            <div class="sode-alt-info-box">
                                <h3 class="sode-alt-uni-title"><?php echo esc_html($display_uni_name); ?></h3>

                                <?php if (!empty($uni['alt_description'])): ?>
                                    <div class="sode-alt-uni-desc"><?php echo esc_html($uni['alt_description']); ?></div>
                                <?php endif; ?>

                                <div class="sode-alt-meta-row">
                                    <?php if (!empty($uni['location'])): ?>
                                        <div class="sode-alt-meta-item">
                                            <span class="sode-alt-meta-label">Location :</span>
                                            <span class="sode-alt-meta-val"><?php echo esc_html($uni['location']); ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($uni['approvals_string'])): ?>
                                        <div class="sode-alt-meta-item">
                                            <span class="sode-alt-meta-label">Approvals :</span>
                                            <span class="sode-alt-meta-val"><?php echo esc_html($uni['approvals_string']); ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($uni['advantage_text'])): ?>
                                        <div class="sode-alt-meta-item">
                                            <span class="sode-alt-meta-label">Advantage :</span>
                                            <span class="sode-alt-meta-val"><?php echo esc_html($uni['advantage_text']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Action Buttons -->
                                <?php
                                $alt_learn_url = trim((string) ($uni['alt_learn_more_url'] ?? ''));
                                $has_alt_learn_url = ($alt_learn_url !== '' && $alt_learn_url !== '#' && stripos($alt_learn_url, 'javascript:') !== 0);
                                ?>
                                <div class="sode-alt-btn-group">
                                    <?php if ($has_alt_learn_url): ?>
                                        <a href="<?php echo esc_url($alt_learn_url); ?>" target="_blank" rel="noopener noreferrer"
                                            class="sode-alt-btn-learn">
                                            Learn More
                                        </a>
                                    <?php endif; ?>

                                    <button type="button" class="sode-alt-btn-help applynow"
                                        data-uni-name="<?php echo esc_attr($uni_name); ?>"
                                        data-uni-slug="<?php echo esc_attr($uni_slug); ?>">
                                        Get Help
                                    </button>

                                    <button type="button" class="sode-alt-btn-courses sode-toggle-courses"
                                        data-target="courses-wrap-<?php echo esc_attr($uni_id); ?>">
                                        <span>View Course List</span>
                                        <svg class="sode-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="6 9 12 15 18 9"></polyline>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Courses Table Accordion -->
                        <div class="sode-alt-courses-wrap" id="courses-wrap-<?php echo esc_attr($uni_id); ?>">
                            <div class="sode-alt-table-scroll">
                                <table class="sode-alt-table">
                                    <thead>
                                        <tr>
                                            <th>COURSES</th>
                                            <th>ELIGIBILITY CRITERIA</th>
                                            <th>FEE PER SEMESTER</th>
                                            <th>COURSE DETAILS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($courses)): ?>
                                            <?php foreach ($courses as $c): 
                                                $display_course_name = !empty($c['display_name']) ? $c['display_name'] : '';
                                                if (empty($display_course_name)) {
                                                    $c_mode = !empty($c['mode']) ? trim($c['mode']) : (!empty($uni['mode']) ? trim($uni['mode']) : 'Online');
                                                    if (stripos($c_mode, 'Distance') !== false && stripos($c_mode, 'Online') === false) {
                                                        $clean_mode = 'Distance';
                                                    } elseif (stripos($c_mode, 'Online') !== false && stripos($c_mode, 'Distance') === false) {
                                                        $clean_mode = 'Online';
                                                    } else {
                                                        $clean_mode = $c_mode;
                                                    }
                                                    $c_name = trim($c['short_name'] ?? '');
                                                    if (!empty($clean_mode) && stripos($c_name, $clean_mode) !== 0) {
                                                        $display_course_name = $clean_mode . ' ' . $c_name;
                                                    } else {
                                                        $display_course_name = $c_name;
                                                    }
                                                }
                                                $main_course_url = trim((string) ($c['main_domain_course_link'] ?? ''));
                                                $has_course_url = ($main_course_url !== '' && $main_course_url !== '#' && stripos($main_course_url, 'javascript:') !== 0);
                                            ?>
                                                <tr>
                                                    <td class="sode-alt-course-name"><?php echo esc_html($display_course_name); ?></td>
                                                    <td class="sode-alt-course-elig">
                                                        <?php 
                                                            $elig_disp = !empty($c['eligibility_text']) ? $c['eligibility_text'] : '';
                                                            if (empty($elig_disp) && function_exists('sode_resolve_course_eligibility')) {
                                                                $elig_disp = sode_resolve_course_eligibility($c);
                                                            }
                                                            if (empty($elig_disp)) {
                                                                $elig_disp = '10+2 / Graduation as per university norms';
                                                            }
                                                            echo esc_html($elig_disp);
                                                        ?>
                                                    </td>
                                                    <td class="sode-alt-course-fee">
                                                        <?php echo esc_html(sode_alt_format_fee($c['per_semester_fee'])); ?>
                                                    </td>
                                                    <td class="sode-alt-course-details">
                                                        <?php if ($has_course_url): ?>
                                                            <a href="<?php echo esc_url($main_course_url); ?>" target="_blank" rel="noopener noreferrer"
                                                                class="sode-alt-course-learn-btn">
                                                                Learn More
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="sode-alt-course-no-link">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" style="text-align:center; padding: 18px; color: #64748b;">
                                                    Courses and fee structure details available upon counseling request.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_unis > $visible_limit): ?>
                <div class="sode-alt-view-more-wrap">
                    <button type="button" class="sode-alt-view-more-btn" data-target="<?php echo esc_attr($uid); ?>">
                        <span class="sode-alt-view-more-text">View More</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                            stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <!-- ========================================================= -->
        <!-- POPUP: SAMPLE DEGREE MODAL (ONLY HEADING & IMAGE)        -->
        <!-- ========================================================= -->
        <div id="sodeAltSampleModal" class="sode-alt-modal-overlay">
            <div class="sode-alt-modal-box is-wide">
                <button type="button" class="sode-alt-modal-close sode-close-modal" aria-label="Close">&times;</button>
                <div class="sode-alt-modal-head">
                    <h3 class="sode-alt-modal-title" id="sodeSampleModalTitle">Sample Degree</h3>
                </div>
                <div class="sode-alt-modal-body">
                    <div id="sodeSampleModalContent" class="sode-degree-preview-container">
                        <!-- Injected via JavaScript (Only Image or Clean Preview) -->
                    </div>
                </div>
            </div>
        </div>

        <!-- SODE ALTERNATIVE UNIVERSITIES CLIENT SCRIPT -->
        <script>
            (function () {
                function initAlternateUniversities() {
                    // 1. Accordion Toggle: View Course List ▾
                    const toggleBtns = document.querySelectorAll('.sode-toggle-courses');
                    toggleBtns.forEach(btn => {
                        if (btn.dataset.initialized) return;
                        btn.dataset.initialized = 'true';

                        btn.addEventListener('click', function (e) {
                            e.preventDefault();
                            const targetId = this.dataset.target;
                            const wrap = document.getElementById(targetId);
                            if (!wrap) return;

                            const isOpen = wrap.classList.contains('is-open');
                            if (isOpen) {
                                wrap.classList.remove('is-open');
                                this.classList.remove('is-active');
                                const span = this.querySelector('span');
                                if (span) span.textContent = 'View Course List';
                            } else {
                                wrap.classList.add('is-open');
                                this.classList.add('is-active');
                                const span = this.querySelector('span');
                                if (span) span.textContent = 'Hide Course List';
                            }
                        });
                    });

                    // 2. Sample Degree Modal (Only Heading & Image)
                    const sampleModal = document.getElementById('sodeAltSampleModal');
                    const sampleModalTitle = document.getElementById('sodeSampleModalTitle');
                    const sampleModalContent = document.getElementById('sodeSampleModalContent');

                    function closeSampleModal() {
                        if (sampleModal) sampleModal.classList.remove('is-visible');
                        document.body.style.overflow = '';
                    }

                    document.querySelectorAll('.sode-close-modal').forEach(b => {
                        b.addEventListener('click', closeSampleModal);
                    });

                    if (sampleModal) {
                        sampleModal.addEventListener('click', function (e) {
                            if (e.target === this) closeSampleModal();
                        });
                    }

                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') closeSampleModal();
                    });

                    // Preload all sample degree images into memory cache so they open with 0ms delay
                    const sampleImageCache = {};
                    function preloadSampleImage(url) {
                        if (!url) return null;
                        const cleanUrl = url.trim();
                        if (!cleanUrl) return null;
                        if (sampleImageCache[cleanUrl]) return sampleImageCache[cleanUrl];
                        const img = new Image();
                        img.decoding = 'async';
                        img.src = cleanUrl;
                        sampleImageCache[cleanUrl] = img;
                        return img;
                    }

                    const sampleBtns = document.querySelectorAll('.sode-open-sample-modal');
                    sampleBtns.forEach(btn => {
                        const sampleImg = btn.dataset.sampleImg;
                        if (sampleImg) {
                            preloadSampleImage(sampleImg);
                            // Also preload immediately on hover / touchstart
                            btn.addEventListener('mouseenter', () => preloadSampleImage(sampleImg), { passive: true });
                            btn.addEventListener('touchstart', () => preloadSampleImage(sampleImg), { passive: true });
                        }

                        if (btn.dataset.initialized) return;
                        btn.dataset.initialized = 'true';

                        btn.addEventListener('click', function (e) {
                            e.preventDefault();
                            const uniName = this.dataset.uniName || 'University';
                            const sampleImg = this.dataset.sampleImg ? this.dataset.sampleImg.trim() : '';

                            if (sampleModalTitle) {
                                sampleModalTitle.textContent = uniName + ' - Sample Degree';
                            }

                            if (sampleModalContent) {
                                if (sampleImg !== '') {
                                    const cached = preloadSampleImage(sampleImg);
                                    const imgEl = document.createElement('img');
                                    imgEl.className = 'sode-degree-img';
                                    imgEl.alt = uniName + ' Sample Degree';
                                    imgEl.decoding = 'async';
                                    imgEl.setAttribute('fetchpriority', 'high');
                                    imgEl.src = sampleImg;

                                    if (cached && cached.complete && cached.naturalWidth > 0) {
                                        // Image is already loaded in browser cache - render instantly with 0ms wait!
                                        imgEl.classList.add('is-loaded');
                                        sampleModalContent.innerHTML = '';
                                        sampleModalContent.appendChild(imgEl);
                                    } else {
                                        // Cold load fallback: spinner then smooth fade in
                                        sampleModalContent.innerHTML = '<div class="sode-degree-spinner" aria-hidden="true"></div>';
                                        imgEl.onload = function () {
                                            imgEl.classList.add('is-loaded');
                                            const spinner = sampleModalContent.querySelector('.sode-degree-spinner');
                                            if (spinner) spinner.remove();
                                        };
                                        imgEl.onerror = function () {
                                            sampleModalContent.innerHTML = `
                                                <div style="padding: 40px 20px; text-align: center; color: #64748b; font-size: 15px;">
                                                    Sample Degree image could not be loaded. Please try again later.
                                                </div>
                                            `;
                                        };
                                        sampleModalContent.appendChild(imgEl);
                                    }
                                } else {
                                    sampleModalContent.innerHTML = `
                                        <div style="padding: 40px 20px; text-align: center; color: #64748b; font-size: 15px;">
                                            <svg style="width:48px; height:48px; margin:0 auto 12px; display:block; stroke:#94a3b8;" viewBox="0 0 24 24" fill="none" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                <polyline points="21 15 16 10 5 21"></polyline>
                                            </svg>
                                            Sample Degree image for <strong>${uniName}</strong> will be updated soon.
                                        </div>
                                    `;
                                }
                            }

                            if (sampleModal) sampleModal.classList.add('is-visible');
                            document.body.style.overflow = 'hidden';
                        });
                    });

                    // 3. View More / View Less Toggle
                    const viewMoreBtns = document.querySelectorAll('.sode-alt-view-more-btn');
                    viewMoreBtns.forEach(btn => {
                        if (btn.dataset.initialized) return;
                        btn.dataset.initialized = 'true';

                        btn.addEventListener('click', function (e) {
                            e.preventDefault();
                            const targetId = btn.dataset.target;
                            const container = (targetId ? document.getElementById(targetId) : null) || btn.closest('.sode-alt-container');
                            if (!container) return;

                            const extraCards = container.querySelectorAll('.sode-alt-card-extra');
                            if (!extraCards.length) return;

                            const isCurrentlyExpanded = container.classList.contains('is-expanded') || btn.classList.contains('is-expanded');
                            const textSpan = btn.querySelector('.sode-alt-view-more-text');

                            if (isCurrentlyExpanded) {
                                container.classList.remove('is-expanded');
                                extraCards.forEach(card => {
                                    card.classList.remove('is-expanded-card');
                                    card.style.setProperty('display', 'none', 'important');
                                });
                                btn.classList.remove('is-expanded');
                                if (textSpan) textSpan.textContent = 'View More';

                                const rect = container.getBoundingClientRect();
                                if (rect.top < 0) {
                                    container.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                }
                            } else {
                                container.classList.add('is-expanded');
                                extraCards.forEach(card => {
                                    card.classList.add('is-expanded-card');
                                    card.style.setProperty('display', 'block', 'important');
                                });
                                btn.classList.add('is-expanded');
                                if (textSpan) textSpan.textContent = 'View Less';
                            }
                        });
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initAlternateUniversities);
                } else {
                    initAlternateUniversities();
                }
            })();
        </script>
        <?php
        return ob_get_clean();
    }
}

// --------------------------------------------------------------------
// Register Shortcodes
// --------------------------------------------------------------------
if (function_exists('add_shortcode')) {
    add_shortcode('alternative_universities', 'sode_alternate_universities_render');
    add_shortcode('alternate_universities', 'sode_alternate_universities_render');
    add_shortcode('alternatives_universities', 'sode_alternate_universities_render');
    add_shortcode('alternate_university_list', 'sode_alternate_universities_render');
    add_shortcode('alternative_university_list', 'sode_alternate_universities_render');
    add_shortcode('alternatives_list', 'sode_alternate_universities_render');
}
