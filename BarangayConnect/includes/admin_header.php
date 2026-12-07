<?php
declare(strict_types=1);
$basePath = $basePath ?? '';
$pageTitle = $pageTitle ?? 'BarangayConnect';
$moduleCss = $moduleCss ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> | BarangayConnect</title>
<link rel="stylesheet" href="<?= e($basePath) ?>css/admin.css">
<link rel="stylesheet" href="<?= e($basePath) ?>css/modules.css">
<?php if ($moduleCss !== ''): ?>
<link rel="stylesheet" href="<?= e($basePath) ?>css/<?= e($moduleCss) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e($basePath) ?>css/portal-notices.css">
</head>
<body class="admin-page">
