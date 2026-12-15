<?php

namespace App\Services\Cms;

use App\Settings\CmsDataRetentionSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class CmsDataRetentionService
{
    private const PERIODS = [
        '30_days' => '30_days',
        '2_months' => '2_months',
        '6_months' => '6_months',
        '1_year' => '1_year',
        '2_years' => '2_years',
        '3_years' => '3_years',
    ];

    public function __construct(
        private readonly CmsDataRetentionSettings $settings,
    ) {}

    public function effectiveTrashPeriod(): array
    {
        $override = $this->settings->trash_retention_period;

        if ($this->isAllowedPeriod($override)) {
            return ['value' => $override, 'source' => 'site_config'];
        }

        $configured = config('cms.trash_retention_period');

        if ($this->isAllowedPeriod($configured)) {
            return [
                'value' => $configured,
                'source' => (string) config('cms.trash_retention_period_source', 'default'),
            ];
        }

        return ['value' => '30_days', 'source' => 'default'];
    }

    public function allowedPeriods(): array
    {
        $periods = [];

        foreach (array_keys(self::PERIODS) as $value) {
            $periods[] = ['value' => $value, 'label' => __('cms.retention_periods.'.$value)];
        }

        return $periods;
    }

    public function isAllowedPeriod(mixed $period): bool
    {
        return is_string($period) && array_key_exists($period, self::PERIODS);
    }

    public function purgeAt(CarbonInterface $deletedAt): CarbonImmutable
    {
        $date = CarbonImmutable::instance($deletedAt)->utc();

        return match ($this->effectiveTrashPeriod()['value']) {
            '30_days' => $date->addDays(30),
            '2_months' => $date->addMonthsNoOverflow(2),
            '6_months' => $date->addMonthsNoOverflow(6),
            '1_year' => $date->addYearsNoOverflow(1),
            '2_years' => $date->addYearsNoOverflow(2),
            '3_years' => $date->addYearsNoOverflow(3),
            default => $date->addDays(30),
        };
    }

    public function archiveExpiresAt(CarbonInterface $deletedAt): CarbonImmutable
    {
        $deleteDeadline = $this->purgeAt($deletedAt);
        $configuredDays = max(365, (int) config('cms.trash_archive_retention_days', 1460));
        $configuredExpiry = CarbonImmutable::instance($deletedAt)->utc()->addDays($configuredDays);
        $minimumExpiry = $deleteDeadline->addDays(365);

        return $configuredExpiry->greaterThan($minimumExpiry) ? $configuredExpiry : $minimumExpiry;
    }

    public function settingsPayload(): array
    {
        $effective = $this->effectiveTrashPeriod();

        return [
            'trash_retention_period' => $effective['value'],
            'retention_source' => $effective['source'],
            'site_config_override' => $this->settings->trash_retention_period,
            'archive_retention_days' => (int) config('cms.trash_archive_retention_days', 1460),
            'allowed_periods' => $this->allowedPeriods(),
        ];
    }
}
