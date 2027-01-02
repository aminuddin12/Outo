<?php

namespace App\Http\Requests\Settings\Appearance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnimationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $easingCurves = [
            'ease-out',
            'ease-in-out',
            'cubic-bezier(0.22, 1, 0.36, 1)',
            'linear',
        ];

        $surfaces = ['public', 'workspace', 'auth', 'dashboard', 'cp-settings'];
        $presets = ['inherit', 'none', 'subtle', 'standard', 'expressive'];
        $pageTransitions = ['none', 'fade', 'slide-soft', 'scale-soft'];

        $rules = [
            'global_motion_mode' => ['nullable', 'string', Rule::in(['full', 'balanced', 'minimal', 'disabled'])],
            'respect_reduced_motion' => ['nullable', 'boolean'],
            'motion_intensity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'base_transition_duration' => ['nullable', 'integer', 'min:100', 'max:600'],
            'stagger_delay' => ['nullable', 'integer', 'min:0', 'max:120'],
            'default_easing_curve' => ['nullable', 'string', Rule::in($easingCurves)],
            'surface_animation_matrix' => ['nullable', 'array'],
        ];

        foreach ($surfaces as $surface) {
            $rules["surface_animation_matrix.{$surface}.enabled"] = ['nullable', 'boolean'];
            $rules["surface_animation_matrix.{$surface}.preset"] = ['nullable', 'string', Rule::in($presets)];
            $rules["surface_animation_matrix.{$surface}.page_transition"] = ['nullable', 'string', Rule::in($pageTransitions)];
            $rules["surface_animation_matrix.{$surface}.hover"] = ['nullable', 'boolean'];
            $rules["surface_animation_matrix.{$surface}.scroll_reveal"] = ['nullable', 'boolean'];
            $rules["surface_animation_matrix.{$surface}.modal_motion"] = ['nullable', 'boolean'];
        }

        $rules['component_motion.route_progress_bar'] = ['nullable', 'boolean'];
        $rules['component_motion.skeleton_shimmer'] = ['nullable', 'string', Rule::in(['shimmer', 'static-pulse', 'none'])];
        $rules['component_motion.button_press'] = ['nullable', 'boolean'];
        $rules['component_motion.tab_transition'] = ['nullable', 'boolean'];
        $rules['component_motion.dropdown_tooltip'] = ['nullable', 'boolean'];
        $rules['component_motion.ambient_parallax'] = ['nullable', 'boolean'];

        $rules['mobile_performance_guardrails.simplify_motion_on_mobile'] = ['nullable', 'boolean'];
        $rules['mobile_performance_guardrails.disable_heavy_backdrop_on_low_power'] = ['nullable', 'boolean'];
        $rules['mobile_performance_guardrails.respect_save_data'] = ['nullable', 'boolean'];

        $rules['cms_isolation_policy'] = ['nullable', 'array'];
        $rules['cms_isolation_policy.apply_to_unconfigured_only'] = ['nullable', 'boolean'];
        $rules['cms_isolation_policy.locked'] = ['nullable', 'boolean'];

        return $rules;
    }
}
