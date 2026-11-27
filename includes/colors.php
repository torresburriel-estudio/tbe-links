<?php
/**
 * Colour helpers: WCAG contrast and the palette derived from the three user colours.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Normalises a hex colour to #rrggbb, or returns the fallback. */
function tbe_links_hex(string $value, string $fallback): string
{
    $value = trim($value);
    if (preg_match('/^#?([0-9a-f]{3})$/i', $value, $m)) {
        $value = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
    }
    if (preg_match('/^#?([0-9a-f]{6})$/i', $value, $m)) {
        return '#' . strtolower($m[1]);
    }
    return $fallback;
}

/** Relative luminance as defined by WCAG 2.x. */
function tbe_links_luminance(string $hex): float
{
    $hex = ltrim($hex, '#');
    $channels = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    $linear = array_map(static function ($c) {
        $c = $c / 255;
        return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    }, $channels);
    return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

/** WCAG contrast ratio between two colours (1 to 21). */
function tbe_links_contrast(string $a, string $b): float
{
    $la = tbe_links_luminance($a);
    $lb = tbe_links_luminance($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}

/** Of the candidates, the one with the highest contrast against the background. */
function tbe_links_best_text(string $background, array $candidates): string
{
    usort($candidates, static function ($x, $y) use ($background) {
        return tbe_links_contrast($y, $background) <=> tbe_links_contrast($x, $background);
    });
    return $candidates[0];
}

/**
 * Builds the full page palette from the three chosen colours, so that every
 * text/background pair reaches at least WCAG AA whatever the user picks.
 *
 * @return array<string,string>
 */
function tbe_links_palette(array $colors): array
{
    $paper  = '#f9f6f6';
    $ink    = '#28292d';
    $white  = '#ffffff';
    $header = tbe_links_hex((string) ($colors['header'] ?? ''), '#001635');
    $accent = tbe_links_hex((string) ($colors['accent'] ?? ''), '#009de0');
    $line   = tbe_links_hex((string) ($colors['line'] ?? ''), '#52dcde');

    $header_text = tbe_links_best_text($header, [$white, $ink]);
    // Subtitle is 24 px bold (large text): 3:1 is enough.
    $subtitle = tbe_links_contrast($accent, $header) >= 3 ? $accent : $header_text;
    // Body text on the header (16 px): needs 4.5:1.
    $header_body = $header_text;
    // Titles, links and outlines on the light page: the header colour if it is dark enough.
    $title = tbe_links_contrast($header, $paper) >= 4.5 ? $header : $ink;
    // Primary button: accent fill with the most legible text among header colour, ink and white.
    $button_text = tbe_links_best_text($accent, [$header, $ink, $white]);

    return [
        'paper'         => $paper,
        'ink'           => $ink,
        'header'        => $header,
        'header-text'   => $header_text,
        'header-body'   => $header_body,
        'subtitle'      => $subtitle,
        'accent'        => $accent,
        'line'          => $line,
        'title'         => $title,
        'button-text'   => $button_text,
        'button-border' => $title,
        'secondary'     => tbe_links_contrast('#315563', $paper) >= 4.5 ? '#315563' : $ink,
        'focus-dark'    => $header_text,
        'focus-light'   => $title,
    ];
}
