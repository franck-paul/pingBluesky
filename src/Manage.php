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

use Dotclear\App;
use Dotclear\Helper\Process\TraitProcess;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Fieldset;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Input;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Legend;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Radio;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Html;
use Exception;

class Manage
{
    use TraitProcess;

    /**
     * Initializes the page.
     */
    public static function init(): bool
    {
        return self::status(My::checkContext(My::MANAGE));
    }

    /**
     * Processes the request(s).
     */
    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        if ($_POST !== []) {
            $_Bool = fn (string $name): bool => !empty($_POST[$name]);
            $_Int  = fn (string $name, int $default = 0): int => isset($_POST[$name]) && is_numeric($val = $_POST[$name]) ? (int) $val : $default;
            $_Str  = fn (string $name, string $default = ''): string => isset($_POST[$name]) && is_string($val = $_POST[$name]) ? trim($val) : $default;

            try {
                $settings = My::settings();

                $settings->put('active', $_Bool('pb_active'), App::blogWorkspace()::NS_BOOL);

                $settings->put('instance', $_Str('pb_instance'), App::blogWorkspace()::NS_STRING);
                $settings->put('account', $_Str('pb_account'), App::blogWorkspace()::NS_STRING);
                $settings->put('token', $_Str('pb_token'), App::blogWorkspace()::NS_STRING);
                $settings->put('prefix', $_Str('pb_prefix'), App::blogWorkspace()::NS_STRING);
                $settings->put('tags', $_Bool('pb_tags'), App::blogWorkspace()::NS_BOOL);
                $settings->put('tags_mode', $_Int('pb_tags_mode'), App::blogWorkspace()::NS_INT);
                $settings->put('cats', $_Bool('pb_cats'), App::blogWorkspace()::NS_BOOL);
                $settings->put('cats_mode', $_Int('pb_cats_mode'), App::blogWorkspace()::NS_INT);
                $settings->put('auto_ping', $_Bool('pb_auto_ping'), App::blogWorkspace()::NS_BOOL);
                $settings->put('only_cat', $_Bool('pb_only_cat'), App::blogWorkspace()::NS_BOOL);
                $settings->put('only_cat_id', $_Int('pb_only_cat_id'), App::blogWorkspace()::NS_INT);

                App::blog()->triggerBlog();

                App::backend()->notices()->addSuccessNotice(__('Settings have been successfully updated.'));
                My::redirect();
            } catch (Exception $e) {
                App::error()->add($e->getMessage());
            }
        }

        return true;
    }

    /**
     * Renders the page.
     */
    public static function render(): void
    {
        if (!self::status()) {
            return;
        }

        $settings = My::settings();

        App::backend()->page()->openModule(
            My::name(),
            App::backend()->page()->jsConfirmClose('ping_bluesky_params')
        );

        echo App::backend()->page()->breadcrumb(
            [
                Html::escapeHTML(App::blog()->name()) => '',
                __('Ping Bluesky')                    => '',
            ]
        );
        echo App::backend()->notices()->getNotices();

        // Form

        $instance    = $settings->getStr('instance', false);
        $account     = $settings->getStr('account', false);
        $token       = $settings->getStr('token', false);
        $prefix      = $settings->getStr('prefix', false);
        $auto_ping   = $settings->getBool('auto_ping') ?? true;
        $only_cat_id = $settings->getInt('only_cat_id', false);

        $references_mode_options_tags = [
            My::REFS_MODE_NONE       => __('No conversion'),
            My::REFS_MODE_NOSPACE    => __('Spaces will be removed'),
            My::REFS_MODE_CAMELCASE  => __('Spaces will be removed and tag will then be convert to <samp>camelCase</samp>'),
            My::REFS_MODE_PASCALCASE => __('Spaces will be removed and tag will then be convert to <samp>PascalCase</samp>'),
        ];
        $references_mode_options_cats = [
            My::REFS_MODE_NONE       => __('No conversion'),
            My::REFS_MODE_NOSPACE    => __('Spaces will be removed'),
            My::REFS_MODE_CAMELCASE  => __('Spaces will be removed and category name will then be convert to <samp>camelCase</samp>'),
            My::REFS_MODE_PASCALCASE => __('Spaces will be removed and category name will then be convert to <samp>PascalCase</samp>'),
        ];
        $tagsmodes = [];
        $catsmodes = [];
        $tags_mode = $settings->getInt('tags_mode') ?? My::REFS_MODE_CAMELCASE;
        $cats_mode = $settings->getInt('cats_mode') ?? My::REFS_MODE_CAMELCASE;

        $i = 0;
        foreach ($references_mode_options_tags as $k => $v) {
            $tagsmodes[] = (new Radio(['pb_tags_mode', 'pb_tags_mode-' . $i], $tags_mode === $k))
                ->value($k)
                ->label((new Label($v, Label::INSIDE_TEXT_AFTER)));
            ++$i;
        }

        $i = 0;
        foreach ($references_mode_options_cats as $k => $v) {
            $catsmodes[] = (new Radio(['pb_cats_mode', 'pb_cats_mode-' . $i], $cats_mode === $k))
                ->value($k)
                ->label((new Label($v, Label::INSIDE_TEXT_AFTER)));
            ++$i;
        }

        $categories_combo = App::backend()->combos()->getCategoriesCombo(
            App::blog()->getCategories()
        );

        echo (new Form('ping_bluesky_params'))
            ->action(App::backend()->getPageURL())
            ->method('post')
            ->fields([
                (new Para())->items([
                    (new Checkbox('pb_active', $settings->getBool('active', false)))
                        ->value(1)
                        ->label((new Label(__('Activate pingBluesky plugin'), Label::INSIDE_TEXT_AFTER))),
                    (new Note())
                        ->class('form-note')
                        ->text(sprintf(
                            __('The mandatory cURL library is <strong>%s</strong>.'),
                            function_exists('curl_version') ? __('installed and enabled') : __('missing or disabled')
                        )),
                ]),
                (new Para())->items([
                    (new Input('pb_instance'))
                        ->size(48)
                        ->maxlength(128)
                        ->value(Html::escapeHTML($instance))
                        ->required(true)
                        ->label((new Label(
                            (new Text('abbr', '*'))->title(__('Required field'))->render() . __('Bluesky instance:'),
                            Label::OUTSIDE_TEXT_BEFORE
                        ))->id('a11yc_label_label')->class('required')->title(__('Required field'))),
                ]),
                (new Para())->items([
                    (new Input('pb_account'))
                        ->size(48)
                        ->maxlength(128)
                        ->value(Html::escapeHTML($account))
                        ->required(true)
                        ->label((new Label(
                            (new Text('abbr', '*'))->title(__('Required field'))->render() . __('Account handle:'),
                            Label::OUTSIDE_TEXT_BEFORE
                        ))->id('a11yc_label_label')->class('required')->title(__('Required field'))),
                ]),
                (new Para())->items([
                    (new Input('pb_token'))
                        ->size(64)
                        ->maxlength(128)
                        ->value(Html::escapeHTML($token))
                        ->required(true)
                        ->label((new Label(
                            (new Text('abbr', '*'))->title(__('Required field'))->render() . __('Application token:'),
                            Label::OUTSIDE_TEXT_BEFORE
                        ))->id('a11yc_label_label')->class('required')->title(__('Required field'))),
                ]),
                (new Para())->items([
                    (new Input('pb_prefix'))
                        ->size(30)
                        ->maxlength(128)
                        ->value(Html::escapeHTML($prefix))
                        ->label((new Label(__('Status prefix:'), Label::OUTSIDE_TEXT_BEFORE))),
                ]),
                (new Fieldset())
                    ->legend(new Legend(__('Automatic ping')))
                    ->fields([
                        (new Checkbox('pb_auto_ping', $auto_ping))
                            ->value(1)
                            ->label((new Label(__('Automatically ping when an entry is first published'), Label::INSIDE_TEXT_AFTER))),
                        (new Para())->items([
                            (new Checkbox('pb_only_cat', $settings->getBool('only_cat', false)))
                                ->value(1)
                                ->label((new Label(__('Restrict automatic ping to one category only'), Label::INSIDE_TEXT_AFTER))),
                        ]),
                        (new Para())
                            ->items([
                                (new Select('pb_only_cat_id'))
                                    ->items($categories_combo)
                                    ->default($only_cat_id)
                                    ->label(new Label(__('Category:'), Label::IL_TF)),
                            ]),

                    ]),
                (new Fieldset())
                    ->legend(new Legend(__('Tags')))
                    ->fields([
                        (new Para())->items([
                            (new Checkbox('pb_tags', $settings->getBool('tags', false)))
                                ->value(1)
                                ->label((new Label(__('List tags as hashtags'), Label::INSIDE_TEXT_AFTER))),
                        ]),
                        (new Note())
                            ->class('form-note')
                            ->text(__('The tags, inserted as hashtags are currently not recognized on Bluesky.')),
                        (new Para())->class('pretty-title')->items([
                            (new Text(null, __('Tags conversion mode:'))),
                        ]),
                        ...$tagsmodes,
                    ]),
                (new Fieldset())
                    ->legend(new Legend(__('Categories')))
                    ->fields([
                        (new Para())->items([
                            (new Checkbox('pb_cats', $settings->getBool('cats', false)))
                                ->value(1)
                                ->label((new Label(__('List the names of the categories as hashtags'), Label::INSIDE_TEXT_AFTER))),
                        ]),
                        (new Note())
                            ->class('form-note')
                            ->text(__('It will also add the names of the parent categories')),
                        (new Para())->class('pretty-title')->items([
                            (new Text(null, __('Categories conversion mode:'))),
                        ]),
                        ...$catsmodes,
                    ]),
                // Submit
                (new Para())->items([
                    (new Submit(['frmsubmit']))
                        ->value(__('Save')),
                    ...My::hiddenFields(),
                ]),
            ])
            ->render();

        App::backend()->page()->closeModule();
    }
}
