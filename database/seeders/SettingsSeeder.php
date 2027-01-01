<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\System\SettingCategory;
use App\Models\System\SystemSetting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kategori Company Profile
        $companyCat = SettingCategory::updateOrCreate(
            ['machine_name' => 'company_profile'],
            [
                'title' => 'Company Profile',
                'icon' => 'Building2',
                'sort_order' => 10,
                'is_system' => true,
                'data' => [
                    'groups' => [
                        ['key' => 'identity', 'label' => 'Identitas Perusahaan'],
                        ['key' => 'legal', 'label' => 'Legalitas & Pajak'],
                        ['key' => 'contact', 'label' => 'Kontak & Lokasi'],
                        ['key' => 'branding', 'label' => 'Branding & Aset'],
                        ['key' => 'policy', 'label' => 'Kebijakan Hukum & Halaman'],
                        ['key' => 'domains', 'label' => 'Domain & HTTPS'],
                        ['key' => 'seo_schema', 'label' => 'SEO & Schema.org'],
                        ['key' => 'social', 'label' => 'Media Sosial'],
                    ],
                ],
            ]
        );

        $companySettings = [
            // Identitas
            ['key' => 'company_name', 'label' => 'Nama Perusahaan', 'type' => 'text', 'group' => 'identity', 'value' => 'Outo CMS Enterprise', 'sort_order' => 10],
            ['key' => 'short_display_name', 'label' => 'Nama Singkat Display', 'type' => 'text', 'group' => 'identity', 'value' => 'Outo', 'sort_order' => 20],
            ['key' => 'legal_name', 'label' => 'Nama Badan Hukum (PT/CV)', 'type' => 'text', 'group' => 'identity', 'value' => 'PT Outo Teknologi Indonesia', 'sort_order' => 30],
            ['key' => 'tagline', 'label' => 'Tagline Perusahaan', 'type' => 'text', 'group' => 'identity', 'value' => 'Enterprise Modern CMS & Application Framework', 'sort_order' => 40],
            ['key' => 'founded_year', 'label' => 'Tahun Berdiri', 'type' => 'number', 'group' => 'identity', 'value' => '2024', 'sort_order' => 50],
            ['key' => 'website', 'label' => 'Situs Web Utama', 'type' => 'url', 'group' => 'identity', 'value' => 'https://outo.test', 'sort_order' => 60],
            ['key' => 'industry', 'label' => 'Industri', 'type' => 'text', 'group' => 'identity', 'value' => 'Software & Technology', 'sort_order' => 70],
            ['key' => 'company_size', 'label' => 'Ukuran Perusahaan', 'type' => 'select', 'group' => 'identity', 'value' => '11-50', 'options' => ['1-10' => '1-10 Karyawan', '11-50' => '11-50 Karyawan', '51-200' => '51-200 Karyawan', '201+' => '201+ Karyawan'], 'sort_order' => 80],
            ['key' => 'registration_number', 'label' => 'Nomor NIB / Pendaftaran', 'type' => 'text', 'group' => 'identity', 'value' => '9120001234567', 'sort_order' => 90],
            ['key' => 'tax_id', 'label' => 'NPWP Perusahaan', 'type' => 'text', 'group' => 'identity', 'value' => '01.234.567.8-012.000', 'sort_order' => 100],

            // Legal
            ['key' => 'legal_entity_type', 'label' => 'Bentuk Badan Usaha', 'type' => 'select', 'group' => 'legal', 'value' => 'PT', 'options' => ['PT' => 'Perseroan Terbatas (PT)', 'CV' => 'CV', 'Firma' => 'Firma', 'Perorangan' => 'PT Perorangan'], 'sort_order' => 10],
            ['key' => 'deed_number', 'label' => 'Nomor Akta Pendirian', 'type' => 'text', 'group' => 'legal', 'value' => 'AHU-0012345.AH.01.01.2024', 'sort_order' => 20],
            ['key' => 'authorized_representative', 'label' => 'Penanggung Jawab / Direktur', 'type' => 'text', 'group' => 'legal', 'value' => 'Aminuddin Adl', 'sort_order' => 30],
            ['key' => 'representative_title', 'label' => 'Jabatan Penanggung Jawab', 'type' => 'text', 'group' => 'legal', 'value' => 'Direktur Utama', 'sort_order' => 40],

            // Kontak & Lokasi
            ['key' => 'company_email', 'label' => 'Email Resmi Perusahaan', 'type' => 'email', 'group' => 'contact', 'value' => 'info@outo.test', 'sort_order' => 10],
            ['key' => 'company_phone', 'label' => 'Nomor Telepon', 'type' => 'text', 'group' => 'contact', 'value' => '+62 21 555 0199', 'sort_order' => 20],
            ['key' => 'company_address', 'label' => 'Alamat Kantor Utama', 'type' => 'textarea', 'group' => 'contact', 'value' => 'Jl. Jendral Sudirman No. 88', 'sort_order' => 30],
            ['key' => 'company_city', 'label' => 'Kota', 'type' => 'text', 'group' => 'contact', 'value' => 'Jakarta Selatan', 'sort_order' => 40],
            ['key' => 'company_state', 'label' => 'Provinsi', 'type' => 'text', 'group' => 'contact', 'value' => 'DKI Jakarta', 'sort_order' => 50],
            ['key' => 'company_postal_code', 'label' => 'Kode Pos', 'type' => 'text', 'group' => 'contact', 'value' => '12190', 'sort_order' => 60],
            ['key' => 'company_country', 'label' => 'Negara', 'type' => 'text', 'group' => 'contact', 'value' => 'Indonesia', 'sort_order' => 70],
            ['key' => 'company_timezone', 'label' => 'Zona Waktu Utama', 'type' => 'select', 'group' => 'contact', 'value' => 'Asia/Jakarta', 'options' => ['Asia/Jakarta' => 'WIB (Asia/Jakarta)', 'Asia/Makassar' => 'WITA (Asia/Makassar)', 'Asia/Jayapura' => 'WIT (Asia/Jayapura)'], 'sort_order' => 80],
            ['key' => 'company_currency', 'label' => 'Mata Uang Utama', 'type' => 'select', 'group' => 'contact', 'value' => 'IDR', 'options' => ['IDR' => 'Rupiah (IDR)', 'USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)'], 'sort_order' => 90],

            // Domains & HTTPS
            ['key' => 'primary_subdomain', 'label' => 'Subdomain Utama', 'type' => 'text', 'group' => 'domains', 'value' => 'outo', 'sort_order' => 10],
            ['key' => 'custom_domain', 'label' => 'Custom Domain', 'type' => 'text', 'group' => 'domains', 'value' => 'outo.test', 'sort_order' => 20],
            ['key' => 'force_https', 'label' => 'Paksa Koneksi HTTPS', 'type' => 'checkbox', 'group' => 'domains', 'value' => '1', 'sort_order' => 30],
            ['key' => 'www_redirect', 'label' => 'Pengalihan WWW', 'type' => 'select', 'group' => 'domains', 'value' => 'redirect_to_non_www', 'options' => ['none' => 'Tanpa Pengalihan', 'redirect_to_non_www' => 'Alihkan www ke Non-www', 'redirect_to_www' => 'Alihkan Non-www ke www'], 'sort_order' => 40],

            // SEO & Schema.org
            ['key' => 'organization_type_schemaorg', 'label' => 'Tipe Organisasi Schema.org', 'type' => 'select', 'group' => 'seo_schema', 'value' => 'Corporation', 'options' => ['Organization' => 'Organization', 'Corporation' => 'Corporation', 'LocalBusiness' => 'LocalBusiness', 'NGO' => 'NGO'], 'sort_order' => 10],
        ];

        foreach ($companySettings as $s) {
            SystemSetting::updateOrCreate(
                ['key' => $s['key']],
                array_merge($s, ['category_id' => $companyCat->id])
            );
        }

        // 2. Kategori Appearance
        $appearanceCat = SettingCategory::updateOrCreate(
            ['machine_name' => 'appearance'],
            [
                'title' => 'Tampilan & Tema',
                'icon' => 'Palette',
                'sort_order' => 20,
                'is_system' => true,
                'data' => [
                    'groups' => [
                        ['key' => 'theme', 'label' => 'Tema & Mode Warna'],
                        ['key' => 'header', 'label' => 'Header & Navigasi'],
                        ['key' => 'footer', 'label' => 'Footer & Hak Cipta'],
                        ['key' => 'typography', 'label' => 'Tipografi & Font'],
                        ['key' => 'layout', 'label' => 'Tata Letak Kontainer'],
                        ['key' => 'custom_code', 'label' => 'Kustom Script & CSS'],
                        ['key' => 'animations', 'label' => 'Efek & Animasi'],
                    ],
                ],
            ]
        );

        $appearanceSettings = [
            // Tema
            ['key' => 'active_theme', 'label' => 'Tema Terpasang', 'type' => 'select', 'group' => 'theme', 'value' => 'default', 'options' => ['default' => 'Default Outo Clean', 'modern' => 'Modern Glassmorphism', 'compact' => 'Compact Enterprise'], 'sort_order' => 10],
            ['key' => 'color_scheme', 'label' => 'Mode Warna Default', 'type' => 'select', 'group' => 'theme', 'value' => 'system', 'options' => ['light' => 'Terang (Light)', 'dark' => 'Gelap (Dark)', 'system' => 'Ikuti Sistem'], 'sort_order' => 20],
            ['key' => 'brand_primary_color', 'label' => 'Warna Utama Brand (Hex)', 'type' => 'text', 'group' => 'theme', 'value' => '#4f46e5', 'sort_order' => 30],
            ['key' => 'border_radius_preset', 'label' => 'Lengkungan Komponen (Radius)', 'type' => 'select', 'group' => 'theme', 'value' => 'md', 'options' => ['none' => 'Tajam (0px)', 'sm' => 'Halus (4px)', 'md' => 'Sedang (8px)', 'lg' => 'Bulat (12px)', 'full' => 'Penuh Pill'], 'sort_order' => 40],

            // Header
            ['key' => 'header_layout', 'label' => 'Gaya Header', 'type' => 'select', 'group' => 'header', 'value' => 'standard', 'options' => ['standard' => 'Standar Full Width', 'centered' => 'Centered Logo', 'minimal' => 'Minimalist Compact'], 'sort_order' => 10],
            ['key' => 'sticky_header', 'label' => 'Header Melayang (Sticky)', 'type' => 'checkbox', 'group' => 'header', 'value' => '1', 'sort_order' => 20],
            ['key' => 'show_search_in_header', 'label' => 'Tampilkan Kotak Pencarian', 'type' => 'checkbox', 'group' => 'header', 'value' => '1', 'sort_order' => 30],

            // Footer
            ['key' => 'copyright_text', 'label' => 'Teks Hak Cipta Footer', 'type' => 'text', 'group' => 'footer', 'value' => '© 2027 PT Outo Teknologi Indonesia. All rights reserved.', 'sort_order' => 10],
            ['key' => 'show_social_in_footer', 'label' => 'Tampilkan Ikon Media Sosial di Footer', 'type' => 'checkbox', 'group' => 'footer', 'value' => '1', 'sort_order' => 20],

            // Tipografi
            ['key' => 'font_family_heading', 'label' => 'Font Judul (Heading)', 'type' => 'select', 'group' => 'typography', 'value' => 'Inter', 'options' => ['Inter' => 'Inter Sans', 'Plus Jakarta Sans' => 'Plus Jakarta Sans', 'Roboto' => 'Roboto', 'Merriweather' => 'Merriweather Serif'], 'sort_order' => 10],
            ['key' => 'font_family_body', 'label' => 'Font Teks (Body)', 'type' => 'select', 'group' => 'typography', 'value' => 'Inter', 'options' => ['Inter' => 'Inter Sans', 'Open Sans' => 'Open Sans', 'System' => 'System UI Default'], 'sort_order' => 20],

            // Kustom Kode
            ['key' => 'custom_css', 'label' => 'Kode CSS Kustom', 'type' => 'textarea', 'group' => 'custom_code', 'value' => '/* Custom CSS global */', 'sort_order' => 10],

            // Animasi
            ['key' => 'enable_animations', 'label' => 'Aktifkan Efek Transisi & Animasi', 'type' => 'checkbox', 'group' => 'animations', 'value' => '1', 'sort_order' => 10],
        ];

        foreach ($appearanceSettings as $s) {
            SystemSetting::updateOrCreate(
                ['key' => $s['key']],
                array_merge($s, ['category_id' => $appearanceCat->id])
            );
        }
    }
}
