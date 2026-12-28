<?php

declare(strict_types=1);

return [
    'forms' => [
        'not_found' => 'Form tidak ditemukan.',
        'not_published' => 'Form tidak dipublikasikan atau revisi terbit tidak ada.',
        'submission_created' => 'Pengiriman dibuat.',
        'sending' => 'Mengirim...',
        'send' => 'Kirim',
        'success' => 'Pesan berhasil dikirim.',
        'error' => 'Gagal mengirim pesan. Coba lagi.',
    ],
    'retention_periods' => [
        '30_days' => '30 hari / 1 bulan',
        '2_months' => '2 bulan',
        '6_months' => '6 bulan',
        '1_year' => '1 tahun',
        '2_years' => '2 tahun',
        '3_years' => '3 tahun',
    ],
    'errors' => [
        'page_edit_requires_restore' => 'Pulihkan halaman ini sebelum mengeditnya.',
        'archive_not_verified' => 'Arsip halaman belum terverifikasi.',
        'only_failed_archives_retry' => 'Hanya arsip halaman yang gagal yang dapat dicoba ulang.',
        'deleted_page_unavailable' => 'Halaman terhapus untuk arsip ini tidak tersedia.',
        'archive_unavailable' => 'Arsip halaman CMS ini tidak tersedia.',
        'archive_checksum_invalid' => 'Validasi checksum arsip halaman CMS ini gagal.',
        'archive_password_missing' => 'Dekripsi arsip CMS belum dikonfigurasi.',
        'archive_open_failed' => 'Arsip halaman CMS tidak dapat dibuka.',
        'archive_manifest_mismatch' => 'Manifest arsip halaman CMS tidak cocok dengan datanya.',
        'original_page_id_in_use' => 'ID halaman asli sudah digunakan.',
        'page_slug_in_use' => 'Slug halaman yang diarsipkan sudah digunakan.',
        'missing_translation' => 'Arsip halaman tidak memiliki terjemahan wajib.',
        'invalid_media_metadata' => 'Metadata media dalam arsip halaman tidak valid.',
        'missing_archive_entry' => 'Arsip halaman CMS tidak memiliki entri wajib.',
        'malformed_archive_entry' => 'Entri arsip halaman CMS tidak valid.',
        'archived_media_open_failed' => 'File media CMS dalam arsip tidak dapat dibuka.',
        'temporary_media_open_failed' => 'File media CMS sementara tidak dapat dibuka.',
        'empty_archive_media' => 'File media CMS dalam arsip kosong.',
    ],
];
