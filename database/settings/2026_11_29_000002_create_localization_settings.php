<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('localization.default_locale', 'en');
        $this->migrator->add('localization.fallback_locale', 'en');
        $this->migrator->add('localization.supported_locales', ['en', 'id', 'fr']);
        $this->migrator->add('localization.ui_localization_enabled', true);
        $this->migrator->add('localization.content_localization_enabled', true);
        $this->migrator->add('localization.localized_routes_enabled', true);
        $this->migrator->add('localization.hide_default_locale_in_url', true);
        $this->migrator->add('localization.auto_detect_locale', true);
        $this->migrator->add('localization.auto_redirect_localized_route', false);
        $this->migrator->add('localization.country_locale_map', [
            'US' => 'en',
            'GB' => 'en',
            'AU' => 'en',
            'NZ' => 'en',
            'SG' => 'en',
            'ID' => 'id',
            'FR' => 'fr',
            'MC' => 'fr',
            'BE' => 'fr',
            'LU' => 'fr',
            'SN' => 'fr',
            'CI' => 'fr',
        ]);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('localization.default_locale');
        $this->migrator->deleteIfExists('localization.fallback_locale');
        $this->migrator->deleteIfExists('localization.supported_locales');
        $this->migrator->deleteIfExists('localization.ui_localization_enabled');
        $this->migrator->deleteIfExists('localization.content_localization_enabled');
        $this->migrator->deleteIfExists('localization.localized_routes_enabled');
        $this->migrator->deleteIfExists('localization.hide_default_locale_in_url');
        $this->migrator->deleteIfExists('localization.auto_detect_locale');
        $this->migrator->deleteIfExists('localization.auto_redirect_localized_route');
        $this->migrator->deleteIfExists('localization.country_locale_map');
    }
};
