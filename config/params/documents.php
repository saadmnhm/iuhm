<?php

return [
    'module' => 'documents',
    'label' => 'Documents & Téléversements',
    'categories' => [
        'upload' => [
            'label' => 'Limites de téléversement (Ko)',
            'parameters' => [
                'image_max_kb' => ['label' => 'Images (Ko)', 'description' => 'Taille maximale des images de contenu (articles, logos…).', 'type' => 'integer', 'value' => 2048, 'default' => 2048, 'min' => 64, 'max' => 204800],
                'profile_max_kb' => ['label' => 'Photos de profil (Ko)', 'description' => 'Taille maximale des photos de profil et photos RH.', 'type' => 'integer', 'value' => 5120, 'default' => 5120, 'min' => 64, 'max' => 204800],
                'attachment_max_kb' => ['label' => 'Justificatifs & pièces jointes (Ko)', 'description' => 'Taille maximale des justificatifs finance et photos matériel.', 'type' => 'integer', 'value' => 10240, 'default' => 10240, 'min' => 64, 'max' => 512000],
                'publication_max_kb' => ['label' => 'Livrables publiés (Ko)', 'description' => 'Taille maximale des fichiers de publications.', 'type' => 'integer', 'value' => 102400, 'default' => 102400, 'min' => 64, 'max' => 1024000],
                'media_max_kb' => ['label' => 'Bibliothèque média (Ko)', 'description' => 'Taille maximale des fichiers de la médiathèque.', 'type' => 'integer', 'value' => 51200, 'default' => 51200, 'min' => 64, 'max' => 1024000],
                'dynamic_form_max_bytes' => ['label' => 'Champs fichiers formulaires (octets)', 'description' => 'Taille maximale (en octets) des fichiers des formulaires dynamiques.', 'type' => 'integer', 'value' => 10485760, 'default' => 10485760, 'min' => 1024, 'max' => 1073741824],
            ],
        ],
    ],
];
