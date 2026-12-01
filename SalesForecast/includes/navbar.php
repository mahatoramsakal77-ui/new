<?php
$navUser = function_exists('getCurrentUser') ? getCurrentUser($conn) : null;
$navUserName = $navUser['full_name'] ?? 'Admin User';
$navUserRole = $navUser['role'] ?? 'Administrator';
$navUserImage = !empty($navUser['profile_image'])
    ? "../assets/uploads/profiles/" . $navUser['profile_image']
    : "../assets/images/user.png";
?>
<nav class="navbar navbar-custom">
    <div class="navbar-left">
        <button type="button" class="menu-btn" aria-label="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div class="search-box global-search-wrap">
            <i class="bi bi-search"></i>
            <input id="globalSearchInput" type="text" autocomplete="off" placeholder="Search anything...">
            <div id="globalSearchResults" class="global-search-results" aria-hidden="true"></div>
        </div>
    </div>

    <div class="navbar-right">
        <div class="nav-dropdown-wrap">
            <button type="button" class="nav-icon nav-icon-btn" id="notificationBtn" aria-label="Notifications" aria-expanded="false">
                <i class="bi bi-bell"></i>
                <span class="badge-dot" id="notificationDot"></span>
                <span class="nav-count" id="notificationCount">0</span>
            </button>
            <div class="nav-dropdown" id="notificationDropdown">
                <div class="nav-dropdown-header"><strong>Notifications</strong><span id="notificationHeaderCount">0</span></div>
                <div id="notificationList" class="nav-dropdown-list"><div class="nav-empty">Loading...</div></div>
            </div>
        </div>

        <div class="nav-dropdown-wrap">
            <button type="button" class="nav-icon nav-icon-btn" id="messageBtn" aria-label="Messages" aria-expanded="false">
                <i class="bi bi-envelope"></i>
                <span class="badge-dot" id="messageDot"></span>
                <span class="nav-count" id="messageCount">0</span>
            </button>
            <div class="nav-dropdown" id="messageDropdown">
                <div class="nav-dropdown-header"><strong>Messages</strong><span id="messageHeaderCount">0</span></div>
                <div id="messageList" class="nav-dropdown-list"><div class="nav-empty">Loading...</div></div>
            </div>
        </div>

        <a href="profile.php" class="user-box" style="text-decoration:none;">
            <img src="<?php echo e($navUserImage); ?>" alt="User">
            <div class="user-info">
                <h6><?php echo e($navUserName); ?></h6>
                <p><?php echo e($navUserRole); ?></p>
            </div>
        </a>
    </div>
</nav>
