<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nouvelle soumission de formulaire</title>
</head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f4f8;padding:40px 0;">
  <tr>
    <td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">

        <tr>
          <td style="background:linear-gradient(135deg,#648454 0%,#8baf74 100%);padding:40px 48px;text-align:center;">
            <div style="display:inline-block;background:rgba(255,255,255,0.2);border-radius:50%;padding:14px;margin-bottom:16px;">
              <span style="font-size:32px;">📄</span>
            </div>
            <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:700;letter-spacing:-0.5px;">
              Nouvelle soumission de formulaire
            </h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">
              Espace Zettat — IUHM
            </p>
          </td>
        </tr>

        <tr>
          <td style="padding:40px 48px 24px;">
            <p style="margin:0 0 20px;font-size:16px;color:#1a202c;line-height:1.6;">
              Un bénéficiaire vient de soumettre un formulaire. Vous pouvez le consulter et le valider depuis l'administration.
            </p>

            <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-bottom:28px;">
              <tr>
                <td style="padding:12px 16px;background:#f7fafc;font-size:13px;color:#718096;width:38%;">Formulaire</td>
                <td style="padding:12px 16px;font-size:14px;color:#1a202c;font-weight:600;">{{ $formTitle }}</td>
              </tr>
              @if($projectTitle)
              <tr>
                <td style="padding:12px 16px;background:#f7fafc;font-size:13px;color:#718096;border-top:1px solid #e2e8f0;">Programme</td>
                <td style="padding:12px 16px;font-size:14px;color:#1a202c;border-top:1px solid #e2e8f0;">{{ $projectTitle }}</td>
              </tr>
              @endif
              <tr>
                <td style="padding:12px 16px;background:#f7fafc;font-size:13px;color:#718096;border-top:1px solid #e2e8f0;">Bénéficiaire</td>
                <td style="padding:12px 16px;font-size:14px;color:#1a202c;border-top:1px solid #e2e8f0;">{{ $candidatName !== '' ? $candidatName : 'Non renseigné' }}</td>
              </tr>
              @if($candidatMatricule)
              <tr>
                <td style="padding:12px 16px;background:#f7fafc;font-size:13px;color:#718096;border-top:1px solid #e2e8f0;">Matricule</td>
                <td style="padding:12px 16px;font-size:14px;color:#1a202c;border-top:1px solid #e2e8f0;">{{ $candidatMatricule }}</td>
              </tr>
              @endif
              @if($candidatEmail)
              <tr>
                <td style="padding:12px 16px;background:#f7fafc;font-size:13px;color:#718096;border-top:1px solid #e2e8f0;">E-mail</td>
                <td style="padding:12px 16px;font-size:14px;color:#1a202c;border-top:1px solid #e2e8f0;">{{ $candidatEmail }}</td>
              </tr>
              @endif
              @if($candidatPhone)
              <tr>
                <td style="padding:12px 16px;background:#f7fafc;font-size:13px;color:#718096;border-top:1px solid #e2e8f0;">Téléphone</td>
                <td style="padding:12px 16px;font-size:14px;color:#1a202c;border-top:1px solid #e2e8f0;">{{ $candidatPhone }}</td>
              </tr>
              @endif
              <tr>
                <td style="padding:12px 16px;background:#f7fafc;font-size:13px;color:#718096;border-top:1px solid #e2e8f0;">Date de soumission</td>
                <td style="padding:12px 16px;font-size:14px;color:#1a202c;border-top:1px solid #e2e8f0;">{{ $submittedAtLabel }}</td>
              </tr>
            </table>

            @if($adminUrl)
            <div style="text-align:center;margin-bottom:8px;">
              <a href="{{ $adminUrl }}"
                 style="display:inline-block;background:linear-gradient(135deg,#648454,#8baf74);color:#ffffff;text-decoration:none;padding:14px 34px;border-radius:30px;font-size:15px;font-weight:700;letter-spacing:0.4px;">
                Ouvrir dans l'administration
              </a>
            </div>
            @endif
          </td>
        </tr>

        <tr>
          <td style="background:#f7fafc;padding:24px 48px;text-align:center;border-top:1px solid #e2e8f0;">
            <p style="margin:0;font-size:13px;color:#718096;">
              © {{ date('Y') }} <strong style="color:#648454;">IUHM</strong> — Initiative Urbaine Hors des Murs
            </p>
            <p style="margin:8px 0 0;font-size:12px;color:#a0aec0;">
              Casablanca, Maroc
            </p>
          </td>
        </tr>

      </table>
    </td>
  </tr>
</table>
</body>
</html>
