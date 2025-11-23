<?php
session_start();
include("config.php");

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE username='$username' LIMIT 1";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);

    if (!$row) {
        $error = "Username tidak ditemukan.";
    } elseif (!password_verify($password, $row['password'])) {
        $error = "Password salah.";
    } else {
        $_SESSION['username'] = $row['username'];
        $_SESSION['user_id'] = $row['id'];
        header("Location: home.php");
        exit;
    }
}

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' OR email='$email'");
    if (mysqli_num_rows($check) > 0) {
        $error = "Username atau email sudah terdaftar.";
    } else {
        $query = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password')";
        if (mysqli_query($conn, $query)) {
            $_SESSION['username'] = $username;
            $_SESSION['user_id'] = mysqli_insert_id($conn);
            header("Location: home.php");
            exit;
        } else {
            $error = "Gagal membuat akun: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kopi Kawan - Masuk atau Daftar</title>
    <link rel="stylesheet" href="login.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <div class="login-card">
        <div class="contact-side">
            <h2>Kopi Kawan</h2>
            <p>
                Kopi Kawan hadir bukan hanya sebagai secangkir kopi, melainkan sebagai teman dalam setapak langkah. <br>
                Di tengah kesibukan atau kesunyian, kami hadirkan kehangatan yang menemani, menenangkan, dan
                menginspirasi—setiap hari, tanpa henti.
            </p>

            <div class="contact-info">
                <p><i class="fas fa-map-marker-alt"></i> Bogor, Indonesia</p>
                <p><i class="fas fa-envelope"></i> algantengt@gmail.com</p>
                <p><i class="fas fa-phone"></i> +62 856-9477-3980</p>
            </div>

            <div class="social-media">
                <p>Ikuti kami</p>
                <div class="social-icons">
                    <a href="https://www.facebook.com/share/1QJqBCErhm/" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://x.com/Kopikawan67?t=cfoXoKytrnJRjmI8FXJVhQ&s=09" target="_blank"><i class="fab fa-twitter"></i></a>
                    <a href="https://www.instagram.com/allajaay/#" target="_blank"><i class="fab fa-instagram"></i></a>
                    <a href="https://www.tiktok.com/@alfasukasad?_t=ZS-8zTb9wt5qMS&_r=1" target="_blank"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
        </div>

        <div class="form-side" id="form-side">
            <!-- Login Form -->
            <div class="form-container" id="login-form">
                <h3>Masuk ke Akun Anda</h3>
                <?php if ($error && !isset($_POST['register'])) echo "<p class='error'>$error</p>"; ?>
                <form method="POST">
                    <div class="input-group">
                        <label>Nama Pengguna</label>
                        <input type="text" name="username" required />
                    </div>
                    <div class="input-group">
                        <label>Kata Sandi</label>
                        <input type="password" name="password" required />
                    </div>
                    <button type="submit" name="login" class="sign-in-button">Masuk</button>
                </form>
                <p class="switch-form">Belum punya akun? <a href="#" onclick="showRegister()">Daftar sekarang</a></p>
            </div>

            <!-- Register Form -->
            <div class="form-container" id="register-form">
                <h3>Buat Akun Baru</h3>
                <?php if ($error && isset($_POST['register'])) echo "<p class='error'>$error</p>"; ?>
                <form method="POST">
                    <div class="input-group">
                        <label>Nama Pengguna</label>
                        <input type="text" name="username" required />
                    </div>
                    <div class="input-group">
                        <label>Email</label>
                        <input type="email" name="email" required />
                    </div>
                    <div class="input-group">
                        <label>Kata Sandi</label>
                        <input type="password" name="password" required />
                    </div>
                    <button type="submit" name="register" class="sign-in-button">Daftar</button>
                </form>
                <p class="switch-form">Sudah punya akun? <a href="#" onclick="showLogin()">Masuk di sini</a></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const formSide = document.getElementById('form-side');
        
        function showRegister() { 
            formSide.classList.add('active-register'); 
        }
        
        function showLogin() { 
            formSide.classList.remove('active-register'); 
        }

        // SweetAlert notifications
        const error = "<?php echo $error; ?>";
        if (error === "Username tidak ditemukan.") {
            Swal.fire({
                icon: 'warning',
                title: 'Akun tidak ditemukan',
                text: 'Username yang Anda masukkan belum terdaftar.',
                showConfirmButton: false,
                timer: 3000,
                toast: true,
                position: 'top-end',
                background: '#3d2817',
                color: '#fff',
                iconColor: '#d4a373'
            });
        } else if (error === "Password salah.") {
            Swal.fire({
                icon: 'error',
                title: 'Kata sandi salah',
                text: 'Periksa kembali kata sandi Anda.',
                showConfirmButton: false,
                timer: 3000,
                toast: true,
                position: 'top-end',
                background: '#3d2817',
                color: '#fff',
                iconColor: '#ff9f9f'
            });
        } else if (error === "Username atau email sudah terdaftar.") {
            Swal.fire({
                icon: 'warning',
                title: 'Akun sudah ada',
                text: 'Username atau email sudah terdaftar.',
                showConfirmButton: false,
                timer: 3000,
                toast: true,
                position: 'top-end',
                background: '#3d2817',
                color: '#fff',
                iconColor: '#d4a373'
            });
        }
    </script>
</body>
</html>