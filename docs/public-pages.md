---
title: 'Public Pages API'
description: 'Endpoint untuk membaca halaman CMS yang sudah dipublikasikan melalui integrasi publik.'
sources:
  - routes/API/v1/content.php
  - app/Http/Controllers/Api/v1/Public/PublishedContentController.php
---

# Public Pages API

Endpoint publik untuk membaca halaman CMS yang statusnya **published**. Cocok untuk integrasi website publik, aplikasi mobile, atau platform API eksternal.

## Endpoint

```
GET /api/v1/public/pages/{slug}
```

### Parameter Path

| Parameter | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `slug` | string | Ya | Slug halaman (misal: `home`, `services`, `contact`) |

### Header

| Header | Wajib | Keterangan |
| --- | --- | --- |
| `X-Public-Key` | Ya | Public key platform integrator |
| `X-Secret-Key` | Ya | Secret key platform integrator; hanya dikirim server-to-server, tidak pernah dari browser |
| `Accept-Language` | Tidak | Locale yang diinginkan (misal: `id-ID`, `en-US`) |

Pasangan `X-Public-Key` dan `X-Secret-Key` wajib digunakan bersama. Endpoint ini memakai API Platform Key; header Bearer Sanctum tidak diwajibkan pada route ini.

### Contoh Request

```bash
curl -X GET "https://outo.test/api/v1/public/pages/home" \
  -H "X-Public-Key: {public_key}" \
  -H "X-Secret-Key: {secret_key}" \
  -H "Accept-Language: id-ID"
```

### Contoh Respons (200)

```json
{
  "success": true,
  "message": "Published content retrieved.",
  "data": {
    "schema_version": 1,
    "page": {
      "slug": "home",
      "locale": "id-ID",
      "title": "Outo — Platform Digital Modern",
      "description": "...",
      "seo": {
        "title": "...",
        "description": "...",
        "keywords": "...",
        "canonical_url": null,
        "robots": "index,follow",
        "og_title": "...",
        "og_description": "...",
        "og_image": null,
        "structured_data": null
      },
      "published_at": "2026-12-19T00:00:00.000000Z",
      "updated_at": "2026-12-19T00:00:00.000000Z"
    },
    "sections": [
      { "key": "hero-main", "type": "hero", "payload": { "heading": "..." } }
    ],
    "tags": ["company"],
    "media": [
      { "collection": "og_image", "url": "https://outo.test/storage/hero.webp", "mime_type": "image/webp", "size": 1024, "alt": "Hero" }
    ]
  },
  "errors": null,
  "meta": {
    "timestamp": "2026-12-26T00:00:00.000000Z",
    "schema_version": 1,
    "presentation_revision": 1,
    "content_revision": 1,
    "locale": "id-ID",
    "fallback_locale": "en-US",
    "presentation": {
      "theme": {},
      "layout": {},
      "navigation": {},
      "content": {},
      "motion": {},
      "accessibility": {}
    },
    "content": {
      "slug": "home",
      "title": "Outo — Platform Digital Modern",
      "description": "...",
      "seo": {},
      "tags": ["company"],
      "sections": []
    }
  }
}
```

### Header Respons

| Header | Nilai |
| --- | --- |
| `Content-Language` | Locale yang digunakan |
| `Vary` | `Accept-Language` |
| `Cache-Control` | `private, max-age=60` |

### Error

- `404`: halaman tidak ditemukan atau belum dipublish. Controller mengembalikan shared response envelope.
- `401` dan `403`: API Platform credentials tidak ada/invalid, atau scope `cms.content.read` tidak diizinkan.
- `429`: trafik diblokir oleh rate/security guard. Respons untuk error middleware masih bergantung pada middleware yang menghasilkan error.
