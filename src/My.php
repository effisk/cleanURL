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
use Dotclear\Module\MyPlugin;

/**
 * Module helper and settings (one set per blog).
 */
class My extends MyPlugin
{
    public const DEFAULTS = [
        'active'      => false,     // off until a blog administrator turns it on
        'clean_typed' => true,      // also clean URLs typed by hand
        'max_length'  => 80,        // longest title part, in characters (0 = no limit)
        'apostrophe'  => 'remove',  // 'remove': dont-stop / 'dash': don-t-stop
        'and_word'    => '',        // what "&" becomes ('' = the blog language's word for "and")
    ];

    public const APOSTROPHE = ['remove', 'dash'];

    /** Highest length limit accepted (Dotclear's post_url column is 255 characters). */
    public const MAX_LENGTH_LIMIT = 200;

    /** "And", by blog language, when the and_word setting is empty. */
    public const AND_WORDS = [
        'fr' => 'et',
        'de' => 'und',
        'es' => 'y',
        'it' => 'e',
        'pt' => 'e',
        'nl' => 'en',
        'ca' => 'i',
    ];

    /**
     * Settings of the current blog, with defaults applied and values checked.
     *
     * @return array{active: bool, clean_typed: bool, max_length: int, apostrophe: string, and_word: string}
     */
    public static function config(): array
    {
        $c = self::DEFAULTS;
        if (!App::blog()->isDefined()) {
            return $c;
        }
        // Dotclear loads every saved setting of the blog at once. If this plugin has none
        // for the blog, keep the defaults (off) instead of asking the database: this runs
        // inside Dotclear's table lock when an entry is created, where MySQL refuses to
        // read the settings table (error 1100).
        if (!App::blog()->settings()->exists(self::id())) {
            return $c;
        }
        $s = self::settings();

        if ($s->settingExists('active')) {
            $c['active'] = $s->getBool('active', false);
        }
        if ($s->settingExists('clean_typed')) {
            $c['clean_typed'] = $s->getBool('clean_typed', false);
        }
        if ($s->settingExists('max_length')) {
            $c['max_length'] = max(0, min(self::MAX_LENGTH_LIMIT, $s->getInt('max_length', false)));
        }
        if ($s->settingExists('apostrophe') && in_array($v = $s->getStr('apostrophe', false), self::APOSTROPHE, true)) {
            $c['apostrophe'] = $v;
        }
        if ($s->settingExists('and_word')) {
            $c['and_word'] = mb_substr(trim((string) preg_replace('/[^\p{L}\p{N} -]+/u', '', $s->getStr('and_word', false))), 0, 30);
        }

        return $c;
    }

    /**
     * What "&" becomes on this blog.
     */
    public static function andWord(string $setting): string
    {
        if ($setting !== '') {
            return $setting;
        }
        $lang = App::blog()->isDefined() ? strtolower(substr(App::blog()->settings()->get('system')->getStr('lang', false), 0, 2)) : '';

        return self::AND_WORDS[$lang] ?? 'and';
    }
}
