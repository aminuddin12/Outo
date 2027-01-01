export type SelectOption = {
    value: string;
    label: string;
};

export type LegalDocumentData = {
    id: number;
    document_type: string;
    file_name: string;
    mime_type: string;
    size: number;
    valid_until: string | null;
    verification_status: string;
    uploaded_at: string | null;
};

export type DomainDnsRecordData = {
    id: number;
    record_type: string;
    host: string;
    value: string;
    status: string;
    last_verified_at: string | null;
};

export type CompanyPageOption = {
    id: number;
    title: string;
};

export type CompanyProfileData = {
    is_configured: boolean;
    company_name: string;
    short_display_name: string;
    legal_name: string;
    tagline: string;
    founded_year: number | null;
    website: string;
    industry: string;
    company_size: string;
    registration_number: string;
    tax_id: string;
    tax_status_pkp: string;
    tax_pkp_date: string | null;
    legal_entity_type: string;
    deed_number: string;
    deed_date: string | null;
    authorized_representative: string;
    representative_title: string;
    legal_address: string;
    legal_address_same_as_office: boolean;
    license_code: string;
    license_expiry: string | null;
    privacy_policy_page_id: string;
    terms_page_id: string;
    cookie_policy_page_id: string;
    primary_subdomain: string;
    custom_domain: string;
    force_https: boolean;
    www_redirect: string;
    canonical_base_url: string;
    alias_redirects_301: string[];
    subdomain_access_status: string;
    short_summary: string;
    organization_type_schemaorg: string;
    status: string;
    email: string;
    phone: string;
    address: string;
    city: string;
    state: string;
    postal_code: string;
    country: string;
    timezone: string;
    currency: string;
    description: string;
    logo_url: string | null;
    legal_documents: LegalDocumentData[];
    domain_dns_records: DomainDnsRecordData[];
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
    pages?: CompanyPageOption[];
};
