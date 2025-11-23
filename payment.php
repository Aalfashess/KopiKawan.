<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

require 'config.php'; // Tambahkan koneksi database

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (!isset($_SESSION['order_type'])) {
    $_SESSION['order_type'] = 'dine_in';
}

// Set default value untuk delivery_fee
$delivery_fee = 0;
if ($_SESSION['order_type'] === 'delivery') {
    $delivery_fee = 10000;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'update_qty') {
        $name = $_POST['name'];
        $qty = (int) $_POST['qty'];

        if (isset($_SESSION['keranjang'][$name])) {
            if ($qty <= 0) {
                unset($_SESSION['keranjang'][$name]);
            } else {
                $_SESSION['keranjang'][$name]['qty'] = $qty;
            }

            $total = 0;
            foreach ($_SESSION['keranjang'] as $item) {
                $total += $item['price'] * $item['qty'];
            }

            $tax = 0;
            $delivery_fee = 0;

            if ($_SESSION['order_type'] === 'dine_in') {
                $tax = $total * 0.1;
            } elseif ($_SESSION['order_type'] === 'delivery') {
                $delivery_fee = 10000;
            }

            $grand_total = $total + $tax + $delivery_fee;

            echo json_encode([
                'success' => true,
                'total_items' => array_sum(array_column($_SESSION['keranjang'], 'qty')),
                'subtotal' => $total,
                'tax' => $tax,
                'delivery_fee' => $delivery_fee,
                'grand_total' => $grand_total
            ]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }

    if ($_POST['action'] === 'clear_cart') {
        $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'unknown';

        if (!empty($_SESSION['keranjang'])) {
            // Hitung total
            $total = 0;
            foreach ($_SESSION['keranjang'] as $item) {
                $total += $item['price'] * $item['qty'];
            }

            $tax = 0;
            $delivery_fee = 0;

            if ($_SESSION['order_type'] === 'dine_in') {
                $tax = $total * 0.1;
            } elseif ($_SESSION['order_type'] === 'delivery') {
                $delivery_fee = 10000;
            }

            $grand_total = $total + $tax + $delivery_fee;

            // Ambil data alamat delivery jika ada
            $delivery_name = '';
            $delivery_phone = '';
            $delivery_address = '';
            $delivery_notes = '';

            if ($_SESSION['order_type'] === 'delivery') {
                $delivery_name = isset($_POST['delivery_name']) ? $_POST['delivery_name'] : '';
                $delivery_phone = isset($_POST['delivery_phone']) ? $_POST['delivery_phone'] : '';
                $delivery_address = isset($_POST['delivery_address']) ? $_POST['delivery_address'] : '';
                $delivery_notes = isset($_POST['delivery_notes']) ? $_POST['delivery_notes'] : '';
            }

            // Sesuaikan dengan struktur tabel yang ada
            $sql_order = "INSERT INTO orders (username, order_type, subtotal, tax, delivery_fee, grand_total, payment_method, payment_status, order_status, delivery_name, delivery_phone, delivery_address, delivery_notes) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', 'pending', ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql_order);
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssddddsssss",
                    $_SESSION['username'],
                    $_SESSION['order_type'],
                    $total,
                    $tax,
                    $delivery_fee,
                    $grand_total,
                    $payment_method,
                    $delivery_name,
                    $delivery_phone,
                    $delivery_address,
                    $delivery_notes
                );

                if (mysqli_stmt_execute($stmt)) {
                    $order_id = mysqli_insert_id($conn);

                    // Insert order items - sesuaikan dengan struktur
                    $sql_item = "INSERT INTO order_items (order_id, product_name, product_image, price, quantity, subtotal) 
                            VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt_item = mysqli_prepare($conn, $sql_item);

                    foreach ($_SESSION['keranjang'] as $name => $item) {
                        $item_subtotal = $item['price'] * $item['qty'];
                        mysqli_stmt_bind_param(
                            $stmt_item,
                            "issdii",
                            $order_id,
                            $name,
                            $item['image'],
                            $item['price'],
                            $item['qty'],
                            $item_subtotal
                        );
                        mysqli_stmt_execute($stmt_item);
                    }
                    mysqli_stmt_close($stmt_item);

                    $_SESSION['keranjang'] = [];
                    echo json_encode(['success' => true, 'order_id' => $order_id]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Gagal menyimpan order: ' . mysqli_error($conn)]);
                }
                mysqli_stmt_close($stmt);
            } else {
                echo json_encode(['success' => false, 'error' => 'Database preparation failed']);
            }
        } else {
            echo json_encode(['success' => true]);
        }
        exit;
    }

    if ($_POST['action'] === 'remove_item') {
        $name = $_POST['name'];
        if (isset($_SESSION['keranjang'][$name])) {
            unset($_SESSION['keranjang'][$name]);

            $total = 0;
            foreach ($_SESSION['keranjang'] as $item) {
                $total += $item['price'] * $item['qty'];
            }

            $tax = 0;
            $delivery_fee = 0;

            if ($_SESSION['order_type'] === 'dine_in') {
                $tax = $total * 0.1;
            } elseif ($_SESSION['order_type'] === 'delivery') {
                $delivery_fee = 10000;
            }

            $grand_total = $total + $tax + $delivery_fee;

            echo json_encode([
                'success' => true,
                'total_items' => array_sum(array_column($_SESSION['keranjang'], 'qty')),
                'subtotal' => $total,
                'tax' => $tax,
                'delivery_fee' => $delivery_fee,
                'grand_total' => $grand_total
            ]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }

    if ($_POST['action'] === 'update_order_type') {
        $order_type = $_POST['order_type'];
        $_SESSION['order_type'] = $order_type;

        $total = 0;
        foreach ($_SESSION['keranjang'] as $item) {
            $total += $item['price'] * $item['qty'];
        }

        $tax = 0;
        $delivery_fee = 0;

        if ($order_type === 'dine_in') {
            $tax = $total * 0.1;
        } elseif ($order_type === 'delivery') {
            $delivery_fee = 10000;
        }

        $grand_total = $total + $tax + $delivery_fee;

        echo json_encode([
            'success' => true,
            'subtotal' => $total,
            'tax' => $tax,
            'delivery_fee' => $delivery_fee,
            'grand_total' => $grand_total
        ]);
        exit;
    }
}

$total = 0;
foreach ($_SESSION['keranjang'] as $item) {
    $total += $item['price'] * $item['qty'];
}

$tax = 0;
$delivery_fee = 0;

if ($_SESSION['order_type'] === 'dine_in') {
    $tax = $total * 0.1;
} elseif ($_SESSION['order_type'] === 'delivery') {
    $delivery_fee = 10000;
}

$grand_total = $total + $tax + $delivery_fee;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - KopiKawan</title>
    <link rel="stylesheet" href="payment.css">
</head>

<body>
    <div class="container">
        <header>
            <div class="logo">KopiKawan</div>
            <div class="nav-links">
                <a href="home.php">Home</a>
                <a href="home.php#menu">Menu</a>
                <a href="home.php#about">Tentang Kami</a>
                <a href="home.php#contact">Kontak</a>
            </div>
        </header>

        <button class="back-button" onclick="window.location.href='home.php'">Kembali ke Menu</button>

        <div class="payment-container">
            <div class="order-summary">
                <h2>Ringkasan Pesanan</h2>
                <div class="order-items" id="orderItems">
                    <?php if (empty($_SESSION['keranjang'])): ?>
                        <div class="empty-cart">
                            <i data-feather="shopping-cart"></i>
                            <p>Keranjang Anda kosong</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($_SESSION['keranjang'] as $name => $item): ?>
                            <div class="order-item" data-item="<?= htmlspecialchars($name) ?>">
                                <div class="item-image">
                                    <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($name) ?>">
                                </div>
                                <div class="item-details">
                                    <div class="item-name"><?= htmlspecialchars($name) ?></div>
                                    <div class="item-price">Rp <?= number_format($item['price']) ?></div>
                                    <div class="item-controls">
                                        <div class="quantity-controls">
                                            <button class="quantity-btn minus"
                                                onclick="updateQuantity('<?= htmlspecialchars($name) ?>', -1)">-</button>
                                            <span class="quantity-value"><?= $item['qty'] ?></span>
                                            <button class="quantity-btn plus"
                                                onclick="updateQuantity('<?= htmlspecialchars($name) ?>', 1)">+</button>
                                        </div>
                                        <button class="remove-btn"
                                            onclick="removeItem('<?= htmlspecialchars($name) ?>')">Hapus</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if (!empty($_SESSION['keranjang'])): ?>
                    <div class="order-total">
                        <div class="total-row">
                            <span>Subtotal</span>
                            <span id="subtotal">Rp <?= number_format($total) ?></span>
                        </div>
                        <div class="total-row" id="tax-row"
                            style="<?= ($_SESSION['order_type'] === 'dine_in') ? '' : 'display: none;' ?>">
                            <span>Pajak (10%)</span>
                            <span id="tax">Rp <?= number_format($tax) ?></span>
                        </div>
                        <div class="total-row" id="delivery-row"
                            style="<?= ($_SESSION['order_type'] === 'delivery') ? '' : 'display: none;' ?>">
                            <span>Biaya Pengiriman</span>
                            <span id="delivery-fee">Rp <?= number_format($delivery_fee) ?></span>
                        </div>
                        <div class="total-row final">
                            <span>Total</span>
                            <span id="grand-total">Rp <?= number_format($grand_total) ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($_SESSION['keranjang'])): ?>
                <div class="payment-methods">
                    <h2>Metode Pembayaran</h2>

                    <div class="order-type-selection">
                        <div class="order-type-title">Tipe Pesanan:</div>
                        <div class="order-type-options">
                            <button class="order-type-btn <?= $_SESSION['order_type'] === 'dine_in' ? 'selected' : '' ?>"
                                data-type="dine_in" onclick="updateOrderType('dine_in')">Makan di Tempat</button>
                            <button class="order-type-btn <?= $_SESSION['order_type'] === 'takeaway' ? 'selected' : '' ?>"
                                data-type="takeaway" onclick="updateOrderType('takeaway')">Take Away</button>
                            <button class="order-type-btn <?= $_SESSION['order_type'] === 'delivery' ? 'selected' : '' ?>"
                                data-type="delivery" onclick="updateOrderType('delivery')">Order / Delivery</button>
                        </div>
                    </div>

                    <!-- 🆕 FORM ALAMAT UNTUK DELIVERY -->
                    <div class="delivery-address" id="deliveryAddress"
                        style="<?= $_SESSION['order_type'] === 'delivery' ? '' : 'display: none;' ?>">
                        <h3 style="margin: 20px 0 15px 0; color: #4E342E;">Alamat Pengiriman</h3>
                        <div class="form-group">
                            <label for="deliveryName">Nama Penerima</label>
                            <input type="text" id="deliveryName" placeholder="Nama lengkap penerima">
                        </div>
                        <div class="form-group">
                            <label for="deliveryPhone">Nomor Telepon</label>
                            <input type="text" id="deliveryPhone" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="form-group">
                            <label for="deliveryAddressText">Alamat Lengkap</label>
                            <textarea id="deliveryAddressText" placeholder="Jl. Nama Jalan No. XX, Kecamatan, Kota"
                                rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="deliveryNotes">Catatan untuk Kurir</label>
                            <textarea id="deliveryNotes" placeholder="Contoh: Dekat pom bensin, rumah warna hijau"
                                rows="2"></textarea>
                        </div>
                    </div>

                    <div class="payment-option" data-method="credit">
                        <div class="payment-icon">💳</div>
                        <div class="payment-info">
                            <div class="payment-name">Kartu Kredit/Debit</div>
                        </div>
                    </div>
                    <div class="payment-option" data-method="ewallet">
                        <div class="payment-icon">📱</div>
                        <div class="payment-info">
                            <div class="payment-name">E-Wallet</div>
                        </div>
                    </div>
                    <div class="payment-option" data-method="bank">
                        <div class="payment-icon">🏦</div>
                        <div class="payment-info">
                            <div class="payment-name">Transfer Bank</div>
                        </div>
                    </div>

                    <div class="payment-details" id="creditDetails">
                        <div class="form-group">
                            <label for="cardNumber">Nomor Kartu</label>
                            <input type="text" id="cardNumber" placeholder="1234 5678 9012 3456" maxlength="19">
                        </div>
                        <div class="form-group">
                            <label for="cardName">Nama di Kartu</label>
                            <input type="text" id="cardName" placeholder="John Doe">
                        </div>
                        <div style="display: flex; gap: 15px;">
                            <div class="form-group" style="flex: 1;">
                                <label for="expiryDate">Tanggal Kadaluarsa</label>
                                <input type="text" id="expiryDate" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label for="cvv">CVV</label>
                                <input type="text" id="cvv" placeholder="123" maxlength="3">
                            </div>
                        </div>
                    </div>

                    <div class="payment-details" id="ewalletDetails">
                        <div class="form-group">
                            <label for="ewalletSelect">Pilih E-Wallet</label>
                            <select id="ewalletSelect">
                                <option value="">Pilih E-Wallet</option>
                                <option value="gopay">GoPay</option>
                                <option value="ovo">OVO</option>
                                <option value="dana">DANA</option>
                                <option value="linkaja">LinkAja</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="phoneNumber">Nomor Telepon</label>
                            <input type="text" id="phoneNumber" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>

                    <div class="payment-details" id="bankDetails">
                        <div class="form-group">
                            <label for="bankSelect">Pilih Bank</label>
                            <select id="bankSelect">
                                <option value="">Pilih Bank</option>
                                <option value="bca">BCA</option>
                                <option value="mandiri">Mandiri</option>
                                <option value="bni">BNI</option>
                                <option value="bri">BRI</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nomor Rekening</label>
                            <div style="background-color: #f0f0f0; padding: 10px; border-radius: 5px; font-weight: bold;">
                                1234567890 (KopiKawan)</div>
                        </div>
                    </div>

                    <button class="pay-button" id="payButton">Bayar Sekarang</button>
                </div>
            <?php else: ?>
                <div class="payment-methods">
                    <div class="cart-empty-message">Keranjang Anda kosong. Silakan tambahkan item terlebih dahulu.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="success-notification" id="successNotification">
        <div class="notification-content">
            <div class="notification-icon">✓</div>
            <h2 class="notification-title">Pembayaran Berhasil!</h2>
            <p class="notification-message">Terima kasih telah berbelanja di KopiKawan. Pesanan Anda sedang diproses.
            </p>
            <button class="home-button" id="homeButton">Kembali ke Home</button>
        </div>
    </div>

    <script src="https://unpkg.com/feather-icons"></script>
    <script src="payment.js"></script>
</body>

</html>