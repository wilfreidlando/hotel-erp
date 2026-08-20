<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche individuelle de police — {{ $guest_name ?? '—' }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11pt;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }
        .page {
            width: 210mm;
            min-height: 297mm;
            padding: 18mm 18mm 22mm 18mm;
            margin: 0 auto;
            background: white;
        }
        header {
            border-bottom: 2px solid #1f2937;
            padding-bottom: 12px;
            margin-bottom: 24px;
        }
        h1 {
            font-size: 14pt;
            margin: 0 0 6px 0;
            text-transform: uppercase;
        }
        .establishment { font-size: 9pt; color: #6b7280; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            text-align: left;
            font-size: 10pt;
        }
        th { background: #f3f4f6; width: 35%; }
        .footer {
            margin-top: 32px;
            font-size: 9pt;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="page">
        <header>
            <h1>Fiche individuelle de police</h1>
            <div class="establishment">{{ $establishment_name ?? 'Établissement' }}</div>
        </header>

        <table>
            <tr>
                <th>Nom</th>
                <td>{{ $guest_name ?? '—' }}</td>
            </tr>
            <tr>
                <th>Prénom</th>
                <td>{{ $guest_first_name ?? '—' }}</td>
            </tr>
            <tr>
                <th>Date de naissance</th>
                <td>{{ $guest_birth_date ?? '—' }}</td>
            </tr>
            <tr>
                <th>Lieu de naissance</th>
                <td>{{ $guest_birth_place ?? '—' }}</td>
            </tr>
            <tr>
                <th>Nationalité</th>
                <td>{{ $guest_nationality ?? '—' }}</td>
            </tr>
            <tr>
                <th>Type de pièce</th>
                <td>{{ $document_type ?? '—' }}</td>
            </tr>
            <tr>
                <th>Numéro de pièce</th>
                <td>{{ $document_number ?? '—' }}</td>
            </tr>
            <tr>
                <th>Date d'arrivée</th>
                <td>{{ $arrival_date ?? '—' }}</td>
            </tr>
            <tr>
                <th>Date de départ prévue</th>
                <td>{{ $departure_date ?? '—' }}</td>
            </tr>
            <tr>
                <th>N° de séjour</th>
                <td>{{ $stay_id ?? '—' }}</td>
            </tr>
        </table>

        <div class="footer">
            Document généré par le système de gestion — à conserver selon la durée légale en vigueur.
        </div>
    </div>
</body>
</html>