<?php
// =============================================
// نظام تحويل الأموال - نسخة متجاوبة مع قائمة جانبية
// =============================================

session_start();

$site_name = "موقع تبرع لأمراض الفشل الكلوي";
$site_name_en = "Renal Failure Donation Site";

// ========== اللغة ==========
$allowed_langs = ['ar', 'en'];
$lang = isset($_GET['lang']) && in_array($_GET['lang'], $allowed_langs) ? $_GET['lang'] : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar');
$_SESSION['lang'] = $lang;

$t = [
    'ar' => [
        'site_title' => $site_name,
        'login' => 'تسجيل الدخول',
        'username' => 'اسم المستخدم',
        'password' => 'كلمة المرور',
        'login_btn' => 'دخول',
        'dashboard' => 'الرئيسية',
        'admin' => 'الإدارة',
        'logout' => 'تسجيل خروج',
        'welcome' => 'مرحباً',
        'employee' => 'موظف',
        'manager' => 'مدير',
        'transfer_title' => 'تحويل الأموال إلى محفظة بايننس',
        'card_number' => 'رقم البطاقة',
        'amount' => 'المبلغ',
        'expiry' => 'تاريخ الانتهاء',
        'cvv' => 'CVV',
        'zip_code' => 'الرمز البريدي',
        'email' => 'البريد الإلكتروني',
        'first_name' => 'الاسم الأول',
        'last_name' => 'الاسم الأخير',
        'select_wallet' => 'اختيار محفظة بايننس',
        'transfer_btn' => 'تحويل مباشر (2D Secure)',
        'history' => 'آخر العمليات',
        'amount_table' => 'المبلغ',
        'wallet_table' => 'المحفظة',
        'status' => 'الحالة',
        'date' => 'التاريخ',
        'completed' => 'مكتمل',
        'no_transactions' => 'لا توجد عمليات',
        'admin_panel' => 'لوحة الإدارة',
        'add_wallet' => 'إضافة محفظة',
        'wallet_label' => 'اسم المحفظة',
        'wallet_address' => 'عنوان المحفظة',
        'add_btn' => 'إضافة',
        'add_user' => 'إضافة مستخدم',
        'full_name' => 'الاسم الكامل',
        'role' => 'الصلاحية',
        'user_role' => 'مستخدم عادي',
        'admin_role' => 'مدير',
        'users_list' => 'المستخدمين',
        'wallets_list' => 'المحافظ',
        'all_transactions' => 'جميع العمليات',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'actions' => 'إجراءات',
        'edit_user' => 'تعديل مستخدم',
        'edit_wallet' => 'تعديل محفظة',
        'save' => 'حفظ',
        'cancel' => 'إلغاء',
        'confirm_delete' => 'هل أنت متأكد من الحذف؟',
        'arabic' => 'العربية',
        'english' => 'English'
    ],
    'en' => [
        'site_title' => $site_name_en,
        'login' => 'Login',
        'username' => 'Username',
        'password' => 'Password',
        'login_btn' => 'Login',
        'dashboard' => 'Dashboard',
        'admin' => 'Admin',
        'logout' => 'Logout',
        'welcome' => 'Welcome',
        'employee' => 'Employee',
        'manager' => 'Admin',
        'transfer_title' => 'Transfer to Binance Wallet',
        'card_number' => 'Card Number',
        'amount' => 'Amount',
        'expiry' => 'Expiry Date',
        'cvv' => 'CVV',
        'zip_code' => 'Zip Code',
        'email' => 'Email',
        'first_name' => 'First Name',
        'last_name' => 'Last Name',
        'select_wallet' => 'Select Wallet',
        'transfer_btn' => 'Direct Transfer (2D Secure)',
        'history' => 'Recent Transactions',
        'amount_table' => 'Amount',
        'wallet_table' => 'Wallet',
        'status' => 'Status',
        'date' => 'Date',
        'completed' => 'Completed',
        'no_transactions' => 'No transactions',
        'admin_panel' => 'Admin Panel',
        'add_wallet' => 'Add Wallet',
        'wallet_label' => 'Wallet Label',
        'wallet_address' => 'Wallet Address',
        'add_btn' => 'Add',
        'add_user' => 'Add User',
        'full_name' => 'Full Name',
        'role' => 'Role',
        'user_role' => 'Regular User',
        'admin_role' => 'Admin',
        'users_list' => 'Users',
        'wallets_list' => 'Wallets',
        'all_transactions' => 'All Transactions',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'actions' => 'Actions',
        'edit_user' => 'Edit User',
        'edit_wallet' => 'Edit Wallet',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'confirm_delete' => 'Are you sure?',
        'arabic' => 'العربية',
        'english' => 'English'
    ]
];
$trans = $t[$lang];

// ========== قاعدة بيانات SQLite ==========
$db_file = __DIR__ . '/database.sqlite';
$conn = new PDO("sqlite:" . $db_file);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$conn->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    role TEXT DEFAULT 'user',
    full_name TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$conn->exec("CREATE TABLE IF NOT EXISTS wallets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    wallet_address TEXT NOT NULL,
    wallet_label TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$conn->exec("CREATE TABLE IF NOT EXISTS transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    wallet_id INTEGER,
    card_number TEXT,
    card_holder_first TEXT,
    card_holder_last TEXT,
    amount REAL,
    email TEXT,
    zip_code TEXT,
    status TEXT DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$stmt = $conn->query("SELECT COUNT(*) FROM users");
if ($stmt->fetch()[0] == 0) {
    $hashed = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->exec("INSERT INTO users (username, password, role, full_name) VALUES ('admin', '$hashed', 'admin', 'Administrator')");
    $conn->exec("INSERT INTO wallets (wallet_address, wallet_label) VALUES ('0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb5', 'Main Wallet')");
}

// معالجة تسجيل الدخول
if (isset($_POST['login']) && !isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute(['username' => $_POST['username']]);
    $user = $stmt->fetch();
    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        header("Location: ?page=dashboard&lang=$lang");
        exit();
    } else {
        $error = $lang == 'ar' ? "بيانات خاطئة" : "Invalid credentials";
    }
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ?page=login&lang=$lang");
    exit();
}

// معالجة التحويل
if (isset($_POST['transfer']) && isset($_SESSION['user_id'])) {
    $card = '****' . substr(preg_replace('/[^0-9]/', '', $_POST['card_number']), -4);
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, wallet_id, card_number, card_holder_first, card_holder_last, amount, email, zip_code) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$_SESSION['user_id'], $_POST['wallet_id'], $card, $_POST['first_name'], $_POST['last_name'], $_POST['amount'], $_POST['email'], $_POST['zip_code']]);
    $success = ($lang == 'ar' ? "✅ تم التحويل بنجاح! المبلغ: $" : "✅ Transfer successful! Amount: $") . $_POST['amount'];
}

// إدارة المدير
if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    if (isset($_POST['update_user'])) {
        $conn->prepare("UPDATE users SET username=?, full_name=?, role=? WHERE id=?")->execute([$_POST['username'], $_POST['full_name'], $_POST['role'], $_POST['user_id']]);
        $admin_success = $lang == 'ar' ? "تم تحديث المستخدم" : "User updated";
    }
    if (isset($_GET['delete_user']) && $_GET['delete_user'] != $_SESSION['user_id']) {
        $conn->prepare("DELETE FROM users WHERE id=?")->execute([$_GET['delete_user']]);
        header("Location: ?page=admin&lang=$lang");
        exit();
    }
    if (isset($_POST['update_wallet'])) {
        $conn->prepare("UPDATE wallets SET wallet_label=?, wallet_address=? WHERE id=?")->execute([$_POST['wallet_label'], $_POST['wallet_address'], $_POST['wallet_id']]);
        $admin_success = $lang == 'ar' ? "تم تحديث المحفظة" : "Wallet updated";
    }
    if (isset($_GET['delete_wallet'])) {
        $conn->prepare("DELETE FROM wallets WHERE id=?")->execute([$_GET['delete_wallet']]);
        header("Location: ?page=admin&lang=$lang");
        exit();
    }
    if (isset($_POST['add_user'])) {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        try {
            $conn->prepare("INSERT INTO users (username, password, role, full_name) VALUES (?,?,?,?)")->execute([$_POST['username'], $hashed, $_POST['role'], $_POST['full_name']]);
            $admin_success = $lang == 'ar' ? "✅ تم إضافة المستخدم" : "User added";
        } catch(PDOException $e) {
            $admin_error = $lang == 'ar' ? "❌ اسم المستخدم موجود" : "Username exists";
        }
    }
    if (isset($_POST['add_wallet'])) {
        $conn->prepare("INSERT INTO wallets (wallet_address, wallet_label) VALUES (?,?)")->execute([$_POST['wallet_address'], $_POST['wallet_label']]);
        $admin_success = $lang == 'ar' ? "✅ تم إضافة المحفظة" : "Wallet added";
    }
}

// جلب البيانات
$wallets = $conn->query("SELECT * FROM wallets ORDER BY created_at DESC")->fetchAll();
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT t.*, w.wallet_label FROM transactions t LEFT JOIN wallets w ON t.wallet_id = w.id WHERE t.user_id = ? ORDER BY t.created_at DESC LIMIT 20");
    $stmt->execute([$_SESSION['user_id']]);
    $transactions = $stmt->fetchAll();
}
if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $all_users = $conn->query("SELECT id, username, role, full_name, created_at FROM users ORDER BY created_at DESC")->fetchAll();
    $all_wallets = $conn->query("SELECT * FROM wallets ORDER BY created_at DESC")->fetchAll();
    $all_transactions = $conn->query("SELECT t.*, u.username, w.wallet_label FROM transactions t LEFT JOIN users u ON t.user_id = u.id LEFT JOIN wallets w ON t.wallet_id = w.id ORDER BY t.created_at DESC LIMIT 50")->fetchAll();
}

$page = $_GET['page'] ?? (isset($_SESSION['user_id']) ? 'dashboard' : 'login');
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang == 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= $trans['site_title'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        /* القائمة الجانبية (Offcanvas) */
        .offcanvas {
            max-width: 280px;
            background: #2d3748;
            color: white;
        }
        .offcanvas .nav-link {
            color: #cbd5e0;
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 5px;
        }
        .offcanvas .nav-link:hover, .offcanvas .nav-link.active {
            background: #4a5568;
            color: white;
        }
        /* شريط علوي */
        .top-bar {
            background: rgba(45, 55, 72, 0.95);
            backdrop-filter: blur(5px);
            padding: 12px 20px;
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .site-title {
            font-size: 1.4rem;
            font-weight: bold;
            color: white;
        }
        .menu-icon {
            font-size: 1.8rem;
            cursor: pointer;
            color: white;
        }
        /* المحتوى */
        .content-wrapper {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }
        /* البطاقات */
        .card {
            border-radius: 20px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            border: none;
        }
        .card-header {
            background: #4a5568;
            color: white;
            font-weight: bold;
            border-radius: 20px 20px 0 0 !important;
            padding: 15px 20px;
        }
        input, select, button {
            border-radius: 12px !important;
            padding: 12px !important;
            margin-bottom: 12px;
        }
        .btn {
            font-weight: bold;
        }
        /* جداول متجاوبة */
        .table-responsive-custom {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .table {
            min-width: 500px;
        }
        .status-badge {
            background: #28a745;
            padding: 5px 12px;
            border-radius: 30px;
            color: white;
            font-size: 12px;
        }
        .action-icons a {
            margin: 0 5px;
            color: #667eea;
        }
        /* شاشات صغيرة */
        @media (max-width: 768px) {
            .site-title { font-size: 1rem; }
            .content-wrapper { padding: 10px; }
            .card-header { font-size: 1rem; }
        }
    </style>
</head>
<body>

<!-- شريط علوي -->
<div class="top-bar">
    <div class="site-title"><?= $trans['site_title'] ?></div>
    <div class="d-flex align-items-center gap-3">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span class="text-white small d-none d-sm-block"><?= $trans['welcome'] ?> <?= htmlspecialchars($_SESSION['username']) ?></span>
        <?php endif; ?>
        <div class="menu-icon" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
            <i class="fas fa-bars"></i>
        </div>
    </div>
</div>

<!-- القائمة الجانبية (Offcanvas) -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="sidebarMenuLabel"><?= $trans['site_title'] ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="nav flex-column">
            <?php if (isset($_SESSION['user_id'])): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page == 'dashboard' ? 'active' : '' ?>" href="?page=dashboard&lang=<?= $lang ?>">
                        <i class="fas fa-home"></i> <?= $trans['dashboard'] ?>
                    </a>
                </li>
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page == 'admin' ? 'active' : '' ?>" href="?page=admin&lang=<?= $lang ?>">
                        <i class="fas fa-cog"></i> <?= $trans['admin'] ?>
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="?lang=<?= $lang == 'ar' ? 'en' : 'ar' ?>&page=<?= $page ?>">
                        <i class="fas fa-globe"></i> <?= $lang == 'ar' ? 'English' : 'العربية' ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-danger" href="?logout=1&lang=<?= $lang ?>">
                        <i class="fas fa-sign-out-alt"></i> <?= $trans['logout'] ?>
                    </a>
                </li>
            <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link" href="?page=login&lang=<?= $lang ?>">
                        <i class="fas fa-sign-in-alt"></i> <?= $trans['login'] ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="?lang=<?= $lang == 'ar' ? 'en' : 'ar' ?>&page=login">
                        <i class="fas fa-globe"></i> <?= $lang == 'ar' ? 'English' : 'العربية' ?>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</div>

<div class="content-wrapper">
    <?php if (isset($success)): ?>
        <div class="alert alert-success text-center"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger text-center"><?= $error ?></div>
    <?php endif; ?>
    <?php if (isset($admin_success)): ?>
        <div class="alert alert-success"><?= $admin_success ?></div>
    <?php endif; ?>
    <?php if (isset($admin_error)): ?>
        <div class="alert alert-danger"><?= $admin_error ?></div>
    <?php endif; ?>

    <?php if ($page == 'login' || !isset($_SESSION['user_id'])): ?>
    <!-- صفحة تسجيل الدخول -->
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-6 col-lg-5">
            <div class="card">
                <div class="card-header text-center"><?= $trans['login'] ?></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="text" name="username" class="form-control" placeholder="<?= $trans['username'] ?>" required>
                        <input type="password" name="password" class="form-control" placeholder="<?= $trans['password'] ?>" required>
                        <button type="submit" name="login" class="btn btn-primary w-100"><?= $trans['login_btn'] ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($page == 'dashboard'): ?>
    <!-- لوحة التحكم -->
    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card">
                <div class="card-header"><?= $trans['transfer_title'] ?></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-2">
                            <div class="col-12 col-md-8"><input type="text" name="card_number" class="form-control" placeholder="<?= $trans['card_number'] ?>" required></div>
                            <div class="col-12 col-md-4"><input type="number" name="amount" class="form-control" placeholder="<?= $trans['amount'] ?>" step="0.01" required></div>
                            <div class="col-6 col-md-4"><input type="text" name="expiry" class="form-control" placeholder="<?= $trans['expiry'] ?> (MM/YY)" maxlength="5" required></div>
                            <div class="col-6 col-md-2"><input type="text" name="cvv" class="form-control" placeholder="<?= $trans['cvv'] ?>" required></div>
                            <div class="col-12 col-md-3"><input type="text" name="zip_code" class="form-control" placeholder="<?= $trans['zip_code'] ?>" required></div>
                            <div class="col-12 col-md-3"><input type="email" name="email" class="form-control" placeholder="<?= $trans['email'] ?>" required></div>
                            <div class="col-12 col-md-6"><input type="text" name="first_name" class="form-control" placeholder="<?= $trans['first_name'] ?>" required></div>
                            <div class="col-12 col-md-6"><input type="text" name="last_name" class="form-control" placeholder="<?= $trans['last_name'] ?>" required></div>
                            <div class="col-12">
                                <select name="wallet_id" class="form-control" required>
                                    <option value=""><?= $trans['select_wallet'] ?></option>
                                    <?php foreach ($wallets as $w): ?>
                                        <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['wallet_label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="transfer" class="btn btn-success w-100"><?= $trans['transfer_btn'] ?></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-header"><?= $trans['history'] ?></div>
                <div class="card-body">
                    <?php if (count($transactions) > 0): ?>
                    <div class="table-responsive-custom">
                        <table class="table table-striped">
                            <thead><tr><th><?= $trans['amount_table'] ?></th><th><?= $trans['wallet_table'] ?></th><th><?= $trans['status'] ?></th><th><?= $trans['date'] ?></th></tr></thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                <tr><td><?= number_format($t['amount'], 2) ?> $</td><td><?= htmlspecialchars($t['wallet_label'] ?? '-') ?></td><td><span class="status-badge"><?= $trans['completed'] ?></span></td><td><?= date('Y-m-d', strtotime($t['created_at'])) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <p class="text-muted text-center"><?= $trans['no_transactions'] ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($page == 'admin' && isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
    <!-- صفحة الإدارة المتطورة -->
    <h3 class="text-white mb-3"><?= $trans['admin_panel'] ?></h3>
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="card"><div class="card-header">➕ <?= $trans['add_wallet'] ?></div><div class="card-body"><form method="POST"><input type="text" name="wallet_label" class="form-control" placeholder="<?= $trans['wallet_label'] ?>" required><input type="text" name="wallet_address" class="form-control" placeholder="<?= $trans['wallet_address'] ?>" required><button type="submit" name="add_wallet" class="btn btn-primary w-100"><?= $trans['add_btn'] ?></button></form></div></div>
        </div>
        <div class="col-12 col-md-6">
            <div class="card"><div class="card-header">➕ <?= $trans['add_user'] ?></div><div class="card-body"><form method="POST"><input type="text" name="username" class="form-control" placeholder="<?= $trans['username'] ?>" required><input type="text" name="full_name" class="form-control" placeholder="<?= $trans['full_name'] ?>"><input type="password" name="password" class="form-control" placeholder="<?= $trans['password'] ?>" required><select name="role" class="form-control"><option value="user"><?= $trans['user_role'] ?></option><option value="admin"><?= $trans['admin_role'] ?></option></select><button type="submit" name="add_user" class="btn btn-warning w-100"><?= $trans['add_btn'] ?></button></form></div></div>
        </div>
    </div>
    <!-- جدول المستخدمين -->
    <div class="card mt-3"><div class="card-header">👥 <?= $trans['users_list'] ?></div><div class="card-body"><div class="table-responsive-custom"><table class="table table-striped"><thead><tr><th><?= $trans['username'] ?></th><th><?= $trans['full_name'] ?></th><th><?= $trans['role'] ?></th><th><?= $trans['actions'] ?></th></tr></thead><tbody><?php foreach ($all_users as $u): ?><tr><td><?= htmlspecialchars($u['username']) ?></td><td><?= htmlspecialchars($u['full_name']) ?></td><td><?= $u['role'] == 'admin' ? $trans['admin_role'] : $trans['user_role'] ?></td><td class="action-icons"><a href="#" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $u['id'] ?>"><i class="fas fa-edit"></i> <?= $trans['edit'] ?></a> <?php if ($u['id'] != $_SESSION['user_id']): ?><a href="?page=admin&delete_user=<?= $u['id'] ?>&lang=<?= $lang ?>" onclick="return confirm('<?= $trans['confirm_delete'] ?>')"><i class="fas fa-trash-alt text-danger"></i> <?= $trans['delete'] ?></a><?php endif; ?></td></tr>
    <!-- Modal edit -->
    <div class="modal fade" id="editUserModal<?= $u['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5><?= $trans['edit_user'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><form method="POST"><div class="modal-body"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="text" name="username" class="form-control mb-2" value="<?= htmlspecialchars($u['username']) ?>" required><input type="text" name="full_name" class="form-control mb-2" value="<?= htmlspecialchars($u['full_name']) ?>"><select name="role" class="form-control mb-2"><option value="user" <?= $u['role']=='user'?'selected':'' ?>><?= $trans['user_role'] ?></option><option value="admin" <?= $u['role']=='admin'?'selected':'' ?>><?= $trans['admin_role'] ?></option></select></div><div class="modal-footer"><button type="submit" name="update_user" class="btn btn-primary"><?= $trans['save'] ?></button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $trans['cancel'] ?></button></div></form></div></div></div>
    <?php endforeach; ?></tbody></table></div></div></div>
    <!-- جدول المحافظ -->
    <div class="card mt-3"><div class="card-header">📜 <?= $trans['wallets_list'] ?></div><div class="card-body"><div class="table-responsive-custom"><table class="table table-striped"><thead><tr><th><?= $trans['wallet_label'] ?></th><th><?= $trans['wallet_address'] ?></th><th><?= $trans['actions'] ?></th></tr></thead><tbody><?php foreach ($all_wallets as $w): ?><tr><td><?= htmlspecialchars($w['wallet_label']) ?></td><td><small><?= htmlspecialchars($w['wallet_address']) ?></small></td><td class="action-icons"><a href="#" data-bs-toggle="modal" data-bs-target="#editWalletModal<?= $w['id'] ?>"><i class="fas fa-edit"></i> <?= $trans['edit'] ?></a> <a href="?page=admin&delete_wallet=<?= $w['id'] ?>&lang=<?= $lang ?>" onclick="return confirm('<?= $trans['confirm_delete'] ?>')"><i class="fas fa-trash-alt text-danger"></i> <?= $trans['delete'] ?></a></td></tr>
    <div class="modal fade" id="editWalletModal<?= $w['id'] ?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5><?= $trans['edit_wallet'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><form method="POST"><div class="modal-body"><input type="hidden" name="wallet_id" value="<?= $w['id'] ?>"><input type="text" name="wallet_label" class="form-control mb-2" value="<?= htmlspecialchars($w['wallet_label']) ?>" required><input type="text" name="wallet_address" class="form-control mb-2" value="<?= htmlspecialchars($w['wallet_address']) ?>" required></div><div class="modal-footer"><button type="submit" name="update_wallet" class="btn btn-primary"><?= $trans['save'] ?></button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= $trans['cancel'] ?></button></div></form></div></div></div>
    <?php endforeach; ?></tbody></table></div></div></div>
    <!-- جدول جميع العمليات -->
    <div class="card mt-3"><div class="card-header">📊 <?= $trans['all_transactions'] ?></div><div class="card-body"><div class="table-responsive-custom"><table class="table table-striped"><thead><tr><th>#</th><th><?= $trans['username'] ?></th><th><?= $trans['amount_table'] ?></th><th><?= $trans['wallet_table'] ?></th><th><?= $trans['status'] ?></th><th><?= $trans['date'] ?></th></tr></thead><tbody><?php foreach ($all_transactions as $tr): ?><tr><td><?= $tr['id'] ?></td><td><?= htmlspecialchars($tr['username'] ?? '-') ?></td><td><?= number_format($tr['amount'], 2) ?> $</td><td><?= htmlspecialchars($tr['wallet_label'] ?? '-') ?></td><td><span class="status-badge"><?= $trans['completed'] ?></span></td><td><?= $tr['created_at'] ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>