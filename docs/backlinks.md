---
title: Backlink Management API
description: 'Endpoint admin untuk mengelola backlink SEO (source, target, status, klik).'
sources: ["routes/API/v1/cms.php", "app/Http/Controllers/Api/v1/Cms/BacklinkController.php"]
---

# Backlink Management API

Endpoint admin untuk mengelola daftar backlink internal dan eksternal yang dipakai untuk SEO. Akses terbatas pada pengguna dengan izin `cms.backlinks.manage`.

## Endpoint

| Method | Endpoint | Keterangan |
|--------|----------|------------|
| `GET` | `/api/v1/cms/backlinks` | Daftar backlink (dipaginasi) |
| `POST` | `/api/v1/cms/backlinks` | Buat backlink baru |
| `GET` | `/api/v1/cms/backlinks/{backlink}` | Detail satu backlink |
| `PATCH` | `/api/v1/cms/backlinks/{backlink}` | Perbarui backlink |
| `DELETE` | `/api/v1/cms/backlinks/{backlink}` | Hapus backlink |

## Autentikasi

Semua endpoint memerlukan autentikasi dan izin `cms.backlinks.manage`:

```
Authorization: Bearer {sanctum-token}
```

## Contoh Request — Buat Backlink (POST)

```bash
curl -X POST "https://outo.test/api/v1/cms/backlinks" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "source_url": "/services",
    "target_url": "https://partner.example.com",
    "anchor_text": "Partner Kami",
    "status": "active",
    "clicks": 0
  }'
```

### Contoh Respons (201)

```json
{
  "message": "Backlink created.",
  "data": {
    "id": 1,
    "source_url": "/services",
    "target_url": "https://partner.example.com",
    "anchor_text": "Partner Kami",
    "status": "active",
    "clicks": 0,
    "last_checked_at": null,
    "created_by": 1,
    "creator": { "id": 1, "name": "Admin Outo", "email": "admin@outo.test" },
    "created_at": "2026-12-20T02:00:00+00:00",
    "updated_at": "2026-12-20T02:00:00+00:00"
  }
}
```

## Status Backlink

| Nilai | Arti |
|-------|------|
| `active` | Backlink aktif dan terverifikasi |
| `inactive` | Backlink tidak aktif |
| `broken` | Backlink tidak dapat diakses |

## Parameter Query (Index)

| Parameter | Tipe | Keterangan |
|-----------|------|------------|
| `status` | string | Filter berdasarkan status (`active`, `inactive`, `broken`) |
| `page` | integer | Halaman pagination |
| `per_page` | integer | Jumlah item per halaman (default 25) |
