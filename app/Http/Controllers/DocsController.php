<?php

namespace App\Http\Controllers;

use App\Docs\Alias;
use App\Docs\Docs;
use App\Docs\DocsStorage;
use App\Docs\DocumentationPage;
use App\Docs\Highlighting\DiffLanguage;
use App\Docs\Highlighting\GoLanguage;
use App\Docs\Highlighting\JsxLanguage;
use App\Docs\Highlighting\RustLanguage;
use App\Models\Repository;
use App\Support\CommonMark\DocsAlertExtension;
use App\Support\CommonMark\DocsLinkPrefixExtension;
use App\Support\CommonMark\ImageRenderer;
use App\Support\CommonMark\InlineCodeRenderer;
use App\Support\CommonMark\LinkRenderer;
use App\Support\CommonMark\RustCodeBlockRenderer;
use App\Support\RepositoryAccess;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use RuntimeException;
use Spatie\CommonMarkWireNavigate\WireNavigateExtension;
use Spatie\LaravelMarkdown\MarkdownRenderer;
use Tempest\Highlight\CommonMark\CodeBlockRenderer;
use Tempest\Highlight\Highlighter;
use Tempest\Highlight\Languages\Text\TextLanguage;

class DocsController
{
    public function index(Docs $docs): View
    {
        $repositories = $docs->getRepositories();

        $stars = Repository::query()
            ->whereIn('name', $repositories->pluck('slug'))
            ->pluck('stars', 'name');

        $repositories->each(fn (\App\Docs\Repository $repository) => $repository->stars = $stars[$repository->slug] ?? null);

        $repositories = $repositories->sortBy('slug')->values();

        $haystacks = $repositories
            ->map(fn (\App\Docs\Repository $repository) => \Illuminate\Support\Str::lower(implode(' ', array_filter([
                $repository->slug,
                $repository->aliases->last()?->slogan,
                $repository->category,
            ]))))
            ->values();

        $groupedRepositories = $repositories
            ->groupBy(fn (\App\Docs\Repository $repository) => match ($repository->category) {
                'PHP', 'General PHP' => 'PHP',
                null => 'Other',
                default => $repository->category,
            }, preserveKeys: true)
            ->sortBy(fn (Collection $repositories, string $category) => match ($category) {
                'Laravel' => 0,
                'PHP' => 1,
                'Rust' => 2,
                default => 3,
            });

        $totalPackageCount = Repository::visible()->count();

        return view('front.pages.docs.index', compact('repositories', 'groupedRepositories', 'haystacks', 'totalPackageCount'));
    }

    public function repository(Docs $docs, string $repository, ?string $alias = null)
    {
        try {
            $repository = $docs->getRepository($repository);
        } catch (RuntimeException $e) {
            abort(404, 'Repository not found');
        }

        abort_if(is_null($repository) || $repository->aliases->isEmpty(), 404, 'Repository not found');

        if ($alias) {
            preg_match('/v\d+/', $alias, $matches);

            if (! count($matches)) {
                $latest = $repository->aliases->keys()->first();
                $slug = $alias;
                $alias = $latest;

                return redirect()->action([DocsController::class, 'show'], [$repository->slug, $alias, $slug]);
            }

            $alias = $repository->getAlias($alias);

            abort_if(is_null($alias), 404, 'Alias not found');
        } else {
            $alias = $repository->aliases->first(function (Alias $alias) {
                return $alias->branch !== 'v9';
            });
        }

        return redirect()->action([DocsController::class, 'show'], [
            $repository->slug,
            $alias->slug,
            $alias->pages->where('section', '_root')->first()->slug,
        ]);
    }

    public function show(string $repository, string $alias, string $slug, Docs $docs, DocsStorage $docsStorage)
    {
        try {
            $repository = $docs->getRepository($repository);
        } catch (RuntimeException $e) {
            abort(404, 'Repository not found');
        }

        abort_if(is_null($repository) || $repository->aliases->isEmpty(), 404, 'Repository not found');

        preg_match('/v\d+/', $alias, $matches);

        if (! count($matches)) {
            $latest = $repository->aliases->keys()->first();
            $slug = "{$alias}/{$slug}";
            $alias = $latest;

            return redirect()->action([DocsController::class, 'show'], [$repository->slug, $alias, $slug]);
        }

        $alias = $repository->getAlias($alias);

        if (! $alias) {
            $fallbackAlias = $repository->aliases->keys()->first();

            abort_if(is_null($fallbackAlias), 404, 'Alias not found');

            return redirect()->action([DocsController::class, 'show'], [$repository->slug, $fallbackAlias, $slug]);
        }

        /** @var Collection $pages */
        $pages = $alias->pages;

        $page = $pages->firstWhere('slug', $slug);

        if (! $page) {
            return redirect()->action([DocsController::class, 'repository'], [$repository->slug, $alias->slug]);
        }

        $page->contents = $this->renderMarkdown($docs->pageContents($page));
        $page->contents = str_replace('<pre ', '<pre translate="no" tabindex="0" ', $page->contents);
        $page->contents = $this->linkImagesToAssetsBucket($page->contents, $repository->slug, $docsStorage);

        $navigation = $this->getNavigation($pages);

        $prevPage = $this->getPrevPage($page, $navigation);
        $nextPage = $this->getNextPage($page, $navigation);

        $showBigTitle = $page->slug === $navigation['_root']['pages'][0]->slug;

        $repositoryModel = Repository::query()->where('name', $repository->slug)->first();

        $showBrandedHeader = $repositoryModel && isset($repositoryModel->logo_svg) && isset($repositoryModel->accent_color);

        $tableOfContents = $this->extractTableOfContents($page->contents);

        return view('front.pages.docs.show', compact(
            'page',
            'prevPage',
            'nextPage',
            'repository',
            'repositoryModel',
            'pages',
            'navigation',
            'alias',
            'showBigTitle',
            'showBrandedHeader',
            'tableOfContents',
        ));
    }

    private function getNavigation(Collection $pages): Collection
    {
        $navigation = $pages
            ->reduce(function (array $navigation, DocumentationPage $page) {
                if ($page->isIndex()) {
                    $navigation[$page->section]['_index'] = $page;
                } else {
                    $navigation[$page->section]['pages'][] = $page;
                }

                return $navigation;
            }, []);

        return collect($navigation)->sortBy(fn (array $pages) => $pages['_index']->weight ?? -1);
    }

    private function extractTableOfContents(string $contents)
    {
        $matches = [];

        preg_match_all('/<h2.*><a.*id="([^"]+)".*>#<\/a>([^<]+)/', $contents, $matches);

        $allMatches = array_combine($matches[1], $matches[2]);

        return collect($allMatches)
            ->reject(fn (string $result) => str_contains($result, 'Beatles'))
            ->toArray();
    }

    private function renderMarkdown(string $contents): string
    {
        $highlighter = new Highlighter();
        $highlighter->addLanguage(new DiffLanguage());
        $highlighter->addLanguage(new GoLanguage());
        $highlighter->addLanguage(new JsxLanguage());
        $highlighter->addLanguage(new RustLanguage());
        $highlighter->addLanguage(new TextLanguage());

        return app(MarkdownRenderer::class)
            ->highlightCode(false)
            ->addExtension(new TableExtension())
            ->addExtension(new HeadingPermalinkExtension())
            ->addExtension(new DocsAlertExtension())
            ->addExtension(new DocsLinkPrefixExtension())
            ->addExtension(new WireNavigateExtension())
            ->addInlineRenderer(Image::class, new ImageRenderer())
            ->addInlineRenderer(Link::class, new LinkRenderer())
            ->addInlineRenderer(FencedCode::class, new RustCodeBlockRenderer(new CodeBlockRenderer($highlighter)), 10)
            ->addInlineRenderer(Code::class, new InlineCodeRenderer($highlighter), 10)
            ->commonmarkOptions([
                'heading_permalink' => [
                    'html_class' => 'anchor-link',
                    'symbol' => '#',
                ],
                'wire_navigate' => [
                    'paths' => ['docs'],
                ],
                // Extensions are not included in the Markdown renderer's cache key.
                'docs_alerts' => true,
            ])->toHtml($contents);
    }

    /**
     * Images of the docs are linked to the bucket directly, so browsers don't
     * need to be redirected by DocsAssetController first.
     */
    private function linkImagesToAssetsBucket(string $contents, string $repositoryName, DocsStorage $docsStorage): string
    {
        if (RepositoryAccess::isRestricted($repositoryName) || ! $docsStorage->assetsAreInBucket()) {
            return $contents;
        }

        $quotedRepositoryName = preg_quote($repositoryName, '~');

        return preg_replace_callback(
            '~(<img\b[^>]*?\bsrc=)(["\'])/docs/(' . $quotedRepositoryName . '/[^/"\']+/[^"\'?#]+\.(?:png|jpe?g|gif|svg|webp|avif|ico))\2~i',
            function (array $matches) use ($docsStorage): string {
                $assetPath = rawurldecode(html_entity_decode($matches[3]));

                if (in_array('..', explode('/', $assetPath), true)) {
                    return $matches[0];
                }

                return $matches[1] . $matches[2] . e($docsStorage->assetUrl($assetPath)) . $matches[2];
            },
            $contents,
        );
    }

    private function getPrevPage(DocumentationPage $currentPage, Collection $navigation): ?DocumentationPage
    {
        $prevPage = null;
        $currentFound = false;

        $previousSection = null;

        foreach ($navigation as $key => $section) {
            foreach ($section['pages'] as $index => $page) {
                if ($currentPage->slug === $page->slug) {
                    $prevPage = $section['pages'][$index - 1] ?? null;
                    $currentFound = true;
                }
            }

            if (! $prevPage && $currentFound && $previousSection) {
                return Arr::last($previousSection['pages']);
            }

            $previousSection = $section;
        }

        return $prevPage;
    }

    private function getNextPage(DocumentationPage $currentPage, Collection $navigation): ?DocumentationPage
    {
        $nextPage = null;
        $currentFound = false;

        foreach ($navigation as $key => $section) {
            if (! $nextPage && $currentFound) {
                return $section['pages'][0];
            }

            foreach ($section['pages'] as $index => $page) {
                if ($currentPage->slug === $page->slug) {
                    $nextPage = $section['pages'][$index + 1] ?? null;
                    $currentFound = true;
                }
            }
        }

        return $nextPage;
    }
}
