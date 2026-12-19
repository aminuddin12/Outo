<?php

namespace App\Services\Cms;

use Illuminate\Validation\ValidationException;

class PresentationSchemaRegistry
{
    public const SCHEMA_VERSION = 1;

    public const SCOPE_SITE = 'site';

    public const SCOPE_NAVIGATION = 'navigation';

    public const SCOPE_PAGE_GROUP = 'page_group';

    public const SCOPE_PAGE_TYPE = 'page_type';

    public const SCOPE_PAGE = 'page';

    public const SCOPE_PROFILES = [
        self::SCOPE_SITE,
        self::SCOPE_NAVIGATION,
        self::SCOPE_PAGE_GROUP,
        self::SCOPE_PAGE_TYPE,
        self::SCOPE_PAGE,
    ];

    private const THEME_TOKENS = [
        'color_scheme' => ['light', 'dark', 'system'],
        'colors' => [
            'primary', 'on_primary', 'secondary', 'on_secondary',
            'surface', 'on_surface', 'background', 'on_background',
            'error', 'on_error', 'warning', 'on_warning',
            'success', 'on_success', 'info', 'on_info',
            'muted', 'border', 'focus', 'divider',
        ],
        'typography' => [
            'family' => ['system_sans', 'system_serif', 'system_mono', 'inter', 'roboto', 'open_sans'],
            'scale' => ['compact', 'comfortable', 'spacious'],
            'weight' => ['normal', 'medium', 'semibold', 'bold'],
        ],
        'shape' => [
            'radius' => ['none', 'small', 'medium', 'large', 'full'],
            'shadow' => ['none', 'subtle', 'medium', 'strong'],
        ],
    ];

    private const LAYOUT_TOKENS = [
        'container' => ['narrow', 'standard', 'wide', 'full'],
        'density' => ['compact', 'comfortable', 'spacious'],
        'spacing_scale' => ['tight', 'standard', 'relaxed'],
        'columns' => [1, 2, 3, 4, 5, 6, 8, 12],
        'section_gap' => ['none', 'small', 'medium', 'large', 'xlarge'],
        'breakpoint_profile' => ['standard', 'mobile_first', 'desktop_first'],
        'alignment' => ['start', 'center', 'end', 'stretch'],
        'header_placement' => ['above', 'overlay', 'sticky'],
        'footer_placement' => ['below', 'overlay', 'sticky'],
    ];

    private const NAVIGATION_TOKENS = [
        'header_variant' => ['brand_left', 'brand_centered', 'brand_right', 'minimal', 'mega_menu'],
        'mobile_variant' => ['drawer', 'bottom_sheet', 'dropdown', 'inline'],
        'sticky_behavior' => ['none', 'sticky', 'auto_hide', 'shrink'],
        'menu_density' => ['compact', 'comfortable', 'spacious'],
        'cta_variant' => ['primary', 'secondary', 'outline', 'ghost'],
    ];

    private const CONTENT_TOKENS = [
        'card_appearance' => ['elevated', 'outlined', 'filled', 'plain'],
        'image_ratio' => ['square', 'landscape_4_3', 'landscape_16_9', 'portrait_3_4', 'portrait_9_16', 'golden'],
        'metadata_visibility' => ['author', 'date', 'category', 'tags', 'reading_time', 'comments'],
        'empty_state' => ['illustration', 'icon', 'text_only', 'action'],
        'max_width' => ['prose', 'wide', 'full', 'screen'],
    ];

    private const MOTION_TOKENS = [
        'preset' => ['none', 'fade', 'slide', 'parallax_subtle', 'smooth_anchor', 'scale'],
        'duration' => ['instant', 'fast', 'normal', 'slow'],
        'easing' => ['linear', 'ease_in', 'ease_out', 'ease_in_out'],
        'respect_reduced_motion' => [true, false],
    ];

    private const ACCESSIBILITY_TOKENS = [
        'respect_system_reduced_motion' => [true, false],
        'focus_visibility' => ['auto', 'always', 'keyboard_only'],
        'contrast_constraint' => ['aa', 'aaa', 'aa_large', 'aaa_large'],
        'density_floor' => ['compact', 'comfortable', 'spacious'],
    ];

    private const MAX_SNAPSHOT_SIZE = 50000; // bytes

    private const MAX_TOKEN_COUNT = 200;

    private const MAX_STRING_LENGTH = 500;

    private const MAX_ARRAY_DEPTH = 5;

    private const MAX_ARRAY_LENGTH = 100;

    public function getManifest(): array
    {
        return [
            'schema_version' => self::SCHEMA_VERSION,
            'scopes' => self::SCOPE_PROFILES,
            'tokens' => [
                'theme' => $this->getThemeTokenManifest(),
                'layout' => $this->getLayoutTokenManifest(),
                'navigation' => $this->getNavigationTokenManifest(),
                'content' => $this->getContentTokenManifest(),
                'motion' => $this->getMotionTokenManifest(),
                'accessibility' => $this->getAccessibilityTokenManifest(),
            ],
        ];
    }

    public function validateSnapshot(array $snapshot, string $scope): array
    {
        $errors = [];

        $size = strlen(json_encode($snapshot));
        if ($size > self::MAX_SNAPSHOT_SIZE) {
            $errors[] = "Snapshot size {$size} exceeds maximum of ".self::MAX_SNAPSHOT_SIZE.' bytes';
        }

        $tokenCount = $this->countTokens($snapshot);
        if ($tokenCount > self::MAX_TOKEN_COUNT) {
            $errors[] = "Token count {$tokenCount} exceeds maximum of ".self::MAX_TOKEN_COUNT;
        }

        $this->validateStructure($snapshot, '', $errors, 0);

        if (! empty($errors)) {
            throw ValidationException::withMessages(['snapshot' => $errors]);
        }

        return $snapshot;
    }

    public function validateScope(string $scope): bool
    {
        return in_array($scope, self::SCOPE_PROFILES, true);
    }

    public static function getAllowedScopes(): array
    {
        return self::SCOPE_PROFILES;
    }

    public function getDefaultValues(string $scope): array
    {
        return match ($scope) {
            self::SCOPE_SITE => $this->getSiteDefaults(),
            self::SCOPE_NAVIGATION => $this->getNavigationDefaults(),
            self::SCOPE_PAGE_GROUP => $this->getPageGroupDefaults(),
            self::SCOPE_PAGE_TYPE => $this->getPageTypeDefaults(),
            self::SCOPE_PAGE => $this->getPageDefaults(),
            default => [],
        };
    }

    public function computeChecksum(array $snapshot): string
    {
        ksort($snapshot);

        return hash('sha256', json_encode($snapshot, JSON_SORT_KEYS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function validateContrast(array $colors): array
    {
        $errors = [];

        $requiredPairs = [
            ['primary', 'on_primary', 4.5],
            ['secondary', 'on_secondary', 4.5],
            ['surface', 'on_surface', 4.5],
            ['background', 'on_background', 4.5],
            ['error', 'on_error', 3.0],
            ['warning', 'on_warning', 3.0],
            ['success', 'on_success', 3.0],
            ['info', 'on_info', 3.0],
        ];

        foreach ($requiredPairs as [$bg, $fg, $minRatio]) {
            if (isset($colors[$bg]) && isset($colors[$fg])) {
                $ratio = $this->calculateContrastRatio($colors[$bg], $colors[$fg]);
                if ($ratio < $minRatio) {
                    $errors[] = "contrast ratio for {$bg}/{$fg} is {$ratio}:1, minimum {$minRatio}:1 required";
                }
            }
        }

        return $errors;
    }

    private function getThemeTokenManifest(): array
    {
        return [
            'color_scheme' => ['type' => 'enum', 'values' => self::THEME_TOKENS['color_scheme']],
            'colors' => [
                'type' => 'object',
                'properties' => array_combine(self::THEME_TOKENS['colors'], array_fill(0, count(self::THEME_TOKENS['colors']), ['type' => 'string', 'format' => 'hex'])),
            ],
            'typography' => [
                'type' => 'object',
                'properties' => [
                    'family' => ['type' => 'enum', 'values' => self::THEME_TOKENS['typography']['family']],
                    'scale' => ['type' => 'enum', 'values' => self::THEME_TOKENS['typography']['scale']],
                    'weight' => ['type' => 'enum', 'values' => self::THEME_TOKENS['typography']['weight']],
                ],
            ],
            'shape' => [
                'type' => 'object',
                'properties' => [
                    'radius' => ['type' => 'enum', 'values' => self::THEME_TOKENS['shape']['radius']],
                    'shadow' => ['type' => 'enum', 'values' => self::THEME_TOKENS['shape']['shadow']],
                ],
            ],
        ];
    }

    private function getLayoutTokenManifest(): array
    {
        return [
            'container' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['container']],
            'density' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['density']],
            'spacing_scale' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['spacing_scale']],
            'columns' => ['type' => 'integer', 'enum' => self::LAYOUT_TOKENS['columns']],
            'section_gap' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['section_gap']],
            'breakpoint_profile' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['breakpoint_profile']],
            'alignment' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['alignment']],
            'header_placement' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['header_placement']],
            'footer_placement' => ['type' => 'enum', 'values' => self::LAYOUT_TOKENS['footer_placement']],
        ];
    }

    private function getNavigationTokenManifest(): array
    {
        return [
            'header_variant' => ['type' => 'enum', 'values' => self::NAVIGATION_TOKENS['header_variant']],
            'mobile_variant' => ['type' => 'enum', 'values' => self::NAVIGATION_TOKENS['mobile_variant']],
            'sticky_behavior' => ['type' => 'enum', 'values' => self::NAVIGATION_TOKENS['sticky_behavior']],
            'menu_density' => ['type' => 'enum', 'values' => self::NAVIGATION_TOKENS['menu_density']],
            'cta_variant' => ['type' => 'enum', 'values' => self::NAVIGATION_TOKENS['cta_variant']],
        ];
    }

    private function getContentTokenManifest(): array
    {
        return [
            'card_appearance' => ['type' => 'enum', 'values' => self::CONTENT_TOKENS['card_appearance']],
            'image_ratio' => ['type' => 'enum', 'values' => self::CONTENT_TOKENS['image_ratio']],
            'metadata_visibility' => ['type' => 'array', 'items' => ['type' => 'enum', 'values' => self::CONTENT_TOKENS['metadata_visibility']]],
            'empty_state' => ['type' => 'enum', 'values' => self::CONTENT_TOKENS['empty_state']],
            'max_width' => ['type' => 'enum', 'values' => self::CONTENT_TOKENS['max_width']],
        ];
    }

    private function getMotionTokenManifest(): array
    {
        return [
            'preset' => ['type' => 'enum', 'values' => self::MOTION_TOKENS['preset']],
            'duration' => ['type' => 'enum', 'values' => self::MOTION_TOKENS['duration']],
            'easing' => ['type' => 'enum', 'values' => self::MOTION_TOKENS['easing']],
            'respect_reduced_motion' => ['type' => 'boolean', 'enum' => self::MOTION_TOKENS['respect_reduced_motion']],
        ];
    }

    private function getAccessibilityTokenManifest(): array
    {
        return [
            'respect_system_reduced_motion' => ['type' => 'boolean', 'enum' => self::ACCESSIBILITY_TOKENS['respect_system_reduced_motion']],
            'focus_visibility' => ['type' => 'enum', 'values' => self::ACCESSIBILITY_TOKENS['focus_visibility']],
            'contrast_constraint' => ['type' => 'enum', 'values' => self::ACCESSIBILITY_TOKENS['contrast_constraint']],
            'density_floor' => ['type' => 'enum', 'values' => self::ACCESSIBILITY_TOKENS['density_floor']],
        ];
    }

    private function getSiteDefaults(): array
    {
        return [
            'theme' => [
                'color_scheme' => 'system',
                'colors' => [
                    'primary' => '#275DAD',
                    'on_primary' => '#FFFFFF',
                    'surface' => '#FFFFFF',
                    'on_surface' => '#202124',
                    'focus' => '#1457D9',
                ],
                'typography' => ['family' => 'system_sans', 'scale' => 'comfortable', 'weight' => 'normal'],
                'shape' => ['radius' => 'medium', 'shadow' => 'subtle'],
            ],
            'layout' => [
                'container' => 'wide',
                'density' => 'comfortable',
                'spacing_scale' => 'standard',
                'columns' => 12,
                'section_gap' => 'large',
                'breakpoint_profile' => 'standard',
            ],
        ];
    }

    private function getNavigationDefaults(): array
    {
        return [
            'navigation' => [
                'header_variant' => 'brand_centered',
                'mobile_variant' => 'drawer',
                'sticky_behavior' => 'sticky',
                'menu_density' => 'comfortable',
                'cta_variant' => 'primary',
            ],
        ];
    }

    private function getPageGroupDefaults(): array
    {
        return [
            'content' => [
                'card_appearance' => 'elevated',
                'image_ratio' => 'landscape_16_9',
                'metadata_visibility' => ['date', 'category'],
                'empty_state' => 'illustration',
                'max_width' => 'prose',
            ],
        ];
    }

    private function getPageTypeDefaults(): array
    {
        return [
            'content' => [
                'card_appearance' => 'outlined',
                'image_ratio' => 'landscape_4_3',
                'metadata_visibility' => ['date', 'author'],
                'empty_state' => 'icon',
                'max_width' => 'wide',
            ],
        ];
    }

    private function getPageDefaults(): array
    {
        return [
            'content' => [
                'card_appearance' => 'filled',
                'image_ratio' => 'golden',
                'metadata_visibility' => ['date'],
                'empty_state' => 'text_only',
                'max_width' => 'prose',
            ],
        ];
    }

    private function validateStructure(mixed $value, string $path, array &$errors, int $depth): void
    {
        if ($depth > self::MAX_ARRAY_DEPTH) {
            $errors[] = "Maximum array depth exceeded at {$path}";

            return;
        }

        if (is_string($value)) {
            if (strlen($value) > self::MAX_STRING_LENGTH) {
                $errors[] = "String length exceeds maximum at {$path}";
            }
            if ($this->isUnsafeContent($value)) {
                $errors[] = "Unsafe content detected at {$path}";
            }

            return;
        }

        if (is_array($value)) {
            if (count($value) > self::MAX_ARRAY_LENGTH) {
                $errors[] = "Array length exceeds maximum at {$path}";
            }
            foreach ($value as $key => $item) {
                $newPath = $path ? "{$path}.{$key}" : (string) $key;
                $this->validateStructure($item, $newPath, $errors, $depth + 1);
            }
        }
    }

    private function isUnsafeContent(string $value): bool
    {
        $unsafePatterns = [
            '/<script\b/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/expression\s*\(/i',
            '/url\s*\(/i',
            '/@import/i',
            '/<\?php/i',
            '/eval\s*\(/i',
        ];

        foreach ($unsafePatterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }

        return false;
    }

    private function countTokens(array $snapshot): int
    {
        $count = 0;
        foreach ($snapshot as $category => $value) {
            if (is_array($value)) {
                $count += $this->countArrayTokens($value);
            }
        }

        return $count;
    }

    private function countArrayTokens(array $array): int
    {
        $count = count($array);
        foreach ($array as $value) {
            if (is_array($value)) {
                $count += $this->countArrayTokens($value);
            }
        }

        return $count;
    }

    private function calculateContrastRatio(string $hex1, string $hex2): float
    {
        $rgb1 = $this->hexToRgb($hex1);
        $rgb2 = $this->hexToRgb($hex2);

        if ($rgb1 === null || $rgb2 === null) {
            return 0.0;
        }

        $l1 = $this->relativeLuminance($rgb1);
        $l2 = $this->relativeLuminance($rgb2);

        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function hexToRgb(string $hex): ?array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6) {
            return null;
        }

        return [
            hexdec($hex[0].$hex[1]),
            hexdec($hex[2].$hex[3]),
            hexdec($hex[4].$hex[5]),
        ];
    }

    private function relativeLuminance(array $rgb): float
    {
        $rsrgb = $rgb[0] / 255;
        $gsrgb = $rgb[1] / 255;
        $bsrgb = $rgb[2] / 255;

        $r = $rsrgb <= 0.03928 ? $rsrgb / 12.92 : pow(($rsrgb + 0.055) / 1.055, 2.4);
        $g = $gsrgb <= 0.03928 ? $gsrgb / 12.92 : pow(($gsrgb + 0.055) / 1.055, 2.4);
        $b = $bsrgb <= 0.03928 ? $bsrgb / 12.92 : pow(($bsrgb + 0.055) / 1.055, 2.4);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
