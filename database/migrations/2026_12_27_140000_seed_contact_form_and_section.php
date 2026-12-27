<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $createdBy = DB::table('users')->min('id');

        if ($createdBy === null) {
            return;
        }

        $contactFormId = DB::table('cms_form_definitions')->insertGetId([
            'name' => 'Contact Form',
            'slug' => 'contact',
            'description' => 'Contact form for inquiries, partnerships, and platform onboarding.',
            'status' => 'published',
            'consent_wording' => 'With your consent, we will process your personal data to respond to your inquiry.',
            'consent_version' => '1.0',
            'spam_policy' => 'none',
            'retention_period' => '1_year',
            'pii_fields' => json_encode(['email', 'name']),
            'searchable_fields' => json_encode([]),
            'created_by' => $createdBy,
            'updated_by' => $createdBy,
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $revisionId = DB::table('cms_form_revisions')->insertGetId([
            'form_definition_id' => $contactFormId,
            'revision_number' => 1,
            'schema' => json_encode([]),
            'consent_wording' => 'With your consent, we will process your personal data to respond to your inquiry.',
            'consent_version' => '1.0',
            'is_published' => true,
            'published_at' => now(),
            'created_by' => $createdBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fields = [
            [
                'field_key' => 'name',
                'field_type' => 'text',
                'label' => json_encode(['en' => 'Nama Lengkap', 'id' => 'Nama Lengkap']),
                'validation_rules' => json_encode(['required', 'string', 'max:191']),
                'is_required' => true,
                'is_pii' => true,
                'is_searchable' => false,
                'sort_order' => 1,
                'options' => null,
            ],
            [
                'field_key' => 'email',
                'field_type' => 'email',
                'label' => json_encode(['en' => 'Email', 'id' => 'Email']),
                'validation_rules' => json_encode(['required', 'email', 'max:191']),
                'is_required' => true,
                'is_pii' => true,
                'is_searchable' => false,
                'sort_order' => 2,
                'options' => null,
            ],
            [
                'field_key' => 'message',
                'field_type' => 'textarea',
                'label' => json_encode(['en' => 'Pesan', 'id' => 'Pesan']),
                'validation_rules' => json_encode(['required', 'string', 'max:1000']),
                'is_required' => true,
                'is_pii' => false,
                'is_searchable' => false,
                'sort_order' => 3,
                'options' => null,
            ],
        ];

        foreach ($fields as $field) {
            $field['form_revision_id'] = $revisionId;
            $field['created_at'] = now();
            $field['updated_at'] = now();
            DB::table('cms_form_fields')->insert($field);
        }

        $contactPageId = DB::table('public_pages')->where('slug', 'contact')->value('id');

        if ($contactPageId !== null) {
            DB::table('public_sections')->insert([
                'public_page_id' => $contactPageId,
                'section_key' => 'contact-form',
                'type' => 'contact',
                'payload' => json_encode([
                    'badge' => 'Hubungi Kami',
                    'heading' => 'Kirim Pesan',
                    'subheading' => 'Kami siap membantu Anda dengan pertanyaan, kerjasama, dan onboarding platform.',
                    'fields' => [
                        ['key' => 'name', 'label' => 'Nama Lengkap', 'type' => 'text', 'placeholder' => 'Masukkan nama lengkap Anda', 'required' => true],
                        ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'placeholder' => 'Masukkan alamat email Anda', 'required' => true],
                        ['key' => 'message', 'label' => 'Pesan', 'type' => 'textarea', 'placeholder' => 'Tulis pesan Anda di sini', 'required' => true],
                    ],
                    'submitLabel' => 'Kirim Pesan',
                    'formSlug' => 'contact',
                ]),
                'translations' => json_encode([]),
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('public_sections')->where('section_key', 'contact-form')->delete();

        $contactFormId = DB::table('cms_form_definitions')->where('slug', 'contact')->value('id');

        if ($contactFormId !== null) {
            DB::table('cms_form_fields')
                ->whereIn('form_revision_id', function ($query) use ($contactFormId) {
                    $query->select('id')
                        ->from('cms_form_revisions')
                        ->where('form_definition_id', $contactFormId);
                })
                ->delete();

            DB::table('cms_form_revisions')->where('form_definition_id', $contactFormId)->delete();
            DB::table('cms_form_definitions')->where('slug', 'contact')->delete();
        }
    }
};
