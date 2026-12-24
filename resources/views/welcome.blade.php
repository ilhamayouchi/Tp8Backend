<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>LAB 8 API — Laravel</title>
    <style>
        body{font:16px/1.6 system-ui,sans-serif;background:#f7f8fa;color:#192536;margin:0;padding:8vh 24px}
        main{max-width:680px;margin:auto;background:white;border:1px solid #dce2e8;border-radius:12px;padding:32px}
        h1{line-height:1.2} a{color:#a82b27} code{background:#f0f2f5;padding:.15em .4em;border-radius:3px}
        li{margin:.5em 0}
    </style>
</head>
<body>
<main>
    <h1>LAB 8 — API REST Produits</h1>
    <p>Le serveur Laravel est accessible. Utilisez les endpoints JSON pour tester le CRUD.</p>
    <ul>
        <li><a href="/api/products">GET /api/products</a> — afficher les produits</li>
        <li><code>POST /api/products</code> — ajouter un produit</li>
        <li><code>GET /api/products/1</code> — consulter un produit</li>
        <li><code>PATCH /api/products/1</code> — modifier un produit</li>
        <li><code>DELETE /api/products/1</code> — supprimer un produit</li>
    </ul>
    <p>Pour les requêtes POST, PUT, PATCH et DELETE, utilisez la collection Postman fournie.</p>
</main>
</body>
</html>
