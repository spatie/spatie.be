<?php

namespace App\Http\Controllers;

use App\Actions\CreateArticleMarkdownResponseAction;
use App\Domain\Blog\Actions\PrepareBlogImagesAction;
use App\Domain\Blog\Data\Author;
use App\Domain\Blog\Models\BlogPost;
use App\Models\ExternalFeedItem;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Spatie\Feed\FeedItem;

class BlogController
{
    public function index(): View
    {
        $posts = self::getPosts(20, page: 1);
        $highlight = $posts->first();
        unset($posts[0]);

        $externalFeedItems = ExternalFeedItem::query()
            ->orderBy('created_at', 'desc')
            ->paginate(perPage: 7, page: 1);

        return view('front.pages.blog.index', [
            'posts' => $posts,
            'highlight' => $highlight ?? null,
            'externalFeedItems' => $externalFeedItems,
        ]);
    }

    public function all(): View
    {
        $posts = self::getPosts();

        $highlight = null;

        if ($posts->currentPage() === 1) {
            $highlight = $posts->first();

            unset($posts[0]);
        }

        return view('front.pages.blog.index', [
            'posts' => $posts,
            'highlight' => $highlight,
        ]);
    }

    public function detail(string $slug, Request $request, CreateArticleMarkdownResponseAction $markdown): Response|RedirectResponse
    {
        $post = self::getPost($slug);

        $parts = explode('-', $slug);
        $unprefixedSlug = implode('-', array_slice($parts, 1));

        if (! $post && is_numeric($parts[0]) && $unprefixedSlug !== '') {
            return redirect(action([self::class, 'detail'], $unprefixedSlug), 301);
        }

        abort_if(is_null($post), 404);

        if ($markdown->isRequested($request)) {
            return $markdown->execute(
                $post->title,
                $this->postContent($post),
                route('blog.show', $post->slug),
                [
                    'Authors' => $post->authors->pluck('name')->implode(', '),
                    'Published' => $post->date?->toIso8601String(),
                    'Updated' => $post->updated_at?->toIso8601String(),
                ],
            );
        }

        return response($this->postView($post))->setVary('Accept');
    }

    public function preview(BlogPost $post): Response
    {
        return response($this->postView($post))
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    protected function postView(BlogPost $post): View
    {
        $content = $this->postContent($post);

        $otherPosts = self::getPosts()
            ->filter(function (BlogPost $otherPost) use ($post) {
                return $otherPost->slug !== $post->slug;
            })
            ->take(2);

        return view('front.pages.blog.show', [
            'post' => $post,
            'content' => $content,
            'otherPosts' => $otherPosts,
            'authorMembers' => Member::all()->keyBy(function (Member $member) {
                return $member->author_gravatar_url;
            }),
        ]);
    }

    private function postContent(BlogPost $post): string
    {
        return $this->replaceComponents(app(PrepareBlogImagesAction::class)->execute($post));
    }

    public function author(string $slug): View
    {
        $member = Member::all()->first(function (Member $member) use ($slug) {
            return $member->author_slug === $slug;
        });

        abort_if(is_null($member), 404);

        $posts = BlogPost::query()
            ->visible()
            ->with('media')
            ->orderByDesc('published_at')
            ->get()
            ->filter(function (BlogPost $post) use ($member) {
                return $post->authors->contains(function (Author $author) use ($member) {
                    return $member->isAuthor($author);
                });
            });

        abort_if($posts->isEmpty(), 404);

        return view('front.pages.blog.author', [
            'member' => $member,
            'highlight' => $posts->first(),
            'posts' => $posts->skip(1),
        ]);
    }

    public static function getFeedItems(): Collection
    {
        return self::getPosts()
            ->map(function (BlogPost $post) {
                return FeedItem::create()
                    ->id($post->slug)
                    ->title($post->title)
                    ->summary($post->summary ?? '')
                    ->updated($post->updated_at)
                    ->link(action([self::class, 'detail'], $post->slug))
                    ->authorName($post->authors->first()?->name);
            });
    }

    private static function getPost(string $slug): ?BlogPost
    {
        return BlogPost::query()
            ->visible()
            ->with('media')
            ->where('slug', $slug)
            ->first();
    }

    private static function getPosts(int $perPage = 20, ?int $page = null): Paginator
    {
        return BlogPost::query()
            ->visible()
            ->with('media')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->simplePaginate($perPage, page: $page ?? max(1, request()->integer('page', 1)));
    }

    private function replaceComponents(string $content): string
    {
        preg_match_all('/\[\[\[([^\n\[]*)]]]/', $content, $matches);

        foreach ($matches[1] as $index => $match) {
            $definition = explode(':', $match);

            $method = "render" . ucfirst($definition[0]);
            if (! method_exists($this, $method)) {
                continue;
            }

            $component = $this->$method($definition[1] ?? null);
            $content = str_replace($matches[0][$index], $component, $content);
        }

        return $content;
    }

    private function renderBanner(?string $type): string
    {
        $props = [
            'ref' => 'posts',
            'class' => 'my-6',
            'thin' => true,
        ];

        if (! $type || ! file_exists(base_path("resources/views/components/banners/{$type}.blade.php"))) {
            return Blade::render('components.banners.randomBanner', $props);
        }

        return Blade::render("components.banners.{$type}", $props);
    }

    private function renderLink(?string $slug): string
    {
        if (! $slug) {
            return '';
        }

        $post = self::getPost($slug);

        if (! $post) {
            return '';
        }

        return view('components.blog.list-item', [
            'insight' => $post,
            'border' => true,
        ])->render();
    }
}
