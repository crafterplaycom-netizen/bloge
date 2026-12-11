const API_KEY =
  "40035caa5ef1ae99446c24c36b87e6cefc28a994fcadfa196b5f059c5857f7c5";
const API_BASE_URL = "https://api.hayachoout.space/get";

document.addEventListener("DOMContentLoaded", () => {
  if (window.__blogeRegisterLangRefresh) window.__blogeRegisterLangRefresh(function () { if (typeof loadMatchDetails === "function" && typeof matchId !== "undefined" && matchId) loadMatchDetails(matchId); });
  const bloggerBridge = window.BlogeBlogger || null;
  if (
    bloggerBridge &&
    typeof bloggerBridge.isMatchDetailRoute === "function" &&
    !bloggerBridge.isMatchDetailRoute()
  ) {
    return;
  }

  const heroContainer = document.getElementById("match-hero");
  const broadcastContainer = document.getElementById("broadcast-container");
  const articleTitle = document.getElementById("article-title");
  const articleContent = document.getElementById("article-content");

  if (!heroContainer || !broadcastContainer || !articleTitle || !articleContent) {
    return;
  }

  const params = new URLSearchParams(window.location.search);
  const matchId = params.get("id");
  const requestedSlug = normalizeSlug(params.get("slug"));

  if (!matchId) {
    renderError("لم يتم العثور على معرف المباراة.");
    return;
  }

  loadMatchDetails(matchId);

  function showLoaderBySelector(selectorOrElement, variant = "default") {
    const target = getTargetElement(selectorOrElement);
    if (!target) {
      return;
    }

    target.classList.add("is-loading");
    target.setAttribute("aria-busy", "true");
    target.innerHTML = createDetailLoaderMarkup(variant);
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

  function createDetailLoaderMarkup(variant) {
    if (variant === "match-hero") {
      return `
        <div class="ui-loader ui-loader-detail-hero" role="status" aria-label="Loading match hero">
          <div class="detail-skeleton-hero">
            <div class="detail-skeleton-team">
              <span class="skeleton-block detail-skeleton-logo"></span>
              <span class="skeleton-block detail-skeleton-team-name"></span>
            </div>
            <span class="skeleton-block detail-skeleton-vs"></span>
            <div class="detail-skeleton-team">
              <span class="skeleton-block detail-skeleton-logo"></span>
              <span class="skeleton-block detail-skeleton-team-name"></span>
            </div>
          </div>
        </div>
      `;
    }

    if (variant === "match-broadcast") {
      return `
        <div class="ui-loader ui-loader-detail-broadcast" role="status" aria-label="Loading live stream">
          <span class="skeleton-block detail-skeleton-screen"></span>
          <span class="skeleton-block detail-skeleton-line"></span>
          <span class="skeleton-block detail-skeleton-line short"></span>
        </div>
      `;
    }

    if (variant === "match-content") {
      return `
        <div class="ui-loader ui-loader-detail-content" role="status" aria-label="Loading match content">
          <span class="skeleton-block detail-skeleton-line"></span>
          <span class="skeleton-block detail-skeleton-line"></span>
          <span class="skeleton-block detail-skeleton-line"></span>
          <span class="skeleton-block detail-skeleton-line short"></span>
          <div class="detail-skeleton-table">
            <span class="skeleton-block detail-skeleton-row"></span>
            <span class="skeleton-block detail-skeleton-row"></span>
            <span class="skeleton-block detail-skeleton-row"></span>
            <span class="skeleton-block detail-skeleton-row"></span>
          </div>
        </div>
      `;
    }

    return '<div class="detail-loading">Loading...</div>';
  }

  async function loadMatchDetails(id) {
    showLoaderBySelector(heroContainer, "match-hero");
    showLoaderBySelector(broadcastContainer, "match-broadcast");
    showLoaderBySelector(articleContent, "match-content");

    try {
      const response = await fetch(
        `${API_BASE_URL}?action=match&id=${id}&api_key=${API_KEY}`,
        {
          headers: {
            Accept: "application/json",
          },
        }
      );

      if (!response.ok) {
        throw new Error("تعذر جلب تفاصيل المباراة");
      }

      const payload = await response.json();

      if (payload.status !== "success" || !payload.data) {
        throw new Error("بيانات المباراة غير متوفرة");
      }

      const match = payload.data;
      const seoSlug = requestedSlug || buildMatchSlug(match, id);
      applySeoMetadata(match, id, seoSlug);
      syncCanonicalAddress(id, seoSlug);
      const liveData = shouldFetchLiveStream(match)
        ? await fetchLiveStream(id)
        : null;

      renderHero(match);
      renderBroadcast(match, liveData);
      renderContent(match);
      hideLoaderBySelector(heroContainer);
      hideLoaderBySelector(broadcastContainer);
      hideLoaderBySelector(articleContent);
    } catch (error) {
      console.error(error);
      hideLoaderBySelector(heroContainer);
      hideLoaderBySelector(broadcastContainer);
      hideLoaderBySelector(articleContent);
      renderError("حدث خطأ أثناء تحميل صفحة المباراة.");
    }
  }

  async function fetchLiveStream(id) {
    try {
      const response = await fetch(
        `${API_BASE_URL}?action=live_stream&id=${id}&api_key=${API_KEY}`,
        {
          headers: {
            Accept: "application/json",
          },
        }
      );

      if (!response.ok) {
        return null;
      }

      const payload = await response.json();
      return payload.status === "success" ? payload : null;
    } catch (error) {
      console.error("Live stream unavailable:", error);
      return null;
    }
  }

  function renderHero(match) {
    const centerDisplay = getHeroCenterDisplay(match);
    const centerMarkup = centerDisplay.isScore
      ? `<span class="hero-score-value" dir="ltr">${centerDisplay.primary}</span>`
      : `<span>${centerDisplay.primary}</span>`;

    heroContainer.innerHTML = `
      <div class="match-hero-stage">
        <div class="hero-teams">
          <div class="hero-team hero-team-home">
            <img src="${match.home_logo || "https://via.placeholder.com/90"}" alt="${__rf(match, "home_team")}" width="98" height="98" decoding="async" onerror="this.src='https://via.placeholder.com/90'">
            <h2>${__rf(match, "home_team") || "Home Team"}</h2>
          </div>

          <div class="hero-versus">
            ${centerMarkup}
          </div>

          <div class="hero-team hero-team-away">
            <img src="${match.away_logo || "https://via.placeholder.com/90"}" alt="${__rf(match, "away_team")}" width="98" height="98" decoding="async" onerror="this.src='https://via.placeholder.com/90'">
            <h2>${__rf(match, "away_team") || "Away Team"}</h2>
          </div>
        </div>
      </div>
    `;
  }

  function renderBroadcast(match, liveData) {
    const iframe =
      liveData?.iframe || liveData?.data?.iframe || liveData?.data?.live_iframe || match.live_iframe;

    if (iframe) {
      broadcastContainer.innerHTML = `
        <div class="broadcast-frame">
          ${iframe}
        </div>
      `;
      return;
    }

    broadcastContainer.innerHTML = `
      <div class="broadcast-placeholder">
        <div class="broadcast-monitor" aria-hidden="true">
          <svg viewBox="0 0 1024 1024" class="broadcast-monitor-svg" xmlns="http://www.w3.org/2000/svg" fill="none">
            <path d="M892.9 145.2H130.1c-33.5 0-60.7 27.2-60.7 60.7v503.4c0 33.4 27.2 60.7 60.7 60.7h762.8c33.5 0 60.7-27.2 60.7-60.7V205.8c0-33.4-27.3-60.6-60.7-60.6z m8.7 564.1c0 4.8-3.9 8.7-8.7 8.7H130.1c-4.8 0-8.7-3.9-8.7-8.7V205.8c0-4.8 3.9-8.7 8.7-8.7h762.8c4.8 0 8.7 3.9 8.7 8.7v503.5zM719.3 823.9h-416c-14.4 0-26 11.6-26 26s11.6 26 26 26h416.1c14.4 0 26-11.6 26-26s-11.7-26-26.1-26z m-83.2-384.8l-173.4-104c-8-4.8-18-4.9-26.2-0.3-8.1 4.6-13.2 13.3-13.2 22.6v208c0 9.4 5 18 13.2 22.6 4 2.3 8.4 3.4 12.8 3.4 4.6 0 9.3-1.3 13.4-3.7l173.4-104c7.8-4.7 12.6-13.2 12.6-22.3 0-9.1-4.8-17.6-12.6-22.3z" fill="currentColor"></path>
          </svg>
        </div>
        <p>البث المباشر سيتوفر عند بداية المباراة</p>
      </div>
    `;
  }

  function renderContent(match) {
    const details = match.match_details || {};
    const leagueName = __rf(details, "league_name") || __rf(match, "league_name") || "---";
    const stadium =
      __rf(details, "stadium") || __rf(details, "stadium_name") || __rf(match, "stadium_name") || "---";
    const matchTime = formatMatchTime(
      details.details_match_time ||
      details.match_time ||
      match.details_match_time ||
      match.match_time ||
      "---"
    );
    const matchDate = formatDate(details.match_date || match.match_date);
    const referees = extractReferees(match);
    const refereeText = (function () { if (!referees.length) return "---"; var raw = referees[0] || ""; var parts = raw.split(/[،,]/); var first = parts[0].trim(); first = first.replace(/^(main\s+referee|referee|match\s+official|حكم\s*(الساحة|ساحة)?)[:\s-]*/i, "").trim(); return first || "---"; })();
    const channels = extractChannels(match);
    const channelsText = channels.length ? channels.join("، ") : "---";
    const score = getResolvedScore(match);
    const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;
    const scoreLine = `${__rf(match, "home_team")} <span class="match-score-ltr" dir="ltr">${__isRtl ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl ? (score.home ?? "-") : (score.away ?? "-")}</span> ${__rf(match, "away_team")}`;
    const primaryChannel = channels.length ? channels[0] : "---";
    const lang = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() : "ar";
    const tableRows = [
      { label: lang === "en" ? "League" : "البطولة", value: leagueName },
      { label: lang === "en" ? "Channel" : "اسم القناة", value: primaryChannel },
      { label: lang === "en" ? "Match Date" : "تاريخ المباراة", value: matchDate },
      { label: lang === "en" ? "Kickoff Time" : "توقيت المباراة", value: matchTime },
      { label: lang === "en" ? "Referee" : "الحكم", value: refereeText },
      { label: lang === "en" ? "Stadium" : "الملعب", value: stadium },
      { label: lang === "en" ? "Result" : "نتيجة المباراة", value: scoreLine },
    ];

    articleTitle.textContent = lang === "en" ? `Watch ${__rf(match, "home_team")} vs ${__rf(match, "away_team")} Live Stream` : `مشاهدة مباراة ${match.home_team} و ${match.away_team} بث مباشر`;

    articleContent.innerHTML = `
      ${lang === "en" ? `
      <p>
        All eyes are on the upcoming clash between ${__rf(match, "home_team")} and ${__rf(match, "away_team")} in the ${leagueName} competitions.
        The match will be held at ${stadium}, with kickoff scheduled for ${matchTime} on ${matchDate}.
      </p>
      <p>
        Regarding organizational details, the available data indicates that the match will be officiated by ${refereeText}.
        As for TV broadcasting, the currently available channels are ${channelsText}. This content is built based on the API details.
      </p>
      <p>
        On this page, you will find a dedicated space for the live stream once available, along with a quick summary of the match.
      </p>
      <div class="match-facts-box">
        <div class="match-facts-title">Match Card: ${__rf(match, "home_team")} vs ${__rf(match, "away_team")}</div>
      ` : `
      <p>
        تتجه الأنظار إلى مواجهة تجمع بين ${match.home_team} و ${match.away_team} ضمن منافسات ${leagueName}، في لقاء
        ينتظر أن يحظى باهتمام كبير من المتابعين. تقام المباراة على ملعب ${stadium}، بينما حدد موعد الانطلاق عند
        ${matchTime} يوم ${matchDate}.
      </p>
      <p>
        على مستوى التفاصيل التنظيمية، تشير البيانات المتوفرة إلى أن إدارة اللقاء ستكون بقيادة ${refereeText}.
        أما بخصوص النقل التلفزيوني، فالقنوات المتاحة حاليًا هي ${channelsText}. تم بناء هذا المحتوى اعتمادًا على
        تفاصيل المباراة القادمة من الـ API حتى تكون الصفحة مرتبطة مباشرة ببيانات اللقاء نفسه.
      </p>
      <p>
        ستجد في هذه الصفحة مساحة مخصصة للبث المباشر متى توفر الإطار الخاص به، إلى جانب ملخص معلوماتي سريع يساعد
        الزائر على معرفة أبرز عناصر المباراة دون تشتيت. وإذا لم يكن البث متاحًا بعد، تبقى معلومات الموعد والملعب
        والقنوات والحكم جاهزة للعرض بشكل واضح ومتناسق مع تصميم الموقع.
      </p>
      <div class="match-facts-box">
        <div class="match-facts-title">بطاقة المباراة ${match.home_team} Vs ${match.away_team}</div>
      `}
        <div class="match-facts-table-wrap">
          <table class="match-facts-table">
            <tbody>
              ${tableRows
        .map(
          (row) => `
                    <tr>
                      <th>${row.label}</th>
                      <td>${row.value}</td>
                    </tr>
                  `
        )
        .join("")}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  function applySeoMetadata(match, id, slug) {
    const details = match.match_details || {};
    const homeTeam = String(__rf(match, "home_team") || "الفريق الأول").trim();
    const awayTeam = String(__rf(match, "away_team") || "الفريق الثاني").trim();
    const leagueName = String(__rf(details, "league_name") || __rf(match, "league_name") || "أهم الدوريات").trim();
    const stadiumName = String(
      details.stadium || details.stadium_name || match.stadium_name || ""
    ).trim();
    const readableTime = formatMatchTime(
      details.details_match_time ||
      details.match_time ||
      match.details_match_time ||
      match.match_time ||
      ""
    );
    const readableDate = formatDate(details.match_date || match.match_date || "");
    const pageTitle = `مشاهدة مباراة ${homeTeam} و ${awayTeam} بث مباشر`;
    const description = `مشاهدة مباراة ${homeTeam} و ${awayTeam} بث مباشر ضمن ${leagueName} بتاريخ ${readableDate} عند ${readableTime}، مع إمكانية متابعة البث المباشر وتفاصيل اللقاء.`;
    const canonicalPath = buildMatchDetailsPath(id, slug);
    const canonicalHref = new URL(canonicalPath, window.location.href).toString();

    document.title = pageTitle;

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
      "@type": "SportsEvent",
      name: `${homeTeam} vs ${awayTeam}`,
      description,
      url: canonicalHref,
      sport: "Soccer",
      inLanguage: "ar",
      homeTeam: {
        "@type": "SportsTeam",
        name: homeTeam,
      },
      awayTeam: {
        "@type": "SportsTeam",
        name: awayTeam,
      },
      organizer: {
        "@type": "Organization",
        name: "موقع رياضي",
      },
    };

    const isoStartDate = buildIsoDateTime(
      details.match_date || match.match_date || "",
      details.details_match_time ||
      details.match_time ||
      match.details_match_time ||
      match.match_time ||
      ""
    );
    if (isoStartDate) {
      schema.startDate = isoStartDate;
    }

    const eventStatus = mapSchemaEventStatus(match.status || match.match_status || "");
    if (eventStatus) {
      schema.eventStatus = eventStatus;
    }

    if (stadiumName) {
      schema.location = {
        "@type": "Place",
        name: stadiumName,
      };
    }

    let structuredDataNode = document.getElementById("match-schema");
    if (!structuredDataNode) {
      structuredDataNode = document.createElement("script");
      structuredDataNode.id = "match-schema";
      structuredDataNode.type = "application/ld+json";
      document.head.appendChild(structuredDataNode);
    }
    structuredDataNode.textContent = JSON.stringify(schema);
  }

  function syncCanonicalAddress(id, slug) {
    const targetUrl = new URL(buildMatchDetailsPath(id, slug), window.location.href);
    const currentUrl = new URL(window.location.href);
    if (targetUrl.pathname !== currentUrl.pathname || targetUrl.search !== currentUrl.search) {
      window.history.replaceState({}, "", `${targetUrl.pathname}${targetUrl.search}`);
    }
  }

  function buildMatchDetailsPath(id, slug) {
    const detailParams = {
      slug: slug || `match-${String(id).trim()}`,
      id: String(id).trim(),
    };

    if (
      window.BlogeBlogger &&
      typeof window.BlogeBlogger.buildDetailUrl === "function"
    ) {
      return window.BlogeBlogger.buildDetailUrl("match", detailParams);
    }

    const params = new URLSearchParams(detailParams);
    return `mtchDetails.html?${params.toString()}`;
  }

  function buildMatchSlug(match, id) {
    const byTeams = slugifyForUrl(`${match.home_team || ""} vs ${match.away_team || ""}`);
    if (byTeams) {
      return byTeams;
    }

    const byLeague = slugifyForUrl(match.league_name || match.match_details?.league_name || "");
    if (byLeague) {
      return `${byLeague}-${String(id).trim()}`;
    }

    return `match-${String(id).trim()}`;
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

  function buildIsoDateTime(dateValue, timeValue) {
    const dateText = String(dateValue || "").trim();
    const dateMatch = dateText.match(/(\d{4})-(\d{2})-(\d{2})/);
    if (!dateMatch) {
      return "";
    }

    let hour = "00";
    let minute = "00";
    const timeMatch = String(timeValue || "").match(/(\d{1,2}):(\d{2})/);
    if (timeMatch) {
      hour = String(Number.parseInt(timeMatch[1], 10)).padStart(2, "0");
      minute = String(Number.parseInt(timeMatch[2], 10)).padStart(2, "0");
    }

    return `${dateMatch[1]}-${dateMatch[2]}-${dateMatch[3]}T${hour}:${minute}:00`;
  }

  function mapSchemaEventStatus(statusValue) {
    const status = String(statusValue || "").toLowerCase();

    if (
      status.includes("live") ||
      status.includes("playing") ||
      status.includes("progress") ||
      status.includes("1h") ||
      status.includes("2h") ||
      status.includes("ht")
    ) {
      return "https://schema.org/EventInProgress";
    }

    if (
      status.includes("finished") ||
      status === "ft" ||
      status === "aet" ||
      status === "pen"
    ) {
      return "https://schema.org/EventCompleted";
    }

    if (status.includes("postponed") || status.includes("cancel") || status === "pst") {
      return "https://schema.org/EventPostponed";
    }

    return "https://schema.org/EventScheduled";
  }

  function renderError(message) {
    heroContainer.innerHTML = `<div class="detail-error">${message}</div>`;
    broadcastContainer.innerHTML = `<div class="detail-error">${message}</div>`;
    articleContent.innerHTML = `<div class="detail-error">${message}</div>`;
  }

  function getHeroCenterDisplay(match) {
    const status = (match.status || match.match_status || "").toLowerCase();
    const score = getResolvedScore(match);
    const hasNonZeroScore =
      (score.home !== null && score.home > 0) || (score.away !== null && score.away > 0);
    const hasDetailedScoreFields = hasDirectScoreFields(match);
    const shouldShowScore =
      status.includes("live") ||
      status.includes("finished") ||
      status.includes("postponed") ||
      status.includes("cancel") ||
      status === "ft" ||
      status === "pst" ||
      status === "aet" ||
      status === "pen" ||
      hasNonZeroScore ||
      hasDetailedScoreFields;

    if (!shouldShowScore) {
      return {
        primary: "VS",
        isScore: false,
      };
    }

    const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;
    return {
      primary: `${__isRtl ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl ? (score.home ?? "-") : (score.away ?? "-")}`,
      isScore: true,
    };
  }

  function shouldFetchLiveStream(match) {
    const status = (match.status || match.match_status || "").toLowerCase();

    return (
      status.includes("live") ||
      status.includes("playing") ||
      status.includes("progress") ||
      status.includes("1h") ||
      status.includes("2h") ||
      status.includes("ht") ||
      status.includes("et")
    );
  }

  function formatDate(dateValue) {
    if (!dateValue) {
      return "تاريخ غير محدد";
    }

    const date = new Date(dateValue);

    if (Number.isNaN(date.getTime())) {
      return dateValue;
    }

    return new Intl.DateTimeFormat(window.__blogeGetLang && window.__blogeGetLang() === "en" ? "en" : "ar", {
      year: "numeric",
      month: "long",
      day: "numeric",
    }).format(date);
  }

  function formatMatchTime(value) {
    const text = String(value || "").trim();
    if (!text) {
      return "غير محدد";
    }

    const match = text.match(/(\d{1,2}):(\d{2})/);
    if (!match) {
      return text;
    }

    const hour = Number.parseInt(match[1], 10);
    if (Number.isNaN(hour)) {
      return text;
    }

    const period = hour >= 12 ? "PM" : "AM";
    return text.replace(
      /(\d{1,2}):(\d{2})(\s*[AaPp][Mm])?/,
      `${match[1]}:${match[2]} ${period}`
    );
  }

  function getResolvedScore(match) {
    const scorePairs = [
      [match?.score_home, match?.score_away],
      [match?.home_score, match?.away_score],
      [match?.match_details?.score_home, match?.match_details?.score_away],
      [match?.match_details?.home_score, match?.match_details?.away_score],
    ]
      .map(([home, away]) => ({
        home: pickScoreNumber(home),
        away: pickScoreNumber(away),
      }))
      .filter((pair) => pair.home !== null && pair.away !== null);

    const nonZeroPair = scorePairs.find((pair) => pair.home > 0 || pair.away > 0);
    if (nonZeroPair) {
      return nonZeroPair;
    }

    if (scorePairs.length) {
      return scorePairs[0];
    }

    return {
      home: pickScoreNumber(
        match?.score_home,
        match?.home_score,
        match?.match_details?.score_home,
        match?.match_details?.home_score
      ),
      away: pickScoreNumber(
        match?.score_away,
        match?.away_score,
        match?.match_details?.score_away,
        match?.match_details?.away_score
      ),
    };
  }

  function hasDirectScoreFields(match) {
    return [match?.score_home, match?.score_away].some(
      (value) => value !== undefined && value !== null && value !== ""
    );
  }

  function pickScoreNumber(...values) {
    for (const value of values) {
      if (value === null || value === undefined || value === "") {
        continue;
      }

      const numeric = Number(value);
      if (Number.isFinite(numeric)) {
        return numeric;
      }
    }

    return null;
  }

  function extractChannels(match) {
    const details = match.match_details || {};
    const channelList = [];

    function pushChannelValue(value) {
      if (!value) {
        return;
      }

      const parsedValue = safeJsonParse(value);

      if (Array.isArray(parsedValue)) {
        parsedValue.forEach(pushChannelValue);
        return;
      }

      if (parsedValue && typeof parsedValue === "object") {
        if (parsedValue.name || parsedValue.channel_name || parsedValue.title) {
          const channelName = String(
            parsedValue.name || parsedValue.channel_name || parsedValue.title || ""
          ).trim();
          const commentatorName = String(
            parsedValue.commentator || parsedValue.commentator_name || ""
          ).trim();

          if (channelName) {
            channelList.push(commentatorName ? `${channelName} - ${commentatorName}` : channelName);
          }
          return;
        }

        Object.entries(parsedValue).forEach(([name, info]) => {
          if (info && typeof info === "object") {
            const nestedName = String(info.name || info.channel_name || name || "").trim();
            const commentatorName = String(
              info.commentator || info.commentator_name || ""
            ).trim();

            if (nestedName) {
              channelList.push(commentatorName ? `${nestedName} - ${commentatorName}` : nestedName);
            }
            return;
          }

          const normalizedName = String(name || "").trim();
          const normalizedInfo = String(info || "").trim();
          if (normalizedName && normalizedInfo) {
            channelList.push(`${normalizedName} - ${normalizedInfo}`);
          } else if (normalizedName) {
            channelList.push(normalizedName);
          } else if (normalizedInfo) {
            channelList.push(normalizedInfo);
          }
        });
        return;
      }

      const normalizedText = String(value).trim();
      if (normalizedText && normalizedText !== "[object Object]") {
        channelList.push(normalizedText);
      }
    }

    pushChannelValue(match.channels_data);
    pushChannelValue(details.channels);
    pushChannelValue(details.channel);
    pushChannelValue(match.channel);

    return [...new Set(channelList.filter(Boolean))];
  }

  function extractReferees(match) {
    const details = match.match_details || {};
    const directValue =
      details.referee ?? match.referee ?? details.referees ?? match.referees ?? null;

    if (!directValue) {
      return [];
    }

    const parsed = safeJsonParse(directValue);

    function formatRefereeEntry(item) {
      if (item === undefined || item === null) {
        return "";
      }

      if (typeof item === "string") {
        return item.trim();
      }

      if (typeof item === "object") {
        const refereeName = String(
          item.name || item.full_name || item.referee_name || item.value || ""
        ).trim();
        const refereeType = String(item.type || item.role || item.position || "").trim();

        if (!refereeName) {
          return "";
        }

        return refereeType ? `${refereeType}: ${refereeName}` : refereeName;
      }

      return String(item).trim();
    }

    if (Array.isArray(parsed)) {
      return parsed.map(formatRefereeEntry).filter(Boolean).slice(0, 3);
    }

    if (parsed && typeof parsed === "object") {
      if (parsed.name || parsed.full_name || parsed.referee_name) {
        return [formatRefereeEntry(parsed)].filter(Boolean);
      }

      return Object.values(parsed).map(formatRefereeEntry).filter(Boolean).slice(0, 3);
    }

    const names = [...String(directValue).matchAll(/"name":"([^"]+)"/g)].map(
      (entry) => entry[1]
    );

    if (names.length) {
      return names.slice(0, 3);
    }

    const plainValue = String(directValue).trim();
    if (!plainValue || plainValue === "[object Object]") {
      return [];
    }

    return [plainValue.slice(0, 80)];
  }

  function safeJsonParse(value) {
    if (!value) {
      return null;
    }

    if (typeof value === "object") {
      return value;
    }

    if (typeof value !== "string") {
      return null;
    }

    try {
      return JSON.parse(value);
    } catch (error) {
      return null;
    }
  }
});
