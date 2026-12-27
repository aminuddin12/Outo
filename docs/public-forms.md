---
title: 'Public Form API'
description: 'Endpoint untuk submit form CMS dari halaman publik, dengan CAPTCHA, idempotency, dan PII protection.'
sources:
  - routes/api.php
  - app/Http/Controllers/Api/v1/Public/PublicFormController.php
  - app/Http/Controllers/Api/v1/Public/PublicFormSubmissionController.php
---

# Public Form API

Endpoint publik untuk visitor membaca schema form yang sudah dipublikasikan dan mengirim submission. Route memakai public traffic guard dan rate limit; route ini tidak memakai API Platform Key.

## Endpoint

```
GET  /api/v1/public/forms/{form}
POST /api/v1/public/forms/{form}/submissions
```

Parameter `form` adalah slug form, misalnya `contact-form`.

## 1. Mendapatkan Schema Form (GET)

Mengembalikan definisi field serta aturan validasi yang boleh dirender oleh frontend.

```
GET /api/v1/public/forms/{form}
```

### Rate Limit

Route schema memakai limiter publik `api-sensitive`: maksimal **5 request per menit per IP**.

### Contoh Respons (200)

```json
{
  "data": {
    "form_id": 1,
    "form_slug": "contact-form",
    "form_name": "Contact Form",
    "revision_number": 1,
    "consent_wording": "Kami menghormati privasi Anda.",
    "consent_version": "1.0",
    "spam_policy": "none",
    "retention_period": "1_year",
    "pii_fields": ["email", "phone"],
    "searchable_fields": ["name"],
    "fields": [
      {
        "field_key": "name",
        "field_type": "text",
        "label": { "en": "Name", "id": "Nama" },
        "validation_rules": ["required", "string", "max:255"],
        "is_required": true,
        "is_pii": false,
        "is_searchable": true,
        "sort_order": 1,
        "options": null
      },
      {
        "field_key": "email",
        "field_type": "email",
        "label": { "en": "Email Address" },
        "validation_rules": ["required", "email"],
        "is_required": true,
        "is_pii": true,
        "is_searchable": false,
        "sort_order": 2,
        "options": null
      }
    ]
  }
}
```

## 2. Submit Form (POST)

```
POST /api/v1/public/forms/{form}/submissions
```

Maksimal **10 request per menit per IP**. Kirim JSON jika tidak ada file; gunakan `multipart/form-data` untuk upload.

### Body Request

| Field | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `submission_token` | string | Tidak | Token idempotency; otomatis dibuat jika kosong |
| `field_data` | object | Tidak | Data field non-PII |
| `pii_data` | object | Tidak | Data PII yang dienkripsi saat disimpan |
| `consent_version` | string | Tidak | Versi consent yang disetujui |
| `consent_given_at` | datetime | Tidak | Waktu consent diberikan |
| `files[]` | file | Tidak | File upload, maksimal 10 MB per file |
| `captcha_token` | string | Kondisional | Wajib jika CAPTCHA aktif |

### Contoh Request

```bash
curl -X POST "https://outo.test/api/v1/public/forms/contact-form/submissions" \
  -H "Content-Type: application/json" \
  -d '{
    "field_data": { "name": "John Doe", "message": "Halo" },
    "pii_data": { "email": "john@example.com", "phone": "08123456789" },
    "consent_version": "1.0",
    "consent_given_at": "2026-12-20T02:00:00+00:00"
  }'
```

### Contoh Respons (201)

```json
{
  "message": "Submission created.",
  "data": {
    "id": 1,
    "submission_token": "a1b2c3d4-e5f6-7890-abcd-ef1234567890",
    "field_data": { "name": "John Doe", "message": "Halo" },
    "ip_hash": "sha256-hashed-ip",
    "consent_version": "1.0",
    "consent_given_at": "2026-12-20T02:00:00+00:00",
    "status": "submitted",
    "submitted_at": "2026-12-20T02:00:00+00:00",
    "media": []
  }
}
```

### Error

| Status | Kondisi |
| --- | --- |
| `404` | Form tidak ditemukan atau belum dipublikasikan |
| `422` | Field/CAPTCHA tidak valid atau submission token duplikat |
| `429` | Terlampaui rate limit |

## Keamanan

- **PII** (email, phone, dll.) dienkripsi saat disimpan dan tidak dikembalikan dalam response submission.
- **IP address** disimpan sebagai hash, bukan alamat asli.
- **Hash IP** diredaksi setelah 30 hari.
- **Submission** dipurge setelah retention period form yang berlaku.
