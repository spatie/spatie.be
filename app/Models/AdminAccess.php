<?php

namespace App\Models;

use App\Enums\AdminRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAccess extends Model
{
    protected $guarded = [];

    protected $casts = [
        'role' => AdminRole::class,
    ];

    public function changeRole(AdminRole $role): bool
    {
        return DB::transaction(function () use ($role): bool {
            $addresses = static::query()->orderBy('id')->lockForUpdate()->get();

            if ($role !== AdminRole::FullAccess && $addresses->where('role', AdminRole::FullAccess)->where('id', '!=', $this->id)->isEmpty()) {
                throw ValidationException::withMessages([
                    'role' => 'Keep at least one full-access administrator.',
                ]);
            }

            return $this->update(['role' => $role]);
        });
    }

    public function revoke(): bool
    {
        return DB::transaction(function (): bool {
            $addresses = static::query()->orderBy('id')->lockForUpdate()->get();

            if ($addresses->firstWhere('id', $this->id)?->role === AdminRole::FullAccess && $addresses->where('role', AdminRole::FullAccess)->count() <= 1) {
                throw ValidationException::withMessages([
                    'email' => 'Add another full-access address before removing the last full-access administrator.',
                ]);
            }

            return (bool) $this->delete();
        });
    }
}
