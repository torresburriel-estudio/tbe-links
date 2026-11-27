<?php
/**
 * Dashboard screens and form handlers.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class TBE_Links_Admin
{
    const SLUG = 'tbe-links';

    public static function init(): void
    {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('admin_post_tbe_links_save_content', [__CLASS__, 'save_content']);
        add_action('admin_post_tbe_links_save_settings', [__CLASS__, 'save_settings']);
        add_action('admin_post_tbe_links_restore', [__CLASS__, 'restore']);
        add_action('admin_post_tbe_links_import', [__CLASS__, 'import']);
        add_action('admin_post_tbe_links_export', [__CLASS__, 'export']);
        add_filter('plugin_action_links_' . plugin_basename(TBE_LINKS_FILE), [__CLASS__, 'action_links']);
    }

    /** Capability needed to manage the page. Filterable. */
    public static function capability(): string
    {
        return (string) apply_filters('tbe_links_capability', 'edit_pages');
    }

    public static function menu(): void
    {
        add_menu_page(__('Links', 'tbe-links'), __('Links', 'tbe-links'), self::capability(), self::SLUG, [__CLASS__, 'screen'], 'dashicons-admin-links', 21);
    }

    public static function action_links(array $links): array
    {
        array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html__('Edit links', 'tbe-links') . '</a>');
        return $links;
    }

    private static function url(string $tab = 'content', array $args = []): string
    {
        return add_query_arg(array_merge(['page' => self::SLUG, 'tab' => $tab], $args), admin_url('admin.php'));
    }

    public static function assets(string $hook): void
    {
        if ($hook !== 'toplevel_page_' . self::SLUG) {
            return;
        }
        wp_enqueue_style('tbe-links-admin', TBE_LINKS_URL . 'admin/admin.css', [], TBE_LINKS_VERSION);
        $tab = self::current_tab();
        if ($tab === 'settings') {
            wp_enqueue_media();
            wp_enqueue_script('tbe-links-settings', TBE_LINKS_URL . 'admin/settings.js', [], TBE_LINKS_VERSION, true);
            wp_localize_script('tbe-links-settings', 'tbeLinksSettings', [
                'choose' => __('Choose logo', 'tbe-links'),
                'use'    => __('Use this image', 'tbe-links'),
            ]);
        }
        if ($tab === 'content') {
            wp_enqueue_script('tbe-links-editor', TBE_LINKS_URL . 'admin/editor.js', [], TBE_LINKS_VERSION, true);
            wp_localize_script('tbe-links-editor', 'tbeLinksI18n', self::editor_strings());
        }
    }

    private static function editor_strings(): array
    {
        return [
            'header'          => __('Header', 'tbe-links'),
            'name'            => __('Name', 'tbe-links'),
            'subtitle'        => __('Subtitle', 'tbe-links'),
            'subtitleHelp'    => __('Shown under the name in the accent colour.', 'tbe-links'),
            'description'     => __('Description', 'tbe-links'),
            'links'           => __('Links', 'tbe-links'),
            'linksHelp'       => __('Links are grouped in blocks. A block without a title is shown without a heading, which suits a featured link at the top.', 'tbe-links'),
            'block'           => __('Block', 'tbe-links'),
            'untitledBlock'   => __('Block %d without title', 'tbe-links'),
            'blockTitle'      => __('Block title', 'tbe-links'),
            'blockTitleHelp'  => __('Leave it empty if you do not want a heading.', 'tbe-links'),
            'addBlock'        => __('Add block', 'tbe-links'),
            'moveBlockUp'     => __('Move block up', 'tbe-links'),
            'moveBlockDown'   => __('Move block down', 'tbe-links'),
            'deleteBlock'     => __('Delete block', 'tbe-links'),
            'confirmBlock'    => __('You are about to delete the block “%1$s” and its %2$d links. Nothing is published until you save.', 'tbe-links'),
            'untitledLink'    => __('Link %d without title', 'tbe-links'),
            'title'           => __('Title', 'tbe-links'),
            'descriptionHelp' => __('Optional. One line under the title.', 'tbe-links'),
            'address'         => __('Address', 'tbe-links'),
            'addressHelp'     => __('Starts with https://, mailto: or tel:.', 'tbe-links'),
            'visible'         => __('Visible on the page', 'tbe-links'),
            'featured'        => __('Featured (accent button)', 'tbe-links'),
            'hidden'          => __('(hidden)', 'tbe-links'),
            'featuredMark'    => __('(featured)', 'tbe-links'),
            'noAddress'       => __('No address', 'tbe-links'),
            'dataOf'          => __('Details of %s', 'tbe-links'),
            'reorder'         => __('Reorder or delete %s', 'tbe-links'),
            'moveUp'          => __('Move up', 'tbe-links'),
            'moveDown'        => __('Move down', 'tbe-links'),
            'delete'          => __('Delete', 'tbe-links'),
            'confirmLink'     => __('You are about to delete “%s”. Nothing is published until you save.', 'tbe-links'),
            'addLink'         => __('Add link to this block', 'tbe-links'),
            'social'          => __('Social networks', 'tbe-links'),
            'socialItem'      => __('network', 'tbe-links'),
            'addSocial'       => __('Add network', 'tbe-links'),
            'footer'          => __('Footer links', 'tbe-links'),
            'footerItem'      => __('footer link', 'tbe-links'),
            'addFooter'       => __('Add footer link', 'tbe-links'),
            'movedUp'         => __('%s moved up.', 'tbe-links'),
            'movedDown'       => __('%s moved down.', 'tbe-links'),
            'deleted'         => __('%s deleted.', 'tbe-links'),
            'added'           => __('Added at the end.', 'tbe-links'),
            'loading'         => __('Loading the editor…', 'tbe-links'),
        ];
    }

    private static function current_tab(): string
    {
        $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'content';
        return in_array($tab, ['content', 'settings', 'history'], true) ? $tab : 'content';
    }

    /* ---------- Handlers ---------- */

    private static function guard(string $action): void
    {
        if (!current_user_can(self::capability())) {
            wp_die(esc_html__('You are not allowed to edit the links.', 'tbe-links'), '', ['response' => 403]);
        }
        check_admin_referer($action);
    }

    /** Redirects back with a notice. On error the draft is kept so nothing typed is lost. */
    private static function back(string $tab, string $status, array $messages = [], $draft = null): void
    {
        set_transient('tbe_links_notice_' . get_current_user_id(), ['messages' => $messages, 'draft' => $draft], 5 * MINUTE_IN_SECONDS);
        wp_safe_redirect(self::url($tab, ['status' => $status]));
        exit;
    }

    private static function check_fingerprint(string $tab, $draft): void
    {
        $sent = sanitize_text_field(wp_unslash((string) ($_POST['tbe_links_fingerprint'] ?? '')));
        if ($sent !== TBE_Links_Store::fingerprint()) {
            self::back($tab, 'error', [__('Someone changed the links while you were editing. Reload the page to see the current version before saving.', 'tbe-links')], $draft);
        }
    }

    public static function save_content(): void
    {
        self::guard('tbe_links_save_content');
        $input = json_decode(wp_unslash((string) ($_POST['tbe_links_data'] ?? '')), true);
        if (!is_array($input)) {
            self::back('content', 'error', [__('We did not receive the form data. Nothing has changed.', 'tbe-links')]);
        }
        self::check_fingerprint('content', $input);
        [$content, $errors] = TBE_Links_Store::sanitize_content($input);
        if ($errors) {
            self::back('content', 'error', $errors, $input);
        }
        TBE_Links_Store::snapshot(__('Before saving the links', 'tbe-links'));
        TBE_Links_Store::save_content($content);
        $error = TBE_Links_Publisher::publish($content, TBE_Links_Store::settings());
        self::back('content', $error ? 'error' : 'published', $error ? [__('The changes are saved but not published.', 'tbe-links'), $error] : []);
    }

    public static function save_settings(): void
    {
        self::guard('tbe_links_save_settings');
        $input = wp_unslash((array) ($_POST['tbe_links'] ?? []));
        self::check_fingerprint('settings', null);
        $before = TBE_Links_Store::settings();
        [$settings, $errors] = TBE_Links_Store::sanitize_settings($input);
        if ($errors) {
            self::back('settings', 'error', $errors);
        }
        if ($settings['folder'] !== $before['folder'] && !TBE_Links_Publisher::folder_is_ours($settings['folder'])) {
            /* translators: %s: folder name. */
            self::back('settings', 'error', [sprintf(__('The folder /%s/ already exists and was not created by TBE Links. Choose another name.', 'tbe-links'), $settings['folder'])]);
        }
        TBE_Links_Store::snapshot(__('Before saving the settings', 'tbe-links'));
        TBE_Links_Store::save_settings($settings);
        $messages = [];
        if ($settings['folder'] !== $before['folder'] && file_exists(TBE_Links_Publisher::path($before['folder']) . '/' . TBE_Links_Publisher::MARKER)) {
            /* translators: %s: old folder name. */
            $messages[] = sprintf(__('The old folder /%s/ is still on the server. Delete it when you have updated your links in your social profiles.', 'tbe-links'), $before['folder']);
        }
        $error = TBE_Links_Publisher::publish(TBE_Links_Store::content(), $settings);
        if ($error) {
            self::back('settings', 'error', [__('The settings are saved but the page is not published.', 'tbe-links'), $error]);
        }
        self::back('settings', 'published', $messages);
    }

    public static function restore(): void
    {
        self::guard('tbe_links_restore');
        $index = isset($_POST['index']) ? absint($_POST['index']) : -1;
        $history = TBE_Links_Store::history();
        if (!isset($history[$index]['content'], $history[$index]['settings'])) {
            self::back('history', 'error', [__('We cannot find that version in the history.', 'tbe-links')]);
        }
        $version = $history[$index];
        TBE_Links_Store::snapshot(__('Before restoring', 'tbe-links'));
        TBE_Links_Store::save_content((array) $version['content']);
        TBE_Links_Store::save_settings((array) $version['settings']);
        $error = TBE_Links_Publisher::publish((array) $version['content'], TBE_Links_Store::settings());
        self::back('history', $error ? 'error' : 'restored', $error ? [$error] : []);
    }

    public static function export(): void
    {
        self::guard('tbe_links_export');
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="tbe-links-' . gmdate('Y-m-d') . '.json"');
        echo wp_json_encode(TBE_Links_Store::export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function import(): void
    {
        self::guard('tbe_links_import');
        $file = $_FILES['tbe_links_file'] ?? null;
        if (!$file || !empty($file['error']) || !is_uploaded_file($file['tmp_name']) || $file['size'] > 1024 * 1024) {
            self::back('history', 'error', [__('Choose a JSON file of up to 1 MB.', 'tbe-links')]);
        }
        $data = json_decode((string) file_get_contents($file['tmp_name']), true);
        [$content, $settings_in] = is_array($data) ? TBE_Links_Store::parse_import($data) : [null, null];
        if (!$content) {
            self::back('history', 'error', [__('That file is not a TBE Links export.', 'tbe-links')]);
        }
        [$content, $errors] = TBE_Links_Store::sanitize_content($content);
        if ($errors) {
            self::back('history', 'error', array_merge([__('The file has errors and we have not imported it:', 'tbe-links')], $errors));
        }
        TBE_Links_Store::snapshot(__('Before importing', 'tbe-links'));
        TBE_Links_Store::save_content($content);
        if ($settings_in) {
            $current = TBE_Links_Store::settings();
            $merged = array_replace_recursive($current, $settings_in);
            $merged['logo_id'] = $current['logo_id'];
            $merged['folder'] = $current['folder'];
            if (is_array($merged['utm']['domains'] ?? null)) {
                $merged['utm']['domains'] = implode(' ', $merged['utm']['domains']);
            }
            [$settings, $errors] = TBE_Links_Store::sanitize_settings($merged);
            if (!$errors) {
                TBE_Links_Store::save_settings($settings);
            }
        }
        $error = TBE_Links_Publisher::publish($content, TBE_Links_Store::settings());
        self::back('history', $error ? 'error' : 'imported', $error ? [$error] : []);
    }

    /* ---------- Screens ---------- */

    public static function screen(): void
    {
        if (!current_user_can(self::capability())) {
            return;
        }
        $tab = self::current_tab();
        $settings = TBE_Links_Store::settings();
        $public = TBE_Links_Publisher::public_url($settings['folder']);
        $notice = get_transient('tbe_links_notice_' . get_current_user_id());
        delete_transient('tbe_links_notice_' . get_current_user_id());
        $status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
        $published = file_exists(TBE_Links_Publisher::path($settings['folder']) . '/index.html');
        $fonts = esc_url(TBE_LINKS_URL . 'public/fonts/');
        ?>
        <div class="wrap tbe-links">
            <style>
                @font-face { font-family: "Epilogue"; src: url("<?php echo $fonts; ?>epilogue-latin-700-normal.woff2") format("woff2"); font-weight: 700; font-display: swap; }
                @font-face { font-family: "Epilogue"; src: url("<?php echo $fonts; ?>epilogue-latin-800-normal.woff2") format("woff2"); font-weight: 800; font-display: swap; }
                @font-face { font-family: "Inter"; src: url("<?php echo $fonts; ?>inter-latin-400-normal.woff2") format("woff2"); font-weight: 400; font-display: swap; }
                @font-face { font-family: "Inter"; src: url("<?php echo $fonts; ?>inter-latin-700-normal.woff2") format("woff2"); font-weight: 700; font-display: swap; }
            </style>
            <header class="tbe-links__header">
                <h1 class="tbe-links__title"><?php esc_html_e('Links', 'tbe-links'); ?></h1>
                <?php if ($published): ?>
                    <p><?php
                        /* translators: %s: public page URL. */
                        printf(esc_html__('Your page is published at %s. Every save updates it straight away.', 'tbe-links'), '<a class="tb-link" href="' . esc_url($public) . '">' . esc_html($public) . '</a>');
                    ?></p>
                <?php else: ?>
                    <p><?php
                        /* translators: %s: public page URL. */
                        printf(esc_html__('Your page is not published yet. When you save, it will appear at %s.', 'tbe-links'), '<strong>' . esc_html($public) . '</strong>');
                    ?></p>
                <?php endif; ?>
            </header>

            <nav class="tbe-links__tabs" aria-label="<?php esc_attr_e('Sections', 'tbe-links'); ?>">
                <?php foreach (['content' => __('Content', 'tbe-links'), 'settings' => __('Settings', 'tbe-links'), 'history' => __('History and backups', 'tbe-links')] as $key => $label): ?>
                    <a href="<?php echo esc_url(self::url($key)); ?>" class="tbe-links__tab"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>

            <?php self::notices($status, $notice); ?>
            <?php self::writable_notice($settings); ?>

            <?php
            if ($tab === 'settings') {
                self::screen_settings($settings);
            } elseif ($tab === 'history') {
                self::screen_history();
            } else {
                self::screen_content($notice);
            }
            ?>
        </div>
        <?php
    }

    private static function notices(string $status, $notice): void
    {
        $ok = [
            'published' => __('We have saved and published the changes.', 'tbe-links'),
            'restored'  => __('We have restored that version and it is now published.', 'tbe-links'),
            'imported'  => __('We have imported the file and published the page.', 'tbe-links'),
        ];
        $messages = is_array($notice) ? (array) ($notice['messages'] ?? []) : [];
        if (isset($ok[$status])) {
            echo '<div class="tb-notice" role="status"><h2 class="tb-notice__title">' . esc_html__('Notice', 'tbe-links') . '</h2><p class="tb-notice__body">' . esc_html($ok[$status]) . '</p>';
            foreach ($messages as $m) {
                echo '<p class="tb-notice__body">' . esc_html($m) . '</p>';
            }
            echo '</div>';
        }
        if ($status === 'error' && $messages) {
            echo '<div class="tb-error-block" role="alert" tabindex="-1" id="tbe-links-errors"><h2 class="tb-notice__title">' . self::error_icon() . esc_html__('Error: the changes have not been published', 'tbe-links') . '</h2><ul>';
            foreach ($messages as $m) {
                echo '<li>' . esc_html($m) . '</li>';
            }
            echo '</ul><p>' . esc_html__('Correct it and save again. What you were editing is still in the form.', 'tbe-links') . '</p></div>';
        }
    }

    private static function writable_notice(array $settings): void
    {
        $folder = $settings['folder'];
        if (!TBE_Links_Publisher::folder_is_ours($folder)) {
            echo '<div class="tb-error-block" role="alert"><h2 class="tb-notice__title">' . self::error_icon() . esc_html__('Error: the folder belongs to something else', 'tbe-links') . '</h2><p>';
            /* translators: %s: folder name. */
            echo esc_html(sprintf(__('The folder /%s/ already exists and was not created by TBE Links. Choose another folder name in Settings.', 'tbe-links'), $folder));
            echo '</p></div>';
        } elseif (!TBE_Links_Publisher::can_write($folder)) {
            echo '<div class="tb-error-block" role="alert"><h2 class="tb-notice__title">' . self::error_icon() . esc_html__('Error: WordPress cannot write the page', 'tbe-links') . '</h2><p>';
            /* translators: %s: folder path. */
            echo esc_html(sprintf(__('Give WordPress write permission on %s. Until then, saving will not publish anything.', 'tbe-links'), TBE_Links_Publisher::path($folder)));
            echo '</p></div>';
        }
    }

    private static function fingerprint_field(): void
    {
        echo '<input type="hidden" name="tbe_links_fingerprint" value="' . esc_attr(TBE_Links_Store::fingerprint()) . '">';
    }

    private static function screen_content($notice): void
    {
        $draft = is_array($notice) && is_array($notice['draft'] ?? null) ? $notice['draft'] : null;
        $content = $draft ?: TBE_Links_Store::content();
        $public = TBE_Links_Publisher::public_url(TBE_Links_Store::settings()['folder']);
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="tbe-links-form" novalidate>
            <input type="hidden" name="action" value="tbe_links_save_content">
            <input type="hidden" name="tbe_links_data" id="tbe-links-data" value="">
            <?php self::fingerprint_field(); ?>
            <?php wp_nonce_field('tbe_links_save_content'); ?>
            <div id="tbe-links-editor" data-state="<?php echo esc_attr((string) wp_json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
                <p><?php esc_html_e('Loading the editor…', 'tbe-links'); ?></p>
            </div>
            <div class="tbe-links__actions">
                <button type="submit" class="tb-btn"><?php esc_html_e('Save and publish', 'tbe-links'); ?></button>
                <a class="tb-btn tb-btn--secondary" href="<?php echo esc_url($public); ?>" target="_blank" rel="noopener"><?php esc_html_e('View the published page', 'tbe-links'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'tbe-links'); ?></span></a>
            </div>
        </form>
        <?php
    }

    private static function field(string $label, string $name, string $value, array $opts = []): void
    {
        $id = 'tbe-links-' . sanitize_html_class(str_replace(['[', ']'], ['-', ''], $name));
        $help = $opts['help'] ?? '';
        echo '<div class="tb-field">';
        echo '<label class="tb-label" for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
        if ($help) {
            echo '<span class="tb-help" id="' . esc_attr($id) . '-help">' . wp_kses($help, ['code' => [], 'strong' => []]) . '</span>';
        }
        printf(
            '<input class="tb-input%5$s" type="%1$s" id="%2$s" name="%3$s" value="%4$s"%6$s>',
            esc_attr($opts['type'] ?? 'text'),
            esc_attr($id),
            esc_attr($name),
            esc_attr($value),
            isset($opts['class']) ? ' ' . esc_attr($opts['class']) : '',
            $help ? ' aria-describedby="' . esc_attr($id) . '-help"' : ''
        );
        echo '</div>';
    }

    private static function checkbox(string $label, string $name, bool $checked, string $help = ''): void
    {
        $id = 'tbe-links-' . sanitize_html_class(str_replace(['[', ']'], ['-', ''], $name));
        echo '<div class="tbe-links__check"><input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="1"' . checked($checked, true, false) . ($help ? ' aria-describedby="' . esc_attr($id) . '-help"' : '') . '>';
        echo '<label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></div>';
        if ($help) {
            echo '<p class="tb-help tbe-links__check-help" id="' . esc_attr($id) . '-help">' . esc_html($help) . '</p>';
        }
    }

    private static function screen_settings(array $s): void
    {
        $palette = tbe_links_palette($s['colors']);
        $logo = $s['logo_id'] ? wp_get_attachment_image_src((int) $s['logo_id'], 'medium') : null;
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" novalidate>
            <input type="hidden" name="action" value="tbe_links_save_settings">
            <?php self::fingerprint_field(); ?>
            <?php wp_nonce_field('tbe_links_save_settings'); ?>

            <section class="tbe-links__section" aria-labelledby="tbe-links-s-address">
                <h2 class="tb-heading" id="tbe-links-s-address"><?php esc_html_e('Address', 'tbe-links'); ?></h2>
                <div class="tb-surface tbe-links__fields">
                    <?php self::field(__('Folder', 'tbe-links'), 'tbe_links[folder]', $s['folder'], [
                        /* translators: %s: site address. */
                        'help' => sprintf(esc_html__('The page is published at %s followed by this name. Lowercase letters, numbers and hyphens.', 'tbe-links'), '<code>' . esc_html(home_url('/')) . '</code>'),
                    ]); ?>
                </div>
            </section>

            <section class="tbe-links__section" aria-labelledby="tbe-links-s-look">
                <h2 class="tb-heading" id="tbe-links-s-look"><?php esc_html_e('Look', 'tbe-links'); ?></h2>
                <div class="tb-surface tbe-links__fields">
                    <div class="tb-field">
                        <span class="tb-label" id="tbe-links-logo-label"><?php esc_html_e('Logo', 'tbe-links'); ?></span>
                        <span class="tb-help"><?php esc_html_e('It goes in the header, bottom right. Use a version that reads well on the header colour.', 'tbe-links'); ?></span>
                        <input type="hidden" name="tbe_links[logo_id]" id="tbe-links-logo-id" value="<?php echo (int) $s['logo_id']; ?>">
                        <div class="tbe-links__logo" id="tbe-links-logo-preview" style="background: <?php echo esc_attr($palette['header']); ?>"<?php echo $logo ? '' : ' hidden'; ?>>
                            <?php if ($logo): ?><img src="<?php echo esc_url($logo[0]); ?>" alt=""><?php endif; ?>
                        </div>
                        <div class="tbe-links__buttons">
                            <button type="button" class="tb-btn tb-btn--secondary tb-btn--compact" id="tbe-links-logo-choose" aria-describedby="tbe-links-logo-label"><?php esc_html_e('Choose logo', 'tbe-links'); ?></button>
                            <button type="button" class="tb-btn tb-btn--secondary tb-btn--compact tbe-links__remove" id="tbe-links-logo-remove"<?php echo $logo ? '' : ' hidden'; ?>><?php esc_html_e('Remove logo', 'tbe-links'); ?></button>
                        </div>
                    </div>
                    <?php self::field(__('Logo alternative text', 'tbe-links'), 'tbe_links[logo_alt]', $s['logo_alt'], ['help' => esc_html__('Usually the name of the organisation. If empty, the header name is used.', 'tbe-links')]); ?>
                    <div class="tbe-links__colors">
                        <?php self::field(__('Header colour', 'tbe-links'), 'tbe_links[colors][header]', $s['colors']['header'], ['type' => 'color', 'class' => 'tbe-links__color']); ?>
                        <?php self::field(__('Accent colour', 'tbe-links'), 'tbe_links[colors][accent]', $s['colors']['accent'], ['type' => 'color', 'class' => 'tbe-links__color']); ?>
                        <?php self::field(__('Line colour', 'tbe-links'), 'tbe_links[colors][line]', $s['colors']['line'], ['type' => 'color', 'class' => 'tbe-links__color']); ?>
                    </div>
                    <p class="tb-help"><?php esc_html_e('Text colours are chosen automatically so that every text reaches at least WCAG AA contrast. If a colour does not contrast enough, we use a safer one for that text and tell you here.', 'tbe-links'); ?></p>
                    <?php self::contrast_report($s['colors'], $palette); ?>
                </div>
            </section>

            <section class="tbe-links__section" aria-labelledby="tbe-links-s-measure">
                <h2 class="tb-heading" id="tbe-links-s-measure"><?php esc_html_e('Search engines and measurement', 'tbe-links'); ?></h2>
                <div class="tb-surface tbe-links__fields">
                    <?php self::checkbox(__('Let search engines index the page', 'tbe-links'), 'tbe_links[indexable]', !empty($s['indexable'])); ?>
                    <?php self::checkbox(__('Add UTM parameters to links that point to my domains', 'tbe-links'), 'tbe_links[utm][enabled]', !empty($s['utm']['enabled']), __('So your analytics tool shows which visits come from this page. The page itself sets no cookies and tracks nothing.', 'tbe-links')); ?>
                    <div class="tbe-links__three">
                        <?php self::field('utm_source', 'tbe_links[utm][source]', $s['utm']['source']); ?>
                        <?php self::field('utm_medium', 'tbe_links[utm][medium]', $s['utm']['medium']); ?>
                        <?php self::field('utm_campaign', 'tbe_links[utm][campaign]', $s['utm']['campaign']); ?>
                    </div>
                    <?php self::field(__('Your own domains', 'tbe-links'), 'tbe_links[utm][domains]', implode(' ', (array) $s['utm']['domains']), ['help' => esc_html__('Links to these domains are not marked as external and, if UTM parameters are on, receive them. Separated by spaces, for example example.com www.example.com', 'tbe-links')]); ?>
                    <?php self::checkbox(__('Show “Made with TBE Links” in the footer', 'tbe-links'), 'tbe_links[credit]', !empty($s['credit']), __('Optional. It helps other people find the plugin.', 'tbe-links')); ?>
                </div>
            </section>

            <div class="tbe-links__actions">
                <button type="submit" class="tb-btn"><?php esc_html_e('Save settings and publish', 'tbe-links'); ?></button>
            </div>
        </form>
        <?php
    }

    private static function contrast_report(array $colors, array $palette): void
    {
        $warnings = [];
        $accent = tbe_links_hex((string) $colors['accent'], '#009de0');
        $header = tbe_links_hex((string) $colors['header'], '#001635');
        if ($palette['subtitle'] !== $accent) {
            $warnings[] = __('The accent colour does not contrast enough with the header colour, so the subtitle is shown in the header text colour.', 'tbe-links');
        }
        if ($palette['title'] !== $header) {
            $warnings[] = __('The header colour is too light for titles on the page background, so titles and buttons use dark grey.', 'tbe-links');
        }
        if (tbe_links_contrast($palette['button-text'], $accent) < 4.5) {
            $warnings[] = __('No text colour reaches 4.5:1 on the accent colour. Choose a darker or lighter accent for the featured button.', 'tbe-links');
        }
        ?>
        <div class="tbe-links__preview" aria-label="<?php esc_attr_e('Colour preview', 'tbe-links'); ?>" role="img" style="<?php foreach ($palette as $k => $v) { echo '--p-' . esc_attr($k) . ':' . esc_attr($v) . ';'; } ?>">
            <div class="tbe-links__preview-head"><span class="tbe-links__preview-name"><?php echo esc_html(TBE_Links_Store::content()['profile']['name']); ?></span><span class="tbe-links__preview-rule"></span><span class="tbe-links__preview-sub"><?php esc_html_e('Subtitle', 'tbe-links'); ?></span></div>
            <div class="tbe-links__preview-body"><span class="tbe-links__preview-btn"><?php esc_html_e('Featured link', 'tbe-links'); ?></span><span class="tbe-links__preview-btn tbe-links__preview-btn--sec"><?php esc_html_e('Link', 'tbe-links'); ?></span></div>
        </div>
        <?php if ($warnings): ?>
            <div class="tb-notice"><h3 class="tb-notice__title"><?php esc_html_e('Notice about contrast', 'tbe-links'); ?></h3>
                <?php foreach ($warnings as $w): ?><p class="tb-notice__body"><?php echo esc_html($w); ?></p><?php endforeach; ?>
            </div>
        <?php endif;
    }

    private static function screen_history(): void
    {
        $history = TBE_Links_Store::history();
        ?>
        <section class="tbe-links__section" aria-labelledby="tbe-links-s-history">
            <h2 class="tb-heading" id="tbe-links-s-history"><?php esc_html_e('History', 'tbe-links'); ?></h2>
            <?php if (!$history): ?>
                <p><?php
                    /* translators: %d: number of versions kept. */
                    printf(esc_html__('There are no saved versions yet. Every time you save, we keep the previous version here. We keep the last %d.', 'tbe-links'), (int) TBE_Links_Store::MAX_HISTORY);
                ?></p>
            <?php else: ?>
                <p><?php
                    /* translators: %d: number of versions kept. */
                    printf(esc_html__('We keep the last %d versions. Restoring one publishes it straight away, and the current one goes into the history.', 'tbe-links'), (int) TBE_Links_Store::MAX_HISTORY);
                ?></p>
                <table class="tb-table">
                    <thead><tr><th scope="col"><?php esc_html_e('Date', 'tbe-links'); ?></th><th scope="col"><?php esc_html_e('Person', 'tbe-links'); ?></th><th scope="col"><?php esc_html_e('Moment', 'tbe-links'); ?></th><th scope="col"><span class="screen-reader-text"><?php esc_html_e('Action', 'tbe-links'); ?></span></th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $i => $v): ?>
                        <tr>
                            <td><?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string) $v['date'])); ?></td>
                            <td><?php echo esc_html((string) ($v['user'] ?? '')); ?></td>
                            <td><?php echo esc_html((string) ($v['reason'] ?? '')); ?></td>
                            <td>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="tbe-links__inline">
                                    <input type="hidden" name="action" value="tbe_links_restore">
                                    <input type="hidden" name="index" value="<?php echo (int) $i; ?>">
                                    <?php wp_nonce_field('tbe_links_restore'); ?>
                                    <button type="submit" class="tb-btn tb-btn--secondary tb-btn--compact"><?php esc_html_e('Restore this version', 'tbe-links'); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <section class="tbe-links__section" aria-labelledby="tbe-links-s-backup">
            <h2 class="tb-heading" id="tbe-links-s-backup"><?php esc_html_e('Backups', 'tbe-links'); ?></h2>
            <div class="tb-surface tbe-links__fields">
                <p><?php esc_html_e('Download your links and settings as a JSON file, to keep a copy or move them to another site. The logo is not included.', 'tbe-links'); ?></p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="tbe-links__inline">
                    <input type="hidden" name="action" value="tbe_links_export">
                    <?php wp_nonce_field('tbe_links_export'); ?>
                    <button type="submit" class="tb-btn tb-btn--secondary"><?php esc_html_e('Download backup', 'tbe-links'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" class="tbe-links__import">
                    <input type="hidden" name="action" value="tbe_links_import">
                    <?php wp_nonce_field('tbe_links_import'); ?>
                    <div class="tb-field">
                        <label class="tb-label" for="tbe-links-file"><?php esc_html_e('Import a backup', 'tbe-links'); ?></label>
                        <span class="tb-help" id="tbe-links-file-help"><?php esc_html_e('It replaces the current links and publishes them. The current version goes into the history first.', 'tbe-links'); ?></span>
                        <input type="file" id="tbe-links-file" name="tbe_links_file" accept="application/json,.json" aria-describedby="tbe-links-file-help" required>
                    </div>
                    <button type="submit" class="tb-btn tb-btn--secondary"><?php esc_html_e('Import and publish', 'tbe-links'); ?></button>
                </form>
            </div>
        </section>
        <?php
    }

    private static function error_icon(): string
    {
        return '<svg class="tb-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3 2 21h20L12 3zM12 10v5M12 17.5v.5"/></svg>';
    }
}
