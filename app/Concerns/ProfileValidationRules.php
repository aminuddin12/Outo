<?php

namespace App\Concerns;

use App\Models\User\User;
use App\Services\System\LocalizationService;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'locale' => $this->localeRules(),
        ];
    }

    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    protected function localeRules(): array
    {
        $supported = app(LocalizationService::class)->settings()->supported_locales;

        return [
            'sometimes',
            'nullable',
            'string',
            Rule::in($supported),
        ];
    }
}
