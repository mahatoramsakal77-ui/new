(function () {
  "use strict";

  const emailRegex = /^[A-Za-z][A-Za-z0-9._%+\-]*@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+$/;
  const nameRegex = /^[A-Za-z][A-Za-z .'-]*$/;
  const categoryRegex = /^[A-Za-z][A-Za-z &'-.]*$/;
  const productRegex = /^[A-Za-z0-9][A-Za-z0-9 &().,'+\-\/]*$/;
  const phoneRegex = /^(?:\+977)?9[6-8][0-9]{8}$/;
  const moneyRegex = /^\d+(?:\.\d{1,2})?$/;

  function value(form, name) {
    const el = form.querySelector(`[name="${name}"]`);
    return el ? String(el.value || "").trim() : "";
  }

  function show(message, field) {
    const el = field ? document.querySelector(`#${field}, [name="${field}"]`) : null;
    if (el) el.focus();
    if (window.Swal) {
      Swal.fire({ icon: "warning", title: "Please Check", text: message });
    } else {
      alert(message);
    }
  }

  function validName(v, min=2, max=100) {
    return v.length >= min && v.length <= max && nameRegex.test(v);
  }

  function validProduct(v) {
    return v.length >= 2 && v.length <= 150 && productRegex.test(v) && /[A-Za-z]/.test(v);
  }

  function validCategory(v) {
    return v.length >= 2 && v.length <= 100 && categoryRegex.test(v);
  }

  function validEmail(v, required=false) {
    return (!required && v === "") || (v.length <= 100 && emailRegex.test(v) && /[A-Za-z]/.test(v.split("@")[0]));
  }

  function validPhone(v, required=false) {
    return (!required && v === "") || phoneRegex.test(v);
  }

  function validMoney(v, allowZero=false) {
    if (!moneyRegex.test(v)) return false;
    const n = Number(v);
    return Number.isFinite(n) && n <= 99999999.99 && (allowZero ? n >= 0 : n > 0);
  }

  document.addEventListener("submit", function (event) {
    const form = event.target;
    if (!form || !form.id) return;

    let message = null;
    let field = null;

    if (form.id === "categoryForm" || form.id === "editCategoryForm") {
      const n = value(form, "category_name");
      const description = value(form, "description");

      if (n === "") {
        message = "Please enter a category name, e.g. Electronics.";
        field = "category_name";
      } else if (n.length < 2) {
        message = "Category name is too short. Please enter a meaningful name.";
        field = "category_name";
      } else if (n.length > 100) {
        message = "Category name is too long. Please enter a shorter name.";
        field = "category_name";
      } else if (!validCategory(n)) {
        message = "Please enter a valid category name, e.g. Electronics or Home & Kitchen.";
        field = "category_name";
      } else if (description.length > 255) {
        message = "Description is too long. Please enter a shorter description.";
        field = "description";
      }
    }

    else if (form.id === "productForm" || form.id === "editProductForm") {
      const n = value(form, "product_name");
      const c = value(form, "category_id");
      const price = value(form, "price");
      const stock = value(form, "stock");

      if (n === "") {
        message = "Please enter a product name.";
        field = "product_name";
      } else if (n.length > 150) {
        message = "Product name is too long. Please enter a shorter name.";
        field = "product_name";
      } else if (!/[A-Za-z]/.test(n)) {
        message = "Please enter a valid product name, e.g. Laptop Pro or iPhone 15.";
        field = "product_name";
      } else if (!productRegex.test(n)) {
        message = "Product name contains invalid characters. Please use letters, numbers, and spaces.";
        field = "product_name";
      } else if (!/^\d+$/.test(c) || Number(c) <= 0) {
        message = "Please select a valid category.";
        field = "category_id";
      } else if (!validMoney(price, false)) {
        message = "Please enter a valid price, e.g. 899.00.";
        field = "price";
      } else if (!/^\d+$/.test(stock)) {
        message = "Please enter a valid stock quantity, e.g. 25.";
        field = "stock";
      }
    }

    else if (form.id === "customerForm" || form.id === "editCustomerForm" || form.id === "saleCustomerForm") {
      const n = value(form, "customer_name");
      const email = value(form, "email");
      const phone = value(form, "phone");
      const address = value(form, "address");

      if (n === "") {
        message = "Please enter a customer name.";
        field = "customer_name";
      } else if (!validName(n)) {
        message = "Please enter a valid customer name using letters only.";
        field = "customer_name";
      } else if (!validEmail(email)) {
        message = "Please enter a valid email address, such as name@example.com.";
        field = "email";
      } else if (!validPhone(phone)) {
        message = "Please enter a valid mobile number, e.g. 9812345678.";
        field = "phone";
      } else if (address.length > 255) {
        message = "Please shorten the address and try again.";
        field = "address";
      }
    }

    else if (form.id === "saleForm") {
      const customer = value(form, "customer_id");
      const date = value(form, "sale_date");
      const discount = value(form, "discount") || "0";
      const tax = value(form, "tax") || "0";

      if (!/^\d+$/.test(customer) || Number(customer) <= 0) {
        message = "Please select a customer.";
        field = "customer_id";
      } else if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) {
        message = "Please select a valid sale date.";
        field = "sale_date";
      } else if (!validMoney(discount, true)) {
        message = "Please enter a valid discount amount.";
        field = "discount";
      } else if (!validMoney(tax, true)) {
        message = "Please enter a valid tax amount.";
        field = "tax";
      }
    }

    else if (form.id === "editProfileForm") {
      const n = value(form, "full_name");
      const email = value(form, "email");
      const phone = value(form, "phone");
      const password = value(form, "password");
      const confirm = value(form, "confirm_password");

      if (n === "") {
        message = "Please enter your full name.";
        field = "full_name";
      } else if (!validName(n)) {
        message = "Please enter a valid full name using letters only.";
        field = "full_name";
      } else if (!validEmail(email, true)) {
        message = "Please enter a valid email address.";
        field = "email";
      } else if (!validPhone(phone)) {
        message = "Please enter a valid phone number.";
        field = "phone";
      } else if (password && password.length < 8) {
        message = "Password is too short. Please choose a stronger password.";
        field = "password";
      } else if (password && password !== confirm) {
        message = "Passwords do not match.";
        field = "confirm_password";
      }
    }

    else if (form.id === "changePhotoForm") {
      const input = form.querySelector('[name="profile_image"]');
      const file = input && input.files ? input.files[0] : null;
      if (!file) {
        message = "Please select a profile image.";
        field = "profileImageInput";
      } else if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
        message = "Only JPG, PNG, WEBP or GIF images are allowed.";
        field = "profileImageInput";
      } else if (file.size > 2 * 1024 * 1024) {
        message = "Please choose a smaller profile image.";
        field = "profileImageInput";
      }
    }

    else if (form.id === "settingsForm") {
      const name = value(form, "company_name");
      if (name.length < 2 || name.length > 150) {
        message = "Please enter a valid system name.";
        field = "company_name";
      }
    }

    if (message) {
      event.preventDefault();
      event.stopImmediatePropagation();
      show(message, field);
      return false;
    }
  }, true);
})();
