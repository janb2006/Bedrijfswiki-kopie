<?php
/**
 * Page head. Set $pageTitle before including.
 */
$pageTitle = $pageTitle ?? 'Data Beheer Systeem';
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Data Beheer Systeem</title>
  <meta name="wiki-backend" content="<?= htmlspecialchars(WIKI_BACKEND) ?>">
  <meta name="wiki-client" content="<?= htmlspecialchars(WIKI_CLIENT) ?>">
  <meta name="wiki-user" content="<?= htmlspecialchars($_SESSION['user'] ?? 'admin') ?>">
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
