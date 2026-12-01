$(document).ready(function () {
  console.log("Customers JS Loaded");
  loadCustomers(1);
});

let customerCurrentPage = 1;
let customerSearchTimer = null;
let customerRequest = null;
let customerSearchRequest = null;

function customerNameValid(value) {
  value = value.trim();
  return value.length >= 2 && value.length <= 100 && /^[A-Za-z][A-Za-z .'-]*$/.test(value) && /[A-Za-z]/.test(value);
}

function customerEmailValid(value) {
  value = value.trim();
  return value.length <= 100 && /^[A-Za-z][A-Za-z0-9._%+\-]*@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+$/.test(value);
}

function customerPhoneValid(value) {
  return /^(?:\+977)?9[6-8][0-9]{8}$/.test(value.trim());
}

function validateCustomerForm(form) {
  const name = $(form).find('[name="customer_name"]').val().trim();
  const email = $(form).find('[name="email"]').val().trim();
  const phone = $(form).find('[name="phone"]').val().trim();

  if (!customerNameValid(name)) {
    Swal.fire({ icon: "warning", title: "Please Check", text: "Please enter a valid customer name, e.g. Aakash Gupta." });
    return false;
  }
  if (!customerEmailValid(email)) {
    Swal.fire({ icon: "warning", title: "Please Check", text: "Please enter a valid email address, such as name@example.com." });
    return false;
  }
  if (!customerPhoneValid(phone)) {
    Swal.fire({ icon: "warning", title: "Please Check", text: "Please enter a valid mobile number, e.g. 9812345678." });
    return false;
  }
  return true;
}

function showCustomerAjaxError(xhr) {
  let message = "Something went wrong. Please try again.";
  if (xhr.responseJSON && xhr.responseJSON.message) message = xhr.responseJSON.message;
  else if (xhr.responseText) {
    try {
      const parsed = JSON.parse(xhr.responseText);
      if (parsed.message) message = parsed.message;
    } catch (_) {}
  }
  Swal.fire({ icon: "error", title: "Something went wrong", text: message });
}

function renderCustomerPagination(data, isSearch) {
  let pagination = "";
  const page = Number(data.currentPage || customerCurrentPage || 1);
  const totalPages = Number(data.totalPages || 0);
  const cls = isSearch ? "customer-search-page" : "customer-page";

  if (totalPages > 1) {
    if (page > 1) pagination += `<a href="#" class="page-arrow ${cls}" data-page="${page - 1}"><i class="bi bi-chevron-left"></i></a>`;

    let start = Math.max(1, page - 1);
    let end = Math.min(totalPages, start + 1);
    if (end - start < 1) start = Math.max(1, end - 1);

    for (let i = start; i <= end; i++) {
      pagination += `<a href="#" class="page-number ${cls} ${i === page ? "active" : ""}" data-page="${i}">${i}</a>`;
    }

    if (page < totalPages) pagination += `<a href="#" class="page-arrow ${cls}" data-page="${page + 1}"><i class="bi bi-chevron-right"></i></a>`;
  }
  $("#customerPagination").html(pagination);
}

function renderCustomerResult(data) {
  if (!data || data.success !== true) {
    Swal.fire({ icon: "error", title: "Unable to load customers", text: data?.message || "Please refresh the page and try again." });
    return;
  }
  customerCurrentPage = Number(data.currentPage || customerCurrentPage || 1);
  $("#customerTable").html(data.table || `<tr><td colspan="6" class="text-center">No customers found.</td></tr>`);
  $("#customerShowingEntries").text(`Showing ${data.start || 0} to ${data.end || 0} of ${data.total || 0} entries`);
  renderCustomerPagination(data, false);
}

function loadCustomers(page = 1) {
  if (customerRequest) customerRequest.abort();
  customerCurrentPage = Math.max(1, Number(page) || 1);
  customerRequest = $.ajax({
    url: "../ajax/fetch-customer.php",
    type: "GET",
    dataType: "json",
    data: { page: customerCurrentPage },
    success: renderCustomerResult,
    error: function (xhr, status) { if (status !== "abort") showCustomerAjaxError(xhr); },
    complete: function () { customerRequest = null; }
  });
}

function loadCustomerSearch(search, page = 1) {
  search = String(search || "").trim();
  if (!search) return loadCustomers(1);
  if (customerSearchRequest) customerSearchRequest.abort();
  customerCurrentPage = Math.max(1, Number(page) || 1);
  customerSearchRequest = $.ajax({
    url: "../ajax/search-customer.php",
    type: "GET",
    dataType: "json",
    data: { search: search, page: customerCurrentPage },
    success: function (data) {
      if (!data || data.success !== true) {
        Swal.fire({ icon: "error", title: "Search failed", text: data?.message || "Please try again." });
        return;
      }
      customerCurrentPage = Number(data.currentPage || customerCurrentPage);
      $("#customerTable").html(data.table || `<tr><td colspan="6" class="text-center">No customers found.</td></tr>`);
      $("#customerShowingEntries").text(`Showing ${data.start || 0} to ${data.end || 0} of ${data.total || 0} entries`);
      renderCustomerPagination(data, true);
    },
    error: function (xhr, status) { if (status !== "abort") showCustomerAjaxError(xhr); },
    complete: function () { customerSearchRequest = null; }
  });
}

$(document).on("submit", "#customerForm", function (e) {
  e.preventDefault();
  const form = this;
  if (!validateCustomerForm(form)) return;
  const submit = $(form).find('[type="submit"]');
  submit.prop("disabled", true);
  $.ajax({
    url: "../ajax/add-customer.php", type: "POST", data: $(form).serialize(), dataType: "json",
    success: function (response) {
      if (response.status === "success") {
        Swal.fire({ icon: "success", title: "Customer Added", text: response.message, timer: 1400, showConfirmButton: false });
        form.reset();
        const modal = bootstrap.Modal.getInstance(document.getElementById("addCustomerModal"));
        if (modal) modal.hide();
        loadCustomers(1);
      } else {
        Swal.fire({ icon: "warning", title: "Please Check", text: response.message || "Please review the customer details." });
      }
    },
    error: showCustomerAjaxError,
    complete: function () { submit.prop("disabled", false); }
  });
});

$(document).on("submit", "#editCustomerForm", function (e) {
  e.preventDefault();
  const form = this;
  if (!validateCustomerForm(form)) return;
  const submit = $(form).find('[type="submit"]');
  submit.prop("disabled", true);
  $.ajax({
    url: "../ajax/update-customer.php", type: "POST", data: $(form).serialize(), dataType: "json",
    success: function (response) {
      if (response.status === "success") {
        Swal.fire({ icon: "success", title: "Customer Updated", text: response.message, timer: 1400, showConfirmButton: false });
        const modal = bootstrap.Modal.getInstance(document.getElementById("editCustomerModal"));
        if (modal) modal.hide();
        const search = $("#searchCustomer").val().trim();
        search ? loadCustomerSearch(search, customerCurrentPage) : loadCustomers(customerCurrentPage);
      } else {
        Swal.fire({ icon: "warning", title: "Please Check", text: response.message || "Please review the customer details." });
      }
    },
    error: showCustomerAjaxError,
    complete: function () { submit.prop("disabled", false); }
  });
});

$(document).on("keyup", "#searchCustomer", function () {
  const search = $(this).val().trim();
  clearTimeout(customerSearchTimer);
  customerSearchTimer = setTimeout(function () { search ? loadCustomerSearch(search, 1) : loadCustomers(1); }, 250);
});

$(document).on("click", ".customer-page", function (e) {
  e.preventDefault();
  const search = $("#searchCustomer").val().trim();
  const page = Number($(this).data("page")) || 1;
  search ? loadCustomerSearch(search, page) : loadCustomers(page);
});

$(document).on("click", ".customer-search-page", function (e) {
  e.preventDefault();
  loadCustomerSearch($("#searchCustomer").val().trim(), Number($(this).data("page")) || 1);
});

$(document).on("click", ".customer-view", function (e) {
  e.preventDefault();
  const id = Number($(this).data("id"));
  if (!id) return;
  $.ajax({ url: "../ajax/get-customer.php", type: "POST", dataType: "json", data: { id: id },
    success: function (data) {
      if (data.error) { Swal.fire({ icon: "error", title: "Customer Not Found", text: data.error }); return; }
      $("#view_customer_name").text(data.customer_name || "N/A");
      $("#view_customer_email").text(data.email || "N/A");
      $("#view_customer_phone").text(data.phone || "N/A");
      $("#view_customer_status").text(data.status || "N/A");
      const created = data.created_at ? new Date(String(data.created_at).replace(" ", "T")) : null;
      $("#view_customer_created").text(created && !isNaN(created.getTime()) ? created.toLocaleString() : "N/A");
      bootstrap.Modal.getOrCreateInstance(document.getElementById("viewCustomerModal")).show();
    }, error: showCustomerAjaxError });
});

$(document).on("click", ".customer-edit", function (e) {
  e.preventDefault();
  const id = Number($(this).data("id"));
  if (!id) return;
  $.ajax({ url: "../ajax/get-customer.php", type: "POST", dataType: "json", data: { id: id },
    success: function (data) {
      if (data.error) { Swal.fire({ icon: "error", title: "Customer Not Found", text: data.error }); return; }
      $("#edit_customer_id").val(data.customer_id);
      $("#edit_customer_name").val(data.customer_name || "");
      $("#edit_customer_email").val(data.email || "");
      $("#edit_customer_phone").val(data.phone || "");
      $("#edit_customer_active").prop("checked", data.status === "Active");
      $("#edit_customer_inactive").prop("checked", data.status === "Inactive");
      bootstrap.Modal.getOrCreateInstance(document.getElementById("editCustomerModal")).show();
    }, error: showCustomerAjaxError });
});

$(document).on("click", ".customer-delete", function (e) {
  e.preventDefault();
  const id = Number($(this).data("id"));
  if (!id) return;
  Swal.fire({ title: "Delete Customer?", text: "This customer will be permanently removed if there are no sales linked to them.", icon: "warning", showCancelButton: true, confirmButtonColor: "#5B4CF6", cancelButtonColor: "#d33", confirmButtonText: "Yes, Delete" })
    .then(function (result) {
      if (!result.isConfirmed) return;
      $.ajax({ url: "../ajax/delete-customer.php", type: "POST", dataType: "json", data: { id: id },
        success: function (response) {
          if (response.status === "success") {
            Swal.fire({ icon: "success", title: "Customer Deleted", text: response.message, timer: 1400, showConfirmButton: false });
            const search = $("#searchCustomer").val().trim();
            search ? loadCustomerSearch(search, customerCurrentPage) : loadCustomers(customerCurrentPage);
          } else {
            Swal.fire({ icon: "warning", title: "Customer Not Deleted", text: response.message || "This customer could not be deleted." });
          }
        }, error: showCustomerAjaxError });
    });
});
