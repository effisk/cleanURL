<?php

/**
 * @brief SupaCleanURL, a plugin for Dotclear 2
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @copyright AGPL-3.0
 */
declare(strict_types=1);

namespace Dotclear\Plugin\cleanUrl;

use Dotclear\App;
use Dotclear\Database\Cursor;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Text;

/**
 * Builds clean, unique entry URLs.
 */
class Slug
{
    /** Letters that removeDiacritics() leaves alone or turns into one letter. */
    private const LETTERS = [
        'ß' => 'ss', 'ẞ' => 'ss', 'Æ' => 'ae', 'æ' => 'ae', 'Œ' => 'oe', 'œ' => 'oe',
        'Ø' => 'o', 'ø' => 'o', 'Þ' => 'th', 'þ' => 'th', 'Ð' => 'd', 'ð' => 'd',
        'Đ' => 'd', 'đ' => 'd', 'Ł' => 'l', 'ł' => 'l', 'ı' => 'i', 'Ŋ' => 'ng', 'ŋ' => 'ng',
    ];

    /** Apostrophes and look-alikes. */
    private const APOSTROPHES = "/['\u{2019}\u{2018}\u{02BC}\u{2032}`\u{00B4}]/u";

    /** Longest URL built (Dotclear's post_url column holds 255 characters; room is left for "-2", "-3"…). */
    public const URL_MAX = 240;

    /** Original URLs typed in the admin, by post type, waiting for coreBeforePostCreate. */
    private static ?string $typed = null;

    /**
     * Cleans a piece of text into lowercase letters, digits and dashes.
     *
     * @param array{active: bool, clean_typed: bool, max_length: int, apostrophe: string, and_word: string} $c
     */
    public static function slug(string $text, array $c): string
    {
        $s = Html::decodeEntities(strip_tags($text));
        $s = strtr($s, self::LETTERS);
        $s = Text::removeDiacritics($s);
        $s = mb_strtolower($s);
        $s = (string) preg_replace(self::APOSTROPHES, $c['apostrophe'] === 'dash' ? '-' : '', $s);
        $and = self::slugWord(My::andWord($c['and_word']));
        $s   = (string) preg_replace('/\s*&\s*/u', $and !== '' ? ' ' . $and . ' ' : '-', $s);
        $s   = (string) preg_replace('/[^a-z0-9]+/', '-', $s);
        $s   = trim($s, '-');

        return self::cut($s, $c['max_length']);
    }

    /**
     * Cleans a URL typed by hand: each part between slashes is cleaned; the slashes stay.
     *
     * @param array{active: bool, clean_typed: bool, max_length: int, apostrophe: string, and_word: string} $c
     */
    public static function typed(string $url, array $c): string
    {
        $parts = array_filter(
            array_map(fn (string $p): string => self::slug($p, $c), explode('/', $url)),
            fn (string $p): bool => $p !== ''
        );

        return implode('/', $parts);
    }

    /**
     * The URL Dotclear's format gives, with the title part cleaned.
     *
     * @param array{active: bool, clean_typed: bool, max_length: int, apostrophe: string, and_word: string} $c
     */
    public static function fromTitle(string $title, string $dt, int $id, string $type, array $c): string
    {
        $slug = self::slug($title, $c);
        if ($slug === '') {
            $slug = self::fallback($type, $id);
        }

        return self::format($slug, $dt, $id);
    }

    /**
     * Puts the title part into the blog's URL format ({y}/{m}/{d}/{t}, {t}, {id}…).
     */
    public static function format(string $titlePart, string $dt, int $id): string
    {
        $time   = $dt !== '' && ($t = strtotime($dt)) !== false ? $t : time();
        $format = App::blog()->settings()->get('system')->getStr('post_url_format', false);
        if ($format === '') {
            $format = '{y}/{m}/{d}/{t}';
        }

        return str_replace(
            ['{y}', '{m}', '{d}', '{t}', '{id}'],
            [date('Y', $time), date('m', $time), date('d', $time), $titlePart, (string) $id],
            $format
        );
    }

    /**
     * The URL Dotclear itself would build from the title (to tell it from a typed one).
     */
    public static function dotclearUrl(string $title, string $dt, int $id): string
    {
        return Text::tidyURL(self::format(Text::tidyURL($title), $dt, $id));
    }

    /**
     * True if $url is what Dotclear builds from the title, possibly numbered to avoid a duplicate.
     */
    public static function isFromTitle(string $url, string $title, string $dt, int $id): bool
    {
        $auto = self::dotclearUrl($title, $dt, $id);

        return $url === $auto || (bool) preg_match('/^' . preg_quote($auto, '/') . '-?\d+$/', $url);
    }

    /**
     * $url, or $url-2, $url-3… if another entry of the blog already has it.
     */
    public static function unique(string $url, int $id): string
    {
        $url  = self::fit($url);
        $free = $url;
        for ($n = 2; self::taken($free, $id) && $n < 10000; $n++) {
            $free = $url . '-' . $n;
        }

        return $free;
    }

    public static function taken(string $url, int $id): bool
    {
        $con = App::db()->con();
        $rs  = $con->select(
            'SELECT post_id FROM ' . $con->prefix() . App::blog()::POST_TABLE_NAME .
            " WHERE blog_id = '" . $con->escapeStr(App::blog()->id()) . "'" .
            " AND post_url = '" . $con->escapeStr($url) . "'" .
            ' AND post_id <> ' . $id
        );

        return !$rs->isEmpty();
    }

    public static function fallback(string $type, int $id): string
    {
        $type = (string) preg_replace('/[^a-z0-9]+/', '', strtolower($type));

        return ($type !== '' ? $type : 'post') . ($id > 0 ? '-' . $id : '');
    }

    /**
     * The URL an entry will get when saved.
     *
     * @param string      $title   Its title
     * @param string|null $typed   The URL typed by hand ('' or null when none)
     * @param string|null $current Its current URL (null for a new entry)
     *
     * @return array{url: string, from: string} from: 'title', 'typed', 'kept' or 'unchanged'
     */
    public static function resolve(string $title, ?string $typed, ?string $current, string $dt, int $id, string $type): array
    {
        $c     = My::config();
        $typed = trim((string) $typed);

        if ($current !== null && $typed === $current) {
            return ['url' => $current, 'from' => 'unchanged'];
        }
        if ($typed === '') {
            return ['url' => self::unique(self::fromTitle($title, $dt, $id, $type, $c), $id), 'from' => 'title'];
        }
        if (!$c['clean_typed']) {
            return ['url' => Text::tidyURL($typed), 'from' => 'kept'];
        }
        $url = self::typed($typed, $c);
        if ($url === '') {
            return ['url' => self::unique(self::fromTitle($title, $dt, $id, $type, $c), $id), 'from' => 'title'];
        }

        return ['url' => self::unique($url, $id), 'from' => 'typed'];
    }

    // Behaviours ------------------------------------------------------------

    /**
     * Admin: remember what was typed in the URL field, before Dotclear tidies and numbers it.
     */
    public static function adminBeforeCreate(Cursor $cur): string
    {
        self::$typed = My::config()['active'] ? $cur->strField('post_url') : null;

        return '';
    }

    /**
     * Every new entry (admin, API, import…), just before it is written.
     */
    public static function coreBeforePostCreate(mixed $blog, Cursor $cur): string
    {
        $typed       = self::$typed;
        self::$typed = null;
        if (!My::config()['active']) {
            return '';
        }

        $id    = $cur->intField('post_id');
        $title = $cur->strField('post_title');
        $dt    = $cur->strField('post_dt');
        $url   = $cur->strField('post_url');

        // Typed in the admin: use the original text. Otherwise tell a typed URL from one built from the title.
        if ($typed === null) {
            $typed = self::isFromTitle($url, $title, $dt, $id) ? '' : $url;
        }

        $r = self::resolve($title, $typed, null, $dt, $id, $cur->strField('post_type') ?: 'post');
        if ($r['from'] !== 'kept') {
            $cur->setStrField('post_url', $r['url']);
        }

        return '';
    }

    /**
     * Admin: an entry is saved. Its URL changes only if someone changed or cleared the URL field.
     */
    public static function adminBeforeUpdate(Cursor $cur, int $id): string
    {
        if (!My::config()['active'] || $id <= 0) {
            return '';
        }
        $rs = App::blog()->getPosts(['post_id' => $id, 'post_type' => '', 'no_content' => true]);
        if ($rs->isEmpty()) {
            return '';
        }
        $current = $rs->strField('post_url');
        $title   = $cur->strField('post_title') !== '' ? $cur->strField('post_title') : $rs->strField('post_title');
        $dt      = $cur->strField('post_dt') !== '' ? $cur->strField('post_dt') : $rs->strField('post_dt');

        $r = self::resolve($title, $cur->strField('post_url'), $current, $dt, $id, $rs->strField('post_type'));
        if (in_array($r['from'], ['title', 'typed'], true)) {
            $cur->setStrField('post_url', $r['url']);
        }

        return '';
    }

    // Helpers ---------------------------------------------------------------

    private static function slugWord(string $word): string
    {
        $s = Text::removeDiacritics(strtr($word, self::LETTERS));

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($s)), '-');
    }

    /**
     * Cuts a whole URL to URL_MAX characters, at a slash or a dash when possible.
     */
    private static function fit(string $url): string
    {
        if (strlen($url) <= self::URL_MAX) {
            return $url;
        }
        $cut = substr($url, 0, self::URL_MAX);
        $pos = max((int) strrpos($cut, '/'), (int) strrpos($cut, '-'));
        if ($pos > self::URL_MAX / 2) {
            $cut = substr($cut, 0, $pos);
        }

        return rtrim($cut, '/-');
    }

    private static function cut(string $s, int $max): string
    {
        if ($max <= 0 || strlen($s) <= $max) {
            return $s;
        }
        $cut = substr($s, 0, $max);
        // Cut between words when there is one to cut at
        if ($s[$max] !== '-' && ($pos = strrpos($cut, '-')) !== false && $pos > 0) {
            $cut = substr($cut, 0, $pos);
        }

        return trim($cut, '-');
    }
}
