<?php
declare(strict_types=1);

function bloge_render_blogger_preview_document(string $xml): array
{
    $xml = trim($xml);
    if ($xml === '') {
        return [
            'ok' => false,
            'message' => 'Empty XML payload.',
            'html' => '',
        ];
    }

    $headHtml = bloge_preview_extract_head_html($xml);
    $bodyData = bloge_preview_extract_body_html($xml);

    if ($bodyData === null) {
        return [
            'ok' => false,
            'message' => 'Unable to extract the template body.',
            'html' => '',
        ];
    }

    $bodyClass = trim($bodyData['class']);
    $bodyClassAttribute = $bodyClass !== '' ? ' class="' . bloge_escape($bodyClass) . '"' : '';
    $previewBridgeHeadScript = bloge_preview_build_head_bridge_script();
    $previewSupportScript = bloge_preview_build_support_script();
    
    $previewLang = 'ar';
    $previewDir = 'rtl';
    
    if (preg_match('/<meta\b[^>]*name=(["\'])bloge-page-language-mode\1[^>]*content=(["\'])(.*?)\2[^>]*\/?>/is', $xml, $match)) {
        $mode = strtolower(trim((string)$match[3]));
        if ($mode === 'ar') {
            $previewLang = 'ar';
            $previewDir = 'rtl';
        } elseif ($mode === 'en') {
            $previewLang = 'en';
            $previewDir = 'ltr';
        } else {
            $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
            $previewLang = function_exists('bloge_i18n_detect_locale_from_header') ? bloge_i18n_detect_locale_from_header($header) : 'en';
            $previewDir = $previewLang === 'ar' ? 'rtl' : 'ltr';
        }
    } else {
        $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        $previewLang = function_exists('bloge_i18n_detect_locale_from_header') ? bloge_i18n_detect_locale_from_header($header) : 'en';
        $previewDir = $previewLang === 'ar' ? 'rtl' : 'ltr';
    }

    $html = <<<HTML
<!DOCTYPE html>
<html lang="{$previewLang}" dir="{$previewDir}">
<head>
  {$headHtml}
  {$previewBridgeHeadScript}
</head>
<body{$bodyClassAttribute}>
{$bodyData['html']}
{$previewSupportScript}
</body>
</html>
HTML;

    return [
        'ok' => true,
        'message' => '',
        'html' => $html,
    ];
}

function bloge_preview_build_head_bridge_script(): string
{
    return <<<HTML
<script>
(function () {
  var currentRoute = "home";

  function updateBridgeRouteMethods() {
    if (!window.BlogeBlogger || typeof window.BlogeBlogger !== "object") {
      return;
    }

    window.BlogeBlogger.getRoute = function () {
      return currentRoute;
    };
    window.BlogeBlogger.isHomeRoute = function () {
      return currentRoute === "home";
    };
    window.BlogeBlogger.isMatchDetailRoute = function () {
      return currentRoute === "match";
    };
    window.BlogeBlogger.isNewsDetailRoute = function () {
      return currentRoute === "news";
    };
    window.BlogeBlogger.buildDetailUrl = function (type, params) {
      if (!window.BlogePreviewBridge) window.BlogePreviewBridge = {};
      if (!window.BlogePreviewBridge.routeUrls) window.BlogePreviewBridge.routeUrls = {};
      
      var urlParams = new URLSearchParams();
      for (var key in params) {
         if (params.hasOwnProperty(key)) {
            urlParams.append(key, params[key]);
         }
      }
      
      var id = params.id || "";
      var paramString = "?" + urlParams.toString();
      window.BlogePreviewBridge.routeUrls[id] = paramString;
      
      return "#bloge-preview-" + type + "-" + id;
    };
  }

  window.BlogePreviewBridge = {
    setRoute: function(route) {
      currentRoute = route;
      updateBridgeRouteMethods();
    },
    getRoute: function() {
      return currentRoute;
    }
  };

  updateBridgeRouteMethods();

  document.addEventListener("DOMContentLoaded", updateBridgeRouteMethods, true);
  window.addEventListener("load", updateBridgeRouteMethods, { once: true });
})();
</script>
HTML;
}

function bloge_render_blogger_preview_fallback(string $title, string $message): string
{
    $safeTitle = bloge_escape($title);
    $safeMessage = bloge_escape($message);
    $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    $previewLang = function_exists('bloge_i18n_detect_locale_from_header') ? bloge_i18n_detect_locale_from_header($header) : 'en';
    $previewDir = $previewLang === 'ar' ? 'rtl' : 'ltr';

    return <<<HTML
<!DOCTYPE html>
<html lang="{$previewLang}" dir="{$previewDir}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { margin:0; font-family: \'Outfit\', sans-serif; background:#f7f5fc; color:#17164f; }
    .fallback {
      min-height:100vh; display:flex; align-items:center; justify-content:center;
      padding:32px;
    }
    .fallback-card {
      max-width:680px; width:100%; background:#fff; border-radius:24px; padding:32px;
      box-shadow:0 24px 48px rgba(16,22,77,0.08); border:1px solid rgba(118,118,131,0.12);
    }
    h1 { margin:0 0 12px; font-size:28px; }
    p { margin:0; line-height:1.9; color:#5b6280; }
  </style>
</head>
<body>
  <div class="fallback">
    <div class="fallback-card">
      <h1>{$safeTitle}</h1>
      <p>{$safeMessage}</p>
    </div>
  </div>
</body>
</html>
HTML;
}

function bloge_preview_extract_head_html(string $xml): string
{
    if (!preg_match('/<head>(.*?)<\/head>/is', $xml, $match)) {
        return '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    }

    $headHtml = (string) ($match[1] ?? '');
    $headHtml = preg_replace('/<b:include\b[^>]*\/>/i', '', $headHtml) ?? $headHtml;
    $headHtml = preg_replace('/<title>\s*<data:blog\.pageTitle\s*\/>\s*<\/title>/i', '<title>ArchitectXML Preview</title>', $headHtml) ?? $headHtml;

    if (preg_match('/<b:skin><!\[CDATA\[(.*?)\]\]><\/b:skin>/is', $headHtml, $skinMatch)) {
        $skinCss = (string) ($skinMatch[1] ?? '');
        $skinCss = preg_replace('/<Variable\b[^>]*\/>\s*/i', '', $skinCss) ?? $skinCss;
        $skinCss = preg_replace('/<Group\b[^>]*\/>\s*/i', '', $skinCss) ?? $skinCss;
        $headHtml = preg_replace('/<b:skin><!\[CDATA\[(.*?)\]\]><\/b:skin>/is', '<style>' . $skinCss . '</style>', $headHtml, 1) ?? $headHtml;
    }

    $headHtml = bloge_preview_expand_self_closing_tags($headHtml);
    $headHtml = bloge_preview_normalize_script_blocks($headHtml);

    return trim($headHtml);
}

function bloge_preview_extract_body_html(string $xml): ?array
{
    if (!preg_match('/<body\b([^>]*)>(.*?)<\/body>/is', $xml, $match)) {
        return null;
    }

    $attributes = (string) ($match[1] ?? '');
    $bodyHtml = (string) ($match[2] ?? '');
    $bodyClass = '';

    if (preg_match('/\bclass=(["\'])(.*?)\1/i', $attributes, $classMatch)) {
        $bodyClass = (string) ($classMatch[2] ?? '');
    }

    $bodyHtml = bloge_preview_prepare_body_markup($bodyHtml);

    return [
        'class' => $bodyClass,
        'html' => $bodyHtml,
    ];
}

function bloge_preview_prepare_body_markup(string $markup): string
{
    $output = $markup;
    $output = preg_replace('/<b:section\b[^>]*>/i', '', $output) ?? $output;
    $output = preg_replace('/<\/b:section>/i', '', $output) ?? $output;
    $output = preg_replace('/<b:widget\b[^>]*\/>/i', '', $output) ?? $output;
    $output = preg_replace('/<b:widget\b[^>]*>/i', '', $output) ?? $output;
    $output = preg_replace('/<\/b:widget>/i', '', $output) ?? $output;
    $output = preg_replace('/<b:includable\b[^>]*>/i', '', $output) ?? $output;
    $output = preg_replace('/<\/b:includable>/i', '', $output) ?? $output;
    $output = preg_replace('/<data:[^>]+\/>/i', '', $output) ?? $output;
    $output = preg_replace('/<b:include\b[^>]*\/>/i', '', $output) ?? $output;
    $output = preg_replace_callback(
        '/\sexpr:href=(["\'])(.*?)\1/i',
        static function (array $match): string {
            $expression = html_entity_decode((string) ($match[2] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (preg_match('/#([A-Za-z][\w:-]*)/', $expression, $hashMatch)) {
                return ' href="#' . $hashMatch[1] . '"';
            }

            if (preg_match('/https?:\/\/[^\s"\']+/i', $expression, $urlMatch)) {
                return ' href="' . bloge_escape($urlMatch[0]) . '"';
            }

            return ' href="#"';
        },
        $output
    ) ?? $output;
    $output = preg_replace('/\sexpr:src=(["\'])(.*?)\1/i', ' src=""', $output) ?? $output;
    $output = preg_replace('/\sexpr:[\w:-]+=(["\'])(.*?)\1/i', '', $output) ?? $output;
    $output = bloge_preview_expand_self_closing_tags($output);
    $output = bloge_preview_normalize_script_blocks($output);

    return trim($output);
}

function bloge_preview_expand_self_closing_tags(string $markup): string
{
    $voidTags = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input',
        'link', 'meta', 'param', 'source', 'track', 'wbr',
    ];

    return preg_replace_callback(
        '/<([A-Za-z][\w:-]*)(\b[^<>]*?)\/>/',
        static function (array $match) use ($voidTags): string {
            $tagName = strtolower((string) ($match[1] ?? ''));
            $rawAttributes = (string) ($match[2] ?? '');

            if (in_array($tagName, $voidTags, true) || str_contains($tagName, ':')) {
                return $match[0];
            }

            return '<' . $match[1] . $rawAttributes . '></' . $match[1] . '>';
        },
        $markup
    ) ?? $markup;
}

function bloge_preview_normalize_script_blocks(string $markup): string
{
    return preg_replace_callback(
        '/<script\b([^>]*)>([\s\S]*?)<\/script>/i',
        static function (array $match): string {
            $attributes = (string) ($match[1] ?? '');
            $content = (string) ($match[2] ?? '');

            $content = preg_replace('/^\s*<!\[CDATA\[\s*/', '', $content) ?? $content;
            $content = preg_replace('/\s*\]\]>\s*$/', '', $content) ?? $content;
            $content = preg_replace('/^\s*<!--\s*/', '', $content) ?? $content;
            $content = preg_replace('/\s*-->\s*$/', '', $content) ?? $content;

            $decodedContent = $content;
            $isEncoded = false;
            $encodedWrapperPrefix = '';
            $encodedWrapperSuffix = '';

            if (preg_match('/^(.*?)window\.eval\(\s*decodeURIComponent\(\s*escape\(\s*window\.atob\([\'\"]([A-Za-z0-9+\/=\s]+)[\'\"]\)\s*\)\s*\)\s*\);?(.*?)$/is', $content, $encodedMatch)) {
                $decoded = base64_decode(trim($encodedMatch[2]));
                if ($decoded !== false) {
                    $decodedContent = $decoded;
                    $isEncoded = true;
                    $encodedWrapperPrefix = (string) $encodedMatch[1];
                    $encodedWrapperSuffix = (string) $encodedMatch[3];
                }
            }

            $idAttr = '';
            if (str_contains($decodedContent, 'fetchMatches') || str_contains($decodedContent, 'renderMatches')) {
                $idAttr = ' id="bloge-script-home"';
            } elseif (str_contains($decodedContent, 'loadMatchDetails') || str_contains($decodedContent, 'renderHero')) {
                $idAttr = ' id="bloge-script-match"';
            } elseif (str_contains($decodedContent, 'fetchNewsDetails') || str_contains($decodedContent, 'renderNews')) {
                $idAttr = ' id="bloge-script-news"';
            }

            if ($idAttr !== '') {
                $modifiedContent = bloge_preview_prepare_route_script_for_rerun($decodedContent);
                $modifiedContent = str_replace(
                    'new URLSearchParams(window.location.search)',
                    'new URLSearchParams((window.BlogePreviewBridge && window.BlogePreviewBridge.mockSearch) ? window.BlogePreviewBridge.mockSearch : window.location.search)',
                    $modifiedContent
                );

                if ($isEncoded) {
                    $encodedAgain = base64_encode($modifiedContent);
                    $content = $encodedWrapperPrefix . 'window.eval(decodeURIComponent(escape(window.atob("' . $encodedAgain . '"))));' . $encodedWrapperSuffix;
                } else {
                    $content = $modifiedContent;
                }
            }

            return '<script' . $attributes . $idAttr . '>' . $content . '</script>';
        },
        $markup
    ) ?? $markup;
}

function bloge_preview_prepare_route_script_for_rerun(string $scriptSource): string
{
    $prepared = preg_replace(
        '/document\.addEventListener\(\s*(["\'])DOMContentLoaded\1,\s*\(\)\s*=>\s*\{/i',
        '(function(__fn){ if(document.readyState==="loading") document.addEventListener("DOMContentLoaded", __fn); else window.setTimeout(__fn, 10); })(() => {',
        $scriptSource,
        1
    ) ?? $scriptSource;

    $prepared = preg_replace(
        '/document\.addEventListener\(\s*(["\'])DOMContentLoaded\1,\s*function\s*\(\)\s*\{/i',
        '(function(__fn){ if(document.readyState==="loading") document.addEventListener("DOMContentLoaded", __fn); else window.setTimeout(__fn, 10); })(function() {',
        $prepared,
        1
    ) ?? $prepared;

    return $prepared;
}

function bloge_preview_build_support_script(): string
{
    return <<<HTML
<script>
(function () {
  function rerunRouteScript(route) {
    var scriptId = "bloge-script-" + route;
    var oldScript = document.getElementById(scriptId);
    if (!oldScript) return;

    // Create a new script element to force execution
    var newScript = document.createElement("script");
    
    // Copy content
    newScript.text = oldScript.textContent;
    
    // Copy attributes
    Array.prototype.forEach.call(oldScript.attributes, function(attr) {
      if (attr.name !== "id") {
        newScript.setAttribute(attr.name, attr.value);
      }
    });

    // We keep the ID for the next rerun, or maybe not? 
    // Let's replace the old one.
    newScript.id = scriptId; 
    
    oldScript.parentNode.replaceChild(newScript, oldScript);
  }

  function revealView(viewId, skipRerun) {
    var views = {
      "home": "bloge-home-view",
      "match": "bloge-match-view",
      "news": "bloge-news-view",
      "default": "bloge-default-view"
    };

    Object.keys(views).forEach(function(key) {
      var el = document.getElementById(views[key]);
      if (el) {
        if (key === viewId) {
          el.classList.remove("route-hidden");
        } else {
          el.classList.add("route-hidden");
        }
      }
    });

    if (window.BlogePreviewBridge) {
      window.BlogePreviewBridge.setRoute(viewId);
    }
    
    if (!skipRerun) {
      if (window.location.pathname.indexOf("Customize") === -1 && window.location.pathname.indexOf("preview") === -1 && window.location.href.indexOf("about:srcdoc") === -1) {
         return;
      }
      rerunRouteScript(viewId);
    }
    
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function handlePreviewClicks(e) {
    var linkTarget = e.target.closest("a");
    var matchTarget = e.target.closest(".match-card");
    var newsTarget = e.target.closest(".news-card");
    
    // Helper to update URL without reload and track it for srcdoc iframes
    var updateUrlParams = function(href, explicitId) {
      if (!window.BlogePreviewBridge) window.BlogePreviewBridge = {};
      
      var searchStr = "";
      if (explicitId) {
        searchStr = "?id=" + explicitId;
      } else {
        try {
          var url = new URL(href, window.location.origin === "null" ? "http://mock" : window.location.origin);
          searchStr = url.search;
        } catch(e) {}
        
        // Fallback for about:srcdoc if new URL() fails
        if (!searchStr && href && href.indexOf("?") !== -1) {
            searchStr = href.substring(href.indexOf("?"));
        }
      }

      window.BlogePreviewBridge.mockSearch = searchStr;

      try {
        if (searchStr) {
          window.history.pushState({}, "", searchStr);
        } else {
          window.history.pushState({}, "", window.location.pathname);
        }
      } catch (err) {}
    };

    // 1. Check for match details (div cards or links)
    if (matchTarget || (linkTarget && linkTarget.getAttribute("href") && linkTarget.getAttribute("href").includes("/p/match-details"))) {
      if (matchTarget && matchTarget.getAttribute("data-match-id")) {
         e.preventDefault();
         e.stopPropagation();
         updateUrlParams("", matchTarget.getAttribute("data-match-id"));
         revealView("match");
         return;
      }
      
      if (linkTarget && linkTarget.getAttribute("href") && linkTarget.getAttribute("href").startsWith("#")) {
         e.preventDefault();
         e.stopPropagation();
         window.location.hash = linkTarget.getAttribute("href");
         return;
      }
      
      if (linkTarget && linkTarget.getAttribute("href") && !linkTarget.getAttribute("href").startsWith("#")) {
         e.preventDefault();
         e.stopPropagation();
         updateUrlParams(linkTarget.getAttribute("href"));
         revealView("match");
         return;
      }
      
      // Let dynamically created API cards fire their own JS listeners via buildDetailUrl hook
      return;
    }

    // 2. Check for news details (div cards or links)
    if (newsTarget || (linkTarget && linkTarget.getAttribute("href") && linkTarget.getAttribute("href").includes("/p/news-details"))) {
      e.preventDefault();
      e.stopPropagation();
      
      // Static mockup cards with explicit data-news-id
      if (newsTarget && newsTarget.getAttribute("data-news-id")) {
         updateUrlParams("", newsTarget.getAttribute("data-news-id"));
         revealView("news");
         return;
      }
      
      // Dynamic API cards: check if buildDetailUrl stored a route URL for this card
      if (newsTarget) {
        // Find the href that was set on this card (via inner link or data attribute)
        var innerLink = newsTarget.querySelector("a");
        var cardHref = innerLink ? innerLink.getAttribute("href") : null;
        
        // If no inner <a>, check if the card has an onclick handler that set window.location.hash
        if (!cardHref) {
          // Try to find the hash from BlogePreviewBridge.routeUrls
          var allRoutes = (window.BlogePreviewBridge && window.BlogePreviewBridge.routeUrls) || {};
          var routeKeys = Object.keys(allRoutes);
          if (routeKeys.length > 0) {
            // Match the card's position to find its news ID
            var allNewsCards = document.querySelectorAll(".news-card");
            var cardIndex = Array.prototype.indexOf.call(allNewsCards, newsTarget);
            // We can't determine it by index alone, check for data attributes
          }
        }
        
        if (cardHref && cardHref.startsWith("#bloge-preview-news-")) {
          var newsId = cardHref.replace("#bloge-preview-news-", "");
          if (window.BlogePreviewBridge && window.BlogePreviewBridge.routeUrls && window.BlogePreviewBridge.routeUrls[newsId]) {
            updateUrlParams(window.BlogePreviewBridge.routeUrls[newsId]);
          } else {
            updateUrlParams("", newsId);
          }
          revealView("news");
          return;
        }
      }
      
      // Link-based navigation
      if (linkTarget && linkTarget.getAttribute("href")) {
        var linkHref = linkTarget.getAttribute("href");
        if (linkHref.startsWith("#bloge-preview-news-")) {
          var newsId = linkHref.replace("#bloge-preview-news-", "");
          if (window.BlogePreviewBridge && window.BlogePreviewBridge.routeUrls && window.BlogePreviewBridge.routeUrls[newsId]) {
            updateUrlParams(window.BlogePreviewBridge.routeUrls[newsId]);
          } else {
            updateUrlParams("", newsId);
          }
          revealView("news");
          return;
        }
        if (!linkHref.startsWith("#")) {
          updateUrlParams(linkHref);
          revealView("news");
          return;
        }
      }
      
      return;
    }

    // 3. Fallback for other links
    if (linkTarget) {
      var href = linkTarget.getAttribute("href") || "";
      
      // Check for home links (logo, home buttons)
      if (href === "/" || href === "#" || linkTarget.closest(".logo-area") || linkTarget.innerText.trim() === "Home" || linkTarget.innerText.trim() === "Ø§Ù„Ø±Ø¦ÙŠØ³ÙŠØ©") {
         // Only prevent if it's not a real external link
         if (href === "/" || href === "#" || href.includes(window.location.hostname)) {
           e.preventDefault();
           e.stopPropagation();
           window.history.pushState({}, "", window.location.pathname);
           revealView("home");
         }
      }
    }
  }

  function applyPreviewState() {
    // Determine initial view based on URL if possible, or default to home
    var params = new URLSearchParams(window.location.search);
    if (params.has("id") && document.getElementById("bloge-match-view")) {
       revealView("match");
    } else {
       revealView("home", true); // Don't rerun home on initial load as it runs naturally
    }
    
    // Support Customizer static mockup clicks
    document.addEventListener("click", handlePreviewClicks, true);
    
    // Support Template dynamic data hash clicks
    window.addEventListener("hashchange", function() {
        var hash = window.location.hash;
        if (hash.startsWith("#bloge-preview-match-")) {
            var id = hash.replace("#bloge-preview-match-", "");
            
            if (window.BlogePreviewBridge && window.BlogePreviewBridge.routeUrls && window.BlogePreviewBridge.routeUrls[id]) {
                updateUrlParams(window.BlogePreviewBridge.routeUrls[id]);
            } else {
                updateUrlParams("", id);
            }
            revealView("match");
        } else if (hash.startsWith("#bloge-preview-news-")) {
            var id = hash.replace("#bloge-preview-news-", "");
            
            if (window.BlogePreviewBridge && window.BlogePreviewBridge.routeUrls && window.BlogePreviewBridge.routeUrls[id]) {
                updateUrlParams(window.BlogePreviewBridge.routeUrls[id]);
            } else {
                updateUrlParams("", id);
            }
            revealView("news");
        }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", applyPreviewState, { once: true });
  } else {
    applyPreviewState();
  }
})();
</script>
HTML;
}

