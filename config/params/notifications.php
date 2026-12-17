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
        'workflow' => [
            'label' => 'Workflow des formulaires',
            'parameters' => [
                'submission_email' => ['label' => 'E-mail de réception (Espace Zettat)', 'description' => 'Boîte e-mail qui reçoit une notification à chaque soumission de formulaire.', 'type' => 'string', 'value' => 'contact@iuhm.org', 'default' => 'contact@iuhm.org', 'max_length' => 255],
                'notify_on_submit' => ['label' => 'Notifier à la soumission', 'description' => 'Envoie un e-mail à l\'équipe lorsqu\'un formulaire est soumis.', 'type' => 'boolean', 'value' => true, 'default' => true],
                'whatsapp_on_approval' => ['label' => 'WhatsApp à la validation', 'description' => 'Envoie un message WhatsApp au bénéficiaire lorsque son formulaire est validé.', 'type' => 'boolean', 'value' => true, 'default' => true],
            ],
        ],
        'whatsapp' => [
            'label' => 'WhatsApp (Meta Cloud API)',
            'parameters' => [
                'enabled' => ['label' => 'WhatsApp activé', 'description' => 'Active l\'envoi réel via Meta Cloud API. Désactivé, les messages sont uniquement journalisés.', 'type' => 'boolean', 'value' => false, 'default' => false],
                'phone_number_id' => ['label' => 'Phone Number ID', 'description' => 'Identifiant du numéro WhatsApp Business (Meta Cloud API).', 'type' => 'string', 'value' => '', 'default' => '', 'max_length' => 64],
                'access_token' => ['label' => 'Jeton d\'accès', 'description' => 'Jeton permanent de l\'application Meta WhatsApp.', 'type' => 'string', 'value' => '', 'default' => '', 'max_length' => 1024],
                'api_version' => ['label' => 'Version API Graph', 'description' => 'Version de l\'API Graph utilisée pour l\'envoi.', 'type' => 'string', 'value' => 'v20.0', 'default' => 'v20.0', 'max_length' => 16],
                'template_name' => ['label' => 'Modèle WhatsApp (optionnel)', 'description' => 'Nom du modèle validé par Meta. Vide = message texte simple.', 'type' => 'string', 'value' => '', 'default' => '', 'max_length' => 128],
                'template_language' => ['label' => 'Langue du modèle', 'description' => 'Code langue du modèle WhatsApp (fr, ar, en...).', 'type' => 'string', 'value' => 'fr', 'default' => 'fr', 'max_length' => 10],
                'default_country_code' => ['label' => 'Indicatif pays par défaut', 'description' => 'Indicatif ajouté aux numéros locaux (ex. 212 pour le Maroc).', 'type' => 'string', 'value' => '212', 'default' => '212', 'max_length' => 6],
            ],
        ],
    ],
];
