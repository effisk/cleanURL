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
use Dotclear\Helper\Process\TraitProcess;

/**
 * Admin: settings in the blog parameters, URL typed by hand, edits, preview.
 */
class Backend
{
    use TraitProcess;

    public static function init(): bool
    {
        // Dead but useful code (for l10n)
        __('SupaCleanURL');
        __('Gives new entries and pages clean URLs: lowercase letters, digits and dashes');

        return self::status(My::checkContext(My::BACKEND));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        App::behavior()->addBehaviors([
            'adminBlogPreferencesFormV2'    => BackendBehaviors::adminBlogPreferencesForm(...),
            'adminBeforeBlogSettingsUpdate' => BackendBehaviors::adminBeforeBlogSettingsUpdate(...),
            // What was typed in the URL field, before Dotclear tidies and numbers it
            'adminBeforePostCreate' => Slug::adminBeforeCreate(...),
            'adminBeforePageCreate' => Slug::adminBeforeCreate(...),
            // Edits: only a URL changed or cleared by hand
            'adminBeforePostUpdate' => Slug::adminBeforeUpdate(...),
            'adminBeforePageUpdate' => Slug::adminBeforeUpdate(...),
            // Preview under the title
            'adminPostHeaders' => fn (): string => BackendBehaviors::editorHeaders('post'),
            'adminPageHeaders' => fn (): string => BackendBehaviors::editorHeaders('page'),
        ]);

        App::rest()->addFunction('cleanUrlPreview', Rest::preview(...));

        return true;
    }
}
