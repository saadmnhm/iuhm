<?php

/**
 * Catalogue of platform notification events.
 *
 * Each event can be enabled/disabled independently per channel:
 *   - in_app   : notification inside the admin / candidate application
 *   - mail     : e-mail to administrators and configured notification addresses
 *   - whatsapp : WhatsApp message sent to the beneficiary (candidate events)
 *
 * "permission" restricts which administrators receive the admin notification
 * (module + action checked through Role::canAccessAction()).
 * "mail_all_addresses" forces every active configured e-mail address to
 * receive the event, regardless of its per-event subscription.
 */
return [
    'events' => [
        'candidat.registered' => [
            'label' => 'Nouveau candidat',
            'description' => 'Lorsqu\'un candidat effectue une nouvelle inscription.',
            'icon' => 'ri-user-add-line',
            'level' => 'info',
            'audience' => 'admins',
            'permission' => ['module' => 'candidats', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => false,
        ],
        'form.submitted' => [
            'label' => 'Nouveau formulaire soumis',
            'description' => 'Lorsqu\'un bénéficiaire termine et soumet un formulaire.',
            'icon' => 'ri-file-upload-line',
            'level' => 'info',
            'audience' => 'admins',
            'permission' => ['module' => 'formulaires', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => true,
        ],
        'form.pending' => [
            'label' => 'Formulaire en attente de validation',
            'description' => 'Lorsqu\'un formulaire nécessite une intervention administrative.',
            'icon' => 'ri-time-line',
            'level' => 'warning',
            'audience' => 'admins',
            'permission' => ['module' => 'formulaires', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => false, 'whatsapp' => false],
            'mail_all_addresses' => true,
        ],
        'form.approved' => [
            'label' => 'Formulaire approuvé',
            'description' => 'Lorsqu\'un administrateur valide un formulaire.',
            'icon' => 'ri-checkbox-circle-line',
            'level' => 'success',
            'audience' => 'both',
            'permission' => ['module' => 'formulaires', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => false,
            'candidate_defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
        ],
        'form.rejected' => [
            'label' => 'Formulaire refusé',
            'description' => 'Lorsqu\'un administrateur refuse un formulaire.',
            'icon' => 'ri-close-circle-line',
            'level' => 'danger',
            'audience' => 'both',
            'permission' => ['module' => 'formulaires', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => false,
            'candidate_defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
        ],
        'document.uploaded' => [
            'label' => 'Nouveau document déposé',
            'description' => 'Lorsqu\'un candidat ajoute un CV, une CIN ou une autre pièce justificative.',
            'icon' => 'ri-attachment-line',
            'level' => 'info',
            'audience' => 'admins',
            'permission' => ['module' => 'candidats', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => false,
        ],
        'step.completed' => [
            'label' => 'Nouvelle étape terminée',
            'description' => 'Lorsqu\'un bénéficiaire termine une étape de son parcours.',
            'icon' => 'ri-flag-line',
            'level' => 'info',
            'audience' => 'admins',
            'permission' => ['module' => 'candidats', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => false, 'whatsapp' => false],
            'mail_all_addresses' => false,
        ],
        'request.new' => [
            'label' => 'Nouvelle demande ou modification',
            'description' => 'Lorsqu\'une action nécessite l\'intervention d\'un administrateur.',
            'icon' => 'ri-mail-send-line',
            'level' => 'warning',
            'audience' => 'admins',
            'permission' => ['module' => 'candidats', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => false,
        ],
        'profile.validated' => [
            'label' => 'Profil validé (entretien de positionnement)',
            'description' => 'Lorsque l\'équipe valide le profil d\'un candidat après l\'entretien et débloque le bilan de compétences.',
            'icon' => 'ri-user-follow-line',
            'level' => 'success',
            'audience' => 'both',
            'permission' => ['module' => 'all_submissions', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => false,
            'candidate_defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => true],
        ],
        'profile.rejected' => [
            'label' => 'Profil refusé (entretien de positionnement)',
            'description' => 'Lorsque l\'équipe refuse le profil d\'un candidat à l\'issue de l\'entretien de positionnement.',
            'icon' => 'ri-user-unfollow-line',
            'level' => 'danger',
            'audience' => 'both',
            'permission' => ['module' => 'all_submissions', 'action' => 'view'],
            'defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
            'mail_all_addresses' => false,
            'candidate_defaults' => ['in_app' => true, 'mail' => true, 'whatsapp' => false],
        ],
    ],
];
