<?php
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$foods = [
    ["id" => 1, "name" => "Jet Fuel Smash Burger", "cat" => "Burgers", "price" => 249.00, "desc" => "Double beef patty, cheddar, smoky sauce & brioche bun.", "img" => "https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=600&q=85"],
    ["id" => 2, "name" => "Supersonic Pepperoni Pizza", "cat" => "Pizza", "price" => 499.00, "desc" => "Stone-baked crust topped with spicy pepperoni & mozzarella.", "img" => "https://images.unsplash.com/photo-1628840042765-356cda07504e?auto=format&fit=crop&w=600&q=85"],
    ["id" => 3, "name" => "Afterburner Crispy Chicken", "cat" => "Meals", "price" => 229.00, "desc" => "Golden fried chicken fillet with garlic herb glaze.", "img" => "https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=600&q=85"],
    ["id" => 4, "name" => "Loaded Turbo Fries", "cat" => "Sides", "price" => 159.00, "desc" => "Crispy skin-on fries with melted cheese & bacon bits.", "img" => "https://images.unsplash.com/photo-1576107232684-1279f390859f?auto=format&fit=crop&w=600&q=85"],
    ["id" => 5, "name" => "Creamy Truffle Pasta", "cat" => "Pasta", "price" => 319.00, "desc" => "Al dente fettuccine tossed in rich mushroom truffle sauce.", "img" => "https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?auto=format&fit=crop&w=600&q=85"],
    ["id" => 6, "name" => "Smoky BBQ Ribs", "cat" => "Grill", "price" => 549.00, "desc" => "Slow-cooked tender pork ribs glazed with hickory BBQ.", "img" => "https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=600&q=85"],
    ["id" => 7, "name" => "Spicy Beef Tacos (3 pcs)", "cat" => "Tacos", "price" => 219.00, "desc" => "Seasoned beef, fresh salsa, guacamole & lime crema.", "img" => "https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?auto=format&fit=crop&w=600&q=85"],
    ["id" => 8, "name" => "Grilled Salmon Rice Bowl", "cat" => "Bowls", "price" => 389.00, "desc" => "Teriyaki glazed salmon over steamed jasmine rice.", "img" => "https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=600&q=85"]
];

$drinks = [
    ["id" => 9, "name" => "Jet Fuel Iced Espresso", "cat" => "Coffee", "price" => 149.00, "desc" => "Triple-shot espresso over ice with silky cold foam.", "img" => "https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=600&q=85"],
    ["id" => 10, "name" => "Caramel Macchiato", "cat" => "Coffee", "price" => 165.00, "desc" => "Rich espresso, chilled milk & golden caramel drizzle.", "img" => "https://images.unsplash.com/photo-1485808191679-5f86510681a2?auto=format&fit=crop&w=600&q=85"],
    ["id" => 11, "name" => "Matcha Cloud Latte", "cat" => "Tea", "price" => 175.00, "desc" => "Ceremonial-grade matcha layered with creamy oat milk.", "img" => "https://images.unsplash.com/photo-1515823662972-da6a2e4d3002?auto=format&fit=crop&w=600&q=85"],
    ["id" => 12, "name" => "Mango Sunset Smoothie", "cat" => "Smoothie", "price" => 155.00, "desc" => "Fresh ripe mangoes blended smooth with a hint of lime.", "img" => "https://images.unsplash.com/photo-1623065422902-30a2d299bbe4?auto=format&fit=crop&w=600&q=85"],
    ["id" => 13, "name" => "Berry Blast Milkshake", "cat" => "Shake", "price" => 169.00, "desc" => "Strawberry & blueberry milkshake topped with whipped cream.", "img" => "https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=600&q=85"],
    ["id" => 14, "name" => "Sparkling Citrus Mojito", "cat" => "Refresher", "price" => 129.00, "desc" => "Zero-proof mint, fresh lime & chilled soda water.", "img" => "https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=600&q=85"]
];

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["place_order"])) {
    $cart_json = $_POST["cart_json"] ?? "[]";
    $payment_method = $_POST["payment_method"] ?? "Cash";
    $amount_paid = floatval($_POST["amount_paid"] ?? 0);
    $items = json_decode($cart_json, true);

    if (empty($items)) {
        $error = "Your order cart is empty.";
    } else {
        $total = 0;
        foreach ($items as $item) {
            $total += floatval($item["price"]) * intval($item["qty"]);
        }

        if ($amount_paid < $total) {
            $error = "Amount paid (₱" . number_format($amount_paid, 2) . ") is less than total (₱" . number_format($total, 2) . ").";
        } else {
            $change = $amount_paid - $total;
            $receipt_no = "JF-" . date("Ymd") . "-" . rand(1000, 9999);
            $user_id = $_SESSION["user_id"];

            $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, receipt_no, items_json, total_amount, payment_method, amount_paid, change_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "issdsdd", $user_id, $receipt_no, $cart_json, $total, $payment_method, $amount_paid, $change);

            if (mysqli_stmt_execute($stmt)) {
                $order_id = mysqli_insert_id($conn);
                header("Location: receipt.php?id=" . $order_id);
                exit();
            } else {
                $error = "Failed to process payment. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jet Fuel - Menu & Ordering</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="brand-logo">⚡ JET <span>FUEL</span></div>
        <div class="nav-right">
            <span>Hi, <strong><?= htmlspecialchars($_SESSION["user_name"]) ?></strong></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <header class="hero">
        <h1>Power Up With Jet Fuel</h1>
        <p>Gourmet meals, handcrafted coffee, and refreshing drinks — ready to order and print your receipt.</p>
    </header>

    <main class="container">
        <section>
            <h2 class="section-title">🍔 Signature Foods</h2>
            <div class="menu-grid">
                <?php foreach ($foods as $item): ?>
                    <div class="menu-card">
                        <img src="<?= $item["img"] ?>" alt="<?= htmlspecialchars($item["name"]) ?>" class="menu-img" loading="lazy">
                        <div class="menu-info">
                            <span class="menu-cat"><?= htmlspecialchars($item["cat"]) ?></span>
                            <div class="menu-name"><?= htmlspecialchars($item["name"]) ?></div>
                            <p class="menu-desc"><?= htmlspecialchars($item["desc"]) ?></p>
                            <div class="menu-bottom">
                                <span class="price">₱<?= number_format($item["price"], 2) ?></span>
                                <button type="button" class="btn btn-primary btn-sm"
                                    onclick='addToCart(<?= json_encode($item) ?>)'>+ Add</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <h2 class="section-title">☕ Drinks & Refreshers</h2>
            <div class="menu-grid">
                <?php foreach ($drinks as $item): ?>
                    <div class="menu-card">
                        <img src="<?= $item["img"] ?>" alt="<?= htmlspecialchars($item["name"]) ?>" class="menu-img" loading="lazy">
                        <div class="menu-info">
                            <span class="menu-cat"><?= htmlspecialchars($item["cat"]) ?></span>
                            <div class="menu-name"><?= htmlspecialchars($item["name"]) ?></div>
                            <p class="menu-desc"><?= htmlspecialchars($item["desc"]) ?></p>
                            <div class="menu-bottom">
                                <span class="price">₱<?= number_format($item["price"], 2) ?></span>
                                <button type="button" class="btn btn-primary btn-sm"
                                    onclick='addToCart(<?= json_encode($item) ?>)'>+ Add</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="cart-panel">
            <h2>🛒 Your Order</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div id="cart-items" class="cart-items">
                <div class="empty-cart">No items added yet.</div>
            </div>

            <div class="cart-total-row">
                <span>Total:</span>
                <span id="cart-total">₱0.00</span>
            </div>

            <form method="POST" id="checkout-form">
                <input type="hidden" name="cart_json" id="cart-json" value="[]">
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" id="payment-method">
                        <option value="Cash">Cash</option>
                        <option value="GCash">GCash</option>
                        <option value="Maya">Maya</option>
                        <option value="Credit / Debit Card">Credit / Debit Card</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount Paid (₱)</label>
                    <input type="number" step="0.01" name="amount_paid" id="amount-paid" placeholder="0.00" required>
                </div>
                <button type="submit" name="place_order" class="btn btn-dark">Pay & Print Receipt</button>
            </form>
        </aside>
    </main>

    <script>
        let cart = [];

        function addToCart(item) {
            const existing = cart.find(i => i.id === item.id);
            if (existing) {
                existing.qty++;
            } else {
                cart.push({ id: item.id, name: item.name, price: item.price, qty: 1 });
            }
            renderCart();
        }

        function updateQty(id, delta) {
            const item = cart.find(i => i.id === id);
            if (!item) return;
            item.qty += delta;
            if (item.qty <= 0) {
                cart = cart.filter(i => i.id !== id);
            }
            renderCart();
        }

        function renderCart() {
            const container = document.getElementById('cart-items');
            const totalEl = document.getElementById('cart-total');
            const cartJson = document.getElementById('cart-json');
            const amountPaidInput = document.getElementById('amount-paid');

            if (cart.length === 0) {
                container.innerHTML = '<div class="empty-cart">No items added yet.</div>';
                totalEl.textContent = '₱0.00';
                cartJson.value = '[]';
                return;
            }

            let html = '';
            let total = 0;

            cart.forEach(item => {
                const sub = item.price * item.qty;
                total += sub;
                html += `
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <strong>${item.name}</strong>
                            <span>₱${item.price.toFixed(2)} x ${item.qty} = ₱${sub.toFixed(2)}</span>
                        </div>
                        <div class="qty-controls">
                            <button type="button" class="qty-btn" onclick="updateQty(${item.id}, -1)">-</button>
                            <span>${item.qty}</span>
                            <button type="button" class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
            totalEl.textContent = '₱' + total.toFixed(2);
            cartJson.value = JSON.stringify(cart);
            if (!amountPaidInput.value || parseFloat(amountPaidInput.value) < total) {
                amountPaidInput.value = total.toFixed(2);
            }
        }
    </script>
</body>
</html>
