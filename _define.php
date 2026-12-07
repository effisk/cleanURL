<?php

/**
 * @brief SupaCleanURL, a plugin for Dotclear 2
 *
 * Gives new entries and pages clean URLs: lowercase letters, digits and
 * dashes, with no accents, spaces or punctuation, and never a duplicate.
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @copyright effisk
 * @copyright AGPL-3.0
 */
if (isset($this) && is_object($this) && method_exists($this, 'registerModule') && isset($this->id) && is_string($this->id)) {
    $this->registerModule(
        'SupaCleanURL',                                             // Name
        'Gives new entries and pages clean URLs: lowercase letters, digits and dashes (developed with the help of AI)', // Description
        'effisk',                                                   // Author
        '1.0.3',                                                    // Version
        [
            'requires'    => [['core', '2.36']],
            'permissions' => 'My',
            'type'        => 'plugin',
            'settings'    => [
                'blog' => '#params.cleanUrl_params',
            ],
            'details'     => 'https://github.com/effisk/cleanUrl',
            'support'     => 'https://github.com/effisk/cleanUrl/issues',
            'repository'  => 'https://raw.githubusercontent.com/effisk/cleanUrl/main/dcstore.xml',
        ]
    );
}
