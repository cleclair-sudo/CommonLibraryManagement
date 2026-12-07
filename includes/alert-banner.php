<?php
if (!defined('ABSPATH')) {
    exit;
}

function calsys_alert_default_presets() {
    return array('#175c66', '#1d5f8a', '#2e7d32', '#f9a825', '#c62828', '#6f42c1');
}

function calsys_alert_fonts() {
    return array(
        'default' => array(__('Theme default', 'community-calendar-study-rooms'), ''),
        'sans' => array(__('Sans-serif', 'community-calendar-study-rooms'), 'Helvetica, Arial, sans-serif'),
        'serif' => array(__('Serif', 'community-calendar-study-rooms'), "Georgia, 'Times New Roman', serif"),
        'mono' => array(__('Monospace', 'community-calendar-study-rooms'), 'Consolas, Monaco, monospace'),
    );
}

function calsys_alert_normalize_banner($saved) {
    $banner = array(
        'name' => '',
        'enabled' => 0,
        'message' => '',
        'active' => 0,
        'size' => 15,
        'font' => 'default',
        'bold' => 0,
        'italic' => 0,
        'align' => 'center',
        'link' => '',
        'new_tab' => 0,
        'start' => '',
        'end' => '',
    );
    $banner = array_merge($banner, is_array($saved) ? array_intersect_key($saved, $banner) : array());
    $banner['name'] = is_string($banner['name']) ? $banner['name'] : '';
    $banner['enabled'] = !empty($banner['enabled']) ? 1 : 0;
    $banner['message'] = is_string($banner['message']) ? $banner['message'] : '';
    $banner['link'] = is_string($banner['link']) ? $banner['link'] : '';
    $banner['start'] = is_string($banner['start']) ? $banner['start'] : '';
    $banner['end'] = is_string($banner['end']) ? $banner['end'] : '';
    $banner['active'] = min(absint($banner['active']), 5);
    $banner['size'] = min(max(absint($banner['size']), 10), 48);
    if (!is_string($banner['font']) || !isset(calsys_alert_fonts()[$banner['font']])) {
        $banner['font'] = 'default';
    }
    if (!in_array($banner['align'], array('left', 'center', 'right'), true)) {
        $banner['align'] = 'center';
    }
    return $banner;
}

function calsys_alert_settings() {
    $saved = get_option('calsys_alert', array());
    $saved = is_array($saved) ? $saved : array();
    if (!empty($saved['color']) && empty($saved['presets'])) {
        $saved['presets'] = calsys_alert_default_presets();
        $saved['presets'][0] = $saved['color'];
    }
    $presets = calsys_alert_default_presets();
    foreach ($presets as $i => $fallback) {
        $color = $saved['presets'][$i] ?? '';
        $presets[$i] = is_string($color) && sanitize_hex_color($color) ? $color : $fallback;
    }
    $rows = isset($saved['banners']) && is_array($saved['banners']) ? $saved['banners'] : array($saved);
    $banners = array();
    foreach ($rows as $row) {
        $banner = calsys_alert_normalize_banner($row);
        if (empty($saved['dynamic']) && trim($banner['name']) === '' && trim($banner['message']) === '' &&
            $banner['start'] === '' && $banner['end'] === '') {
            continue;
        }
        $banners[] = $banner;
    }
    return array('presets' => $presets, 'sticky' => !empty($saved['sticky']) ? 1 : 0, 'banners' => $banners);
}

function calsys_alert_color($banner, $presets) {
    return $presets[$banner['active']];
}

/** Picks black or white text so the message stays readable on any background. */
function calsys_alert_text_color($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return '#ffffff';
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    return $luminance > 0.6 ? '#1e1e1e' : '#ffffff';
}

function calsys_alert_row_markup($alert, $presets) {
    $color = calsys_alert_color($alert, $presets);
    $style = 'background-color:' . esc_attr($color) . ';color:' . esc_attr(calsys_alert_text_color($color)) . ';';
    $style .= 'font-size:' . $alert['size'] . 'px;text-align:' . esc_attr($alert['align']) . ';';
    $stack = calsys_alert_fonts()[$alert['font']][1];
    if ($stack !== '') {
        $style .= 'font-family:' . $stack . ';';
    }
    if ($alert['bold']) {
        $style .= 'font-weight:700;';
    }
    if ($alert['italic']) {
        $style .= 'font-style:italic;';
    }
    $message = esc_html($alert['message']);
    if ($alert['link'] !== '') {
        $target = $alert['new_tab'] ? ' target="_blank" rel="noopener"' : '';
        $message = '<a href="' . esc_url($alert['link']) . '"' . $target . '>' . $message . '</a>';
    }
    return '<div class="calsys-alert" style="' . $style . '">' . $message . '</div>';
}

function calsys_alert_datetime($value) {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, wp_timezone());
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
        return false;
    }
    return $date->getTimestamp();
}

function calsys_alert_is_visible($banner, $now) {
    if (!$banner['enabled'] || trim($banner['message']) === '') {
        return false;
    }
    $start = $banner['start'] === '' ? null : calsys_alert_datetime($banner['start']);
    $end = $banner['end'] === '' ? null : calsys_alert_datetime($banner['end']);
    if ($start === false || $end === false) {
        return false;
    }
    return ($start === null || $now >= $start) && ($end === null || $now < $end);
}

function calsys_alert_next_change($alert, $now) {
    $next = null;
    foreach ($alert['banners'] as $banner) {
        if (!$banner['enabled'] || trim($banner['message']) === '') {
            continue;
        }
        foreach (array('start', 'end') as $field) {
            $time = calsys_alert_datetime($banner[$field]);
            if ($time !== false && $time > $now && ($next === null || $time < $next)) {
                $next = $time;
            }
        }
    }
    return $next;
}

function calsys_alert_rows($alert, $preview = false) {
    $html = '';
    $now = time();
    foreach ($alert['banners'] as $banner) {
        if (($preview && $banner['enabled'] && trim($banner['message']) !== '') ||
            (!$preview && calsys_alert_is_visible($banner, $now))) {
            $html .= calsys_alert_row_markup($banner, $alert['presets']);
        }
    }
    return $html;
}

function calsys_alert_markup() {
    $alert = calsys_alert_settings();
    $html = calsys_alert_rows($alert);
    if ($html === '') {
        return '';
    }
    $classes = 'calsys-alert-stack' . ($alert['sticky'] ? ' calsys-alert-sticky' : '');
    return '<div id="calsys-alert" class="' . esc_attr($classes) . '" role="region" aria-label="' .
        esc_attr__('Site alert', 'community-calendar-study-rooms') . '">' . $html . '</div>';
}

function calsys_alert_banner() {
    if (is_admin()) {
        return;
    }
    $GLOBALS['calsys_alert_printed'] = true;
    echo calsys_alert_markup();
}
add_action('wp_body_open', 'calsys_alert_banner');

/** Some older themes never call wp_body_open, so print late and move it up. */
function calsys_alert_banner_fallback() {
    if (!empty($GLOBALS['calsys_alert_printed'])) {
        return;
    }
    $markup = calsys_alert_markup();
    if ($markup === '') {
        return;
    }
    echo $markup;
    echo '<script>(function(){var b=document.getElementById("calsys-alert");if(b){document.body.insertBefore(b,document.body.firstChild);}})();</script>';
}
add_action('wp_footer', 'calsys_alert_banner_fallback');

/**
 * Cached pages can be stale (the host serves old HTML), so every page also
 * checks the live banner state and fixes itself up to match.
 */
function calsys_alert_rest_routes() {
    register_rest_route('calsys/v1', '/alert', array(
        'methods' => 'GET',
        'callback' => 'calsys_alert_rest_get',
        'permission_callback' => '__return_true',
    ));
}
add_action('rest_api_init', 'calsys_alert_rest_routes');

function calsys_alert_rest_get() {
    $now = time();
    $response = rest_ensure_response(array(
        'html' => calsys_alert_markup(),
        'server_time' => $now,
        'next_change' => calsys_alert_next_change(calsys_alert_settings(), $now),
    ));
    $response->header('Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0');
    return $response;
}

function calsys_alert_loader() {
    if (is_admin()) {
        return;
    }
    $endpoint = esc_url_raw(rest_url('calsys/v1/alert'));
    $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-alert.css';
    $version = file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION;
    $css = esc_url_raw(plugins_url('assets/calendar-alert.css', CALSYS_PLUGIN_FILE)) . '?ver=' . $version;
    ?>
    <script>
    (function() {
        var frame = 0;
        function fitBanner() {
            frame = 0;
            var bar = document.getElementById('calsys-alert');
            if (!bar) {
                return;
            }
            if (bar.parentNode !== document.body) {
                document.body.insertBefore(bar, document.body.firstChild);
            }
            bar.style.removeProperty('--calsys-alert-width');
            bar.style.removeProperty('--calsys-alert-offset');
            var width = document.documentElement.clientWidth;
            if (window.innerWidth > 0) {
                width = Math.min(width, window.innerWidth);
            }
            var viewport = window.visualViewport;
            if (viewport && viewport.width > 0 && viewport.scale > 0) {
                // Mobile layout widths can already include overflow; cancel pinch zoom when measuring.
                width = Math.min(width, viewport.width * viewport.scale);
            }
            var rect = bar.getBoundingClientRect();
            var left = rect.left + window.scrollX;
            // Use the layout viewport, not 100vw (which can include the scrollbar).
            if (Math.abs(left) > 1 || Math.abs(rect.width - width) > 1) {
                bar.style.setProperty('--calsys-alert-width', width + 'px');
                bar.style.setProperty('--calsys-alert-offset', -left + 'px');
            }
        }
        function scheduleFit() {
            if (!frame) {
                frame = requestAnimationFrame(fitBanner);
            }
        }
        scheduleFit();
        window.addEventListener('resize', scheduleFit);
        window.addEventListener('orientationchange', scheduleFit);
        window.addEventListener('load', scheduleFit);
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', scheduleFit);
        }
        if (window.ResizeObserver) {
            var observer = new ResizeObserver(scheduleFit);
            observer.observe(document.documentElement);
            observer.observe(document.body);
        }
        var url = <?php echo wp_json_encode($endpoint); ?>;
        function refreshAlert() {
            var requestUrl = url + (url.indexOf('?') > -1 ? '&' : '?') + '_=' + Date.now();
            fetch(requestUrl, { cache: 'no-store' }).then(function(r) {
                if (!r.ok) {
                    throw new Error('Alert request failed: ' + r.status);
                }
                return r.json();
            }).then(function(data) {
                if (data && typeof data.next_change === 'number' && typeof data.server_time === 'number') {
                    var delay = Math.max(1000, (data.next_change - data.server_time) * 1000 + 1000);
                    setTimeout(refreshAlert, Math.min(delay, 2147483647));
                }
                var current = document.getElementById('calsys-alert');
                var html = data && data.html ? data.html : '';
                if (!html) {
                    if (current) { current.remove(); }
                    return;
                }
                if (current && current.outerHTML === html) {
                    return;
                }
                if (current) { current.remove(); }
                if (!document.getElementById('calsys-alert-css')) {
                    var link = document.createElement('link');
                    link.id = 'calsys-alert-css';
                    link.rel = 'stylesheet';
                    link.href = <?php echo wp_json_encode($css); ?>;
                    link.addEventListener('load', scheduleFit);
                    document.head.appendChild(link);
                }
                document.body.insertAdjacentHTML('afterbegin', html);
                scheduleFit();
            }).catch(function(error) {
                console.warn('Could not refresh the alert banner.', error);
                setTimeout(refreshAlert, 60000);
            });
        }
        refreshAlert();
    })();
    </script>
    <?php
}
add_action('wp_footer', 'calsys_alert_loader', 20);

function calsys_alert_styles() {
    $alert = calsys_alert_settings();
    if (!array_filter($alert['banners'], function ($banner) { return $banner['enabled']; })) {
        return;
    }
    $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-alert.css';
    wp_enqueue_style(
        'calsys-alert',
        plugins_url('assets/calendar-alert.css', CALSYS_PLUGIN_FILE),
        array(),
        file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION
    );
}
add_action('wp_enqueue_scripts', 'calsys_alert_styles');

function calsys_alert_admin_assets($hook_suffix) {
    if (strpos($hook_suffix, 'calsys-alert') === false) {
        return;
    }
    wp_enqueue_media();
    $style_path = plugin_dir_path(CALSYS_PLUGIN_FILE) . 'assets/calendar-alert.css';
    wp_enqueue_style(
        'calsys-alert',
        plugins_url('assets/calendar-alert.css', CALSYS_PLUGIN_FILE),
        array(),
        file_exists($style_path) ? (string) filemtime($style_path) : CALSYS_VERSION
    );
}
add_action('admin_enqueue_scripts', 'calsys_alert_admin_assets');

function calsys_alert_preview($alert) {
    echo '<h2>' . esc_html__('Preview', 'community-calendar-study-rooms') . '</h2>';
    echo '<p class="description">' . esc_html__('Updates as you change the settings below — remember to save.', 'community-calendar-study-rooms') . '</p>';
    echo '<div class="calsys-alert-preview" id="calsys-alert-preview">';
    $html = calsys_alert_rows($alert, true);
    if ($html !== '') {
        echo $html;
    } elseif (array_filter($alert['banners'], function ($banner) { return $banner['enabled']; })) {
        echo '<p><em>' . esc_html__('Add a message to an enabled banner to see it here.', 'community-calendar-study-rooms') . '</em></p>';
    } else {
        echo '<p><em>' . esc_html__('All banners are turned off.', 'community-calendar-study-rooms') . '</em></p>';
    }
    echo '</div>';
}

function calsys_alert_preset_rows($alert) {
    foreach ($alert['presets'] as $i => $color) {
        ?>
        <label class="calsys-alert-preset">
            <?php echo esc_html(sprintf(__('Preset %d', 'community-calendar-study-rooms'), $i + 1)); ?>
            <input type="color" name="alert_presets[<?php echo esc_attr($i); ?>]" value="<?php echo esc_attr($color); ?>" aria-label="<?php echo esc_attr(sprintf(__('Preset %d color', 'community-calendar-study-rooms'), $i + 1)); ?>">
        </label>
        <?php
    }
}

function calsys_alert_media_script() {
    ?>
    <script>
    (function() {
        var form = document.getElementById('calsys-alert-form');
        if (!form) {
            return;
        }
        if (typeof wp === 'undefined' || !wp.media) {
            form.querySelectorAll('[data-calsys-alert-media]').forEach(function(btn) {
                btn.hidden = true;
            });
            return;
        }
        var frame;
        form.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-calsys-alert-media]');
            if (!btn) {
                return;
            }
            e.preventDefault();
            if (!frame) {
                frame = wp.media({
                    title: '<?php echo esc_js(__('Choose a file for the alert link', 'community-calendar-study-rooms')); ?>',
                    multiple: false
                });
            }
            frame.off('select').on('select', function() {
                var input = document.getElementById(btn.dataset.calsysAlertMedia);
                input.value = frame.state().get('selection').first().get('url');
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
            frame.open();
        });
    })();
    </script>
    <?php
}

function calsys_alert_preview_script() {
    $stacks = array();
    foreach (calsys_alert_fonts() as $key => $font) {
        $stacks[$key] = $font[1];
    }
    ?>
    <script>
    (function() {
        var form = document.getElementById('calsys-alert-form');
        var box = document.getElementById('calsys-alert-preview');
        if (!form || !box) {
            return;
        }
        var list = document.getElementById('calsys-alert-list');
        var template = document.getElementById('calsys-alert-template');
        var count = form.elements['alert_count'];
        var nextIndex = list.querySelectorAll('.calsys-alert-options').length;
        var removeText = <?php echo wp_json_encode(__('Remove this banner? Save the settings to confirm the removal.', 'community-calendar-study-rooms')); ?>;
        form.addEventListener('click', function(e) {
            if (e.target.closest('#calsys-alert-add')) {
                var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
                list.insertAdjacentHTML('beforeend', html);
                var panel = list.lastElementChild;
                panel.open = true;
                if (typeof wp === 'undefined' || !wp.media) {
                    panel.querySelector('[data-calsys-alert-media]').hidden = true;
                }
                panel.querySelector('.calsys-alert-name').focus();
            } else {
                var remove = e.target.closest('.calsys-alert-remove');
                if (!remove || !window.confirm(removeText)) {
                    return;
                }
                remove.closest('.calsys-alert-options').remove();
            }
            count.value = list.querySelectorAll('.calsys-alert-options').length;
            render();
        });
        form.addEventListener('invalid', function(e) {
            var panel = e.target.closest('details');
            if (panel) {
                panel.open = true;
            }
        }, true);
        form.addEventListener('input', function(e) {
            if (!e.target.classList.contains('calsys-alert-name')) {
                return;
            }
            var summary = e.target.closest('details').querySelector('summary');
            summary.textContent = e.target.value.trim() || summary.dataset.defaultName;
        });
        var fonts = <?php echo wp_json_encode($stacks); ?>;
        var offText = <?php echo wp_json_encode(__('All banners are turned off.', 'community-calendar-study-rooms')); ?>;
        var emptyText = <?php echo wp_json_encode(__('Add a message to an enabled banner to see it here.', 'community-calendar-study-rooms')); ?>;
        function textColor(hex) {
            hex = hex.replace('#', '');
            if (!/^[0-9a-fA-F]{6}$/.test(hex)) {
                return '#ffffff';
            }
            var r = parseInt(hex.substr(0, 2), 16);
            var g = parseInt(hex.substr(2, 2), 16);
            var b = parseInt(hex.substr(4, 2), 16);
            return (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.6 ? '#1e1e1e' : '#ffffff';
        }
        function placeholder(text) {
            box.innerHTML = '';
            var p = document.createElement('p');
            var em = document.createElement('em');
            em.textContent = text;
            p.appendChild(em);
            box.appendChild(p);
        }
        function banner(index) {
            var f = form.elements;
            var prefix = 'alert_banners[' + index + ']';
            var msg = f[prefix + '[message]'].value.trim();
            var active = f[prefix + '[active]'].value;
            var color = f['alert_presets[' + active + ']'].value;
            var el = document.createElement('div');
            el.className = 'calsys-alert';
            el.style.backgroundColor = color;
            el.style.color = textColor(color);
            var size = parseInt(f[prefix + '[size]'].value, 10) || 15;
            el.style.fontSize = Math.min(Math.max(size, 10), 48) + 'px';
            el.style.textAlign = f[prefix + '[align]'].value;
            var stack = fonts[f[prefix + '[font]'].value] || '';
            if (stack) {
                el.style.fontFamily = stack;
            }
            if (f[prefix + '[bold]'].checked) {
                el.style.fontWeight = '700';
            }
            if (f[prefix + '[italic]'].checked) {
                el.style.fontStyle = 'italic';
            }
            var link = f[prefix + '[link]'].value.trim();
            if (link) {
                var a = document.createElement('a');
                a.href = link;
                if (f[prefix + '[new_tab]'].checked) {
                    a.target = '_blank';
                    a.rel = 'noopener';
                }
                a.textContent = msg;
                el.appendChild(a);
            } else {
                el.textContent = msg;
            }
            return el;
        }
        function render() {
            box.innerHTML = '';
            var enabled = false;
            list.querySelectorAll('.calsys-alert-options').forEach(function(panel) {
                var i = panel.dataset.index;
                var prefix = 'alert_banners[' + i + ']';
                if (!form.elements[prefix + '[enabled]'].checked) {
                    return;
                });
                enabled = true;
                if (form.elements[prefix + '[message]'].value.trim()) {
                    box.appendChild(banner(i));
                }
            }
            if (!box.childElementCount) {
                placeholder(enabled ? emptyText : offText);
            }
        }
        form.addEventListener('input', render);
        form.addEventListener('change', render);
    })();
    </script>
    <?php
}

function calsys_alert_style_rows($alert, $prefix, $id) {
    ?>
    <tr>
        <th scope="row"><label for="<?php echo esc_attr($id); ?>-size"><?php esc_html_e('Text size', 'community-calendar-study-rooms'); ?></label></th>
        <td>
            <input type="number" id="<?php echo esc_attr($id); ?>-size" name="<?php echo esc_attr($prefix); ?>[size]" value="<?php echo esc_attr($alert['size']); ?>" min="10" max="48" step="1"> px
            <p class="description"><?php esc_html_e('Bigger text also makes the banner taller.', 'community-calendar-study-rooms'); ?></p>
        </td>
    </tr>
    <tr>
        <th scope="row"><label for="<?php echo esc_attr($id); ?>-font"><?php esc_html_e('Font', 'community-calendar-study-rooms'); ?></label></th>
        <td>
            <select id="<?php echo esc_attr($id); ?>-font" name="<?php echo esc_attr($prefix); ?>[font]">
                <?php foreach (calsys_alert_fonts() as $key => $font) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($alert['font'], $key); ?>><?php echo esc_html($font[0]); ?></option>
                <?php endforeach; ?>
            </select>
            <label style="margin-left:12px;">
                <input type="checkbox" name="<?php echo esc_attr($prefix); ?>[bold]" value="1" <?php checked($alert['bold']); ?>>
                <?php esc_html_e('Bold', 'community-calendar-study-rooms'); ?>
            </label>
            <label style="margin-left:12px;">
                <input type="checkbox" name="<?php echo esc_attr($prefix); ?>[italic]" value="1" <?php checked($alert['italic']); ?>>
                <?php esc_html_e('Italic', 'community-calendar-study-rooms'); ?>
            </label>
        </td>
    </tr>
    <tr>
        <th scope="row"><label for="<?php echo esc_attr($id); ?>-align"><?php esc_html_e('Alignment', 'community-calendar-study-rooms'); ?></label></th>
        <td>
            <select id="<?php echo esc_attr($id); ?>-align" name="<?php echo esc_attr($prefix); ?>[align]">
                <option value="left" <?php selected($alert['align'], 'left'); ?>><?php esc_html_e('Left', 'community-calendar-study-rooms'); ?></option>
                <option value="center" <?php selected($alert['align'], 'center'); ?>><?php esc_html_e('Center', 'community-calendar-study-rooms'); ?></option>
                <option value="right" <?php selected($alert['align'], 'right'); ?>><?php esc_html_e('Right', 'community-calendar-study-rooms'); ?></option>
            </select>
        </td>
    </tr>
    <?php
}

function calsys_alert_banner_panel($settings, $i) {
    $alert = $settings['banners'][$i];
    $prefix = 'alert_banners[' . $i . ']';
    $id = 'calsys-alert-' . $i;
    $default_name = is_int($i) ? sprintf(__('Banner %d', 'community-calendar-study-rooms'), $i + 1) : __('New banner', 'community-calendar-study-rooms');
    $name = trim($alert['name']) !== '' ? $alert['name'] : $default_name;
    ?>
    <details class="calsys-settings-card calsys-alert-options" data-index="<?php echo esc_attr($i); ?>" <?php echo $i === 0 ? 'open' : ''; ?>>
        <summary data-default-name="<?php echo esc_attr($default_name); ?>"><?php echo esc_html($name); ?></summary>
        <table class="form-table" role="presentation"><tbody>
            <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>-name"><?php esc_html_e('Banner name', 'community-calendar-study-rooms'); ?></label></th>
                <td>
                    <input type="text" id="<?php echo esc_attr($id); ?>-name" name="<?php echo esc_attr($prefix); ?>[name]" class="large-text calsys-alert-name" value="<?php echo esc_attr($alert['name']); ?>" maxlength="100">
                    <p class="description"><?php esc_html_e('For organizing banners here only; visitors will not see this name. Leave blank to use the numbered label.', 'community-calendar-study-rooms'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Show banner', 'community-calendar-study-rooms'); ?></th>
                <td><label>
                    <input type="checkbox" name="<?php echo esc_attr($prefix); ?>[enabled]" value="1" <?php checked($alert['enabled']); ?>>
                    <?php esc_html_e('Display this banner on the website', 'community-calendar-study-rooms'); ?>
                </label></td>
            </tr>
            <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>-message"><?php esc_html_e('Message', 'community-calendar-study-rooms'); ?></label></th>
                <td>
                    <input type="text" id="<?php echo esc_attr($id); ?>-message" name="<?php echo esc_attr($prefix); ?>[message]" class="large-text" value="<?php echo esc_attr($alert['message']); ?>" maxlength="300">
                    <p class="description"><?php esc_html_e('Keep it short — one sentence works best.', 'community-calendar-study-rooms'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>-start"><?php esc_html_e('Start date and time', 'community-calendar-study-rooms'); ?></label></th>
                <td>
                    <input type="datetime-local" id="<?php echo esc_attr($id); ?>-start" name="<?php echo esc_attr($prefix); ?>[start]" value="<?php echo esc_attr($alert['start']); ?>">
                    <p class="description"><?php esc_html_e('Leave blank to show immediately when enabled.', 'community-calendar-study-rooms'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>-end"><?php esc_html_e('End date and time', 'community-calendar-study-rooms'); ?></label></th>
                <td>
                    <input type="datetime-local" id="<?php echo esc_attr($id); ?>-end" name="<?php echo esc_attr($prefix); ?>[end]" value="<?php echo esc_attr($alert['end']); ?>">
                    <p class="description"><?php esc_html_e('Leave blank to keep showing until disabled. Dates and times use the site time zone.', 'community-calendar-study-rooms'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>-active"><?php esc_html_e('Banner color', 'community-calendar-study-rooms'); ?></label></th>
                <td>
                    <select id="<?php echo esc_attr($id); ?>-active" name="<?php echo esc_attr($prefix); ?>[active]">
                        <?php foreach (array_keys($settings['presets']) as $index) : ?>
                            <option value="<?php echo esc_attr($index); ?>" <?php selected($alert['active'], $index); ?>><?php echo esc_html(sprintf(__('Preset %d', 'community-calendar-study-rooms'), $index + 1)); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e('Choose one of the shared colors above. Text switches between black and white automatically.', 'community-calendar-study-rooms'); ?></p>
                </td>
            </tr>
            <?php calsys_alert_style_rows($alert, $prefix, $id); ?>
            <tr>
                <th scope="row"><label for="<?php echo esc_attr($id); ?>-link"><?php esc_html_e('Link (optional)', 'community-calendar-study-rooms'); ?></label></th>
                <td>
                    <input type="url" id="<?php echo esc_attr($id); ?>-link" name="<?php echo esc_attr($prefix); ?>[link]" class="large-text" value="<?php echo esc_attr($alert['link']); ?>" placeholder="https://">
                    <button type="button" class="button" data-calsys-alert-media="<?php echo esc_attr($id); ?>-link"><?php esc_html_e('Choose from Media Library', 'community-calendar-study-rooms'); ?></button>
                    <p class="description"><?php esc_html_e('Paste a web address or pick an image or PDF from the Media Library. Leave blank for a plain message.', 'community-calendar-study-rooms'); ?></p>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr($prefix); ?>[new_tab]" value="1" <?php checked($alert['new_tab']); ?>>
                        <?php esc_html_e('Open the link in a new tab', 'community-calendar-study-rooms'); ?>
                    </label>
                </td>
            </tr>
        </tbody></table>
        <p>
            <button type="submit" class="button button-primary"><?php esc_html_e('Save alert banners', 'community-calendar-study-rooms'); ?></button>
            <button type="button" class="button calsys-alert-remove"><?php esc_html_e('Remove banner', 'community-calendar-study-rooms'); ?></button>
        </p>
    </details>
    <?php
}

function calsys_admin_alert_page() {
    calsys_require_staff();
    $alert = calsys_alert_settings();
    $notice = sanitize_key(wp_unslash($_GET['calsys_alert_notice'] ?? ''));
    ?>
    <div class="wrap calsys-admin-page">
        <h1><?php esc_html_e('Alert banners', 'community-calendar-study-rooms'); ?></h1>
        <p class="calsys-admin-intro"><?php esc_html_e('Add announcements to the top of every page. Enabled banners appear in order when their scheduled times are active. The preview shows all enabled banners, regardless of schedule. Save after adding or removing banners. Clear any page or CDN cache after updating the plugin.', 'community-calendar-study-rooms'); ?></p>
        <?php if ($notice === 'saved') : ?>
            <div class="notice notice-success"><p><?php esc_html_e('The alert banners were saved.', 'community-calendar-study-rooms'); ?></p></div>
        <?php elseif ($notice === 'error') : ?>
            <div class="notice notice-error"><p><?php esc_html_e('The alert banners could not be saved. Please contact the site administrator.', 'community-calendar-study-rooms'); ?></p></div>
        <?php elseif ($notice === 'invalid') : ?>
            <div class="notice notice-error"><p><?php esc_html_e('Nothing was saved because some alert settings were incomplete or invalid. Reload the page and check the names, colors, messages, text sizes, links and scheduled dates. The end must be after the start. If you have many banners, ask your site administrator to check the PHP input limit.', 'community-calendar-study-rooms'); ?></p></div>
        <?php endif; ?>
        <form method="post" id="calsys-alert-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('calsys_alert_setting'); ?>
            <input type="hidden" name="action" value="calsys_alert_setting">
            <section class="calsys-settings-card">
                <h2><?php esc_html_e('Shared settings', 'community-calendar-study-rooms'); ?></h2>
                <h3><?php esc_html_e('Sticky', 'community-calendar-study-rooms'); ?></h3>
                <p><label>
                    <input type="checkbox" name="alert_sticky" value="1" <?php checked($alert['sticky']); ?>>
                    <?php esc_html_e('Keep all enabled banners pinned together while visitors scroll', 'community-calendar-study-rooms'); ?>
                </label></p>
                <h3><?php esc_html_e('Preset colors', 'community-calendar-study-rooms'); ?></h3>
                <?php calsys_alert_preset_rows($alert); ?>
                <p class="description"><?php esc_html_e('Edit these six shared colors, then choose a preset inside each banner. Every save button saves all banners and these shared settings.', 'community-calendar-study-rooms'); ?></p>
                <p><button type="submit" class="button button-primary"><?php esc_html_e('Save alert banners', 'community-calendar-study-rooms'); ?></button></p>
            </section>
            <?php calsys_alert_preview($alert); ?>
            <div id="calsys-alert-list">
                <?php foreach (array_keys($alert['banners']) as $i) : ?>
                    <?php calsys_alert_banner_panel($alert, $i); ?>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="alert_count" value="<?php echo esc_attr(count($alert['banners'])); ?>">
            <input type="hidden" name="alert_complete" value="1">
            <p>
                <button type="button" id="calsys-alert-add" class="button"><?php esc_html_e('Add banner', 'community-calendar-study-rooms'); ?></button>
                <button type="submit" class="button button-primary"><?php esc_html_e('Save alert banners', 'community-calendar-study-rooms'); ?></button>
            </p>
        </form>
        <template id="calsys-alert-template">
            <?php calsys_alert_banner_panel(array('banners' => array('__INDEX__' => calsys_alert_normalize_banner(array())), 'presets' => $alert['presets']), '__INDEX__'); ?>
        </template>
        <?php calsys_alert_media_script(); ?>
        <?php calsys_alert_preview_script(); ?>
    </div>
    <?php
}

function calsys_alert_parse_settings($post) {
    $error = new WP_Error('calsys_alert_invalid', __('Incomplete or invalid alert settings.', 'community-calendar-study-rooms'));
    if (!isset($post['alert_presets'], $post['alert_count'], $post['alert_complete']) ||
        !is_array($post['alert_presets']) || count($post['alert_presets']) !== 6 ||
        !is_string($post['alert_count']) || !ctype_digit($post['alert_count']) ||
        $post['alert_complete'] !== '1') {
        return $error;
    }
    $rows = $post['alert_banners'] ?? array();
    if (!is_array($rows) || count($rows) !== (int) $post['alert_count']) {
        return $error;
    }
    $presets = array();
    foreach (array_keys(calsys_alert_default_presets()) as $i) {
        $color = $post['alert_presets'][$i] ?? null;
        if (!is_string($color) || !preg_match('/^#[0-9a-f]{6}$/i', $color)) {
            return $error;
        }
        $presets[$i] = $color;
    }
    $banners = array();
    foreach ($rows as $row) {
        if (!is_array($row)) {
            return $error;
        }
        foreach (array('name', 'message', 'active', 'size', 'font', 'align', 'link', 'start', 'end') as $field) {
            if (!isset($row[$field]) || !is_string($row[$field])) {
                return $error;
            }
        }
        if (!ctype_digit($row['active']) || (int) $row['active'] > 5 ||
            !ctype_digit($row['size']) || (int) $row['size'] < 10 || (int) $row['size'] > 48 ||
            !isset(calsys_alert_fonts()[$row['font']]) ||
            !in_array($row['align'], array('left', 'center', 'right'), true)) {
            return $error;
        }
        $start = $row['start'] === '' ? null : calsys_alert_datetime($row['start']);
        $end = $row['end'] === '' ? null : calsys_alert_datetime($row['end']);
        if ($start === false || $end === false || ($start !== null && $end !== null && $end <= $start)) {
            return $error;
        }
        foreach (array('enabled', 'bold', 'italic', 'new_tab') as $field) {
            if (isset($row[$field]) && $row[$field] !== '1') {
                return $error;
            }
            $row[$field] = isset($row[$field]) ? 1 : 0;
        }
        $row['name'] = sanitize_text_field($row['name']);
        $row['message'] = sanitize_text_field($row['message']);
        $link = esc_url_raw($row['link']);
        if (preg_match('/^.{0,100}$/us', $row['name']) !== 1 ||
            preg_match('/^.{0,300}$/us', $row['message']) !== 1 || (trim($row['link']) !== '' && $link === '')) {
            return $error;
        }
        $row['link'] = $link;
        $banners[] = calsys_alert_normalize_banner($row);
    }
    return array(
        'presets' => $presets,
        'sticky' => isset($post['alert_sticky']) ? 1 : 0,
        'banners' => $banners,
        'dynamic' => 1,
    );
}

function calsys_alert_save_setting() {
    calsys_require_staff();
    check_admin_referer('calsys_alert_setting');
    $alert = calsys_alert_parse_settings(wp_unslash($_POST));
    if (is_wp_error($alert)) {
        error_log('CommonCalendar: ' . $alert->get_error_message());
        $notice = 'invalid';
    } else {
        update_option('calsys_alert', $alert);
        $notice = get_option('calsys_alert') === $alert ? 'saved' : 'error';
    }
    if ($notice === 'error') {
        error_log('CommonCalendar: unable to save the alert banners.');
    }
    $url = add_query_arg(array('page' => 'calsys-alert', 'calsys_alert_notice' => $notice), admin_url('admin.php'));
    wp_safe_redirect($url);
    exit;
}
add_action('admin_post_calsys_alert_setting', 'calsys_alert_save_setting');
