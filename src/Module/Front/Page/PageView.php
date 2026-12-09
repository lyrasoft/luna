<?php

declare(strict_types=1);

namespace Lyrasoft\Luna\Module\Front\Page;

use Lyrasoft\Luna\Entity\Page;
use Lyrasoft\Luna\Locale\LocaleAwareTrait;
use Lyrasoft\Luna\PageBuilder\PageService;
use ReflectionClass;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Exception\SassException;
use Unicorn\Enum\BasicState;
use Webmozart\Glob\Glob;
use Windwalker\Core\Application\AppContext;
use Windwalker\Core\Asset\AssetService;
use Windwalker\Core\Attributes\ViewModel;
use Windwalker\Core\Html\HtmlFrame;
use Windwalker\Core\Router\Exception\RouteNotFoundException;
use Windwalker\Core\View\View;
use Windwalker\Core\View\ViewModelInterface;
use Windwalker\Filesystem\Path;
use Windwalker\ORM\ORM;
use Windwalker\Utilities\Attributes\Prop;
use Windwalker\Utilities\Str;

/**
 * The PageView class.
 */
#[ViewModel(
    layout: 'page',
)]
class PageView implements ViewModelInterface
{
    use LocaleAwareTrait;

    #[Prop]
    protected mixed $id = null;

    /**
     * Constructor.
     */
    public function __construct(
        protected ORM $orm,
        protected HtmlFrame $htmlFrame,
        protected PageService $pageService,
        protected AssetService $asset,
    ) {
        //
    }

    /**
     * Prepare View.
     *
     * @param  AppContext  $app   The web app context.
     * @param  View        $view  The view object.
     *
     * @return  mixed
     * @throws  \ReflectionException
     * @throws  SassException
     */
    public function prepare(AppContext $app, View $view): array
    {
        $routePath = $app->input('path');
        $path = $routePath ?: $app->getMatchedRoute()?->getExtraValue('path');

        if ($path) {
            // Load root layout
            $file = $app->path('@views/front/page/' . Path::normalize($path) . '.blade.php');

            if (!is_file($file)) {
                // Load front module layout
                $file = WINDWALKER_SOURCE . '/Module/Front/Page/views/' . Path::normalize($path) . '.blade.php';
            }

            if (!is_file($file)) {
                // Load self layout
                $ref = new ReflectionClass($this);
                $file = dirname($ref->getFileName()) . '/views/' . Path::normalize($path) . '.blade.php';
            }

            if (is_file($file)) {
                // Files prefixed with `__` are partials, can only be included.
                foreach (explode('/', Path::normalize($path)) as $segment) {
                    if (str_starts_with($segment, '__')) {
                        throw new RouteNotFoundException();
                    }
                }

                if (str_starts_with(static::class, 'Lyrasoft\\')) {
                    $view->addPath(WINDWALKER_SOURCE . '/Module/Front/Page/views/');
                }

                // Render layout file
                $layout = Path::normalize($path, '.');
                $view->setLayout($layout);

                if (!$app->isDebug()) {
                    $protects = $app->config('pages.protects');
                    $systemUri = $app->getSystemUri();
                    $route = rtrim(Str::ensureStart($systemUri->route(), '/'), '/');

                    foreach ($protects as $protect) {
                        if (str_starts_with($protect, '/')) {
                            if ($protect === $route) {
                                throw new RouteNotFoundException();
                            }

                            if (str_contains($protect, '*') && Glob::match($route, $protect)) {
                                throw new RouteNotFoundException();
                            }
                        } else {
                            if (str_starts_with($layout, $protect)) {
                                throw new RouteNotFoundException();
                            }
                        }
                    }
                }

                return compact('layout');
            }
        }

        /** @var Page|null $page */
        $page = null;

        if ($this->id) {
            $page = $this->orm->mapper(Page::class)->findOne($this->id);
        }

        if (!$page) {
            $conditions = ['alias' => $path];

            if ($this->isLocaleEnabled()) {
                $conditions['language'] = [$this->getLocale(), '*'];
            }

            $page = $this->orm->mapper(Page::class)->mustFindOne($conditions);
        }

        $previewSecret = $app->input('preview');

        if (
            $page->state === BasicState::UNPUBLISHED
            && (!$previewSecret || !$this->pageService->secretVerify($page->id, (string) $previewSecret))
        ) {
            throw new RouteNotFoundException();
        }

        $rows = $page->content;

        // $css = $this->renderCSS($page);
        $css = '';

        $this->prepareMeta($page);

        return compact(
            'rows',
            'css',
            'page'
        );
    }

    public function prepareMeta(Page $page): void
    {
        $meta = $page->meta;

        $this->htmlFrame->setDescriptionIfNotEmpty($meta->getDescription());

        if (trim($meta->getOgDescription()) !== '') {
            $this->htmlFrame->addOpenGraph('og:description', $meta->getOgDescription(), true);
        }

        if (trim($meta->getKeywords()) !== '') {
            $this->htmlFrame->addMetadata('keywords', $meta->getKeywords(), true);
        }

        if ($page->image) {
            $this->htmlFrame->setCoverImages($page->image);
        }

        if (trim($meta->getTitle()) !== '') {
            $this->htmlFrame->setTitle($meta->getTitle());
        } else {
            $this->htmlFrame->setTitle($page->title);
        }

        if ($meta->getOgTitle()) {
            $this->htmlFrame->addOpenGraph('og:title', $meta->getOgTitle(), true);
        }
    }

    /**
     * getCss
     *
     * @param  Page  $page
     *
     * @return  string
     *
     * @throws  SassException
     */
    protected function renderCSS(Page $page): string
    {
        $css = $page->css;

        $scss = new Compiler();

        try {
            $css = $scss->compileString($css)->getCss();

            $this->asset->internalCSS($css);
        } catch (\Throwable) {
            //
        }

        return $css;
    }
}
