<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('locale', 16)->nullable()->after('email');
        });

        Schema::table('public_sections', function (Blueprint $table): void {
            $table->json('translations')->nullable()->after('payload');
        });

        $this->wrapExistingPageTranslations();
        $this->wrapExistingAdSlotTranslations();
    }

    public function down(): void
    {
        if (Schema::hasColumn('public_sections', 'translations')) {
            Schema::table('public_sections', function (Blueprint $table): void {
                $table->dropColumn('translations');
            });
        }

        if (Schema::hasColumn('users', 'locale')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('locale');
            });
        }
    }

    private function wrapExistingPageTranslations(): void
    {
        if (! Schema::hasTable('public_pages')) {
            return;
        }

        $localizedDefaults = [
            'home' => [
                'title' => [
                    'fr' => 'Outo — Plateforme Numérique Moderne',
                    'id' => 'Outo — Platform Digital Modern',
                ],
                'description' => [
                    'fr' => 'Construisez, organisez et publiez des pages publiques modulaires depuis un seul espace.',
                    'id' => 'Bangun, kelola, dan publikasikan halaman publik modular dari satu ruang kerja terpadu.',
                ],
                'meta_title' => [
                    'fr' => 'Outo — Plateforme Numérique Moderne',
                    'id' => 'Outo — Platform Digital Modern',
                ],
            ],
            'promo' => [
                'title' => [
                    'fr' => 'Promotions & Offres Saisonnières',
                    'id' => 'Promo & Penawaran Musiman',
                ],
                'description' => [
                    'fr' => 'Page de campagne avec offres exclusives et services groupés.',
                    'id' => 'Halaman kampanye unggulan dengan penawaran eksklusif dan paket layanan.',
                ],
                'meta_title' => [
                    'fr' => 'Offres Spéciales — Outo',
                    'id' => 'Penawaran Spesial — Outo',
                ],
            ],
        ];

        $columns = ['title', 'description', 'meta_title', 'meta_description', 'meta_keywords', 'og_title', 'og_description'];

        $pages = DB::table('public_pages')->get();

        foreach ($pages as $page) {
            $updates = [];

            foreach ($columns as $column) {
                $raw = $page->{$column};
                if ($raw === null || $raw === '') {
                    continue;
                }

                $decoded = json_decode((string) $raw, true);
                $map = is_array($decoded) ? $decoded : ['en' => (string) $raw];

                if (isset($localizedDefaults[$page->slug][$column])) {
                    $map = array_merge($map, $localizedDefaults[$page->slug][$column]);
                }

                $updates[$column] = json_encode($map, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            }

            if ($updates !== []) {
                DB::table('public_pages')->where('id', $page->id)->update($updates);
            }
        }
    }

    private function wrapExistingAdSlotTranslations(): void
    {
        if (! Schema::hasTable('public_ad_slots')) {
            return;
        }

        $columns = ['badge', 'title', 'description', 'cta_label'];
        $slots = DB::table('public_ad_slots')->get();

        foreach ($slots as $slot) {
            $updates = [];

            foreach ($columns as $column) {
                $raw = $slot->{$column};
                if ($raw === null || $raw === '') {
                    continue;
                }

                $decoded = json_decode((string) $raw, true);
                if (! is_array($decoded)) {
                    $updates[$column] = json_encode(['en' => (string) $raw], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                }
            }

            if ($updates !== []) {
                DB::table('public_ad_slots')->where('id', $slot->id)->update($updates);
            }
        }
    }
};
