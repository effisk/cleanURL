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
 * Everywhere (admin, blog, API, imports): clean the URL of every new entry.
 */
class Prepend
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::PREPEND));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        // Each blog's own setting is checked when an entry is saved
        App::behavior()->addBehavior('coreBeforePostCreate', Slug::coreBeforePostCreate(...));

        return true;
    }
}
