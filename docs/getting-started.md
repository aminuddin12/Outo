---
title: 'Getting Started'
description: 'Panduan integrasi API CMS Outo — autentikasi, rate limiting, dan struktur respons.'
sources:
  - composer.json
  - routes/api.php
---

# Getting Started

API CMS Outo menyediakan antarmuka HTTP REST untuk integrasi konten, form submission, dan operasi CMS. Ikuti autentikasi serta bentuk respons yang didokumentasikan untuk setiap endpoint; endpoint legacy belum semuanya memakai response envelope yang sama.

## Base URL

Semua endpoint API tersedia di bawah prefix:

```
GET|POST|PATCH|DELETE /api/v1/{domain}/{resource}
```

## Autentikasi

Gunakan metode yang diwajibkan oleh endpoint:

| Metode | Digunakan untuk | Header |
| --- | --- | --- |
| **Session (Web)** | Panel admin / CMS internal | Cookie + CSRF token |
| **API Platform Keys** | API konten published untuk integrasi server-to-server | `X-Public-Key` + `X-Secret-Key` |
| **Sanctum Bearer Token** | Hanya endpoint yang secara eksplisit memakai autentikasi Sanctum | `Authorization: Bearer {token}` |

Public Key tidak dapat dipakai sendiri. Secret Key harus disimpan di server integrator dan tidak boleh dikirim dari browser.

## Rate Limiting

Beberapa endpoint publik dilindungi rate limiter untuk mencegah penyalahgunaan:

| Endpoint | Limit | Kunci |
| --- | --- | --- |
| `POST /api/v1/auth/login` | 5 / menit | IP |
| `POST /api/v1/auth/register` | 5 / menit | IP |
| `POST /api/v1/public/telemetry` | 5 / menit | IP |
| `POST /api/v1/public/telemetry/batch` | 5 / menit | IP |
| `POST /api/v1/public/forms/{form}/submissions` | 10 / menit | IP |

Melebihi limit akan merespons **HTTP 429 Too Many Requests**.

## Struktur Respons

Bentuk respons tetap dapat berbeda pada endpoint legacy. Endpoint yang memakai shared `ApiResponse` wrapper menggunakan bentuk berikut:

```json
{
  "success": true,
  "message": "Operasi berhasil.",
  "data": { "...": "payload endpoint" },
  "errors": null,
  "meta": {
    "timestamp": "2026-12-26T00:00:00.000000Z"
  }
}
```

Error dari wrapper tersebut menggunakan `success: false`, `data: null`, detail validasi pada `errors`, serta timestamp pada `meta`:

```json
{
  "success": false,
  "message": "Validasi gagal.",
  "data": null,
  "errors": {
    "field": ["Nilai tidak valid."]
  },
  "meta": {
    "timestamp": "2026-12-26T00:00:00.000000Z"
  }
}
```

Untuk endpoint daftar yang memakai wrapper, metadata pagination berada pada `meta.pagination`:

```json
{
  "data": [{ "...": "item" }],
  "meta": {
    "timestamp": "2026-12-26T00:00:00.000000Z",
    "pagination": {
      "current_page": 1,
      "per_page": 25,
      "total": 100,
      "last_page": 4
    }
  }
}
```

Parameter pagination: `?page=2&per_page=50`.

## Tanggal dan Waktu

Timestamp API menggunakan format **ISO 8601**. Endpoint dapat mengembalikannya dalam UTC, misalnya:

```
2026-12-26T00:00:00.000000Z
```

## Error Handling

| Status | Arti |
| --- | --- |
| `200` | Berhasil |
| `201` | Berhasil dibuat |
| `400` | Request tidak valid |
| `401` | Tidak terautentikasi |
| `403` | Tidak diizinkan (permission) |
| `404` | Tidak ditemukan |
| `422` | Validasi gagal |
| `429` | Terlampaui rate limit |
| `500` | Kesalahan server internal |
