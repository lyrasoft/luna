<?php

declare(strict_types=1);

namespace App\View;

/**
 * Global variables
 * --------------------------------------------------------------
 * @var    $app       AppContext      Application context.
 * @var    $vm        MenuListView The view model object.
 * @var    $uri       SystemUri       System Uri information.
 * @var    $chronos   ChronosService  The chronos datetime service.
 * @var    $nav       Navigator       Navigator object to build route.
 * @var    $asset     AssetService    The Asset manage service.
 * @var    $lang      LangService     The language translation service.
 */

use Lyrasoft\Luna\Menu\Tree\MenuNodeInterface;
use Lyrasoft\Luna\Menu\View\LinkMenuView;
use Windwalker\Core\Application\AppContext;
use Windwalker\Core\Asset\AssetService;
use Windwalker\Core\DateTime\ChronosService;
use Windwalker\Core\Language\LangService;
use Windwalker\Core\Router\Navigator;
use Windwalker\Core\Router\SystemUri;
use Windwalker\Utilities\TypeCast;
use Windwalker\DOM\HTMLElement;
use Lyrasoft\Luna\Module\Admin\Menu\MenuListView;

/**
 * @var $item MenuNodeInterface
 */

$link = ($link === LinkMenuView::NO_LINK || (string) $link === '') ? false : $link;

$attrs = $item->getHTMLAttributes();
$attrs['class'] ??= '';
$attrs['class'] .= ' nav-item';
$attrs['data-level'] = $level;
?>

@if ($level === 1)
    <?php
    if ($hasChildren) {
        $attrs['class'] .= ' dropdown';
    }
?>
    <li {!! HTMLElement::buildAttributes($attrs) !!}>
        @if ($hasChildren && ($click || !$link))
            <button type="button"
                class="nav-link dropdown-toggle {{ $item->isActive(true) ? 'active' : '' }}"
                data-bs-toggle="dropdown"
                aria-expanded="false">
                {{ $item->getTitle() }}
            </button>
        @else
            <a @attr('href', $link)
            class="nav-link {{ $hasChildren ? 'dropdown-toggle' : '' }} {{ $item->isActive(true) ? 'active' : '' }}"
                @attr('target', $link ? TypeCast::toString($item->getTarget()) : false)
                @attr('aria-haspopup', $hasChildren ? 'true' : false)>
                {{ $item->getTitle() }}
            </a>
        @endif

        @if ($hasChildren)
            <ul class="dropdown-menu"
                data-menu-id="{{ $item->getValue()?->getId() }}"
                data-level="{{ $level }}"
            >
                @include('@menu::submenu-items', ['parent' => $item, 'level' => $level + 1])
            </ul>
        @endif
    </li>
@else
    <?php
if ($hasChildren) {
    $attrs['class'] .= ' dropdown-submenu';
}
?>
    <li {!! HTMLElement::buildAttributes($attrs) !!}>
        <a @attr('href', $link)
        class="dropdown-item {{ $item->isActive(true) ? 'active' : '' }}"
            @attr('target', $link ? TypeCast::toString($item->getTarget()) : false)
            @attr('aria-haspopup', $hasChildren ? 'true' : false)
        >
            @if ($item->getIcon())
                <span class="{{ $item->getIcon() }}"></span>
            @endif
            <span>{{ $item->getTitle() }}</span>
        </a>

        @if ($hasChildren)
            <ul class="dropdown-menu"
                data-menu-id="{{ $item->getValue()?->getId() }}" data-level="{{ $level }}">
                @include('@menu::submenu-items', ['parent' => $item, 'level' => $level + 1])
            </ul>
        @endif
    </li>
@endif
