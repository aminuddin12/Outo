<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\System\SettingCategory;
use App\Models\System\SystemSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class DynamicSettingsService
{
    /**
     * Ambil data modul beserta kategori, kelompok (groups), dan daftar field settings.
     */
    public function getModuleData(string $machineName): array
    {
        $category = SettingCategory::with(['settings' => function ($query) {
            $query->orderBy('sort_order');
        }])->where('machine_name', $machineName)->first();

        if (! $category) {
            return [
                'category' => null,
                'groups' => [],
                'settings' => [],
            ];
        }

        $groups = $category->data['groups'] ?? [];
        $settingsList = $category->settings->map(function (SystemSetting $setting) {
            return [
                'id' => $setting->id,
                'key' => $setting->key,
                'label' => $setting->label,
                'type' => $setting->type,
                'group' => $setting->group,
                'value' => $setting->effective_value,
                'options' => $setting->options,
                'sort_order' => $setting->sort_order,
                'is_system' => $setting->is_system,
                'is_encrypted' => $setting->is_encrypted,
                'env_key' => $setting->env_key,
                'has_env_override' => $setting->env_key && env($setting->env_key) !== null,
            ];
        })->values()->all();

        return [
            'category' => [
                'id' => $category->id,
                'title' => $category->title,
                'machine_name' => $category->machine_name,
                'icon' => $category->icon,
            ],
            'groups' => $groups,
            'settings' => $settingsList,
        ];
    }

    /**
     * Update sekelompok nilai settings dari payload kualitatif [key => value].
     */
    public function updateSettings(string $machineName, array $values, int $userId): void
    {
        $category = SettingCategory::where('machine_name', $machineName)->first();
        if (! $category) {
            return;
        }

        $changes = [];

        foreach ($values as $key => $val) {
            $setting = SystemSetting::where('category_id', $category->id)
                ->where('key', $key)
                ->first();

            if (! $setting) {
                continue;
            }

            // Jika nilai di-override dari env, jangan ubah DB jika tidak perlu
            if ($setting->env_key && env($setting->env_key) !== null) {
                continue;
            }

            $formattedValue = is_bool($val) ? ($val ? '1' : '0') : (string) ($val ?? '');
            $oldValue = $setting->value;

            if ($setting->is_encrypted && ! empty($formattedValue)) {
                $formattedValue = Crypt::encryptString($formattedValue);
            }

            if ($oldValue !== $formattedValue) {
                $setting->value = $formattedValue;
                $setting->save();

                $changes[] = [
                    'key' => $key,
                    'old' => $setting->is_encrypted ? '[REDACTED]' : $oldValue,
                    'new' => $setting->is_encrypted ? '[REDACTED]' : $formattedValue,
                ];
            }
        }

        if (! empty($changes)) {
            Log::info("Settings updated for {$machineName}", [
                'user_id' => $userId,
                'changes' => $changes,
            ]);
        }
    }
}
