<?php
require_once '../config.php';

if (!is_worker_logged_in()) {
    redirect('worker/login.php');
}

$worker_id = $_SESSION['worker_id'];
$worker = get_worker_data($worker_id);

// Fetch active categories for skills selection
$categories_query = "SELECT * FROM categories WHERE status = 'active'";
$categories_result = mysqli_query($conn, $categories_query);

$message = '';
$error = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'updated') {
    $message = '<div class="alert alert-success alert-dismissible fade show">Profile updated successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

if (isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $experience_years = intval($_POST['experience_years']);
    $skills = isset($_POST['skills']) ? implode(', ', $_POST['skills']) : '';

    if (empty($full_name) || empty($phone)) {
        $error = 'Full name and phone are required.';
    }

    // Handle profile photo upload
    $profile_photo = $worker['profile_photo'];
    if (!$error && isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024;

        if (!in_array($_FILES['profile_photo']['type'], $allowed_types)) {
            $error = 'Profile photo must be an image file (JPG, PNG, GIF).';
        } elseif ($_FILES['profile_photo']['size'] > $max_size) {
            $error = 'Profile photo file size must be less than 5MB.';
        } else {
            $profile_photo = time() . '_' . $_FILES['profile_photo']['name'];
            move_uploaded_file($_FILES['profile_photo']['tmp_name'], WORKER_PHOTO_DIR . $profile_photo);
        }
    }

    // Handle ID proof upload
    $id_proof = $worker['id_proof'];
    if (!$error && isset($_FILES['id_proof']) && $_FILES['id_proof']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
        $max_size = 5 * 1024 * 1024;

        if (!in_array($_FILES['id_proof']['type'], $allowed_types)) {
            $error = 'ID proof must be an image (JPG, PNG, GIF) or PDF file.';
        } elseif ($_FILES['id_proof']['size'] > $max_size) {
            $error = 'ID proof file size must be less than 5MB.';
        } else {
            $id_proof = time() . '_' . $_FILES['id_proof']['name'];
            move_uploaded_file($_FILES['id_proof']['tmp_name'], WORKER_ID_DIR . $id_proof);
        }
    }

    if (!$error) {
        $update_query = "UPDATE workers 
                         SET full_name = '$full_name',
                             phone = '$phone',
                             address = '$address',
                             city = '$city',
                             skills = '$skills',
                             experience_years = $experience_years,
                             profile_photo = '$profile_photo',
                             id_proof = '$id_proof'
                         WHERE id = $worker_id";

        if (mysqli_query($conn, $update_query)) {
            header("Location: profile.php?msg=updated");
            exit();
        } else {
            $error = 'Failed to update profile. Please try again.';
        }
    }
}

$worker = get_worker_data($worker_id);
$worker_skills = array_filter(array_map('trim', explode(',', $worker['skills'] ?? '')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - TaskRabbit Worker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .sidebar {
            background: #f8f9fa;
            min-height: calc(100vh - 76px);
            padding: 20px;
        }
        .sidebar .nav-link {
            color: #495057;
            padding: 12px 20px;
            margin-bottom: 5px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
        }
        .worker-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .profile-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 sidebar">
                <div class="text-center mb-4">
                    <?php if($worker['profile_photo']): ?>
                        <img src="../<?php echo WORKER_PHOTO_DIR . $worker['profile_photo']; ?>" class="worker-avatar mb-3">
                    <?php else: ?>
                        <div class="worker-avatar mx-auto mb-3 bg-primary text-white d-flex align-items-center justify-content-center" style="font-size: 2.5rem;">
                            <?php echo strtoupper(substr($worker['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <h5 class="mb-0"><?php echo $worker['full_name']; ?></h5>
                    <small class="text-muted"><?php echo $worker['email']; ?></small>
                </div>
                
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="jobs.php">
                            <i class="fas fa-briefcase"></i> My Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="earnings.php">
                            <i class="fas fa-wallet"></i> Earnings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 col-lg-10 px-md-4 py-4">
                <h1 class="h2 mb-4">My Profile</h1>

                <?php echo $message; ?>
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="profile-card mb-4">
                                <h5 class="mb-3">Personal Information</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="full_name" class="form-control" value="<?php echo $worker['full_name']; ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="<?php echo $worker['email']; ?>" disabled>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" name="phone" class="form-control" value="<?php echo $worker['phone']; ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">City</label>
                                        <input type="text" name="city" class="form-control" value="<?php echo $worker['city']; ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea name="address" class="form-control" rows="2"><?php echo $worker['address']; ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Experience (Years)</label>
                                        <input type="number" name="experience_years" class="form-control" min="0" value="<?php echo $worker['experience_years']; ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Availability</label>
                                        <input type="text" class="form-control" value="<?php echo ucfirst($worker['availability']); ?>" disabled>
                                    </div>
                                </div>
                            </div>

                            <div class="profile-card mb-4">
                                <h5 class="mb-3">Skills / Services</h5>
                                <div class="row">
                                    <?php 
                                    mysqli_data_seek($categories_result, 0);
                                    while($category = mysqli_fetch_assoc($categories_result)): 
                                        $is_checked = in_array($category['name'], $worker_skills);
                                    ?>
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="skills[]" value="<?php echo $category['name']; ?>" id="skill<?php echo $category['id']; ?>" <?php echo $is_checked ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="skill<?php echo $category['id']; ?>">
                                                <?php echo $category['name']; ?>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>

                        </div>

                        <div class="col-lg-4">
                            <div class="profile-card mb-4">
                                <h5 class="mb-3">Profile Photo</h5>
                                <div class="text-center">
                                    <?php if($worker['profile_photo']): ?>
                                        <img src="../<?php echo WORKER_PHOTO_DIR . $worker['profile_photo']; ?>" class="worker-avatar mb-3">
                                    <?php else: ?>
                                        <div class="worker-avatar mx-auto mb-3 bg-primary text-white d-flex align-items-center justify-content-center" style="font-size: 2.5rem;">
                                            <?php echo strtoupper(substr($worker['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <input type="file" name="profile_photo" class="form-control" accept="image/*">
                                <small class="text-muted">Max 5MB</small>
                            </div>

                            <div class="profile-card mb-4">
                                <h5 class="mb-3">ID Proof</h5>
                                <?php if($worker['id_proof']): ?>
                                    <p class="mb-2">Current file: <strong><?php echo $worker['id_proof']; ?></strong></p>
                                <?php else: ?>
                                    <p class="text-muted mb-2">No ID proof uploaded.</p>
                                <?php endif; ?>
                                <input type="file" name="id_proof" class="form-control" accept="image/*,.pdf">
                                <small class="text-muted">Max 5MB</small>
                            </div>

                            <div class="profile-card">
                                <button type="submit" name="update_profile" class="btn btn-primary w-100">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
