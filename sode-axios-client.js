/**
 * ====================================================================
 * SODE Central Universal Client Engine (Ultra Fast Priority Paint & Full Modals)
 * File: sode-axios-client.js - Version 8.0
 * 
 * 1. Legal Popups: Disclaimer, Privacy Policy, Terms & Conditions popups.
 * 2. URL Key Cleanup: Replaces {DSU_LOWER}, {UNI_LOWER}, {UNIVERSITY_SLUG} across all links.
 * 3. Inner Page Form Popups: Working Counseling, Brochure, Compare modals.
 * 4. Direct CRM Integration: Sends leads to central admin API with 0 PHP plugins needed.
 * 5. Instant Hero Priority Pipeline: Decoupled from slow batch Promise.all.
 * 6. Zero Scroll-Jump Armor: Blocks empty "#" jumps and resets.
 * ====================================================================
 */
(function () {
    'use strict';

    const BASE_URL = 'https://admin.distanceeducationschool.com';
    window.SODE_BASE_URL = BASE_URL;

    // 0. Ensure Anti-Flash Armor style is unconditionally active in DOM
    let afStyle = document.getElementById('sode-anti-flash');
    if (!afStyle) {
        afStyle = document.createElement('style');
        afStyle.id = 'sode-anti-flash';
        afStyle.setAttribute('data-nowprocket', '1');
        afStyle.setAttribute('data-no-optimize', '1');
        (document.head || document.documentElement).appendChild(afStyle);
    }
    afStyle.textContent = `
        .elementor-widget-shortcode:not(.sode-hydrated),
        .elementor-widget-shortcode:not(.sode-hydrated) *,
        .elementor-shortcode:not(.sode-hydrated),
        .elementor-shortcode:not(.sode-hydrated) *,
        .wp-block-shortcode:not(.sode-hydrated),
        .wp-block-shortcode:not(.sode-hydrated) *,
        [data-widget_type*="shortcode"]:not(.sode-hydrated),
        [data-widget_type*="shortcode"]:not(.sode-hydrated) *,
        [class*="shortcode"]:not(.sode-hydrated),
        [class*="shortcode"]:not(.sode-hydrated) * {
            visibility: hidden !important;
            opacity: 0 !important;
            font-size: 0 !important;
            color: transparent !important;
            line-height: 0 !important;
        }
        .sode-hydrated,
        .sode-hydrated *,
        .sode-rendered-component,
        .sode-rendered-component *,
        .sode-rendered-inline,
        .sode-rendered-inline * {
            visibility: visible !important;
            opacity: 1 !important;
            font-size: inherit;
            color: inherit;
            line-height: inherit;
        }
        .sode-rendered-inline {
            display: inline !important;
        }
    `;

    // Comprehensive list of known shortcodes
    const knownShortcodes = [
        'edu_banner', 'banner',
        'latest_news', 'news', 'news_marquee', 'universal_news',
        'announcements_list', 'recent_announcements', 'announcements', 'university_announcements', 'uni_announcements', 'inner_page_news',
        'university_courses', 'courses', 'sode_courses_table', 'uni_courses', 'university_programs',
        'university_courses_list', 'courses_list', 'uni_courses_list', 'uni_courses_text',
        'university_eligibility_table', 'eligibility_table', 'uni_eligibility_table', 'courses_eligibility_table', 'university_eligibility', 'uni_eligibility',
        'university_eligibility_text', 'uni_eligibility_text', 'courses_eligibility_text', 'eligibility_text', 'course_eligibility', 'course_eligibility_text',
        'subdomain_programmes_table', 'university_programmes_table', 'uni_programmes_table', 'ugc_deb_approved_courses_table', 'university_ugc_courses_table',
        'compare_universities_table', 'universities_comparison_table', 'compare_universities_fees', 'universities_fee_comparison', 'alternate_universities_fees', 'alternate_universities_fees_table', 'subdomain_fees_table', 'subdomain_course_fees_table', 'university_fees_table', 'uni_fees_table', 'programs_table', 'university_programs_table',
        'course_syllabus', 'syllabus', 'uni_syllabus', 'university_course_syllabus', 'uni_course_syllabus',
        'course_fees', 'course_fee_table', 'course_fee', 'fee_table', 'fee_structure', 'university_course_fees', 'uni_course_fees',
        'course_specializations', 'course_specialization_table', 'course_specialization', 'specializations_table', 'university_course_specializations', 'uni_course_specializations',
        'job_roles_table', 'job_roles', 'course_job_roles', 'job_roles_salary',
        'course_table', 'universities_table', 'course_universities', 'top_universities',
        'sample_degree', 'university_sample_degree', 'uni_sample_degree', 'sample_degree_card', 'sample_degree_image', 'sample_degree_button', 'sample_degree_url',
        'custom_lead_form', 'lead_form', 'counseling_lead_form', 'counseling_form', 'lead_form_box', 'sode_lead_form',
        'counseling_button', 'counseling_btn', 'apply_now_button', 'free_counseling_button', 'applynow_button',
        'application_process', 'university_application_process', 'uni_application_process', 'idol_application_process', 'admission_process', 'sode_application_process',
        'university_dates', 'important_dates', 'uni_important_dates', 'admission_dates', 'dates_table', 'university_dates_table', 'admission_last_date',
        'alternate_universities', 'alternative_universities', 'alternatives_universities', 'alternate_university_list', 'alternative_university_list', 'alternatives_list',
        'legal_popups', 'disclaimer_popup', 'privacy_popup', 'terms_popup',
        'footer', 'universal_footer', 'sode_footer', 'footer_section'
    ];

    // Robust Quote-Aware Shortcode Extractor (Handles nested brackets like [UNIVERSITY_NAME] and unbalanced quotes like max_width=500px")
    function extractShortcodesFromText(text) {
        if (!text || text.indexOf('[') === -1 || text.indexOf(']') === -1) return [];

        const results = [];
        const len = text.length;
        let i = 0;

        while (i < len) {
            const start = text.indexOf('[', i);
            if (start === -1) break;

            let tagEnd = start + 1;
            while (tagEnd < len && /[a-zA-Z0-9_-]/.test(text[tagEnd])) {
                tagEnd++;
            }
            const tag = text.substring(start + 1, tagEnd).toLowerCase();

            if (tag && knownShortcodes.includes(tag)) {
                let inQuotes = false;
                let quoteChar = '';
                let j = tagEnd;
                let foundEnd = -1;

                while (j < len) {
                    const ch = text[j];
                    const isQuote = (ch === '"' || ch === "'" || ch === '\u201C' || ch === '\u201D' || ch === '\u2018' || ch === '\u2019');
                    if (isQuote && text[j - 1] !== '\\') {
                        if (!inQuotes) {
                            // Only treat quote as opening if preceded by '=' or whitespace (prevents unbalanced typos like max_width=500px" from breaking parser)
                            let p = j - 1;
                            while (p >= tagEnd && /\s/.test(text[p])) p--;
                            if (p < tagEnd || text[p] === '=' || /\s/.test(text[j - 1])) {
                                inQuotes = true;
                                quoteChar = ch;
                            }
                        } else if (
                            quoteChar === ch ||
                            (quoteChar === '\u201C' && ch === '\u201D') ||
                            (quoteChar === '"' && (ch === '\u201D' || ch === '\u201C')) ||
                            (quoteChar === '\u2018' && ch === '\u2019') ||
                            (quoteChar === "'" && (ch === '\u2019' || ch === '\u2018'))
                        ) {
                            inQuotes = false;
                            quoteChar = '';
                        }
                    } else if (ch === ']' && !inQuotes) {
                        foundEnd = j;
                        break;
                    }
                    j++;
                }

                // Fallback for truly unclosed quotes (e.g. attr="value]): track bracket depth directly
                if (foundEnd === -1) {
                    let depth = 1;
                    let k = tagEnd;
                    while (k < len) {
                        if (text[k] === '[') depth++;
                        else if (text[k] === ']') {
                            depth--;
                            if (depth === 0) {
                                foundEnd = k;
                                break;
                            }
                        }
                        k++;
                    }
                }

                if (foundEnd !== -1) {
                    const raw = text.substring(start, foundEnd + 1);
                    results.push({ name: tag, raw: raw });
                    i = foundEnd + 1;
                    continue;
                }
            }
            i = start + 1;
        }

        return results;
    }

    // Reveal ONLY widgets that were genuinely server-rendered (never mark raw unrendered shortcode wrappers as sode-hydrated!)
    function unhideRenderedWidgets() {
        const widgets = document.querySelectorAll('.elementor-widget-shortcode, .elementor-shortcode, .wp-block-shortcode, [data-widget_type*="shortcode"]');
        widgets.forEach(el => {
            if (el.classList.contains('sode-hydrated')) return;
            const txt = (el.textContent || '').trim();
            if (extractShortcodesFromText(txt).length > 0) return;
            if (
                (!txt.startsWith('[') || !txt.endsWith(']')) ||
                el.querySelector('.sode-rendered-component, .edu-banner-desktop, .sode-news-card-wrapper, .sode-courses-wrapper, .sode-footer-wrap, .sode-programs-table-wrapper, .sode-uni-fees-table-wrap, .sode-uni-programmes-table-wrap, .sode-alt-container, .sode-announcements-box, .sode-sample-degree-root, .idolx-section, table, section')
            ) {
                el.classList.add('sode-hydrated');
            }
        });
    }
    unhideRenderedWidgets();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', unhideRenderedWidgets);
    }

    // Lazy Lead Token Loader (only fetches when user interacts with or submits a form)
    let leadTokenPromise = null;
    function ensureLeadToken() {
        if (window.sodeSessionToken) {
            return Promise.resolve({ success: true, data: window.sodeSessionToken });
        }
        if (!leadTokenPromise) {
            leadTokenPromise = fetch(`${BASE_URL}/admin/api/render_component.php?component=get_lead_token`)
                .then(res => res.json())
                .then(res => {
                    if (res && res.success) {
                        window.sodeSessionToken = res.data;
                    }
                    return res;
                })
                .catch(() => null);
        }
        return leadTokenPromise;
    }

    document.addEventListener('focusin', function (e) {
        if (e.target && e.target.closest && e.target.closest('.customLeadForm')) {
            ensureLeadToken();
        }
    }, { passive: true });

    // Suppress Browser PWA "Install App" Icon in Address Bar
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        return false;
    });

    // Intercept local WordPress get_lead_token to eliminate 400 Bad Request error when plugin is deactivated
    const _origFetch = window.fetch;
    window.fetch = function (resource, init) {
        const urlStr = typeof resource === 'string' ? resource : (resource && resource.url ? resource.url : '');
        if (urlStr.indexOf('admin-ajax.php') !== -1 && urlStr.indexOf('action=get_lead_token') !== -1) {
            const token = window.sodeSessionToken || ('tok_' + Math.random().toString(36).substring(2) + Date.now().toString(36));
            window.sodeSessionToken = token;
            return Promise.resolve(new Response(JSON.stringify({ success: true, data: token }), {
                status: 200,
                headers: { 'Content-Type': 'application/json' }
            }));
        }
        return _origFetch.apply(this, arguments);
    };

    // 1. Detect University Slug from Subdomain
    function getUniSlug() {
        const host = window.location.hostname.toLowerCase();
        const parts = host.split('.');
        if (parts.length >= 3 && !['www', 'mail', 'admin', 'cpanel', 'webmail'].includes(parts[0])) {
            return parts[0];
        }
        return 'dsu';
    }

    const uniSlug = getUniSlug();
    const storagePrefix = 'sode_v9_' + uniSlug + '_';
    const pagePath = window.location.pathname;
    const currentYear = new Date().getFullYear().toString();

    // 0. UTM Parameter Parser and LocalStorage Persistence across navigation
    function getUTMParam(p, def) {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has(p) && urlParams.get(p)) return urlParams.get(p);

            const hash = window.location.hash;
            if (hash.includes('?')) {
                const hashParams = new URLSearchParams(hash.substring(hash.indexOf('?') + 1));
                if (hashParams.has(p) && hashParams.get(p)) return hashParams.get(p);
            }

            const stored = localStorage.getItem('sode_' + p) || localStorage.getItem(p);
            if (stored) return stored;
        } catch (e) {}
        return def || '';
    }

    // Auto-capture UTMs from landing URL into localStorage
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(p => {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            let val = urlParams.get(p);
            if (!val && window.location.hash.includes('?')) {
                const hashParams = new URLSearchParams(window.location.hash.substring(window.location.hash.indexOf('?') + 1));
                val = hashParams.get(p);
            }
            if (val) {
                localStorage.setItem('sode_' + p, val);
                localStorage.setItem(p, val);
            }
        } catch (e) {}
    });

    // 1. Dynamic Key Store (Zero hardcoded university/key dictionaries)
    let activeKeys = {
        '$YEAR$': currentYear,
        '{YEAR}': currentYear,
        '[YEAR]': currentYear,
        '{DSU_LOWER}': uniSlug,
        '{UNI_LOWER}': uniSlug,
        '{UNIVERSITY_SLUG}': uniSlug,
        '{UNI_SLUG}': uniSlug
    };

    const CLIENT_KEYS_TTL = 3600 * 1000;      // 1 hour browser cache
    const CLIENT_COMP_TTL = 3600 * 1000;      // 1 hour component cache
    const CLIENT_CHROME_TTL = 6 * 3600 * 1000; // 6 hour modals & widget cache

    function isCacheFresh(tsKey, ttlMs) {
        try {
            const ts = parseInt(localStorage.getItem(tsKey) || '0', 10);
            return ts > 0 && (Date.now() - ts) < ttlMs;
        } catch (e) {
            return false;
        }
    }

    // Load persisted dynamic keys from storage (0ms instant render on repeat visits)
    let hasFreshKeys = false;
    try {
        const savedKeys = localStorage.getItem(storagePrefix + 'keys');
        if (savedKeys) {
            const parsed = JSON.parse(savedKeys);
            if (parsed && typeof parsed === 'object') {
                Object.assign(activeKeys, parsed);
                hasFreshKeys = isCacheFresh(storagePrefix + 'keys_ts', CLIENT_KEYS_TTL);
            }
        }
    } catch (e) {}

    // 2. Dynamic Key Loader (Uses fresh localStorage first; otherwise cacheable GET)
    let earlyKeysPromise = hasFreshKeys
        ? Promise.resolve({ keys: activeKeys })
        : fetch(`${BASE_URL}/admin/api/get_global_keys.php?uni=${encodeURIComponent(uniSlug)}`, { priority: 'high' })
            .then(res => res.json())
            .then(data => {
                if (data && (data.keys || data.data)) {
                    const fetchedKeys = data.keys || data.data;
                    Object.assign(activeKeys, fetchedKeys);
                    try {
                        localStorage.setItem(storagePrefix + 'keys', JSON.stringify(activeKeys));
                        localStorage.setItem(storagePrefix + 'keys_ts', String(Date.now()));
                    } catch (e) {}
                    replaceDOMKeys(activeKeys);
                }
                return data;
            })
            .catch(() => null);

    // 3. Modals Preload (Uses 6h localStorage cache; otherwise cacheable GET)
    const modalsCacheKey = storagePrefix + 'popup_modals';
    let cachedModals = null;
    let hasFreshModals = false;
    try {
        cachedModals = localStorage.getItem(modalsCacheKey);
        hasFreshModals = !!cachedModals && isCacheFresh(modalsCacheKey + '_ts', CLIENT_CHROME_TTL);
    } catch (e) {}

    const earlyModalsPromise = hasFreshModals
        ? Promise.resolve(cachedModals)
        : fetch(`${BASE_URL}/admin/api/render_component.php?component=popup_modals&uni=${encodeURIComponent(uniSlug)}`)
            .then(res => res.text())
            .then(html => {
                if (html && html.trim()) {
                    try {
                        localStorage.setItem(modalsCacheKey, html);
                        localStorage.setItem(modalsCacheKey + '_ts', String(Date.now()));
                    } catch (e) {}
                }
                return html;
            })
            .catch(() => cachedModals || null);

    // 4. Gallabox WhatsApp Floating Widget Preload (Uses 6h localStorage cache; otherwise cacheable GET)
    const widgetCacheKey = storagePrefix + 'gallabox_widget';
    let cachedWidget = null;
    let hasFreshWidget = false;
    try {
        cachedWidget = localStorage.getItem(widgetCacheKey);
        hasFreshWidget = !!cachedWidget && isCacheFresh(widgetCacheKey + '_ts', CLIENT_CHROME_TTL);
    } catch (e) {}

    const earlyWidgetPromise = hasFreshWidget
        ? Promise.resolve(cachedWidget)
        : fetch(`${BASE_URL}/admin/api/render_component.php?component=gallabox_widget&uni=${encodeURIComponent(uniSlug)}`)
            .then(res => res.text())
            .then(html => {
                if (html && html.trim()) {
                    try {
                        localStorage.setItem(widgetCacheKey, html);
                        localStorage.setItem(widgetCacheKey + '_ts', String(Date.now()));
                    } catch (e) {}
                    injectGallaboxWidget(html);
                }
                return html;
            })
            .catch(() => cachedWidget || null);

    let gallaboxQueued = false;
    function injectGallaboxWidget(html) {
        if (!html || !html.trim() || window.__sodeGallaboxInjected || window.gbwawc || document.getElementById('sode-gallabox-widget-wrap') || document.querySelector('.gb-waw, #gb-waw-iframe')) return;
        if (!document.body) {
            if (gallaboxQueued) return;
            gallaboxQueued = true;
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => injectGallaboxWidget(html), { once: true });
            } else {
                window.addEventListener('load', () => injectGallaboxWidget(html), { once: true });
            }
            return;
        }
        window.__sodeGallaboxInjected = true;
        const wrap = document.createElement('div');
        wrap.id = 'sode-gallabox-widget-wrap';
        wrap.innerHTML = html;
        document.body.appendChild(wrap);
        runScripts(wrap);
    }

    function stripGallaboxFromModals(html) {
        if (!html) return html;
        return html.replace(/<!--\s*Gallabox WhatsApp\s*-->\s*<script\b[^>]*>[\s\S]*?<\/script>/gi, '')
                   .replace(/<script\b[^>]*>[\s\S]*?\bgbwawc\b[\s\S]*?<\/script>/gi, '');
    }

    // Microsecond 0 instant render from cache if available
    if (cachedWidget) {
        if (document.body) {
            injectGallaboxWidget(cachedWidget);
        } else {
            document.addEventListener('DOMContentLoaded', () => injectGallaboxWidget(cachedWidget));
        }
    }

    // Helper: Execute scripts inside dynamically inserted HTML
    function runScripts(container) {
        if (!container) return;
        const scripts = container.querySelectorAll('script');
        scripts.forEach(oldScript => {
            const newScript = document.createElement('script');
            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
            newScript.textContent = oldScript.textContent;
            oldScript.parentNode.replaceChild(newScript, oldScript);
        });
    }

    // 4. Parse Shortcode attributes cleanly
    function parseShortcode(raw) {
        if (!raw) return null;
        const cleaned = raw
            .replace(/[\u201C\u201D\u201E\u201F\u2033\u2036]/g, '"')
            .replace(/[\u2018\u2019\u201A\u201B\u2032\u2035]/g, "'")
            .replace(/&quot;/g, '"')
            .replace(/&#8220;|&#8221;/g, '"')
            .replace(/&#8216;|&#8217;/g, "'")
            .replace(/&amp;/g, '&');

        const tagMatch = cleaned.match(/^\[([a-zA-Z0-9_-]+)/);
        if (!tagMatch) return null;

        const tag = tagMatch[1].toLowerCase();
        const rawAttrs = cleaned.substring(tagMatch[0].length, cleaned.length - 1);
        const params = { uni: uniSlug, university: uniSlug };

        const attrRegex = /([a-zA-Z0-9_-]+)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'`=<>]+))/g;
        let m;
        while ((m = attrRegex.exec(rawAttrs)) !== null) {
            const key = m[1].toLowerCase();
            const val = m[2] !== undefined ? m[2] : (m[3] !== undefined ? m[3] : m[4]);
            params[key] = val;
        }

        return { tag, params };
    }

    // Helper: Mark all ancestor shortcode & widget containers as hydrated so anti-flash reveals them
    function markAncestorsHydrated(target) {
        if (!target) return;
        let curr = target;
        while (curr && curr !== document.body && curr !== document.documentElement) {
            if (curr.classList && (
                curr.classList.contains('elementor-widget-shortcode') ||
                curr.classList.contains('elementor-shortcode') ||
                curr.classList.contains('elementor-widget') ||
                curr.classList.contains('elementor-widget-container') ||
                curr.classList.contains('wp-block-shortcode')
            )) {
                curr.classList.add('sode-hydrated');
            }
            curr = curr.parentNode;
        }
    }

    // Helper: Safely insert rendered HTML replacing shortcode node or element
    function applyRenderedHTML(item, html) {
        if (!html) return;

        // Guaranteed university key replacement in the HTML string directly
        html = html
            .replace(/\{UNIVERSITY_NAME\}|\[UNIVERSITY_NAME\]|\$UNIVERSITY_NAME\$|\{\{UNIVERSITY_NAME\}\}/gi, activeKeys['{UNIVERSITY_NAME}'])
            .replace(/\{MODE\}|\[MODE\]|\$MODE\$|\{\{MODE\}\}/gi, activeKeys['{MODE}'])
            .replace(/\{UNIVERSITY_SHORT_NAME\}|\[UNIVERSITY_SHORT_NAME\]|\$UNIVERSITY_SHORT_NAME\$|\{UNI_SHORT_NAME\}|\[UNI_SHORT_NAME\]|\{UNI\}|\[UNI\]/gi, activeKeys['{UNIVERSITY_SHORT_NAME}'])
            .replace(/\{DSU_LOWER\}|\[DSU_LOWER\]|\$DSU_LOWER\$/gi, uniSlug)
            .replace(/\{UNI_LOWER\}|\[UNI_LOWER\]|\$UNI_LOWER\$/gi, uniSlug)
            .replace(/\{UNIVERSITY_SLUG\}|\[UNIVERSITY_SLUG\]|\$UNIVERSITY_SLUG\$/gi, uniSlug)
            .replace(/\$YEAR\$|\{YEAR\}|\[YEAR\]/gi, currentYear);

        if (activeKeys) {
            Object.entries(activeKeys).forEach(([k, v]) => {
                if (typeof v === 'string' && v.trim() !== '') {
                    html = html.split(k).join(v);
                }
            });
        }

        // Cache this specific component for instant 0ms reload
        try {
            const nowStr = String(Date.now());
            localStorage.setItem(storagePrefix + 'comp_' + item.raw, html);
            localStorage.setItem(storagePrefix + 'comp_ts_' + item.raw, nowStr);
            if (item.name === 'edu_banner' || item.name === 'banner') {
                localStorage.setItem(storagePrefix + 'hero_banner_' + pagePath, html);
                localStorage.setItem(storagePrefix + 'hero_banner_ts_' + pagePath, nowStr);
            }
            if (item.name === 'universal_footer' || item.name === 'footer' || item.name === 'sode_footer' || item.name === 'footer_section') {
                localStorage.setItem(storagePrefix + 'universal_footer', html);
                localStorage.setItem(storagePrefix + 'universal_footer_ts', nowStr);
            }
        } catch (e) {}

        const isBlock = /<(?:div|table|section|article|ul|ol|header|footer|form|nav|aside|h[1-6]|p)\b/i.test(html);

        if (item.element && item.element.parentNode) {
            const tag = isBlock ? 'div' : 'span';
            const wrapper = document.createElement(tag);
            wrapper.className = (isBlock ? 'sode-rendered-component' : 'sode-rendered-inline') + ' sode-' + item.name + ' sode-hydrated';
            if (!isBlock) wrapper.style.display = 'inline';
            wrapper.innerHTML = html;
            markAncestorsHydrated(item.element);
            item.element.parentNode.replaceChild(wrapper, item.element);
            item.element = wrapper;
            item.node = null;
            markAncestorsHydrated(wrapper);
            runScripts(wrapper);
            return;
        }

        if (item.node && item.node.parentNode) {
            const parent = item.node.parentNode;
            const textVal = item.node.nodeValue;
            markAncestorsHydrated(parent);
            if (parent.style && parent.style.visibility === 'hidden') {
                parent.style.visibility = '';
            }

            if (textVal.trim() === item.raw.trim()) {
                const tag = isBlock ? 'div' : 'span';
                const wrapper = document.createElement(tag);
                wrapper.className = (isBlock ? 'sode-rendered-component' : 'sode-rendered-inline') + ' sode-' + item.name + ' sode-hydrated';
                if (!isBlock) wrapper.style.display = 'inline';
                wrapper.innerHTML = html;

                if (isBlock && (parent.tagName === 'P' || parent.tagName === 'DIV' || parent.classList.contains('elementor-widget-container')) && parent.childNodes.length === 1) {
                    parent.parentNode.replaceChild(wrapper, parent);
                } else {
                    parent.replaceChild(wrapper, item.node);
                }
                item.element = wrapper;
                item.node = null;
                markAncestorsHydrated(wrapper);
                runScripts(wrapper);
            } else {
                const idx = textVal.indexOf(item.raw);
                if (idx !== -1) {
                    const beforeText = textVal.substring(0, idx);
                    const afterText = textVal.substring(idx + item.raw.length);

                    const span = document.createElement(isBlock ? 'div' : 'span');
                    span.className = (isBlock ? 'sode-rendered-component' : 'sode-rendered-inline') + ' sode-' + item.name + ' sode-hydrated';
                    if (!isBlock) span.style.display = 'inline';
                    span.innerHTML = html;

                    const frag = document.createDocumentFragment();
                    if (beforeText) frag.appendChild(document.createTextNode(beforeText));
                    frag.appendChild(span);
                    if (afterText) frag.appendChild(document.createTextNode(afterText));

                    parent.replaceChild(frag, item.node);
                    item.element = span;
                    item.node = null;
                    markAncestorsHydrated(span);
                    runScripts(span);
                }
            }
        }
    }

    // 5. Collect all shortcodes currently in the DOM (Safe, unpolluted, de-duplicated)
    function collectShortcodes() {
        if (!document.body) return [];

        const matchedItems = [];
        const handledWidgets = new WeakSet();

        const elementorWidgets = document.querySelectorAll('.elementor-shortcode, .elementor-widget-shortcode .elementor-widget-container');
        elementorWidgets.forEach(el => {
            if (el.classList.contains('sode-hydrated') || el.closest('.sode-hydrated')) return;
            const txt = el.textContent.trim();
            if (txt.startsWith('[') && txt.endsWith(']')) {
                const found = extractShortcodesFromText(txt);
                if (found.length === 1 && found[0].raw === txt) {
                    handledWidgets.add(el);
                    matchedItems.push({
                        element: el,
                        raw: txt,
                        name: found[0].name
                    });
                }
            }
        });

        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null, false);
        let node;

        while ((node = walker.nextNode())) {
            const parent = node.parentNode;
            if (!parent) continue;
            const tag = parent.tagName;
            if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEXTAREA' || tag === 'NOSCRIPT') continue;
            if (parent.classList && (parent.classList.contains('sode-hydrated') || parent.closest('.sode-hydrated'))) continue;
            if (handledWidgets.has(parent) || (parent.closest && handledWidgets.has(parent.closest('.elementor-shortcode, .elementor-widget-container')))) continue;

            const val = node.nodeValue;
            if (val && val.indexOf('[') !== -1 && val.indexOf(']') !== -1) {
                const found = extractShortcodesFromText(val);
                if (found.length > 0) {
                    if (parent && !parent.classList.contains('sode-hydrated') && val.trim().startsWith('[') && val.trim().endsWith(']')) {
                        parent.style.visibility = 'hidden';
                    }
                    found.forEach(sc => {
                        matchedItems.push({
                            node: node,
                            raw: sc.raw,
                            name: sc.name
                        });
                    });
                }
            }
        }

        // Deduplicate matchedItems
        const seen = new Set();
        const uniqueItems = [];
        matchedItems.forEach(it => {
            const key = it.element || it.node || it.raw;
            if (!seen.has(key)) {
                seen.add(key);
                uniqueItems.push(it);
            }
        });

        return uniqueItems;
    }

    // 6. Fast DOM Global Keys Replacement ({UNIVERSITY_NAME}, [UNIVERSITY_NAME], {DSU_LOWER}, {UNI_LOWER})
    function replaceDOMKeys(keys) {
        if (!keys || !Object.keys(keys).length || !document.body) return;
        Object.assign(activeKeys, keys);

        const replacements = {};

        Object.entries(activeKeys).forEach(([code, val]) => {
            const strVal = String(val);
            const raw = code.replace(/^\$|\$$/g, '').replace(/^\{|\}$/g, '').replace(/^\[|\]$/g, '').replace(/^#|#$/g, '').trim();
            if (!raw || raw.length <= 1) return;

            // STRICT: ONLY delimited patterns ({KEY}, [KEY], $KEY$, {{KEY}}) - NEVER bare words!
            [
                `{${raw}}`,
                `[${raw}]`,
                `$${raw}$`,
                `{{${raw}}}`,
                `{${raw.toLowerCase()}}`,
                `[${raw.toLowerCase()}]`,
                `$${raw.toLowerCase()}$`
            ].forEach(p => {
                if (p && !replacements[p]) replacements[p] = strVal;
            });
        });

        const patterns = Object.keys(replacements).sort((a, b) => b.length - a.length);

        function walk(node) {
            if (!node) return;
            if (node.nodeType === 3) {
                let t = node.textContent;
                let changed = false;

                patterns.forEach(p => {
                    if (t.indexOf(p) !== -1) {
                        t = t.split(p).join(replacements[p]);
                        changed = true;
                    }
                });

                if (changed) {
                    if (t.indexOf('<') !== -1 && t.indexOf('>') !== -1) {
                        const span = document.createElement('span');
                        span.innerHTML = t;
                        while (span.firstChild) {
                            node.parentNode.insertBefore(span.firstChild, node);
                        }
                        node.parentNode.removeChild(node);
                        runScripts(span);
                    } else {
                        node.textContent = t;
                    }
                }
            } else if (node.nodeType === 1) {
                const tag = node.tagName;
                if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT') return;

                ['href', 'src', 'title', 'alt', 'placeholder', 'data-title', 'content'].forEach(attr => {
                    if (node.hasAttribute(attr)) {
                        let a = node.getAttribute(attr);
                        let ac = false;
                        patterns.forEach(p => {
                            if (a.indexOf(p) !== -1) {
                                a = a.split(p).join(replacements[p]);
                                ac = true;
                            }
                        });

                        // Extra shield: Clean any {DSU_LOWER}, {UNI_LOWER}, {UNIVERSITY_SLUG} in URLs
                        if (a.indexOf('_LOWER') !== -1 || a.indexOf('_lower') !== -1 || a.indexOf('SLUG') !== -1 || a.indexOf('slug') !== -1) {
                            const cleaned = a
                                .replace(/\{(?:[a-zA-Z0-9_-]+_)?(?:LOWER|lower)\}/g, uniSlug)
                                .replace(/\[(?:[a-zA-Z0-9_-]+_)?(?:LOWER|lower)\]/g, uniSlug)
                                .replace(/\{(?:UNI|UNIVERSITY)?_?SLUG\}/gi, uniSlug)
                                .replace(/\[(?:UNI|UNIVERSITY)?_?SLUG\]/gi, uniSlug)
                                .replace(/\{DSU_LOWER\}|\[DSU_LOWER\]/gi, uniSlug)
                                .replace(/\{UNI_LOWER\}|\[UNI_LOWER\]/gi, uniSlug);
                            if (cleaned !== a) {
                                a = cleaned;
                                ac = true;
                            }
                        }

                        if (ac) node.setAttribute(attr, a);
                    }
                });

                node.childNodes.forEach(walk);
            }
        }

        walk(document.body);
    }

    // 7. Instant 0ms Pre-Hydration from LocalStorage (Isolated per Shortcode & Page)
    function hydrateFromLocalCache(matchedItems) {
        if (!matchedItems || !matchedItems.length) return false;
        let hydratedCount = 0;

        try {
            // Clean legacy domain-wide banner key that caused cross-page text pollution
            localStorage.removeItem(storagePrefix + 'latest_hero_banner');
        } catch (e) {}

        matchedItems.forEach(item => {
            try {
                let cachedHtml = localStorage.getItem(storagePrefix + 'comp_' + item.raw);
                if (!cachedHtml && (item.name === 'edu_banner' || item.name === 'banner')) {
                    cachedHtml = localStorage.getItem(storagePrefix + 'hero_banner_' + pagePath);
                }
                if (!cachedHtml && (item.name === 'universal_footer' || item.name === 'footer' || item.name === 'sode_footer' || item.name === 'footer_section')) {
                    cachedHtml = localStorage.getItem(storagePrefix + 'universal_footer');
                }

                if (cachedHtml) {
                    applyRenderedHTML(item, cachedHtml);
                    hydratedCount++;
                }
            } catch (e) {}
        });

        if (hydratedCount > 0) {
            replaceDOMKeys(activeKeys);
            return true;
        }
        return false;
    }

    // 8. Dedicated Priority Hero Banner Pipeline (Per-page isolated & Instant 0ms Paint)
    function injectBannerPreload(bannerHTML) {
        if (!bannerHTML || !document.head) return;
        const deskMatch = bannerHTML.match(/\.edu-banner-desktop\b[^{]*\{[^}]*background-image:\s*url\(["']?([^"')]+)["']?\)/i);
        const mobMatch = bannerHTML.match(/\.edu-banner-mobile\b[^{]*\{[^}]*background-image:\s*url\(["']?([^"')]+)["']?\)/i);
        if (deskMatch && !document.querySelector(`link[rel="preload"][href="${deskMatch[1]}"]`)) {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'image';
            link.href = deskMatch[1];
            link.setAttribute('fetchpriority', 'high');
            link.setAttribute('media', '(min-width: 769px)');
            document.head.appendChild(link);
        }
        if (mobMatch && !document.querySelector(`link[rel="preload"][href="${mobMatch[1]}"]`)) {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'image';
            link.href = mobMatch[1];
            link.setAttribute('fetchpriority', 'high');
            link.setAttribute('media', '(max-width: 768px)');
            document.head.appendChild(link);
        }
    }

    const hydratedBanners = new Set();
    function renderBannerPriority(bannerItem) {
        if (!bannerItem || hydratedBanners.has(bannerItem.raw)) return;
        hydratedBanners.add(bannerItem.raw);

        // Step 1: Isolate Cache Strictly by URL pagePath and raw shortcode (NEVER leak homepage banner to inner pages!)
        const pageKey = storagePrefix + 'hero_banner_' + pagePath;
        const pageTsKey = storagePrefix + 'hero_banner_ts_' + pagePath;
        const compKey = storagePrefix + 'comp_' + bannerItem.raw;
        const compTsKey = storagePrefix + 'comp_ts_' + bannerItem.raw;
        const cached = localStorage.getItem(compKey) || localStorage.getItem(pageKey);
        const bannerFresh = !!cached && (isCacheFresh(compTsKey, CLIENT_COMP_TTL) || isCacheFresh(pageTsKey, CLIENT_COMP_TTL));

        if (cached) {
            // Instant 0ms paint from local cache
            injectBannerPreload(cached);
            applyRenderedHTML(bannerItem, cached);
            replaceDOMKeys(activeKeys);
            if (bannerFresh) {
                return;
            }
        } else {
            // Wipe raw shortcode text IMMEDIATELY (0ms) with a transparent invisible placeholder (no dark blue void)
            const placeholder = document.createElement('div');
            placeholder.className = 'sode-rendered-component sode-edu_banner';
            placeholder.style.cssText = 'min-height:480px; width:100%; visibility:hidden;';
            if (bannerItem.node && bannerItem.node.parentNode) {
                const parent = bannerItem.node.parentNode;
                parent.replaceChild(placeholder, bannerItem.node);
                bannerItem.element = placeholder;
                bannerItem.node = null;
            } else if (bannerItem.element) {
                bannerItem.element.innerHTML = '';
                bannerItem.element.appendChild(placeholder);
            }
        }

        // Step 2: Fetch via cacheable HTTP GET (zero OPTIONS preflight; POST fallback only if URL > 1900 chars)
        const parsed = parseShortcode(bannerItem.raw) || { tag: 'banner', params: { uni: uniSlug } };
        const qs = new URLSearchParams(Object.assign({ component: 'banner' }, parsed.params)).toString();
        const getUrl = `${BASE_URL}/admin/api/render_component.php?${qs}`;

        const bannerFetch = getUrl.length <= 1900
            ? fetch(getUrl, { priority: 'high' })
            : fetch(`${BASE_URL}/admin/api/render_component.php?component=banner`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(parsed.params),
                priority: 'high'
            });

        bannerFetch
        .then(res => res.text())
        .then(html => {
            if (html && html.indexOf('edu-banner') !== -1) {
                // If content is new or differed from old cache, update seamlessly
                injectBannerPreload(html);
                if (!cached || html !== cached) {
                    applyRenderedHTML(bannerItem, html);
                    replaceDOMKeys(activeKeys);
                }
                try {
                    const nowStr = String(Date.now());
                    localStorage.setItem(compKey, html);
                    localStorage.setItem(compTsKey, nowStr);
                    localStorage.setItem(pageKey, html);
                    localStorage.setItem(pageTsKey, nowStr);
                } catch (e) {}
            }
        })
        .catch(() => {});
    }

    // 9. Modal Management System (Counseling, Brochure, Compare, and Legal Modals)
    function ensureModalsInDOM(callback) {
        if (document.getElementById('counselingFormPopupOverlay') && document.getElementById('mainDisclaimerPopup')) {
            if (callback) callback();
            return;
        }

        earlyModalsPromise.then(modalsHtml => {
            if (modalsHtml && !document.getElementById('counselingFormPopupOverlay')) {
                const modalWrap = document.createElement('div');
                modalWrap.id = 'sode-footer-modals-wrap';
                modalWrap.innerHTML = stripGallaboxFromModals(modalsHtml);
                document.body.appendChild(modalWrap);
                runScripts(modalWrap);
                replaceDOMKeys(activeKeys);
            }
            if (callback) callback();
        });
    }

    // Preload modals into DOM during idle
    if (window.requestIdleCallback) {
        requestIdleCallback(() => ensureModalsInDOM());
    } else {
        setTimeout(() => ensureModalsInDOM(), 1500);
    }

    // Fallback Floating WhatsApp Button (Zero Dependencies, Activates if Gallabox is Blocked/Slow)
    setTimeout(function () {
        if (document.querySelector('iframe[src*="gallabox"], #gb-waw-iframe, .gb-waw, .gbwawc-widget, [class*="gallabox"]') || window.gbwawc || document.getElementById('sode-fallback-whatsapp-widget')) {
            return;
        }
        const phone = '917065777755';
        const uniName = activeKeys['{UNIVERSITY_NAME}'] || activeKeys['{UNI}'] || 'Dayananda Sagar University';
        const msg = encodeURIComponent(`Start Your ${uniName} Online Counseling with an Expert Now`);
        const waUrl = `https://api.whatsapp.com/send?phone=${phone}&text=${msg}`;

        const fallback = document.createElement('div');
        fallback.id = 'sode-fallback-whatsapp-widget';
        fallback.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:999990;display:flex;align-items:center;cursor:pointer;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;';
        fallback.innerHTML = `
            <a href="${waUrl}" target="_blank" rel="noopener noreferrer" style="text-decoration:none;display:flex;align-items:center;gap:10px;">
                <span style="background:#ffffff;color:#1e293b;font-size:14px;font-weight:600;padding:7px 14px;border-radius:20px;box-shadow:0 4px 15px rgba(0,0,0,0.18);position:relative;display:inline-block;white-space:nowrap;">
                    Get Help
                    <span style="position:absolute;right:-6px;top:50%;transform:translateY(-50%);width:0;height:0;border-top:6px solid transparent;border-bottom:6px solid transparent;border-left:7px solid #ffffff;"></span>
                </span>
                <span style="position:relative;width:60px;height:60px;background:#25D366;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 20px rgba(37,211,102,0.4);transition:transform 0.2s ease;">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="#ffffff"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.669-.699c.969.54 1.771.82 2.791.82 3.181 0 5.768-2.587 5.768-5.766.001-3.187-2.575-5.77-5.768-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.101.005.24-.038.376.289.144.346.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86.173.086.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.073.043.419-.101.824z"/></svg>
                    <span style="position:absolute;top:-2px;right:-2px;background:#e11d48;color:#ffffff;font-size:12px;font-weight:700;width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid #ffffff;box-shadow:0 2px 5px rgba(0,0,0,0.2);">1</span>
                </span>
            </a>
        `;
        if (document.body) {
            document.body.appendChild(fallback);
        }
    }, 3500);

    function openCounselingModal(courseName) {
        ensureModalsInDOM(() => {
            const overlay = document.getElementById('counselingFormPopupOverlay');
            if (overlay) {
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                if (courseName) {
                    const sel = overlay.querySelector('select[name="course"], input[name="course"]');
                    if (sel) sel.value = courseName;
                }
            }
        });
    }

    function openBrochureModal(courseName) {
        ensureModalsInDOM(() => {
            const overlay = document.getElementById('brochureFormPopupOverlay') || document.getElementById('counselingFormPopupOverlay');
            if (overlay) {
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                if (courseName) {
                    const sel = overlay.querySelector('select[name="course"], input[name="course"]');
                    if (sel) sel.value = courseName;
                }
            }
        });
    }

    function openCompareModal() {
        ensureModalsInDOM(() => {
            const overlay = document.getElementById('compareFormPopupOverlay') || document.getElementById('counselingFormPopupOverlay');
            if (overlay) {
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        });
    }

    function openLegalModal(type) {
        const map = {
            'disclaimer': 'mainDisclaimerPopup',
            'privacy': 'mainPrivacyPopup',
            'privacy-policy': 'mainPrivacyPopup',
            'terms': 'mainTermsPopup',
            'terms-conditions': 'mainTermsPopup'
        };
        const id = map[type] || 'mainDisclaimerPopup';

        ensureModalsInDOM(() => {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        });
    }

    // Expose Global Helper Functions
    window.openApplyModal = openCounselingModal;
    window.openCounselingModal = openCounselingModal;
    window.openBrochureModal = openBrochureModal;
    window.openCompareModal = openCompareModal;
    window.openMainPopup = function (id) {
        const el = document.getElementById(id);
        if (el) { el.classList.add('active'); document.body.style.overflow = 'hidden'; }
    };
    window.closeMainPopup = function (id) {
        const el = document.getElementById(id);
        if (el) { el.classList.remove('active'); document.body.style.overflow = ''; }
    };
    window.sodeToggleEligRows = function (tableId) {
        var wrapper = document.getElementById(tableId);
        if (!wrapper) return;
        var btn = wrapper.querySelector('.sode-elig-view-more-btn');
        var btnText = btn ? (btn.querySelector('.sode-btn-text') || btn) : null;
        var extraRows = wrapper.querySelectorAll('.sode-elig-row-extra');
        var isExpanded = wrapper.classList.contains('is-expanded');

        if (isExpanded) {
            extraRows.forEach(function (row) { row.style.display = 'none'; });
            wrapper.classList.remove('is-expanded');
            if (btnText && btn) {
                var moreCount = btn.getAttribute('data-more-count') || '';
                btnText.innerHTML = 'View More Courses' + (moreCount ? ' (' + moreCount + ' More)' : '') + ' &darr;';
            }
        } else {
            extraRows.forEach(function (row) { row.style.display = 'table-row'; });
            wrapper.classList.add('is-expanded');
            if (btnText) {
                btnText.innerHTML = 'View Less Courses &uarr;';
            }
        }
    };

    // 10. High-Performance Parallel Execution Engine for Remaining Components
    let isBatchExecuting = false;
    let hasPendingBatch = false;
    async function executeEngine() {
        if (isBatchExecuting) {
            hasPendingBatch = true;
            return;
        }
        isBatchExecuting = true;
        hasPendingBatch = false;

        const startTime = performance.now();
        const matchedItems = collectShortcodes();

        // 1. Prioritize Hero Banner Immediately (0ms)
        const bannerItem = matchedItems.find(it => it.name === 'edu_banner' || it.name === 'banner');
        if (bannerItem) {
            renderBannerPriority(bannerItem);
        }

        // 2. Instant Local Render for other components
        hydrateFromLocalCache(matchedItems);
        replaceDOMKeys(activeKeys);

        // 3. Prepare Batch Payload ONLY for missing or expired components (exclude freshly cached ones)
        const batchItems = {};
        matchedItems.forEach(item => {
            if (item.name === 'edu_banner' || item.name === 'banner') return;
            const compTsKey = storagePrefix + 'comp_ts_' + item.raw;
            const isFooter = (item.name === 'universal_footer' || item.name === 'footer' || item.name === 'sode_footer' || item.name === 'footer_section');
            const isItemFresh = isCacheFresh(compTsKey, CLIENT_COMP_TTL) || (isFooter && isCacheFresh(storagePrefix + 'universal_footer_ts', CLIENT_COMP_TTL));
            if (isItemFresh && localStorage.getItem(storagePrefix + 'comp_' + item.raw)) {
                return;
            }
            if (!batchItems[item.raw]) {
                const parsed = parseShortcode(item.raw);
                if (parsed) {
                    batchItems[item.raw] = {
                        component: parsed.tag,
                        params: parsed.params
                    };
                }
            }
        });

        // 4. Parallel Cacheable GET Requests for remaining uncached/expired widgets
        function fetchBatchViaGet(itemsObj) {
            const entries = Object.entries(itemsObj);
            if (!entries.length) return Promise.resolve(null);

            const fullUrl = `${BASE_URL}/admin/api/render_component.php?component=batch&uni=${encodeURIComponent(uniSlug)}&items=${encodeURIComponent(JSON.stringify(itemsObj))}`;
            if (fullUrl.length <= 1900) {
                return fetch(fullUrl).then(res => res.json()).catch(() => null);
            }

            // Chunk into <=1900 char GET requests so Nginx/browser cache still works cleanly
            const chunks = [];
            let current = {};
            entries.forEach(([k, v]) => {
                const candidate = Object.assign({}, current, { [k]: v });
                const testUrl = `${BASE_URL}/admin/api/render_component.php?component=batch&uni=${encodeURIComponent(uniSlug)}&items=${encodeURIComponent(JSON.stringify(candidate))}`;
                if (testUrl.length > 1900 && Object.keys(current).length > 0) {
                    chunks.push(current);
                    current = { [k]: v };
                } else {
                    current = candidate;
                }
            });
            if (Object.keys(current).length > 0) chunks.push(current);

            return Promise.all(chunks.map(chunk => {
                const chunkUrl = `${BASE_URL}/admin/api/render_component.php?component=batch&uni=${encodeURIComponent(uniSlug)}&items=${encodeURIComponent(JSON.stringify(chunk))}`;
                if (chunkUrl.length <= 2000) {
                    return fetch(chunkUrl).then(res => res.json()).catch(() => null);
                }
                return fetch(`${BASE_URL}/admin/api/render_component.php?component=batch`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ items: chunk, uni: uniSlug })
                }).then(res => res.json()).catch(() => null);
            })).then(responses => {
                const merged = { success: true, results: {}, keys: {} };
                responses.forEach(r => {
                    if (r && r.results) Object.assign(merged.results, r.results);
                    if (r && r.keys) Object.assign(merged.keys, r.keys);
                });
                return merged;
            });
        }

        const keysPromise = earlyKeysPromise.then(keysData => {
            if (keysData && keysData.keys) {
                Object.entries(keysData.keys).forEach(([k, v]) => {
                    if (typeof v === 'string' && v.trim() !== '') {
                        activeKeys[k] = v.trim();
                    }
                });
                try {
                    localStorage.setItem(storagePrefix + 'keys', JSON.stringify(activeKeys));
                    localStorage.setItem(storagePrefix + 'keys_ts', String(Date.now()));
                } catch (e) {}
                replaceDOMKeys(activeKeys);
            }
            return keysData;
        });

        // Render batch components immediately without waiting for large 1.4MB global keys download
        const batchPromise = Object.keys(batchItems).length > 0
            ? fetchBatchViaGet(batchItems).then(batchData => {
                if (batchData && batchData.results) {
                    if (batchData.keys) {
                        Object.entries(batchData.keys).forEach(([k, v]) => {
                            if (typeof v === 'string' && v.trim() !== '') {
                                activeKeys[k] = v.trim();
                            }
                        });
                    }
                    matchedItems.forEach(item => {
                        const html = batchData.results[item.raw];
                        if (html) {
                            applyRenderedHTML(item, html);
                        }
                    });
                    replaceDOMKeys(activeKeys);
                }
                return batchData;
            })
            : Promise.resolve(null);

        const modalsPromise = earlyModalsPromise.then(modalsHtml => {
            if (modalsHtml && !document.getElementById('counselingFormPopupOverlay')) {
                const modalWrap = document.createElement('div');
                modalWrap.id = 'sode-footer-modals-wrap';
                modalWrap.innerHTML = stripGallaboxFromModals(modalsHtml);
                document.body.appendChild(modalWrap);
                runScripts(modalWrap);
            }
            return modalsHtml;
        });

        try {
            await Promise.all([batchPromise, keysPromise, modalsPromise]);

            // Ensure WhatsApp Floating Widget is active
            if (!window.__sodeGallaboxInjected && !window.gbwawc && !document.getElementById('sode-gallabox-widget-wrap')) {
                earlyWidgetPromise.then(widgetHtml => {
                    if (widgetHtml) injectGallaboxWidget(widgetHtml);
                });
            }

            // Final Key Sweep on Whole Page
            replaceDOMKeys(activeKeys);

            const duration = Math.round(performance.now() - startTime);
            console.log(`🚀 [SODE ENGINE COMPLETE] Hydrated in ${duration}ms`);
        } catch (err) {
            console.error('❌ [SODE ENGINE ERROR]:', err);
        } finally {
            isBatchExecuting = false;
            replaceDOMKeys(activeKeys);

            // Re-check for any late-arriving shortcodes (e.g. footer at bottom of HTML)
            const remaining = collectShortcodes();
            if (hasPendingBatch || remaining.length > 0) {
                hasPendingBatch = false;
                setTimeout(executeEngine, 40);
            }
        }
    }

    // 11. Universal Event Delegation (Legal Popups, Form Triggers, Zero Scroll-Jump Armor)
    document.addEventListener('click', function (e) {
        // A. Legal Popups Triggers
        const legalBtn = e.target.closest('.disclaimer-main-popup, .privacy-main-popup, .term-main-popup, [href*="#disclaimer"], [href*="#privacy"], [href*="#terms"]');
        if (legalBtn) {
            e.preventDefault();
            e.stopPropagation();
            const href = (legalBtn.getAttribute('href') || '').toLowerCase();
            if (legalBtn.classList.contains('disclaimer-main-popup') || href.includes('disclaimer')) {
                openLegalModal('disclaimer');
            } else if (legalBtn.classList.contains('privacy-main-popup') || href.includes('privacy')) {
                openLegalModal('privacy');
            } else if (legalBtn.classList.contains('term-main-popup') || href.includes('term')) {
                openLegalModal('terms');
            }
            return;
        }

        // B. Brochure Download Popups
        const brochureBtn = e.target.closest('.download-brochure, .edu-brochure-btn, [href*="#brochure"], [href="#download-brochure"], [data-action="brochure"]');
        if (brochureBtn) {
            e.preventDefault();
            e.stopPropagation();
            const course = brochureBtn.dataset.course || '';
            openBrochureModal(course);
            return;
        }

        // C. Counseling / Apply Now Popups
        const applyBtn = e.target.closest('.applynow, .sode-apply-btn, .sf-cta-btn, [href="#custom_lead_form"], [href="#apply"], [href="#counseling"], [data-action="apply"]');
        if (applyBtn) {
            e.preventDefault();
            e.stopPropagation();
            const course = applyBtn.dataset.course || '';
            openCounselingModal(course);
            return;
        }

        // D. Compare University Popups / Buttons
        const compareBtn = e.target.closest('[href="#compare-university"], [href="#compare"], .compare-btn');
        if (compareBtn) {
            e.preventDefault();
            e.stopPropagation();
            openCompareModal();
            return;
        }

        // E. Alternate Universities: "View course List" Accordion Dropdown
        const altCourseBtn = e.target.closest('.sode-toggle-courses, .sode-alt-btn-courses');
        if (altCourseBtn) {
            e.preventDefault();
            e.stopPropagation();

            const targetId = altCourseBtn.getAttribute('data-target') || altCourseBtn.dataset.target || '';
            const wrap = (targetId ? document.getElementById(targetId) : null)
                || (altCourseBtn.closest('.sode-alt-card') ? altCourseBtn.closest('.sode-alt-card').querySelector('.sode-alt-courses-wrap') : null);

            if (wrap) {
                const isOpen = wrap.classList.contains('is-open');
                if (isOpen) {
                    wrap.classList.remove('is-open');
                    altCourseBtn.classList.remove('is-active');
                    const span = altCourseBtn.querySelector('span');
                    if (span) span.textContent = 'View course List';
                } else {
                    wrap.classList.add('is-open');
                    altCourseBtn.classList.add('is-active');
                    const span = altCourseBtn.querySelector('span');
                    if (span) span.textContent = 'Hide course List';
                }
            }
            return;
        }

        // F. Alternate Universities: "View More / View Less" Cards Toggle
        const altViewMoreBtn = e.target.closest('.sode-alt-view-more-btn');
        if (altViewMoreBtn) {
            e.preventDefault();
            e.stopPropagation();

            const targetId = altViewMoreBtn.getAttribute('data-target') || altViewMoreBtn.dataset.target || '';
            const container = (targetId ? document.getElementById(targetId) : null) || altViewMoreBtn.closest('.sode-alt-container');
            if (container) {
                const extraCards = container.querySelectorAll('.sode-alt-card-extra');
                if (extraCards.length > 0) {
                    const isExpanded = container.classList.contains('is-expanded') || altViewMoreBtn.classList.contains('is-expanded');
                    const textSpan = altViewMoreBtn.querySelector('.sode-alt-view-more-text') || altViewMoreBtn;

                    if (isExpanded) {
                        container.classList.remove('is-expanded');
                        altViewMoreBtn.classList.remove('is-expanded');
                        extraCards.forEach(card => {
                            card.classList.remove('is-expanded-card');
                            card.style.setProperty('display', 'none', 'important');
                        });
                        textSpan.textContent = 'View More';

                        const rect = container.getBoundingClientRect();
                        if (rect.top < 0) {
                            container.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    } else {
                        container.classList.add('is-expanded');
                        altViewMoreBtn.classList.add('is-expanded');
                        extraCards.forEach(card => {
                            card.classList.add('is-expanded-card');
                            card.style.setProperty('display', 'block', 'important');
                        });
                        textSpan.textContent = 'View Less';
                    }
                }
            }
            return;
        }

        // G. Alternate Universities: View Sample Degree Modal
        const sampleBtn = e.target.closest('.sode-open-sample-modal, .sode-alt-sample-btn');
        if (sampleBtn) {
            e.preventDefault();
            e.stopPropagation();

            const sampleModal = document.getElementById('sodeAltSampleModal');
            const sampleModalTitle = document.getElementById('sodeSampleModalTitle');
            const sampleModalContent = document.getElementById('sodeSampleModalContent');
            const uniName = sampleBtn.dataset.uniName || sampleBtn.getAttribute('data-uni-name') || 'University';
            const sampleImg = sampleBtn.dataset.sampleImg || sampleBtn.getAttribute('data-sample-img') || '';

            if (sampleModal && sampleModalContent) {
                if (sampleModalTitle) sampleModalTitle.textContent = uniName + ' - Sample Degree';
                if (sampleImg && sampleImg.trim() !== '') {
                    sampleModalContent.innerHTML = `<img src="${sampleImg}" alt="${uniName} Sample Degree" class="sode-degree-img is-loaded" style="width:100%;height:auto;display:block;border-radius:8px;">`;
                } else {
                    sampleModalContent.innerHTML = `<div style="padding: 40px 20px; text-align: center; color: #64748b; font-size: 15px;">Sample Degree image for <strong>${uniName}</strong> will be updated soon.</div>`;
                }
                sampleModal.classList.add('is-visible');
                document.body.style.overflow = 'hidden';
            }
            return;
        }

        if (e.target.closest('.sode-alt-modal-close, .sode-close-modal') || (e.target.classList && e.target.classList.contains('sode-alt-modal-overlay'))) {
            const sampleModal = document.getElementById('sodeAltSampleModal');
            if (sampleModal) {
                sampleModal.classList.remove('is-visible');
                document.body.style.overflow = '';
            }
        }

        // H. Inner Page Tables Expand / Collapse Toggles
        const tableToggleBtn = e.target.closest(
            '.job-roles-table-toggle-btn, .course-table-toggle-btn, .sode-uni-fees-toggle-btn, .sode-elig-view-more-btn, [data-action="toggle-table-rows"]'
        );
        if (tableToggleBtn) {
            e.preventDefault();
            e.stopPropagation();

            const targetId = tableToggleBtn.getAttribute('data-target') || tableToggleBtn.dataset.target || '';
            let container = targetId ? document.getElementById(targetId) : null;
            if (!container) {
                container = tableToggleBtn.closest('.job-roles-table-wrapper, .course-table-wrapper, .sode-table-wrap, .sode-courses-wrapper, .sode-rendered-component');
            }
            if (!container) {
                let curr = tableToggleBtn.parentElement;
                while (curr && curr !== document.body) {
                    if (curr.querySelector('table, .job-roles-table-extra-rows, .course-table-extra-rows, .sode-uni-fees-extra-rows, .sode-elig-row-extra')) {
                        container = curr;
                        break;
                    }
                    curr = curr.parentElement;
                }
            }

            if (container) {
                // 1. Job Roles Table Toggle (Read More <-> Read Less)
                const jobExtra = container.querySelector('.job-roles-table-extra-rows');
                if (jobExtra) {
                    const isHidden = jobExtra.style.display === 'none' || window.getComputedStyle(jobExtra).display === 'none';
                    jobExtra.style.display = isHidden ? 'table-row-group' : 'none';
                    tableToggleBtn.textContent = isHidden ? 'Read Less' : 'Read More';
                    return;
                }

                // 2. Course Fees Table Toggle (View More <-> View Less)
                const courseExtra = container.querySelector('.course-table-extra-rows');
                if (courseExtra) {
                    const isHidden = courseExtra.style.display === 'none' || window.getComputedStyle(courseExtra).display === 'none';
                    courseExtra.style.display = isHidden ? 'table-row-group' : 'none';
                    tableToggleBtn.textContent = isHidden ? 'View Less' : 'View More';
                    return;
                }

                // 3. University Fees Table Toggle (View More <-> View Less)
                const uniFeesExtra = container.querySelector('.sode-uni-fees-extra-rows');
                if (uniFeesExtra) {
                    const isHidden = uniFeesExtra.style.display === 'none' || window.getComputedStyle(uniFeesExtra).display === 'none';
                    uniFeesExtra.style.display = isHidden ? 'table-row-group' : 'none';
                    tableToggleBtn.textContent = isHidden ? 'View Less' : 'View More';
                    return;
                }

                // 4. Courses Eligibility Table View More (View More Courses <-> View Less Courses)
                const eligRows = container.querySelectorAll('.sode-elig-row-extra');
                if (eligRows.length > 0) {
                    const isExpanded = container.classList.contains('is-expanded');
                    if (isExpanded) {
                        eligRows.forEach(r => r.style.display = 'none');
                        container.classList.remove('is-expanded');
                        const moreCount = tableToggleBtn.getAttribute('data-more-count') || '';
                        const btnText = tableToggleBtn.querySelector('.sode-btn-text') || tableToggleBtn;
                        btnText.innerHTML = 'View More Courses' + (moreCount ? ' (' + moreCount + ' More)' : '') + ' &darr;';
                    } else {
                        eligRows.forEach(r => r.style.display = 'table-row');
                        container.classList.add('is-expanded');
                        const btnText = tableToggleBtn.querySelector('.sode-btn-text') || tableToggleBtn;
                        btnText.innerHTML = 'View Less Courses &uarr;';
                    }
                    return;
                }

                // 5. Generic Fallback for any tbody.extra-rows or tr.extra-row
                const genericExtra = container.querySelector('tbody[class*="extra"], tr[class*="extra"]');
                if (genericExtra) {
                    const isHidden = genericExtra.style.display === 'none' || window.getComputedStyle(genericExtra).display === 'none';
                    container.querySelectorAll('tbody[class*="extra"], tr[class*="extra"]').forEach(el => {
                        el.style.display = isHidden ? (el.tagName === 'TBODY' ? 'table-row-group' : 'table-row') : 'none';
                    });
                    const curTxt = tableToggleBtn.textContent.trim().toLowerCase();
                    if (curTxt.includes('more')) {
                        tableToggleBtn.textContent = tableToggleBtn.textContent.replace(/more/i, 'Less');
                    } else if (curTxt.includes('less')) {
                        tableToggleBtn.textContent = tableToggleBtn.textContent.replace(/less/i, 'More');
                    }
                    return;
                }
            }
        }

        // F. Close Any Active Modal
        if (e.target.closest('.sode-modal-close, .sode-modal-overlay, .des-popup-close-btn, .main-popup-overlay')) {
            if (e.target.classList.contains('sode-modal-overlay') || e.target.classList.contains('main-popup-overlay') || e.target.closest('.sode-modal-close') || e.target.closest('.des-popup-close-btn')) {
                document.querySelectorAll('.sode-modal-overlay, .main-popup-overlay').forEach(o => o.classList.remove('active'));
                document.body.style.overflow = '';
            }
        }

        // G. Zero Scroll-Jump Armor for bare '#' links
        const a = e.target.closest('a');
        if (a) {
            const href = (a.getAttribute('href') || '').trim();
            if (href === '#' || href === '' || href === 'javascript:void(0);' || href === 'javascript:;') {
                e.preventDefault();
            }
        }
    }, { capture: true, passive: false });

    // 12. Direct Client-Side Form Submission (Sends to central admin API with zero PHP plugin dependencies)
    document.addEventListener('submit', function (e) {
        const form = e.target.closest('.customLeadForm');
        if (!form) return;

        e.preventDefault();
        e.stopPropagation();

        const btn = form.querySelector('.submitBtn, button[type="submit"]');
        if (btn && btn.disabled) return;

        const phoneInput = form.querySelector('input[type="tel"], input[name="phone"], .phone');
        if (phoneInput) {
            const cleanPhone = phoneInput.value.replace(/[^0-9]/g, '');
            if (cleanPhone.length < 10) {
                alert('Please enter a valid 10-digit mobile number');
                return;
            }
        }

        if (btn) {
            btn.disabled = true;
            btn.innerText = 'Submitting...';
        }

        const formName = form.dataset.formName || form.querySelector('input[name="form_name"]')?.value || 'Lead Form';
        const formData = new FormData(form);
        const countryCode = form.querySelector('.country_code')?.value || '+91';
        const rawPhone = phoneInput ? phoneInput.value.replace(/[^0-9]/g, '') : '';
        formData.set('phone', countryCode + rawPhone);
        formData.set('uni_slug', uniSlug);
        formData.set('form_name', formName);
        formData.set('page_url', window.location.href);

        // ✅ Inject Dynamic Source & UTM Parameters from URL, LocalStorage, or University Defaults
        const defSource = form.dataset.defaultSource || 'MISC';
        const defUtmSource = form.dataset.defaultUtmSource || 'Organic';
        const defUtmMedium = form.dataset.defaultUtmMedium || (uniSlug ? uniSlug.toUpperCase() + '_Organic' : 'Direct');
        const defUtmCampaign = form.dataset.defaultUtmCampaign || (uniSlug ? uniSlug.toUpperCase() + '_Organic' : 'Universal');

        formData.set('source', form.querySelector('[name="source"]')?.value || defSource);
        formData.set('utm_source', getUTMParam('utm_source', defUtmSource));
        formData.set('utm_medium', getUTMParam('utm_medium', defUtmMedium));
        formData.set('utm_campaign', getUTMParam('utm_campaign', defUtmCampaign));
        formData.set('utm_term', getUTMParam('utm_term', ''));
        formData.set('utm_content', getUTMParam('utm_content', ''));

        ensureLeadToken().then(() => {
            fetch(`${BASE_URL}/admin/api/render_component.php?component=send_lead`, {
                method: 'POST',
                headers: {
                    'X-Lead-Token': window.sodeSessionToken || ''
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.success) {
                    if (btn) {
                        btn.innerText = 'Submitted Successfully ✓';
                        btn.style.backgroundColor = '#16a34a';
                    }

                    // Redirect to Thank You page
                    if (formName.includes('Brochure') || form.classList.contains('popup-brochure-form') || form.closest('#brochureFormPopupOverlay')) {
                        window.location.href = '/thank-you?download_brochure=1';
                    } else if (formName.includes('Compare')) {
                        window.open('https://distanceeducationschool.com/compare-university/', '_blank');
                        window.location.href = '/thank-you';
                    } else {
                        window.location.href = '/thank-you';
                    }
                } else {
                    alert((data && data.data) ? data.data : 'Something went wrong. Please try again.');
                    if (btn) {
                        btn.disabled = false;
                        btn.innerText = 'Submit';
                    }
                }
            })
            .catch(err => {
                console.error('Lead error:', err);
                alert('Submission failed. Please check your connection.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = 'Submit';
                }
            });
        });
    }, true);

    // Clean up any empty "#" pushed to URL without jumping scroll
    window.addEventListener('hashchange', function () {
        if (window.location.hash === '#' || window.location.hash === '') {
            try {
                history.replaceState(null, document.title, window.location.pathname + window.location.search);
            } catch (err) {}
        }
    });

    // 13. Instant Hero Mutation Detection
    function scanAndHydrateBanner() {
        if (!document.body && !document.documentElement) return;
        const root = document.body || document.documentElement;

        // 1. Instant 0.01ms direct querySelector lookup
        const candidates = root.querySelectorAll('.elementor-shortcode, [data-widget_type*="shortcode"] .elementor-widget-container, .wp-block-shortcode');
        for (let i = 0; i < candidates.length; i++) {
            const el = candidates[i];
            if (el.classList.contains('sode-hydrated') || (el.closest && el.closest('.sode-hydrated'))) continue;
            const txt = (el.textContent || '').trim();
            if (txt.indexOf('[edu_banner') !== -1 || txt.indexOf('[banner') !== -1) {
                const found = extractShortcodesFromText(txt);
                const b = found.find(it => it.name === 'edu_banner' || it.name === 'banner');
                if (b && !hydratedBanners.has(b.raw)) {
                    renderBannerPriority({ element: el, raw: b.raw, name: b.name });
                    return;
                }
            }
        }

        // 2. TreeWalker fallback for text nodes anywhere in DOM
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
        let node;
        while ((node = walker.nextNode())) {
            const val = node.nodeValue;
            if (val && (val.indexOf('[edu_banner') !== -1 || val.indexOf('[banner') !== -1)) {
                const found = extractShortcodesFromText(val);
                const b = found.find(it => it.name === 'edu_banner' || it.name === 'banner');
                if (b && !hydratedBanners.has(b.raw)) {
                    renderBannerPriority({ node: node, raw: b.raw, name: b.name });
                    return;
                }
            }
        }
    }

    scanAndHydrateBanner();

    let mutationTimer = null;
    const observer = new MutationObserver(function () {
        if (hydratedBanners.size === 0) {
            scanAndHydrateBanner();
        }
        if (document.body) {
            if (mutationTimer) clearTimeout(mutationTimer);
            mutationTimer = setTimeout(() => {
                const items = collectShortcodes();
                if (items.length > 0) {
                    executeEngine();
                }
            }, 30);
        }
    });

    if (document.documentElement) {
        observer.observe(document.documentElement, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            scanAndHydrateBanner();
            executeEngine();
        });
    } else {
        scanAndHydrateBanner();
        executeEngine();
    }

    window.addEventListener('load', () => {
        executeEngine();
        observer.disconnect();
    });

    // Failsafe: Remove anti-flash stylesheet after 2.5s so nothing stays hidden
    setTimeout(() => {
        const af = document.getElementById('sode-anti-flash');
        if (af) af.remove();
        unhideRenderedWidgets();
    }, 2500);
})();
