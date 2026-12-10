<?php

namespace App\Models;

use App\Domain\Experience\Models\Achievement;
use App\Domain\Experience\Projections\UserAchievementProjection;
use App\Domain\Experience\Projections\UserExperienceProjection;
use App\Domain\Shop\Enums\PurchasableType;
use App\Domain\Shop\Models\Bundle;
use App\Domain\Shop\Models\License;
use App\Domain\Shop\Models\Purchasable;
use App\Domain\Shop\Models\Purchase;
use App\Domain\Shop\Models\PurchaseAssignment;
use App\Domain\Shop\Models\Referrer;
use App\Enums\AdminRole;
use App\Observers\UserObserver;
use App\Services\Mailcoach\MailcoachApi;
use App\Support\Uuid\Uuid;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Paddle\Billable;
use Laravel\Sanctum\HasApiTokens;
use STS\FilamentImpersonate\Facades\Impersonation;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory;
    use HasApiTokens;
    use Billable;
    use Notifiable;

    protected $hidden = [
        'password', 'remember_token',
    ];

    public $casts = [
        'next_purchase_discount_period_ends_at' => 'datetime',
        'sponsor_gift_given_at' => 'datetime',
        'has_access_to_unreleased_products' => 'boolean',
        'uuid' => Uuid::class,
    ];

    protected static function booted()
    {
        self::observe(UserObserver::class);

        self::saving(function (User $user) {
            if ($user->uuid === null) {
                $user->uuid = (string) Uuid::new();
            }
        });
    }

    public function resolveUuid(): string
    {
        if (! $this->uuid) {
            $this->uuid = (string) Uuid::new();
            $this->save();
        }

        return $this->uuid;
    }

    public function getPassthrough(?License $license = null)
    {
        $passthrough = [
            'emails' => [$this->email],
            'billable_id' => $this->id,
            'billable_type' => $this::class,
        ];

        if ($referrer = Referrer::findActive()) {
            $passthrough['referrer_uuid'] = $referrer->uuid;
        }

        if ($license) {
            $passthrough['license_id'] = $license->id;
        }

        return $passthrough;
    }

    public function getPayLinkForProductId(string $paddleProductId, ?License $license = null)
    {
        $purchasable = Purchasable::findForPaddleProductId($paddleProductId);

        $displayablePrice = $purchasable->getPriceForIp(request()->ip());
        $prices[] = $displayablePrice->toPaddleFormat();
        if ($displayablePrice->currencyCode !== 'USD') {
            $dollarDisplayablePrice = $purchasable->getPriceForCountryCode('US');
            $prices[] = $dollarDisplayablePrice->toPaddleFormat();
        }

        $passthrough = $this->getPassthrough($license);

        return $this->chargeProduct($paddleProductId, [
            'quantity_variable' => ! $purchasable->isRenewal(),
            'customer_email' => auth()->user()->email,
            'marketing_consent' => true,
            'prices' => $prices,
            'passthrough' => $passthrough,
        ]);
    }

    public function getPayLinkForBundle(Bundle $bundle)
    {
        $displayablePrice = $bundle->getPriceForIp(request()->ip());
        $prices[] = $displayablePrice->toPaddleFormat();
        if ($displayablePrice->currencyCode !== 'USD') {
            $dollarDisplayablePrice = $bundle->getPriceForCountryCode('US');
            $prices[] = $dollarDisplayablePrice->toPaddleFormat();
        }

        $passthrough = $this->getPassthrough();

        $passthrough['bundle_id'] = $bundle->id;

        return $this->chargeProduct($bundle->paddle_product_id, [
            'quantity_variable' => false,
            'customer_email' => auth()->user()->email,
            'marketing_consent' => true,
            'prices' => $prices,
            'passthrough' => $passthrough,
        ]);
    }

    public function isSponsoring(): bool
    {
        if ($this->isSpatieMember()) {
            return true;
        }

        return (bool) $this->is_sponsor;
    }

    public function isSubscribedToNewsletter(): bool
    {
        if (! $this->email) {
            return false;
        }

        $subscriber = app(MailcoachApi::class)->getSubscriber($this->email);

        if (! $subscriber) {
            return false;
        }

        return ! is_null($subscriber->subscribedAt)
            && is_null($subscriber->unSubscribedAt)
            && in_array('newsletter', $subscriber->tags);
    }

    public function hasAccessToUnReleasedProducts(): bool
    {
        if ($this->has_access_to_unreleased_products) {
            return true;
        }

        if ($this->isSpatieMember()) {
            return true;
        }

        return false;
    }

    public function isAdmin(): bool
    {
        $email = strtolower($this->email ?? '');

        if ($this->getKey() === null || ! str_ends_with($email, '@spatie.be')) {
            return false;
        }

        return $this->adminAccess()->where('email', $email)->where('role', AdminRole::FullAccess)->exists();
    }

    /** @return HasOne<AdminAccess, $this> */
    public function adminAccess(): HasOne
    {
        return $this->hasOne(AdminAccess::class);
    }

    public function isSpatieMember(): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        return Member::where('github', $this->github_username)->exists() || Member::where('email', $this->email)->exists();
    }

    public function owns(Purchasable $purchasable): bool
    {
        return $this->assignments()->where('purchasable_id', $purchasable->id)->exists();
    }

    public function ownsAny(Collection $purchasables): bool
    {
        return $this->assignments()->whereIn('purchasable_id', $purchasables->pluck('id'))->exists();
    }

    /** @return HasManyThrough<License, PurchaseAssignment, $this> */
    public function licenses(): HasManyThrough
    {
        return $this->hasManyThrough(License::class, PurchaseAssignment::class);
    }

    /** @return HasMany<Purchase, $this> */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class)->with(['purchasable.product', 'bundle']);
    }

    /** @return HasMany<PurchaseAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(PurchaseAssignment::class);
    }

    /** @return HasMany<Purchase, $this> */
    public function purchasesWithoutRenewals(): HasMany
    {
        return $this->hasMany(Purchase::class)->where(function (Builder $query) {
            $query->whereHas('purchasable', function (Builder $query): void {
                $query->whereNotIn('type', [
                    PurchasableType::TYPE_STANDARD_RENEWAL,
                    PurchasableType::TYPE_UNLIMITED_DOMAINS_RENEWAL,
                ]);
            })->orWhereHas('bundle');
        });
    }

    /** @return HasMany<PurchaseAssignment, $this> */
    public function assignmentsWithoutRenewals(): HasMany
    {
        return $this->assignments()->whereHas('purchasable', function (Builder $query): void {
            $query->whereNotIn('type', [
                PurchasableType::TYPE_STANDARD_RENEWAL,
                PurchasableType::TYPE_UNLIMITED_DOMAINS_RENEWAL,
            ]);
        });
    }

    /** @return BelongsToMany<Lesson, $this> */
    public function completedLessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_completions')->withTimestamps();
    }

    public function enjoysExtraDiscountOnNextPurchase(): bool
    {
        if (! $this->next_purchase_discount_period_ends_at) {
            return false;
        }

        return $this->next_purchase_discount_period_ends_at->isFuture();
    }

    public function nextPurchaseDiscountPercentage(): int
    {
        return 10;
    }

    public function canImpersonate(): bool
    {
        return $this->isSpatieMember();
    }

    public function hasCompleted(Series $series): bool
    {
        return Video::query()
            //->where('series_id', $series->id)
            ->whereDoesntHave('completions', function (Builder|LessonCompletion $builder) {
                return $builder->where('user_id', $this->id);
            })
            ->doesntExist();
    }

    public function completeLesson(Lesson $lesson): self
    {
        LessonCompletion::create([
            'user_id' => $this->id,
            'lesson_id' => $lesson->id,
        ]);

        return $this;
    }

    public function hasAchievement(Achievement $achievement): bool
    {
        return UserAchievementProjection::forUser($this->id)
            ->andSlug($achievement->slug)
            ->exists();
    }

    /** @return HasOne<UserExperienceProjection, $this> */
    public function experience(): HasOne
    {
        return $this->hasOne(UserExperienceProjection::class);
    }

    /** @return HasMany<UserAchievementProjection, $this> */
    public function achievements(): HasMany
    {
        return $this->hasMany(UserAchievementProjection::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->adminPanelRole() !== null;
    }

    public function adminPanelRole(): ?AdminRole
    {
        $email = strtolower($this->email);
        $proof = session('admin_google_login');

        if (Impersonation::isImpersonating() || $this->getKey() === null || ! str_ends_with($email, '@spatie.be') || ! is_array($proof) || blank($proof['google_id'] ?? null)) {
            return null;
        }

        if ($proof !== ['user_id' => $this->id, 'email' => $email, 'google_id' => $proof['google_id']]) {
            return null;
        }

        return AdminAccess::query()->where('email', $email)->where('google_id', $proof['google_id'])->first()?->role;
    }
}
