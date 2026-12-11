const API_KEY =
  "40035caa5ef1ae99446c24c36b87e6cefc28a994fcadfa196b5f059c5857f7c5";
const API_BASE_URL = "https://api.hayachoout.space/get";

document.addEventListener("DOMContentLoaded", () => {
  if (window.__blogeRegisterLangRefresh) window.__blogeRegisterLangRefresh(function () { if (typeof fetchMatches === "function") fetchMatches(0); if (typeof fetchLatestNews === "function") fetchLatestNews(); if (typeof fetchLeagues === "function") fetchLeagues(); });
  const bloggerBridge = window.BlogeBlogger || null;
  if (
    bloggerBridge &&
    typeof bloggerBridge.isHomeRoute === "function" &&
    !bloggerBridge.isHomeRoute()
  ) {
    return;
  }

  const buttons = document.querySelectorAll(".filter-btn");
  const matchesContainer = document.getElementById("matches-container");
  const newsContainer = document.getElementById("latest-news-container");
  const leaguesContainer = document.getElementById("leagues-container");

  if (!matchesContainer || !newsContainer || !leaguesContainer || !buttons.length) {
    return;
  }

  let leaguesLoadedFromApi = false;
  let currentMatches = [];

  initLeagueScrollNavigation();
  window.showLoaderBySelector = showLoaderBySelector;
  window.hideLoaderBySelector = hideLoaderBySelector;

  fetchMatches(0);
  fetchLatestNews();
  fetchLeagues();

  buttons.forEach((btn) => {
    btn.addEventListener("click", (event) => {
      buttons.forEach((b) => b.classList.remove("active"));
      event.target.classList.add("active");

      const offset = Number.parseInt(event.target.getAttribute("data-offset"), 10);
      fetchMatches(Number.isNaN(offset) ? 0 : offset);
    });
  });

  function initLeagueScrollNavigation() {
    if (!leaguesContainer) {
      return;
    }

    leaguesContainer.addEventListener("click", (event) => {
      const link = event.target.closest("a[data-league-name]");
      if (!link) {
        return;
      }

      event.preventDefault();

      const leagueName = link.dataset.leagueName || "";
      const leagueId = link.dataset.leagueId || "";
      const nearest = findClosestMatchInCurrentPage(leagueName, leagueId);

      if (!nearest) {
        return;
      }

      const selector =
        nearest.id !== null && nearest.id !== undefined
          ? `.match-card[data-match-id="${CSS.escape(String(nearest.id))}"]`
          : `.match-card[data-match-index="${nearest.index}"]`;
      const card = matchesContainer.querySelector(selector);

      if (!card) {
        return;
      }

      card.scrollIntoView({
        behavior: "smooth",
        block: "center",
      });

      card.classList.remove("league-nearest-highlight");
      void card.offsetWidth;
      card.classList.add("league-nearest-highlight");
      setTimeout(() => {
        card.classList.remove("league-nearest-highlight");
      }, 1600);
    });
  }

  function showLoaderBySelector(selectorOrElement, variant = "default") {
    const target = getTargetElement(selectorOrElement);
    if (!target) {
      return;
    }

    target.classList.add("is-loading");
    target.setAttribute("aria-busy", "true");
    target.innerHTML = createLoaderMarkup(variant);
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

  function createLoaderMarkup(variant) {
    if (variant === "matches") {
      return `
        <div class="ui-loader ui-loader-matches" role="status" aria-label="Loading matches">
          ${createRepeatedSkeleton(
        4,
        () => `
              <div class="skeleton-match-card" aria-hidden="true">
                <span class="skeleton-block skeleton-team"></span>
                <span class="skeleton-block skeleton-score"></span>
                <span class="skeleton-block skeleton-team"></span>
              </div>
            `
      )}
        </div>
      `;
    }

    if (variant === "news") {
      return `
        <div class="ui-loader ui-loader-news" role="status" aria-label="Loading news">
          <div class="skeleton-news-grid">
            ${createRepeatedSkeleton(
        4,
        () => `
                <article class="skeleton-news-card" aria-hidden="true">
                  <span class="skeleton-block skeleton-news-image"></span>
                  <span class="skeleton-block skeleton-news-title"></span>
                  <span class="skeleton-block skeleton-news-title short"></span>
                </article>
              `
      )}
          </div>
        </div>
      `;
    }

    if (variant === "leagues") {
      return createRepeatedSkeleton(
        8,
        () => `
          <li class="league-skeleton-item" aria-hidden="true">
            <span class="league-skeleton-link">
              <span class="skeleton-block skeleton-league-logo"></span>
              <span class="skeleton-block skeleton-league-name"></span>
            </span>
          </li>
        `
      );
    }

    return '<div class="loading">Loading...</div>';
  }

  function createRepeatedSkeleton(count, template) {
    return Array.from({ length: count }, (_, index) => template(index)).join("");
  }

  async function fetchMatches(daysOffset) {
    showLoaderBySelector(matchesContainer, "matches");

    try {
      const dateStr = getDateString(daysOffset);
      const url = `${API_BASE_URL}?action=matches&date=${dateStr}&api_key=${API_KEY}`;
      const response = await fetch(url, {
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        throw new Error("فشل في جلب بيانات المباريات");
      }

      const data = await response.json();
      if (data.status === "success" && Array.isArray(data.data) && data.data.length > 0) {
        const mappedMatches = data.data.map((match, index) => ({
          ...match,
          _queryDate: dateStr,
          _index: index,
        }));
        currentMatches = sortMatchesByPriority(mappedMatches);
        renderMatches(currentMatches);
        if (!leaguesLoadedFromApi) {
          renderLeaguesFromMatches(currentMatches);
        }
        hideLoaderBySelector(matchesContainer);
      } else {
        currentMatches = [];
        matchesContainer.innerHTML = `<div class="no-matches">${typeof __rf === "function" ? __rf({ s: "لا توجد مباريات في هذا اليوم" }, "s") : "لا توجد مباريات في هذا اليوم"} (${dateStr})</div>`;
        hideLoaderBySelector(matchesContainer);
      }
    } catch (error) {
      console.error("Error fetching matches:", error);
      currentMatches = [];
      matchesContainer.innerHTML =
        '<div class="no-matches">حدث خطأ في جلب المباريات. يرجى التحقق من الـ API.</div>';
      hideLoaderBySelector(matchesContainer);
    }
  }

  function renderMatches(matches) {
    matchesContainer.innerHTML = "";

    matches.forEach((match, index) => {
      const card = document.createElement("div");
      card.className = "match-card match-card-link match-card-enter";
      card.style.animationDelay = `${index * 0.08}s`;
      card.tabIndex = 0;
      card.setAttribute("role", "link");
      card.dataset.matchIndex = String(index);
      if (match.id !== undefined && match.id !== null) {
        card.dataset.matchId = String(match.id);
      }

      const leagueName = __rf(match, "league_name") || (match.match_details ? __rf(match.match_details, "league_name") : "") || "";
      const leagueId = match.league_id ?? match.leagueId ?? "";
      card.dataset.leagueName = normalizeLeagueName(leagueName);
      if (leagueId !== "") {
        card.dataset.leagueId = String(leagueId);
      }

      let statusBadge = "";
      let timeText = formatMatchTime(match.details_match_time || match.match_time || "");

      const status = (match.match_status || match.status || "").toLowerCase();
      const resolvedScore = getResolvedScore(match);
      const homeScore = resolvedScore.home ?? "-";
      const awayScore = resolvedScore.away ?? "-";
      const hasNonZeroScore =
        (resolvedScore.home !== null && resolvedScore.home > 0) ||
        (resolvedScore.away !== null && resolvedScore.away > 0);
      const isLiveStatus = isLiveMatchStatus(status);
      const isFinishedStatus =
        status.includes("finished") ||
        status.includes("انتهت") ||
        status === "ft" ||
        status === "aet" ||
        status === "pen";

      const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;
      const __leftScore = __isRtl ? awayScore : homeScore;
      const __rightScore = __isRtl ? homeScore : awayScore;

      if (isLiveStatus) {
        statusBadge = '<div class="match-badge live">' + (typeof __rf === "function" ? __rf({ s: "جارية الآن" }, "s") : "جارية الآن") + '</div>';
        timeText = `<span class="score-live" dir="ltr">${__leftScore} - ${__rightScore}</span>`;
      } else if (isFinishedStatus || hasNonZeroScore) {
        statusBadge = '<div class="match-badge finished">' + (typeof __rf === "function" ? __rf({ s: "انتهت" }, "s") : "انتهت") + '</div>';
        timeText = `<span class="score-wrap" dir="ltr"><span class="score">${__leftScore}</span> - <span class="score">${__rightScore}</span></span>`;
      } else if (
        status.includes("postponed") ||
        status.includes("تأجلت") ||
        status.includes("cancel") ||
        status === "pst"
      ) {
        statusBadge = '<div class="match-badge postponed">' + (typeof __rf === "function" ? __rf({ s: "تأجلت" }, "s") : "تأجلت") + '</div>';
      } else if (status.includes("sched")) {
        statusBadge = '<div class="match-badge not-started">' + (typeof __rf === "function" ? __rf({ s: "لم تبدأ بعد" }, "s") : "لم تبدأ بعد") + '</div>';
      } else {
        statusBadge = '<div class="match-badge not-started">' + (typeof __rf === "function" ? __rf({ s: "مجدولة" }, "s") : "مجدولة") + '</div>';
      }

      card.innerHTML = `
        <div class="team team-right">
          <img src="${match.home_logo || "https://via.placeholder.com/60"}" alt="${__rf(match, "home_team")}" class="team-img" onerror="this.src='https://via.placeholder.com/60'">
          <span class="team-name">${__rf(match, "home_team")}</span>
        </div>

        <div class="match-center">
          <div class="match-time">${timeText}</div>
          ${statusBadge}
        </div>

        <div class="team team-left">
          <span class="team-name">${__rf(match, "away_team")}</span>
          <img src="${match.away_logo || "https://via.placeholder.com/60"}" alt="${__rf(match, "away_team")}" class="team-img" onerror="this.src='https://via.placeholder.com/60'">
        </div>

        <div class="match-hover-overlay" aria-hidden="true">
          <span class="match-play-button"></span>
        </div>
      `;

      const detailsUrl = buildMatchDetailsUrl(match);

      card.addEventListener("click", () => {
        if (detailsUrl === "#") {
          return;
        }
        window.location.href = detailsUrl;
      });

      card.addEventListener("keydown", (event) => {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          if (detailsUrl === "#") {
            return;
          }
          window.location.href = detailsUrl;
        }
      });

      const removeEntryAnimation = (event) => {
        if (event.animationName !== "slideUpFade") {
          return;
        }
        card.classList.remove("match-card-enter");
        card.style.animationDelay = "0s";
        card.removeEventListener("animationend", removeEntryAnimation);
      };
      card.addEventListener("animationend", removeEntryAnimation);

      matchesContainer.appendChild(card);
    });
  }

  function buildMatchDetailsUrl(match) {
    const hasId =
      match &&
      match.id !== undefined &&
      match.id !== null &&
      String(match.id).trim() !== "";

    if (!hasId) {
      return "#";
    }

    const slugSeed = `${match.home_team || ""} vs ${match.away_team || ""}`.trim();
    const slug =
      slugifyForUrl(slugSeed) ||
      slugifyForUrl(match.league_name || match.match_details?.league_name || "") ||
      `match-${String(match.id).trim()}`;
    const detailParams = {
      slug,
      id: String(match.id).trim(),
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

  function buildNewsDetailsUrl(newsItem) {
    const hasId =
      newsItem &&
      newsItem.id !== undefined &&
      newsItem.id !== null &&
      String(newsItem.id).trim() !== "";

    if (!hasId) {
      return "#";
    }

    const slug =
      slugifyForUrl(newsItem.title || newsItem.title_en || "") ||
      slugifyForUrl(stripHtml(newsItem.body || newsItem.body_en || "")) ||
      `news-${String(newsItem.id).trim()}`;
    const detailParams = {
      slug,
      id: String(newsItem.id).trim(),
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

  function slugifyForUrl(value) {
    const normalized = transliterateToLatin(value)
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/-+/g, "-")
      .replace(/^-|-$/g, "");

    return normalized;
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

  async function fetchLatestNews() {
    if (!newsContainer) {
      return;
    }

    showLoaderBySelector(newsContainer, "news");

    try {
      const url = `${API_BASE_URL}?action=news&limit=8&api_key=${API_KEY}`;
      const response = await fetch(url, {
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        throw new Error("فشل في جلب الأخبار");
      }

      const data = await response.json();
      if (data.status === "success" && Array.isArray(data.data) && data.data.length) {
        renderLatestNews(data.data.slice(0, 8));
        hideLoaderBySelector(newsContainer);
      } else {
        newsContainer.innerHTML = '<div class="no-matches">لا توجد أخبار متاحة حالياً.</div>';
        hideLoaderBySelector(newsContainer);
      }
    } catch (error) {
      console.error("Error fetching latest news:", error);
      newsContainer.innerHTML = '<div class="no-matches">حدث خطأ أثناء جلب الأخبار.</div>';
      hideLoaderBySelector(newsContainer);
    }
  }

  async function fetchLeagues() {
    if (!leaguesContainer) {
      return;
    }

    showLoaderBySelector(leaguesContainer, "leagues");

    try {
      const url = `${API_BASE_URL}?action=leagues&api_key=${API_KEY}`;
      const response = await fetch(url, {
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        throw new Error("فشل في جلب الدوريات");
      }

      const data = await response.json();
      if (data.status === "success" && Array.isArray(data.data) && data.data.length) {
        leaguesLoadedFromApi = true;
        renderLeagues(data.data);
        hideLoaderBySelector(leaguesContainer);
      } else {
        leaguesContainer.innerHTML = '<li><a href="#"><span>لا توجد دوريات متاحة</span></a></li>';
        hideLoaderBySelector(leaguesContainer);
      }
    } catch (error) {
      console.error("Error fetching leagues:", error);
      leaguesContainer.innerHTML = '<li><a href="#"><span>تعذر جلب الدوريات الآن</span></a></li>';
      hideLoaderBySelector(leaguesContainer);
    }
  }

  function renderLeagues(leagues) {
    if (!leaguesContainer) {
      return;
    }

    const activeLeagues = leagues.filter((league) => Number(league.is_active) !== 0);
    const list = (activeLeagues.length ? activeLeagues : leagues).slice(0, 13);

    leaguesContainer.innerHTML = "";

    list.forEach((league) => {
      const name = __rf(league, "name") || "دوري";
      const logo =
        league.logo_url || league.league_logo || "https://via.placeholder.com/24?text=L";
      const leagueId = league.id ?? league.league_id ?? "";

      const item = document.createElement("li");
      const link = document.createElement("a");
      link.href = "#";
      link.title = name;
      link.dataset.leagueName = String(name);
      if (leagueId !== "") {
        link.dataset.leagueId = String(leagueId);
      }

      const img = document.createElement("img");
      img.className = "league-logo";
      img.src = logo;
      img.alt = name;
      img.loading = "lazy";
      img.onerror = () => {
        img.src = "https://via.placeholder.com/24?text=L";
      };

      const text = document.createElement("span");
      text.textContent = name;

      link.appendChild(img);
      link.appendChild(text);
      item.appendChild(link);
      leaguesContainer.appendChild(item);
    });
  }

  function renderLeaguesFromMatches(matches) {
    if (!leaguesContainer || !Array.isArray(matches) || !matches.length) {
      return;
    }

    const uniqueLeagues = [];
    const seen = new Set();

    matches.forEach((match) => {
      const name = String(__rf(match, "league_name") || "").trim();
      if (!name || seen.has(name)) {
        return;
      }

      seen.add(name);
      uniqueLeagues.push({
        id: match.league_id || "",
        name_ar: name,
        logo_url: match.league_logo || "",
        is_active: 1,
      });
    });

    if (uniqueLeagues.length) {
      renderLeagues(uniqueLeagues);
    }
  }

  function findClosestMatchInCurrentPage(leagueName, leagueId) {
    if (!Array.isArray(currentMatches) || !currentMatches.length) {
      return null;
    }

    const now = Date.now();
    const targetName = normalizeLeagueName(leagueName);

    const candidates = currentMatches
      .map((match, index) => ({ ...match, _index: index }))
      .filter((match) => {
        const matchLeagueId = match.league_id ?? match.leagueId ?? "";
        if (leagueId && matchLeagueId && String(leagueId) === String(matchLeagueId)) {
          return true;
        }

        const matchName = normalizeLeagueName(
          match.league_name || match.match_details?.league_name || ""
        );
        return (
          matchName === targetName ||
          matchName.includes(targetName) ||
          targetName.includes(matchName)
        );
      });

    if (!candidates.length) {
      return null;
    }

    let best = candidates[0];
    let bestScore = calculateMatchScore(best, now);

    for (let i = 1; i < candidates.length; i += 1) {
      const score = calculateMatchScore(candidates[i], now);
      if (score < bestScore) {
        best = candidates[i];
        bestScore = score;
      }
    }

    return { id: best.id, index: best._index };
  }

  function calculateMatchScore(match, nowMs) {
    const status = String(match.match_status || match.status || "").toLowerCase();
    if (isLiveMatchStatus(status)) {
      return -1000;
    }

    const dateTime = getMatchDateTime(match);
    if (dateTime) {
      return Math.abs(dateTime.getTime() - nowMs);
    }

    return 1_000_000_000 + (match._index || 0);
  }

  function sortMatchesByPriority(matches) {
    return [...matches].sort((a, b) => {
      const aLive = isLiveMatchStatus(a.match_status || a.status || "");
      const bLive = isLiveMatchStatus(b.match_status || b.status || "");

      if (aLive !== bLive) {
        return aLive ? -1 : 1;
      }

      return (a._index ?? 0) - (b._index ?? 0);
    });
  }

  function isLiveMatchStatus(statusValue) {
    const status = String(statusValue || "").toLowerCase();
    return (
      status.includes("live") ||
      status.includes("playing") ||
      status.includes("progress") ||
      status.includes("1h") ||
      status.includes("2h") ||
      status.includes("ht") ||
      status.includes("et") ||
      status.includes("جارية")
    );
  }

  function getMatchDateTime(match) {
    const rawTime = String(match.details_match_time || match.match_time || "").trim();
    const matchTime = rawTime.match(/(\d{1,2}):(\d{2})/);
    if (!matchTime) {
      return null;
    }

    const hour = Number.parseInt(matchTime[1], 10);
    const minute = Number.parseInt(matchTime[2], 10);
    if (Number.isNaN(hour) || Number.isNaN(minute)) {
      return null;
    }

    const datePart = String(match.match_date || match._queryDate || getDateString(0)).slice(0, 10);
    if (!datePart) {
      return null;
    }

    const hh = String(hour).padStart(2, "0");
    const mm = String(minute).padStart(2, "0");
    const candidate = new Date(`${datePart}T${hh}:${mm}:00`);

    return Number.isNaN(candidate.getTime()) ? null : candidate;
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

  function normalizeLeagueName(value) {
    return String(value || "")
      .toLowerCase()
      .replace(/[\u064B-\u065F\u0610-\u061A\u06D6-\u06ED]/g, "")
      .replace(/\s+/g, " ")
      .trim();
  }

  function renderLatestNews(newsItems) {
    newsContainer.innerHTML = "";

    newsItems.forEach((item) => {
      const card = document.createElement("article");
      card.className = "news-card";

      const title = __rf(item, "title") || "خبر رياضي";
      const imageUrl = item.image || "https://via.placeholder.com/420x260?text=News";
      const summary = stripHtml(__rf(item, "body") || "").trim();
      const text = truncate(summary || title, 70);
      const href = buildNewsDetailsUrl(item);

      card.innerHTML = `
        <a href="${href}" class="news-card-link">
          <img src="${imageUrl}" alt="${title}" loading="lazy" class="news-card-image" onerror="this.src='https://via.placeholder.com/420x260?text=News'">
          <div class="news-card-content">
            <h3 class="news-card-title">${text}</h3>
          </div>
        </a>
      `;

      newsContainer.appendChild(card);
    });
  }

  function getDateString(daysOffset) {
    const date = new Date();
    date.setDate(date.getDate() + daysOffset);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
  }

  function stripHtml(value) {
    const holder = document.createElement("div");
    holder.innerHTML = value || "";
    return holder.textContent || holder.innerText || "";
  }

  function truncate(text, maxLength) {
    if (!text || text.length <= maxLength) {
      return text;
    }
    return `${text.slice(0, maxLength).trim()}...`;
  }

  function formatMatchTime(value) {
    const text = String(value || "").trim();
    if (!text) {
      return "";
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
});
