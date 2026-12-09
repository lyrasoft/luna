<?php

declare(strict_types=1);

namespace App\View;

/**
 * Global variables
 * --------------------------------------------------------------
 * @var    $app       AppContext      Application context.
 * @var    $vm        ArticleListView The view model object.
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
use Windwalker\Core\Pagination\Pagination;
use Windwalker\Core\Router\Navigator;
use Windwalker\Core\Router\SystemUri;
use Lyrasoft\Luna\Module\Admin\Article\ArticleListView;

/**
 * @var  \Lyrasoft\Luna\Entity\Article  $entity
 * @var  Pagination                     $pagination
 */

$workflow = $app->service(\Unicorn\Workflow\BasicStateWorkflow::class);

$localeService = $app->service(\Lyrasoft\Luna\Services\LocaleService::class);
?>

@extends($app->config('luna.view_extends.admin.list') ?? 'admin.global.body-list')

@section('toolbar-buttons')
    @include('list-toolbar')
@stop

@section('content')
    <form id="admin-form" action="" x-data="{ grid: $store.grid }"
        x-ref="gridForm"
        data-ordering="{{ $ordering }}"
        method="post"
    >

        <x-filter-bar :form="$form" :open="$showFilters">
            <x-slot name="end">
            </x-slot>
        </x-filter-bar>

            {{-- RESPONSIVE TABLE DESC --}}
            <p class="d-sm-block sm:d-block d-md-none md:d-none">
                @lang('unicorn.grid.responsive.table.desc')
            </p>

            <div class="grid-table table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                    <tr>
                        <th style="width: 1%">
                            <x-toggle-all></x-toggle-all>
                        </th>
                        <th style="width: 5%" class="text-nowrap">
                            <x-sort field="article.state">
                                @lang('unicorn.field.state')
                            </x-sort>
                        </th>
                        <th class="text-nowrap">
                            <x-sort field="article.title">
                                @lang('unicorn.field.title')
                            </x-sort>
                        </th>
                        <th class="text-nowrap">
                            <x-sort field="article.category_id">
                                @lang('luna.article.field.category')
                            </x-sort>
                        </th>
                        {{--                    <th style="width: 10%" class="text-nowrap">--}}
                        {{--                        <div class="d-flex w-100 justify-content-end">--}}
                        {{--                            <x-sort--}}
                        {{--                                asc="article.category_id, article.ordering ASC"--}}
                        {{--                                desc="article.category_id, article.ordering DESC"--}}
                        {{--                            >--}}
                        {{--                                @lang('unicorn.field.ordering')--}}
                        {{--                            </x-sort>--}}
                        {{--                            @if($vm->reorderEnabled($ordering))--}}
                        {{--                                <x-save-order class="ms-2"></x-save-order>--}}
                        {{--                            @endif--}}
                        {{--                        </div>--}}
                        {{--                    </th>--}}
                        @if ($localeService->isEnabled())
                            <th>
                                <x-sort field="article.language">
                                    @lang('luna.field.language')
                                </x-sort>
                            </th>
                        @endif
                        <th style="" class="text-nowrap">
                            <x-sort field="article.created">
                                @lang('unicorn.field.created')
                            </x-sort>
                        </th>
                        <th style="width: 1%" class="text-nowrap">
                            @lang('unicorn.toolbar.delete')
                        </th>
                        <th style="width: 1%" class="text-nowrap text-end">
                            <x-sort field="article.id">
                                @lang('unicorn.field.id')
                            </x-sort>
                        </th>
                    </tr>
                    </thead>

                    <tbody>
                    @forelse($items as $i => $item)
                            <?php
                            $entity = $vm->prepareItem($item);
?>
                        <tr>
                            <td>
                                <x-row-checkbox :row="$i" :id="$entity->id"></x-row-checkbox>
                            </td>
                            <td>
                                <x-state-dropdown color-on="text"
                                    style="width: 100%"
                                    use-states
                                    :workflow="$workflow"
                                    :id="$entity->id"
                                    :value="$item->state"
                                ></x-state-dropdown>
                            </td>
                            <td>
                                <div class="mb-1">
                                    <a href="{{ $nav->to('article_edit')->id($entity->id) }}">
                                        {{ $item->title }}
                                    </a>
                                </div>
                                <div class="small text-muted fg-secondary">
                                    <i class="fa fa-earth-asia"></i>
                                    {{ $item->alias }}
                                </div>
                            </td>
                            <td class="">
                                {{ $item->category?->title }}
                            </td>
                            {{--                        <td class="text-end">--}}
                            {{--                            <x-order-control--}}
                            {{--                                :enabled="$vm->reorderEnabled($ordering)"--}}
                            {{--                                :row="$i"--}}
                            {{--                                :id="$entity->getId()"--}}
                            {{--                                :value="$item->ordering"--}}
                            {{--                            ></x-order-control>--}}
                            {{--                        </td>--}}
                            @if ($localeService->isEnabled())
                                <td>
                                    <x-lang-dropdown
                                        type="article"
                                        :table="$entity::class"
                                        :item="$item"
                                        :language="$item->lang"
                                        class="w-100"
                                    ></x-lang-dropdown>
                                </td>
                            @endif
                            <td>
                                <div data-bs-toggle="tooltip"
                                    title="{{ $chronos->toLocalFormat($entity->created) }}">
                                    {{ $chronos->toLocalFormat($entity->created, 'Y-m-d') }}
                                </div>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-outline theme-secondary"
                                    @click="grid.deleteItem('{{ $entity->id }}')"
                                    data-dos
                                >
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                            <td class="text-end">
                                {{ $entity->id }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="20">
                                <div class="c-grid-no-items text-center" style="padding: 125px 0;">
                                    <h3 class="text-secondary fg-secondary">@lang('unicorn.grid.no.items')</h3>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                <x-pagination :pagination="$pagination">
                    <x-slot name="end">
                        <x-pagination-jump :pagination="$pagination" />
                        <x-pagination-stats :pagination="$pagination" class="ms-0 ms-md-auto md:ms-auto" />
                    </x-slot>
                </x-pagination>
            </div>

        <div class="d-none">
            <input name="_method" type="hidden" value="PUT" />
            @csrf
        </div>

        <x-batch-modal :form="$form" namespace="batch"></x-batch-modal>
    </form>

@stop
