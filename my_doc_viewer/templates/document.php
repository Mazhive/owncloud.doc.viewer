<!DOCTYPE html>
<html lang="nl" xmlns:oc="://owncloud.org/ns">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Doc Viewer - Document Weergave</title>
    <link rel="stylesheet" href="/apps/my_doc_viewer/css/style.css">
</head>
<body>
    <div id="viewer-container" data-file-id="<?php p($_['fileId']); ?>" data-file-name="<?php p($_['fileName']); ?>" data-file-type="">
        <!-- Navigatie -->
        <nav class="nav-bar">
            <a href="/" class="back-link">Terug naar bestanden</a>
        </nav>

        <!-- Laadstatus -->
        <div id="loading-status" style="display:none;">
            <p>Bestand laden...</p>
            <div class="spinner"></div>
        </div>

        <!-- Foutmelding -->
        <div id="error-status" style="display:none;">
            <p>Fout bij het laden van het document.</p>
            <button id="error-retry" class="btn-retry">Herprobeer</button>
        </div>

        <!-- Inhoudsgebied -->
        <div id="content-area" style="display:none;"></div>
    </div>

    <script src="/apps/my_doc_viewer/js/viewer.js"></script>
</body>
</html>
