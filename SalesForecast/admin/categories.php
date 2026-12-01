<?php

include "../includes/db.php";
include "../includes/session.php";

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<main class="main-content">
  <div class="categories-container">
    <!-- Page Header -->
    <div class="page-header">
      <h2>Categories</h2>

      <button
        type="button"
        class="btn add-category-btn"
        data-bs-toggle="modal"
        data-bs-target="#addCategoryModal"
      >
        <i class="bi bi-plus-lg"></i>
        Add Category
      </button>
    </div>

    <!-- Card -->
    <div class="category-card">
      <!-- Search -->
      <div class="search-category">
        <div class="search-input">
          <i class="bi bi-search"></i>
          <input
            type="text"
            id="searchCategory"
            placeholder="Search categories..."
          />
        </div>
        <!-- table card -->
        <div class="table-card">
          <table class="table category-table">
            <!-- <table class="table category-table align-middle"> -->

            <thead>
              <tr>
                <th>#</th>
                <th>Category Name</th>
                <th>Description</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>

            <tbody id="categoryTable"></tbody>
          </table>
        </div>

        <div class="table-footer">
          <div id="showingEntries"></div>

          <div class="pagination-wrapper" id="pagination"></div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include "../includes/footer.php"; ?>

<!-- Add Category Modal Start -->

<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content category-modal">
      <!-- Modal Header -->
      <div class="modal-header">
        <h5 class="modal-title">Add Category</h5>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"
        ></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body">
        <form action="" method="POST" id="categoryForm">
          <!-- Category Name -->
          <div class="mb-3">
            <label class="form-label"> Category Name </label>

            <input
              type="text"
              name="category_name"
              class="form-control custom-input"
              placeholder="e.g. Electronics"
              maxlength="100"
              required
            />
          </div>

          <!-- Description -->

          <div class="mb-3">
            <label class="form-label"> Description </label>

            <textarea
              name="description"
              rows="4"
              class="form-control custom-input"
              placeholder="Enter a short description"
              maxlength="255"
            ></textarea>
          </div>

          <!-- Status -->
          <div class="mb-4">
            <label class="form-label d-block"> Status </label>

            <div class="status-radio">
              <div class="form-check">
                <input
                  class="form-check-input"
                  type="radio"
                  name="status"
                  value="Active"
                  checked
                />

                <label class="form-check-label"> Active </label>
              </div>

              <div class="form-check">
                <input
                  class="form-check-input"
                  type="radio"
                  name="status"
                  value="Inactive"
                />

                <label class="form-check-label"> Inactive </label>
              </div>
            </div>
          </div>

          <!-- Footer Buttons -->
          <div class="modal-footer border-0 px-0 pb-0">
            <button
              type="button"
              class="btn cancel-btn"
              data-bs-dismiss="modal"
            >
              Cancel
            </button>

            <button type="submit" name="add_category" class="btn save-btn">
              Save Category
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Add Category Modal End -->

<!-- Edit Category Modal Start -->

<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content category-modal">
      <!-- Header -->
      <div class="modal-header">
        <h5 class="modal-title">Edit Category</h5>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"
        ></button>
      </div>

      <!-- Body -->
      <div class="modal-body">
        <form id="editCategoryForm">
          <!-- Hidden ID -->
          <input type="hidden" id="edit_category_id" name="category_id" />

          <!-- Category Name -->
          <div class="mb-3">
            <label class="form-label"> Category Name </label>

            <input
              type="text"
              id="edit_category_name"
              name="category_name"
              maxlength="100"
              class="form-control custom-input"
              required
            />
          </div>

          <!-- Description -->
          <div class="mb-3">
            <label class="form-label"> Description </label>

            <textarea
              id="edit_description"
              name="description"
              maxlength="255"
              rows="4"
              class="form-control custom-input"
            ></textarea>
          </div>

          <!-- Status -->
          <div class="mb-4">
            <label class="form-label d-block"> Status </label>

            <div class="status-radio">
              <div class="form-check">
                <input
                  class="form-check-input"
                  type="radio"
                  id="edit_active"
                  name="status"
                  value="Active"
                />

                <label class="form-check-label" for="edit_active">
                  Active
                </label>
              </div>

              <div class="form-check">
                <input
                  class="form-check-input"
                  type="radio"
                  id="edit_inactive"
                  name="status"
                  value="Inactive"
                />

                <label class="form-check-label" for="edit_inactive">
                  Inactive
                </label>
              </div>
            </div>
          </div>

          <!-- Footer -->
          <div class="modal-footer border-0 px-0 pb-0">
            <button
              type="button"
              class="btn cancel-btn"
              data-bs-dismiss="modal"
            >
              Cancel
            </button>

            <button type="submit" class="btn save-btn">Update Category</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Edit Category Modal End -->

<!-- View Category Modal Start -->

<div class="modal fade" id="viewCategoryModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content category-modal">
      <div class="modal-header">
        <h5 class="modal-title">Category Details</h5>

        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <table class="table">
          <tr>
            <th width="35%">Category Name</th>

            <td id="view_name"></td>
          </tr>

          <tr>
            <th>Description</th>

            <td id="view_description"></td>
          </tr>

          <tr>
            <th>Status</th>

            <td id="view_status"></td>
          </tr>

          <tr>
            <th>Created At</th>

            <td id="view_created"></td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- View Category Modal End -->
