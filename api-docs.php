<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentation API - Cabinet Médical (OpenAPI / Swagger)</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; }
        .top-nav { background: #1e293b; color: #fff; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,0.15); }
        .top-nav a { color: #38bdf8; text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 8px; }
        .swagger-container { max-width: 1200px; margin: 20px auto; background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <div class="top-nav">
        <div style="font-size: 1.1rem; font-weight: 600;">
            <i class="fa-solid fa-notes-medical" style="color: #38bdf8;"></i> Cabinet Médical — Spécification OpenAPI 3.0
        </div>
        <div><a href="index.php"><i class="fa-solid fa-arrow-left"></i> Retour au tableau de bord</a></div>
    </div>
    <div class="swagger-container"><div id="swagger-ui"></div></div>
    <script src="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui-bundle.js"></script>
    <script>
        window.onload = function() {
            SwaggerUIBundle({ url: "docs/openapi.yaml", dom_id: '#swagger-ui', deepLinking: true, presets: [SwaggerUIBundle.presets.apis, SwaggerUIBundle.SwaggerUIStandalonePreset], layout: "BaseLayout" });
        };
    </script>
</body>
</html>
