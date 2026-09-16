<?php

function db() {
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ? getenv('DB_HOST') : '127.0.0.1';
    $port = getenv('DB_PORT') ? getenv('DB_PORT') : '3306';
    $name = getenv('DB_NAME') ? getenv('DB_NAME') : 'nook_nest';
    $user = getenv('DB_USER') ? getenv('DB_USER') : 'root';
    $password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';

    $pdo = new PDO($dsn, $user, $password, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ));
    return $pdo;
}

function loadData($name, $default) {
    $pdo = db();
    if ($name === 'products') {
        $rows = $pdo->query('SELECT id, name, description, price, category, image, active FROM products ORDER BY id')->fetchAll();
        if (!$rows) {
            $statement = $pdo->prepare('INSERT INTO products (name, description, price, category, image, active) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($default as $item) $statement->execute(array($item['name'], $item['description'], $item['price'], $item['category'], $item['image'], !empty($item['active']) ? 1 : 0));
            $rows = $pdo->query('SELECT id, name, description, price, category, image, active FROM products ORDER BY id')->fetchAll();
        }
        foreach ($rows as &$row) $row['active'] = (bool) $row['active'];
        return $rows;
    }
    if ($name === 'content') {
        $rows = $pdo->query('SELECT content_key, content_value FROM cms_content')->fetchAll();
        if (!$rows) {
            $statement = $pdo->prepare('INSERT INTO cms_content (content_key, content_value) VALUES (?, ?)');
            foreach ($default as $key => $value) $statement->execute(array($key, $value));
            return $default;
        }
        $content = $default;
        foreach ($rows as $row) $content[$row['content_key']] = $row['content_value'];
        return $content;
    }
    if ($name === 'orders') {
        $rows = $pdo->query('SELECT order_number AS id, customer, email, phone, address, items, total, status, created FROM orders ORDER BY created')->fetchAll();
        foreach ($rows as &$row) $row['items'] = json_decode($row['items'], true);
        return $rows;
    }
    return array();
}

function saveProducts($products) {
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->exec('DELETE FROM products');
    $statement = $pdo->prepare('INSERT INTO products (id, name, description, price, category, image, active) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($products as $item) $statement->execute(array($item['id'], $item['name'], $item['description'], $item['price'], $item['category'], $item['image'], !empty($item['active']) ? 1 : 0));
    $pdo->commit();
}

function saveContent($content) {
    $statement = db()->prepare('INSERT INTO cms_content (content_key, content_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)');
    foreach ($content as $key => $value) $statement->execute(array($key, $value));
}

function insertOrder($order) {
    $statement = db()->prepare('INSERT INTO orders (order_number, customer, email, phone, address, items, total, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $statement->execute(array($order['id'], $order['customer'], $order['email'], $order['phone'], $order['address'], json_encode($order['items']), $order['total'], $order['status']));
}

function insertMessage($message) {
    $statement = db()->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
    $statement->execute(array($message['name'], $message['email'], $message['message']));
}
