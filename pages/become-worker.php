<?php
require_once '../config.php';

$error = '';
$success = '';
$field_errors = [];
$form_data = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'city' => '',
    'skills' => [],
    'bank_account_name' => '',
    'bank_account_number' => '',
    'bank_ifsc' => ''
];
$first_error_step = 1;

// Fetch active categories for skills selection
$categories_query = "SELECT * FROM categories WHERE status = 'active'";
$categories_result = mysqli_query($conn, $categories_query);

if (($_SERVER['REQUEST_METHOD'] ?? '') == 'POST') {
    $form_data['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $form_data['email'] = trim((string)($_POST['email'] ?? ''));
    $form_data['phone'] = trim((string)($_POST['phone'] ?? ''));
    $form_data['address'] = trim((string)($_POST['address'] ?? ''));
    $form_data['city'] = trim((string)($_POST['city'] ?? ''));
    $form_data['skills'] = isset($_POST['skills']) && is_array($_POST['skills']) ? $_POST['skills'] : [];
    $form_data['bank_account_name'] = trim((string)($_POST['bank_account_name'] ?? ''));
    $form_data['bank_account_number'] = trim((string)($_POST['bank_account_number'] ?? ''));
    $form_data['bank_ifsc'] = strtoupper(trim((string)($_POST['bank_ifsc'] ?? '')));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($form_data['full_name'] === '') $field_errors['full_name'] = 'Full name is required.';
    if ($form_data['email'] === '') $field_errors['email'] = 'Email is required.';
    if ($form_data['phone'] === '') $field_errors['phone'] = 'Mobile number is required.';
    if (empty($form_data['skills'])) $field_errors['skills'] = 'Select at least one skill.';
    if ($password === '') $field_errors['password'] = 'Password is required.';
    if ($confirm_password === '') $field_errors['confirm_password'] = 'Confirm password is required.';
    if ($password !== '' && strlen($password) < 8) $field_errors['password'] = 'Password must be at least 8 characters long.';
    if ($password !== '' && $confirm_password !== '' && $password !== $confirm_password) $field_errors['confirm_password'] = 'Passwords do not match.';
    if ($form_data['bank_account_name'] === '') $field_errors['bank_account_name'] = 'Account holder name is required.';
    if ($form_data['bank_account_number'] === '') $field_errors['bank_account_number'] = 'Account number is required.';
    if ($form_data['bank_ifsc'] === '') $field_errors['bank_ifsc'] = 'IFSC is required.';

    if (empty($field_errors)) {
        // Check if email exists
        $email_s = sanitize($form_data['email']);
        $check_query = "SELECT id FROM workers WHERE email = '$email_s'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $field_errors['email'] = 'Email already registered.';
        } else {
            // Handle file uploads
            $id_proof = '';
            $profile_photo = '';
            $passbook_image = '';

            // Validate and upload ID proof
            if (isset($_FILES['id_proof']) && $_FILES['id_proof']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($_FILES['id_proof']['type'], $allowed_types)) {
                    $field_errors['id_proof'] = 'ID proof must be an image or PDF.';
                } elseif ($_FILES['id_proof']['size'] > $max_size) {
                    $field_errors['id_proof'] = 'ID proof must be less than 5MB.';
                } else {
                    $id_proof = time() . '_' . $_FILES['id_proof']['name'];
                    move_uploaded_file($_FILES['id_proof']['tmp_name'], WORKER_ID_DIR . $id_proof);
                }
            }

            // Validate and upload profile photo
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($_FILES['profile_photo']['type'], $allowed_types)) {
                    $field_errors['profile_photo'] = 'Profile photo must be JPG/PNG/GIF.';
                } elseif ($_FILES['profile_photo']['size'] > $max_size) {
                    $field_errors['profile_photo'] = 'Profile photo must be less than 5MB.';
                } else {
                    $profile_photo = time() . '_' . $_FILES['profile_photo']['name'];
                    move_uploaded_file($_FILES['profile_photo']['tmp_name'], WORKER_PHOTO_DIR . $profile_photo);
                }
            }

            // Validate and upload passbook image (mandatory)
            if (empty($field_errors)) {
                if (!isset($_FILES['passbook_image']) || (int)($_FILES['passbook_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    $field_errors['passbook_image'] = 'Passbook image is required.';
                } else {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
                    $max_size = 5 * 1024 * 1024; // 5MB

                    if (!in_array($_FILES['passbook_image']['type'], $allowed_types, true)) {
                        $field_errors['passbook_image'] = 'Passbook image must be JPG/PNG/WEBP.';
                    } elseif ($_FILES['passbook_image']['size'] > $max_size) {
                        $field_errors['passbook_image'] = 'Passbook image must be less than 5MB.';
                    } else {
                        $ext = strtolower(pathinfo((string)$_FILES['passbook_image']['name'], PATHINFO_EXTENSION));
                        if ($ext === '') {
                            $ext = 'jpg';
                        }
                        $passbook_image = 'passbook_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                        move_uploaded_file($_FILES['passbook_image']['tmp_name'], WORKER_PASSBOOK_DIR . $passbook_image);
                    }
                }
            }
            
            if (empty($field_errors)) {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $full_name_s = sanitize($form_data['full_name']);
                $phone_s = sanitize($form_data['phone']);
                $address_s = sanitize($form_data['address']);
                $city_s = sanitize($form_data['city']);
                $skills_s = sanitize(implode(', ', $form_data['skills']));
                $bank_name_s = sanitize($form_data['bank_account_name']);
                $bank_no_s = sanitize($form_data['bank_account_number']);
                $bank_ifsc_s = sanitize($form_data['bank_ifsc']);
                $query = "INSERT INTO workers (
                            full_name, email, phone, password, address, city, skills,
                            id_proof, profile_photo, passbook_image, status,
                            bank_account_name, bank_account_number, bank_ifsc
                          ) VALUES (
                            '$full_name_s', '$email_s', '$phone_s', '$hashed_password', '$address_s', '$city_s', '$skills_s',
                            '$id_proof', '$profile_photo', '$passbook_image', 'pending',
                            " . ($bank_name_s !== '' ? "'$bank_name_s'" : "NULL") . ",
                            " . ($bank_no_s !== '' ? "'$bank_no_s'" : "NULL") . ",
                            " . ($bank_ifsc_s !== '' ? "'$bank_ifsc_s'" : "NULL") . "
                          )";

                if (mysqli_query($conn, $query)) {
                    $success = 'Registration successful! Your application is pending admin approval. You will be notified via email.';
                    $form_data = [
                        'full_name' => '',
                        'email' => '',
                        'phone' => '',
                        'address' => '',
                        'city' => '',
                        'skills' => [],
                        'bank_account_name' => '',
                        'bank_account_number' => '',
                        'bank_ifsc' => ''
                    ];
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }

    if (!empty($field_errors)) {
        $step_map = [
            'full_name' => 1,
            'email' => 2,
            'phone' => 2,
            'address' => 3,
            'city' => 3,
            'password' => 4,
            'confirm_password' => 4,
            'skills' => 5,
            'bank_account_name' => 6,
            'bank_account_number' => 6,
            'bank_ifsc' => 6,
            'id_proof' => 7,
            'profile_photo' => 7,
            'passbook_image' => 7
        ];
        foreach (array_keys($field_errors) as $field_key) {
            if (isset($step_map[$field_key])) {
                $first_error_step = $step_map[$field_key];
                break;
            }
        }

        foreach (array_keys($field_errors) as $field_key) {
            if (isset($form_data[$field_key]) && is_string($form_data[$field_key])) {
                $form_data[$field_key] = '';
            }
            if ($field_key === 'skills') {
                $form_data['skills'] = [];
            }
        }
        $error = 'Please fix highlighted fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Become a Worker - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .field-error-animate {
            animation: shakeField 0.38s ease-in-out;
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.12);
        }
        .wizard-shell {
            background: linear-gradient(145deg, #ffffff, #f4f8ff);
            border-radius: 18px;
            border: 1px solid #e8eefc;
            box-shadow: 0 14px 38px rgba(41, 60, 107, 0.10);
            overflow: hidden;
        }
        .wizard-head {
            background: linear-gradient(120deg, #0d6efd, #1e3a8a);
            color: #fff;
            padding: 1.1rem 1.2rem;
        }
        .wizard-steps {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 0.8rem;
        }
        .wizard-chip {
            border: 1px solid rgba(255,255,255,0.35);
            border-radius: 999px;
            font-size: 0.78rem;
            padding: 0.32rem 0.72rem;
            opacity: 0.72;
            transition: all 0.2s ease;
        }
        .wizard-chip.active {
            background: #fff;
            color: #1e3a8a;
            opacity: 1;
            font-weight: 600;
        }
        .wizard-chip.done {
            opacity: 0.95;
            border-color: rgba(255,255,255,0.8);
        }
        .wizard-body {
            padding: 1.35rem;
        }
        .wizard-step {
            display: none;
            animation: fadeRise 0.23s ease;
        }
        .wizard-step.active {
            display: block;
        }
        .step-card {
            border: 1px solid #e8edf7;
            border-radius: 14px;
            background: #fff;
            padding: 1rem;
        }
        .step-title {
            font-size: 1.02rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
        }
        .step-subtitle {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        .wizard-actions {
            margin-top: 1rem;
            display: flex;
            gap: 0.6rem;
            justify-content: space-between;
        }
        .wizard-actions .right {
            margin-left: auto;
            display: flex;
            gap: 0.55rem;
        }
        .btn-continue {
            background: linear-gradient(90deg, #0d6efd, #2563eb);
            color: #fff;
            border: none;
        }
        .btn-continue:hover {
            color: #fff;
            filter: brightness(0.97);
        }
        @keyframes fadeRise {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes shakeField {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            50% { transform: translateX(5px); }
            75% { transform: translateX(-4px); }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-5">
                    <div class="sticky-top" style="top: 100px;">
                        <h1 class="mb-4">Become a Worker</h1>
                        <p class="lead">Join thousands of workers earning on their own schedule</p>
                        
                        <div class="benefits mt-4">
                            <div class="benefit-item mb-3">
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>Flexible Schedule</strong> - Work when you want
                            </div>
                            <div class="benefit-item mb-3">
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>Good Earnings</strong> - Competitive rates
                            </div>
                            <div class="benefit-item mb-3">
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>Quick Payments</strong> - Get paid weekly
                            </div>
                            <div class="benefit-item mb-3">
                                <i class="fas fa-check-circle text-success"></i>
                                <strong>Support</strong> - 24/7 worker support
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-7">
                    <div class="wizard-shell">
                        <div class="wizard-head">
                            <h3 class="mb-0">Worker Registration</h3>
                            <div class="wizard-steps">
                                <span class="wizard-chip" data-chip="1">1. Name</span>
                                <span class="wizard-chip" data-chip="2">2. Contact</span>
                                <span class="wizard-chip" data-chip="3">3. Address</span>
                                <span class="wizard-chip" data-chip="4">4. Password</span>
                                <span class="wizard-chip" data-chip="5">5. Skills</span>
                                <span class="wizard-chip" data-chip="6">6. Account</span>
                                <span class="wizard-chip" data-chip="7">7. Uploads</span>
                            </div>
                        </div>
                        <div class="wizard-body">
                            
                            <?php if($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="" enctype="multipart/form-data" id="workerWizardForm" data-first-error-step="<?php echo (int)$first_error_step; ?>">
                                <div class="wizard-step" data-step="1">
                                    <div class="step-card">
                                        <div class="step-title">Your Name</div>
                                        <div class="step-subtitle">Start with your identity details.</div>
                                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" name="full_name" data-required="1" class="form-control <?php echo isset($field_errors['full_name']) ? 'field-error-animate is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($form_data['full_name']); ?>">
                                        <?php if (isset($field_errors['full_name'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['full_name']); ?></div><?php endif; ?>
                                    </div>
                                    <div class="wizard-actions">
                                        <div></div>
                                        <div class="right"><button type="button" class="btn btn-continue js-next">Continue <i class="fas fa-arrow-right ms-1"></i></button></div>
                                    </div>
                                </div>

                                <div class="wizard-step" data-step="2">
                                    <div class="step-card">
                                        <div class="step-title">Contact Details</div>
                                        <div class="step-subtitle">Add email and mobile number for updates.</div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                                <input type="email" name="email" data-required="1" class="form-control <?php echo isset($field_errors['email']) ? 'field-error-animate is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($form_data['email']); ?>">
                                                <?php if (isset($field_errors['email'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['email']); ?></div><?php endif; ?>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                                <input type="tel" name="phone" data-required="1" class="form-control <?php echo isset($field_errors['phone']) ? 'field-error-animate is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($form_data['phone']); ?>">
                                                <?php if (isset($field_errors['phone'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['phone']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="wizard-actions">
                                        <button type="button" class="btn btn-outline-secondary js-prev"><i class="fas fa-arrow-left me-1"></i> Back</button>
                                        <div class="right"><button type="button" class="btn btn-continue js-next">Continue <i class="fas fa-arrow-right ms-1"></i></button></div>
                                    </div>
                                </div>

                                <div class="wizard-step" data-step="3">
                                    <div class="step-card">
                                        <div class="step-title">Address</div>
                                        <div class="step-subtitle">Tell us where you are based.</div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">City</label>
                                                <input type="text" name="city" class="form-control <?php echo isset($field_errors['city']) ? 'field-error-animate is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($form_data['city']); ?>">
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Address</label>
                                            <textarea name="address" class="form-control <?php echo isset($field_errors['address']) ? 'field-error-animate is-invalid' : ''; ?>" rows="2"><?php echo htmlspecialchars($form_data['address']); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="wizard-actions">
                                        <button type="button" class="btn btn-outline-secondary js-prev"><i class="fas fa-arrow-left me-1"></i> Back</button>
                                        <div class="right"><button type="button" class="btn btn-continue js-next">Continue <i class="fas fa-arrow-right ms-1"></i></button></div>
                                    </div>
                                </div>
                                
                                <div class="wizard-step" data-step="4">
                                    <div class="step-card">
                                        <div class="step-title">Set Password</div>
                                        <div class="step-subtitle">Use at least 8 characters for security.</div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                                <input type="password" name="password" data-required="1" data-minlength="8" class="form-control <?php echo isset($field_errors['password']) ? 'field-error-animate is-invalid' : ''; ?>">
                                                <?php if (isset($field_errors['password'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['password']); ?></div><?php endif; ?>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                                <input type="password" name="confirm_password" data-required="1" data-match="password" class="form-control <?php echo isset($field_errors['confirm_password']) ? 'field-error-animate is-invalid' : ''; ?>">
                                                <?php if (isset($field_errors['confirm_password'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['confirm_password']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="wizard-actions">
                                        <button type="button" class="btn btn-outline-secondary js-prev"><i class="fas fa-arrow-left me-1"></i> Back</button>
                                        <div class="right"><button type="button" class="btn btn-continue js-next">Continue <i class="fas fa-arrow-right ms-1"></i></button></div>
                                    </div>
                                </div>

                                <div class="wizard-step" data-step="5">
                                    <div class="step-card">
                                        <div class="step-title">Skills</div>
                                        <div class="step-subtitle">Select services you can provide.</div>
                                        <label class="form-label">Skills / Services You Provide <span class="text-danger">*</span></label>
                                        <div class="row <?php echo isset($field_errors['skills']) ? 'field-error-animate' : ''; ?>" data-required-group="skills">
                                            <?php 
                                            mysqli_data_seek($categories_result, 0);
                                            while($category = mysqli_fetch_assoc($categories_result)): 
                                            ?>
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <?php $checked_skill = in_array($category['name'], $form_data['skills'], true) ? 'checked' : ''; ?>
                                                    <input class="form-check-input" type="checkbox" name="skills[]" value="<?php echo htmlspecialchars($category['name']); ?>" id="skill<?php echo $category['id']; ?>" <?php echo $checked_skill; ?>>
                                                    <label class="form-check-label" for="skill<?php echo $category['id']; ?>"><?php echo $category['name']; ?></label>
                                                </div>
                                            </div>
                                            <?php endwhile; ?>
                                        </div>
                                        <?php if (isset($field_errors['skills'])): ?><div class="text-danger small mt-1"><?php echo htmlspecialchars($field_errors['skills']); ?></div><?php endif; ?>
                                    </div>
                                    <div class="wizard-actions">
                                        <button type="button" class="btn btn-outline-secondary js-prev"><i class="fas fa-arrow-left me-1"></i> Back</button>
                                        <div class="right"><button type="button" class="btn btn-continue js-next">Continue <i class="fas fa-arrow-right ms-1"></i></button></div>
                                    </div>
                                </div>

                                <div class="wizard-step" data-step="6">
                                    <div class="step-card">
                                        <div class="step-title">Account Details</div>
                                        <div class="step-subtitle">This account will be used for payouts and withdrawals.</div>
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label">Account Holder Name <span class="text-danger">*</span></label>
                                                <input type="text" name="bank_account_name" data-required="1" class="form-control <?php echo isset($field_errors['bank_account_name']) ? 'field-error-animate is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($form_data['bank_account_name']); ?>" placeholder="As per bank account">
                                                <?php if (isset($field_errors['bank_account_name'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['bank_account_name']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Bank Account Number <span class="text-danger">*</span></label>
                                                <input type="text" name="bank_account_number" data-required="1" class="form-control <?php echo isset($field_errors['bank_account_number']) ? 'field-error-animate is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($form_data['bank_account_number']); ?>" placeholder="Account number">
                                                <?php if (isset($field_errors['bank_account_number'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['bank_account_number']); ?></div><?php endif; ?>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">IFSC Code <span class="text-danger">*</span></label>
                                                <input type="text" name="bank_ifsc" data-required="1" class="form-control text-uppercase <?php echo isset($field_errors['bank_ifsc']) ? 'field-error-animate is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($form_data['bank_ifsc']); ?>" placeholder="IFSC">
                                                <?php if (isset($field_errors['bank_ifsc'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['bank_ifsc']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="wizard-actions">
                                        <button type="button" class="btn btn-outline-secondary js-prev"><i class="fas fa-arrow-left me-1"></i> Back</button>
                                        <div class="right"><button type="button" class="btn btn-continue js-next">Continue <i class="fas fa-arrow-right ms-1"></i></button></div>
                                    </div>
                                </div>

                                <div class="wizard-step" data-step="7">
                                    <div class="step-card">
                                        <div class="step-title">Uploads</div>
                                        <div class="step-subtitle">Upload your documents and submit application.</div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">ID Proof (Aadhar/PAN/DL)</label>
                                                <input type="file" name="id_proof" class="form-control <?php echo isset($field_errors['id_proof']) ? 'field-error-animate is-invalid' : ''; ?>" accept="image/*,.pdf">
                                                <small class="text-muted">Max 5MB</small>
                                                <?php if (isset($field_errors['id_proof'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['id_proof']); ?></div><?php endif; ?>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Profile Photo</label>
                                                <input type="file" name="profile_photo" class="form-control <?php echo isset($field_errors['profile_photo']) ? 'field-error-animate is-invalid' : ''; ?>" accept="image/*">
                                                <small class="text-muted">Max 5MB</small>
                                                <?php if (isset($field_errors['profile_photo'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['profile_photo']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label">Passbook Image <span class="text-danger">*</span></label>
                                                <input type="file" name="passbook_image" data-required="1" class="form-control <?php echo isset($field_errors['passbook_image']) ? 'field-error-animate is-invalid' : ''; ?>" accept="image/jpeg,image/png,image/webp">
                                                <small class="text-muted">JPG/PNG/WEBP, Max 5MB</small>
                                                <?php if (isset($field_errors['passbook_image'])): ?><div class="invalid-feedback d-block"><?php echo htmlspecialchars($field_errors['passbook_image']); ?></div><?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" id="terms" data-required="1">
                                            <label class="form-check-label" for="terms">I agree to the Terms & Conditions and Privacy Policy</label>
                                        </div>
                                    </div>
                                    <div class="wizard-actions">
                                        <button type="button" class="btn btn-outline-secondary js-prev"><i class="fas fa-arrow-left me-1"></i> Back</button>
                                        <div class="right">
                                            <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                            <button type="submit" class="btn btn-primary">Submit Application</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            
                            <p class="text-center mt-3">
                                Already registered? <a href="../worker/login.php">Login here</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const form = document.getElementById('workerWizardForm');
            if (!form) return;

            const steps = Array.from(form.querySelectorAll('.wizard-step'));
            const chips = Array.from(document.querySelectorAll('.wizard-chip'));
            const total = steps.length;
            let current = Math.min(total, Math.max(1, parseInt(form.dataset.firstErrorStep || '1', 10)));

            const setStep = function (target) {
                current = Math.min(total, Math.max(1, target));
                steps.forEach(function (step) {
                    const n = parseInt(step.getAttribute('data-step') || '1', 10);
                    step.classList.toggle('active', n === current);
                });
                chips.forEach(function (chip) {
                    const n = parseInt(chip.getAttribute('data-chip') || '1', 10);
                    chip.classList.toggle('active', n === current);
                    chip.classList.toggle('done', n < current);
                });
            };

            const shake = function (el) {
                el.classList.remove('field-error-animate');
                void el.offsetWidth;
                el.classList.add('field-error-animate');
            };

            const validateStep = function (stepEl) {
                let ok = true;

                stepEl.querySelectorAll('[data-required="1"]').forEach(function (field) {
                    const type = (field.getAttribute('type') || '').toLowerCase();
                    let valid = true;

                    if (type === 'checkbox') {
                        valid = field.checked;
                    } else if (type === 'file') {
                        valid = field.files && field.files.length > 0;
                    } else {
                        valid = String(field.value || '').trim() !== '';
                        const minLen = parseInt(field.getAttribute('data-minlength') || '0', 10);
                        if (valid && minLen > 0 && String(field.value).length < minLen) {
                            valid = false;
                        }
                    }

                    if (!valid) {
                        ok = false;
                        field.classList.add('is-invalid');
                        shake(field);
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });

                stepEl.querySelectorAll('[data-match]').forEach(function (field) {
                    const targetName = field.getAttribute('data-match');
                    const target = form.querySelector('[name="' + targetName + '"]');
                    if (target && String(field.value) !== String(target.value)) {
                        ok = false;
                        field.classList.add('is-invalid');
                        shake(field);
                    }
                });

                const skillsWrap = stepEl.querySelector('[data-required-group="skills"]');
                if (skillsWrap && stepEl.querySelectorAll('input[name="skills[]"]:checked').length === 0) {
                    ok = false;
                    shake(skillsWrap);
                }
                return ok;
            };

            form.querySelectorAll('.js-next').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const currentStep = form.querySelector('.wizard-step[data-step="' + current + '"]');
                    if (!currentStep || !validateStep(currentStep)) return;
                    setStep(current + 1);
                });
            });

            form.querySelectorAll('.js-prev').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setStep(current - 1);
                });
            });

            form.addEventListener('submit', function (e) {
                for (let i = 1; i <= total; i++) {
                    const step = form.querySelector('.wizard-step[data-step="' + i + '"]');
                    if (step && !validateStep(step)) {
                        e.preventDefault();
                        setStep(i);
                        break;
                    }
                }
            });

            form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    form.querySelectorAll('.is-invalid').forEach(function (el) {
                        el.classList.remove('is-invalid');
                    });
                    setStep(1);
                }, 0);
            });

            setStep(current);
        })();
    </script>
</body>
</html>


