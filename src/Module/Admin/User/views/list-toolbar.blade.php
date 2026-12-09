<?php

declare(strict_types=1);

namespace App\View;

/**
 * Global variables
 * --------------------------------------------------------------
 * @var    $app       AppContext      Application context.
 * @var    $vm        object          The view model object.
 * @var    $uri       SystemUri       System Uri information.
 * @var    $chronos   ChronosService  The chronos datetime service.
 * @var    $nav       Navigator       Navigator object to build route.
 * @var    $asset     AssetService    The Asset manage service.
 * @var    $lang      LangService     The language translation service.
 */

use Windwalker\Core\Application\AppContext;
use Windwalker\Core\Asset\AssetService;
use Windwalker\Core\DateTime\ChronosService;
use Windwalker\Core\Language\LangService;
use Windwalker\Core\Router\Navigator;
use Windwalker\Core\Router\SystemUri;

?>

<div x-title="toolbar" x-data="{ form: $store.grid.form, grid: $store.grid }">
    <a class="btn btn-success btn-solid theme-success btn-sm"
        href="{{ $nav->to('user_edit')->var('new', 1) }}"
        style="min-width: 150px"
    >
        <i class="fa fa-plus"></i>
        @lang('unicorn.toolbar.new')
    </a>

    <button type="button" class="btn btn-info btn-solid theme-info btn-sm"
        @click="grid.validateChecked(null, function () {
            grid.batch('resend');
        });">
        <span class="fa fa-envelope"></span>
        @lang('luna.button.resend.activate.mail')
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
