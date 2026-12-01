<?php

include "../includes/db.php";
include "../includes/session.php";

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<!-- Main Content -->
<div class="main-content">
  <!-- Products Container -->
  <div class="products-container">
    <!-- Page Header -->
    <div class="page-header">
      <h2>Products</h2>

      <button
        type="button"
        class="btn add-product-btn"
        data-bs-toggle="modal"
        data-bs-target="#addProductModal"
      >
        <i class="bi bi-plus-lg"></i>
        Add Product
      </button>
    </div>

    <!-- Product Card -->
    <div class="product-card">
      <!-- Search -->
      <div class="search-product">
        <div class="search-input">
          <i class="bi bi-search"></i>

          <input
            type="text"
            id="searchProduct"
            placeholder="Search products..."
          />
        </div>

        <!-- Table Card -->
        <div class="table-card">
          <table class="table product-table">
            <thead>
              <tr>
                <th>#</th>

                <th>Product Name</th>

                <th>Category</th>

                <th>Price</th>

                <th>Stock</th>

                <th>Status</th>

                <th>Actions</th>
              </tr>
            </thead>

            <tbody id="productTable">
              <!-- Products will be loaded here using AJAX -->
            </tbody>
          </table>
        </div>

        <!-- Table Footer -->
        <div class="table-footer">
          <div id="productShowingEntries"></div>

          <div class="pagination-wrapper" id="productPagination"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content product-modal">
      <!-- Modal Header -->
      <div class="modal-header">
        <h5 class="modal-title">Add Product</h5>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"
        ></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body">
        <form id="productForm">
          <!-- Product Name -->
          <div class="mb-3">
            <label class="form-label"> Product Name </label>

            <input
              type="text"
              name="product_name"
              class="form-control custom-input"
              placeholder="Enter product name"
              required
            />
          </div>

          <!-- Category -->
          <div class="mb-3">
            <label class="form-label"> Category </label>

            <select
              name="category_id"
              class="form-select custom-input"
              required
            >
              <option value="">Select category</option>
            </select>
          </div>

          <!-- Price -->
          <div class="mb-3">
            <label class="form-label"> Price </label>

            <input
              type="number"
              name="price" inputmode="decimal" maxlength="12"
              class="form-control custom-input"
              placeholder="Enter product price"
              min="0"
              step="0.01"
              required
            />
          </div>

          <!-- Stock -->
          <div class="mb-3">
            <label class="form-label"> Stock </label>

            <input
              type="number"
              name="stock" inputmode="numeric" min="0" step="1" maxlength="9"
              class="form-control custom-input"
              placeholder="Enter stock quantity"
              min="0"
              required
            />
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

            <button type="submit" class="btn save-btn">Save Product</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- View Product Modal Start -->

<div class="modal fade" id="viewProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content product-modal">
      <div class="modal-header">
        <h5 class="modal-title">Product Details</h5>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"
        ></button>
      </div>

      <div class="modal-body">
        <table class="table">
          <tr>
            <th width="40%">Product Name</th>
            <td id="view_product_name"></td>
          </tr>

          <tr>
            <th>Category</th>
            <td id="view_product_category"></td>
          </tr>

          <tr>
            <th>Price</th>
            <td id="view_product_price"></td>
          </tr>

          <tr>
            <th>Stock</th>
            <td id="view_product_stock"></td>
          </tr>

          <tr>
            <th>Status</th>
            <td id="view_product_status"></td>
          </tr>

          <tr>
            <th>Created At</th>
            <td id="view_product_created"></td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- View Product Modal End -->
<!-- Edit Product Modal Start -->

<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content product-modal">
      <!-- Header -->
      <div class="modal-header">
        <h5 class="modal-title">Edit Product</h5>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"
        ></button>
      </div>

      <!-- Body -->
      <div class="modal-body">
        <form id="editProductForm">
          <!-- Product ID -->
          <input type="hidden" name="product_id" id="edit_product_id" />

          <!-- Product Name -->
          <div class="mb-3">
            <label class="form-label"> Product Name </label>

            <input
              type="text"
              name="product_name"
              id="edit_product_name"
              class="form-control custom-input"
              required
            />
          </div>

          <!-- Category -->
          <div class="mb-3">
            <label class="form-label"> Category </label>

            <select
              name="category_id"
              id="edit_category_id"
              class="form-select custom-input"
              required
            >
              <option value="">Select category</option>
            </select>
          </div>

          <!-- Price -->
          <div class="mb-3">
            <label class="form-label"> Price </label>

            <input
              type="number"
              name="price" inputmode="decimal" maxlength="12"
              id="edit_price"
              class="form-control custom-input"
              min="0"
              step="0.01"
              required
            />
          </div>

          <!-- Stock -->
          <div class="mb-3">
            <label class="form-label"> Stock </label>

            <input
              type="number"
              name="stock" inputmode="numeric" min="0" step="1" maxlength="9"
              id="edit_stock"
              class="form-control custom-input"
              min="0"
              required
            />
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
                  id="edit_active"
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
                  name="status"
                  id="edit_inactive"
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

            <button type="submit" class="btn save-btn">Update Product</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Edit Product Modal End -->

<?php include "../includes/footer.php"; ?>
