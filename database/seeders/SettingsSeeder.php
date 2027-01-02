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
        // 1. Kategori Company Profile (10 tab)
        $companyCat = SettingCategory::updateOrCreate(
            ['machine_name' => 'company_profile'],
            [
                'title' => 'Company Profile',
                'icon' => 'Building2',
                'sort_order' => 10,
                'is_system' => true,
                'data' => [
                    'groups' => [
                        ['key' => 'company_profile', 'label' => 'Company Profile'],
                        ['key' => 'company_legality', 'label' => 'Legality'],
                        ['key' => 'company_subdomain', 'label' => 'Subdomain & Domain'],
                        ['key' => 'company_regional', 'label' => 'Regional & Currency'],
                        ['key' => 'company_business', 'label' => 'Business'],
                        ['key' => 'company_contact', 'label' => 'Contact'],
                        ['key' => 'company_brand_assets', 'label' => 'Brand Assets'],
                        ['key' => 'company_social', 'label' => 'Social Media & Links'],
                        ['key' => 'company_locations', 'label' => 'Locations & Branches'],
                        ['key' => 'company_billing', 'label' => 'Banking & Billing'],
                    ],
                ],
            ]
        );

        $companySettings = [
            // Tab 1: Company Profile
            ['key' => 'company_name', 'label' => 'Company Name', 'type' => 'text', 'group' => 'company_profile', 'value' => 'Outo CMS Enterprise', 'sort_order' => 10],
            ['key' => 'short_display_name', 'label' => 'Short / Display Name', 'type' => 'text', 'group' => 'company_profile', 'value' => 'Outo', 'sort_order' => 20],
            ['key' => 'legal_name', 'label' => 'Legal Name', 'type' => 'text', 'group' => 'company_profile', 'value' => 'PT Outo Teknologi Indonesia', 'sort_order' => 30],
            ['key' => 'tagline', 'label' => 'Tagline / Slogan', 'type' => 'text', 'group' => 'company_profile', 'value' => 'Enterprise Modern CMS & Application Framework', 'sort_order' => 40],
            ['key' => 'founded_year', 'label' => 'Founded Year', 'type' => 'number', 'group' => 'company_profile', 'value' => '2024', 'sort_order' => 50],
            ['key' => 'website', 'label' => 'Official Website URL', 'type' => 'url', 'group' => 'company_profile', 'value' => 'https://outo.test', 'sort_order' => 60],
            ['key' => 'short_summary', 'label' => 'Short Summary', 'type' => 'textarea', 'group' => 'company_profile', 'value' => '', 'sort_order' => 70],
            ['key' => 'description', 'label' => 'Company Description', 'type' => 'textarea', 'group' => 'company_profile', 'value' => 'Enterprise Modern CMS & Application Framework', 'sort_order' => 80],
            ['key' => 'organization_type_schemaorg', 'label' => 'Organization Type (Schema.org)', 'type' => 'select', 'group' => 'company_profile', 'value' => 'Corporation', 'options' => ['Organization' => 'Organization', 'Corporation' => 'Corporation', 'LocalBusiness' => 'LocalBusiness', 'EducationalOrganization' => 'EducationalOrganization', 'NGO' => 'NGO', 'NewsMediaOrganization' => 'NewsMediaOrganization'], 'sort_order' => 90],
            ['key' => 'company_status', 'label' => 'Company / Profile Status', 'type' => 'select', 'group' => 'company_profile', 'value' => 'active', 'options' => ['active' => 'Active', 'pre_launch' => 'Pre-launch', 'rebranding' => 'Rebranding', 'archived' => 'Archived'], 'sort_order' => 100],

            // Tab 2: Legality
            ['key' => 'legal_entity_type', 'label' => 'Legal Entity Type', 'type' => 'select', 'group' => 'company_legality', 'value' => 'PT', 'options' => ['Perorangan' => 'Perorangan', 'CV' => 'CV', 'PT' => 'PT', 'PT Perorangan' => 'PT Perorangan', 'Firma' => 'Firma', 'Koperasi' => 'Koperasi', 'Yayasan' => 'Yayasan', 'LLC' => 'LLC', 'Corp' => 'Corp', 'Lainnya' => 'Lainnya'], 'sort_order' => 10],
            ['key' => 'registration_number', 'label' => 'Registration Number', 'type' => 'text', 'group' => 'company_legality', 'value' => '9120001234567', 'sort_order' => 20],
            ['key' => 'tax_id', 'label' => 'Tax ID / NPWP / VAT ID', 'type' => 'text', 'group' => 'company_legality', 'value' => '01.234.567.8-012.000', 'sort_order' => 30],
            ['key' => 'tax_status', 'label' => 'Tax Status', 'type' => 'select', 'group' => 'company_legality', 'value' => 'non_pkp', 'options' => ['non_pkp' => 'Non-PKP', 'pkp' => 'PKP', 'tax_exempt' => 'Tax-Exempt', 'international_vat' => 'International VAT'], 'sort_order' => 40],
            ['key' => 'tax_status_date', 'label' => 'Tax Status Date', 'type' => 'date', 'group' => 'company_legality', 'value' => '', 'sort_order' => 50],
            ['key' => 'deed_number', 'label' => 'Deed / Establishment Number', 'type' => 'text', 'group' => 'company_legality', 'value' => 'AHU-0012345.AH.01.01.2024', 'sort_order' => 60],
            ['key' => 'deed_date', 'label' => 'Deed / Establishment Date', 'type' => 'date', 'group' => 'company_legality', 'value' => '', 'sort_order' => 70],
            ['key' => 'authorized_representative', 'label' => 'Authorized Representative', 'type' => 'text', 'group' => 'company_legality', 'value' => 'Aminuddin Adl', 'sort_order' => 80],
            ['key' => 'representative_title', 'label' => 'Representative Title', 'type' => 'text', 'group' => 'company_legality', 'value' => 'Direktur Utama', 'sort_order' => 90],
            ['key' => 'registered_legal_address', 'label' => 'Registered Legal Address', 'type' => 'textarea', 'group' => 'company_legality', 'value' => '', 'sort_order' => 100],
            ['key' => 'license_compliance_code', 'label' => 'License / Compliance Code', 'type' => 'text', 'group' => 'company_legality', 'value' => '', 'sort_order' => 110],
            ['key' => 'license_expiry_date', 'label' => 'License Expiry Date', 'type' => 'date', 'group' => 'company_legality', 'value' => '', 'sort_order' => 120],
            ['key' => 'privacy_policy_page', 'label' => 'Privacy Policy Page', 'type' => 'select', 'group' => 'company_legality', 'value' => '', 'sort_order' => 130],
            ['key' => 'terms_page', 'label' => 'Terms of Service Page', 'type' => 'select', 'group' => 'company_legality', 'value' => '', 'sort_order' => 140],
            ['key' => 'cookie_policy_page', 'label' => 'Cookie Policy Page', 'type' => 'select', 'group' => 'company_legality', 'value' => '', 'sort_order' => 150],

            // Tab 3: Subdomain & Domain
            ['key' => 'primary_subdomain', 'label' => 'Primary Subdomain', 'type' => 'text', 'group' => 'company_subdomain', 'value' => 'outo', 'sort_order' => 10],
            ['key' => 'custom_domain', 'label' => 'Custom Domain', 'type' => 'text', 'group' => 'company_subdomain', 'value' => 'outo.test', 'sort_order' => 20],
            ['key' => 'force_https', 'label' => 'Force HTTPS', 'type' => 'checkbox', 'group' => 'company_subdomain', 'value' => '1', 'sort_order' => 30],
            ['key' => 'www_redirect', 'label' => 'WWW Redirect Mode', 'type' => 'select', 'group' => 'company_subdomain', 'value' => 'redirect_to_non_www', 'options' => ['none' => 'No Redirect', 'redirect_to_non_www' => 'Redirect www to Non-www', 'redirect_to_www' => 'Redirect Non-www to www'], 'sort_order' => 40],
            ['key' => 'canonical_base_url', 'label' => 'Canonical Base URL', 'type' => 'select', 'group' => 'company_subdomain', 'value' => '', 'sort_order' => 50],
            ['key' => 'alias_redirects', 'label' => 'Alias / Old Subdomain Redirects', 'type' => 'textarea', 'group' => 'company_subdomain', 'value' => '', 'sort_order' => 60],
            ['key' => 'subdomain_access_status', 'label' => 'Subdomain Access Status', 'type' => 'select', 'group' => 'company_subdomain', 'value' => 'active', 'options' => ['active' => 'Active', 'maintenance' => 'Maintenance Redirect'], 'sort_order' => 70],

            // Tab 4: Regional & Currency
            ['key' => 'country', 'label' => 'Country / Primary Region', 'type' => 'text', 'group' => 'company_regional', 'value' => 'Indonesia', 'sort_order' => 10],
            ['key' => 'timezone', 'label' => 'Timezone', 'type' => 'select', 'group' => 'company_regional', 'value' => 'Asia/Jakarta', 'options' => ['Asia/Jakarta' => 'WIB (Asia/Jakarta)', 'Asia/Makassar' => 'WITA (Asia/Makassar)', 'Asia/Jayapura' => 'WIT (Asia/Jayapura)'], 'sort_order' => 20],
            ['key' => 'currency', 'label' => 'Primary Currency', 'type' => 'select', 'group' => 'company_regional', 'value' => 'IDR', 'options' => ['IDR' => 'Rupiah (IDR)', 'USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)'], 'sort_order' => 30],
            ['key' => 'currency_symbol_position', 'label' => 'Currency Symbol Position', 'type' => 'select', 'group' => 'company_regional', 'value' => 'before', 'options' => ['before' => 'Before Amount', 'after' => 'After Amount', 'before_space' => 'Before with Space', 'after_space' => 'After with Space'], 'sort_order' => 40],
            ['key' => 'decimal_precision', 'label' => 'Decimal Precision', 'type' => 'select', 'group' => 'company_regional', 'value' => '2', 'options' => ['0' => '0', '2' => '2', '3' => '3'], 'sort_order' => 50],
            ['key' => 'number_format', 'label' => 'Number Separator Format', 'type' => 'select', 'group' => 'company_regional', 'value' => '1,000.00', 'options' => ['1.000,00' => '1.000,00', '1,000.00' => '1,000.00', '1 000,00' => '1 000,00'], 'sort_order' => 60],
            ['key' => 'measurement_system', 'label' => 'Measurement Unit System', 'type' => 'select', 'group' => 'company_regional', 'value' => 'metric', 'options' => ['metric' => 'Metric', 'imperial' => 'Imperial'], 'sort_order' => 70],
            ['key' => 'date_format', 'label' => 'Date Format', 'type' => 'select', 'group' => 'company_regional', 'value' => 'DD/MM/YYYY', 'options' => ['DD/MM/YYYY' => 'DD/MM/YYYY', 'YYYY-MM-DD' => 'YYYY-MM-DD', 'DD MMM YYYY' => 'DD MMM YYYY', 'MM/DD/YYYY' => 'MM/DD/YYYY'], 'sort_order' => 80],
            ['key' => 'time_format', 'label' => 'Time Format', 'type' => 'select', 'group' => 'company_regional', 'value' => '24h', 'options' => ['24h' => '24-hour', '12h' => '12-hour'], 'sort_order' => 90],
            ['key' => 'first_day_of_week', 'label' => 'First Day of Week', 'type' => 'select', 'group' => 'company_regional', 'value' => 'monday', 'options' => ['monday' => 'Monday', 'sunday' => 'Sunday', 'saturday' => 'Saturday'], 'sort_order' => 100],
            ['key' => 'secondary_currencies', 'label' => 'Secondary / Accepted Currencies', 'type' => 'text', 'group' => 'company_regional', 'value' => '', 'sort_order' => 110],
            ['key' => 'default_phone_country_code', 'label' => 'Default Phone Country Code', 'type' => 'text', 'group' => 'company_regional', 'value' => '+62', 'sort_order' => 120],

            // Tab 5: Business
            ['key' => 'industry', 'label' => 'Industry / Sector', 'type' => 'text', 'group' => 'company_business', 'value' => 'Software & Technology', 'sort_order' => 10],
            ['key' => 'company_size', 'label' => 'Company Size', 'type' => 'select', 'group' => 'company_business', 'value' => '11-50', 'options' => ['1' => '1', '2-10' => '2-10', '11-50' => '11-50', '51-200' => '51-200', '201-500' => '201-500', '501-1000' => '501-1000', '1000+' => '1000+'], 'sort_order' => 20],
            ['key' => 'business_model', 'label' => 'Business Model', 'type' => 'text', 'group' => 'company_business', 'value' => 'B2B, SaaS', 'sort_order' => 30],
            ['key' => 'primary_products_services', 'label' => 'Primary Products / Services', 'type' => 'text', 'group' => 'company_business', 'value' => '', 'sort_order' => 40],
            ['key' => 'target_market_scope', 'label' => 'Target Market Scope', 'type' => 'select', 'group' => 'company_business', 'value' => 'global', 'options' => ['local' => 'Local', 'regional' => 'Regional', 'national' => 'National', 'global' => 'Global'], 'sort_order' => 50],
            ['key' => 'fiscal_year_start', 'label' => 'Fiscal Year Start', 'type' => 'select', 'group' => 'company_business', 'value' => 'january', 'options' => ['january' => 'January', 'february' => 'February', 'march' => 'March', 'april' => 'April', 'may' => 'May', 'june' => 'June', 'july' => 'July', 'august' => 'August', 'september' => 'September', 'october' => 'October', 'november' => 'November', 'december' => 'December'], 'sort_order' => 60],
            ['key' => 'brand_positioning', 'label' => 'Brand Positioning / Value Proposition', 'type' => 'textarea', 'group' => 'company_business', 'value' => '', 'sort_order' => 70],
            ['key' => 'business_keywords', 'label' => 'Business Keywords / Tags', 'type' => 'text', 'group' => 'company_business', 'value' => '', 'sort_order' => 80],
            ['key' => 'service_coverage_area', 'label' => 'Service Coverage Area', 'type' => 'text', 'group' => 'company_business', 'value' => '', 'sort_order' => 90],
            ['key' => 'parent_company', 'label' => 'Parent Company / Group', 'type' => 'text', 'group' => 'company_business', 'value' => '', 'sort_order' => 100],

            // Tab 6: Contact
            ['key' => 'company_email', 'label' => 'General / Official Email', 'type' => 'email', 'group' => 'company_contact', 'value' => 'info@outo.test', 'sort_order' => 10],
            ['key' => 'support_email', 'label' => 'Support / Customer Service Email', 'type' => 'email', 'group' => 'company_contact', 'value' => '', 'sort_order' => 20],
            ['key' => 'press_email', 'label' => 'Press / Partnership Email', 'type' => 'email', 'group' => 'company_contact', 'value' => '', 'sort_order' => 30],
            ['key' => 'hr_email', 'label' => 'HR / Careers Email', 'type' => 'email', 'group' => 'company_contact', 'value' => '', 'sort_order' => 40],
            ['key' => 'company_phone', 'label' => 'Primary Phone Number', 'type' => 'text', 'group' => 'company_contact', 'value' => '+62 21 555 0199', 'sort_order' => 50],
            ['key' => 'whatsapp_number', 'label' => 'WhatsApp Business Number', 'type' => 'text', 'group' => 'company_contact', 'value' => '', 'sort_order' => 60],
            ['key' => 'secondary_phone', 'label' => 'Secondary Phone / Fax', 'type' => 'text', 'group' => 'company_contact', 'value' => '', 'sort_order' => 70],
            ['key' => 'response_sla', 'label' => 'Response SLA', 'type' => 'text', 'group' => 'company_contact', 'value' => 'Balas dalam 1x24 jam kerja', 'sort_order' => 80],
            ['key' => 'company_address', 'label' => 'Street Address', 'type' => 'textarea', 'group' => 'company_contact', 'value' => 'Jl. Jendral Sudirman No. 88', 'sort_order' => 90],
            ['key' => 'company_city', 'label' => 'City / Regency', 'type' => 'text', 'group' => 'company_contact', 'value' => 'Jakarta Selatan', 'sort_order' => 100],
            ['key' => 'company_state', 'label' => 'State / Province', 'type' => 'text', 'group' => 'company_contact', 'value' => 'DKI Jakarta', 'sort_order' => 110],
            ['key' => 'company_postal_code', 'label' => 'Postal Code', 'type' => 'text', 'group' => 'company_contact', 'value' => '12190', 'sort_order' => 120],
            ['key' => 'google_maps_url', 'label' => 'Google Maps URL', 'type' => 'url', 'group' => 'company_contact', 'value' => '', 'sort_order' => 130],
            ['key' => 'latitude', 'label' => 'Latitude', 'type' => 'text', 'group' => 'company_contact', 'value' => '', 'sort_order' => 140],
            ['key' => 'longitude', 'label' => 'Longitude', 'type' => 'text', 'group' => 'company_contact', 'value' => '', 'sort_order' => 150],

            // Tab 7: Brand Assets
            ['key' => 'logo_path', 'label' => 'Primary Logo (Light Mode)', 'type' => 'text', 'group' => 'company_brand_assets', 'value' => '', 'sort_order' => 10],
            ['key' => 'dark_logo_path', 'label' => 'Dark Mode Logo', 'type' => 'text', 'group' => 'company_brand_assets', 'value' => '', 'sort_order' => 20],
            ['key' => 'logo_mark_path', 'label' => 'Compact Logo Mark / Icon', 'type' => 'text', 'group' => 'company_brand_assets', 'value' => '', 'sort_order' => 30],
            ['key' => 'monochrome_logo_path', 'label' => 'Monochrome / Watermark Logo', 'type' => 'text', 'group' => 'company_brand_assets', 'value' => '', 'sort_order' => 40],
            ['key' => 'custom_og_image_path', 'label' => 'Custom OG / Social Share Image', 'type' => 'text', 'group' => 'company_brand_assets', 'value' => '', 'sort_order' => 50],
            ['key' => 'logo_alt_text', 'label' => 'Logo Alt Text', 'type' => 'text', 'group' => 'company_brand_assets', 'value' => '', 'sort_order' => 60],
            ['key' => 'email_header_logo_path', 'label' => 'Email Header Logo', 'type' => 'text', 'group' => 'company_brand_assets', 'value' => '', 'sort_order' => 70],

            // Tab 8: Social Media & Links
            ['key' => 'social_links', 'label' => 'Social Media Links', 'type' => 'textarea', 'group' => 'company_social', 'value' => '', 'sort_order' => 10],

            // Tab 9: Locations & Branches
            ['key' => 'locations', 'label' => 'Locations & Branches', 'type' => 'textarea', 'group' => 'company_locations', 'value' => '', 'sort_order' => 10],

            // Tab 10: Banking & Billing
            ['key' => 'bank_name', 'label' => 'Bank Name', 'type' => 'text', 'group' => 'company_billing', 'value' => '', 'sort_order' => 10],
            ['key' => 'bank_account_number', 'label' => 'Bank Account Number', 'type' => 'text', 'group' => 'company_billing', 'value' => '', 'sort_order' => 20],
            ['key' => 'bank_account_name', 'label' => 'Bank Account Name', 'type' => 'text', 'group' => 'company_billing', 'value' => '', 'sort_order' => 30],
            ['key' => 'bank_swift_iban', 'label' => 'SWIFT / IBAN', 'type' => 'text', 'group' => 'company_billing', 'value' => '', 'sort_order' => 40],
            ['key' => 'billing_address', 'label' => 'Billing Address', 'type' => 'textarea', 'group' => 'company_billing', 'value' => '', 'sort_order' => 50],
            ['key' => 'billing_email', 'label' => 'Billing Email', 'type' => 'email', 'group' => 'company_billing', 'value' => '', 'sort_order' => 60],
            ['key' => 'invoice_prefix', 'label' => 'Invoice Prefix', 'type' => 'text', 'group' => 'company_billing', 'value' => 'INV-', 'sort_order' => 70],
            ['key' => 'invoice_currency', 'label' => 'Invoice Currency', 'type' => 'select', 'group' => 'company_billing', 'value' => 'IDR', 'options' => ['IDR' => 'Rupiah (IDR)', 'USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)'], 'sort_order' => 80],
            ['key' => 'invoice_footer_note', 'label' => 'Invoice Footer Note', 'type' => 'textarea', 'group' => 'company_billing', 'value' => '', 'sort_order' => 90],
        ];

        foreach ($companySettings as $s) {
            SystemSetting::updateOrCreate(
                ['key' => $s['key']],
                array_merge($s, ['category_id' => $companyCat->id])
            );
        }

        // 2. Kategori Appearance (7 tab)
        $appearanceCat = SettingCategory::updateOrCreate(
            ['machine_name' => 'appearance'],
            [
                'title' => 'Tampilan & Tema',
                'icon' => 'Palette',
                'sort_order' => 20,
                'is_system' => true,
                'data' => [
                    'groups' => [
                        ['key' => 'appearance_theme_schema', 'label' => 'Theme Schema'],
                        ['key' => 'appearance_regional_theme', 'label' => 'Regional Theme'],
                        ['key' => 'appearance_animation', 'label' => 'Animation Settings'],
                        ['key' => 'appearance_site_identity', 'label' => 'Site Identity & SEO'],
                        ['key' => 'appearance_typography', 'label' => 'Typography'],
                        ['key' => 'appearance_surface_style', 'label' => 'Layout & Surface Style'],
                        ['key' => 'appearance_page_chrome', 'label' => 'Auth & System Page Branding'],
                    ],
                ],
            ]
        );

        $appearanceSettings = [
            // Tab 1: Theme Schema
            ['key' => 'active_theme', 'label' => 'Default Colour / Seasonal Theme', 'type' => 'select', 'group' => 'appearance_theme_schema', 'value' => 'default', 'options' => ['default' => 'Default / Neutral', 'pastel' => 'Pastel', 'christmas' => 'Christmas', 'idul_fitri' => 'Idul Fitri', 'ramadan' => 'Ramadan', 'lunar_new_year' => 'Lunar New Year', 'independence_day' => 'Independence Day', 'spring_sakura' => 'Spring / Sakura', 'autumn' => 'Autumn', 'ocean' => 'Ocean', 'corporate_slate' => 'Corporate Slate', 'high_contrast' => 'High Contrast'], 'sort_order' => 10],
            ['key' => 'color_scheme', 'label' => 'Default Base Color Scheme', 'type' => 'select', 'group' => 'appearance_theme_schema', 'value' => 'system', 'options' => ['light' => 'Light', 'dark' => 'Dark', 'system' => 'System'], 'sort_order' => 20],
            ['key' => 'allow_user_scheme_override', 'label' => 'Allow User Scheme Override', 'type' => 'checkbox', 'group' => 'appearance_theme_schema', 'value' => '1', 'sort_order' => 30],
            ['key' => 'brand_primary_color', 'label' => 'Primary Color Token', 'type' => 'text', 'group' => 'appearance_theme_schema', 'value' => '#4f46e5', 'sort_order' => 40],
            ['key' => 'allow_user_colour_theme_switcher', 'label' => 'Allow User Colour Theme Switcher', 'type' => 'checkbox', 'group' => 'appearance_theme_schema', 'value' => '1', 'sort_order' => 50],
            ['key' => 'combination_mode', 'label' => 'Combination Mode (Base x Colour Theme)', 'type' => 'select', 'group' => 'appearance_theme_schema', 'value' => 'support_both', 'options' => ['support_both' => 'Support Both', 'lock_light' => 'Lock Light', 'lock_dark' => 'Lock Dark'], 'sort_order' => 60],
            ['key' => 'seasonal_decorations_enabled', 'label' => 'Seasonal Subtle Decorations', 'type' => 'checkbox', 'group' => 'appearance_theme_schema', 'value' => '1', 'sort_order' => 70],

            // Tab 2: Regional Theme
            ['key' => 'regional_themes_enabled', 'label' => 'Enable Regional Themes', 'type' => 'checkbox', 'group' => 'appearance_regional_theme', 'value' => '0', 'sort_order' => 10],
            ['key' => 'regional_theme_rules', 'label' => 'Regional Theme Rules', 'type' => 'textarea', 'group' => 'appearance_regional_theme', 'value' => '', 'sort_order' => 20],
            ['key' => 'regional_fallback', 'label' => 'Fallback When Region Unmatched', 'type' => 'select', 'group' => 'appearance_regional_theme', 'value' => 'global_default', 'options' => ['global_default' => 'Use Global Default Theme', 'active_seasonal' => 'Use Active Seasonal Schedule'], 'sort_order' => 30],

            // Tab 3: Animation Settings
            ['key' => 'global_motion_mode', 'label' => 'Global Motion Master Mode', 'type' => 'select', 'group' => 'appearance_animation', 'value' => 'balanced', 'options' => ['full' => 'Full / Expressive', 'balanced' => 'Balanced (Default)', 'minimal' => 'Minimal / Subtle', 'disabled' => 'Disabled / Static'], 'sort_order' => 10],
            ['key' => 'respect_reduced_motion', 'label' => 'Respect prefers-reduced-motion', 'type' => 'checkbox', 'group' => 'appearance_animation', 'value' => '1', 'sort_order' => 20],
            ['key' => 'animation_intensity', 'label' => 'Intensity Scale (%)', 'type' => 'number', 'group' => 'appearance_animation', 'value' => '70', 'sort_order' => 30],
            ['key' => 'base_transition_duration', 'label' => 'Base Transition Duration (ms)', 'type' => 'number', 'group' => 'appearance_animation', 'value' => '220', 'sort_order' => 40],
            ['key' => 'stagger_delay', 'label' => 'Stagger Delay (ms)', 'type' => 'number', 'group' => 'appearance_animation', 'value' => '60', 'sort_order' => 50],
            ['key' => 'default_easing_curve', 'label' => 'Default Easing Curve', 'type' => 'select', 'group' => 'appearance_animation', 'value' => 'ease-out', 'options' => ['ease-out' => 'ease-out', 'ease-in-out' => 'ease-in-out', 'cubic-bezier(0.22,1,0.36,1)' => 'Smooth', 'linear' => 'linear'], 'sort_order' => 60],
            ['key' => 'enable_animations', 'label' => 'Enable Animations', 'type' => 'checkbox', 'group' => 'appearance_animation', 'value' => '1', 'sort_order' => 70],

            // Tab 4: Site Identity & SEO
            ['key' => 'default_entry_slug', 'label' => 'Default Landing Slug', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => 'home', 'sort_order' => 10],
            ['key' => 'default_entry_mode', 'label' => 'Root Resolution Mode', 'type' => 'select', 'group' => 'appearance_site_identity', 'value' => 'render', 'options' => ['render' => 'Render directly at /', 'redirect' => 'Redirect to slug'], 'sort_order' => 20],
            ['key' => 'trailing_slash_policy', 'label' => 'Trailing Slash Policy', 'type' => 'select', 'group' => 'appearance_site_identity', 'value' => 'no_trailing', 'options' => ['no_trailing' => 'No trailing slash', 'force_trailing' => 'Force trailing slash'], 'sort_order' => 30],
            ['key' => 'site_name', 'label' => 'Site Name', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => 'Outo CMS', 'sort_order' => 40],
            ['key' => 'site_tagline', 'label' => 'Site Tagline', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => 'Enterprise Modern CMS', 'sort_order' => 50],
            ['key' => 'seo_title_template', 'label' => 'SEO Title Template', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => '{title} — {site}', 'sort_order' => 60],
            ['key' => 'seo_robots', 'label' => 'Default Robots Directive', 'type' => 'select', 'group' => 'appearance_site_identity', 'value' => 'index,follow', 'options' => ['index,follow' => 'index,follow', 'noindex,follow' => 'noindex,follow', 'index,nofollow' => 'index,nofollow', 'noindex,nofollow' => 'noindex,nofollow'], 'sort_order' => 70],
            ['key' => 'seo_default_description', 'label' => 'Default Meta Description', 'type' => 'textarea', 'group' => 'appearance_site_identity', 'value' => '', 'sort_order' => 80],
            ['key' => 'seo_default_keywords', 'label' => 'Default Meta Keywords', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => '', 'sort_order' => 90],
            ['key' => 'seo_default_og_image', 'label' => 'Default OG / Social Share Image', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => '', 'sort_order' => 100],
            ['key' => 'og_type', 'label' => 'Open Graph Default Type', 'type' => 'select', 'group' => 'appearance_site_identity', 'value' => 'website', 'options' => ['website' => 'website', 'article' => 'article', 'organization' => 'organization'], 'sort_order' => 110],
            ['key' => 'twitter_card_type', 'label' => 'Twitter / X Card Type', 'type' => 'select', 'group' => 'appearance_site_identity', 'value' => 'summary_large_image', 'options' => ['summary_large_image' => 'summary_large_image', 'summary' => 'summary'], 'sort_order' => 120],
            ['key' => 'twitter_handle', 'label' => 'Twitter / X Handle', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => '', 'sort_order' => 130],
            ['key' => 'sitemap_enabled', 'label' => 'Public XML Sitemap', 'type' => 'checkbox', 'group' => 'appearance_site_identity', 'value' => '1', 'sort_order' => 140],
            ['key' => 'robots_txt_policy', 'label' => 'Robots.txt Policy', 'type' => 'textarea', 'group' => 'appearance_site_identity', 'value' => '', 'sort_order' => 150],
            ['key' => 'google_verification_code', 'label' => 'Google Search Console Verification', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => '', 'sort_order' => 160],
            ['key' => 'bing_verification_code', 'label' => 'Bing Webmaster Verification', 'type' => 'text', 'group' => 'appearance_site_identity', 'value' => '', 'sort_order' => 170],
            ['key' => 'jsonld_organization', 'label' => 'Organization Schema (JSON-LD)', 'type' => 'checkbox', 'group' => 'appearance_site_identity', 'value' => '1', 'sort_order' => 180],
            ['key' => 'jsonld_website_search', 'label' => 'WebSite + SearchAction Schema', 'type' => 'checkbox', 'group' => 'appearance_site_identity', 'value' => '1', 'sort_order' => 190],
            ['key' => 'jsonld_breadcrumb', 'label' => 'BreadcrumbList Schema', 'type' => 'checkbox', 'group' => 'appearance_site_identity', 'value' => '1', 'sort_order' => 200],

            // Tab 5: Typography
            ['key' => 'font_family_heading', 'label' => 'Heading Font Family', 'type' => 'select', 'group' => 'appearance_typography', 'value' => 'Inter', 'options' => ['Inter' => 'Inter Sans', 'Plus Jakarta Sans' => 'Plus Jakarta Sans', 'Roboto' => 'Roboto', 'Merriweather' => 'Merriweather Serif'], 'sort_order' => 10],
            ['key' => 'font_family_body', 'label' => 'Body Font Family', 'type' => 'select', 'group' => 'appearance_typography', 'value' => 'Inter', 'options' => ['Inter' => 'Inter Sans', 'Open Sans' => 'Open Sans', 'System' => 'System UI Default'], 'sort_order' => 20],
            ['key' => 'font_family_mono', 'label' => 'Monospace Font Family', 'type' => 'select', 'group' => 'appearance_typography', 'value' => 'monospace', 'options' => ['monospace' => 'Monospace', 'Fira Code' => 'Fira Code', 'JetBrains Mono' => 'JetBrains Mono'], 'sort_order' => 30],
            ['key' => 'base_font_size', 'label' => 'Base Font Size', 'type' => 'select', 'group' => 'appearance_typography', 'value' => '16px', 'options' => ['14px' => '14px', '15px' => '15px', '16px' => '16px', '17px' => '17px'], 'sort_order' => 40],
            ['key' => 'type_scale_ratio', 'label' => 'Type Scale Ratio', 'type' => 'select', 'group' => 'appearance_typography', 'value' => '1.25', 'options' => ['1.125' => '1.125', '1.2' => '1.2', '1.25' => '1.25', '1.333' => '1.333'], 'sort_order' => 50],
            ['key' => 'body_line_height', 'label' => 'Body Line Height', 'type' => 'text', 'group' => 'appearance_typography', 'value' => '1.5', 'sort_order' => 60],
            ['key' => 'heading_font_weight', 'label' => 'Heading Font Weight', 'type' => 'select', 'group' => 'appearance_typography', 'value' => '700', 'options' => ['600' => '600', '700' => '700', '800' => '800'], 'sort_order' => 70],
            ['key' => 'letter_spacing', 'label' => 'Letter Spacing', 'type' => 'text', 'group' => 'appearance_typography', 'value' => '0', 'sort_order' => 80],
            ['key' => 'font_loading_strategy', 'label' => 'Font Loading Strategy', 'type' => 'select', 'group' => 'appearance_typography', 'value' => 'swap', 'options' => ['swap' => 'swap', 'optional' => 'optional'], 'sort_order' => 90],

            // Tab 6: Layout & Surface Style
            ['key' => 'global_border_radius', 'label' => 'Global Border Radius', 'type' => 'select', 'group' => 'appearance_surface_style', 'value' => '8px', 'options' => ['0px' => 'Sharp 0px', '4px' => 'Subtle 4px', '8px' => 'Rounded 8px', '12px' => 'Soft 12px', '16px' => 'Pill 16px'], 'sort_order' => 10],
            ['key' => 'card_elevation_style', 'label' => 'Card Elevation Style', 'type' => 'select', 'group' => 'appearance_surface_style', 'value' => 'soft_shadow', 'options' => ['flat' => 'Flat', 'bordered' => 'Bordered', 'soft_shadow' => 'Soft Shadow'], 'sort_order' => 20],
            ['key' => 'public_container_max_width', 'label' => 'Public Container Max Width', 'type' => 'select', 'group' => 'appearance_surface_style', 'value' => '1280px', 'options' => ['1140px' => '1140px', '1280px' => '1280px', '1440px' => '1440px', 'full' => 'Full Fluid'], 'sort_order' => 30],
            ['key' => 'default_navbar_behavior', 'label' => 'Default Navbar Behavior', 'type' => 'select', 'group' => 'appearance_surface_style', 'value' => 'sticky_solid', 'options' => ['static' => 'Static', 'sticky_solid' => 'Sticky Solid', 'sticky_glass' => 'Sticky Glass'], 'sort_order' => 40],
            ['key' => 'default_footer_layout_variant', 'label' => 'Default Footer Layout Variant', 'type' => 'text', 'group' => 'appearance_surface_style', 'value' => 'standard', 'sort_order' => 50],
            ['key' => 'sidebar_default_density', 'label' => 'Sidebar Default Density', 'type' => 'select', 'group' => 'appearance_surface_style', 'value' => 'comfortable', 'options' => ['compact' => 'Compact', 'comfortable' => 'Comfortable', 'spacious' => 'Spacious'], 'sort_order' => 60],
            ['key' => 'scroll_to_top_enabled', 'label' => 'Scroll-to-Top Button', 'type' => 'checkbox', 'group' => 'appearance_surface_style', 'value' => '1', 'sort_order' => 70],
            ['key' => 'reading_progress_enabled', 'label' => 'Reading Progress Indicator', 'type' => 'checkbox', 'group' => 'appearance_surface_style', 'value' => '0', 'sort_order' => 80],

            // Tab 7: Auth & System Page Branding
            ['key' => 'auth_layout', 'label' => 'Auth Pages Layout', 'type' => 'select', 'group' => 'appearance_page_chrome', 'value' => 'AuthCardLayout', 'options' => ['AuthCardLayout' => 'Auth Card Layout', 'AuthSimpleLayout' => 'Auth Simple Layout', 'AuthSplitLayout' => 'Auth Split Layout'], 'sort_order' => 10],
            ['key' => 'auth_welcome_text', 'label' => 'Custom Auth Welcome Text', 'type' => 'textarea', 'group' => 'appearance_page_chrome', 'value' => '', 'sort_order' => 20],
            ['key' => 'error_pages_branding', 'label' => 'Error Pages Branding (404/500/503)', 'type' => 'text', 'group' => 'appearance_page_chrome', 'value' => '', 'sort_order' => 30],
            ['key' => 'top_announcement_enabled', 'label' => 'Top Announcement / Maintenance Banner', 'type' => 'checkbox', 'group' => 'appearance_page_chrome', 'value' => '0', 'sort_order' => 40],
            ['key' => 'top_announcement_variant', 'label' => 'Announcement Banner Variant', 'type' => 'select', 'group' => 'appearance_page_chrome', 'value' => 'info', 'options' => ['info' => 'Info', 'warning' => 'Warning', 'seasonal' => 'Seasonal'], 'sort_order' => 50],
            ['key' => 'top_announcement_message', 'label' => 'Announcement Banner Message', 'type' => 'textarea', 'group' => 'appearance_page_chrome', 'value' => '', 'sort_order' => 60],
            ['key' => 'top_announcement_url', 'label' => 'Announcement Banner URL', 'type' => 'url', 'group' => 'appearance_page_chrome', 'value' => '', 'sort_order' => 70],
            ['key' => 'top_announcement_dismissible', 'label' => 'Announcement Banner Dismissible', 'type' => 'checkbox', 'group' => 'appearance_page_chrome', 'value' => '1', 'sort_order' => 80],
        ];

        foreach ($appearanceSettings as $s) {
            SystemSetting::updateOrCreate(
                ['key' => $s['key']],
                array_merge($s, ['category_id' => $appearanceCat->id])
            );
        }
    }
}