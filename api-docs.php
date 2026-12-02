<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentation API - Cabinet Médical</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background: #f4f7fe; color: #2b3674; }
        .top-nav {
            background: #059669;
            color: #fff;
            padding: 16px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(5, 150, 105, 0.15);
        }
        .top-nav a {
            background: #ffffff;
            color: #059669;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .top-nav a:hover { background: #ecfdf5; }
        .swagger-container {
            max-width: 1160px;
            margin: 24px auto;
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
    </style>
</head>
<body>
    <div class="top-nav">
        <div style="font-size: 1.15rem; font-weight: 700; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-cloud" style="background: #fff; color: #059669; padding: 8px; border-radius: 8px;"></i>
            CABINET MÉDICAL — Documentation API
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="patient_portal.php"><i class="fa-solid fa-mobile-screen-button"></i> Espace Patient</a>
            <a href="index.php"><i class="fa-solid fa-arrow-left"></i> Tableau de bord</a>
        </div>
    </div>

    <div class="swagger-container">
        <div id="swagger-ui"></div>
    </div>

    <script src="https://unpkg.com/swagger-ui-dist@5.11.0/swagger-ui-bundle.js"></script>
    <script>
        window.onload = function() {
            SwaggerUIBundle({
                url: "docs/openapi.yaml",
                dom_id: '#swagger-ui',
                deepLinking: true,
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIBundle.SwaggerUIStandalonePreset
                ],
                layout: "BaseLayout"
            });
        };
    </script>
</body>
</html>
