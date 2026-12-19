<?php

namespace App\Console\Commands\Cms;

use App\Models\Cms\CmsPresentationProfile;
use App\Services\Cms\PresentationLegacyAdapter;
use App\Services\Cms\PresentationSchemaRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('cms:backfill-presentation-legacy {--pretend : Report mapping without creating profiles} {--force : Skip confirmation when not pretending}')]
#[Description('Map legacy public_rhythm and style_variant to presentation profiles')]
class BackfillPresentationLegacy extends Command
{
    public function handle(PresentationLegacyAdapter $adapter, PresentationSchemaRegistry $schemaRegistry): int
    {
        $report = $adapter->buildLegacyMappingReport();

        $this->info('=== Legacy Presentation Backfill Report ===');
        $this->newLine();
        $this->info('Public Rhythm Mapping:');
        $this->table(
            ['Legacy Value', 'Mapped Density', 'Mapped Section Gap'],
            [[
                $report['public_rhythm']['legacy_value'],
                $report['public_rhythm']['mapped_density'],
                $report['public_rhythm']['mapped_section_gap'],
            ]],
        );
        $this->newLine();

        $this->info('Navigation Mappings:');
        if (! empty($report['navigations'])) {
            $this->table(
                ['Navigation Slug', 'Legacy Style Variant', 'Mapped Header', 'Mapped Mobile', 'Is Default'],
                array_map(fn (array $n) => [
                    $n['navigation_slug'],
                    $n['legacy_style_variant'],
                    $n['mapped_header_variant'],
                    $n['mapped_mobile_variant'],
                    $n['is_default'] ? 'Yes' : 'No',
                ], $report['navigations']),
            );
        } else {
            $this->warn('No active navigations found.');
        }
        $this->newLine();

        if ($report['unmapped_count'] > 0) {
            $this->warn("Unmapped navigation style variants found ({$report['unmapped_count']}):");
            foreach ($report['unmapped_items'] as $item) {
                $this->line("  - {$item['navigation_slug']}: {$item['legacy_style_variant']} (no mapping defined)");
            }
            $this->newLine();
        }

        if ($this->option('pretend')) {
            $this->info('DRY RUN: No profiles created. Use without --pretend to create profiles.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Create presentation profiles based on this mapping?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        return $this->createProfiles($schemaRegistry, $report);
    }

    private function createProfiles(PresentationSchemaRegistry $schemaRegistry, array $report): int
    {
        $created = 0;

        DB::transaction(function () use ($schemaRegistry, $report, &$created): void {
            $rhythm = $report['public_rhythm']['legacy_value'];
            $density = $report['public_rhythm']['mapped_density'];
            $sectionGap = $report['public_rhythm']['mapped_section_gap'];

            $siteProfile = CmsPresentationProfile::query()
                ->where('scope', CmsPresentationProfile::SCOPE_SITE)
                ->where('profile_key', 'default-site')
                ->first();

            if (! $siteProfile) {
                $siteDefaults = $schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_SITE);
                $siteProfile = CmsPresentationProfile::query()->create([
                    'profile_key' => 'default-site',
                    'name' => 'Default Site Profile',
                    'scope' => CmsPresentationProfile::SCOPE_SITE,
                    'default_values' => array_merge(
                        $siteDefaults,
                        [
                            'layout' => array_merge(
                                $siteDefaults['layout'] ?? [],
                                ['density' => $density, 'section_gap' => $sectionGap],
                            ),
                        ],
                    ),
                    'is_active' => true,
                ]);
                $created++;
                $this->info("Created site profile: {$siteProfile->profile_key}");
            }

            foreach ($report['navigations'] as $nav) {
                $profileKey = 'nav-'.$nav['navigation_slug'];

                $navProfile = CmsPresentationProfile::query()
                    ->where('scope', CmsPresentationProfile::SCOPE_NAVIGATION)
                    ->where('profile_key', $profileKey)
                    ->first();

                if (! $navProfile) {
                    $navDefaults = $schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_NAVIGATION);
                    $navProfile = CmsPresentationProfile::query()->create([
                        'profile_key' => $profileKey,
                        'name' => "Navigation: {$nav['navigation_slug']}",
                        'scope' => CmsPresentationProfile::SCOPE_NAVIGATION,
                        'default_values' => array_merge(
                            $navDefaults,
                            [
                                'navigation' => array_merge(
                                    $navDefaults['navigation'] ?? [],
                                    [
                                        'header_variant' => $nav['mapped_header_variant'],
                                        'mobile_variant' => $nav['mapped_mobile_variant'],
                                    ],
                                ),
                            ],
                        ),
                        'is_active' => true,
                    ]);
                    $created++;
                    $this->info("Created navigation profile: {$navProfile->profile_key}");
                }
            }

            $this->info("Created {$created} presentation profile(s).");
        });

        return self::SUCCESS;
    }
}
