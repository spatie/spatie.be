<?php

namespace App\Filament\Resources\Content\BlogPostResource\Pages;

use App\Domain\Blog\Actions\AddBlogMediaAction;
use App\Domain\Blog\Actions\SaveBlogPostAction;
use App\Domain\Blog\Models\BlogPost;
use App\Filament\Resources\Content\BlogPostResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CreateBlogPost extends CreateRecord
{
    protected static string $resource = BlogPostResource::class;

    /** @var array<string, TemporaryUploadedFile> */
    #[Locked]
    public array $pendingImages = [];

    protected function handleRecordCreation(array $data): Model
    {
        $post = DB::transaction(function () use ($data): BlogPost {
            $post = app(SaveBlogPostAction::class)->execute(new BlogPost(), $data);
            $markdown = $post->markdown;

            foreach ($this->pendingImages as $url => $file) {
                if (! str_contains($markdown, $url)) {
                    continue;
                }

                $media = app(AddBlogMediaAction::class)->execute($post, $file);
                $markdown = str_replace($url, $media->getUrl(), $markdown);
            }

            if ($markdown !== $post->markdown) {
                app(SaveBlogPostAction::class)->execute($post, ['markdown' => $markdown]);
            }

            return $post;
        });

        $this->pendingImages = [];

        return $post;
    }

    protected function getRedirectUrl(): string
    {
        return BlogPostResource::getUrl('edit', ['record' => $this->record]);
    }
}
