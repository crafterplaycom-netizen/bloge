(function () {
  const detailPagePaths = {
    match: "/p/match-details.html",
    news: "/p/news-details.html",
  };

  function normalizePath(pathname) {
    const value = String(pathname || "").trim();
    if (!value) {
      return "/";
    }

    const withoutHash = value.split("#")[0].split("?")[0];
    const normalized = withoutHash.replace(/\/+$/, "");
    return normalized || "/";
  }

  function getRoute() {
    const currentPath = normalizePath(window.location.pathname);

    if (currentPath === normalizePath(detailPagePaths.match)) {
      return "match";
    }

    if (currentPath === normalizePath(detailPagePaths.news)) {
      return "news";
    }

    if (currentPath === "/") {
      return "home";
    }

    return "default";
  }

  function buildDetailUrl(type, params) {
    const basePath = detailPagePaths[type] || "/";
    const search = new URLSearchParams();

    Object.entries(params || {}).forEach(([key, value]) => {
      if (value === null || value === undefined) {
        return;
      }

      const normalized = String(value).trim();
      if (!normalized) {
        return;
      }

      search.set(key, normalized);
    });

    const query = search.toString();
    return query ? basePath + "?" + query : basePath;
  }

  function setViewVisibility() {
    const route = getRoute();
    const viewMap = {
      home: document.getElementById("bloge-home-view"),
      match: document.getElementById("bloge-match-view"),
      news: document.getElementById("bloge-news-view"),
      default: document.getElementById("bloge-default-view"),
    };

    Object.entries(viewMap).forEach(([key, element]) => {
      if (!element) {
        return;
      }

      element.classList.toggle("route-hidden", key !== route);
    });

    document.body.setAttribute("data-bloge-route", route);
  }

  function syncAdPlaceholders() {
    document.querySelectorAll(".ad-space").forEach((space) => {
      const section = space.querySelector(".bloge-ad-section");
      const widgetContent = section ? section.querySelector(".widget-content") : null;
      const hasMediaContent = widgetContent
        ? widgetContent.querySelector(
            "iframe, img, ins, script, object, embed, video, audio, .adsbygoogle"
          )
        : null;
      const hasTextContent = widgetContent
        ? widgetContent.textContent.replace(/\s+/g, "").length > 0
        : false;
      const hasMeaningfulContent = Boolean(hasMediaContent) || hasTextContent;
      let placeholder = space.querySelector(".ad-space-placeholder");

      if (!hasMeaningfulContent && !placeholder) {
        placeholder = document.createElement("p");
        placeholder.className = "ad-space-placeholder";
        placeholder.textContent = "مساحة إعلانية";
        space.appendChild(placeholder);
      }

      if (hasMeaningfulContent && placeholder) {
        placeholder.remove();
      }
    });
  }

  window.BlogeBlogger = {
    detailPagePaths,
    getRoute,
    buildDetailUrl,
    isHomeRoute: function () {
      return getRoute() === "home";
    },
    isMatchDetailRoute: function () {
      return getRoute() === "match";
    },
    isNewsDetailRoute: function () {
      return getRoute() === "news";
    },
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      setViewVisibility();
      syncAdPlaceholders();
    });
  } else {
    setViewVisibility();
    syncAdPlaceholders();
  }
})();