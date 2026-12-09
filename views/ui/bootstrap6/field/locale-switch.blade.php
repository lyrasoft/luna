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

use Lyrasoft\Luna\Field\LanguageListField;
use Lyrasoft\Luna\Field\LocaleSwitchField;
use Lyrasoft\Luna\Script\LunaScript;
use Lyrasoft\Luna\Services\LocaleService;
use Unicorn\Script\UnicornScript;
use Windwalker\Core\Application\AppContext;
use Windwalker\Core\Asset\AssetService;
use Windwalker\Core\DateTime\ChronosService;
use Windwalker\Core\Language\LangService;
use Windwalker\Core\Router\Navigator;
use Windwalker\Core\Router\SystemUri;

/**
 * @var  LocaleSwitchField  $field
 */

$app->service(UnicornScript::class)
    ->addRoute('@language_ajax');

$lunaScript = $app->service(LunaScript::class);
$lunaScript->localeSwitch();

$localeService = $app->service(LocaleService::class);

$value = $field->getValue();

$languages = $localeService->getAvailableLanguages();
$currentId = $field->getCurrentId();
$modalId = $field->getId('-modal');
$idName = $field->getIdName();
$defaultLang = $lang->getFallback();

$currentLang = $localeService->getLanguageByCode((string) $value);

$languageField = $app->make(LanguageListField::class);
$languageField->setNamespace($field->getNamespace());
$languageField->setName($field->getName());
$languageField->setForm($field->getForm());
$languageField->required($field->isRequired());
$languageField->disabled($field->isDisabled());
$languageField->isReadonly($field->isReadonly());
// $languageField->setWrapperClass($field->getWrapperClass());
// $languageField->setClass($field->getClass());
$languageField->option(
    $lang('luna.field.locale.select.placeholder'),
    ''
);

if ($field->isShowAllOption()) {
    $languageField->option($lang('luna.language.all'), '*');
}

$languageField->setValue($value, '*');
?>

@if ($value && $currentLang)
    <div class="card">
        <div class="card-body p-2 d-flex gap-3">
            <div class="flex-grow-1">
                <h4>
                    {{ $currentLang?->title }}
                    <span class="badge theme-secondary">
                    {{ $currentLang?->code }}
                    </span>
                </h4>
                <div class="small fg-secondary">
                    <span class="{{ $localeService->getFlagIconClass($currentLang?->image ?? '') }}"></span>
                    {{ $currentLang?->titleNative }}
                </div>
            </div>
            <div>
                @if ($currentId)
                    <button type="button" class="btn-solid theme-primary"
                        data-bs-toggle="dialog"
                        data-bs-target="#{{ $modalId }}"
                    >
                        @lang('luna.field.locale.switch.button.select')
                    </button>
                @endif
            </div>
        </div>
        @if ($field->isCanChangeSelfLang())
            <div class="card-footer">
                <x-input :field="$languageField"></x-input>

                <input name="lang_assoc[currentId]" type="hidden" value="{{ $field->getCurrentId() }}" />
                <input name="lang_assoc[code]" type="hidden" value="{{ $value }}" />
                <input name="lang_assoc[type]" type="hidden" value="{{ $field->getAssocType() }}" />
            </div>
        @else
            {!! $input !!}
        @endif
    </div>
@else
    <x-input :field="$languageField"></x-input>
@endif

@teleport('locale-swich__' . $field->getId())
<?php
$defaultItem = $field->getItemByLandCode($defaultLang);

$jsOptions = [
    'type' => $field->getAssocType(),
    'routeName' => $field->getRouteName(),
    'table' => $field->getTable(),
    'currentId' => $currentId,
    'defaultId' => $defaultItem?->$idName,
    'inputId' => $field->getId(),
    'langField' => $field->getLanguageField(),
    'titleField' => $field->getTitleField(),
    'triggerInputName' => $field->get('trigger_input_name') ?? 'lang_assoc'
];
?>
<dialog class="dialog dialog-lg" id="{{ $modalId }}" aria-labelledby="locale-switch-modal-label"
    uni-locale-switch-modal='@json($jsOptions)'
>
    <div class="dialog-header">
        <h4 class="dialog-title" id="locale-switch-modal-label">

        </h4>
        <button type="button" class="btn-close" data-bs-dismiss="dialog" aria-label="Close"></button>
    </div>
    <div class="dialog-body list-group list-group-flush p-0">
                @foreach ($languages as $language)
                    <?php
                    $item = $field->getItemByLandCode($language->code);
$titleField = $field->getTitleField();

$active = (string) $item?->$idName === (string) $currentId;
?>
                    <div
                        class="list-group-item d-flex align-items-center gap-2 {{ $active ? 'active' : '' }} {{ $item ? '' : 'bg-subtle' }}">
                        <div class="flex-grow-1">
                            <div class="small {{ $active ? '' : 'fg-secondary' }} mb-2">
                                <span class="{{ $localeService->getFlagIconClass($language->image) }}"></span>
                                <strong>{{ $language->title }}</strong>
                                - {{ $language->titleNative }}
                                <span
                                    class="badge {{ $active ? 'theme-contrast' : ($item ? 'theme-success' : 'theme-secondary') }}">
                                    {{ $language->code }}
                                </span>
                                @if ($defaultLang === $language->code)
                                    <span class="badge {{ $active ? 'theme-contrast' : 'theme-inverse' }}">
                                        @lang('luna.field.locale.switch.default')
                                    </span>
                                @endif
                            </div>
                            @if ($item)
                                <h6>
                                    {{ $item->$titleField }}
                                </h6>
                            @else
                                <div class="fg-secondary">
                                    @lang('luna.field.locale.switch.empty')
                                </div>
                            @endif
                        </div>
                        <div>
                            @if ($active)

                            @elseif ($item)
                                <button type="button"
                                    class="btn-outline theme-primary stretched-link"
                                    data-task="switch_lang"
                                    data-target-id="{{ $item->$idName }}"
                                >
                                    @lang('luna.field.locale.switch.button.switch')
                                </button>
                            @else
                                <div>
                                    <button type="button" class="btn-subtle theme-secondary"
                                        data-bs-toggle="menu" data-bs-placement="bottom-end">
                                        @lang('luna.field.locale.switch.button.create')
                                    </button>
                                    <div class="menu">
                                        <button class="menu-item"
                                            data-task="create_lang_version"
                                            data-lang="{{ $language->code }}"
                                            data-copy="current"
                                        >
                                            @lang('luna.field.locale.switch.button.copy.current')
                                        </button>
                                        @if ($defaultItem || $defaultItem?->$idName !== $item?->$idName)
                                            <button class="menu-item"
                                                data-task="create_lang_version"
                                                data-lang="{{ $language->code }}"
                                                data-copy="default">
                                                @lang('luna.field.locale.switch.button.copy.default')
                                            </button>
                                        @endif
                                        @if ($field->isAllowCreateEmpty())
                                            <button class="menu-item"
                                                data-task="create_lang_version"
                                                data-lang="{{ $language->code }}"
                                                data-copy="no">
                                                @lang('luna.field.locale.switch.button.create.empty')
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
    </div>
</dialog>
@endTeleport
