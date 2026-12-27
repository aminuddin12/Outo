---
title: Introduction
description: 'Dokumentasi integrasi API CMS Outo.'
sources: ["composer.json"]
---

# Outo CMS API Documentation

Selamat datang di dokumentasi integrasi API CMS Outo. Dokumen ini mencakup endpoint publik untuk halaman CMS, form submission, dan manajemen backlink.

## Ringkasan Endpoint

| Domain | Endpoint Utama | Akses |
|--------|----------------|-------|
| **Public Pages** | `GET /api/v1/public/pages/{slug}` | Public + API Platform Key |
| **Public Forms** | `GET/POST /api/v1/public/forms/{form}` | Public + Rate Limit + CAPTCHA |
| **Backlinks** | `GET|POST|PATCH|DELETE /api/v1/cms/backlinks` | Admin + Permission |

## Navigasi Dokumen

- [Getting Started](./getting-started) — Autentikasi, rate limiting, struktur respons
- [Public Pages API](./public-pages) — Membaca halaman yang sudah dipublish
- [Public Form API](./public-forms) — Submit form dengan CAPTCHA dan PII protection
- [Backlink Management API](./backlinks) — Manajemen backlink SEO untuk admin

## Pembaruan Terkini

- `2026-12-20` — Ditambahkan dokumentasi lengkap untuk API publik (pages, forms, backlinks)
- `2026-12-20` — Integrasi Laravel Sanctum untuk token-based authentication
- `2026-12-20` — CAPTCHA (reCAPTCHA / hCaptcha) dan Google Tag Manager support
