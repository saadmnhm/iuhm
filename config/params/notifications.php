<?php

return [
    'module' => 'notifications',
    'label' => 'Notifications & Auth',
    'categories' => [
        'auth' => [
            'label' => 'Expiration des liens',
            'parameters' => [
                'password_reset_expire_minutes' => ['label' => 'Réinitialisation mot de passe (min)', 'description' => 'Durée de validité du lien de réinitialisation candidat.', 'type' => 'integer', 'value' => 60, 'default' => 60, 'min' => 1, 'max' => 1440],
                'verification_expire_minutes' => ['label' => 'Vérification e-mail (min)', 'description' => 'Durée de validité du lien de vérification de l\'e-mail candidat.', 'type' => 'integer', 'value' => 60, 'default' => 60, 'min' => 1, 'max' => 1440],
                'verification_resend_throttle' => ['label' => 'Renvoi vérification (req/min)', 'description' => 'Limite de renvoi du lien de vérification par minute.', 'type' => 'integer', 'value' => 6, 'default' => 6, 'min' => 1, 'max' => 100],
            ],
        ],
        'broadcast' => [
            'label' => 'Diffusion',
            'parameters' => [
                'candidate_limit' => ['label' => 'Destinataires listés max.', 'description' => 'Nombre maximal de candidats listés comme destinataires d\'une diffusion.', 'type' => 'integer', 'value' => 50, 'default' => 50, 'min' => 1, 'max' => 5000],
            ],
        ],
    ],
];
