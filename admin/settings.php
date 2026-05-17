<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

ensure_site_settings_table();

$message = '';
$settings = [
    'platform_name' => get_setting('platform_name', 'TaskRabbit'),
    'site_logo_path' => get_setting('site_logo_path', ''),
    'support_email' => get_setting('support_email', 'support@example.com'),
    'support_phone' => get_setting('support_phone', ''),
    'booking_fee_percent' => get_setting('booking_fee_percent', '10'),
    'worker_session_timeout_minutes' => get_setting('worker_session_timeout_minutes', '10'),
    'auto_assign_recommended_worker' => get_setting('auto_assign_recommended_worker', '1'),
    'proof_visibility_hours_user_worker' => get_setting('proof_visibility_hours_user_worker', '24'),
    'proof_retention_days' => get_setting('proof_retention_days', '15'),
    'worker_min_proof_images' => get_setting('worker_min_proof_images', '2'),
    'require_proof_before_approval' => get_setting('require_proof_before_approval', '1')
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['save_settings'])) {
    $platform_name = trim($_POST['platform_name'] ?? '');
    $site_logo_path = trim((string)$settings['site_logo_path']);
    $remove_site_logo = isset($_POST['remove_site_logo']);
    $support_email = trim($_POST['support_email'] ?? '');
    $support_phone = trim($_POST['support_phone'] ?? '');
    $booking_fee_percent = (float)($_POST['booking_fee_percent'] ?? 10);
    $worker_session_timeout_minutes = (int)($_POST['worker_session_timeout_minutes'] ?? 10);
    $auto_assign_recommended_worker = isset($_POST['auto_assign_recommended_worker']) ? '1' : '0';
    $proof_visibility_hours_user_worker = (int)($_POST['proof_visibility_hours_user_worker'] ?? 24);
    $proof_retention_days = (int)($_POST['proof_retention_days'] ?? 15);
    $worker_min_proof_images = (int)($_POST['worker_min_proof_images'] ?? 2);
    $require_proof_before_approval = isset($_POST['require_proof_before_approval']) ? '1' : '0';

    $hero_title = trim($_POST['hero_title'] ?? '');
    $hero_subtitle = trim($_POST['hero_subtitle'] ?? '');
    $primary_color = sanitize($_POST['primary_color'] ?? '#10B981');
    $secondary_color = sanitize($_POST['secondary_color'] ?? '#059669');
    $cta_text = trim($_POST['cta_become_worker_text'] ?? 'Become a Worker');
    $trust_workers = max(0, (int)($_POST['trust_workers'] ?? 10000));
    $trust_jobs = max(0, (int)($_POST['trust_jobs'] ?? 50000));
    $trust_rating = max(0, (float)($_POST['trust_rating'] ?? 4.8));
    $enable_categories = isset($_POST['enable_categories']) ? '1' : '0';
    $enable_services = isset($_POST['enable_services']) ? '1' : '0';
    $enable_how_it_works = isset($_POST['enable_how_it_works']) ? '1' : '0';

    if ($platform_name === '') {
        $message = '<div class="alert alert-danger">Platform name is required.</div>';
    } elseif ($support_email !== '' && !filter_var($support_email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert alert-danger">Support email is invalid.</div>';
    } else {
        $site_assets_root = realpath(__DIR__ . '/../' . SITE_ASSET_DIR);
        if ($remove_site_logo && $site_logo_path !== '') {
            $existing_logo_file = realpath(__DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $site_logo_path));
            if ($existing_logo_file !== false && $site_assets_root !== false && strpos($existing_logo_file, $site_assets_root) === 0 && file_exists($existing_logo_file)) {
                @unlink($existing_logo_file);
            }
            $site_logo_path = '';
        }

        if (isset($_FILES['site_logo']) && (int)($_FILES['site_logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload_error = (int)($_FILES['site_logo']['error'] ?? UPLOAD_ERR_OK);
            if ($upload_error !== UPLOAD_ERR_OK) {
                $message = '<div class="alert alert-danger">Logo upload failed. Please try again.</div>';
            } else {
                $tmp_name = (string)($_FILES['site_logo']['tmp_name'] ?? '');
                $original_name = (string)($_FILES['site_logo']['name'] ?? '');
                $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

                if (!in_array($extension, $allowed_extensions, true)) {
                    $message = '<div class="alert alert-danger">Logo must be a JPG, PNG, WEBP, or GIF image.</div>';
                } else {
                    $logo_info = @getimagesize($tmp_name);
                    if ($logo_info === false) {
                        $message = '<div class="alert alert-danger">Uploaded logo is not a valid image.</div>';
                    } else {
                        $new_logo_name = 'site-logo-' . time() . '.' . $extension;
                        $new_logo_relative_path = SITE_ASSET_DIR . $new_logo_name;
                        $new_logo_absolute_path = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $new_logo_relative_path);

                        if (!move_uploaded_file($tmp_name, $new_logo_absolute_path)) {
                            $message = '<div class="alert alert-danger">Unable to save the uploaded logo.</div>';
                        } else {
                            if ($site_logo_path !== '') {
                                $existing_logo_file = realpath(__DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $site_logo_path));
                                if ($existing_logo_file !== false && $site_assets_root !== false && strpos($existing_logo_file, $site_assets_root) === 0 && file_exists($existing_logo_file)) {
                                    @unlink($existing_logo_file);
                                }
                            }
                            $site_logo_path = $new_logo_relative_path;
                        }
                    }
                }
            }
        }

        $ok = true;
        $ok = $ok && set_setting('platform_name', $platform_name);
        $ok = $ok && set_setting('site_logo_path', $site_logo_path);
        $ok = $ok && set_setting('support_email', $support_email);
        $ok = $ok && set_setting('support_phone', $support_phone);
        $ok = $ok && set_setting('booking_fee_percent', (string)$booking_fee_percent);
        $ok = $ok && set_setting('worker_session_timeout_minutes', (string)$worker_session_timeout_minutes);
        $ok = $ok && set_setting('auto_assign_recommended_worker', $auto_assign_recommended_worker);
        $ok = $ok && set_setting('proof_visibility_hours_user_worker', (string)$proof_visibility_hours_user_worker);
        $ok = $ok && set_setting('proof_retention_days', (string)$proof_retention_days);
        $ok = $ok && set_setting('worker_min_proof_images', (string)$worker_min_proof_images);
        $ok = $ok && set_setting('require_proof_before_approval', $require_proof_before_approval);
        $ok = $ok && set_setting('hero_title', $hero_title);
        $ok = $ok && set_setting('hero_subtitle', $hero_subtitle);
        $ok = $ok && set_setting('primary_color', $primary_color);
        $ok = $ok && set_setting('secondary_color', $secondary_color);
        $ok = $ok && set_setting('cta_become_worker_text', $cta_text);
        $ok = $ok && set_setting('trust_workers', (string)$trust_workers);
        $ok = $ok && set_setting('trust_jobs', (string)$trust_jobs);
        $ok = $ok && set_setting('trust_rating', (string)$trust_rating);
        $ok = $ok && set_setting('enable_categories', $enable_categories);
        $ok = $ok && set_setting('enable_services', $enable_services);
        $ok = $ok && set_setting('enable_how_it_works', $enable_how_it_works);

        if (isset($_FILES['hero_images']) && is_array($_FILES['hero_images']['tmp_name'])) {
            $new_images = [];
            foreach ($_FILES['hero_images']['tmp_name'] as $i => $tmp) {
                if ($_FILES['hero_images']['error'][$i] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['hero_images']['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        $filename = 'hero-' . time() . $i . '.' . $ext;
                        $path = SITE_ASSET_DIR . $filename;
                        if (move_uploaded_file($tmp, '../' . $path)) {
                            $new_images[] = $path;
                        }
                    }
                }
            }

            if (!empty($new_images)) {
                $ok = $ok && set_setting('hero_images', json_encode($new_images));
            }
        }

        if ($ok) {
            $message = '<div class="alert alert-success">All settings updated! Homepage live updated.</div>';
            $settings['platform_name'] = $platform_name;
            $settings['site_logo_path'] = $site_logo_path;
            $settings['support_email'] = $support_email;
            $settings['support_phone'] = $support_phone;
            $settings['booking_fee_percent'] = (string)$booking_fee_percent;
            $settings['worker_session_timeout_minutes'] = (string)$worker_session_timeout_minutes;
            $settings['auto_assign_recommended_worker'] = $auto_assign_recommended_worker;
            $settings['proof_visibility_hours_user_worker'] = (string)$proof_visibility_hours_user_worker;
            $settings['proof_retention_days'] = (string)$proof_retention_days;
            $settings['worker_min_proof_images'] = (string)$worker_min_proof_images;
            $settings['require_proof_before_approval'] = $require_proof_before_approval;
        } else {
            $message = '<div class="alert alert-danger">Some settings failed. Check logs.</div>';
        }
    }
}


$site_logo_url = '';
if (!empty($settings['site_logo_path'])) {
    $site_logo_absolute_path = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, (string)$settings['site_logo_path']);
    if (file_exists($site_logo_absolute_path)) {
        $site_logo_url = app_url($settings['site_logo_path']);
    }
}
$auto_assign_enabled = $settings['auto_assign_recommended_worker'] === '1';
$booking_fee_percent = (float)$settings['booking_fee_percent'];
$worker_session_timeout_minutes = (int)$settings['worker_session_timeout_minutes'];
$proof_visibility_hours_user_worker = (int)$settings['proof_visibility_hours_user_worker'];
$proof_retention_days = (int)$settings['proof_retention_days'];
$worker_min_proof_images = (int)$settings['worker_min_proof_images'];
$require_proof_before_approval = $settings['require_proof_before_approval'] === '1';
$hero_title = get_setting('hero_title', 'Home services at your doorstep');
$hero_subtitle = get_setting('hero_subtitle', 'Trusted professionals for cleaning, repairs, and more.');
$primary_color = get_setting('primary_color', '#10B981');
$secondary_color = get_setting('secondary_color', '#059669');
$cta_text = get_setting('cta_become_worker_text', 'Become a Worker');
$trust_workers = get_setting('trust_workers', '10000');
$trust_jobs = get_setting('trust_jobs', '50000');
$trust_rating = get_setting('trust_rating', '4.8');
$enable_categories = (string)get_setting('enable_categories', '1');
$enable_services = (string)get_setting('enable_services', '1');
$enable_how_it_works = (string)get_setting('enable_how_it_works', '1');
$hero_images_json = get_setting('hero_images', '[]');
$hero_images = json_decode($hero_images_json, true) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - TaskRabbit Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css">
    <style>
        :root {
            --settings-bg: radial-gradient(circle at 10% 10%, #d6f7ec 0%, #fffaf1 45%, #f6f8fc 100%);
            --settings-card: #ffffff;
            --settings-border: #dbe7df;
            --settings-primary: #0f766e;
            --settings-secondary: #f59e0b;
            --settings-text: #1f2937;
            --settings-muted: #667085;
        }

        body {
            font-family: 'Space Grotesk', sans-serif;
            background: var(--settings-bg);
        }

        .settings-shell {
            padding-bottom: 2rem;
        }

        .settings-hero {
            border: 1px solid var(--settings-border);
            border-radius: 1.4rem;
            background: linear-gradient(135deg, #0f766e 0%, #134e4a 56%, #f59e0b 100%);
            color: #fff;
            padding: 1.75rem;
            box-shadow: 0 20px 38px rgba(15, 118, 110, 0.18);
        }

        .settings-layout {
            display: grid;
            grid-template-columns: minmax(220px, 260px) minmax(0, 1fr);
            gap: 1.5rem;
            align-items: start;
            margin-top: 1.5rem;
        }

        .settings-sidebar {
            position: sticky;
            top: 1rem;
            border: 1px solid var(--settings-border);
            border-radius: 1.25rem;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.07);
            padding: 1rem;
        }

        .settings-sidebar-title {
            color: var(--settings-text);
            font-size: 0.82rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 0.85rem;
        }

        .settings-nav-list {
            display: grid;
            gap: 0.6rem;
        }

        .settings-nav-link {
            border: 1px solid var(--settings-border);
            border-radius: 1rem;
            background: linear-gradient(180deg, #fff 0%, #f8fbff 100%);
            color: var(--settings-text);
            text-decoration: none;
            padding: 0.85rem 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: 0.2s ease;
        }

        .settings-nav-link i {
            width: 1.1rem;
            text-align: center;
            color: var(--settings-primary);
        }

        .settings-nav-link:hover,
        .settings-nav-link.active {
            color: #fff;
            border-color: transparent;
            background: linear-gradient(120deg, var(--settings-primary) 0%, var(--settings-secondary) 100%);
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(15, 118, 110, 0.18);
        }

        .settings-nav-link:hover i,
        .settings-nav-link.active i {
            color: #fff;
        }

        .settings-content {
            display: grid;
            gap: 1.25rem;
        }

        .settings-actions {
            border: 1px solid var(--settings-border);
            border-radius: 1.25rem;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(6px);
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08);
        }

        .settings-actions .form-select {
            border-radius: 0.95rem;
            border-color: var(--settings-border);
            min-height: 3.1rem;
        }

        .settings-stat-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .settings-stat {
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.12);
            border-radius: 1rem;
            padding: 1rem 1.1rem;
            backdrop-filter: blur(8px);
        }

        .settings-stat .label {
            display: block;
            font-size: 0.8rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            opacity: 0.8;
            margin-bottom: 0.3rem;
        }

        .settings-stat .value {
            font-size: 1.2rem;
            font-weight: 700;
        }

        .settings-logo-preview {
            width: 92px;
            height: 92px;
            border-radius: 1.25rem;
            border: 1px solid var(--settings-border);
            background: linear-gradient(180deg, #ffffff 0%, #f6fbff 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-size: 2rem;
            color: var(--settings-secondary);
        }

        .settings-logo-preview img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .settings-section {
            border: 1px solid var(--settings-border);
            border-radius: 1.2rem;
            background: var(--settings-card);
            box-shadow: 0 14px 28px rgba(30, 41, 59, 0.07);
            scroll-margin-top: 1rem;
        }

        .settings-section-header {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: start;
            padding: 1.2rem 1.3rem 0;
        }

        .settings-section-title {
            margin: 0;
            color: var(--settings-text);
            font-size: 1.1rem;
            font-weight: 700;
        }

        .settings-section-kicker {
            color: var(--settings-muted);
            font-size: 0.86rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.35rem;
        }

        .settings-section-body {
            padding: 1.35rem;
        }

        .settings-section-badge {
            white-space: nowrap;
            border-radius: 999px;
            padding: 0.45rem 0.8rem;
            background: rgba(15, 118, 110, 0.1);
            color: var(--settings-primary);
            font-size: 0.8rem;
            font-weight: 700;
        }

        .section-hint {
            color: var(--settings-muted);
            font-size: 0.92rem;
            margin-bottom: 1rem;
        }

        .field-card {
            border: 1px solid var(--settings-border);
            border-radius: 1rem;
            padding: 1rem;
            background: linear-gradient(180deg, #ffffff 0%, #fbfdfc 100%);
            height: 100%;
        }

        .field-card-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--settings-text);
            margin-bottom: 0.8rem;
        }

        .field-card-note {
            font-size: 0.9rem;
            color: var(--settings-muted);
            margin-top: 0.6rem;
        }

        .settings-shell .form-control,
        .settings-shell .form-select {
            border-radius: 0.9rem;
            border-color: var(--settings-border);
            min-height: 2.9rem;
            box-shadow: none;
        }

        .settings-shell .form-control:focus,
        .settings-shell .form-select:focus {
            border-color: var(--settings-primary);
            box-shadow: 0 0 0 0.2rem rgba(15, 118, 110, 0.12);
        }

        .settings-shell .form-check-input:checked {
            background-color: var(--settings-primary);
            border-color: var(--settings-primary);
        }

        .mini-preview {
            border: 1px solid var(--settings-border);
            border-radius: 1rem;
            padding: 1rem;
            background: linear-gradient(135deg, rgba(15, 118, 110, 0.08), rgba(245, 158, 11, 0.14));
        }

        .toggle-card {
            display: flex;
            align-items: start;
            gap: 0.75rem;
        }

        .toggle-card .form-check-input {
            margin-top: 0.2rem;
        }

        .toggle-card strong {
            display: block;
            margin-bottom: 0.2rem;
        }

        .ui-preview {
            background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, <?php echo htmlspecialchars($secondary_color); ?> 100%);
            color: white;
            padding: 1.25rem;
            border-radius: 1rem;
        }

        @media (max-width: 991.98px) {
            .settings-layout {
                grid-template-columns: 1fr;
            }

            .settings-sidebar {
                position: static;
            }

            .settings-stat-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>

            <main class="col-md-10 ms-sm-auto px-md-4 settings-shell">
                <section class="settings-hero mt-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h1 class="h3 mb-0"><i class="fas fa-sliders-h me-2"></i>Admin Settings Studio</h1>
                        <span class="badge text-bg-light text-dark px-3 py-2">Live Control Center</span>
                    </div>
                    <p class="mb-0 mt-2">Focused controls, cleaner flow, and faster updates from one page.</p>
                    <div class="settings-stat-grid">
                        <div class="settings-stat">
                            <span class="label">Brand</span>
                            <span class="value">Platform identity and support channels</span>
                        </div>
                        <div class="settings-stat">
                            <span class="label">Workflow</span>
                            <span class="value">Bookings, sessions, and proof rules</span>
                        </div>
                        <div class="settings-stat">
                            <span class="label">Homepage</span>
                            <span class="value">Live UI copy, colors, and section toggles</span>
                        </div>
                    </div>
                </section>

                <?php echo $message; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="settings-actions mt-4 p-3 p-md-4 d-flex flex-column flex-xl-row gap-3 align-items-xl-end justify-content-between">
                        <div class="w-100 flex-grow-1">
                            <label for="settings_section_jump" class="form-label mb-1">Jump to section</label>
                            <select id="settings_section_jump" class="form-select form-select-lg">
                                <option value="section-general">General</option>
                                <option value="section-booking">Booking</option>
                                <option value="section-session">Worker Session</option>
                                <option value="section-workflow">Workflow &amp; Proof Controls</option>
                                <option value="section-ui">UI Controls</option>
                            </select>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="../index.php" target="_blank" rel="noopener noreferrer" class="btn btn-outline-dark btn-lg px-4">
                                <i class="fas fa-arrow-up-right-from-square me-2"></i>View Site
                            </a>
                            <button type="submit" name="save_settings" class="btn btn-primary btn-lg px-4">
                                <i class="fas fa-save me-2"></i>Save Settings
                            </button>
                        </div>
                    </div>

                    <div class="settings-layout">
                        <aside class="settings-sidebar">
                            <div class="settings-sidebar-title">Settings Map</div>
                            <div class="settings-nav-list">
                                <a href="#section-general" class="settings-nav-link active" data-section-link="section-general"><i class="fas fa-building"></i><span>General</span></a>
                                <a href="#section-booking" class="settings-nav-link" data-section-link="section-booking"><i class="fas fa-calendar-check"></i><span>Booking</span></a>
                                <a href="#section-session" class="settings-nav-link" data-section-link="section-session"><i class="fas fa-user-clock"></i><span>Worker Session</span></a>
                                <a href="#section-workflow" class="settings-nav-link" data-section-link="section-workflow"><i class="fas fa-images"></i><span>Workflow &amp; Proofs</span></a>
                                <a href="#section-ui" class="settings-nav-link" data-section-link="section-ui"><i class="fas fa-paint-brush"></i><span>UI Controls</span></a>
                            </div>
                        </aside>

                        <div class="settings-content">
                            <section class="settings-section" id="section-general" data-settings-section>
                                <div class="settings-section-header">
                                    <div>
                                        <div class="settings-section-kicker">Platform</div>
                                        <h2 class="settings-section-title">General Settings</h2>
                                    </div>
                                    <span class="settings-section-badge">Brand + Support</span>
                                </div>
                                <div class="settings-section-body">
                                    <p class="section-hint">Control the branding and support information shown across the platform.</p>
                                    <div class="row g-3">
                                        <div class="col-lg-6">
                                            <div class="field-card">
                                                <div class="field-card-title">Platform Name</div>
                                                <input type="text" class="form-control" name="platform_name" value="<?php echo htmlspecialchars($settings['platform_name']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="field-card">
                                                <div class="field-card-title">Platform Logo</div>
                                                <div class="d-flex flex-wrap align-items-center gap-3">
                                                    <div class="settings-logo-preview">
                                                        <?php if ($site_logo_url !== ''): ?>
                                                            <img src="<?php echo htmlspecialchars($site_logo_url); ?>" alt="<?php echo htmlspecialchars($settings['platform_name']); ?> logo">
                                                        <?php else: ?>
                                                            <i class="fas fa-image"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <input type="file" class="form-control" name="site_logo" accept=".jpg,.jpeg,.png,.webp,.gif">
                                                        <div class="field-card-note">Upload a JPG, PNG, WEBP, or GIF logo for the admin panel and navbar.</div>
                                                        <?php if (!empty($settings['site_logo_path'])): ?>
                                                            <div class="form-check mt-2">
                                                                <input class="form-check-input" type="checkbox" value="1" id="remove_site_logo" name="remove_site_logo">
                                                                <label class="form-check-label" for="remove_site_logo">Remove current logo</label>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="field-card">
                                                <div class="field-card-title">Support Email</div>
                                                <input type="email" class="form-control" name="support_email" value="<?php echo htmlspecialchars($settings['support_email']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="field-card">
                                                <div class="field-card-title">Support Phone</div>
                                                <input type="text" class="form-control" name="support_phone" value="<?php echo htmlspecialchars($settings['support_phone']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="settings-section" id="section-booking" data-settings-section>
                                <div class="settings-section-header">
                                    <div>
                                        <div class="settings-section-kicker">Checkout Rules</div>
                                        <h2 class="settings-section-title">Booking Settings</h2>
                                    </div>
                                    <span class="settings-section-badge">Fees + Assignment</span>
                                </div>
                                <div class="settings-section-body">
                                    <p class="section-hint">Shape the checkout and worker assignment rules customers feel during booking.</p>
                                    <div class="row g-3">
                                        <div class="col-lg-6">
                                            <div class="field-card">
                                                <div class="field-card-title">Booking Fee (%)</div>
                                                <select class="form-select" name="booking_fee_percent" required>
                                                    <option value="0" <?php echo $booking_fee_percent == 0 ? 'selected' : ''; ?>>0%</option>
                                                    <option value="5" <?php echo $booking_fee_percent == 5 ? 'selected' : ''; ?>>5%</option>
                                                    <option value="10" <?php echo $booking_fee_percent == 10 ? 'selected' : ''; ?>>10%</option>
                                                    <option value="15" <?php echo $booking_fee_percent == 15 ? 'selected' : ''; ?>>15%</option>
                                                    <option value="20" <?php echo $booking_fee_percent == 20 ? 'selected' : ''; ?>>20%</option>
                                                    <option value="25" <?php echo $booking_fee_percent == 25 ? 'selected' : ''; ?>>25%</option>
                                                    <option value="30" <?php echo $booking_fee_percent == 30 ? 'selected' : ''; ?>>30%</option>
                                                </select>
                                                <div class="field-card-note">Applied during checkout price calculation.</div>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="field-card h-100 d-flex flex-column justify-content-center">
                                                <div class="toggle-card">
                                                    <input class="form-check-input" type="checkbox" role="switch" id="auto_assign_recommended_worker" name="auto_assign_recommended_worker" <?php echo $auto_assign_enabled ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="auto_assign_recommended_worker">
                                                        <strong>Auto-assign recommended worker bookings</strong>
                                                        <span class="text-muted">When off, booking stays unassigned and can be manually assigned from Manage Bookings.</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="settings-section" id="section-session" data-settings-section>
                                <div class="settings-section-header">
                                    <div>
                                        <div class="settings-section-kicker">Access Control</div>
                                        <h2 class="settings-section-title">Worker Session Settings</h2>
                                    </div>
                                    <span class="settings-section-badge">Timeout Policy</span>
                                </div>
                                <div class="settings-section-body">
                                    <p class="section-hint">Set worker inactivity policy without touching auth code or timers manually.</p>
                                    <div class="field-card">
                                        <div class="field-card-title">Worker Auto-Logout Timeout (minutes)</div>
                                        <select class="form-select" name="worker_session_timeout_minutes" required>
                                            <option value="5" <?php echo $worker_session_timeout_minutes == 5 ? 'selected' : ''; ?>>5 minutes</option>
                                            <option value="10" <?php echo $worker_session_timeout_minutes == 10 ? 'selected' : ''; ?>>10 minutes</option>
                                            <option value="15" <?php echo $worker_session_timeout_minutes == 15 ? 'selected' : ''; ?>>15 minutes</option>
                                            <option value="30" <?php echo $worker_session_timeout_minutes == 30 ? 'selected' : ''; ?>>30 minutes</option>
                                            <option value="60" <?php echo $worker_session_timeout_minutes == 60 ? 'selected' : ''; ?>>60 minutes</option>
                                            <option value="120" <?php echo $worker_session_timeout_minutes == 120 ? 'selected' : ''; ?>>120 minutes</option>
                                            <option value="240" <?php echo $worker_session_timeout_minutes == 240 ? 'selected' : ''; ?>>240 minutes</option>
                                        </select>
                                        <div class="field-card-note">Workers are logged out after this many inactive minutes.</div>
                                    </div>
                                </div>
                            </section>

                            <section class="settings-section" id="section-workflow" data-settings-section>
                                <div class="settings-section-header">
                                    <div>
                                        <div class="settings-section-kicker">Completion Rules</div>
                                        <h2 class="settings-section-title">Workflow &amp; Proof Controls</h2>
                                    </div>
                                    <span class="settings-section-badge">Uploads + Retention</span>
                                </div>
                                <div class="settings-section-body">
                                    <p class="section-hint">Tune the completion-proof workflow so admins and workers follow the same rules.</p>
                                    <div class="row g-3">
                                        <div class="col-lg-6">
                                            <div class="field-card h-100">
                                                <div class="toggle-card mb-3">
                                                    <input class="form-check-input" type="checkbox" role="switch" id="require_proof_before_approval" name="require_proof_before_approval" <?php echo $require_proof_before_approval ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="require_proof_before_approval">
                                                        <strong>Require proof before approval request</strong>
                                                        <span class="text-muted">Workers must upload proof images before asking for job approval.</span>
                                                    </label>
                                                </div>
                                                <div class="field-card-title">Minimum Worker Proof Images</div>
                                                <select class="form-select" name="worker_min_proof_images" required>
                                                    <option value="2" <?php echo $worker_min_proof_images == 2 ? 'selected' : ''; ?>>2 images</option>
                                                    <option value="3" <?php echo $worker_min_proof_images == 3 ? 'selected' : ''; ?>>3 images</option>
                                                    <option value="4" <?php echo $worker_min_proof_images == 4 ? 'selected' : ''; ?>>4 images</option>
                                                    <option value="5" <?php echo $worker_min_proof_images == 5 ? 'selected' : ''; ?>>5 images</option>
                                                    <option value="10" <?php echo $worker_min_proof_images == 10 ? 'selected' : ''; ?>>10 images</option>
                                                </select>
                                                <div class="field-card-note">Applies when worker uploads work proof.</div>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="field-card">
                                                <div class="field-card-title">Proof Visibility for Customer/Worker (hours)</div>
                                                <select class="form-select" name="proof_visibility_hours_user_worker" required>
                                                    <option value="1" <?php echo $proof_visibility_hours_user_worker == 1 ? 'selected' : ''; ?>>1 hour</option>
                                                    <option value="6" <?php echo $proof_visibility_hours_user_worker == 6 ? 'selected' : ''; ?>>6 hours</option>
                                                    <option value="12" <?php echo $proof_visibility_hours_user_worker == 12 ? 'selected' : ''; ?>>12 hours</option>
                                                    <option value="24" <?php echo $proof_visibility_hours_user_worker == 24 ? 'selected' : ''; ?>>24 hours</option>
                                                    <option value="48" <?php echo $proof_visibility_hours_user_worker == 48 ? 'selected' : ''; ?>>48 hours</option>
                                                    <option value="72" <?php echo $proof_visibility_hours_user_worker == 72 ? 'selected' : ''; ?>>72 hours</option>
                                                    <option value="168" <?php echo $proof_visibility_hours_user_worker == 168 ? 'selected' : ''; ?>>168 hours (1 week)</option>
                                                </select>
                                                <div class="field-card-note">Admin can view proofs anytime before auto-delete.</div>
                                            </div>
                                            <div class="field-card mt-3">
                                                <div class="field-card-title">Proof Auto-Delete After (days)</div>
                                                <select class="form-select" name="proof_retention_days" required>
                                                    <option value="1" <?php echo $proof_retention_days == 1 ? 'selected' : ''; ?>>1 day</option>
                                                    <option value="7" <?php echo $proof_retention_days == 7 ? 'selected' : ''; ?>>7 days</option>
                                                    <option value="14" <?php echo $proof_retention_days == 14 ? 'selected' : ''; ?>>14 days</option>
                                                    <option value="30" <?php echo $proof_retention_days == 30 ? 'selected' : ''; ?>>30 days</option>
                                                    <option value="60" <?php echo $proof_retention_days == 60 ? 'selected' : ''; ?>>60 days</option>
                                                    <option value="90" <?php echo $proof_retention_days == 90 ? 'selected' : ''; ?>>90 days</option>
                                                    <option value="180" <?php echo $proof_retention_days == 180 ? 'selected' : ''; ?>>180 days</option>
                                                    <option value="365" <?php echo $proof_retention_days == 365 ? 'selected' : ''; ?>>365 days</option>
                                                </select>
                                                <div class="field-card-note">Old proof files are automatically removed.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="settings-section" id="section-ui" data-settings-section>
                                <div class="settings-section-header">
                                    <div>
                                        <div class="settings-section-kicker">Homepage Control</div>
                                        <h2 class="settings-section-title">UI Controls</h2>
                                    </div>
                                    <span class="settings-section-badge">Live Preview</span>
                                </div>
                                <div class="settings-section-body">
                                    <p class="section-hint">Control public homepage copy, color accents, trust signals, and section visibility from one place.</p>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="field-card">
                                                <div class="field-card-title">Hero Title</div>
                                                <input type="text" class="form-control" name="hero_title" value="<?php echo htmlspecialchars($hero_title); ?>">
                                                <div class="field-card-note">Displayed in the public homepage hero.</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="field-card">
                                                <div class="field-card-title">Primary Color</div>
                                                <input type="color" class="form-control form-control-color" name="primary_color" value="<?php echo htmlspecialchars($primary_color); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="field-card">
                                                <div class="field-card-title">Secondary Color</div>
                                                <input type="color" class="form-control form-control-color" name="secondary_color" value="<?php echo htmlspecialchars($secondary_color); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-7">
                                            <div class="field-card">
                                                <div class="field-card-title">Hero Subtitle</div>
                                                <textarea class="form-control" name="hero_subtitle" rows="3"><?php echo htmlspecialchars($hero_subtitle); ?></textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="field-card">
                                                <div class="field-card-title">CTA Button Text</div>
                                                <input type="text" class="form-control" name="cta_become_worker_text" value="<?php echo htmlspecialchars($cta_text); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="field-card">
                                                <div class="field-card-title">Trust: Workers</div>
                                                <input type="number" class="form-control" name="trust_workers" value="<?php echo htmlspecialchars($trust_workers); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="field-card">
                                                <div class="field-card-title">Trust: Jobs</div>
                                                <input type="number" class="form-control" name="trust_jobs" value="<?php echo htmlspecialchars($trust_jobs); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="field-card">
                                                <div class="field-card-title">Trust Rating</div>
                                                <input type="number" step="0.1" class="form-control" name="trust_rating" value="<?php echo htmlspecialchars($trust_rating); ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="field-card mt-3">
                                        <div class="field-card-title">Hero Images</div>
                                        <input type="file" class="form-control" name="hero_images[]" accept="image/*" multiple>
                                        <div class="field-card-note">Current: <?php echo count($hero_images); ?> images stored.</div>
                                        <div class="mt-3 d-flex flex-wrap gap-2">
                                            <?php foreach ($hero_images as $img): ?>
                                                <img src="../<?php echo htmlspecialchars($img); ?>" alt="Hero image" style="max-width:100px; max-height:100px; border-radius:8px;">
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="row g-3 mt-1">
                                        <div class="col-lg-8">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <div class="field-card h-100">
                                                        <div class="toggle-card">
                                                            <input class="form-check-input" type="checkbox" name="enable_categories" id="enable_categories" <?php echo $enable_categories == '1' ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="enable_categories">
                                                                <strong>Categories Section</strong>
                                                                <span class="text-muted">Show the homepage category grid.</span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="field-card h-100">
                                                        <div class="toggle-card">
                                                            <input class="form-check-input" type="checkbox" name="enable_services" id="enable_services" <?php echo $enable_services == '1' ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="enable_services">
                                                                <strong>Services Section</strong>
                                                                <span class="text-muted">Show the featured services block.</span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="field-card h-100">
                                                        <div class="toggle-card">
                                                            <input class="form-check-input" type="checkbox" name="enable_how_it_works" id="enable_how_it_works" <?php echo $enable_how_it_works == '1' ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="enable_how_it_works">
                                                                <strong>How It Works</strong>
                                                                <span class="text-muted">Show the process explainer section.</span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-4">
                                            <div class="mini-preview h-100 d-flex flex-column justify-content-center">
                                                <small class="text-uppercase fw-bold">Quick Preview</small>
                                                <strong><?php echo htmlspecialchars(substr($hero_title, 0, 34)); ?></strong>
                                                <span class="text-muted small"><?php echo htmlspecialchars($cta_text); ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ui-preview mt-3 text-center">
                                        <h5 class="text-white">Homepage Preview</h5>
                                        <p class="mb-1"><?php echo htmlspecialchars(substr($hero_title, 0, 60)); ?></p>
                                        <small><?php echo htmlspecialchars($cta_text); ?></small>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </form>

            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var jump = document.getElementById('settings_section_jump');
            var navLinks = document.querySelectorAll('[data-section-link]');
            var sections = document.querySelectorAll('[data-settings-section]');

            function activateSection(targetId) {
                navLinks.forEach(function (link) {
                    var active = link.getAttribute('data-section-link') === targetId;
                    link.classList.toggle('active', active);
                });
            }

            function scrollToSection(targetId) {
                var target = document.getElementById(targetId);
                if (target) {
                    activateSection(targetId);
                    if (jump) {
                        jump.value = targetId;
                    }
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            navLinks.forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    var targetId = link.getAttribute('data-section-link');
                    if (!targetId) {
                        return;
                    }
                    scrollToSection(targetId);
                });
            });

            if (jump) {
                jump.addEventListener('change', function () {
                    if (!jump.value) {
                        return;
                    }
                    scrollToSection(jump.value);
                });
            }

            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            activateSection(entry.target.id);
                            if (jump) {
                                jump.value = entry.target.id;
                            }
                        }
                    });
                }, {
                    rootMargin: '-25% 0px -55% 0px',
                    threshold: 0.1
                });

                sections.forEach(function (section) {
                    observer.observe(section);
                });
            }
        });
    </script>

</body>
</html>


