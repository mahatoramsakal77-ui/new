$(document).ready(function () {
    console.log("Sales JS Loaded");

    // Load sales table
    loadSales(1);

    // Load customer dropdown
    loadSaleCustomers();

    // Load sale product dropdown
    loadSaleProducts();

    // Set today's date
    setSaleDate();
});

// =====================================================
// Sales Pagination State
// =====================================================

let salesCurrentPage = 1;


// =====================================================
// Load Sales
// =====================================================

function loadSales(page = 1) {

    salesCurrentPage = page;

    console.log("Loading Sales...");

    $.ajax({

        url: "../ajax/fetch-sales.php",

        type: "GET",

        dataType: "json",

        data: {
            page: page
        },

        success: function (data) {

            console.log("Fetch Sales Response:", data);

            // -----------------------------------------
            // Server Error
            // -----------------------------------------

            if (data.error) {

                console.log(
                    "Fetch Sales Error:",
                    data.error
                );

                return;
            }


            // -----------------------------------------
            // Load Table
            // -----------------------------------------

            $("#salesTable").html(data.table);


            // -----------------------------------------
            // Showing Entries
            // -----------------------------------------

            $("#salesShowingEntries").text(
                "Showing " +
                data.start +
                " to " +
                data.end +
                " of " +
                data.total +
                " entries"
            );


            // -----------------------------------------
            // Pagination
            // -----------------------------------------

            let pagination = "";


            if (data.totalPages > 1) {

                // Previous

                if (salesCurrentPage > 1) {

                    pagination += `
                        <a href="#"
                           class="page-arrow sales-page"
                           data-page="${salesCurrentPage - 1}">

                            <i class="bi bi-chevron-left"></i>

                        </a>
                    `;
                }


                // Page Numbers

                let startPage;
                let endPage;


                if (data.totalPages === 2) {

                    startPage = 1;
                    endPage = 2;

                } else if (salesCurrentPage === 1) {

                    startPage = 1;
                    endPage = 2;

                } else if (
                    salesCurrentPage === data.totalPages
                ) {

                    startPage = data.totalPages - 1;
                    endPage = data.totalPages;

                } else {

                    startPage = salesCurrentPage;
                    endPage = salesCurrentPage + 1;
                }


                for (
                    let i = startPage;
                    i <= endPage;
                    i++
                ) {

                    pagination += `
                        <a href="#"
                           class="page-number sales-page ${
                               i === salesCurrentPage
                                   ? "active"
                                   : ""
                           }"
                           data-page="${i}">

                            ${i}

                        </a>
                    `;
                }


                // Next

                if (
                    salesCurrentPage < data.totalPages
                ) {

                    pagination += `
                        <a href="#"
                           class="page-arrow sales-page"
                           data-page="${salesCurrentPage + 1}">

                            <i class="bi bi-chevron-right"></i>

                        </a>
                    `;
                }
            }


            $("#salesPagination").html(pagination);
        },


        error: function (xhr) {

            console.log(
                "Fetch Sales AJAX Error:",
                xhr.responseText
            );
        }
    });
}


// =====================================================
// Sales Pagination Click
// =====================================================

$(document).on(
    "click",
    ".sales-page",
    function (e) {

        e.preventDefault();

        let page = $(this).data("page");

        loadSales(page);
    }
);


// =====================================================
// Load Customers
// =====================================================

function loadSaleCustomers() {

    console.log("Loading Customers...");

    $.ajax({

        url: "../ajax/fetch-customers.php",

        type: "GET",

        success: function (response) {

            console.log(
                "Customers Response:",
                response
            );

            $("#sale_customer").html(
                '<option value="">Select Customer</option>' +
                response
            );
        },


        error: function (xhr) {

            console.log(
                "Customers AJAX Error:",
                xhr.responseText
            );
        }
    });
}



// =====================================================
// Set Sale Date
// =====================================================

function setSaleDate() {

    let today = new Date();

    let year = today.getFullYear();

    let month = String(
        today.getMonth() + 1
    ).padStart(2, "0");

    let day = String(
        today.getDate()
    ).padStart(2, "0");

    // Prefer the application's PHP timezone date so browser timezone differences
    // cannot make a valid sale date look like tomorrow.
    const serverToday = $("#sale_date").data("server-today");
    const todayString = serverToday || (year + "-" + month + "-" + day);
    $("#sale_date").attr("max", todayString);
    if (!$("#sale_date").val() || $("#sale_date").val() > todayString) {
        $("#sale_date").val(todayString);
    }
}

function loadSaleProducts() {

    console.log("Loading Sale Products...");

    $.ajax({

        url: "../ajax/get-sale-products.php",

        type: "GET",

        success: function (response) {

            console.log(
                "Sale Products Response:",
                response
            );

            if (response.trim() === "error") {

                console.log(
                    "Sale Products could not be loaded."
                );

                return;
            }

            const productOptions = response.trim();
            $(".sale-product").each(function () {
                $(this).html(
                    '<option value="">Select Product</option>' + productOptions
                );

            });

            console.log("Loaded active sale products:", $(".sale-product").first().find("option").length - 1);
        },

        error: function (xhr) {

            console.log(
                "Sale Products AJAX Error:",
                xhr.responseText
            );
        }
    });
}


// =====================================================
// Product Dropdown
// =====================================================
// Keep this as a normal single-line <select>. The browser controls how many
// rows are visible in its native popup; changing the `size` attribute on focus
// turns the field itself into a multi-row list and causes the modal to grow.
// All active products returned by get-sale-products.php remain available and
// can be reached by scrolling/typing in the native dropdown.

// =====================================================
// Product Price & Subtotal Calculation
// =====================================================

$(document).on("change", ".sale-product", function () {

    const productSelect = $(this);

    const selectedOption = productSelect.find("option:selected");

    const price = parseFloat(
        selectedOption.data("price")
    ) || 0;

    const stock = parseInt(selectedOption.data("stock"), 10);

    const row = productSelect.closest(".product-row");

    row.find(".sale-quantity")
        .attr("max", Number.isFinite(stock) ? stock : "")
        .attr("title", Number.isFinite(stock) ? `Available stock: ${stock}` : "");

    row.find(".sale-unit-price").val(
        price.toFixed(2)
    );

    calculateSaleRow(row);

    calculateSaleTotal();
});


// =====================================================
// Quantity Change
// =====================================================

$(document).on("input", ".sale-quantity", function () {

    const row = $(this).closest(".product-row");

    calculateSaleRow(row);

    calculateSaleTotal();
});


// =====================================================
// Calculate Single Product Row
// =====================================================

function calculateSaleRow(row) {

    const quantity =
        parseFloat(
            row.find(".sale-quantity").val()
        ) || 0;

    const unitPrice =
        parseFloat(
            row.find(".sale-unit-price").val()
        ) || 0;

    const subtotal =
        quantity * unitPrice;

    row.find(".sale-subtotal").val(
        subtotal.toFixed(2)
    );
}


// =====================================================
// Calculate Complete Sale Total
// =====================================================

function calculateSaleTotal() {

    let total = 0;

    $(".sale-subtotal").each(function () {

        const subtotal =
            parseFloat($(this).val()) || 0;

        total += subtotal;
    });

    $("#saleSubtotal").text(
        total.toFixed(2)
    );

    calculateSaleGrandTotal();
}


// =====================================================
// Calculate Grand Total
// =====================================================

function calculateSaleGrandTotal() {

    const subtotal =
        parseFloat(
            $("#saleSubtotal").text()
        ) || 0;

    const discount =
        parseFloat(
            $("#saleDiscount").val()
        ) || 0;

    const tax =
        parseFloat(
            $("#saleTax").val()
        ) || 0;

    let grandTotal =
        subtotal - discount + tax;

    if (grandTotal < 0) {
        grandTotal = 0;
    }

    $("#saleGrandTotal").text(
        grandTotal.toFixed(2)
    );
}


// =====================================================
// Discount / Tax Change
// =====================================================

$(document).on(
    "input",
    "#saleDiscount, #saleTax",
    function () {

        calculateSaleGrandTotal();

    }
);

// =====================================================
// Add Product Row
// =====================================================

$(document).on("click", "#addProductRow", function () {

    const firstRow = $(".sale-product-rows .product-row").first();

    const newRow = firstRow.clone();

    // Reset product
    newRow.find(".sale-product").val("");

    // Reset quantity
    newRow.find(".sale-quantity").val(1);

    // Reset price
    newRow.find(".sale-unit-price").val("");

    // Reset subtotal
    newRow.find(".sale-subtotal").val("");

    // Add new row
    $("#saleProductRows").append(newRow);

    calculateSaleTotal();
});


// =====================================================
// Remove Product Row
// =====================================================

$(document).on("click", ".remove-product-row", function () {

    const rows = $(".sale-product-rows .product-row");

    // At least one row must remain
    if (rows.length <= 1) {

        Swal.fire({
            icon: "warning",
            title: "Product Required",
            text: "At least one product is required."
        });

        return;
    }

    $(this).closest(".product-row").remove();

    calculateSaleTotal();
});


// =====================================================
// Sale Form Validation
// =====================================================

$(document).on("submit", "#saleForm", function (e) {

    e.preventDefault();

    // -----------------------------------------
    // Customer
    // -----------------------------------------

    const customerId = $("#sale_customer").val();

    if (!customerId) {

        Swal.fire({
            icon: "warning",
            title: "Customer Required",
            text: "Please select a customer."
        });

        return;
    }


    // -----------------------------------------
    // Sale Date
    // -----------------------------------------

    const saleDate = $("#sale_date").val();

    if (!saleDate) {

        Swal.fire({
            icon: "warning",
            title: "Sale Date Required",
            text: "Please select the sale date."
        });

        return;
    }


    // -----------------------------------------
    // Product Rows
    // -----------------------------------------

    const productRows =
        $(".sale-product-rows .product-row");

    if (productRows.length === 0) {

        Swal.fire({
            icon: "warning",
            title: "Product Required",
            text: "Please add at least one product."
        });

        return;
    }


    // -----------------------------------------
    // Validate Each Product
    // -----------------------------------------

    let valid = true;

    let selectedProducts = [];


    productRows.each(function () {

        const row = $(this);

        const productId =
            row.find(".sale-product").val();

        const quantityRaw = row.find(".sale-quantity").val().trim();
        const quantity = quantityRaw === "" ? NaN : Number(quantityRaw);


        // Product not selected
        if (!productId) {

            Swal.fire({
                icon: "warning",
                title: "Product Required",
                text: "Please select a product in every row."
            });

            valid = false;

            return false;
        }


        // Invalid quantity
        if (
            isNaN(quantity) ||
            quantity < 1 ||
            !Number.isInteger(quantity)
        ) {

            Swal.fire({
                icon: "warning",
                title: "Invalid Quantity",
                text: "Please enter a whole-number quantity, such as 1, 2, or 5."
            });

            valid = false;

            return false;
        }

        const selectedOption = row.find(".sale-product option:selected");
        const availableStock = parseInt(selectedOption.data("stock"), 10);

        if (Number.isFinite(availableStock) && quantity > availableStock) {
            Swal.fire({
                icon: "warning",
                title: "Not Enough Stock",
                text: `Only ${availableStock} unit${availableStock === 1 ? "" : "s"} available for this product.`
            });
            valid = false;
            return false;
        }


        // -----------------------------------------
        // Duplicate Product Check
        // -----------------------------------------

        if (
            selectedProducts.includes(productId)
        ) {

            Swal.fire({
                icon: "warning",
                title: "Duplicate Product",
                text: "The same product cannot be added twice."
            });

            valid = false;

            return false;
        }


        selectedProducts.push(productId);

    });


    if (!valid) {
        return;
    }


    // -----------------------------------------
    // Payment Method
    // -----------------------------------------

    const paymentMethod =
        $("#payment_method").val();

    if (!paymentMethod) {

        Swal.fire({
            icon: "warning",
            title: "Payment Method Required",
            text: "Please select a payment method."
        });

        return;
    }


    // -----------------------------------------
    // Payment Status
    // -----------------------------------------

    const paymentStatus =
        $("#payment_status").val();

    if (!paymentStatus) {

        Swal.fire({
            icon: "warning",
            title: "Payment Status Required",
            text: "Please select the payment status."
        });

        return;
    }


    // -----------------------------------------
    // Discount / Tax
    // -----------------------------------------

    const discountRaw = $("#saleDiscount").val().trim();
    const taxRaw = $("#saleTax").val().trim();
    const moneyPattern = /^(?:\d+)(?:\.\d{1,2})?$/;

    if (discountRaw !== "" && !moneyPattern.test(discountRaw)) {
        Swal.fire({ icon: "warning", title: "Invalid Discount", text: "Please enter a valid discount amount, such as 50 or 50.00." });
        return;
    }

    if (taxRaw !== "" && !moneyPattern.test(taxRaw)) {
        Swal.fire({ icon: "warning", title: "Invalid Tax", text: "Please enter a valid tax amount, such as 18 or 18.00." });
        return;
    }

    const currentSubtotal = parseFloat($("#saleSubtotal").text()) || 0;
    const currentDiscount = discountRaw === "" ? 0 : parseFloat(discountRaw);
    if (currentDiscount > currentSubtotal) {
        Swal.fire({ icon: "warning", title: "Invalid Discount", text: "Discount cannot be greater than the sale subtotal." });
        return;
    }

    // -----------------------------------------
    // Grand Total
    // -----------------------------------------

    const grandTotal =
        parseFloat(
            $("#saleGrandTotal").text()
        ) || 0;

    if (grandTotal <= 0) {

        Swal.fire({
            icon: "warning",
            title: "Invalid Total",
            text: "Sale total must be greater than zero."
        });

        return;
    }


    // -----------------------------------------
// Validation Passed
// -----------------------------------------

console.log(
    "Sale Form Validation Passed"
);


// -----------------------------------------
// Create Sale AJAX
// -----------------------------------------

const formData = $("#saleForm").serialize();

console.log(
    "Sending Sale Data:",
    formData
);


$.ajax({

    url: "../ajax/create-sale.php",

    type: "POST",

    data: formData,

    dataType: "json",

    beforeSend: function () {

        console.log(
            "Creating Sale..."
        );

        // Disable submit button
        $("#saleForm button[type='submit']")
            .prop("disabled", true);
    },

    success: function (response) {

        console.log(
            "Create Sale Response:",
            response
        );


        // -----------------------------------------
        // Success
        // -----------------------------------------

        if (
            response.status === "success"
        ) {

            Swal.fire({

                icon: "success",

                title: "Sale Created",

                text: response.message,

                confirmButtonText: "OK"

            }).then(function () {

                // Close sale form/modal
                $("#saleForm")[0].reset();

                // Reset today's date
                setSaleDate();

                // Reset first product row
                const rows =
                    $("#saleProductRows .product-row");

                rows.not(":first").remove();

                const firstRow =
                    $("#saleProductRows .product-row")
                        .first();

                firstRow.find(".sale-product")
                    .val("");

                firstRow.find(".sale-quantity")
                    .val(1);

                firstRow.find(".sale-unit-price")
                    .val("");

                firstRow.find(".sale-subtotal")
                    .val("");

                // Reset totals
                $("#saleSubtotal")
                    .text("0.00");

                $("#saleGrandTotal")
                    .text("0.00");

                // Close modal if Bootstrap modal exists
                const modalElement =
                    document.getElementById("newSaleModal");

                if (modalElement) {

                    const modal =
                        bootstrap.Modal.getInstance(
                            modalElement
                        );

                    if (modal) {
                        modal.hide();
                    }
                }

                // Reload sales table
                loadSales(1);

            });

        }


        // -----------------------------------------
        // Backend Error
        // -----------------------------------------

        else {

            Swal.fire({

                icon: "error",

                title: "Sale Failed",

                text:
                    response.message ||
                    "Unable to create sale."

            });

        }

    },


    // -----------------------------------------
    // AJAX Error
    // -----------------------------------------

    error: function (xhr) {

        console.log(
            "Create Sale AJAX Error:",
            xhr.responseText
        );


        Swal.fire({

            icon: "error",

            title: "Server Error",

            text:
                "Sale create nahi hui. Console check karo."

        });

    },


    // -----------------------------------------
    // Always
    // -----------------------------------------

    complete: function () {

        $("#saleForm button[type='submit']")
            .prop("disabled", false);

    }

});
});

// =====================================================
// View Sale -> Open Invoice (added)
// =====================================================

$(document).ready(function () {

    $(document).on("click", ".sale-view", function () {

        const saleId = $(this).data("id");

        if (saleId) {
            window.open("invoice.php?id=" + saleId, "_blank");
        }

    });

});


// =====================================================
// Delete Sale -> restores stock (added)
// =====================================================

$(document).ready(function () {

    $(document).on("click", ".sale-delete", function (e) {
        e.preventDefault();

        const saleId = $(this).data("id");

        Swal.fire({
            title: "Delete Sale?",
            text: "This will remove the sale and restore stock for its items.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#5B4CF6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, Delete",
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: "../ajax/delete-sale.php",
                type: "POST",
                data: { id: saleId },
                dataType: "json",

                success: function (response) {
                    if (response.status === "success") {
                        Swal.fire({
                            icon: "success",
                            title: "Deleted!",
                            text: response.message,
                            timer: 1800,
                            showConfirmButton: false,
                        });

                        if (typeof loadSales === "function") {
                            const currentSearch = $("#searchSale").val().trim();
                            if (currentSearch) {
                                loadSalesSearch(currentSearch, 1);
                            } else {
                                loadSales(1);
                            }
                        } else {
                            location.reload();
                        }
                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Delete Failed",
                            text: response.message,
                        });
                    }
                },

                error: function (xhr) {
                    console.log(xhr.responseText);
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: "Something went wrong. Please try again.",
                    });
                },
            });
        });
    });

});


// =====================================================
// Sales Search
// =====================================================
let salesSearchTimer = null;
$(document).on("input", "#searchSale", function () {
    const query = $(this).val().trim();
    clearTimeout(salesSearchTimer);
    if (query === "") {
        loadSales(1);
        return;
    }
    salesSearchTimer = setTimeout(() => loadSalesSearch(query, 1), 220);
});

function loadSalesSearch(query, page = 1) {
    salesCurrentPage = page;
    $.ajax({
        url: "../ajax/search-sales.php",
        type: "GET",
        dataType: "json",
        data: { search: query, page: page },
        success: function (data) {
            if (data.status !== "success") {
                Swal.fire({icon:"error", title:"Search Error", text:data.message || "Unable to search sales."});
                return;
            }
            $("#salesTable").html(data.table);
            $("#salesShowingEntries").text("Showing " + data.start + " to " + data.end + " of " + data.total + " entries");
            let html = "";
            if (data.totalPages > 1) {
                if (page > 1) html += `<a href="#" class="page-arrow sales-search-page" data-page="${page-1}"><i class="bi bi-chevron-left"></i></a>`;
                const start = data.totalPages === 2 ? 1 : (page === 1 ? 1 : (page === data.totalPages ? data.totalPages-1 : page));
                const end = data.totalPages === 2 ? 2 : Math.min(data.totalPages, start + 1);
                for (let i=start;i<=end;i++) html += `<a href="#" class="page-number sales-search-page ${i===page?'active':''}" data-page="${i}">${i}</a>`;
                if (page < data.totalPages) html += `<a href="#" class="page-arrow sales-search-page" data-page="${page+1}"><i class="bi bi-chevron-right"></i></a>`;
            }
            $("#salesPagination").html(html);
        },
        error: function () {
            Swal.fire({icon:"error", title:"Search Error", text:"Unable to search sales right now."});
        }
    });
}

$(document).on("click", ".sales-search-page", function(e){
    e.preventDefault();
    const q = $("#searchSale").val().trim();
    loadSalesSearch(q, Number($(this).data("page")) || 1);
});
