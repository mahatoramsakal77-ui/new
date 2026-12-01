$(document).ready(function () {
  const endpoint = "../ajax/update-settings.php";

  $(document).on("click", ".settings-tabs .tab-item", function () {
    const tab = $(this).data("tab");
    $(".settings-tabs .tab-item").removeClass("active");
    $(this).addClass("active");
    $(".tab-pane").removeClass("active");
    $("#tab-" + tab).addClass("active");
  });

  function notify(icon, title, text) {
    Swal.fire({ icon, title, text, confirmButtonText: "OK" });
  }

  function generalPayload(extra = {}) {
    const data = {};
    $("#settingsForm").serializeArray().forEach(x => data[x.name] = x.value);
    data.enable_notifications = $("input[name='enable_notifications']").is(":checked") ? 1 : 0;
    data.maintenance_mode = $("input[name='maintenance_mode']").is(":checked") ? 1 : 0;
    Object.assign(data, extra);
    return data;
  }

  function saveSettings(data, button) {
    const original = button ? button.text() : "";
    if (button) { button.prop("disabled", true).text("Saving..."); }

    $.ajax({ url: endpoint, type: "POST", data, dataType: "json" })
      .done(function (response) {
        if (response.status === "success") {
          notify("success", "Saved", response.message || "Settings saved successfully.");
        } else {
          notify("error", "Unable to save", response.message || "Please check the entered information and try again.");
        }
      })
      .fail(function (xhr) {
        console.error(xhr.responseText);
        notify("error", "Unable to save", "We could not save your settings. Please try again.");
      })
      .always(function () {
        if (button) button.prop("disabled", false).text(original);
      });
  }

  $(document).on("submit", "#settingsForm", function (e) {
    e.preventDefault();
    const name = $.trim($(this).find("[name='company_name']").val());
    if (name.length < 2 || name.length > 150 || !/[A-Za-z]/.test(name)) {
      notify("warning", "Check system name", "Please enter a valid system name.");
      return;
    }
    saveSettings(generalPayload(), $(this).find("button[type='submit']"));
  });

  $(document).on("submit", "#settingsFormCompany", function (e) {
    e.preventDefault();
    const phone = $.trim($(this).find("[name='company_phone']").val());
    const email = $.trim($(this).find("[name='company_email']").val());
    if (phone && !/^(?:\+977)?9[678]\d{8}$/.test(phone)) {
      notify("warning", "Check phone number", "Please enter a valid mobile number, e.g. 9812345678."); return;
    }
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
      notify("warning", "Check email address", "Please enter a valid email address, e.g. name@example.com."); return;
    }
    const address = $(this).find("[name='company_address']").val() || "";
    if (address.length > 500) { notify("warning", "Check address", "Please enter a shorter company address."); return; }
    saveSettings(generalPayload({ company_phone: phone, company_email: email, company_address: address }), $(this).find("button[type='submit']"));
  });

  $(document).on("submit", "#settingsFormPayment", function (e) {
    e.preventDefault();
    const tax = parseFloat($(this).find("[name='tax']").val());
    if (!Number.isFinite(tax) || tax < 0 || tax > 100) {
      notify("warning", "Check tax rate", "Please enter a tax rate between 0 and 100."); return;
    }
    saveSettings(generalPayload({ tax: tax.toFixed(2) }), $(this).find("button[type='submit']"));
  });

  $(document).on("click", "#saveNotificationSettings", function () {
    saveSettings(generalPayload({ enable_notifications: $("#notificationToggle").is(":checked") ? 1 : 0 }), $(this));
  });
});
