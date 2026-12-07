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
use Exception;
use Throwable;

/**
 * Admin service: the URL an entry will get when saved, for the editor preview.
 */
class Rest
{
    /**
     * @param   array<string, mixed>    $get
     *
     * @return  array<string, mixed>
     */
    public static function preview(array $get): array
    {
        try {
            return self::doPreview($get);
        } catch (Exception $e) {
            throw $e;
        } catch (Throwable $e) {
            // The REST server only reports Exception
            throw new Exception($e->getMessage());
        }
    }

    /**
     * @param   array<string, mixed>    $get
     *
     * @return  array<string, mixed>
     */
    private static function doPreview(array $get): array
    {
        if (!App::auth()->check(App::auth()->makePermissions([App::auth()::PERMISSION_USAGE, App::auth()::PERMISSION_CONTENT_ADMIN]), App::blog()->id())) {
            throw new Exception(__('You are not allowed to create an entry.'));
        }
        if (!My::config()['active']) {
            return ['active' => false];
        }
        $str   = fn (string $k): string => isset($get[$k]) && is_string($get[$k]) ? $get[$k] : '';
        $id    = (int) $str('id');
        $type  = $str('type') === 'page' ? 'page' : 'post';
        $title = mb_substr($str('title'), 0, 1000);
        $typed = mb_substr($str('url'), 0, 1000);
        $dt    = $str('dt');

        $current = null;
        if ($id > 0) {
            $rs = App::blog()->getPosts(['post_id' => $id, 'post_type' => '', 'no_content' => true]);
            if (!$rs->isEmpty()) {
                $current = $rs->strField('post_url');
                if ($dt === '') {
                    $dt = $rs->strField('post_dt');
                }
            }
        }

        // Pages are given a URL from the title alone, as the Pages plugin does
        $format = null;
        if ($type === 'page') {
            $format = App::blog()->settings()->get('system')->getStr('post_url_format', false);
            App::blog()->settings()->get('system')->set('post_url_format', '{t}');
        }

        try {
            $r = Slug::resolve($title, $typed, $current, $dt, max(0, $id), $type);
        } finally {
            if ($format !== null) {
                App::blog()->settings()->get('system')->set('post_url_format', $format);
            }
        }

        $public = App::blog()->url() . App::url()->getURLFor($type === 'page' ? 'pages' : 'post', $r['url']);

        return ['active' => true, 'url' => $r['url'], 'from' => $r['from'], 'public' => $public];
    }
}
