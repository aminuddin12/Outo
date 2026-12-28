<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import companyProfileConfig from '@/configs/settings/company-profile.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    CompanyProfileData,
    CompanyProfileOptions,
    SelectOption,
} from '@/types';

type Props = {
    companyProfile: CompanyProfileData;
    options: CompanyProfileOptions;
    density?: keyof typeof companyProfileConfig.variants.density;
    surface?: keyof typeof companyProfileConfig.variants.surface;
    columns?: keyof typeof companyProfileConfig.variants.columns;
};

type TextFieldKey =
    | 'company_name'
    | 'legal_name'
    | 'registration_number'
    | 'tax_id'
    | 'description'
    | 'email'
    | 'phone'
    | 'website'
    | 'address'
    | 'city'
    | 'state'
    | 'postal_code'
    | 'country';

type SelectFieldKey = 'industry' | 'company_size' | 'timezone' | 'currency';

type FieldDefinition =
    | {
          kind: 'input' | 'textarea';
          key: TextFieldKey;
          label: string;
          type?: string;
          autocomplete?: string;
          autocorrect?: string;
          autocapitalize?: string;
          spellcheck?: boolean;
          placeholder: string;
          required?: boolean;
          fullWidth?: boolean;
          hint?: string;
          maxlength?: number;
      }
    | {
          kind: 'select';
          key: SelectFieldKey;
          label: string;
          placeholder: string;
          options: SelectOption[];
          fullWidth?: boolean;
      };

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
    surface: 'elevated',
    columns: 'split',
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Company',
                href: '/cp-settings',
            },
        ],
    },
});

const styles = computed(() =>
    resolveSlotClasses(companyProfileConfig, {
        density: props.density,
        surface: props.surface,
        columns: props.columns,
    }),
);

const fileInputRef = ref<HTMLInputElement | null>(null);
const previewObjectUrl = ref<string | null>(null);

const form = useForm({
    company_name: props.companyProfile.company_name,
    legal_name: props.companyProfile.legal_name,
    industry: props.companyProfile.industry,
    company_size: props.companyProfile.company_size,
    registration_number: props.companyProfile.registration_number,
    tax_id: props.companyProfile.tax_id,
    email: props.companyProfile.email,
    phone: props.companyProfile.phone,
    website: props.companyProfile.website,
    address: props.companyProfile.address,
    city: props.companyProfile.city,
    state: props.companyProfile.state,
    postal_code: props.companyProfile.postal_code,
    country: props.companyProfile.country,
    timezone: props.companyProfile.timezone,
    currency: props.companyProfile.currency,
    description: props.companyProfile.description,
    logo: null as File | null,
    remove_logo: false,
});

const identityFields = computed<FieldDefinition[]>(() => [
    {
        kind: 'input',
        key: 'company_name',
        label: 'Company name',
        type: 'text',
        autocomplete: 'organization',
        placeholder: 'Acme Corporation',
        required: true,
    },
    {
        kind: 'input',
        key: 'legal_name',
        label: 'Legal entity name',
        type: 'text',
        autocomplete: 'organization',
        placeholder: 'Acme Corporation Ltd.',
    },
    {
        kind: 'select',
        key: 'industry',
        label: 'Industry',
        placeholder: 'Select an industry',
        options: props.options.industries,
    },
    {
        kind: 'select',
        key: 'company_size',
        label: 'Company size',
        placeholder: 'Select team size',
        options: props.options.companySizes,
    },
    {
        kind: 'input',
        key: 'registration_number',
        label: 'Registration number',
        type: 'text',
        autocorrect: 'off',
        autocapitalize: 'characters',
        spellcheck: false,
        placeholder: 'REG-2026-001',
    },
    {
        kind: 'input',
        key: 'tax_id',
        label: 'Tax ID / NPWP',
        type: 'text',
        autocorrect: 'off',
        spellcheck: false,
        placeholder: '12-3456789',
    },
    {
        kind: 'textarea',
        key: 'description',
        label: 'About the company',
        placeholder: 'Describe what your company builds or delivers',
        hint: 'Brief overview shown on company documents and invoices.',
        maxlength: 2000,
        fullWidth: true,
    },
]);

const contactFields: FieldDefinition[] = [
    {
        kind: 'input',
        key: 'email',
        label: 'Business email',
        type: 'email',
        autocomplete: 'email',
        autocorrect: 'off',
        autocapitalize: 'none',
        spellcheck: false,
        placeholder: 'hello@company.com',
    },
    {
        kind: 'input',
        key: 'phone',
        label: 'Phone number',
        type: 'tel',
        autocomplete: 'tel',
        placeholder: '+62 21 555 0199',
    },
    {
        kind: 'input',
        key: 'website',
        label: 'Website',
        type: 'url',
        autocomplete: 'url',
        autocorrect: 'off',
        autocapitalize: 'none',
        spellcheck: false,
        placeholder: 'https://company.com',
        fullWidth: true,
    },
    {
        kind: 'textarea',
        key: 'address',
        label: 'Street address',
        autocomplete: 'street-address',
        placeholder: 'Building, street name, and suite or floor',
        maxlength: 500,
        fullWidth: true,
    },
    {
        kind: 'input',
        key: 'city',
        label: 'City',
        type: 'text',
        autocomplete: 'address-level2',
        placeholder: 'Jakarta',
    },
    {
        kind: 'input',
        key: 'state',
        label: 'State / Province',
        type: 'text',
        autocomplete: 'address-level1',
        placeholder: 'DKI Jakarta',
    },
    {
        kind: 'input',
        key: 'postal_code',
        label: 'Postal code',
        type: 'text',
        autocomplete: 'postal-code',
        placeholder: '12190',
    },
    {
        kind: 'input',
        key: 'country',
        label: 'Country',
        type: 'text',
        autocomplete: 'country-name',
        placeholder: 'Indonesia',
    },
];

const regionalFields = computed<FieldDefinition[]>(() => [
    {
        kind: 'select',
        key: 'timezone',
        label: 'Timezone',
        placeholder: 'Select timezone',
        options: props.options.timezones,
    },
    {
        kind: 'select',
        key: 'currency',
        label: 'Default currency',
        placeholder: 'Select currency',
        options: props.options.currencies,
    },
]);

const activeLogoUrl = computed<string | null>(() => {
    if (previewObjectUrl.value) {
        return previewObjectUrl.value;
    }

    if (form.remove_logo) {
        return null;
    }

    return props.companyProfile.logo_url;
});

const companyInitials = computed<string>(() => {
    const source = (form.company_name || 'CP').trim();
    const parts = source.split(/\s+/).filter(Boolean);

    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }

    return `${parts[0]?.[0] ?? ''}${parts[1]?.[0] ?? ''}`.toUpperCase();
});

const isConfigured = computed<boolean>(
    () => props.companyProfile.is_configured,
);

const revokePreviewUrl = (): void => {
    if (previewObjectUrl.value) {
        URL.revokeObjectURL(previewObjectUrl.value);
        previewObjectUrl.value = null;
    }
};

const openLogoPicker = (): void => {
    fileInputRef.value?.click();
};

const handleLogoChange = (event: Event): void => {
    const target = event.target as HTMLInputElement | null;
    const selectedFile = target?.files?.[0] ?? null;

    if (!selectedFile) {
        return;
    }

    revokePreviewUrl();
    previewObjectUrl.value = URL.createObjectURL(selectedFile);
    form.logo = selectedFile;
    form.remove_logo = false;
    form.clearErrors('logo');
};

const removeLogo = (): void => {
    revokePreviewUrl();
    form.logo = null;
    form.remove_logo = true;
    form.clearErrors('logo');

    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const resetForm = (): void => {
    revokePreviewUrl();
    form.reset();
    form.clearErrors();

    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const focusFirstInvalidField = async (
    errors: Record<string, string>,
): Promise<void> => {
    await nextTick();
    const firstErrorKey = Object.keys(errors)[0];

    if (!firstErrorKey) {
        return;
    }

    const element = document.getElementById(firstErrorKey);
    element?.focus();
};

const submitForm = (): void => {
    form.transform((data) => ({
        ...data,
        _method: 'patch',
    })).post('/cp-settings', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revokePreviewUrl();
            form.logo = null;
            form.remove_logo = false;

            if (fileInputRef.value) {
                fileInputRef.value.value = '';
            }
        },
        onError: (errors) => {
            void focusFirstInvalidField(errors);
        },
    });
};

const fieldGroupClass = (fullWidth?: boolean): string[] =>
    fullWidth
        ? [styles.value.fieldGroup, styles.value.fieldFull]
        : [styles.value.fieldGroup];

const fieldError = (key: TextFieldKey | SelectFieldKey): string | undefined =>
    form.errors[key];

const clearFieldError = (key: TextFieldKey | SelectFieldKey): void => {
    form.clearErrors(key);
};

const describeIds = (
    key: TextFieldKey | SelectFieldKey,
    hasHint: boolean,
): string | undefined => {
    const ids: string[] = [];

    if (hasHint) {
        ids.push(`${key}-hint`);
    }

    if (form.errors[key]) {
        ids.push(`${key}-error`);
    }

    return ids.length > 0 ? ids.join(' ') : undefined;
};

onBeforeUnmount(() => {
    revokePreviewUrl();
});
</script>

<template>
    <Head :title="$t('Company profile settings')" />

    <h1 :class="styles.srOnly">{{ $t('Company profile settings') }}</h1>

    <div :class="styles.root">
        <div :class="styles.headerRow">
            <Heading
                id="company-profile-heading"
                variant="small"
                :title="$t('Company profile')"
                :description="$t('Manage your organization identity, business registration, and contact details')"
            />
            <Badge
                :variant="isConfigured ? 'secondary' : 'outline'"
                :class="styles.statusBadge"
            >
                {{ isConfigured ? $t('Configured') : $t('Draft') }}
            </Badge>
        </div>

        <form
            method="POST"
            action="/cp-settings"
            aria-labelledby="company-profile-heading"
            :class="styles.form"
            @submit.prevent="submitForm"
        >
            <Card :class="styles.card">
                <CardHeader :class="styles.cardHeader">
                    <CardTitle>{{ $t('Brand & Identity') }}</CardTitle>
                    <CardDescription>
                        {{
                            $t(
                                'Upload your company logo and core business details.',
                            )
                        }}
                    </CardDescription>
                </CardHeader>

                <CardContent :class="styles.cardContent">
                    <div :class="styles.logoSection">
                        <Avatar :class="styles.logoAvatar">
                            <AvatarImage
                                v-if="activeLogoUrl"
                                :src="activeLogoUrl"
                                :alt="`${form.company_name || 'Company'} logo`"
                            />
                            <AvatarFallback :class="styles.logoAvatarFallback">
                                {{ companyInitials }}
                            </AvatarFallback>
                        </Avatar>

                        <div :class="styles.logoMeta">
                            <Label for="logo" :class="styles.logoTitle">
                                {{ $t('Company logo') }}
                            </Label>
                            <p id="logo-hint" :class="styles.hint">
                                {{ $t('JPG, PNG, or WebP up to 2 MB.') }}
                            </p>
                            <InputError
                                id="logo-error"
                                :message="form.errors.logo"
                            />
                        </div>

                        <div :class="styles.logoActions">
                            <input
                                id="logo"
                                ref="fileInputRef"
                                type="file"
                                name="logo"
                                accept="image/jpeg,image/png,image/webp"
                                :aria-describedby="
                                    form.errors.logo
                                        ? 'logo-hint logo-error'
                                        : 'logo-hint'
                                "
                                :class="styles.hiddenInput"
                                @change="handleLogoChange"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="openLogoPicker"
                            >
                                {{
                                    activeLogoUrl
                                        ? $t('Change logo')
                                        : $t('Upload logo')
                                }}
                            </Button>
                            <Button
                                v-if="activeLogoUrl"
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="removeLogo"
                            >
                                {{ $t('Remove') }}
                            </Button>
                        </div>
                    </div>

                    <div :class="styles.fieldGrid">
                        <div
                            v-for="field in identityFields"
                            :key="field.key"
                            :class="fieldGroupClass(field.fullWidth)"
                        >
                            <Label :for="field.key">
                                {{ $t(field.label) }}
                                <span
                                    v-if="
                                        field.kind !== 'select' &&
                                        field.required
                                    "
                                    :class="styles.requiredMark"
                                    aria-hidden="true"
                                    >*</span
                                >
                            </Label>
                            <p
                                v-if="field.kind !== 'select' && field.hint"
                                :id="`${field.key}-hint`"
                                :class="styles.hint"
                            >
                                {{ $t(field.hint) }}
                            </p>

                            <Input
                                v-if="field.kind === 'input'"
                                :id="field.key"
                                v-model="form[field.key]"
                                :name="field.key"
                                :type="field.type ?? 'text'"
                                :autocomplete="field.autocomplete"
                                :autocorrect="field.autocorrect"
                                :autocapitalize="field.autocapitalize"
                                :spellcheck="field.spellcheck"
                                :placeholder="
                                    field.placeholder
                                        ? $t(field.placeholder)
                                        : undefined
                                "
                                :required="field.required"
                                :aria-invalid="
                                    fieldError(field.key) ? 'true' : undefined
                                "
                                :aria-describedby="
                                    describeIds(field.key, Boolean(field.hint))
                                "
                                @input="clearFieldError(field.key)"
                            />

                            <textarea
                                v-else-if="field.kind === 'textarea'"
                                :id="field.key"
                                v-model="form[field.key]"
                                :name="field.key"
                                :autocomplete="field.autocomplete"
                                :maxlength="field.maxlength"
                                :placeholder="
                                    field.placeholder
                                        ? $t(field.placeholder)
                                        : undefined
                                "
                                :class="styles.textarea"
                                :aria-invalid="
                                    fieldError(field.key) ? 'true' : undefined
                                "
                                :aria-describedby="
                                    describeIds(field.key, Boolean(field.hint))
                                "
                                @input="clearFieldError(field.key)"
                            />

                            <Select
                                v-else-if="field.kind === 'select'"
                                v-model="form[field.key]"
                                :name="field.key"
                                @update:model-value="clearFieldError(field.key)"
                            >
                                <SelectTrigger
                                    :id="field.key"
                                    :class="styles.selectTrigger"
                                    :aria-invalid="
                                        fieldError(field.key)
                                            ? 'true'
                                            : undefined
                                    "
                                >
                                    <SelectValue
                                        :placeholder="
                                            field.placeholder
                                                ? $t(field.placeholder)
                                                : undefined
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="item in field.options"
                                        :key="item.value"
                                        :value="item.value"
                                    >
                                        {{ $t(item.label) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            <InputError
                                :id="`${field.key}-error`"
                                :message="fieldError(field.key)"
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card :class="styles.card">
                <CardHeader :class="styles.cardHeader">
                    <CardTitle>{{ $t('Contact & Address') }}</CardTitle>
                    <CardDescription>
                        {{
                            $t(
                                'Primary business contact channels and headquarters location.',
                            )
                        }}
                    </CardDescription>
                </CardHeader>

                <CardContent :class="styles.cardContent">
                    <div :class="styles.fieldGrid">
                        <div
                            v-for="field in contactFields"
                            :key="field.key"
                            :class="fieldGroupClass(field.fullWidth)"
                        >
                            <Label :for="field.key">{{
                                $t(field.label)
                            }}</Label>

                            <Input
                                v-if="field.kind === 'input'"
                                :id="field.key"
                                v-model="form[field.key]"
                                :name="field.key"
                                :type="field.type ?? 'text'"
                                :autocomplete="field.autocomplete"
                                :autocorrect="field.autocorrect"
                                :autocapitalize="field.autocapitalize"
                                :spellcheck="field.spellcheck"
                                :placeholder="
                                    field.placeholder
                                        ? $t(field.placeholder)
                                        : undefined
                                "
                                :aria-invalid="
                                    fieldError(field.key) ? 'true' : undefined
                                "
                                :aria-describedby="
                                    describeIds(field.key, false)
                                "
                                @input="clearFieldError(field.key)"
                            />

                            <textarea
                                v-else-if="field.kind === 'textarea'"
                                :id="field.key"
                                v-model="form[field.key]"
                                :name="field.key"
                                :autocomplete="field.autocomplete"
                                :maxlength="field.maxlength"
                                :placeholder="
                                    field.placeholder
                                        ? $t(field.placeholder)
                                        : undefined
                                "
                                :class="styles.textarea"
                                :aria-invalid="
                                    fieldError(field.key) ? 'true' : undefined
                                "
                                :aria-describedby="
                                    describeIds(field.key, false)
                                "
                                @input="clearFieldError(field.key)"
                            />

                            <InputError
                                :id="`${field.key}-error`"
                                :message="fieldError(field.key)"
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card :class="styles.card">
                <CardHeader :class="styles.cardHeader">
                    <CardTitle>{{ $t('Regional Preferences') }}</CardTitle>
                    <CardDescription>
                        {{
                            $t(
                                'Default timezone and reporting currency for your company.',
                            )
                        }}
                    </CardDescription>
                </CardHeader>

                <CardContent :class="styles.cardContent">
                    <div :class="styles.fieldGrid">
                        <div
                            v-for="field in regionalFields"
                            :key="field.key"
                            :class="fieldGroupClass(field.fullWidth)"
                        >
                            <Label :for="field.key">{{
                                $t(field.label)
                            }}</Label>

                            <Select
                                v-if="field.kind === 'select'"
                                v-model="form[field.key]"
                                :name="field.key"
                                @update:model-value="clearFieldError(field.key)"
                            >
                                <SelectTrigger
                                    :id="field.key"
                                    :class="styles.selectTrigger"
                                    :aria-invalid="
                                        fieldError(field.key)
                                            ? 'true'
                                            : undefined
                                    "
                                >
                                    <SelectValue
                                        :placeholder="
                                            field.placeholder
                                                ? $t(field.placeholder)
                                                : undefined
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="item in field.options"
                                        :key="item.value"
                                        :value="item.value"
                                    >
                                        {{ $t(item.label) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            <InputError
                                :id="`${field.key}-error`"
                                :message="fieldError(field.key)"
                            />
                        </div>
                    </div>
                </CardContent>

                <CardFooter :class="styles.cardFooter">
                    <div :class="styles.footerActions">
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            data-test="update-company-profile-button"
                        >
                            {{ $t('Save company profile') }}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="form.processing || !form.isDirty"
                            @click="resetForm"
                        >
                            {{ $t('Reset changes') }}
                        </Button>
                    </div>

                    <p
                        role="status"
                        aria-live="polite"
                        :class="styles.statusRegion"
                    >
                        <span v-if="form.recentlySuccessful">
                            {{ $t('Company profile saved.') }}
                        </span>
                    </p>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
