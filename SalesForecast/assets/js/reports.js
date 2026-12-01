$(document).ready(function () {

  loadReports();
  $("#reportTypeSelect").trigger("change");

  let reportSearchTimer = null;

  // ===================================================
  // Report Type Card Click
  // ===================================================
  $(document).on("click", ".report-type-card", function () {
    $(".report-type-card").removeClass("active");
    $(this).addClass("active");

    const type = $(this).data("type");
    $("#reportTypeSelect").val(type).trigger("change");
  });

  // ===================================================
  // Report Type Change
  // ===================================================
  $(document).on("change", "#reportTypeSelect", function () {
    const type = $(this).val();

    $(".report-type-card").removeClass("active");
    $(".report-type-card[data-type='" + type + "']").addClass("active");

    $("#monthFilterWrap").toggle(type === "Monthly");
    $("#customStartWrap, #customEndWrap").toggle(type === "Custom");

    // Custom dates are only relevant to Custom reports. Clear stale custom
    // values when switching back to a standard report type so an earlier
    // selection can never affect a later request.
    if (type === "Custom") {
      const today = new Date();
      const first = new Date(today.getFullYear(), today.getMonth(), 1);
      const toYmd = d => {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, "0");
        const day = String(d.getDate()).padStart(2, "0");
        return `${y}-${m}-${day}`;
      };

      if (!$("#startDate").val()) $("#startDate").val(toYmd(first));
      if (!$("#endDate").val()) $("#endDate").val(toYmd(today));
      $("#startDate, #endDate").attr("max", toYmd(today));
    } else {
      $("#startDate, #endDate").removeAttr("max");
    }
  });

  // ===================================================
  // Generate Report
  // ===================================================
  $(document).on("submit", "#reportFilterForm", function (e) {
    e.preventDefault();

    const type = $("#reportTypeSelect").val();
    const start = $("#startDate").val();
    const end = $("#endDate").val();

    if (type === "Custom") {
      if (!start || !end) {
        Swal.fire({
          icon: "warning",
          title: "Dates Required",
          text: "Please select both a start date and an end date."
        });
        return;
      }

      const today = new Date();
      const todayYmd = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}-${String(today.getDate()).padStart(2, "0")}`;

      if (start > end) {
        Swal.fire({
          icon: "warning",
          title: "Invalid Date Range",
          text: "Please choose an end date that is on or after the start date."
        });
        return;
      }

      if (end > todayYmd) {
        Swal.fire({
          icon: "warning",
          title: "Future Date Not Allowed",
          text: "Reports can only be generated for dates up to today."
        });
        return;
      }
    }

    const $btn = $(this).find(".generate-report-btn");
    const originalHtml = $btn.html();

    $btn.prop("disabled", true)
      .html('<i class="bi bi-hourglass-split"></i> Generating...');

    $.ajax({
      url: "../ajax/generate-report.php",
      type: "POST",
      data: $(this).serialize(),
      dataType: "json",
      timeout: 30000,

      success: function (response) {
        if (response.status === "success") {
          const s = response.summary || {};
          const g = response.growth || {};

          function setCard(id, value, currency) {
            const number = Number(value || 0);
            const formatted = currency
              ? "Rs. " + number.toLocaleString(undefined, {
                  minimumFractionDigits: 2,
                  maximumFractionDigits: 2
                })
              : number.toLocaleString();
            $("#" + id).text(formatted);
          }

          function setGrowth(id, value) {
            const number = Number(value || 0);
            const $el = $("#" + id);
            const sign = number > 0 ? "+" : "";
            $el.text(`${sign}${number.toFixed(1)}% from previous period`);
            $el.removeClass("positive negative")
              .addClass(number >= 0 ? "positive" : "negative");
          }

          setCard("sumTotalSales", s.total_sales, true);
          setCard("sumTotalOrders", s.total_orders, false);
          setCard("sumTotalCustomers", s.total_customers, false);
          setCard("sumAvgOrder", s.avg_order_value, true);
          setCard("sumTotalProfit", s.total_profit, true);

          setGrowth("growTotalSales", g.total_sales);
          setGrowth("growTotalOrders", g.total_orders);
          setGrowth("growTotalCustomers", g.total_customers);
          setGrowth("growAvgOrder", g.avg_order_value);
          setGrowth("growTotalProfit", g.total_profit);

          const reportId = response.report_id || null;
          Swal.fire({
            icon: "success",
            title: "Report Generated",
            text: "Your report is ready. You can download it now or find it in Recent Reports.",
            showCancelButton: true,
            confirmButtonText: "Download Report",
            cancelButtonText: "View Recent Reports",
            allowOutsideClick: false
          }).then(function (result) {
            if (result.isConfirmed && reportId) {
              window.location.href = "../ajax/download-report.php?id=" + encodeURIComponent(reportId);
            }
          });

          loadReports();
        } else {
          Swal.fire({
            icon: "error",
            title: "Unable to Generate Report",
            text: response.message || "Please check the selected report details and try again."
          });
        }
      },

      error: function (xhr, status) {
        console.log("Generate Report Error:", xhr.responseText);

        Swal.fire({
          icon: "error",
          title: status === "timeout" ? "Request Timed Out" : "Report Failed",
          text: status === "timeout"
            ? "The report is taking too long. Please try again."
            : "The report could not be generated. Please try again."
        });
      },

      complete: function () {
        $btn.prop("disabled", false).html(originalHtml);
      }
    });
  });

  // ===================================================
  // Recent Reports Search
  // ===================================================
  $(document).on("input", "#reportSearch", function () {
    const value = $(this).val().trim();

    clearTimeout(reportSearchTimer);
    reportSearchTimer = setTimeout(function () {
      loadReports(value);
    }, 250);
  });

  // ===================================================
  // Load Recent Reports
  // ===================================================
  function loadReports(search = "") {
    $.ajax({
      url: "../ajax/fetch-reports.php",
      type: "GET",
      dataType: "json",
      data: { search: search },
      timeout: 15000,

      success: function (response) {
        $("#reportsTable").html(response.table || "");
      },

      error: function (xhr) {
        console.log("Load Reports Error:", xhr.responseText);
        $("#reportsTable").html(
          "<tr><td colspan='5' style='text-align:center;padding:24px;'>Unable to load report history.</td></tr>"
        );
      }
    });
  }

  // ===================================================
  // Delete Recent Report
  // ===================================================
  $(document).on("click", ".delete-report-btn", function () {
    const reportId = $(this).data("report-id");
    if (!reportId) return;

    Swal.fire({
      icon: "warning",
      title: "Delete Report?",
      text: "This will remove the report from Recent Reports and delete its generated file.",
      showCancelButton: true,
      confirmButtonText: "Yes, Delete",
      cancelButtonText: "Cancel",
      confirmButtonColor: "#dc3545"
    }).then(function (result) {
      if (!result.isConfirmed) return;

      $.ajax({
        url: "../ajax/delete-report.php",
        type: "POST",
        dataType: "json",
        data: {
          report_id: reportId,
          csrf_token: $("#reportFilterForm input[name='csrf_token']").val()
        },
        timeout: 15000,
        success: function (response) {
          if (response.status === "success") {
            Swal.fire({
              icon: "success",
              title: "Report Deleted",
              text: response.message || "The report was deleted successfully.",
              timer: 1500,
              showConfirmButton: false
            });
            loadReports($("#reportSearch").val().trim());
          } else {
            Swal.fire({
              icon: "error",
              title: "Unable to Delete Report",
              text: response.message || "The report could not be deleted."
            });
          }
        },
        error: function () {
          Swal.fire({
            icon: "error",
            title: "Delete Failed",
            text: "The report could not be deleted. Please try again."
          });
        }
      });
    });
  });

});
