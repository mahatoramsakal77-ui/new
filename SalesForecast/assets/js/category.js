let currentPage = 1;
let currentSearch = "";

$(document).ready(function () {
  loadCategories(1);
});


function loadCategories(page = 1) {
  currentPage = page;

  $.ajax({
    url: "../ajax/fetch-category.php",

    type: "GET",

    data: {
      page: page,
      search: currentSearch,
    },

    success: function (response) {
      let data;
      try { data = typeof response === "string" ? JSON.parse(response) : response; } catch (error) {
        Swal.fire({ icon: "error", title: "Unable to Load", text: "Categories could not be loaded. Please refresh and try again." });
        return;
      }

      if (data.status === "error") {
        Swal.fire({ icon: "error", title: "Unable to Load", text: data.message || "Categories could not be loaded." });
        return;
      }

      $("#categoryTable").html(data.table);

      $("#showingEntries").text(
        "Showing " +
          data.start +
          " to " +
          data.end +
          " of " +
          data.total +
          " entries",
      );
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
}

$(document).on("submit", "#categoryForm", function (e) {
  e.preventDefault();

  $.ajax({
    url: "../ajax/add-category.php",

    type: "POST",

    data: $(this).serialize(),

    dataType: "json",

    success: function (response) {
      if (response.status == "success") {
        Swal.fire({
          icon: "success",
          title: "Success",
          text: response.message,
          timer: 1800,
          showConfirmButton: false,
        });
        $("#categoryForm")[0].reset();

        const modal = bootstrap.Modal.getInstance(
          document.getElementById("addCategoryModal"),
        );

        modal.hide();

        currentSearch = "";
        $("#searchCategory").val("");
        loadCategories(1);
        loadPagination();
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

$(document).on("click", ".category-edit", function () {
  let id = $(this).data("id");

  $.ajax({
    url: "../ajax/get-category.php",
    type: "POST",
    data: { id: id },

    success: function (response) {
      let data = JSON.parse(response);

      // Hidden ID
      $("#edit_category_id").val(data.category_id);

      // Category Name
      $("#edit_category_name").val(data.category_name);

      // Description
      $("#edit_description").val(data.description);

      // Status
      if (data.status == "Active") {
        $("#edit_active").prop("checked", true);
      } else {
        $("#edit_inactive").prop("checked", true);
      }

      // Open Modal
      const modal = new bootstrap.Modal(
        document.getElementById("editCategoryModal"),
      );

      modal.show();
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
});

$(document).on("submit", "#editCategoryForm", function (e) {
  e.preventDefault();

  $.ajax({
    url: "../ajax/update-category.php",

    type: "POST",

    data: $(this).serialize(),

    dataType: "json",

    success: function (response) {
      if (response.status == "success") {
        Swal.fire({
          icon: "success",
          title: "Updated",
          text: response.message,
          timer: 1800,
          showConfirmButton: false,
        });

        const modal = bootstrap.Modal.getInstance(
          document.getElementById("editCategoryModal"),
        );

        modal.hide();

        loadCategories(currentPage);
        loadPagination();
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

$(document).on("click", ".category-delete", function (e) {
  e.preventDefault();

  let id = $(this).data("id");

  Swal.fire({
    title: "Delete Category?",
    text: "You won't be able to recover this category!",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#5B4CF6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Yes, Delete",
  }).then((result) => {
    if (result.isConfirmed) {
      $.ajax({
        url: "../ajax/delete-category.php",

        type: "POST",

        data: { id: id },

        dataType: "json",

        success: function (response) {
          if (response.status == "success") {
            Swal.fire({
              icon: "success",
              title: "Deleted!",
              text: response.message,
              timer: 1800,
              showConfirmButton: false,
            });

            loadCategories();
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
    }
  });
});

$(document).on("click", ".category-view", function (e) {
  e.preventDefault();

  let id = $(this).data("id");

  $.ajax({
    url: "../ajax/get-category.php",

    type: "POST",

    data: { id: id },

    success: function (response) {
      let data;
      try { data = typeof response === "string" ? JSON.parse(response) : response; } catch (error) {
        Swal.fire({ icon: "error", title: "Unable to Load", text: "Category details could not be loaded." });
        return;
      }
      if (data.status === "error") {
        Swal.fire({ icon: "error", title: "Unable to Load", text: data.message });
        return;
      }

      $("#view_name").text(data.category_name || "N/A");

      $("#view_description").text(data.description);

      $("#view_status").text(data.status);

      $("#view_created").text(data.created_at);

      const modal = new bootstrap.Modal(
        document.getElementById("viewCategoryModal"),
      );

      modal.show();
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
});

// ================================
// Live Search
// ================================

let categorySearchTimer;
$("#searchCategory").on("input", function () {
  currentSearch = $(this).val().trim();
  clearTimeout(categorySearchTimer);
  categorySearchTimer = setTimeout(function () {
    loadCategories(1);
    loadPagination();
  }, 250);
});

// ================================
// Load Pagination
// ================================

loadPagination();

function loadPagination() {
  $.ajax({
    url: "../ajax/pagination-category.php",

    type: "GET",

    data: {
      search: currentSearch,
      page: currentPage,
    },

    success: function (response) {
      $("#pagination").html(response);
    },

    error: function (xhr) {
      console.log(xhr.responseText);
    },
  });
}

// ================================
// Pagination Click
// ================================

$(document).on("click", ".page-number", function (e) {
  e.preventDefault();

  currentPage = $(this).data("page");

  loadCategories(currentPage);

  loadPagination();
});

$(document).on("click", ".page-arrow", function (e) {
  e.preventDefault();

  let page = $(this).data("page");

  loadCategories(page);

  loadPagination();
});
