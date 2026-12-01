<?php

namespace App\Actions;

use App\Jobs\PurgeGitHubAdImageCacheJob;
use App\Models\Repository;
use App\Support\RepositoryAccess;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SyncRepositoryAdImageToGitHubAdsDiskAction
{
    public FilesystemAdapter $disk;

    public function __construct()
    {
        $this->disk = Storage::disk('github_ads');
    }

    public function execute(Repository $repository): void
    {
        if (RepositoryAccess::isRestricted($repository->name)) {
            return;
        }

        $repository->hasAdWithImage()
            ? $this->updateAdForRepository($repository)
            : $this->removeAdForRepository($repository);

        if (config('services.laravel_cloud.cache_purge_token')) {
            PurgeGitHubAdImageCacheJob::dispatch($repository->name)->afterCommit();
        }
    }

    protected function updateAdForRepository(Repository $repository): void
    {
        $copied = $this->disk->copy(
            $repository->ad->image,
            $repository->gitHubAdImagePath(),
        );

        if (! $copied) {
            throw new RuntimeException("Could not update the ad for {$repository->name}.");
        }
    }

    protected function removeAdForRepository(Repository $repository): void
    {
        if (! $this->disk->delete($repository->gitHubAdImagePath())) {
            throw new RuntimeException("Could not remove the ad for {$repository->name}.");
        }
    }
}
