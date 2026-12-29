<?php
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$order_id = intval($_GET["id"] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION["user_id"]);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    die("Receipt not found.");
}

$items = json_decode($order["items_json"], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= htmlspecialchars($order["receipt_no"]) ?> - Jet Fuel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="brand-logo">⚡ JET <span>FUEL</span></div>
        <div class="nav-right">
            <a href="dashboard.php" class="logout-btn">Back to Menu</a>
        </div>
    </nav>

    <div class="receipt-wrapper">
        <div class="receipt-card">
            <div class="receipt-header">
                <h1>⚡ JET <span>FUEL</span></h1>
                <p>Official Payment Receipt</p>
            </div>

            <div class="receipt-meta">
                <div><strong>Receipt No:</strong> <?= htmlspecialchars($order["receipt_no"]) ?></div>
                <div><strong>Customer:</strong> <?= htmlspecialchars($order["full_name"]) ?></div>
                <div><strong>Date:</strong> <?= date("F j, Y g:i A", strtotime($order["created_at"])) ?></div>
                <div><strong>Payment Method:</strong> <?= htmlspecialchars($order["payment_method"]) ?></div>
            </div>

            <table class="receipt-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item["name"]) ?></td>
                            <td><?= intval($item["qty"]) ?></td>
                            <td>₱<?= number_format($item["price"] * $item["qty"], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="receipt-summary">
                <div class="receipt-row total">
                    <span>Total Amount</span>
                    <span>₱<?= number_format($order["total_amount"], 2) ?></span>
                </div>
                <div class="receipt-row">
                    <span>Amount Paid</span>
                    <span>₱<?= number_format($order["amount_paid"], 2) ?></span>
                </div>
                <div class="receipt-row">
                    <span>Change</span>
                    <span>₱<?= number_format($order["change_amount"], 2) ?></span>
                </div>
            </div>

            <p style="text-align:center; margin-top:20px; font-size:0.85rem; color:#64748b;">
                Thank you for fueling up with <strong>Jet Fuel</strong>!
            </p>
        </div>

        <div class="receipt-actions">
            <button onclick="window.print()" class="btn btn-primary">🖨️ Print Receipt</button>
            <a href="dashboard.php" class="btn btn-dark">New Order</a>
        </div>
    </div>
</body>
</html>
