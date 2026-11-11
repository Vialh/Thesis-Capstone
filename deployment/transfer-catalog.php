<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$local = $_ENV;
$mysql = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $local['DB_HOST'] ?? '127.0.0.1', $local['DB_PORT'] ?? '3307', $local['DB_DATABASE'] ?? ''),
    $local['DB_USERNAME'] ?? '',
    $local['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
);

$categories = $mysql->query('SELECT * FROM categories ORDER BY id')->fetchAll();
$materials = $mysql->query('SELECT * FROM raw_materials ORDER BY id')->fetchAll();
$products = $mysql->query('SELECT * FROM products ORDER BY id')->fetchAll();
$links = $mysql->query('SELECT * FROM product_raw_material ORDER BY id')->fetchAll();
$paths = array_values(array_unique(array_filter(array_column($products, 'image'))));
$images = [];
if ($paths) {
    $marks = implode(',', array_fill(0, count($paths), '?'));
    $query = $mysql->prepare("SELECT path, mime_type, contents FROM product_images WHERE path IN ($marks)");
    $query->execute($paths);
    foreach ($query->fetchAll() as $image) {
        $bytes = base64_decode($image['contents'], true);
        if ($bytes === false || (@getimagesizefromstring($bytes)['mime'] ?? null) !== $image['mime_type']) {
            throw new RuntimeException('A product image is invalid: '.$image['path']);
        }
        $images[$image['path']] = $image;
    }
}
if (count($images) !== count($paths)) {
    throw new RuntimeException('Some product images are missing. Transfer stopped.');
}

printf("Local catalog: %d categories, %d materials, %d products, %d links, %d images.\n",
    count($categories), count($materials), count($products), count($links), count($images));

if (! in_array('--apply', $argv, true)) {
    echo "Local check passed. No online data was changed.\n";
    exit(0);
}

$password = getenv('CATALOG_TARGET_PASSWORD');
if ($password === false || $password === '') {
    throw new RuntimeException('The Aiven database password was not supplied.');
}
$pg = new PDO(
    'pgsql:host=thesis-postgres-kaychuuu01-8862.b.aivencloud.com;port=14308;dbname=defaultdb;sslmode=require',
    'avnadmin',
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
);

function insertRow(PDO $db, string $table, array $row): int
{
    $columns = array_keys($row);
    $names = implode(', ', array_map(fn ($column) => '"'.$column.'"', $columns));
    $marks = implode(', ', array_fill(0, count($columns), '?'));
    $query = $db->prepare("INSERT INTO \"$table\" ($names) VALUES ($marks) RETURNING id");
    $query->execute(array_values($row));
    return (int) $query->fetchColumn();
}

try {
    $pg->beginTransaction();
    foreach (['raw_materials', 'products', 'product_raw_material', 'product_images'] as $table) {
        if ((int) $pg->query("SELECT COUNT(*) FROM \"$table\"")->fetchColumn() !== 0) {
            throw new RuntimeException("Online $table is not empty. Transfer stopped to avoid duplicates.");
        }
    }

    $categoryIds = [];
    $findCategory = $pg->prepare('SELECT id FROM categories WHERE name = ? ORDER BY id LIMIT 1');
    foreach ($categories as $category) {
        $findCategory->execute([$category['name']]);
        $id = $findCategory->fetchColumn();
        $categoryIds[(int) $category['id']] = $id === false
            ? insertRow($pg, 'categories', array_intersect_key($category, array_flip(['name', 'description', 'created_at', 'updated_at'])))
            : (int) $id;
    }

    $materialIds = [];
    $materialColumns = array_flip(['name', 'category', 'unit', 'quantity', 'minimum_stock', 'unit_cost', 'description', 'archived_at', 'roll_width_ft', 'created_at', 'updated_at']);
    foreach ($materials as $material) {
        $materialIds[(int) $material['id']] = insertRow($pg, 'raw_materials', array_intersect_key($material, $materialColumns));
    }

    $productIds = [];
    $productColumns = array_flip(['name', 'description', 'price', 'stock', 'low_stock_threshold', 'category_id', 'image', 'archived_at', 'created_at', 'updated_at']);
    foreach ($products as $product) {
        $oldId = (int) $product['id'];
        $product = array_intersect_key($product, $productColumns);
        $product['category_id'] = $product['category_id'] === null ? null : ($categoryIds[(int) $product['category_id']] ?? throw new RuntimeException('Product category is missing.'));
        $productIds[$oldId] = insertRow($pg, 'products', $product);
    }

    $linkColumns = array_flip(['quantity_per_unit', 'print_width_ft', 'print_height_ft', 'allowance_cm', 'created_at', 'updated_at']);
    foreach ($links as $link) {
        $row = array_intersect_key($link, $linkColumns);
        $row['product_id'] = $productIds[(int) $link['product_id']] ?? throw new RuntimeException('Product link is missing.');
        $row['raw_material_id'] = $materialIds[(int) $link['raw_material_id']] ?? throw new RuntimeException('Material link is missing.');
        insertRow($pg, 'product_raw_material', $row);
    }

    $saveImage = $pg->prepare('INSERT INTO product_images (path, mime_type, contents) VALUES (?, ?, ?)');
    foreach ($images as $image) {
        $saveImage->execute([$image['path'], $image['mime_type'], $image['contents']]);
    }
    $pg->commit();
    echo "Catalog transfer complete. Refresh Products and Raw Materials online.\n";
} catch (Throwable $error) {
    if ($pg->inTransaction()) $pg->rollBack();
    throw $error;
}
