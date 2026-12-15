<?php

declare(strict_types=1);

return [
    'retention_periods' => [
        '30_days' => '30 jours / 1 mois',
        '2_months' => '2 mois',
        '6_months' => '6 mois',
        '1_year' => '1 an',
        '2_years' => '2 ans',
        '3_years' => '3 ans',
    ],
    'errors' => [
        'page_edit_requires_restore' => 'Restaurez cette page avant de la modifier.',
        'archive_not_verified' => 'L’archive de la page n’est pas encore vérifiée.',
        'only_failed_archives_retry' => 'Seules les archives de page en échec peuvent être relancées.',
        'deleted_page_unavailable' => 'La page supprimée associée à cette archive est indisponible.',
        'archive_unavailable' => 'Cette archive de page CMS est indisponible.',
        'archive_checksum_invalid' => 'La validation de la somme de contrôle de cette archive CMS a échoué.',
        'archive_password_missing' => 'Le déchiffrement des archives CMS n’est pas configuré.',
        'archive_open_failed' => 'L’archive de page CMS n’a pas pu être ouverte.',
        'archive_manifest_mismatch' => 'Le manifeste de l’archive CMS ne correspond pas à son enregistrement.',
        'original_page_id_in_use' => 'L’identifiant de page d’origine est déjà utilisé.',
        'page_slug_in_use' => 'Le slug de la page archivée est déjà utilisé.',
        'missing_translation' => 'L’archive de page ne contient pas une traduction obligatoire.',
        'invalid_media_metadata' => 'Les métadonnées média de l’archive de page sont invalides.',
        'missing_archive_entry' => 'L’archive de page CMS ne contient pas une entrée obligatoire.',
        'malformed_archive_entry' => 'Une entrée de l’archive de page CMS est mal formée.',
        'archived_media_open_failed' => 'Un fichier média CMS archivé n’a pas pu être ouvert.',
        'temporary_media_open_failed' => 'Un fichier média CMS temporaire n’a pas pu être ouvert.',
        'empty_archive_media' => 'Un fichier média CMS archivé est vide.',
    ],
];
