<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false];

    if ($_POST['action'] === 'add') {
        $name = $_POST['name'];
        $price = (int) $_POST['price'];
        $image = $_POST['image'];
        if (!isset($_SESSION['keranjang'][$name])) {
            $_SESSION['keranjang'][$name] = ['qty' => 0, 'price' => $price, 'image' => $image];
        }
        $_SESSION['keranjang'][$name]['qty']++;
        $response = ['success' => true, 'total_items' => array_sum(array_column($_SESSION['keranjang'], 'qty'))];
    } elseif ($_POST['action'] === 'update_qty') {
        $name = $_POST['name'];
        $qty = (int) $_POST['qty'];
        if (isset($_SESSION['keranjang'][$name])) {
            if ($qty <= 0) {
                unset($_SESSION['keranjang'][$name]);
            } else {
                $_SESSION['keranjang'][$name]['qty'] = $qty;
            }
            $response = ['success' => true, 'total_items' => array_sum(array_column($_SESSION['keranjang'], 'qty'))];
        }
    } elseif ($_POST['action'] === 'remove') {
        $name = $_POST['name'];
        unset($_SESSION['keranjang'][$name]);
        $response = ['success' => true, 'total_items' => array_sum(array_column($_SESSION['keranjang'], 'qty'))];
    } elseif ($_POST['action'] === 'get_cart') {
        $response = ['success' => true, 'items' => $_SESSION['keranjang'], 'total_items' => array_sum(array_column($_SESSION['keranjang'], 'qty'))];
    } elseif ($_POST['action'] === 'clear_cart') {
        $_SESSION['keranjang'] = [];
        $response = ['success' => true, 'total_items' => 0];
    }

    echo json_encode($response);
    exit;
}

require 'config.php';
$sql = "SELECT p.*, c.name AS category_name 
         FROM products p 
         LEFT JOIN categories c ON p.category_id = c.id 
         WHERE p.is_active = 1 
         ORDER BY p.category_id, p.name";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kopi Kawan</title>
    <link rel="stylesheet" href="home.css">
    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Bai+Jamjuree:wght@400;600;700&family=Poppins:wght@300;400;700&display=swap"
        rel="stylesheet" />
    <style>
        /* Additional inline styles for immediate fixes */
        .add-btn:active,
        .sugar-btn:active {
            transform: scale(0.95) !important;
        }

        /* Ensure buttons are visible and clickable */
        .coffee-card * {
            pointer-events: auto !important;
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <a href="" class="navbar-logo">kopi<span>kawan</span>.</a>

        <div class="navbar-nav">
            <a href="#home">Home</a>
            <a href="#about">Tentang Kami</a>
            <a href="#menu">Menu</a>
            <a href="#contact">Kontak</a>
        </div>

        <div class="navbar-extra">
            <a href="#" id="search-toggle" class="nav-icon search-toggle">
                <i data-feather="search"></i>
            </a>

            <div class="search-box" id="search-box">
                <input type="text" id="search-input" placeholder="Cari menu favorit Anda..." autocomplete="off">
                <a href="#" id="search-btn" class="nav-icon search-btn">
                    <i data-feather="search"></i>
                </a>
            </div>
            <a href="#" id="shopping-cart" class="nav-icon"
                style="position: relative; display: inline-flex; align-items: center;">
                <i data-feather="shopping-cart"></i>
                <?php
                $total_items = array_sum(array_column($_SESSION['keranjang'], 'qty'));
                if ($total_items > 0): ?>
                    <span id="cart-badge" class="badge-cart"
                        style="position: absolute; top: -8px; right: -8px; background: #ff4444; color: white; border-radius: 50%; padding: 3px 7px; font-size: 0.7rem; font-weight: bold; min-width: 18px; height: 18px; text-align: center; line-height: 1; border: 2px solid #2c2c2c; z-index: 1000;">
                        <?= $total_items ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="#" id="profile-toggle" class="nav-icon"><i data-feather="user"></i>
                <?php echo htmlspecialchars($_SESSION['username']); ?></a>
            <a href="#" id="hamburger-menu" class="nav-icon"><i data-feather="menu"></i></a>
        </div>

        <div class="profile-dropdown" id="profile-dropdown">
            <div class="profile-header">
                <?php echo strtoupper(htmlspecialchars($_SESSION['username'])); ?>
            </div>
            <ul class="profile-options">
                <li><i data-feather="user"></i> Profil Saya</li>
                <li><i data-feather="refresh-cw"></i> Riwayat</li>
                <li class="logout" onclick="window.location.href='logout.php'"><i data-feather="log-out"></i> Logout
                </li>
            </ul>
        </div>
    </nav>

    <section class="hero" id="home">
        <main class="content">
            <h1>satu tegukan kopi kawan sejuta inspirasi</h1>
            <p>Satu tegukan kopi kawan sejuta <span>inspirasi</span></p>
            <a href="#menu" class="cta">Beli Sekarang!</a>
        </main>
    </section>

    <section id="about" class="about">
        <h2><span>Tentang</span> Kami</h2>
        <div class="row">
            <div class="about-img">
                <img src="foto/about kami coffe.jpg" alt="Tentang Kami">
            </div>
            <div class="content">
                <h3>Kenapa memilih kopi kami?</h3>
                <p>Karena kopi kami memberikan sensasi setiap tegukan memberikan cita rasa yang sangat autentik untuk
                    dihabiskan dengan anda menikmati kopi ini bisa membuat merasa tenang dan meredakan keluh kesah.</p>
                <p>Mungkin dengan adanya kopi kawan bisa membuat anda berkawan dengan pembeli lainnya dan bisa lebih
                    meningkatkan bersosialisasi, dan adanya kopi kawan bisa menemani anda dengan nyaman untuk
                    berinteraksi.</p>
            </div>
        </div>
    </section>

    <section id="menu" class="menu">
        <h2><span>Menu</span> Kami</h2>
        <p>Menu kami dibuat dengan sepenuh hati dengan tangan barista kami.</p>

        <div class="menu-section">
            <div class="menu-container">
                <?php
                $current_category = '';
                while ($p = mysqli_fetch_assoc($result)):
                    if ($current_category !== $p['category_name']) {
                        if ($current_category !== '')
                            echo '</div>';
                        $current_category = $p['category_name'];
                        echo "<h3 class='category-title'>" . htmlspecialchars($current_category) . "</h3>";
                        echo "<div class='menu-grid'>";
                    }
                    ?>
                    <div class="coffee-card" data-name="<?= htmlspecialchars($p['name']) ?>"
                        data-price="<?= $p['price'] ?>">
                        <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                        <h3><?= htmlspecialchars($p['name']) ?></h3>
                        <p>IDR <?= number_format($p['price']) ?></p>

                        <?php if ($p['sugar_options']):
                            $sugars = json_decode($p['sugar_options'], true);
                            ?>
                            <div class="sugar-selector">
                                <h3 class="sugar-label">Pilih Gula:</h3>
                                <div class="sugar-buttons">
                                    <?php foreach ($sugars as $i => $sugar): ?>
                                        <button class="sugar-btn <?= $i === 0 ? 'active' : '' ?>"
                                            data-sugar="<?= htmlspecialchars($sugar) ?>">
                                            <?= htmlspecialchars($sugar) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <button class="add-btn"
                            onclick="addMenuToCart('<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>', <?= $p['price'] ?>, '<?= htmlspecialchars($p['image'], ENT_QUOTES) ?>', this)">
                            + Tambah
                        </button>
                    </div>
                    <?php
                endwhile;
                if ($current_category !== '')
                    echo '</div>';
                ?>
            </div>
        </div>
    </section>

    <section id="contact" class="contact">
        <h2><span>Kontak</span> Kami</h2>
        <p>Hubungi kami untuk informasi lebih lanjut atau reservasi.</p>

        <div class="row">
            <iframe
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126748.56347862248!2d107.57311709235512!3d-6.903444341687889!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e68e6398252477f%3A0x146a1f93d3e815b2!2sBandung%2C%20Bandung%20City%2C%20West%20Java!5e0!3m2!1sen!2sid!4v1672408575523!5m2!1sen!2sid"
                allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="map"></iframe>

            <form action="">
                <div class="input-group">
                    <i data-feather="user"></i>
                    <input type="text" placeholder="nama" required>
                </div>
                <div class="input-group">
                    <i data-feather="mail"></i>
                    <input type="email" placeholder="email" required>
                </div>
                <div class="input-group">
                    <i data-feather="phone"></i>
                    <input type="tel" placeholder="no hp" required>
                </div>
                <button type="submit" class="btn">kirim pesan</button>
            </form>
        </div>
    </section>

    <div class="modal-cart" id="cart-modal">
        <div class="cart-container">
            <button class="close-cart"><i data-feather="x"></i></button>
            <div class="cart-header">
                <h2>Keranjang Belanja</h2>
            </div>
            <div id="cart-items">
            </div>
            <div class="cart-total">
                Total: <span id="cart-total">IDR 0</span>
            </div>
            <button class="checkout-btn" onclick="window.location.href='payment.php'">Lanjut ke Pembayaran</button>
        </div>
    </div>

    <footer>
        <div class="socials">
            <a href="https://www.instagram.com/allajaay/#"><i data-feather="instagram"></i></a>
            <a href="https://x.com/Kopikawan67?t=cfoXoKytrnJRjmI8FXJVhQ&s=09"><i data-feather="twitter"></i></a>
            <a href="https://www.facebook.com/share/1QJqBCErhm/"><i data-feather="facebook"></i></a>
        </div>

        <div class="links">
            <a href="#home">Home</a>
            <a href="#about">Tentang Kami</a>
            <a href="#menu">Menu</a>
            <a href="#contact">Kontak</a>
        </div>

        <div class="credit">
            <p>Created by <a href="">MUHAMAD ALFA HAFID</a>. | © 2025.</p>
        </div>
    </footer>

    <script src="home.js"></script>
</body>

</html>