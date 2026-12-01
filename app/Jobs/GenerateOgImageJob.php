<?php

namespace App\Jobs;

use App\Jobs\Middleware\ThrottleScreenshots;
use App\Support\RepositoryAccess;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Uri;
use Spatie\OgImage\OgImage;
use Spatie\OgImage\OgImageGenerator;

class GenerateOgImageJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $maxExceptions = 3;

    public int $uniqueFor = 60 * 60 * 24;

    public function __construct(
        public string $hash,
        public string $format,
    ) {
    }

    public function uniqueId(): string
    {
        return "{$this->hash}.{$this->format}";
    }

    /** @return array<int, object> */
    public function middleware(): array
    {
        return [new ThrottleScreenshots()];
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addDay();
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [60, 60 * 10, 60 * 60];
    }

    public function handle(): void
    {
        $ogImage = app(OgImage::class);
        $page = $ogImage->getFromCache($this->hash);

        if ($page && RepositoryAccess::isRestrictedUrl($page['url'])) {
            return;
        }

        $path = $ogImage->imagePath($this->hash, $this->format);

        if (Storage::disk(config('og-image.disk', 'public'))->exists($path)) {
            return;
        }

        if (! $page) {
            return;
        }

        $previewUrl = Uri::of($page['url'])->withQuery([
            config('og-image.preview_parameter', 'ogimage') => '',
        ]);

        $previewResponse = Http::withoutRedirecting()->get((string) $previewUrl)->throw();

        if (! $previewResponse->successful()) {
            return;
        }

        if (str_contains($previewResponse->header('Cache-Control'), 'no-store')) {
            return;
        }

        app(OgImageGenerator::class)->generate(
            (string) $previewUrl,
            $path,
            $page['width'] ?? null,
            $page['height'] ?? null,
        );
    }
}
