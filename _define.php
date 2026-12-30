<?php

/**
 * @brief pingBluesky, a plugin for Dotclear 2
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @author Franck Paul
 *
 * @copyright Franck Paul contact@open-time.net
 * @copyright GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

if (isset($this) && is_object($this) && method_exists($this, 'registerModule') && isset($this->id) && is_string($this->id)) {
    $this->registerModule(
        'Ping Bluesky',
        'Ping Bluesky',
        'Franck Paul',
        '4.3',
        [
            'date'        => '2026-12-19T10:45:59+0100',
            'requires'    => [['core', '2.39']],
            'type'        => 'plugin',
            'permissions' => 'My',
            'details'     => 'https://open-time.net/docs/plugins/pingBluesky',
            'support'     => 'https://github.com/franck-paul/pingBluesky',
            'repository'  => 'https://raw.githubusercontent.com/franck-paul/pingBluesky/main/dcstore.xml',
            'license'     => 'gpl2',
        ]
    );
}
