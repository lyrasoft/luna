<?php

declare(strict_types=1);

namespace App\View;

/**
 * Global variables
 * --------------------------------------------------------------
 * @var    $app       AppContext      Application context.
 * @var    $vm        MenuListView  The view model object.
 * @var    $uri       SystemUri       System Uri information.
 * @var    $chronos   ChronosService  The chronos datetime service.
 * @var    $nav       Navigator       Navigator object to build route.
 * @var    $asset     AssetService    The Asset manage service.
 * @var    $lang      LangService     The language translation service.
 */

use Lyrasoft\Luna\Module\Admin\Menu\MenuListView;
use Windwalker\Core\Application\AppContext;
use Windwalker\Core\Asset\AssetService;
use Windwalker\Core\DateTime\ChronosService;
use Windwalker\Core\Language\LangService;
use Windwalker\Core\Router\Navigator;
use Windwalker\Core\Router\SystemUri;

?>

<div x-title="toolbar" x-data="{ form: $store.grid.form, grid: $store.grid }">
    <a class="btn btn-primary btn-solid theme-primary btn-sm"
        href="{{ $nav->to('menu_edit')->var('new', 1) }}"
        style="min-width: 150px"
    >
        <i class="fa fa-plus"></i>
        @lang('unicorn.toolbar.new')
    </a>
    <button type="button" class="btn btn-info btn-solid theme-info btn-sm"
        @click="grid.form.post()"
    >
        <i class="fa fa-clone"></i>
        @lang('unicorn.toolbar.duplicate')
    </button>
    <x-state-dropdown color-on="text"
        button-style="width: 100%"
        use-states
        batch
        :workflow="[$workflow]"
    >
        @lang('unicorn.toolbar.state.change')
    </x-state-dropdown>
    <button type="button" class="btn btn-outline-primary btn-outline theme-primary btn-sm"
        @click="grid.batch('rebuild');"
        data-bs-toggle="tooltip"
        title="@lang('luna.toolbar.rebuild.desc')"
    >
        <span class="fa fa-sync fa-rotate"></span>
        @lang('luna.toolbar.rebuild')
    </button>
    <button type="button" class="btn btn-dark btn-solid theme-inverse btn-sm"
        @click="grid.validateChecked(null, () => u.$ui.modal.show('#batch-modal'))"
    >
        <i class="fa fa-sliders"></i>
        @lang('unicorn.toolbar.batch')
    </button>
    <button type="button" class="btn btn-outline-danger btn-outline theme-danger btn-sm"
        @click="grid.deleteList()"
    >
        <i class="fa fa-trash"></i>
        @lang('unicorn.toolbar.delete')
    </button>
</div>
