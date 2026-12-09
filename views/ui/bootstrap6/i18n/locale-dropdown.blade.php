<?php

declare(strict_types=1);

namespace App\View;

/**
 * Global variables
 * --------------------------------------------------------------
 * @var $app       AppContext      Application context.
 * @var $vm        object          The view model object.
 * @var $uri       SystemUri       System Uri information.
 * @var $chronos   ChronosService  The chronos datetime service.
 * @var $nav       Navigator       Navigator object to build route.
 * @var $asset     AssetService    The Asset manage service.
 * @var $lang      LangService     The language translation service.
 */

use Lyrasoft\Luna\Services\LocaleService;
use Windwalker\Core\Application\AppContext;
use Windwalker\Core\Asset\AssetService;
use Windwalker\Core\DateTime\ChronosService;
use Windwalker\Core\Language\LangService;
use Windwalker\Core\Router\Navigator;
use Windwalker\Core\Router\SystemUri;
use Windwalker\Edge\Component\ComponentAttributes;

$localeService = $app->service(LocaleService::class);

/** @var ComponentAttributes $attributes */
$attributes = $attributes->exceptProps(
    [
        'buttonClass',
        'itemClass',
    ]
);

$buttonClass ??= 'nav-link';
$itemClass ??= '';
?>

@if ($localeService->isStageEnabled())
    <div {!! $attributes !!}>
        <a href="#" class="{{ $buttonClass }}"
            data-bs-toggle="menu"
        >
            <span class="fa fa-earth-asia"></span>
            {{ $localeService->getCurrentLanguage()->titleNative }}
        </a>

        <div class="menu">
            @foreach ($localeService->getAvailableLanguages() as $lang)
                <a class="menu-item {{ $itemClass }}"
                    href="{{ $nav->to('locale_switch')->var('alias', $lang->alias)->withReturn() }}">
                    {{ $lang->titleNative }}
                </a>
            @endforeach
        </div>
    </div>
@endif
