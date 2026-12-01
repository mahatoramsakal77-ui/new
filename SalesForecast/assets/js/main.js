$(document).ready(function () {
  // Forecasting submenu
  $(document).on("click", ".submenu-toggle", function (e) {
    e.preventDefault();
    const $parent = $(this).closest(".has-submenu");
    $parent.find(".submenu").stop(true, true).slideToggle(180);
    $parent.toggleClass("open");
  });

  // Sidebar toggle - keep existing working behavior untouched.
  $(document).on("click", ".menu-btn", function () {
    $(".sidebar").toggleClass("sidebar-collapsed");
    $(".main-content").toggleClass("main-content-expanded");
    $(".navbar-custom").toggleClass("navbar-expanded");
  });

  // Navbar data and global search are available to both Admin and Staff.
  // The endpoint scopes Staff results to the logged-in account.
  loadNavbarData();
  initGlobalSearch();
  applyGlobalSearchTarget();

  $(document).on("click", "#notificationBtn", function (e) {
    e.stopPropagation();
    closeNavDropdown("messageDropdown", "messageBtn");
    toggleNavDropdown("notificationDropdown", "notificationBtn");
  });

  $(document).on("click", "#messageBtn", function (e) {
    e.stopPropagation();
    closeNavDropdown("notificationDropdown", "notificationBtn");
    toggleNavDropdown("messageDropdown", "messageBtn");
  });

  $(document).on("click", ".nav-dropdown", function (e) {
    e.stopPropagation();
  });

  $(document).on("click", function () {
    closeNavDropdown("notificationDropdown", "notificationBtn");
    closeNavDropdown("messageDropdown", "messageBtn");
    hideGlobalSearch();
  });

  $(document).on("click", ".global-search-wrap", function (e) {
    e.stopPropagation();
  });
});

function toggleNavDropdown(id, buttonId) {
  const el = document.getElementById(id);
  const btn = document.getElementById(buttonId);
  if (!el) return;
  const open = el.classList.toggle("show");
  if (btn) btn.setAttribute("aria-expanded", open ? "true" : "false");
}

function closeNavDropdown(id, buttonId) {
  const el = document.getElementById(id);
  const btn = document.getElementById(buttonId);
  if (el) el.classList.remove("show");
  if (btn) btn.setAttribute("aria-expanded", "false");
}

function loadNavbarData() {
  $.ajax({
    url: "../ajax/navbar-data.php",
    type: "GET",
    dataType: "json",
    cache: false,
    success: function (data) {
      if (!data || data.status !== "success") return;
      renderNavItems("#notificationList", data.notifications || [], "notification");
      renderNavItems("#messageList", data.messages || [], "message");
      updateNavCount("notification", (data.notifications || []).length);
      updateNavCount("message", (data.messages || []).length);
    },
    error: function () {
      $("#notificationList,#messageList").html('<div class="nav-empty">Unable to load updates.</div>');
    }
  });
}

function updateNavCount(type, count) {
  const n = Number(count) || 0;
  $(type === "notification" ? "#notificationCount" : "#messageCount").text(n > 99 ? "99+" : n);
  $(type === "notification" ? "#notificationHeaderCount" : "#messageHeaderCount").text(n);
  $(type === "notification" ? "#notificationDot" : "#messageDot").toggle(n > 0);
}

function renderNavItems(selector, items, type) {
  if (!items.length) {
    $(selector).html('<div class="nav-empty">No new ' + (type === "notification" ? "notifications" : "messages") + '.</div>');
    return;
  }

  const html = items.slice(0, 8).map(item => `
    <button type="button" class="nav-dropdown-item" data-url="${escapeHtml(item.url || "#")}">
      <span class="nav-item-icon"><i class="bi ${escapeHtml(item.icon || "bi-info-circle")}"></i></span>
      <span class="nav-item-copy"><strong>${escapeHtml(item.title || "Update")}</strong><small>${escapeHtml(item.text || "")}</small></span>
    </button>
  `).join("");

  $(selector).html(html);
  $(selector).find(".nav-dropdown-item").on("click", function () {
    const url = $(this).data("url");
    if (url && url !== "#") window.location.href = url;
  });
}


function applyGlobalSearchTarget() {
  const params = new URLSearchParams(window.location.search);
  const query = (params.get("global_search") || "").trim();
  if (query.length < 2) return;

  // main.js is loaded after module JS, so the target search handlers are ready.
  const path = window.location.pathname.toLowerCase();
  let selector = null;

  if (path.endsWith("/products.php")) selector = "#searchProduct";
  else if (path.endsWith("/customers.php")) selector = "#searchCustomer";
  else if (path.endsWith("/sales.php")) selector = "#searchSale";
  else if (path.endsWith("/categories.php")) selector = "#searchCategory";

  if (!selector || !$(selector).length) return;

  $(selector).val(query);

  // Trigger the module's own search logic instead of duplicating it here.
  setTimeout(function () {
    $(selector).trigger("keyup");
  }, 80);
}

// =====================================================
// GLOBAL NAVBAR SEARCH
// =====================================================

let globalSearchTimer = null;
let globalSearchRequest = null;
let globalSearchItems = [];
let globalSearchActiveIndex = -1;

function initGlobalSearch() {
  const $input = $("#globalSearchInput");
  if (!$input.length) return;

  $(document).on("input", "#globalSearchInput", function () {
    const query = $(this).val().trim();

    clearTimeout(globalSearchTimer);
    globalSearchActiveIndex = -1;

    if (globalSearchRequest) {
      globalSearchRequest.abort();
      globalSearchRequest = null;
    }

    if (query.length === 0) {
      hideGlobalSearch();
      return;
    }

    if (query.length < 2) {
      showGlobalSearchMessage("Type at least 2 characters to search.");
      return;
    }

    showGlobalSearchLoading();

    globalSearchTimer = setTimeout(function () {
      performGlobalSearch(query);
    }, 250);
  });

  // Keyboard navigation
  $(document).on("keydown", "#globalSearchInput", function (e) {
    const $items = $("#globalSearchResults .global-search-item");

    if (e.key === "Escape") {
      e.preventDefault();
      $(this).val("");
      hideGlobalSearch();
      globalSearchActiveIndex = -1;
      return;
    }

    if (!$items.length) return;

    if (e.key === "ArrowDown") {
      e.preventDefault();
      globalSearchActiveIndex = (globalSearchActiveIndex + 1) % $items.length;
      updateGlobalSearchActiveItem($items);
    }

    if (e.key === "ArrowUp") {
      e.preventDefault();
      globalSearchActiveIndex = (globalSearchActiveIndex - 1 + $items.length) % $items.length;
      updateGlobalSearchActiveItem($items);
    }

    if (e.key === "Enter") {
      e.preventDefault();
      if (globalSearchActiveIndex >= 0 && $items.eq(globalSearchActiveIndex).length) {
        $items.eq(globalSearchActiveIndex).trigger("click");
      }
    }
  });

  // Focus opens the last result if a query is already present.
  $(document).on("focus", "#globalSearchInput", function () {
    if ($(this).val().trim().length >= 2 && globalSearchItems.length) {
      $("#globalSearchResults").addClass("show");
    }
  });

  // Result click
  $(document).on("click", ".global-search-item", function (e) {
    e.preventDefault();
    const url = $(this).attr("data-url");
    if (url) {
      window.location.href = url;
    }
  });
}

function performGlobalSearch(query) {
  globalSearchRequest = $.ajax({
    url: "../ajax/navbar-data.php",
    type: "GET",
    dataType: "json",
    data: { search: query },
    cache: false,
    success: function (data) {
      globalSearchRequest = null;

      if (!data || data.status !== "success") {
        globalSearchItems = [];
        showGlobalSearchMessage("Unable to search right now.");
        return;
      }

      globalSearchItems = Array.isArray(data.search) ? data.search : [];
      renderGlobalSearchResults(globalSearchItems);
    },
    error: function (xhr, status) {
      globalSearchRequest = null;
      if (status === "abort") return;
      globalSearchItems = [];
      showGlobalSearchMessage("Unable to search right now.");
    }
  });
}

function renderGlobalSearchResults(items) {
  const $results = $("#globalSearchResults");

  if (!items.length) {
    $results.html(`
      <div class="global-search-empty">
        <i class="bi bi-search"></i>
        <strong>No matching records</strong>
        <small>Try a product, customer, invoice, category or forecast.</small>
      </div>
    `).addClass("show");
    return;
  }

  const html = items.map((item, index) => `
    <button
      type="button"
      class="global-search-item"
      data-url="${escapeHtml(item.url || "#")}" 
      data-index="${index}"
    >
      <span class="global-search-icon">
        <i class="bi ${escapeHtml(item.icon || "bi-search")}"></i>
      </span>
      <span class="global-search-copy">
        <strong>${escapeHtml(item.title || "Untitled")}</strong>
        <small>${escapeHtml(item.subtitle || "")}</small>
      </span>
      <i class="bi bi-arrow-up-right global-search-arrow"></i>
    </button>
  `).join("");

  $results.html(`
    <div class="global-search-heading">
      <span>Search Results</span>
      <small>${items.length} found</small>
    </div>
    <div class="global-search-list">${html}</div>
    <div class="global-search-footer">
      <span><kbd>↑</kbd><kbd>↓</kbd> Navigate</span>
      <span><kbd>Enter</kbd> Open</span>
      <span><kbd>Esc</kbd> Close</span>
    </div>
  `).addClass("show");
}

function updateGlobalSearchActiveItem($items) {
  $items.removeClass("active");
  const $active = $items.eq(globalSearchActiveIndex);
  $active.addClass("active");

  if ($active.length) {
    const container = document.querySelector("#globalSearchResults .global-search-list");
    const element = $active[0];
    if (container && element) {
      const top = element.offsetTop;
      const bottom = top + element.offsetHeight;
      if (top < container.scrollTop) {
        container.scrollTop = top;
      } else if (bottom > container.scrollTop + container.clientHeight) {
        container.scrollTop = bottom - container.clientHeight;
      }
    }
  }
}

function showGlobalSearchLoading() {
  $("#globalSearchResults").html(`
    <div class="global-search-loading">
      <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
      <span>Searching...</span>
    </div>
  `).addClass("show");
}

function showGlobalSearchMessage(message) {
  $("#globalSearchResults").html(`
    <div class="global-search-empty">
      <i class="bi bi-info-circle"></i>
      <span>${escapeHtml(message)}</span>
    </div>
  `).addClass("show");
}

function hideGlobalSearch() {
  $("#globalSearchResults").removeClass("show").empty();
}

function escapeHtml(value) {
  return String(value ?? "").replace(/[&<>'"]/g, ch => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    "'": "&#39;",
    '"': "&quot;"
  }[ch]));
}
