<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\SocialAccount;
use App\Services\MediaCacheService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Cache;

trait HasProfilePhoto
{
    use HasCachedMedia;

    public function getMediaCollections(): array
    {
        return ['avatar'];
    }

    public function flushAvatarCache(): void
    {
        $this->flushMediaCache('avatar');
    }

    public function flushMediaCache(?string $collection = null): void
    {
        Cache::memo()->forget(sprintf('user.%s.profile_photo_url', $this->id));

        resolve(MediaCacheService::class)->flushCache($this, $collection);
    }

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(fn (): string => Cache::memo()->remember(
            sprintf('user.%s.profile_photo_url', $this->id),
            now()->addYear(),
            fn (): string => $this->resolveProfilePhotoUrl()
        ));
    }

    protected function defaultProfilePhotoUrl(): string
    {
        return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&color=065F46&background=D1FAE5';
    }

    private function resolveProfilePhotoUrl(): string
    {
        if ($this->avatar_type === 'storage') {
            return $this->getCachedMediaUrl('avatar') ?? $this->defaultProfilePhotoUrl();
        }

        if (! in_array($this->avatar_type, ['avatar', 'storage'])) {
            $this->loadMissing('providers');

            /** @var SocialAccount $social_avatar */
            $social_avatar = $this->providers->firstWhere('provider', $this->avatar_type);

            return $social_avatar->avatar ?? $this->defaultProfilePhotoUrl();
        }

        return $this->defaultProfilePhotoUrl();
    }
}
