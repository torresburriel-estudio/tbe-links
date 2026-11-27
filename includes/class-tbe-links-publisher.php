<?php
/**
 * Renders the public page and writes it as static files inside the site root.
 * Visitors never load WordPress: the page is plain HTML and CSS.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class TBE_Links_Publisher
{
    const MARKER = '.tbe-links';

    public static function root(): string
    {
        return untrailingslashit((string) apply_filters('tbe_links_root', ABSPATH));
    }

    public static function path(string $folder): string
    {
        return self::root() . '/' . $folder;
    }

    public static function public_url(string $folder): string
    {
        return home_url('/' . $folder . '/');
    }

    /** True when the folder does not exist, is empty, or was created by this plugin. */
    public static function folder_is_ours(string $folder): bool
    {
        $path = self::path($folder);
        if (!file_exists($path)) {
            return true;
        }
        if (!is_dir($path)) {
            return false;
        }
        if (file_exists($path . '/' . self::MARKER)) {
            return true;
        }
        $entries = array_diff((array) scandir($path), ['.', '..']);
        return count($entries) === 0;
    }

    public static function can_write(string $folder): bool
    {
        $path = self::path($folder);
        return file_exists($path) ? is_writable($path) : is_writable(self::root());
    }

    /**
     * Writes the page. Returns an error message, or an empty string on success.
     */
    public static function publish(array $content, array $settings): string
    {
        $folder = $settings['folder'];
        $path = self::path($folder);

        if (!self::folder_is_ours($folder)) {
            /* translators: %s: folder name. */
            return sprintf(__('The folder /%s/ already exists and was not created by TBE Links, so we have not touched it. Choose another folder name in Settings.', 'tbe-links'), $folder);
        }
        if (!file_exists($path) && !wp_mkdir_p($path . '/assets/fonts')) {
            /* translators: %s: folder path. */
            return sprintf(__('We could not create the folder %s. Check that WordPress can write in the root of your site.', 'tbe-links'), $path);
        }
        wp_mkdir_p($path . '/assets/fonts');

        // Static assets.
        $copies = ['public/links.css' => 'assets/links.css'];
        foreach (glob(TBE_LINKS_DIR . 'public/fonts/*') ?: [] as $font) {
            $copies['public/fonts/' . basename($font)] = 'assets/fonts/' . basename($font);
        }
        foreach ($copies as $from => $to) {
            if (!@copy(TBE_LINKS_DIR . $from, $path . '/' . $to)) {
                /* translators: %s: file path. */
                return sprintf(__('We could not write %s. Check the folder permissions.', 'tbe-links'), $path . '/' . $to);
            }
        }

        $html = self::render($content, $settings);
        if (!self::write_atomic($path . '/index.html', $html)) {
            /* translators: %s: file path. */
            return sprintf(__('We could not write %s. Check the folder permissions.', 'tbe-links'), $path . '/index.html');
        }
        self::write_atomic($path . '/' . self::MARKER, "Created by TBE Links. Do not edit files here: they are overwritten on every save.\n");
        return '';
    }

    private static function write_atomic(string $file, string $data): bool
    {
        $tmp = $file . '.tmp-' . wp_generate_password(8, false);
        if (file_put_contents($tmp, $data, LOCK_EX) === false) {
            return false;
        }
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }

    /** Adds UTM parameters to links that point to the configured domains. */
    public static function with_utm(string $url, array $utm): string
    {
        if (empty($utm['enabled'])) {
            return $url;
        }
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        if ($host === '' || !in_array($host, (array) $utm['domains'], true)) {
            return $url;
        }
        return add_query_arg(array_map('rawurlencode', [
            'utm_source'   => $utm['source'],
            'utm_medium'   => $utm['medium'],
            'utm_campaign' => $utm['campaign'],
        ]), $url);
    }

    /** External means a host that is neither this site nor one of the domains listed as own in Settings. */
    public static function is_external(string $url, array $settings = []): bool
    {
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        $own = array_merge([strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))], (array) ($settings['utm']['domains'] ?? []));
        return $host !== '' && !in_array($host, $own, true);
    }

    /** Renders the page in the site language, whatever the editor's own language. */
    public static function render(array $content, array $settings): string
    {
        $switched = switch_to_locale(get_locale());
        $logo = null;
        if (!empty($settings['logo_id'])) {
            $src = wp_get_attachment_image_src((int) $settings['logo_id'], 'full');
            if ($src) {
                $logo = ['url' => $src[0], 'width' => (int) $src[1], 'height' => (int) $src[2]];
            }
        }
        $palette = tbe_links_palette($settings['colors']);
        $credit_url = strpos(get_locale(), 'es') === 0
            ? 'https://torresburriel.com/promo/plugin-enlaces/'
            : 'https://torresburriel.com/promo/plugin-enlaces/en/';

        ob_start();
        include TBE_LINKS_DIR . 'templates/page.php';
        $html = (string) ob_get_clean();
        if ($switched) {
            restore_previous_locale();
        }
        return $html;
    }
}
