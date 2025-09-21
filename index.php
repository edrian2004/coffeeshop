<?php
session_start();
include_once("db_connect.php");

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action']==='add_to_cart') {
    $pid = (int)($_POST['product_id'] ?? 0);
    $size = $_POST['size'] ?? "12oz";
    $qty  = max(1, (int)($_POST['qty'] ?? 1));
    $price = (float)($_POST['price'] ?? 0);

    // Save item uniquely by product+size
    $key = $pid."_".$size;
    if (!isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key] = ['id'=>$pid, 'size'=>$size, 'qty'=>0, 'price'=>$price, 'name'=>''];
    }
    $_SESSION['cart'][$key]['qty'] += $qty;

    header("Location: index.php"); exit;
}

// Handle remove item
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header("Location: index.php"); exit;
}

// Fetch products
$stmt = $pdo->query("SELECT id, name, price_12oz, price_16oz FROM products ORDER BY name");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build cart rows
$cartRows = [];
$total = 0;
foreach ($_SESSION['cart'] as $key=>$item) {
    // Get product name
    $stmt = $pdo->prepare("SELECT name FROM products WHERE id=?");
    $stmt->execute([$item['id']]);
    $prod = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$prod) continue;

    $line = $item['qty'] * $item['price'];
    $total += $line;
    $cartRows[] = [
        'key'=>$key,
        'name'=>$prod['name'],
        'size'=>$item['size'],
        'qty'=>$item['qty'],
        'price'=>$item['price'],
        'line'=>$line
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Coffee POS</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="header">
    <div class="brand">BrewED</div>
    <div class="small">Barista Panel</div>
  </div>

  <div class="container">
    <div class="grid">
      <!-- Menu -->
      <div class="card">
        <h2>Menu</h2>
        <div class="products">
          <?php foreach ($products as $p): ?>
            <div class="product">
              <div class="name"><?= htmlspecialchars($p['name']) ?></div>
              <form method="post">
                <input type="hidden" name="action" value="add_to_cart">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                
                <!-- Size dropdown -->
                <label>
                  <select name="size" onchange="updatePrice(this, <?= $p['price_12oz'] ?>, <?= $p['price_16oz'] ?>)">
                    <option value="12oz" data-price="<?= $p['price_12oz'] ?>">12oz - ₱<?= number_format($p['price_12oz'],2) ?></option>
                    <option value="16oz" data-price="<?= $p['price_16oz'] ?>">16oz - ₱<?= number_format($p['price_16oz'],2) ?></option>
                  </select>
                </label>

                <!-- Price (auto-updates when size changes) -->
                <input type="hidden" name="price" value="<?= $p['price_12oz'] ?>">
                <div class="price">₱<?= number_format($p['price_12oz'],2) ?></div>

                <!-- Quantity -->
                <input type="number" name="qty" min="1" value="1">
                <button type="submit">Add</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Cart -->
      <div class="card cart">
        <h2>Cart</h2>
        <div class="content">
          <?php if (empty($cartRows)): ?>
            <p class="small">No items yet. Add from the menu.</p>
          <?php else: ?>
            <table>
              <thead>
                <tr><th>Item</th><th>Size</th><th>Qty</th><th>Price</th><th>Line</th><th></th></tr>
              </thead>
              <tbody>
                <?php foreach ($cartRows as $row): ?>
                  <tr>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['size']) ?></td>
                    <td><?= $row['qty'] ?></td>
                    <td>₱<?= number_format($row['price'],2) ?></td>
                    <td>₱<?= number_format($row['line'],2) ?></td>
                    <td><a class="btn-danger" href="?remove=<?= urlencode($row['key']) ?>">Remove</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <div class="total">
              <strong>Total</strong>
              <strong>₱<?= number_format($total,2) ?></strong>
            </div>
            <button class="btn-primary" id="btnPay" <?= $total<=0?'disabled':''; ?>>Proceed Payment</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script>
    // update price when size is selected
    function updatePrice(select, p12, p16) {
      const priceField = select.parentElement.parentElement.querySelector("input[name=price]");
      const priceDiv = select.parentElement.parentElement.querySelector(".price");
      let price = (select.value === "12oz") ? p12 : p16;
      priceField.value = price;
      priceDiv.textContent = "₱" + price.toFixed(2);
    }

      // Open Modal
  function openModal(total) {
    document.getElementById("amount").value = "₱ " + total.toFixed(2);
    document.getElementById("paymentModal").style.display = "flex";
  }

  // Close Modal
  function closeModal() {
    document.getElementById("paymentModal").style.display = "none";
  }

  // Handle form submit
  document.getElementById("paymentForm").addEventListener("submit", function(e){
    e.preventDefault();
    alert("Payment Successful! Thank you, " + document.getElementById("customerName").value);
    closeModal();
  });
  </script>

  <!-- ===== Payment Modal ===== -->
<div class="modal" id="paymentModal">
  <div class="modal-content">
    <div class="modal-header">
      Payment Details
    </div>
    <div class="modal-body">
      <form id="paymentForm">
        <div class="input">
          <label for="customerName">Customer Name</label>
          <input type="text" id="customerName" name="customerName" placeholder="Enter your name" required>
        </div>

        <div class="input">
          <label for="paymentMethod">Payment Method</label>
          <select id="paymentMethod" name="paymentMethod" required>
            <option value="">-- Select Method --</option>
            <option value="cash">Cash</option>
            <option value="gcash">GCash</option>
            <option value="card">Card</option>
          </select>
        </div>

        <div class="input">
          <label for="amount">Total Amount</label>
          <input type="text" id="amount" name="amount" readonly>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn-close" onclick="closeModal()">Cancel</button>
      <button type="submit" form="paymentForm" class="btn-pay">Pay Now</button>
    </div>
  </div>
</div>

<!-- ===== Cart Section ===== -->
<div class="card cart">
  <h2>Cart</h2>
  <div class="content">
    <table id="cartTable">
      <thead>
        <tr>
          <th>Product</th>
          <th>Size</th>
          <th>Qty</th>
          <th>Price</th>
          <th>Subtotal</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="cartItems"></tbody>
    </table>

    <div class="total">
      <span><b>Total:</b></span>
      <span id="cartTotal">₱0.00</span>
    </div>

    <button class="btn-primary" id="checkoutBtn" disabled>Checkout</button>
  </div>
</div>

<!-- ===== Payment Modal ===== -->
<div class="modal" id="paymentModal">
  <div class="modal-content">
    <div class="modal-header">Payment Details</div>
    <div class="modal-body">
      <form id="paymentForm">
        <div class="input">
          <label for="customerName">Customer Name</label>
          <input type="text" id="customerName" name="customerName" placeholder="Enter your name" required>
        </div>

        <div class="input">
          <label for="paymentMethod">Payment Method</label>
          <select id="paymentMethod" name="paymentMethod" required>
            <option value="">-- Select Method --</option>
            <option value="cash">Cash</option>
            <option value="gcash">GCash</option>
            <option value="card">Card</option>
          </select>
        </div>

        <div class="input">
          <label for="amount">Total Amount</label>
          <input type="text" id="amount" name="amount" readonly>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn-close" onclick="closeModal()">Cancel</button>
      <button type="submit" form="paymentForm" class="btn-pay">Pay Now</button>
    </div>
  </div>
</div>

<script>
  // Open Payment Modal
  function openModal(total) {
    document.getElementById("amount").value = "₱ " + total.toFixed(2);
    document.getElementById("paymentModal").style.display = "flex";
  }

  // Close Payment Modal
  function closeModal() {
    document.getElementById("paymentModal").style.display = "none";
  }

  // Handle Checkout Button
  document.getElementById("checkoutBtn").addEventListener("click", function() {
    const totalText = document.getElementById("cartTotal").innerText.replace("₱", "").trim();
    const total = parseFloat(totalText);
    if (total > 0) {
      openModal(total);
    }
  });

  // Handle Payment Submit
document.getElementById("paymentForm").addEventListener("submit", function(e) {
  e.preventDefault();

  const customerName = document.getElementById("customerName").value;
  const paymentMethod = document.getElementById("paymentMethod").value;
  const totalText = document.getElementById("cartTotal").innerText.replace("₱", "").trim();
  const totalAmount = parseFloat(totalText);

  // Collect cart data
  let cart = [];
  document.querySelectorAll("#cartItems tr").forEach(row => {
    cart.push({
      id: row.dataset.id,
      size: row.dataset.size,
      qty: parseInt(row.querySelector(".qty").innerText),
      price: parseFloat(row.querySelector(".price").innerText.replace("₱","")),
      subtotal: parseFloat(row.querySelector(".subtotal").innerText.replace("₱",""))
    });
  });

  fetch("process_payment.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({
      customerName,
      paymentMethod,
      totalAmount,
      cart: JSON.stringify(cart)
    })
  })
  .then(res => res.json())
  .then(data => {
    if (data.status === "success") {
      alert("✅ " + data.message);
      closeModal();
      document.getElementById("cartItems").innerHTML = "";
      document.getElementById("cartTotal").innerText = "₱0.00";
      document.getElementById("checkoutBtn").disabled = true;
    } else {
      alert("❌ Error: " + data.message);
    }
  });
});

</script>


</body>
</html>
