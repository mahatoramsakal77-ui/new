<?php

include "../includes/db.php";
include "../includes/session.php";

include "../includes/header.php";
include "../includes/sidebar.php";
include "../includes/navbar.php";

?>

<main class="main-content">

    <div class="sales-container">

        <!-- Page Header -->
        <div class="page-header">

            <h2>Sales</h2>

            <button
                type="button"
                class="btn add-sale-btn"
                data-bs-toggle="modal"
                data-bs-target="#newSaleModal"
            >
                <i class="bi bi-plus-lg"></i>
                New Sale
            </button>

        </div>


        <!-- Sales Card -->
        <div class="sales-card">

            <!-- Search -->
            <div class="search-sale">

                <div class="search-input">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        id="searchSale"
                        placeholder="Search sales..."
                    >

                </div>

            </div>


            <!-- Table Card -->
            <div class="table-card">

                <table class="table sales-table">

                    <thead>

                        <tr>

                            <th>Invoice ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody id="salesTable">

                        <!-- Sales records will load here -->

                    </tbody>

                </table>

            </div>


            <!-- Table Footer -->
            <div class="table-footer">

                <div id="salesShowingEntries"></div>

                <div
                    class="pagination-wrapper"
                    id="salesPagination"
                ></div>

            </div>

        </div>

    </div>

</main>


<?php include "../includes/footer.php"; ?>


<!-- ===================================================== -->
<!-- NEW SALE MODAL -->
<!-- ===================================================== -->

<div
    class="modal fade"
    id="newSaleModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content sale-modal">

            <!-- Modal Header -->
            <div class="modal-header">

                <h5 class="modal-title">
                    New Sale
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>

            </div>


            <!-- Modal Body -->
            <div class="modal-body">

                <form id="saleForm">

                    <!-- Customer + Date -->
                    <div class="sale-top-row">

                        <div class="sale-field">

                            <label class="form-label">
                                Customer
                            </label>

                            <select
                                name="customer_id"
                                id="sale_customer"
                                class="form-control custom-input"
                            >

                                <option value="">
                                    Select Customer
                                </option>

                            </select>

                        </div>


                        <div class="sale-field">

                            <label class="form-label">
                                Sale Date
                            </label>

                            <input
                                type="date"
                                name="sale_date"
                                id="sale_date"
                                class="form-control custom-input"
                                data-server-today="<?php echo (new DateTimeImmutable('now', new DateTimeZone(DEFAULT_TIMEZONE)))->format('Y-m-d'); ?>"
                            >

                        </div>

                    </div>


                    <!-- Products Section -->
                    <div class="sale-products-section">

                        <div class="sale-products-header">

                            <label class="products-title">
                                Products
                            </label>

                            <button
                                type="button"
                                class="btn add-product-row-btn"
                                id="addProductRow"
                            >
                                <i class="bi bi-plus-lg"></i>
                                Add Product
                            </button>

                        </div>


                        <!-- Product Header -->
                        <div class="product-row product-row-header">

                            <div>
                                Product
                            </div>

                            <div>
                                Quantity
                            </div>

                            <div>
                                Unit Price
                            </div>

                            <div>
                                Subtotal
                            </div>

                            <div></div>

                        </div>


                        <!-- Product Row -->
                        <div
                            id="saleProductRows"
                            class="sale-product-rows"
                        >

                            <div class="product-row">

                                <div>

                                    <select
                                        name="product_id[]"
                                        class="form-control custom-input sale-product"
                                    >

                                        <option value="">
                                            Select Product
                                        </option>

                                    </select>

                                </div>


                                <div>

                                    <input
                                        type="number"
                                        name="quantity[]"
                                                        min="1"
                                                        step="1"
                                                        inputmode="numeric"
                                                        maxlength="6"
                                        class="form-control custom-input sale-quantity"
                                        value="1"
                                        min="1"
                                    >

                                </div>


                                <div>

                                    <input
                                        type="text"
                                        name="unit_price[]"
                                        class="form-control custom-input sale-unit-price"
                                        readonly
                                    >

                                </div>


                                <div>

                                    <input
                                        type="text"
                                        name="subtotal[]"
                                        class="form-control custom-input sale-subtotal"
                                        readonly
                                    >

                                </div>


                                <div>

                                    <button
                                        type="button"
                                        class="remove-product-row"
                                        title="Remove Product"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- Bottom Section -->
                    <div class="sale-bottom-section">


                        <!-- Payment -->
                        <div class="payment-section">

                            <div class="sale-field">

                                <label class="form-label">
                                    Payment Method
                                </label>

                                <select
                                    name="payment_method"
                                    id="payment_method"
                                    class="form-control custom-input"
                                >

                                    <option value="">
                                        Select Payment Method
                                    </option>

                                    <option value="Cash">
                                        Cash
                                    </option>

                                    <option value="UPI">
                                        UPI
                                    </option>

                                    <option value="Card">
                                        Card
                                    </option>

                                </select>

                            </div>


                            <div class="sale-field payment-status-field">

                                <label class="form-label">
                                    Payment Status
                                </label>

                                <select
                                    name="payment_status"
                                    id="payment_status"
                                    class="form-control custom-input"
                                >

                                    <option value="Paid">
                                        Paid
                                    </option>

                                    <option value="Pending">
                                        Pending
                                    </option>

                                    <option value="Partial">
                                        Partial
                                    </option>

                                </select>

                            </div>

                        </div>


                        <!-- Summary -->
                        <div class="sale-summary">

                            <div class="summary-row">

                                <span>
                                    Subtotal
                                </span>

                                <strong>
                                    Rs. <span id="saleSubtotal">0.00</span>
                                </strong>

                            </div>


                            <div class="summary-row">

                                <label>
                                    Discount
                                </label>

                                <input
                                    type="number"
                                    name="discount"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    id="saleDiscount"
                                    class="form-control custom-input"
                                    value="0"
                                    min="0"
                                >

                            </div>


                            <div class="summary-row">

                                <label>
                                    Tax
                                </label>

                                <input
                                    type="number"
                                    name="tax"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    id="saleTax"
                                    class="form-control custom-input"
                                    value="0"
                                    min="0"
                                >

                            </div>


                            <div class="summary-divider"></div>


                            <div class="grand-total-row">

                                <span>
                                    Grand Total
                                </span>

                                <strong>
                                    Rs. <span id="saleGrandTotal">0.00</span>
                                </strong>

                            </div>

                        </div>

                    </div>


                    <!-- Modal Footer -->
                    <div class="sale-modal-footer">

                        <button
                            type="button"
                            class="btn cancel-btn"
                            data-bs-dismiss="modal"
                        >
                            Cancel
                        </button>


                        <button
                            type="submit"
                            class="btn save-btn"
                        >
                            Create Sale
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>


<!-- ===================================================== -->
<!-- ADD CUSTOMER MODAL -->
<!-- ===================================================== -->

<div
    class="modal fade"
    id="addCustomerFromSaleModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content sale-modal">

            <div class="modal-header">

                <h5 class="modal-title">
                    Add Customer
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>

            </div>


            <div class="modal-body">

                <form id="saleCustomerForm">

                    <div class="mb-3">

                        <label class="form-label">
                            Customer Name
                        </label>

                        <input
                            type="text"
                            name="customer_name"
                            class="form-control custom-input"
                            placeholder="Enter customer name"
                            required
                        >

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            maxlength="100"
                            class="form-control custom-input"
                            placeholder="Enter email"
                        >

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Phone
                        </label>

                        <input
                            type="text"
                            name="phone" inputmode="tel" maxlength="16" pattern="\+?[0-9]{7,15}"
                            class="form-control custom-input"
                            placeholder="Enter phone number"
                        >

                    </div>


                    <div class="mb-4">

                        <label class="form-label d-block">
                            Status
                        </label>

                        <div class="status-radio">

                            <div class="form-check">

                                <input
                                    class="form-check-input"
                                    type="radio"
                                    name="status"
                                    value="Active"
                                    checked
                                >

                                <label class="form-check-label">
                                    Active
                                </label>

                            </div>


                            <div class="form-check">

                                <input
                                    class="form-check-input"
                                    type="radio"
                                    name="status"
                                    value="Inactive"
                                >

                                <label class="form-check-label">
                                    Inactive
                                </label>

                            </div>

                        </div>

                    </div>


                    <div class="sale-modal-footer">

                        <button
                            type="button"
                            class="btn cancel-btn"
                            data-bs-dismiss="modal"
                        >
                            Cancel
                        </button>


                        <button
                            type="submit"
                            class="btn save-btn"
                        >
                            Add Customer
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>