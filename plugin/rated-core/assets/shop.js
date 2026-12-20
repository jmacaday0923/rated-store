// Shop filter and add to cart, without reloading the page.
// Both are plain forms first, so everything still works if this fails.
(() => {
  const config = window.ratedShop || {};

  // Filter ------------------------------------------------------------
  const shop = document.querySelector("[data-shop]");
  const form = shop?.querySelector("[data-filter]");
  let request;

  const filterUrl = () => {
    const url = new URL(form.action);
    form.querySelectorAll("[data-filter-value]").forEach((field) => {
      if (field.value) url.searchParams.set(field.name, field.value);
    });
    const sort = form.querySelector("[data-filter-sort]");
    if (sort && sort.value !== "menu_order") url.searchParams.set("orderby", sort.value);
    return url;
  };

  const syncGroup = (group) => {
    const values = [...form.querySelectorAll(`[data-group="${group}"]:checked`)].map((box) => box.value);
    form.querySelector(`[name="${group}"]`).value = values.join(",");
  };

  const swap = (doc, selector) => {
    const next = doc.querySelector(selector);
    const current = shop.querySelector(selector);
    if (next && current) current.replaceWith(next);
  };

  const load = async (url) => {
    request?.abort();
    request = new AbortController();
    shop.setAttribute("aria-busy", "true");
    try {
      const response = await fetch(url, { signal: request.signal, headers: { Accept: "text/html" } });
      const doc = new DOMParser().parseFromString(await response.text(), "text/html");
      swap(doc, "[data-results]");
      swap(doc, "[data-shop-title]");
      swap(doc, "[data-shop-intro]");
      history.replaceState(null, "", url);
    } catch (error) {
      if (error.name !== "AbortError") window.location.assign(url);
    } finally {
      shop.removeAttribute("aria-busy");
    }
  };

  if (form) {
    form.addEventListener("change", (event) => {
      const box = event.target.closest("[data-group]");
      if (box) syncGroup(box.dataset.group);
      load(filterUrl());
    });
    form.addEventListener("submit", (event) => {
      event.preventDefault();
      load(filterUrl());
    });

    // Removing a choice from the list above the results.
    shop.addEventListener("click", (event) => {
      const remove = event.target.closest("[data-remove], [data-clear]");
      if (!remove) return;
      event.preventDefault();
      const [group, slug] = (remove.dataset.remove || "").split(":");
      form.querySelectorAll("[data-group]").forEach((box) => {
        if (remove.hasAttribute("data-clear") || (box.dataset.group === group && box.value === slug)) box.checked = false;
      });
      form.querySelectorAll("[data-filter-value]").forEach((field) => syncGroup(field.name));
      load(filterUrl());
      form.querySelector("[data-group]")?.focus();
    });

    // On phones the filter starts closed, behind its button.
    const toggle = form.querySelector("[data-filter-toggle]");
    if (toggle && window.matchMedia("(max-width: 1023px)").matches) toggle.open = false;
  }

  // Add to cart -------------------------------------------------------
  const buy = document.querySelector("[data-add-to-cart]");
  let nonce;

  const storeApi = async (path, options = {}) => {
    if (!nonce) {
      const cart = await fetch(`${config.store}cart`, { credentials: "same-origin" });
      nonce = cart.headers.get("Nonce");
    }
    const response = await fetch(config.store + path, {
      credentials: "same-origin",
      ...options,
      headers: { "Content-Type": "application/json", Nonce: nonce, ...options.headers },
    });
    nonce = response.headers.get("Nonce") || nonce;
    const body = await response.json();
    if (!response.ok) throw new Error(body.message || "Something went wrong.");
    return body;
  };

  const setCount = (count) => {
    document.querySelectorAll("[data-cart-count]").forEach((node) => {
      node.textContent = count;
    });
  };

  if (buy) {
    const note = buy.querySelector("[data-stock-note]");
    const status = buy.querySelector("[data-cart-status]");
    const button = buy.querySelector('button[type="submit"]');

    buy.addEventListener("change", (event) => {
      const option = event.target.closest('input[name="variation_id"]');
      if (!option) return;
      buy.querySelector("[data-attribute]").value = option.dataset.slug;
      const stock = Number(option.dataset.stock);
      if (note) note.textContent = stock ? `${stock} in stock in this size.` : "";
    });

    buy.addEventListener("submit", async (event) => {
      event.preventDefault();
      const chosen = buy.querySelector('input[name="variation_id"]:checked');
      const id = chosen ? chosen.value : buy.querySelector('[name="add-to-cart"]').value;
      const quantity = Number(buy.querySelector('[name="quantity"]').value) || 1;
      button.setAttribute("aria-disabled", "true");
      status.textContent = "Adding...";
      try {
        const cart = await storeApi("cart/add-item", { method: "POST", body: JSON.stringify({ id: Number(id), quantity }) });
        setCount(cart.items_count);
        status.innerHTML = `Added to your cart. <a href="${config.cart}" class="underline underline-offset-2">View cart</a>`;
      } catch (error) {
        status.textContent = error.message.replace(/<[^>]+>/g, "");
      } finally {
        button.removeAttribute("aria-disabled");
      }
    });
  }

  // Job kits on the home page ---------------------------------------
  document.querySelectorAll("[data-kit]").forEach((kit) => {
    const status = kit.querySelector("[data-kit-status]");
    const button = kit.querySelector("[data-kit-button]");

    // Picking a size ticks the item.
    kit.addEventListener("change", (event) => {
      const size = event.target.closest("[data-kit-size]");
      if (size?.value) size.closest("li").querySelector("[data-kit-item]").checked = true;
    });

    kit.addEventListener("submit", async (event) => {
      event.preventDefault();
      const items = [];
      for (const box of kit.querySelectorAll("[data-kit-item]:checked")) {
        const size = box.closest("li").querySelector("[data-kit-size]");
        if (size && !size.value) {
          status.textContent = `Choose a ${size.dataset.kitSize || "size"} for the ${box.closest("li").querySelector("label").textContent.toLowerCase()}.`;
          size.focus();
          return;
        }
        items.push(Number(size ? size.value : box.value));
      }
      if (!items.length) {
        status.textContent = "Tick at least one item.";
        return;
      }
      button.setAttribute("aria-disabled", "true");
      status.textContent = "Adding...";
      try {
        let cart;
        for (const id of items) {
          cart = await storeApi("cart/add-item", { method: "POST", body: JSON.stringify({ id, quantity: 1 }) });
        }
        setCount(cart.items_count);
        const word = items.length === 1 ? "item" : "items";
        status.innerHTML = `${items.length} ${word} added to your cart. <a href="${config.cart}" class="underline underline-offset-2">View cart</a>`;
      } catch (error) {
        status.textContent = error.message.replace(/<[^>]+>/g, "");
      } finally {
        button.removeAttribute("aria-disabled");
      }
    });
  });
})();
