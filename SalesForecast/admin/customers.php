<?php

include "../includes/db.php";
include "../includes/session.php";

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<!-- Main Content -->
<div class="main-content">
  <div class="customers-container">
    <!-- Page Header -->
    <div class="page-header">
      <h2>Customers</h2>

      <button
        type="button"
        class="btn add-customer-btn"
        data-bs-toggle="modal"
        data-bs-target="#addCustomerModal">
        <i class="bi bi-plus-lg"></i>
        Add Customer
      </button>
    </div>

    <!-- Customer Card -->
    <div class="customer-card">
      <!-- Search -->
      <div class="search-customer">
        <div class="search-input">
          <i class="bi bi-search"></i>

          <input
            type="text"
            id="searchCustomer"
            placeholder="Search customers..." />
        </div>
      </div>

      <!-- Customer Table -->
      <div class="table-card">
        <table class="table customer-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Customer Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody id="customerTable">
            <!-- Customers will be loaded here later -->
          </tbody>
        </table>
      </div>

      <!-- Table Footer -->
      <div class="table-footer">
        <div id="customerShowingEntries"></div>

        <div class="pagination-wrapper" id="customerPagination"></div>
      </div>
    </div>
  </div>
</div>

<!-- =====================================================
     Add Customer Modal
===================================================== -->

<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content customer-modal">
      <!-- Modal Header -->
      <div class="modal-header">
        <h5 class="modal-title">Add Customer</h5>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body">
        <form id="customerForm">
          <!-- Customer Name -->
          <div class="mb-3">
            <label class="form-label"> Customer Name </label>

            <input
              type="text"
              name="customer_name"
              maxlength="100"
              autocomplete="name"
              class="form-control customer-input"
              placeholder="Enter customer name"
              required />
          </div>

          <!-- Email -->
          <div class="mb-3">
            <label class="form-label"> Email </label>

            <input
              type="email"
              name="email"
              maxlength="100"
              autocomplete="email"
              class="form-control customer-input"
              placeholder="Enter email"
              required />
          </div>

          <!-- Phone -->
          <div class="mb-3">
            <label class="form-label"> Phone </label>

            <input
              type="text"
              name="phone" inputmode="tel" autocomplete="tel" maxlength="14" pattern="(?:\+977)?9[6-8][0-9]{8}"
              class="form-control customer-input"
              placeholder="e.g. 9812345678" />
          </div>

          <!-- Status -->
          <div class="mb-4">
            <label class="form-label d-block"> Status </label>

            <div class="customer-status-radio">
              <!-- Active -->
              <div class="form-check">
                <input
                  class="form-check-input"
                  type="radio"
                  name="status"
                  value="Active"
                  checked />

                <label class="form-check-label"> Active </label>
              </div>

              <!-- Inactive -->
              <div class="form-check">
                <input
                  class="form-check-input"
                  type="radio"
                  name="status"
                  value="Inactive" />

                <label class="form-check-label"> Inactive </label>
              </div>
            </div>
          </div>

          <!-- Modal Buttons -->
          <div class="modal-footer border-0 px-0 pb-0">
            <button
              type="button"
              class="btn customer-cancel-btn"
              data-bs-dismiss="modal">
              Cancel
            </button>

            <button type="submit" class="btn customer-save-btn">
              Add Customer
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- =====================================================
     Edit Customer Modal
===================================================== -->

<div
  class="modal fade"
  id="editCustomerModal"
  tabindex="-1"
  aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">

    <div class="modal-content customer-modal">

      <!-- Modal Header -->
      <div class="modal-header">

        <h5 class="modal-title">
          Edit Customer
        </h5>

        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"></button>

      </div>

      <!-- Modal Body -->
      <div class="modal-body">

        <form id="editCustomerForm">

          <!-- Customer ID -->
          <input
            type="hidden"
            name="customer_id"
            id="edit_customer_id">

          <!-- Customer Name -->
          <div class="mb-3">

            <label class="form-label">
              Customer Name
            </label>

            <input
              type="text"
              name="customer_name"
              maxlength="100"
              autocomplete="name"
              id="edit_customer_name"
              class="form-control customer-input"
              placeholder="Enter customer name"
              required>

          </div>

          <!-- Email -->
          <div class="mb-3">

            <label class="form-label">
              Email
            </label>

            <input
              type="email"
              name="email"
              maxlength="100"
              autocomplete="email"
              id="edit_customer_email"
              class="form-control customer-input"
              placeholder="Enter email"
              required>

          </div>

          <!-- Phone -->
          <div class="mb-3">

            <label class="form-label">
              Phone
            </label>

            <input
              type="text"
              name="phone" inputmode="tel" autocomplete="tel" maxlength="14" pattern="(?:\+977)?9[6-8][0-9]{8}"
              id="edit_customer_phone"
              class="form-control customer-input"
              placeholder="e.g. 9812345678">

          </div>

          <!-- Status -->
          <div class="mb-4">

            <label class="form-label d-block">
              Status
            </label>

            <div class="customer-status-radio">

              <!-- Active -->
              <div class="form-check">

                <input
                  class="form-check-input"
                  type="radio"
                  name="status"
                  id="edit_customer_active"
                  value="Active">

                <label
                  class="form-check-label"
                  for="edit_customer_active">
                  Active
                </label>

              </div>

              <!-- Inactive -->
              <div class="form-check">

                <input
                  class="form-check-input"
                  type="radio"
                  name="status"
                  id="edit_customer_inactive"
                  value="Inactive">

                <label
                  class="form-check-label"
                  for="edit_customer_inactive">
                  Inactive
                </label>

              </div>

            </div>

          </div>

          <!-- Buttons -->
          <div class="modal-footer border-0 px-0 pb-0">

            <button
              type="button"
              class="btn customer-cancel-btn"
              data-bs-dismiss="modal">
              Cancel
            </button>

            <button
              type="submit"
              class="btn customer-save-btn">
              Update Customer
            </button>

          </div>

        </form>

      </div>

    </div>

  </div>
</div>

<!-- =====================================================
     View Customer Modal
===================================================== -->

<div
    class="modal fade"
    id="viewCustomerModal"
    tabindex="-1"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content customer-modal">

            <!-- Modal Header -->
            <div class="modal-header">

                <h5 class="modal-title">
                    Customer Details
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>

            </div>

            <!-- Modal Body -->
            <div class="modal-body">

                <div class="customer-view-details">

                    <!-- Customer Name -->
                    <div class="customer-detail-item">

                        <label>
                            Customer Name
                        </label>

                        <div
                            id="view_customer_name"
                            class="customer-detail-value"
                        >
                            N/A
                        </div>

                    </div>


                    <!-- Email -->
                    <div class="customer-detail-item">

                        <label>
                            Email
                        </label>

                        <div
                            id="view_customer_email"
                            class="customer-detail-value"
                        >
                            N/A
                        </div>

                    </div>


                    <!-- Phone -->
                    <div class="customer-detail-item">

                        <label>
                            Phone
                        </label>

                        <div
                            id="view_customer_phone"
                            class="customer-detail-value"
                        >
                            N/A
                        </div>

                    </div>


                    <!-- Status -->
                    <div class="customer-detail-item">

                        <label>
                            Status
                        </label>

                        <div
                            id="view_customer_status"
                            class="customer-detail-value"
                        >
                            N/A
                        </div>

                    </div>


                    <!-- Created At -->
                    <div class="customer-detail-item">

                        <label>
                            Created At
                        </label>

                        <div
                            id="view_customer_created"
                            class="customer-detail-value"
                        >
                            N/A
                        </div>

                    </div>

                </div>

            </div>

            <!-- Modal Footer -->
            <div class="modal-footer border-0">

                <button
                    type="button"
                    class="btn customer-cancel-btn"
                    data-bs-dismiss="modal"
                >
                    Close
                </button>

            </div>

        </div>

    </div>
</div>

<?php include "../includes/footer.php"; ?>