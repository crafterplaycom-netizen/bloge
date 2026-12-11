const API_KEY =
  "40035caa5ef1ae99446c24c36b87e6cefc28a994fcadfa196b5f059c5857f7c5";
const API_BASE_URL = "https://api.hayachoout.space/get";

document.addEventListener("DOMContentLoaded", () => {
if (window.__blogeRegisterLangRefresh) window.__blogeRegisterLangRefresh(function () { if (typeof fetchNewsDetails === "function" && typeof newsId !== "undefined" && newsId) fetchNewsDetails(newsId); });
  const bloggerBridge = window.BlogeBlogger || null;
  if (
    bloggerBridge &&
    typeof bloggerBridge.isNewsDetailRoute === "function" &&
    !bloggerBridge.isNewsDetailRoute()
  ) {
    return;
  }

  const articleContainer = document.getElementById("news-article");

  if (!articleContainer) {
    return;
  }

  const params = new URLSearchParams(window.location.search);
  const newsId = params.get("id");
  const requestedSlug = normalizeSlug(params.get("slug"));

  if (!newsId) {
    renderError("لم يتم العثور على معرف الخبر.");
    return;
  }

  fetchNewsDetails(newsId);

  function showLoaderBySelector(selectorOrElement, variant = "default") {
    const target = getTargetElement(selectorOrElement);
    if (!target) {
      return;
    }

    target.classList.add("is-loading");
    target.setAttribute("aria-busy", "true");
    target.innerHTML = createNewsLoaderMarkup(variant);
  }

  function hideLoaderBySelector(selectorOrElement) {
    const target = getTargetElement(selectorOrElement);
    if (!target) {
      return;
    }

    target.classList.remove("is-loading");
    target.removeAttribute("aria-busy");
  }

  function getTargetElement(selectorOrElement) {
    if (!selectorOrElement) {
      return null;
    }

    if (typeof selectorOrElement === "string") {
      return document.querySelector(selectorOrElement);
    }

    return selectorOrElement instanceof Element ? selectorOrElement : null;
  }

  function createNewsLoaderMarkup(variant) {
    if (variant === "news-article") {
      return `
        <div class="ui-loader ui-loader-news-article" role="status" aria-label="Loading news article">
          <span class="skeleton-block detail-skeleton-news-date"></span>
          <span class="skeleton-block detail-skeleton-news-title"></span>
          <span class="skeleton-block detail-skeleton-news-title short"></span>
          <span class="skeleton-block detail-skeleton-news-image"></span>
          <span class="skeleton-block detail-skeleton-line"></span>
          <span class="skeleton-block detail-skeleton-line"></span>
          <span class="skeleton-block detail-skeleton-line short"></span>
        </div>
      `;
    }

    return '<div class="detail-loading">Loading...</div>';
  }

  async function fetchNewsDetails(id) {
    showLoaderBySelector(articleContainer, "news-article");

    try {
      const url = `${API_BASE_URL}?action=news_details&id=${id}&api_key=${API_KEY}`;
      const response = await fetch(url, {
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        throw new Error("فشل في جلب تفاصيل الخبر");
      }

      const payload = await response.json();

      if (payload.status !== "success" || !payload.data) {
        throw new Error("تفاصيل الخبر غير متوفرة");
      }

      const news = payload.data;
      const seoSlug = requestedSlug || buildNewsSlug(news, id);
      applyNewsSeoMetadata(news, id, seoSlug);
      syncNewsCanonicalAddress(id, seoSlug);
      renderNews(news);
      hideLoaderBySelector(articleContainer);
    } catch (error) {
      console.error("Error fetching news details:", error);
      hideLoaderBySelector(articleContainer);
      renderError("حدث خطأ أثناء تحميل الخبر.");
    }
  }

  function renderNews(news) {
    const title = __rf(news, "title") || "تفاصيل الخبر";
    const date = formatDate(news.date || news.created_at);
    const image = news.image || "https://via.placeholder.com/1200x650?text=News+Image";
    const bodyHtml = sanitizeBody(__rf(news, "body") || "<p>لا يوجد محتوى متاح لهذا الخبر.</p>");

    articleContainer.innerHTML = `
      <div class="news-article-head">
        <time datetime="${news.date || ""}">${date}</time>
        <h1>${title}</h1>
      </div>

      <div class="news-article-media">
        <img src="${image}" alt="${title}" loading="eager" onerror="this.src='https://via.placeholder.com/1200x650?text=News+Image'">
      </div>

      <div class="ad-space news-inline-ad">
        <p>مساحة إعلانية </p>
      </div>

      <div class="news-article-body">
        ${bodyHtml}
      </div>
    `;

    document.title = `${title} - تفاصيل الخبر`;
  }

  function applyNewsSeoMetadata(news, id, slug) {
    const title = String(__rf(news, "title") || "تفاصيل الخبر").trim();
    const rawBody = stripHtml(__rf(news, "body") || "").trim();
    const description = truncateText(rawBody || `اقرأ تفاصيل الخبر: ${title}.`, 165);
    const canonicalPath = buildNewsDetailsPath(id, slug);
    const canonicalHref = new URL(canonicalPath, window.location.href).toString();
    const publishedAt = String(news.date || news.created_at || "").trim();
    const imageUrl =
      String(news.image || "").trim() || "https://via.placeholder.com/1200x650?text=News+Image";

    document.title = `${title} - تفاصيل الخبر`;

    let descriptionMeta = document.querySelector('meta[name="description"]');
    if (!descriptionMeta) {
      descriptionMeta = document.createElement("meta");
      descriptionMeta.setAttribute("name", "description");
      document.head.appendChild(descriptionMeta);
    }
    descriptionMeta.setAttribute("content", description);

    let canonicalLink = document.querySelector('link[rel="canonical"]');
    if (!canonicalLink) {
      canonicalLink = document.createElement("link");
      canonicalLink.setAttribute("rel", "canonical");
      document.head.appendChild(canonicalLink);
    }
    canonicalLink.setAttribute("href", canonicalHref);

    const schema = {
      "@context": "https://schema.org",
      "@type": "NewsArticle",
      headline: title,
      description,
      url: canonicalHref,
      mainEntityOfPage: canonicalHref,
      image: [imageUrl],
      author: {
        "@type": "Organization",
        name: "موقع رياضي",
      },
      publisher: {
        "@type": "Organization",
        name: "موقع رياضي",
      },
      inLanguage: window.__blogeGetLang && window.__blogeGetLang() === "en" ? "en" : "ar",
    };

    const isoDate = buildIsoDateTime(publishedAt);
    if (isoDate) {
      schema.datePublished = isoDate;
      schema.dateModified = isoDate;
    }

    let structuredDataNode = document.getElementById("news-schema");
    if (!structuredDataNode) {
      structuredDataNode = document.createElement("script");
      structuredDataNode.id = "news-schema";
      structuredDataNode.type = "application/ld+json";
      document.head.appendChild(structuredDataNode);
    }
    structuredDataNode.textContent = JSON.stringify(schema);
  }

  function syncNewsCanonicalAddress(id, slug) {
    const targetUrl = new URL(buildNewsDetailsPath(id, slug), window.location.href);
    const currentUrl = new URL(window.location.href);
    if (targetUrl.pathname !== currentUrl.pathname || targetUrl.search !== currentUrl.search) {
      window.history.replaceState({}, "", `${targetUrl.pathname}${targetUrl.search}`);
    }
  }

  function buildNewsDetailsPath(id, slug) {
    const detailParams = {
      slug: slug || `news-${String(id).trim()}`,
      id: String(id).trim(),
    };

    if (
      window.BlogeBlogger &&
      typeof window.BlogeBlogger.buildDetailUrl === "function"
    ) {
      return window.BlogeBlogger.buildDetailUrl("news", detailParams);
    }

    const params = new URLSearchParams(detailParams);
    return `newsdetails.html?${params.toString()}`;
  }

  function buildNewsSlug(news, id) {
    const byTitle = slugifyForUrl(__rf(news, "title") || "");
    if (byTitle) {
      return byTitle;
    }

    const byBody = slugifyForUrl(stripHtml(__rf(news, "body") || ""));
    if (byBody) {
      return byBody;
    }

    return `news-${String(id).trim()}`;
  }

  function normalizeSlug(value) {
    if (!value) {
      return "";
    }

    try {
      return slugifyForUrl(decodeURIComponent(String(value)));
    } catch (error) {
      return slugifyForUrl(String(value));
    }
  }

  function slugifyForUrl(value) {
    return transliterateToLatin(value)
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/-+/g, "-")
      .replace(/^-|-$/g, "");
  }

  function transliterateToLatin(value) {
    const charMap = {
      "\u0627": "a",
      "\u0623": "a",
      "\u0625": "a",
      "\u0622": "a",
      "\u0621": "",
      "\u0624": "w",
      "\u0626": "y",
      "\u0628": "b",
      "\u062A": "t",
      "\u062B": "th",
      "\u062C": "j",
      "\u062D": "h",
      "\u062E": "kh",
      "\u062F": "d",
      "\u0630": "dh",
      "\u0631": "r",
      "\u0632": "z",
      "\u0633": "s",
      "\u0634": "sh",
      "\u0635": "s",
      "\u0636": "d",
      "\u0637": "t",
      "\u0638": "z",
      "\u0639": "a",
      "\u063A": "gh",
      "\u0641": "f",
      "\u0642": "q",
      "\u0643": "k",
      "\u0644": "l",
      "\u0645": "m",
      "\u0646": "n",
      "\u0647": "h",
      "\u0648": "w",
      "\u064A": "y",
      "\u0649": "a",
      "\u0629": "h",
      "\u067E": "p",
      "\u06A4": "v",
      "\u06AF": "g",
      "\u0686": "ch",
      "\u0698": "zh",
      "\u0660": "0",
      "\u0661": "1",
      "\u0662": "2",
      "\u0663": "3",
      "\u0664": "4",
      "\u0665": "5",
      "\u0666": "6",
      "\u0667": "7",
      "\u0668": "8",
      "\u0669": "9",
    };

    return String(value || "")
      .normalize("NFKD")
      .replace(/[\u064B-\u065F\u0610-\u061A\u06D6-\u06ED]/g, "")
      .split("")
      .map((char) => {
        if (charMap[char] !== undefined) {
          return charMap[char];
        }
        if (/[a-z0-9]/i.test(char)) {
          return char;
        }
        return " ";
      })
      .join("");
  }

  function renderError(message) {
    articleContainer.innerHTML = `<div class="detail-error">${message}</div>`;
  }

  function formatDate(value) {
    if (!value) {
      return "تاريخ غير متوفر";
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
      return value;
    }

    return new Intl.DateTimeFormat(window.__blogeGetLang && window.__blogeGetLang() === "en" ? "en" : "ar", {
      year: "numeric",
      month: "long",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    }).format(date);
  }

  function sanitizeBody(html) {
    const wrapper = document.createElement("div");
    wrapper.innerHTML = html;

    wrapper.querySelectorAll("script, iframe, object, embed, style").forEach((el) => {
      el.remove();
    });

    return wrapper.innerHTML;
  }

  function stripHtml(value) {
    const holder = document.createElement("div");
    holder.innerHTML = value || "";
    return holder.textContent || holder.innerText || "";
  }

  function truncateText(text, maxLength) {
    if (!text || text.length <= maxLength) {
      return text;
    }
    return `${text.slice(0, maxLength).trim()}...`;
  }

  function buildIsoDateTime(value) {
    const text = String(value || "").trim();
    if (!text) {
      return "";
    }

    const directDate = new Date(text);
    if (!Number.isNaN(directDate.getTime())) {
      return directDate.toISOString();
    }

    const match = text.match(/(\d{4})-(\d{2})-(\d{2})/);
    if (!match) {
      return "";
    }

    return `${match[1]}-${match[2]}-${match[3]}T00:00:00`;
  }
});
