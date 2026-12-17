<?php

return [
    'module' => 'students',
    'label' => 'Bénéficiaires & Programmes',
    'categories' => [
        'workflow' => [
            'label' => 'Workflow des soumissions',
            'parameters' => [
                'locked_statuses' => ['label' => 'Statuts verrouillés', 'description' => 'Statuts de soumission qui verrouillent le formulaire côté candidat.', 'type' => 'array', 'value' => ['submitted', 'in_review', 'approved'], 'default' => ['submitted', 'in_review', 'approved']],
                'unlock_on_status' => ['label' => 'Statut de déblocage par défaut', 'description' => 'Statut requis par défaut pour débloquer le formulaire suivant d\'un programme.', 'type' => 'select', 'value' => 'approved', 'default' => 'approved', 'options' => ['submitted' => 'Soumis', 'in_review' => 'En révision', 'approved' => 'Approuvé', 'rejected' => 'Rejeté']],
                'require_positioning_interview' => ['label' => 'Validation obligatoire avant le premier formulaire', 'description' => 'Active l\'étape obligatoire d\'entretien de positionnement et de validation par l\'équipe avant l\'accès au premier formulaire. Désactivé : le candidat accède directement au premier formulaire après acceptation des conditions.', 'type' => 'boolean', 'value' => true, 'default' => true],
            ],
        ],
        'formation_review' => [
            'label' => 'Avis de formation',
            'parameters' => [
                'min_rating' => ['label' => 'Note minimale', 'description' => 'Note minimale sur 5 pour l\'avis de formation.', 'type' => 'integer', 'value' => 1, 'default' => 1, 'min' => 0, 'max' => 5],
                'max_rating' => ['label' => 'Note maximale', 'description' => 'Note maximale sur 5 pour l\'avis de formation.', 'type' => 'integer', 'value' => 5, 'default' => 5, 'min' => 1, 'max' => 10],
                'max_answers' => ['label' => 'Réponses quiz max.', 'description' => 'Nombre maximal de réponses au questionnaire de formation.', 'type' => 'integer', 'value' => 3, 'default' => 3, 'min' => 1, 'max' => 50],
                'feedback_max_length' => ['label' => 'Commentaire max. (caractères)', 'description' => 'Longueur maximale du commentaire associé à l\'avis.', 'type' => 'integer', 'value' => 3000, 'default' => 3000, 'min' => 50, 'max' => 20000],
            ],
        ],
        'candidat' => [
            'label' => 'Fiches bénéficiaires',
            'parameters' => [
                'recent_logs_limit' => ['label' => 'Logs récents affichés', 'description' => 'Nombre de logs d\'audit récents affichés sur la fiche bénéficiaire.', 'type' => 'integer', 'value' => 25, 'default' => 25, 'min' => 1, 'max' => 200],
            ],
        ],
    ],
];
