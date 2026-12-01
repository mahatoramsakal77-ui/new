<?php

include "../includes/db.php";
include "../includes/session.php";

$user = getCurrentUser($conn);

if (!$user) {
    redirectTo("../login.php");
}

$profileImage = !empty($user['profile_image'])
    ? "../assets/uploads/profiles/" . rawurlencode(basename($user['profile_image']))
    : "../assets/images/user.png";

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<main class="main-content">
  <div class="profile-container">

    <!-- Page Header -->
    <div class="page-header">
      <h2>My Profile</h2>
    </div>

    <div class="profile-layout">

      <!-- Left Card -->
      <div class="profile-card-left">
        <div class="profile-avatar-wrapper">
          <img src="<?php echo e($profileImage); ?>" alt="Profile" class="profile-avatar" id="profileAvatarPreview">
        </div>

        <h4><?php echo e($user['full_name']); ?></h4>
        <p class="role-text"><?php echo e($user['role']); ?></p>

        <button type="button" class="btn change-photo-btn" data-bs-toggle="modal" data-bs-target="#changePhotoModal">
          <i class="bi bi-camera"></i>
          Change Photo
        </button>
      </div>

      <!-- Right Card -->
      <div class="profile-card-right">

        <div class="info-section">
          <div class="info-section-header">
            <h5>Personal Information</h5>
          </div>

          <div class="info-grid">
            <div class="info-item">
              <label>Full Name</label>
              <p><?php echo e($user['full_name']); ?></p>
            </div>

            <div class="info-item">
              <label>Email</label>
              <p><?php echo e($user['email'] ?: 'N/A'); ?></p>
            </div>

            <div class="info-item">
              <label>Phone</label>
              <p><?php echo e($user['phone'] ?? '' ?: 'N/A'); ?></p>
            </div>

            <div class="info-item">
              <label>Address</label>
              <p><?php echo e($user['address'] ?? '' ?: 'N/A'); ?></p>
            </div>

            <div class="info-item">
              <label>Role</label>
              <p><?php echo e($user['role']); ?></p>
            </div>

            <div class="info-item">
              <label>Join Date</label>
              <p><?php echo formatDate($user['created_at']); ?></p>
            </div>
          </div>
        </div>

        <div class="info-section">
          <div class="info-section-header">
            <h5>Account Information</h5>
          </div>

          <div class="info-grid">
            <div class="info-item">
              <label>Username</label>
              <p><?php echo e($user['username']); ?></p>
            </div>

            <div class="info-item">
              <label>Last Login</label>
              <p><?php echo isset($_SESSION['login_time']) ? formatDateTime($_SESSION['login_time']) : formatDateTime(date('Y-m-d H:i:s')); ?></p>
            </div>

            <div class="info-item">
              <label>Account Status</label>
              <p><span class="status active">Active</span></p>
            </div>
          </div>
        </div>

        <button type="button" class="btn edit-profile-btn" data-bs-toggle="modal" data-bs-target="#editProfileModal">
          <i class="bi bi-pencil"></i>
          Edit Profile
        </button>

      </div>
    </div>
  </div>
</main>

<?php include "../includes/footer.php"; ?>

<!-- Edit Profile Modal Start -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content profile-modal">
      <div class="modal-header">
        <h5 class="modal-title">Edit Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <form id="editProfileForm">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" autocomplete="name" class="form-control custom-input" value="<?php echo e($user['full_name']); ?>" required>
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" autocomplete="email" class="form-control custom-input" value="<?php echo e($user['email']); ?>" required>
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label">Phone</label>
              <input type="text" name="phone" inputmode="tel" maxlength="13" placeholder="e.g. 9812345678" autocomplete="tel" class="form-control custom-input" value="<?php echo e($user['phone'] ?? ''); ?>">
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label">Username</label>
              <input type="text" class="form-control custom-input" value="<?php echo e($user['username']); ?>" disabled>
            </div>

            <div class="col-12 mb-3">
              <label class="form-label">Address</label>
              <textarea name="address" autocomplete="street-address" rows="3" class="form-control custom-input"><?php echo e($user['address'] ?? ''); ?></textarea>
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label">New Password</label>
              <input type="password" name="password" autocomplete="new-password" class="form-control custom-input" placeholder="Leave blank to keep current password">
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label">Confirm Password</label>
              <input type="password" name="confirm_password" autocomplete="new-password" class="form-control custom-input" placeholder="Confirm new password">
            </div>
          </div>

          <div class="modal-footer border-0 px-0 pb-0">
            <button type="button" class="btn cancel-btn" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn save-btn">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<!-- Edit Profile Modal End -->

<!-- Change Photo Modal Start -->
<div class="modal fade" id="changePhotoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content profile-modal">
      <div class="modal-header">
        <h5 class="modal-title">Change Profile Photo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <form id="changePhotoForm" enctype="multipart/form-data">
          <div class="photo-preview-wrapper">
            <img src="<?php echo e($profileImage); ?>" alt="Preview" id="photoPreview">
          </div>

          <div class="mb-3">
            <label class="form-label">Profile Photo</label>

            <div class="custom-file-upload">
              <input
                type="file"
                name="profile_image"
                id="profileImageInput"
                accept="image/jpeg,image/png,image/webp,image/gif"
                required
              >

              <label for="profileImageInput" class="choose-file-btn">
                <i class="bi bi-cloud-arrow-up"></i>
                Choose Photo
              </label>

              <span id="profileImageFileName" class="selected-file-name">
                No photo selected
              </span>
            </div>

            <small class="photo-help-text">
              JPG, PNG, WEBP or GIF · Maximum 2 MB
            </small>
          </div>

          <div class="modal-footer border-0 px-0 pb-0">
            <button type="button" class="btn cancel-btn" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn save-btn">Upload Photo</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<!-- Change Photo Modal End -->
