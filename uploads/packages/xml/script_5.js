(function () {
  var mode = "ar";
  var translations = {
    ar: {
      "Match Schedule": "\u062c\u062f\u0648\u0644 \u0627\u0644\u0645\u0628\u0627\u0631\u064a\u0627\u062a",
      "Latest News": "\u0622\u062e\u0631 \u0627\u0644\u0623\u062e\u0628\u0627\u0631",
      "Top Leagues": "\u0623\u0647\u0645 \u0627\u0644\u062f\u0648\u0631\u064a\u0627\u062a",
      "Toggle theme": "\u062a\u0628\u062f\u064a\u0644 \u0627\u0644\u062b\u064a\u0645",
      "Main menu": "\u0627\u0644\u0642\u0627\u0626\u0645\u0629 \u0627\u0644\u0631\u0626\u064a\u0633\u064a\u0629",
      "Close menu": "\u0625\u063a\u0644\u0627\u0642 \u0627\u0644\u0642\u0627\u0626\u0645\u0629",
      "Loading leagues...": "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u062f\u0648\u0631\u064a\u0627\u062a...",
      "Yesterday": "\u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0627\u0644\u0623\u0645\u0633",
      "Today": "\u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0627\u0644\u064a\u0648\u0645",
      "Tomorrow": "\u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0627\u0644\u063a\u062f",
      "Loading matches...": "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u0645\u0628\u0627\u0631\u064a\u0627\u062a...",
      "Loading news...": "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u0623\u062e\u0628\u0627\u0631...",
      "Loading news": "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u0623\u062e\u0628\u0627\u0631",
      "Loading news details...": "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631...",
      "Loading news article": "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u062e\u0628\u0631",
      "Loading match details...": "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629...",
      "Loading match hero": "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0628\u0637\u0627\u0642\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629",
      "Loading live stream": "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u0628\u062b \u0627\u0644\u0645\u0628\u0627\u0634\u0631",
      "Loading match content": "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0645\u062d\u062a\u0648\u0649 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629",
      "Loading...": "\u062c\u0627\u0631\u064a \u0627\u0644\u062a\u062d\u0645\u064a\u0644...",
      "Ad Space": "\u0645\u0633\u0627\u062d\u0629 \u0625\u0639\u0644\u0627\u0646\u064a\u0629",
      "Match Details": "\u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u0644\u0642\u0627\u0621",
      "News Details": "\u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631",
      "Preparing stream...": "\u062c\u0627\u0631\u064a \u062a\u062c\u0647\u064a\u0632 \u0627\u0644\u0628\u062b...",
      "Building match content...": "\u062c\u0627\u0631\u064a \u0628\u0646\u0627\u0621 \u0645\u062d\u062a\u0648\u0649 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629...",
      "All rights reserved.": "\u062c\u0645\u064a\u0639 \u0627\u0644\u062d\u0642\u0648\u0642 \u0645\u062d\u0641\u0648\u0638\u0629.",
      "Back to homepage": "\u0627\u0644\u0639\u0648\u062f\u0629 \u0625\u0644\u0649 \u0627\u0644\u0635\u0641\u062d\u0629 \u0627\u0644\u0631\u0626\u064a\u0633\u064a\u0629",
      "By | Hayya Shoot": "By | \u0647\u064a\u0627 \u0634\u0648\u0648\u062a",
      "Hayya Shoot": "\u0647\u064a\u0627 \u0634\u0648\u0648\u062a",
      "No leagues available": "\u0644\u0627 \u062a\u0648\u062c\u062f \u062f\u0648\u0631\u064a\u0627\u062a \u0645\u062a\u0627\u062d\u0629",
      "Unable to load leagues right now": "\u062a\u0639\u0630\u0631 \u062c\u0644\u0628 \u0627\u0644\u062f\u0648\u0631\u064a\u0627\u062a \u0627\u0644\u0622\u0646",
      "Live Now": "\u062c\u0627\u0631\u064a\u0629 \u0627\u0644\u0622\u0646",
      "League": "\u062f\u0648\u0631\u064a",
      "Sports News": "\u062e\u0628\u0631 \u0631\u064a\u0627\u0636\u064a",
      "Match ID was not found.": "\u0644\u0645 \u064a\u062a\u0645 \u0627\u0644\u0639\u062b\u0648\u0631 \u0639\u0644\u0649 \u0645\u0639\u0631\u0641 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629.",
      "News ID was not found.": "\u0644\u0645 \u064a\u062a\u0645 \u0627\u0644\u0639\u062b\u0648\u0631 \u0639\u0644\u0649 \u0645\u0639\u0631\u0641 \u0627\u0644\u062e\u0628\u0631.",
      "Unable to fetch match details": "\u062a\u0639\u0630\u0631 \u062c\u0644\u0628 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629",
      "Match data is unavailable": "\u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629 \u063a\u064a\u0631 \u0645\u062a\u0648\u0641\u0631\u0629",
      "An error occurred while loading the match page.": "\u062d\u062f\u062b \u062e\u0637\u0623 \u0623\u062b\u0646\u0627\u0621 \u062a\u062d\u0645\u064a\u0644 \u0635\u0641\u062d\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629.",
      "The live stream will be available when the match starts": "\u0627\u0644\u0628\u062b \u0627\u0644\u0645\u0628\u0627\u0634\u0631 \u0633\u064a\u062a\u0648\u0641\u0631 \u0639\u0646\u062f \u0628\u062f\u0627\u064a\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629",
      "Match Date": "\u062a\u0627\u0631\u064a\u062e \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629",
      "Kickoff Time": "\u062a\u0648\u0642\u064a\u062a \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629",
      "Match Result": "\u0646\u062a\u064a\u062c\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629",
      "Unable to fetch news details": "\u0641\u0634\u0644 \u0641\u064a \u062c\u0644\u0628 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631",
      "News details are unavailable": "\u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631 \u063a\u064a\u0631 \u0645\u062a\u0648\u0641\u0631\u0629",
      "An error occurred while loading the news article.": "\u062d\u062f\u062b \u062e\u0637\u0623 \u0623\u062b\u0646\u0627\u0621 \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u062e\u0628\u0631.",
      "No content is available for this news article.": "\u0644\u0627 \u064a\u0648\u062c\u062f \u0645\u062d\u062a\u0648\u0649 \u0645\u062a\u0627\u062d \u0644\u0647\u0630\u0627 \u0627\u0644\u062e\u0628\u0631."
    },
    en: {
      "\u062c\u062f\u0648\u0644 \u0627\u0644\u0645\u0628\u0627\u0631\u064a\u0627\u062a": "Match Schedule",
      "\u0622\u062e\u0631 \u0627\u0644\u0623\u062e\u0628\u0627\u0631": "Latest News",
      "\u0623\u0647\u0645 \u0627\u0644\u062f\u0648\u0631\u064a\u0627\u062a": "Top Leagues",
      "\u062a\u0628\u062f\u064a\u0644 \u0627\u0644\u062b\u064a\u0645": "Toggle theme",
      "\u0627\u0644\u0642\u0627\u0626\u0645\u0629 \u0627\u0644\u0631\u0626\u064a\u0633\u064a\u0629": "Main menu",
      "\u0625\u063a\u0644\u0627\u0642 \u0627\u0644\u0642\u0627\u0626\u0645\u0629": "Close menu",
      "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u062f\u0648\u0631\u064a\u0627\u062a...": "Loading leagues...",
      "\u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0627\u0644\u0623\u0645\u0633": "Yesterday",
      "\u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0627\u0644\u064a\u0648\u0645": "Today",
      "\u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0627\u0644\u063a\u062f": "Tomorrow",
      "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u0645\u0628\u0627\u0631\u064a\u0627\u062a...": "Loading matches...",
      "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u0623\u062e\u0628\u0627\u0631...": "Loading news...",
      "\u062c\u0627\u0631\u064a \u062c\u0644\u0628 \u0627\u0644\u0623\u062e\u0628\u0627\u0631": "Loading news",
      "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631...": "Loading news details...",
      "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u062e\u0628\u0631": "Loading news article",
      "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629...": "Loading match details...",
      "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0628\u0637\u0627\u0642\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629": "Loading match hero",
      "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u0628\u062b \u0627\u0644\u0645\u0628\u0627\u0634\u0631": "Loading live stream",
      "\u062c\u0627\u0631\u064a \u062a\u062d\u0645\u064a\u0644 \u0645\u062d\u062a\u0648\u0649 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629": "Loading match content",
      "\u062c\u0627\u0631\u064a \u0627\u0644\u062a\u062d\u0645\u064a\u0644...": "Loading...",
      "\u0645\u0633\u0627\u062d\u0629 \u0625\u0639\u0644\u0627\u0646\u064a\u0629": "Ad Space",
      "\u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u0644\u0642\u0627\u0621": "Match Details",
      "\u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631": "News Details",
      "\u062c\u0627\u0631\u064a \u062a\u062c\u0647\u064a\u0632 \u0627\u0644\u0628\u062b...": "Preparing stream...",
      "\u062c\u0627\u0631\u064a \u0628\u0646\u0627\u0621 \u0645\u062d\u062a\u0648\u0649 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629...": "Building match content...",
      "\u062c\u0645\u064a\u0639 \u0627\u0644\u062d\u0642\u0648\u0642 \u0645\u062d\u0641\u0648\u0638\u0629.": "All rights reserved.",
      "\u0627\u0644\u0639\u0648\u062f\u0629 \u0625\u0644\u0649 \u0627\u0644\u0635\u0641\u062d\u0629 \u0627\u0644\u0631\u0626\u064a\u0633\u064a\u0629": "Back to homepage",
      "By | \u0647\u064a\u0627 \u0634\u0648\u0648\u062a": "By | Hayya Shoot",
      "\u0647\u064a\u0627 \u0634\u0648\u0648\u062a": "Hayya Shoot",
      "\u0644\u0627 \u062a\u0648\u062c\u062f \u062f\u0648\u0631\u064a\u0627\u062a \u0645\u062a\u0627\u062d\u0629": "No leagues available",
      "\u062a\u0639\u0630\u0631 \u062c\u0644\u0628 \u0627\u0644\u062f\u0648\u0631\u064a\u0627\u062a \u0627\u0644\u0622\u0646": "Unable to load leagues right now",
      "\u062c\u0627\u0631\u064a\u0629 \u0627\u0644\u0622\u0646": "Live Now",
      "\u062f\u0648\u0631\u064a": "League",
      "\u062e\u0628\u0631 \u0631\u064a\u0627\u0636\u064a": "Sports News",
      "\u0644\u0645 \u064a\u062a\u0645 \u0627\u0644\u0639\u062b\u0648\u0631 \u0639\u0644\u0649 \u0645\u0639\u0631\u0641 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629.": "Match ID was not found.",
      "\u0644\u0645 \u064a\u062a\u0645 \u0627\u0644\u0639\u062b\u0648\u0631 \u0639\u0644\u0649 \u0645\u0639\u0631\u0641 \u0627\u0644\u062e\u0628\u0631.": "News ID was not found.",
      "\u062a\u0639\u0630\u0631 \u062c\u0644\u0628 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629": "Unable to fetch match details",
      "\u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629 \u063a\u064a\u0631 \u0645\u062a\u0648\u0641\u0631\u0629": "Match data is unavailable",
      "\u062d\u062f\u062b \u062e\u0637\u0623 \u0623\u062b\u0646\u0627\u0621 \u062a\u062d\u0645\u064a\u0644 \u0635\u0641\u062d\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629.": "An error occurred while loading the match page.",
      "\u0627\u0644\u0628\u062b \u0627\u0644\u0645\u0628\u0627\u0634\u0631 \u0633\u064a\u062a\u0648\u0641\u0631 \u0639\u0646\u062f \u0628\u062f\u0627\u064a\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629": "The live stream will be available when the match starts",
      "\u062a\u0627\u0631\u064a\u062e \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629": "Match Date",
      "\u062a\u0648\u0642\u064a\u062a \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629": "Kickoff Time",
      "\u0646\u062a\u064a\u062c\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629": "Match Result",
      "\u0641\u0634\u0644 \u0641\u064a \u062c\u0644\u0628 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631": "Unable to fetch news details",
      "\u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631 \u063a\u064a\u0631 \u0645\u062a\u0648\u0641\u0631\u0629": "News details are unavailable",
      "\u062d\u062f\u062b \u062e\u0637\u0623 \u0623\u062b\u0646\u0627\u0621 \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u062e\u0628\u0631.": "An error occurred while loading the news article.",
      "\u0644\u0627 \u064a\u0648\u062c\u062f \u0645\u062d\u062a\u0648\u0649 \u0645\u062a\u0627\u062d \u0644\u0647\u0630\u0627 \u0627\u0644\u062e\u0628\u0631.": "No content is available for this news article."
    }
  };
  var patterns = {
    ar: [
      ["^No matches available on \\((.+)\\)$", "\u0644\u0627 \u062a\u0648\u062c\u062f \u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0641\u064a \u0647\u0630\u0627 \u0627\u0644\u064a\u0648\u0645 ($1)"],
      ["^Watch (.+) vs (.+) Live$", "\u0645\u0634\u0627\u0647\u062f\u0629 \u0645\u0628\u0627\u0631\u0627\u0629 $1 \u0648 $2 \u0628\u062b \u0645\u0628\u0627\u0634\u0631"],
      ["^Match Card (.+) vs (.+)$", "\u0628\u0637\u0627\u0642\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629 $1 Vs $2"],
      ["^Read the news details: (.+)\\.$", "\u0627\u0642\u0631\u0623 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631: $1."],
      ["^(.+) - News Details$", "$1 - \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631"]
    ],
    en: [
      ["^\u0644\u0627 \u062a\u0648\u062c\u062f \u0645\u0628\u0627\u0631\u064a\u0627\u062a \u0641\u064a \u0647\u0630\u0627 \u0627\u0644\u064a\u0648\u0645 \\((.+)\\)$", "No matches available on ($1)"],
      ["^\u0645\u0634\u0627\u0647\u062f\u0629 \u0645\u0628\u0627\u0631\u0627\u0629 (.+) \u0648 (.+) \u0628\u062b \u0645\u0628\u0627\u0634\u0631$", "Watch $1 vs $2 Live"],
      ["^\u0628\u0637\u0627\u0642\u0629 \u0627\u0644\u0645\u0628\u0627\u0631\u0627\u0629 (.+) Vs (.+)$", "Match Card $1 vs $2"],
      ["^\u0627\u0642\u0631\u0623 \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631: (.+)\\.$", "Read the news details: $1."],
      ["^(.+) - \u062a\u0641\u0627\u0635\u064a\u0644 \u0627\u0644\u062e\u0628\u0631$", "$1 - News Details"]
    ]
  };
  var selectorTranslations = [
    { selector: ".main-nav li:nth-child(1) a, .mobile-nav-menu li:nth-child(1) a", textKey: "Match Schedule" },
    { selector: ".main-nav li:nth-child(2) a, .mobile-nav-menu li:nth-child(2) a", textKey: "Latest News" },
    { selector: ".main-nav li:nth-child(3) a, .mobile-nav-menu li:nth-child(3) a", textKey: "Top Leagues" },
    { selector: ".theme-toggle-btn", attributes: { "aria-label": "Toggle theme" } },
    { selector: ".mobile-menu-btn", attributes: { "aria-label": "Main menu" } },
    { selector: ".logo-wrapper", attributes: { "aria-label": "Back to homepage" } },
    { selector: ".leagues-sidebar", attributes: { "aria-label": "Top Leagues" } },
    { selector: ".leagues-title", textKey: "Top Leagues" },
    { selector: ".filter-title", textKey: "Match Schedule" },
    { selector: ".btn-yesterday", textKey: "Yesterday" },
    { selector: ".btn-today", textKey: "Today" },
    { selector: ".btn-tomorrow", textKey: "Tomorrow" },
    { selector: "#latest-news-title", textKey: "Latest News" },
    { selector: "#article-title", textKey: "Match Details" },
    { selector: ".site-footer-left", textKey: "All rights reserved." },
    { selector: ".site-footer-right", textKey: "By | Hayya Shoot" },
    { selector: ".ad-space-placeholder", textKey: "Ad Space" }
  ];

  function resolveLanguage() {
    if (mode === "ar" || mode === "en") return mode;
    var browserLanguage = String(window.navigator.language || window.navigator.userLanguage || "").toLowerCase();
    return browserLanguage.indexOf("ar") === 0 ? "ar" : "en";
  }

  function normalizeText(value) {
    return String(value || "")
      .replace(/[\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, "")
      .replace(/\s+/g, " ")
      .trim();
  }

  function translateValue(value, language) {
    var normalizedValue = normalizeText(value);
    if (!normalizedValue) return value;

    var dictionary = translations[language] || {};
    if (Object.prototype.hasOwnProperty.call(dictionary, normalizedValue)) {
      return dictionary[normalizedValue];
    }

    var languagePatterns = patterns[language] || [];
    for (var index = 0; index < languagePatterns.length; index += 1) {
      var pattern = languagePatterns[index];
      var expression = new RegExp(pattern[0], "u");
      if (expression.test(normalizedValue)) {
        return normalizedValue.replace(expression, pattern[1]);
      }
    }

    return value;
  }

  function translateNodeValue(textNode, language) {
    if (!textNode || textNode.nodeType !== 3) return;
    var normalizedValue = normalizeText(textNode.nodeValue);
    if (!normalizedValue) return;
    var translatedValue = translateValue(normalizedValue, language);
    if (translatedValue !== normalizedValue) {
      textNode.nodeValue = textNode.nodeValue.replace(normalizedValue, translatedValue);
    }
  }

  function applyDirection(language) {
    var root = document.documentElement;
    var isArabic = language === "ar";
    var styleId = "bloge-page-language-style";
    var styleNode = document.getElementById(styleId);

    root.setAttribute("lang", language);
    root.setAttribute("dir", isArabic ? "rtl" : "ltr");
    root.setAttribute("data-bloge-page-language-mode", mode);
    root.setAttribute("data-bloge-page-language", language);

    if (!styleNode) {
      styleNode = document.createElement("style");
      styleNode.id = styleId;
      document.head.appendChild(styleNode);
    }

    styleNode.textContent = isArabic
      ? ""
      : [
          "html[data-bloge-page-language='en'] body { direction: ltr !important; }",
          "html[data-bloge-page-language='en'] .site-footer-inner { direction: ltr; }",
          "html[data-bloge-page-language='en'] .matches-filter-container,",
          "html[data-bloge-page-language='en'] .latest-news-head,",
          "html[data-bloge-page-language='en'] .content-card,",
          "html[data-bloge-page-language='en'] .news-article-card,",
          "html[data-bloge-page-language='en'] .leagues-head,",
          "html[data-bloge-page-language='en'] .site-footer-left,",
          "html[data-bloge-page-language='en'] .site-footer-right { text-align: left; }"
        ].join("\n");

    if (document.body) {
      document.body.style.direction = isArabic ? "rtl" : "ltr";
    }
  }

  function collectMatchingElements(rootNode, selector) {
    var matches = [];
    if (!rootNode || !selector) return matches;

    if (rootNode.nodeType === 1 && typeof rootNode.matches === "function" && rootNode.matches(selector)) {
      matches.push(rootNode);
    }

    if (typeof rootNode.querySelectorAll === "function") {
      Array.prototype.forEach.call(rootNode.querySelectorAll(selector), function (element) {
        matches.push(element);
      });
    }

    return matches;
  }

  function applySelectorTranslations(rootNode, language) {
    selectorTranslations.forEach(function (rule) {
      collectMatchingElements(rootNode, rule.selector).forEach(function (element) {
        if (rule.textKey) {
          element.textContent = translateValue(rule.textKey, language);
        }

        if (rule.attributes) {
          Object.keys(rule.attributes).forEach(function (attributeName) {
            element.setAttribute(attributeName, translateValue(rule.attributes[attributeName], language));
          });
        }
      });
    });
  }

  function translateAttributes(rootNode, language) {
    if (!rootNode || rootNode.nodeType !== 1) return;

    ["aria-label", "title", "placeholder", "alt"].forEach(function (attributeName) {
      var currentValue = rootNode.getAttribute(attributeName);
      if (!currentValue) return;
      var translatedValue = translateValue(currentValue, language);
      if (translatedValue !== currentValue) {
        rootNode.setAttribute(attributeName, translatedValue);
      }
    });

    if (typeof rootNode.querySelectorAll !== "function") return;

    Array.prototype.forEach.call(rootNode.querySelectorAll("*"), function (element) {
      ["aria-label", "title", "placeholder", "alt"].forEach(function (attributeName) {
        var currentValue = element.getAttribute(attributeName);
        if (!currentValue) return;
        var translatedValue = translateValue(currentValue, language);
        if (translatedValue !== currentValue) {
          element.setAttribute(attributeName, translatedValue);
        }
      });
    });
  }

  function translateTextNodes(rootNode, language) {
    if (!rootNode || typeof document.createTreeWalker !== "function") return;

    var walker = document.createTreeWalker(rootNode, NodeFilter.SHOW_TEXT, {
      acceptNode: function (node) {
        return normalizeText(node.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
      }
    });

    var currentNode;
    while ((currentNode = walker.nextNode())) {
      translateNodeValue(currentNode, language);
    }
  }

  function translateDocumentMetadata(language) {
    if (document.title) {
      document.title = translateValue(document.title, language);
    }
    var titleNode = document.querySelector("title");
    if (titleNode) {
      translateTextNodes(titleNode, language);
    }
  }

  function applyTranslations(language, rootNode) {
    var targetRoot = rootNode || document.documentElement;
    applyDirection(language);

    if (targetRoot.nodeType === 1) {
      translateAttributes(targetRoot, language);
    }

    translateTextNodes(
      targetRoot.nodeType === 3 ? targetRoot.parentNode || document.documentElement : targetRoot,
      language
    );
    applySelectorTranslations(document, language);
    translateDocumentMetadata(language);
  }

  function startObserver() {
    if (!document.body || typeof MutationObserver === "undefined") return;

    var observer = new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        if (mutation.type === "characterData") {
          translateNodeValue(mutation.target, resolvedLanguage);
          return;
        }

        Array.prototype.forEach.call(mutation.addedNodes || [], function (node) {
          if (node.nodeType === 1) {
            applyTranslations(resolvedLanguage, node);
          } else if (node.nodeType === 3) {
            translateNodeValue(node, resolvedLanguage);
          }
        });
      });
    });

    observer.observe(document.body, { childList: true, subtree: true, characterData: true });

    var titleNode = document.querySelector("title");
    if (titleNode) {
      observer.observe(titleNode, { childList: true, subtree: true, characterData: true });
    }
  }

  var resolvedLanguage = resolveLanguage();
  applyDirection(resolvedLanguage);

  function injectLanguageToggle() {
    var nav = document.getElementById("mobile-nav-menu");
    if (!nav || nav.querySelector(".bloge-lang-toggle")) return;

    var toggleContainer = document.createElement("div");
    toggleContainer.className = "bloge-lang-toggle";
    toggleContainer.style.cssText = "padding:16px 20px 8px;display:flex;gap:8px;justify-content:center;";

    var arBtn = document.createElement("button");
    arBtn.type = "button";
    arBtn.textContent = "العربية";
    arBtn.dataset.lang = "ar";
    arBtn.className = "bloge-lang-btn";

    var enBtn = document.createElement("button");
    enBtn.type = "button";
    enBtn.textContent = "English";
    enBtn.dataset.lang = "en";
    enBtn.className = "bloge-lang-btn";

    var btnStyle = "flex:1;padding:10px 0;border:none;border-radius:8px;font-size:14px;font-weight:600;font-family:inherit;cursor:pointer;transition:background 0.2s,color 0.2s;";
    var activeStyle = "background:var(--primary-purple,#30204d);color:#fff;";
    var inactiveStyle = "background:var(--mobile-nav-link-bg,#f3f6fb);color:var(--mobile-nav-link-color,#1d2a40);";

    function updateBtnStates(lang) {
      arBtn.style.cssText = btnStyle + (lang === "ar" ? activeStyle : inactiveStyle);
      enBtn.style.cssText = btnStyle + (lang === "en" ? activeStyle : inactiveStyle);
    }

    updateBtnStates(resolvedLanguage);

    function switchLang(lang) {
      resolvedLanguage = lang;
      updateBtnStates(lang);
      applyTranslations(lang);
    }

    arBtn.addEventListener("click", function() { switchLang("ar"); });
    enBtn.addEventListener("click", function() { switchLang("en"); });

    toggleContainer.appendChild(arBtn);
    toggleContainer.appendChild(enBtn);
    nav.appendChild(toggleContainer);
  }

  var initialized = false;
  function safeInit() {
    if (initialized || !document.body) return;
    initialized = true;
    applyTranslations(resolvedLanguage);
    startObserver();
    injectLanguageToggle();
  }

  if (document.readyState === "complete" || document.readyState === "interactive") {
    safeInit();
  } else {
    document.addEventListener("DOMContentLoaded", safeInit);
    window.addEventListener("load", safeInit);
    var fallbackTimer = setInterval(function() {
      if (document.body) {
        clearInterval(fallbackTimer);
        safeInit();
      }
    }, 50);
    setTimeout(function() { clearInterval(fallbackTimer); safeInit(); }, 3000);
  }
})();