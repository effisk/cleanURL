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
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Html\Form\Fieldset;
use Dotclear\Helper\Html\Form\Input;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Legend;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Number;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Interface\Core\BlogSettingsInterface;

/**
 * Settings fieldset in the blog parameters, and the editor preview.
 */
class BackendBehaviors
{
    /**
     * Settings of the blog being edited (not always the current blog).
     *
     * @return array{active: bool, clean_typed: bool, max_length: int, apostrophe: string, and_word: string}
     */
    private static function settingsOf(BlogSettingsInterface $settings): array
    {
        $s = $settings->get(My::id());
        $c = My::DEFAULTS;
        if ($s->settingExists('active')) {
            $c['active'] = $s->getBool('active', false);
        }
        if ($s->settingExists('clean_typed')) {
            $c['clean_typed'] = $s->getBool('clean_typed', false);
        }
        if ($s->settingExists('max_length')) {
            $c['max_length'] = max(0, min(My::MAX_LENGTH_LIMIT, $s->getInt('max_length', false)));
        }
        if ($s->settingExists('apostrophe') && in_array($v = $s->getStr('apostrophe', false), My::APOSTROPHE, true)) {
            $c['apostrophe'] = $v;
        }
        if ($s->settingExists('and_word')) {
            $c['and_word'] = mb_substr(trim((string) preg_replace('/[^\p{L}\p{N} -]+/u', '', $s->getStr('and_word', false))), 0, 30);
        }

        return $c;
    }

    public static function adminBlogPreferencesForm(BlogSettingsInterface $settings): string
    {
        $c    = self::settingsOf($settings);
        $lang = strtolower(substr($settings->get('system')->getStr('lang', false), 0, 2));
        $and  = My::AND_WORDS[$lang] ?? 'and';

        echo (new Fieldset('cleanUrl_params'))
            ->legend(new Legend(__('SupaCleanURL')))
            ->fields([
                (new Para())->items([
                    (new Checkbox('cleanUrl_active', $c['active']))
                        ->value(1)
                        ->label(new Label(__('Give new entries and pages clean URLs'), Label::IL_FT)),
                ]),
                (new Note())
                    ->class('form-note')
                    ->text(__('Lowercase letters, digits and dashes only: accents become plain letters, spaces and punctuation become dashes. A URL already used gets -2, -3… Existing URLs are never changed, unless someone changes or clears the URL field of an entry.')),
                (new Para())->items([
                    (new Checkbox('cleanUrl_clean_typed', $c['clean_typed']))
                        ->value(1)
                        ->label(new Label(__('Also clean URLs typed by hand'), Label::IL_FT)),
                ]),
                (new Para())->items([
                    (new Number('cleanUrl_max_length', 0, My::MAX_LENGTH_LIMIT, $c['max_length']))
                        ->label(new Label(__('Longest title part of a URL, in characters:'), Label::IL_TF)),
                ]),
                (new Note())
                    ->class('form-note')
                    ->text(__('Long titles are cut between two words. 0 means no limit.')),
                (new Para())->items([
                    (new Select('cleanUrl_apostrophe'))
                        ->items([
                            __('removed (dont-stop)')  => 'remove',
                            __('a dash (don-t-stop)')  => 'dash',
                        ])
                        ->default($c['apostrophe'])
                        ->label(new Label(__('Apostrophes become:'), Label::IL_TF)),
                ]),
                (new Para())->items([
                    (new Input('cleanUrl_and_word'))
                        ->size(12)
                        ->maxlength(30)
                        // Dotclear's form helpers print values as given: escape them
                        ->value(Html::escapeHTML($c['and_word']))
                        ->placeholder(Html::escapeHTML($and))
                        ->label(new Label(__('"&" becomes:'), Label::IL_TF)),
                ]),
                (new Note())
                    ->class('form-note')
                    ->text(sprintf(__('Leave empty to use the blog language\'s word: "%s".'), Html::escapeHTML($and))),
            ])
            ->render();

        return '';
    }

    public static function adminBeforeBlogSettingsUpdate(BlogSettingsInterface $settings): string
    {
        $ws   = $settings->get(My::id());
        $type = App::blogWorkspace();
        $len  = isset($_POST['cleanUrl_max_length']) && is_numeric($_POST['cleanUrl_max_length']) ? (int) $_POST['cleanUrl_max_length'] : My::DEFAULTS['max_length'];
        $apo  = isset($_POST['cleanUrl_apostrophe']) && in_array($_POST['cleanUrl_apostrophe'], My::APOSTROPHE, true) ? $_POST['cleanUrl_apostrophe'] : 'remove';
        // Only letters, digits, spaces and dashes: it only ever ends up in a URL
        $and = isset($_POST['cleanUrl_and_word']) && is_string($_POST['cleanUrl_and_word']) ? $_POST['cleanUrl_and_word'] : '';
        $and = mb_substr(trim((string) preg_replace('/[^\p{L}\p{N} -]+/u', '', $and)), 0, 30);

        $ws->put('active', !empty($_POST['cleanUrl_active']), $type::NS_BOOL, 'Give new entries clean URLs');
        $ws->put('clean_typed', !empty($_POST['cleanUrl_clean_typed']), $type::NS_BOOL, 'Also clean URLs typed by hand');
        $ws->put('max_length', max(0, min(My::MAX_LENGTH_LIMIT, $len)), $type::NS_INT, 'Longest title part of a URL (0 = no limit)');
        $ws->put('apostrophe', $apo, $type::NS_STRING, 'Apostrophes: remove or dash');
        $ws->put('and_word', $and, $type::NS_STRING, 'What "&" becomes (empty = blog language)');

        return '';
    }

    /**
     * Post and page editors: the preview of the URL under the title.
     */
    public static function editorHeaders(string $type): string
    {
        if (!My::config()['active']) {
            return '';
        }

        return App::backend()->page()->jsJson('cleanurl', [
            'type' => $type,
            'msg'  => [
                'label'     => __('URL:'),
                'unchanged' => __('unchanged'),
                'title'     => __('built from the title'),
                'typed'     => __('as typed, cleaned'),
                'kept'      => __('as typed'),
                'error'     => __('The URL could not be previewed.'),
            ],
        ]) .
        My::jsLoad('preview');
    }
}
