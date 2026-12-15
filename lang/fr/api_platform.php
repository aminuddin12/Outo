<?php

declare(strict_types=1);

return [
    'secret_shown_once' => 'Copiez cette clé secrète dans l’environnement de la plateforme cliente maintenant. Elle ne pourra plus être consultée.',
    'errors' => [
        'credentials_required' => 'La clé publique et la clé secrète sont toutes deux requises.',
        'credentials_invalid' => 'Les identifiants API sont invalides, expirés ou révoqués.',
        'scope_denied' => 'La plateforme API n’est pas autorisée à accéder à ce contenu.',
        'rate_limited' => 'La limite de requêtes de la plateforme API est atteinte.',
        'content_not_found' => 'Le contenu publié est introuvable.',
        'revoked_cannot_rotate' => 'Une plateforme API révoquée ne peut pas renouveler sa clé secrète.',
        'expired_cannot_rotate' => 'Une plateforme API expirée ne peut pas renouveler sa clé secrète.',
    ],
];
