let productCurrentPage = 1;

$(document).ready(function () {
  loadProducts(1);

  loadProductCategories();
});

function loadProducts(page = 1) {
  productCurrentPage = page;

  $.ajax({
    url: "../ajax/fetch-product.php",

    type: "GET",

    data: {
      page: page,
    },

    success: function (response) {
      let data = JSON.parse(response);

      // Check if requested page still exists
      let validPage = data.totalPages > 0 ? Math.min(page, data.totalPages) : 1;

      if (page !== validPage) {
        loadProducts(validPage);
        return;
      }

      $("#productTable").html(data.table);

      $("#productShowingEntries").text(
        "Showing " +
          data.start +
          " to " +
          data.end +
          " of " +
          data.total +
          " entries",
      );

      let pagination = "";

      if (data.totalPages > 1) {
        // Previous
        if (productCurrentPage > 1) {
          pagination += `
            <a href="#"
               class="page-arrow product-page"
               data-page="${productCurrentPage - 1}">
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
        } else if (productCurrentPage === 1) {
          startPage = 1;
          endPage = 2;
        } else if (productCurrentPage === data.totalPages) {
          startPage = data.totalPages - 1;
          endPage = data.totalPages;
        } else {
          startPage = productCurrentPage;
          endPage = productCurrentPage + 1;
        }

        for (let i = startPage; i <= endPage; i++) {
          pagination += `
        <a href="#"
           class="page-number product-page ${i === productCurrentPage ? "active" : ""}"
           data-page="${i}">
            ${i}
        </a>
    `;
        }

        // Next
        if (productCurrentPage < data.totalPages) {
          pagination += `
            <a href="#"
               class="page-arrow product-page"
               data-page="${productCurrentPage + 1}">
                <i class="bi bi-chevron-right"></i>
            </a>
        `;
        }
      }

      $("#productPagination").html(pagination);
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
}

function loadProductCategories(callback = null) {
  $.ajax({
    url: "../ajax/fetch-product-categories.php",

    type: "GET",

    success: function (response) {
      $('select[name="category_id"]').html(response);

      if (callback) {
        callback();
      }
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
}

$(document).on("submit", "#productForm", function (e) {
  e.preventDefault();

  $.ajax({
    url: "../ajax/add-product.php",

    type: "POST",

    data: $(this).serialize(),

    dataType: "json",

    success: function (response) {
      if (response.status === "success") {
        Swal.fire({
          icon: "success",
          title: "Success",
          text: response.message,
          timer: 1800,
          showConfirmButton: false,
        });

        $("#productForm")[0].reset();

        const modal = bootstrap.Modal.getInstance(
          document.getElementById("addProductModal"),
        );

        modal.hide();

        loadProducts(1);
      } else {
        Swal.fire({
          icon: "warning",
          title: "Please Check",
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

$(document).on("click", ".product-page", function (e) {
  e.preventDefault();

  let page = $(this).data("page");

  loadProducts(page);
});

$(document).on("keyup", "#searchProduct", function () {
  let search = $(this).val().trim();

  if (search === "") {
    loadProducts(1);

    return;
  }

  loadProductSearch(search, 1);
});

function loadProductSearch(search, page = 1) {
  productCurrentPage = page;

  $.ajax({
    url: "../ajax/search-product.php",

    type: "GET",

    data: {
      search: search,
      page: page,
    },

    success: function (response) {
      let data = JSON.parse(response);

      $("#productTable").html(data.table);

      $("#productShowingEntries").text(
        "Showing " +
          data.start +
          " to " +
          data.end +
          " of " +
          data.total +
          " entries",
      );

      let pagination = "";

      if (data.totalPages > 1) {
        // Previous
        if (productCurrentPage > 1) {
          pagination += `
                        <a href="#"
                           class="page-arrow product-search-page"
                           data-page="${productCurrentPage - 1}">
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
        } else if (productCurrentPage === 1) {
          startPage = 1;
          endPage = 2;
        } else if (productCurrentPage === data.totalPages) {
          startPage = data.totalPages - 1;
          endPage = data.totalPages;
        } else {
          startPage = productCurrentPage;
          endPage = productCurrentPage + 1;
        }

        for (let i = startPage; i <= endPage; i++) {
          pagination += `
        <a href="#"
           class="page-number product-search-page ${i === productCurrentPage ? "active" : ""}"
           data-page="${i}">
            ${i}
        </a>
    `;
        }
        // Next
        if (productCurrentPage < data.totalPages) {
          pagination += `
                        <a href="#"
                           class="page-arrow product-search-page"
                           data-page="${productCurrentPage + 1}">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    `;
        }
      }

      $("#productPagination").html(pagination);
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
}

// ================================
// View Product
// ================================

$(document).on("click", ".product-view", function (e) {
  e.preventDefault();

  let id = $(this).data("id");

  $.ajax({
    url: "../ajax/get-product.php",

    type: "POST",

    data: {
      id: id,
    },

    success: function (response) {
      console.log(response);

      let data = JSON.parse(response);

      if (data.error) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: data.error,
        });

        return;
      }

      $("#view_product_name").text(data.product_name);

      $("#view_product_category").text(data.category_name ?? "N/A");

      $("#view_product_price").text("Rs. " + data.selling_price);

      $("#view_product_stock").text(data.stock);

      $("#view_product_status").text(data.status);

      let createdDate = new Date(data.created_at);

      let formattedDate =
        createdDate.getFullYear() +
        "-" +
        String(createdDate.getMonth() + 1).padStart(2, "0") +
        "-" +
        String(createdDate.getDate()).padStart(2, "0") +
        " " +
        createdDate.toLocaleTimeString("en-US", { hour12: true });

      $("#view_product_created").text(formattedDate);

      const modal = new bootstrap.Modal(
        document.getElementById("viewProductModal"),
      );

      modal.show();
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
});

// ================================
// Edit Product
// ================================

$(document).on("click", ".product-edit", function (e) {
  e.preventDefault();

  let productId = $(this).data("id");

  $.ajax({
    url: "../ajax/get-product.php",

    type: "POST",

    data: {
      id: productId,
    },

    success: function (response) {
      console.log(response);

      let data = JSON.parse(response);

      /* Error */

      if (data.error) {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: data.error,
        });

        return;
      }

      /* Product ID */

      $("#edit_product_id").val(data.product_id);

      /* Product Name */

      $("#edit_product_name").val(data.product_name);

      /* Price */

      $("#edit_price").val(data.selling_price);

      /* Stock */

      $("#edit_stock").val(data.stock);

      /* Status */

      if (data.status === "Active") {
        $("#edit_active").prop("checked", true);
      } else {
        $("#edit_inactive").prop("checked", true);
      }

      /*
                Load categories first.
                Then select current category.
            */

      loadProductCategories(function () {
        $("#edit_category_id").val(data.category_id);
      });

      /* Open Modal */

      const modal = new bootstrap.Modal(
        document.getElementById("editProductModal"),
      );

      modal.show();
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
});

// ================================
// Update Product
// ================================

$(document).on("submit", "#editProductForm", function (e) {
  e.preventDefault();

  $.ajax({
    url: "../ajax/update-product.php",

    type: "POST",

    data: $(this).serialize(),

    dataType: "json",

    success: function (response) {

      /* Success */

      if (response.status === "success") {
        Swal.fire({
          icon: "success",

          title: "Updated",

          text: response.message,

          timer: 1800,

          showConfirmButton: false,
        });

        const modal = bootstrap.Modal.getInstance(
          document.getElementById("editProductModal"),
        );

        modal.hide();

        loadProducts(productCurrentPage);
      } else {
        /* Validation / other error */
        Swal.fire({
          icon: "warning",

          title: "Please Check",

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

// ================================
// Delete Product
// ================================

$(document).on("click", ".product-delete", function (e) {
  e.preventDefault();

  let id = $(this).data("id");

  Swal.fire({
    title: "Delete Product?",
    text: "You won't be able to recover this product!",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#5B4CF6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Yes, Delete",
  }).then((result) => {
    if (result.isConfirmed) {
      $.ajax({
        url: "../ajax/delete-product.php",

        type: "POST",

        data: {
          id: id,
        },

        dataType: "json",

        success: function (response) {
          if (response.status === "success") {
            Swal.fire({
              icon: response.action === "inactive" ? "info" : "success",
              title: response.action === "inactive" ? "Product Deactivated" : "Deleted!",
              text: response.message,
              timer: 1900,
              showConfirmButton: false,
            });
            loadProducts(productCurrentPage);
          } else {
            Swal.fire({
              icon: "warning",
              title: "Cannot Delete",
              text: response.message || "Unable to process the product.",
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
    }
  });
});
