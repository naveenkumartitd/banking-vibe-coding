<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

$user = current_user();
if (!$user) {
    set_flash_error('Session expired. Please login again.');
    redirect('login.php');
}

$stmt = db()->prepare('SELECT id, full_name, username, email, phone, dob, account_number FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

if (!$profile) {
    set_flash_error('User profile not found.');
    redirect('dashboard.php');
}

$errors = [];
$success = flash_success();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $dob = trim((string) ($_POST['dob'] ?? ''));

    if (mb_strlen($fullName) < 3) {
        $errors[] = 'Full name must have at least 3 characters.';
    }

    if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $errors[] = 'Phone number must contain 10 to 15 digits.';
    }

    if ($dob === '' || strtotime($dob) === false) {
        $errors[] = 'Date of birth is required.';
    } elseif (strtotime($dob) > time()) {
        $errors[] = 'Date of birth cannot be in the future.';
    }

    if (!$errors) {
        $update = db()->prepare('UPDATE users SET full_name = ?, phone = ?, dob = ? WHERE id = ?');
        $update->bind_param('sssi', $fullName, $phone, $dob, $user['id']);
        $update->execute();

        $_SESSION['user_name'] = $fullName;
        set_flash_success('Profile updated successfully.');
        redirect('profile.php');
    }

    $profile['full_name'] = $fullName;
    $profile['phone'] = $phone;
    $profile['dob'] = $dob;
}

$pageTitle = 'Edit Profile';
require __DIR__ . '/partials/header.php';
?>
<section class="panel" style="max-width: 700px; margin-inline: auto;">
    <h2>Edit Profile</h2>
    <p class="muted">Update your account details.</p>

    <?php if ($success): ?>
        <div class="flash success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="flash error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" autocomplete="off">
        <div>
            <label for="full_name">Full Name</label>
            <input id="full_name" name="full_name" type="text" value="<?= e((string) $profile['full_name']) ?>" required>
        </div>

        <div class="row-2">
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" value="<?= e((string) $profile['email']) ?>" disabled>
            </div>
            <div>
                <label for="username">Username</label>
                <input id="username" type="text" value="<?= e((string) $profile['username']) ?>" disabled>
            </div>
        </div>

        <div class="row-2">
            <div>
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" value="<?= e((string) $profile['phone']) ?>" required>
            </div>
            <div>
                <label for="dob">Date of Birth</label>
                <input id="dob" name="dob" type="date" value="<?= e((string) $profile['dob']) ?>" required>
            </div>
        </div>

        <div>
            <label for="account_number">Account Number</label>
            <input id="account_number" type="text" value="<?= e((string) $profile['account_number']) ?>" disabled>
        </div>

        <div class="actions">
            <button class="btn" type="submit">Save Changes</button>
            <a class="btn alt" href="dashboard.php">Back to Dashboard</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
