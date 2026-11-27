<?php
/**
 * Storage, validation, history and import/export of the links and settings.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class TBE_Links_Store
{
    const OPTION_CONTENT  = 'tbe_links_content';
    const OPTION_SETTINGS = 'tbe_links_settings';
    const OPTION_HISTORY  = 'tbe_links_history';
    const MAX_HISTORY     = 20;
    const SCHEMES         = ['http', 'https', 'mailto', 'tel'];
    const RESERVED        = ['wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'feed', 'cgi-bin'];

    /* ---------- Defaults ---------- */

    public static function default_content(): array
    {
        $footer = [];
        $privacy = get_privacy_policy_url();
        if ($privacy) {
            $footer[] = ['title' => __('Privacy', 'tbe-links'), 'url' => $privacy];
        }
        return [
            'profile' => [
                'name'        => (string) get_bloginfo('name'),
                'subtitle'    => (string) get_bloginfo('description'),
                'description' => '',
            ],
            'groups' => [
                [
                    'title' => '',
                    'links' => [
                        ['title' => __('Website', 'tbe-links'), 'description' => '', 'url' => home_url('/'), 'featured' => true, 'active' => true],
                    ],
                ],
            ],
            'social' => [],
            'footer' => $footer,
        ];
    }

    public static function default_settings(): array
    {
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        return [
            'folder'    => 'links',
            'logo_id'   => 0,
            'logo_alt'  => '',
            'colors'    => ['header' => '#001635', 'accent' => '#009de0', 'line' => '#52dcde'],
            'utm'       => ['enabled' => false, 'source' => 'link-in-bio', 'medium' => 'social', 'campaign' => 'links', 'domains' => $host ? [$host] : []],
            'indexable' => true,
            'credit'    => true,
        ];
    }

    /* ---------- Read ---------- */

    public static function content(): array
    {
        $content = get_option(self::OPTION_CONTENT, null);
        return is_array($content) ? $content : self::default_content();
    }

    public static function settings(): array
    {
        $settings = get_option(self::OPTION_SETTINGS, null);
        $defaults = self::default_settings();
        if (!is_array($settings)) {
            return $defaults;
        }
        $settings = array_merge($defaults, $settings);
        $settings['colors'] = array_merge($defaults['colors'], (array) $settings['colors']);
        $settings['utm'] = array_merge($defaults['utm'], (array) $settings['utm']);
        return $settings;
    }

    /** Fingerprint used to detect concurrent edits. */
    public static function fingerprint(): string
    {
        return md5((string) wp_json_encode([get_option(self::OPTION_CONTENT), get_option(self::OPTION_SETTINGS)]));
    }

    /* ---------- Write ---------- */

    public static function save_content(array $content): void
    {
        update_option(self::OPTION_CONTENT, $content, false);
    }

    public static function save_settings(array $settings): void
    {
        update_option(self::OPTION_SETTINGS, $settings, false);
    }

    public static function snapshot(string $reason): void
    {
        $history = get_option(self::OPTION_HISTORY, []);
        $history = is_array($history) ? $history : [];
        $user = wp_get_current_user();
        array_unshift($history, [
            'date'     => current_time('mysql'),
            'user'     => $user->exists() ? $user->display_name : '',
            'reason'   => $reason,
            'content'  => self::content(),
            'settings' => self::settings(),
        ]);
        update_option(self::OPTION_HISTORY, array_slice($history, 0, self::MAX_HISTORY), false);
    }

    public static function history(): array
    {
        $history = get_option(self::OPTION_HISTORY, []);
        return is_array($history) ? $history : [];
    }

    /* ---------- Sanitising ---------- */

    private static function text($value, int $max): string
    {
        $text = sanitize_text_field((string) $value);
        return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
    }

    /** Returns the sanitised URL, or an empty string when it is not allowed. */
    public static function url($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $scheme = strtolower((string) wp_parse_url($value, PHP_URL_SCHEME));
        if (!in_array($scheme, self::SCHEMES, true)) {
            return '';
        }
        if (in_array($scheme, ['http', 'https'], true) && !wp_parse_url($value, PHP_URL_HOST)) {
            return '';
        }
        return esc_url_raw($value, self::SCHEMES);
    }

    /**
     * Validates the content posted by the editor.
     *
     * @return array{0: array, 1: string[]} Clean content and error messages.
     */
    public static function sanitize_content(array $input): array
    {
        $errors = [];
        $name = self::text($input['profile']['name'] ?? '', 80);
        if ($name === '') {
            $errors[] = __('The header name is missing.', 'tbe-links');
        }
        $clean = [
            'profile' => [
                'name'        => $name,
                'subtitle'    => self::text($input['profile']['subtitle'] ?? '', 140),
                'description' => self::text($input['profile']['description'] ?? '', 280),
            ],
            'groups' => [],
            'social' => [],
            'footer' => [],
        ];

        foreach (array_values((array) ($input['groups'] ?? [])) as $g => $group) {
            $links = [];
            foreach (array_values((array) ($group['links'] ?? [])) as $l => $link) {
                $title = self::text($link['title'] ?? '', 120);
                $raw_url = trim((string) ($link['url'] ?? ''));
                if ($title === '' && ($raw_url === '' || $raw_url === 'https://')) {
                    continue;
                }
                $url = self::url($raw_url);
                /* translators: 1: block number, 2: link number. */
                $where = sprintf(__('block %1$d, link %2$d', 'tbe-links'), $g + 1, $l + 1);
                if ($title === '') {
                    /* translators: %s: position, e.g. "block 1, link 2". */
                    $errors[] = sprintf(__('The title of %s is missing.', 'tbe-links'), $where);
                }
                if ($url === '') {
                    /* translators: 1: position, e.g. "block 1, link 2"; 2: link title or address. */
                    $errors[] = sprintf(__('The address of %1$s (“%2$s”) is not valid. It must start with https://, mailto: or tel:.', 'tbe-links'), $where, $title !== '' ? $title : $raw_url);
                }
                $links[] = [
                    'title'       => $title,
                    'description' => self::text($link['description'] ?? '', 160),
                    'url'         => $url,
                    'featured'    => !empty($link['featured']),
                    'active'      => !empty($link['active']),
                ];
            }
            $clean['groups'][] = ['title' => self::text($group['title'] ?? '', 80), 'links' => $links];
        }

        $lists = [
            'social' => __('social network', 'tbe-links'),
            'footer' => __('footer link', 'tbe-links'),
        ];
        foreach ($lists as $key => $label) {
            foreach (array_values((array) ($input[$key] ?? [])) as $i => $item) {
                $title = self::text($item['title'] ?? '', 60);
                $raw_url = trim((string) ($item['url'] ?? ''));
                if ($title === '' && ($raw_url === '' || $raw_url === 'https://')) {
                    continue;
                }
                $url = self::url($raw_url);
                if ($title === '' || $url === '') {
                    /* translators: 1: item type, e.g. "social network"; 2: its number. */
                    $errors[] = sprintf(__('Check %1$s number %2$d: it needs a name and a valid address.', 'tbe-links'), $label, $i + 1);
                }
                $clean[$key][] = ['title' => $title, 'url' => $url];
            }
        }
        return [$clean, $errors];
    }

    /** Folder name rules: one level, lowercase letters, digits and hyphens. */
    public static function sanitize_folder($value): string
    {
        $folder = strtolower(trim((string) $value, " /\\\t\n\r"));
        return preg_match('/^[a-z0-9][a-z0-9-]{0,62}$/', $folder) && !in_array($folder, self::RESERVED, true) ? $folder : '';
    }

    /**
     * @return array{0: array, 1: string[]}
     */
    public static function sanitize_settings(array $input): array
    {
        $errors = [];
        $current = self::settings();
        $folder = self::sanitize_folder($input['folder'] ?? '');
        if ($folder === '') {
            $errors[] = __('The folder name can only contain lowercase letters, numbers and hyphens, and cannot be a WordPress folder.', 'tbe-links');
            $folder = $current['folder'];
        }
        $domains = array_filter(array_map(static function ($d) {
            $d = strtolower(trim((string) $d));
            return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $d) ? $d : '';
        }, preg_split('/[\s,]+/', is_array($input['utm']['domains'] ?? null) ? implode(' ', $input['utm']['domains']) : (string) ($input['utm']['domains'] ?? ''))));

        $clean = [
            'folder'    => $folder,
            'logo_id'   => absint($input['logo_id'] ?? 0),
            'logo_alt'  => self::text($input['logo_alt'] ?? '', 120),
            'colors'    => [
                'header' => tbe_links_hex((string) ($input['colors']['header'] ?? ''), $current['colors']['header']),
                'accent' => tbe_links_hex((string) ($input['colors']['accent'] ?? ''), $current['colors']['accent']),
                'line'   => tbe_links_hex((string) ($input['colors']['line'] ?? ''), $current['colors']['line']),
            ],
            'utm'       => [
                'enabled'  => !empty($input['utm']['enabled']),
                'source'   => sanitize_key($input['utm']['source'] ?? '') ?: 'link-in-bio',
                'medium'   => sanitize_key($input['utm']['medium'] ?? '') ?: 'social',
                'campaign' => sanitize_key($input['utm']['campaign'] ?? '') ?: 'links',
                'domains'  => array_values(array_unique($domains)),
            ],
            'indexable' => !empty($input['indexable']),
            'credit'    => !empty($input['credit']),
        ];
        if ($clean['logo_id'] && !wp_attachment_is_image($clean['logo_id'])) {
            $clean['logo_id'] = 0;
            $errors[] = __('The logo must be an image from the media library.', 'tbe-links');
        }
        return [$clean, $errors];
    }

    /* ---------- Import and export ---------- */

    public static function export(): array
    {
        return [
            'format'   => 'tbe-links',
            'version'  => 1,
            'content'  => self::content(),
            'settings' => array_diff_key(self::settings(), ['logo_id' => true]),
        ];
    }

    /**
     * Accepts a TBE Links export. It also understands the earlier Spanish
     * links.json format (perfil, grupos, redes, pie) used before version 1.0.
     *
     * @return array{0: ?array, 1: ?array} Content and settings (settings may be null).
     */
    public static function parse_import(array $data): array
    {
        if (($data['format'] ?? '') === 'tbe-links' && isset($data['content'])) {
            return [(array) $data['content'], isset($data['settings']) ? (array) $data['settings'] : null];
        }
        if (isset($data['perfil']) || isset($data['grupos'])) {
            $content = [
                'profile' => [
                    'name'        => $data['perfil']['nombre'] ?? '',
                    'subtitle'    => $data['perfil']['subtitulo'] ?? '',
                    'description' => $data['perfil']['descripcion'] ?? '',
                ],
                'groups' => array_map(static function ($g) {
                    return [
                        'title' => $g['titulo'] ?? '',
                        'links' => array_map(static function ($l) {
                            return [
                                'title'       => $l['titulo'] ?? '',
                                'description' => $l['descripcion'] ?? '',
                                'url'         => $l['url'] ?? '',
                                'featured'    => !empty($l['destacado']),
                                'active'      => $l['activo'] ?? true,
                            ];
                        }, (array) ($g['enlaces'] ?? [])),
                    ];
                }, (array) ($data['grupos'] ?? [])),
                'social' => (array) ($data['redes'] ?? []),
                'footer' => (array) ($data['pie'] ?? []),
            ];
            $content['social'] = array_map(static function ($r) { return ['title' => $r['titulo'] ?? '', 'url' => $r['url'] ?? '']; }, $content['social']);
            $content['footer'] = array_map(static function ($r) { return ['title' => $r['titulo'] ?? '', 'url' => $r['url'] ?? '']; }, $content['footer']);
            $settings = null;
            if (isset($data['utm']) && is_array($data['utm'])) {
                $p = (array) ($data['utm']['parametros'] ?? []);
                $settings = ['utm' => [
                    'enabled'  => !empty($data['utm']['activo']),
                    'source'   => $p['utm_source'] ?? '',
                    'medium'   => $p['utm_medium'] ?? '',
                    'campaign' => $p['utm_campaign'] ?? '',
                    'domains'  => implode(' ', (array) ($data['utm']['dominios'] ?? [])),
                ]];
            }
            return [$content, $settings];
        }
        return [null, null];
    }
}
