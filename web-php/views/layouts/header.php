<?php
// Cabecera común: <head> y apertura del <body>.
// Variables opcionales:
//   $titulo  (string)  Título de la pestaña.
//   $estilos (array)   Hojas de estilo extra de la página (p. ej. ['/css/dashboard.css']).
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? 'PapoiGift') ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Average+Sans&family=Inter:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/global.css">
    <link rel="stylesheet" href="/css/auth.css">
    <?php foreach (($estilos ?? []) as $hoja): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($hoja) ?>">
    <?php endforeach; ?>
</head>
<body>