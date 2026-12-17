<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Formulaire — {{ $submission->form->title ?? 'Sans titre' }}</title>
    @include('admin.exports.partials.styles')
</head>
<body>
    @include('admin.exports.partials.submission-content', ['submission' => $submission])
</body>
</html>
