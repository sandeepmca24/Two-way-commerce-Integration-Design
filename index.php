<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'db.php';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirectTo($url) {
    header('Location: ' . $url);
    exit;
}

function flash($message, $type = 'success') {
    $_SESSION['flash'] = array('message' => $message, 'type' => $type);
}

function getCartCount() {
    return array_sum(isset($_SESSION['cart']) ? $_SESSION['cart'] : array());
}

$products = loadData('products', array(
    array('id' => 1, 'name' => 'Cedar & Sage Candle', 'description' => 'A warm, woodsy soy candle with a clean botanical finish.', 'price' => 24.00, 'category' => 'Home', 'image' => 'https://images.unsplash.com/photo-1603006905003-be475563bc59?auto=format&fit=crop&w=900&q=80', 'active' => true),
    array('id' => 2, 'name' => 'Cloud Knit Throw', 'description' => 'A soft, textured throw designed for slow Sunday mornings.', 'price' => 68.00, 'category' => 'Living', 'image' => 'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?auto=format&fit=crop&w=900&q=80', 'active' => true),
    array('id' => 3, 'name' => 'Stoneware Morning Mug', 'description' => 'Hand-finished ceramic with a comfortable everyday handle.', 'price' => 22.00, 'category' => 'Kitchen', 'image' => 'https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?auto=format&fit=crop&w=900&q=80', 'active' => true)
));
$content = loadData('content', array(
    'site_name' => 'Nook & Nest',
    'tagline' => 'Thoughtful pieces for everyday living.',
    'hero_title' => 'Make space for beautiful, useful things.',
    'hero_text' => 'A considered collection of home goods, made to bring a little more calm to your everyday.',
    'about_text' => 'Nook & Nest is a small independent shop curating well-made objects that feel good to live with. Every item is chosen for its character, usefulness, and ability to make ordinary moments feel special.',
    'email' => 'hello@nookandnest.com',
    'phone' => '+91 98765 43210',
    'address' => '18 Garden Lane, New Delhi'
));
$orders = loadData('orders', array());
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

if ($page === 'admin' && isset($_POST['login'])) {
    $adminPassword = getenv('ADMIN_PASSWORD') ? getenv('ADMIN_PASSWORD') : 'admin123';
    if (hash_equals($adminPassword, isset($_POST['password']) ? $_POST['password'] : '')) {
        $_SESSION['admin'] = true;
        redirectTo('?page=admin');
    }
    flash('Incorrect password. Please try again.', 'error');
}

if ($page === 'logout') {
    unset($_SESSION['admin']);
    redirectTo('?page=home');
}

if ($page === 'add' && isset($_POST['product_id'])) {
    $id = (int) $_POST['product_id'];
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = array();
    $_SESSION['cart'][$id] = isset($_SESSION['cart'][$id]) ? $_SESSION['cart'][$id] + 1 : 1;
    flash('Added to your basket.');
    redirectTo('?page=shop');
}

if ($page === 'cart' && isset($_POST['update_cart'])) {
    foreach ((array) $_POST['qty'] as $id => $qty) {
        $qty = max(0, min(99, (int) $qty));
        if ($qty === 0) unset($_SESSION['cart'][$id]);
        else $_SESSION['cart'][$id] = $qty;
    }
    flash('Basket updated.');
    redirectTo('?page=cart');
}

if ($page === 'cart' && isset($_GET['remove'])) {
    unset($_SESSION['cart'][(int) $_GET['remove']]);
    flash('Item removed from your basket.');
    redirectTo('?page=cart');
}

if ($page === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : array();
    $items = array();
    $total = 0;
    foreach ($products as $product) {
        $qty = isset($cart[$product['id']]) ? (int) $cart[$product['id']] : 0;
        if ($qty > 0 && !empty($product['active'])) {
            $items[] = array('name' => $product['name'], 'qty' => $qty, 'price' => $product['price']);
            $total += $product['price'] * $qty;
        }
    }
    if (!$items) {
        flash('Your basket is empty.', 'error');
        redirectTo('?page=shop');
    }
    insertOrder(array('id' => 'NN-' . date('ymdHis') . '-' . random_int(100, 999), 'customer' => trim($_POST['name']), 'email' => trim($_POST['email']), 'phone' => trim($_POST['phone']), 'address' => trim($_POST['address']), 'items' => $items, 'total' => $total, 'status' => 'New'));
    $_SESSION['cart'] = array();
    redirectTo('?page=thanks');
}

if ($page === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    insertMessage(array('name' => trim($_POST['name']), 'email' => trim($_POST['email']), 'message' => trim($_POST['message'])));
    flash('Thanks! We will get back to you shortly.');
    redirectTo('?page=contact');
}

if ($page === 'admin' && !empty($_SESSION['admin'])) {
    if (isset($_POST['save_product'])) {
        $new = array('id' => (int) $_POST['id'], 'name' => trim($_POST['name']), 'description' => trim($_POST['description']), 'price' => (float) $_POST['price'], 'category' => trim($_POST['category']), 'image' => trim($_POST['image']), 'active' => isset($_POST['active']));
        $found = false;
        foreach ($products as $key => $product) {
            if ($product['id'] === $new['id']) { $products[$key] = $new; $found = true; }
        }
        if (!$found) { $new['id'] = count($products) ? max(array_column($products, 'id')) + 1 : 1; $products[] = $new; }
        saveProducts($products);
        flash('Product saved.');
        redirectTo('?page=admin&tab=products');
    }
    if (isset($_POST['save_content'])) {
        foreach (array('site_name', 'tagline', 'hero_title', 'hero_text', 'about_text', 'email', 'phone', 'address') as $key) $content[$key] = trim($_POST[$key]);
        saveContent($content);
        flash('CMS content updated.');
        redirectTo('?page=admin&tab=cms');
    }
    if (isset($_GET['delete'])) {
        $products = array_values(array_filter($products, function ($item) { return $item['id'] !== (int) $_GET['delete']; }));
        saveProducts($products);
        flash('Product removed.');
        redirectTo('?page=admin&tab=products');
    }
}

$flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
unset($_SESSION['flash']);
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : array();
$cartProducts = array();
$cartTotal = 0;
foreach ($products as $product) {
    if (isset($cart[$product['id']]) && $cart[$product['id']] > 0) {
        $cartProducts[] = array('product' => $product, 'qty' => $cart[$product['id']]);
        $cartTotal += $product['price'] * $cart[$product['id']];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($content['site_name']) ?> — <?= e($content['tagline']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
    <style>
        :root{--ink:#23302d;--muted:#68736e;--cream:#f5f1ea;--paper:#fffdf9;--sage:#b6c3b1;--accent:#d9785f;--line:#e5e0d8}*{box-sizing:border-box}body{margin:0;color:var(--ink);background:var(--paper);font:15px 'DM Sans',sans-serif}a{color:inherit;text-decoration:none}.wrap{max-width:1160px;margin:auto;padding:0 28px}.top{background:var(--ink);color:#fff;padding:9px;text-align:center;font-size:12px;letter-spacing:.04em}.nav{height:82px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--line)}.brand{font:600 25px 'Playfair Display',serif;letter-spacing:-.02em}.links{display:flex;gap:28px;align-items:center;color:var(--muted)}.links a:hover,.active{color:var(--ink)}.basket{background:var(--cream);padding:10px 14px;border-radius:22px;color:var(--ink)}.hero{background:var(--cream);margin:0 -28px;padding:110px 10%;min-height:480px;display:flex;align-items:center}.hero-copy{max-width:610px}.eyebrow{color:var(--accent);font-size:12px;text-transform:uppercase;letter-spacing:.16em;font-weight:bold}.hero h1{font:500 clamp(42px,6vw,76px)/1.04 'Playfair Display',serif;margin:18px 0}.hero p{color:var(--muted);font-size:17px;line-height:1.7;max-width:480px}.btn{display:inline-block;border:0;background:var(--ink);color:#fff;padding:14px 22px;border-radius:3px;font:500 14px 'DM Sans';cursor:pointer}.btn.alt{background:transparent;color:var(--ink);border:1px solid var(--ink)}.section{padding:76px 0}.section-head{display:flex;align-items:end;justify-content:space-between;margin-bottom:28px}.section h2{font:500 38px 'Playfair Display',serif;margin:0}.muted{color:var(--muted)}.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}.card{border:1px solid var(--line);background:#fff}.card img{width:100%;height:265px;object-fit:cover;display:block}.card-body{padding:18px}.card h3{font:500 21px 'Playfair Display',serif;margin:0 0 7px}.price{font-weight:bold}.card p{color:var(--muted);line-height:1.6;font-size:14px;min-height:43px}.card-foot{display:flex;justify-content:space-between;align-items:center;margin-top:18px}.small-btn{border:1px solid var(--ink);background:transparent;padding:9px 12px;cursor:pointer;font:500 12px 'DM Sans'}.about{background:var(--sage);padding:62px 8%;display:grid;grid-template-columns:1fr 1.4fr;gap:50px}.about h2{font:500 38px 'Playfair Display',serif;margin:0}.about p{line-height:1.8;color:#3e4b43}.footer{padding:45px 0;border-top:1px solid var(--line);color:var(--muted);display:flex;justify-content:space-between}.page-title{padding:62px 0 38px}.page-title h1{font:500 50px 'Playfair Display',serif;margin:0 0 10px}.form-page{max-width:650px;margin:0 auto;padding:50px 0 90px}label{display:block;font-size:13px;font-weight:bold;margin:18px 0 7px}input,textarea,select{width:100%;padding:13px;border:1px solid #d8d3ca;background:#fff;font:inherit;border-radius:2px}textarea{min-height:140px;resize:vertical}.alert{padding:14px 18px;background:#e6f0e6;margin:20px 0}.alert.error{background:#f8e2dc}.cart-row{display:grid;grid-template-columns:1fr 100px 100px 80px;align-items:center;padding:18px 0;border-bottom:1px solid var(--line)}.total{font-size:20px;font-weight:bold;text-align:right;margin:24px 0}.admin{background:var(--cream);min-height:65vh;padding:35px 0}.admin-nav{display:flex;gap:20px;margin:20px 0;border-bottom:1px solid var(--line);padding-bottom:12px}.admin-box{background:#fff;padding:25px;margin-bottom:20px}.admin-table{width:100%;border-collapse:collapse}.admin-table th,.admin-table td{text-align:left;padding:12px;border-bottom:1px solid var(--line);vertical-align:top}.admin-table th{font-size:12px;text-transform:uppercase;color:var(--muted)}.two{display:grid;grid-template-columns:1fr 1fr;gap:18px}@media(max-width:700px){.links{gap:11px;font-size:12px}.hero{padding:70px 8%;margin:0 -28px}.grid,.about,.two{grid-template-columns:1fr}.section{padding:52px 0}.card img{height:220px}.footer{display:block}.cart-row{grid-template-columns:1fr 75px 70px}.cart-row .remove{grid-column:1/-1}.page-title h1{font-size:40px}}
    </style>
</head>
<body>
<div class="top">Free delivery on orders over ₹2,000</div>
<div class="wrap"><nav class="nav"><a class="brand" href="?page=home"><?= e($content['site_name']) ?></a><div class="links"><a class="<?= $page === 'shop' ? 'active' : '' ?>" href="?page=shop">Shop</a><a class="<?= $page === 'contact' ? 'active' : '' ?>" href="?page=contact">Contact</a><a class="basket" href="?page=cart">Basket (<?= getCartCount() ?>)</a></div></nav>
<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<?php if ($page === 'home'): ?>
<section class="hero"><div class="hero-copy"><div class="eyebrow">A slower kind of shopping</div><h1><?= e($content['hero_title']) ?></h1><p><?= e($content['hero_text']) ?></p><a class="btn" href="?page=shop">Explore the collection</a></div></section>
<section class="section"><div class="section-head"><div><div class="eyebrow">Our edit</div><h2>Made to be lived with</h2></div><a href="?page=shop">View all →</a></div><div class="grid"><?php foreach (array_slice(array_filter($products, function ($p) { return !empty($p['active']); }), 0, 3) as $product): ?><article class="card"><img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"><div class="card-body"><h3><?= e($product['name']) ?></h3><p><?= e($product['description']) ?></p><div class="card-foot"><span class="price">₹<?= number_format($product['price'], 2) ?></span><form method="post" action="?page=add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="small-btn">Add to basket</button></form></div></div></article><?php endforeach; ?></div></section>
<section class="about"><h2>A little more intentional.</h2><p><?= e($content['about_text']) ?></p></section>
<?php elseif ($page === 'shop'): ?>
<div class="page-title"><div class="eyebrow">The collection</div><h1>Objects with a point of view.</h1><p class="muted">Small details, considered materials, everyday usefulness.</p></div><div class="grid section" style="padding-top:0"><?php foreach ($products as $product): if (empty($product['active'])) continue; ?><article class="card"><img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"><div class="card-body"><div class="eyebrow"><?= e($product['category']) ?></div><h3><?= e($product['name']) ?></h3><p><?= e($product['description']) ?></p><div class="card-foot"><span class="price">₹<?= number_format($product['price'], 2) ?></span><form method="post" action="?page=add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="small-btn">Add to basket</button></form></div></div></article><?php endforeach; ?></div>
<?php elseif ($page === 'cart'): ?>
<div class="page-title"><div class="eyebrow">Your selection</div><h1>Your basket.</h1></div><?php if (!$cartProducts): ?><div class="section"><p>Your basket is waiting for something lovely.</p><a class="btn" href="?page=shop">Browse the shop</a></div><?php else: ?><form method="post"><input type="hidden" name="update_cart" value="1"><?php foreach ($cartProducts as $row): ?><div class="cart-row"><strong><?= e($row['product']['name']) ?></strong><input type="number" min="0" max="99" name="qty[<?= (int) $row['product']['id'] ?>]" value="<?= (int) $row['qty'] ?>"><span>₹<?= number_format($row['product']['price'] * $row['qty'], 2) ?></span><a class="remove" href="?page=cart&remove=<?= (int) $row['product']['id'] ?>">Remove</a></div><?php endforeach; ?><div class="total">Total: ₹<?= number_format($cartTotal, 2) ?></div><button class="btn alt" type="submit">Update basket</button> <a class="btn" href="?page=checkout">Checkout</a></form><?php endif; ?>
<?php elseif ($page === 'checkout'): ?>
<div class="form-page"><div class="eyebrow">Almost there</div><h1>Delivery details</h1><p class="muted">Your order total is ₹<?= number_format($cartTotal, 2) ?>. We will contact you to confirm payment and delivery.</p><form method="post"><label>Name</label><input required name="name"><label>Email</label><input required type="email" name="email"><label>Phone</label><input required name="phone"><label>Delivery address</label><textarea required name="address"></textarea><button class="btn" type="submit" style="margin-top:20px">Place order</button></form></div>
<?php elseif ($page === 'thanks'): ?><div class="form-page"><div class="eyebrow">Order received</div><h1>Thank you for your order.</h1><p class="muted">We have received your details and will be in touch shortly to confirm everything.</p><a class="btn" href="?page=shop">Continue shopping</a></div>
<?php elseif ($page === 'contact'): ?><div class="form-page"><div class="eyebrow">Say hello</div><h1>Contact us.</h1><p class="muted">Questions about an order, a product, or just want to say hi? We would love to hear from you.</p><p><?= e($content['email']) ?><br><?= e($content['phone']) ?><br><?= e($content['address']) ?></p><form method="post"><label>Name</label><input required name="name"><label>Email</label><input required type="email" name="email"><label>Message</label><textarea required name="message"></textarea><button class="btn" type="submit" style="margin-top:20px">Send message</button></form></div>
<?php elseif ($page === 'admin' && empty($_SESSION['admin'])): ?><div class="form-page"><div class="eyebrow">Private area</div><h1>Admin sign in.</h1><p class="muted">Manage products, orders, and the content shown on your storefront.</p><form method="post"><input type="hidden" name="login" value="1"><label>Password</label><input required type="password" name="password"><button class="btn" type="submit" style="margin-top:20px">Sign in</button></form></div>
<?php elseif ($page === 'admin'): $tab = isset($_GET['tab']) ? $_GET['tab'] : 'products'; ?><div class="admin"><div class="section" style="padding-top:20px"><div class="section-head"><div><div class="eyebrow">Store control</div><h1>Admin dashboard</h1></div><a href="?page=logout">Sign out</a></div><div class="admin-nav"><a href="?page=admin&tab=products">Products</a><a href="?page=admin&tab=orders">Orders (<?= count($orders) ?>)</a><a href="?page=admin&tab=cms">CMS content</a></div>
<?php if ($tab === 'products'): ?><div class="admin-box"><h2><?= isset($_GET['edit']) ? 'Edit product' : 'Add product' ?></h2><?php $edit = null; foreach ($products as $p) if (isset($_GET['edit']) && $p['id'] === (int) $_GET['edit']) $edit = $p; ?><form method="post"><input type="hidden" name="save_product" value="1"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>"><div class="two"><div><label>Product name</label><input required name="name" value="<?= e($edit ? $edit['name'] : '') ?>"></div><div><label>Category</label><input required name="category" value="<?= e($edit ? $edit['category'] : '') ?>"></div></div><label>Description</label><textarea required name="description"><?= e($edit ? $edit['description'] : '') ?></textarea><div class="two"><div><label>Price (₹)</label><input required type="number" step=".01" name="price" value="<?= e($edit ? $edit['price'] : '') ?>"></div><div><label>Image URL</label><input required name="image" value="<?= e($edit ? $edit['image'] : '') ?>"></div></div><label><input type="checkbox" name="active" <?= (!$edit || !empty($edit['active'])) ? 'checked' : '' ?> style="width:auto"> Visible in shop</label><button class="btn" style="margin-top:15px">Save product</button></form></div><div class="admin-box"><h2>Current products</h2><table class="admin-table"><tr><th>Product</th><th>Price</th><th>Status</th><th></th></tr><?php foreach ($products as $p): ?><tr><td><?= e($p['name']) ?></td><td>₹<?= number_format($p['price'], 2) ?></td><td><?= !empty($p['active']) ? 'Published' : 'Hidden' ?></td><td><a href="?page=admin&tab=products&edit=<?= (int) $p['id'] ?>">Edit</a> · <a href="?page=admin&delete=<?= (int) $p['id'] ?>" onclick="return confirm('Remove this product?')">Remove</a></td></tr><?php endforeach; ?></table></div>
<?php elseif ($tab === 'orders'): ?><div class="admin-box"><h2>Recent orders</h2><?php if (!$orders): ?><p class="muted">No orders yet.</p><?php else: ?><table class="admin-table"><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Date</th></tr><?php foreach (array_reverse($orders) as $order): ?><tr><td><?= e($order['id']) ?><br><small><?= e($order['status']) ?></small></td><td><?= e($order['customer']) ?><br><?= e($order['email']) ?><br><?= e($order['phone']) ?></td><td><?php foreach ($order['items'] as $item) echo e($item['name']) . ' × ' . (int) $item['qty'] . '<br>'; ?></td><td>₹<?= number_format($order['total'], 2) ?></td><td><?= e($order['created']) ?></td></tr><?php endforeach; ?></table><?php endif; ?></div>
<?php else: ?><div class="admin-box"><h2>Storefront content</h2><form method="post"><input type="hidden" name="save_content" value="1"><div class="two"><div><label>Site name</label><input name="site_name" value="<?= e($content['site_name']) ?>"></div><div><label>Tagline</label><input name="tagline" value="<?= e($content['tagline']) ?>"></div></div><label>Hero title</label><input name="hero_title" value="<?= e($content['hero_title']) ?>"><label>Hero text</label><textarea name="hero_text"><?= e($content['hero_text']) ?></textarea><label>About section</label><textarea name="about_text"><?= e($content['about_text']) ?></textarea><div class="two"><div><label>Contact email</label><input name="email" value="<?= e($content['email']) ?>"></div><div><label>Phone</label><input name="phone" value="<?= e($content['phone']) ?>"></div></div><label>Address</label><input name="address" value="<?= e($content['address']) ?>"><button class="btn" style="margin-top:15px">Save CMS content</button></form></div><?php endif; ?></div></div>
<?php endif; ?>
<footer class="footer"><span>© <?= date('Y') ?> <?= e($content['site_name']) ?></span><span><a href="?page=contact">Contact</a> &nbsp;·&nbsp; <a href="?page=admin">Admin</a></span></footer></div>
</body></html>
