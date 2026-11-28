export type SelectOption = {
    value: string;
    label: string;
};

export type CompanyProfileData = {
    is_configured: boolean;
    company_name: string;
    legal_name: string;
    industry: string;
    company_size: string;
    registration_number: string;
    tax_id: string;
    email: string;
    phone: string;
    website: string;
    address: string;
    city: string;
    state: string;
    postal_code: string;
    country: string;
    timezone: string;
    currency: string;
    description: string;
    logo_url: string | null;
    updated_at: string | null;
};

export type CompanyProfileOptions = {
    industries: SelectOption[];
    companySizes: SelectOption[];
    currencies: SelectOption[];
    timezones: SelectOption[];
};

export type CompanyProfilePageProps = {
    companyProfile: CompanyProfileData;
    options: CompanyProfileOptions;
};
