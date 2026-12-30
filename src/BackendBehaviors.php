<?php

/**
 * @brief pingBluesky, a plugin for Dotclear 2
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @author Franck Paul and contributors
 *
 * @copyright Franck Paul contact@open-time.net
 * @copyright GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace Dotclear\Plugin\pingBluesky;

use ArrayObject;
use Dotclear\App;
use Dotclear\Core\Backend\Action\ActionsPosts;
use Dotclear\Plugin\pages\BackendActions as PagesBackendActions;

class BackendBehaviors
{
    public static function adminPostsActions(ActionsPosts $actionsPosts): string
    {
        // Add menuitem in actions dropdown list
        if (App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id())) {
            $actionsPosts->addAction(
                [__('Bluesky') => [__('Ping Bluesky') => 'pingBluesky']],
                self::adminPingBluesky(...)
            );
        }

        return '';
    }

    public static function adminPagesActions(PagesBackendActions $pagesBackendActions): string
    {
        // Add menuitem in actions dropdown list
        if (App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id())) {
            $pagesBackendActions->addAction(
                [__('Bluesky') => [__('Ping Bluesky') => 'pingBluesky']],
                self::adminPingBluesky(...)
            );
        }

        return '';
    }

    /**
     * @param      ActionsPosts|PagesBackendActions     $actionsPostsPages     Actions
     * @param      ArrayObject<string, mixed>           $arrayObject   The post
     */
    public static function adminPingBluesky(ActionsPosts|PagesBackendActions $actionsPostsPages, ArrayObject $arrayObject): void
    {
        $rs = $actionsPostsPages->getRS();
        if ($rs->rows() !== []) {
            $ids = [];
            while ($rs->fetch()) {
                $post_status = $rs->intField('post_status', true) ?: App::status()->post()::UNPUBLISHED;
                $post_id     = $rs->intField('post_id');
                if ($post_id !== 0 && $post_status === App::status()->post()::PUBLISHED) {
                    // Ping only published entry
                    $ids[] = $post_id;
                }
            }

            if ($ids !== []) {
                Helper::ping(App::blog(), $ids, true);
                App::backend()->notices()->addSuccessNotice(__('All entries have been ping to Bluesky.'));
            }

            $actionsPostsPages->redirect(true);
        } else {
            $actionsPostsPages->redirect();
        }
    }
}
