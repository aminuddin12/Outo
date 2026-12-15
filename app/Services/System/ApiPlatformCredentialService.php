<?php

namespace App\Services\System;

use App\Models\System\ApiPlatform;
use App\Models\User\User;
use App\Support\IssuedApiPlatformCredential;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ApiPlatformCredentialService
{
    public function create(array $validated, User $actor): IssuedApiPlatformCredential
    {
        $publicKey = 'pk_live_'.Str::random(48);
        $secretKey = 'sk_live_'.Str::random(64);

        return DB::transaction(function () use ($actor, $publicKey, $secretKey, $validated): IssuedApiPlatformCredential {
            $platform = ApiPlatform::query()->create([
                'identifier' => $validated['identifier'],
                'name' => $validated['name'],
                'public_key' => $publicKey,
                'secret_hash' => Hash::make($secretKey),
                'scopes' => $validated['scopes'],
                'rate_limit_per_minute' => $validated['rate_limit_per_minute'] ?? 60,
                'created_by' => (int) $actor->getKey(),
                'expires_at' => $validated['expires_at'] ?? null,
            ]);

            activity('api')
                ->causedBy($actor)
                ->performedOn($platform)
                ->withProperties([
                    'identifier' => $platform->identifier,
                    'public_key' => $platform->public_key,
                    'scopes' => $platform->scopes,
                    'rate_limit_per_minute' => $platform->rate_limit_per_minute,
                ])
                ->log('API platform created');

            return new IssuedApiPlatformCredential($platform, $secretKey);
        });
    }

    public function rotateSecret(ApiPlatform $platform, User $actor): IssuedApiPlatformCredential
    {
        $secretKey = 'sk_live_'.Str::random(64);

        return DB::transaction(function () use ($actor, $platform, $secretKey): IssuedApiPlatformCredential {
            $lockedPlatform = ApiPlatform::query()
                ->lockForUpdate()
                ->whereKey($platform->getKey())
                ->firstOrFail();

            if ($lockedPlatform->revoked_at !== null) {
                throw new ConflictHttpException(__('api_platform.errors.revoked_cannot_rotate'));
            }

            if ($this->isExpired($lockedPlatform->getAttribute('expires_at'))) {
                throw new ConflictHttpException(__('api_platform.errors.expired_cannot_rotate'));
            }

            $lockedPlatform->secret_hash = Hash::make($secretKey);
            $lockedPlatform->secret_version++;
            $lockedPlatform->rotated_at = now()->utc();
            $lockedPlatform->setAttribute('rotated_by', (int) $actor->getKey());
            $lockedPlatform->save();

            activity('api')
                ->causedBy($actor)
                ->performedOn($lockedPlatform)
                ->withProperties([
                    'identifier' => $lockedPlatform->identifier,
                    'public_key' => $lockedPlatform->public_key,
                    'secret_version' => $lockedPlatform->secret_version,
                ])
                ->log('API platform secret rotated');

            return new IssuedApiPlatformCredential($lockedPlatform, $secretKey);
        });
    }

    public function revoke(ApiPlatform $platform, User $actor): ApiPlatform
    {
        return DB::transaction(function () use ($actor, $platform): ApiPlatform {
            $lockedPlatform = ApiPlatform::query()
                ->lockForUpdate()
                ->whereKey($platform->getKey())
                ->firstOrFail();

            if ($lockedPlatform->revoked_at !== null) {
                return $lockedPlatform;
            }

            $lockedPlatform->revoked_at = now()->utc();
            $lockedPlatform->setAttribute('revoked_by', (int) $actor->getKey());
            $lockedPlatform->save();

            activity('api')
                ->causedBy($actor)
                ->performedOn($lockedPlatform)
                ->withProperties([
                    'identifier' => $lockedPlatform->identifier,
                    'public_key' => $lockedPlatform->public_key,
                ])
                ->log('API platform revoked');

            return $lockedPlatform;
        });
    }

    private function isExpired(mixed $value): bool
    {
        if ($value instanceof CarbonInterface) {
            return $value->isPast();
        }

        return is_string($value) && CarbonImmutable::parse($value)->isPast();
    }
}
