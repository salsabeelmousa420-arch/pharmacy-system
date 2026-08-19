<?php
require_once 'includes/auth_check.php';
requireAdmin();
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';

$pageTitle = 'إعدادات تنبيهات البريد الإلكتروني';
$errors = [];
$testResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_settings'])) {
        $values = [
            'alerts_enabled'        => isset($_POST['alerts_enabled']) ? '1' : '0',
            'alert_recipient_email' => trim($_POST['alert_recipient_email'] ?? ''),
            'smtp_host'             => trim($_POST['smtp_host'] ?? ''),
            'smtp_port'             => trim($_POST['smtp_port'] ?? '587'),
            'smtp_username'         => trim($_POST['smtp_username'] ?? ''),
            'smtp_from_email'       => trim($_POST['smtp_from_email'] ?? ''),
            'smtp_from_name'        => trim($_POST['smtp_from_name'] ?? 'نظام صيدلية السعادة'),
        ];
        if (trim($_POST['smtp_password'] ?? '') !== '') {
            $values['smtp_password'] = trim($_POST['smtp_password']);
        }

        if ($values['alerts_enabled'] === '1' && $values['alert_recipient_email'] === '') {
            $errors[] = 'الرجاء إدخال البريد الإلكتروني المستقبِل للتنبيهات قبل تفعيل الخاصية';
        }

        if (empty($errors)) {
            updateSettings($pdo, $values);
            flash('success', 'تم حفظ إعدادات التنبيهات بنجاح');
            header('Location: settings.php');
            exit;
        }
    } elseif (isset($_POST['send_test'])) {
        $settings = getSettings($pdo);
        $result = sendLowStockAlertEmail($pdo, $settings, true);
        $testResult = $result === true ? 'success' : $result;
    }
}

$settings = getSettings($pdo);

require_once 'includes/header.php';
?>

<div class="card-panel" style="max-width:720px;margin:auto">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <?php if ($testResult === 'success'): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle"></i> تم إرسال رسالة تجريبية بنجاح، تحقق من صندوق الوارد.</div>
    <?php elseif ($testResult !== null): ?>
        <div class="alert alert-danger"><i class="bi bi-x-circle"></i> <?= e($testResult) ?></div>
    <?php endif; ?>

    <p class="text-muted">عند التفعيل، يرسل النظام تلقائيًا رسالة بريد إلكتروني واحدة يوميًا (كحد أقصى) بملخص الأصناف منخفضة المخزون والقريبة من انتهاء الصلاحية، فور دخول المدير للوحة التحكم إذا لم يُرسَل تنبيه بعد لهذا اليوم.</p>

    <form method="POST" action="settings.php">
        <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" name="alerts_enabled" id="alertsEnabled" <?= ($settings['alerts_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label fw-bold" for="alertsEnabled">تفعيل تنبيهات البريد الإلكتروني اليومية</label>
        </div>

        <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label fw-semibold">البريد الإلكتروني المستقبِل للتنبيهات *</label>
                <input type="email" name="alert_recipient_email" class="form-control" value="<?= e($settings['alert_recipient_email'] ?? '') ?>" placeholder="manager@example.com">
            </div>

            <div class="col-12"><hr><h6 class="fw-bold text-muted">إعدادات خادم SMTP لإرسال البريد</h6></div>

            <div class="col-md-8">
                <label class="form-label fw-semibold">خادم SMTP (Host)</label>
                <input type="text" name="smtp_host" class="form-control" value="<?= e($settings['smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">المنفذ (Port)</label>
                <input type="number" name="smtp_port" class="form-control" value="<?= e($settings['smtp_port'] ?? '587') ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">اسم المستخدم (البريد المُرسِل)</label>
                <input type="text" name="smtp_username" class="form-control" value="<?= e($settings['smtp_username'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">كلمة المرور / كلمة مرور التطبيق</label>
                <input type="password" name="smtp_password" class="form-control" placeholder="اتركه فارغًا لعدم التغيير">
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">البريد المُرسِل (From)</label>
                <input type="email" name="smtp_from_email" class="form-control" value="<?= e($settings['smtp_from_email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">اسم المُرسِل</label>
                <input type="text" name="smtp_from_name" class="form-control" value="<?= e($settings['smtp_from_name'] ?? 'نظام صيدلية السعادة') ?>">
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" name="save_settings" value="1" class="btn btn-primary-app px-4"><i class="bi bi-check-circle"></i> حفظ الإعدادات</button>
        </div>
    </form>

    <form method="POST" action="settings.php" class="mt-2">
        <button type="submit" name="send_test" value="1" class="btn btn-outline-dark">
            <i class="bi bi-envelope-check"></i> إرسال رسالة تجريبية الآن
        </button>
    </form>

    <p class="text-muted small mt-3">
        <i class="bi bi-info-circle"></i>
        لاستخدام Gmail كخادم SMTP: الخادم smtp.gmail.com، المنفذ 587، وتحتاج لإنشاء "كلمة مرور تطبيق" (App Password) من إعدادات أمان حساب Google بدلاً من كلمة المرور العادية.
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
