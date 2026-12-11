const DEFAULT_SETTINGS = {
  logoUrl: "https://hayachoout.space/assets/images/logo-1771153777.png?v=1.8.8",
  logoAlt: "Hayya chout",
  apiKey: "",
  keyProviderUrl: "",
  colors: {
    headerColor: "#30204d",
    accentColor: "#30204d",
    pageBgColor: "#eeeeee",
    surfaceBgColor: "#ffffff",
    textMainColor: "#333333",
  },
  ads: {
    top: "",
    bottom: "",
    match: "",
    inline: "",
  },
  seo: {
    title: "",
    description: "",
    header: "",
    languageMode: "auto",
  },
};

const SLOT_CONFIG = [
  {
    slot: "top",
    widgetId: "HTML1",
    inputId: "top-ad-input",
    summaryId: "top-ad-summary",
    markerKey: "TOP_AD",
    emptyLabel: "فارغ",
  },
  {
    slot: "bottom",
    widgetId: "HTML2",
    inputId: "bottom-ad-input",
    summaryId: "bottom-ad-summary",
    markerKey: "BOTTOM_AD",
    emptyLabel: "فارغ",
  },
  {
    slot: "match",
    widgetId: "HTML3",
    inputId: "match-ad-input",
    summaryId: "match-ad-summary",
    markerKey: "MATCH_AD",
    emptyLabel: "فارغ",
  },
  {
    slot: "inline",
    widgetId: "HTML4",
    inputId: "inline-ad-input",
    summaryId: "inline-ad-summary",
    markerKey: "INLINE_AD",
    emptyLabel: "فارغ",
  },
];

const COLOR_FIELD_MAP = {
  headerColor: "header-color-input",
  accentColor: "accent-color-input",
  pageBgColor: "page-bg-color-input",
  surfaceBgColor: "surface-bg-color-input",
  textMainColor: "text-main-color-input",
};

const VARIABLE_NAME_MAP = {
  headerColor: "header.primary.color",
  accentColor: "accent.color",
  pageBgColor: "page.bg.color",
  surfaceBgColor: "surface.bg.color",
  textMainColor: "text.main.color",
};
const KEY_PROVIDER_VARIABLE_NAMES = [
  "KEY_PROVIDER_URL",
  "API_BASE_URL",
  "API_PROVIDER_URL",
  "KEY_PROVIDER_LINK",
];

const THEME_META_NAMES = ["theme-color", "msapplication-navbutton-color"];
const DASHBOARD_CONFIG = window.BLOGE_DASHBOARD_CONFIG || {};
const CURRENT_TEMPLATE_PATH =
  typeof DASHBOARD_CONFIG.currentTemplatePath === "string" && DASHBOARD_CONFIG.currentTemplatePath.trim()
    ? DASHBOARD_CONFIG.currentTemplatePath.trim()
    : "blogger-template.xml";
const CURRENT_TEMPLATE_FILE_NAME = CURRENT_TEMPLATE_PATH.split("/").pop() || "blogger-template.xml";
const CURRENT_TEMPLATE_LABEL =
  typeof DASHBOARD_CONFIG.templateName === "string" && DASHBOARD_CONFIG.templateName.trim()
    ? DASHBOARD_CONFIG.templateName.trim()
    : CURRENT_TEMPLATE_FILE_NAME;
const INITIAL_TEMPLATE_XML =
  typeof DASHBOARD_CONFIG.initialTemplateXml === "string" ? DASHBOARD_CONFIG.initialTemplateXml : "";
const PREVIEW_RENDER_ENDPOINT =
  typeof DASHBOARD_CONFIG.previewRenderEndpoint === "string" && DASHBOARD_CONFIG.previewRenderEndpoint.trim()
    ? DASHBOARD_CONFIG.previewRenderEndpoint.trim()
    : "preview-render.php";
const PREVIEW_PAGE_ENDPOINT =
  typeof DASHBOARD_CONFIG.previewPage === "string" && DASHBOARD_CONFIG.previewPage.trim()
    ? DASHBOARD_CONFIG.previewPage.trim()
    : "preview.php";
const LOGO_UPLOAD_ENDPOINT =
  typeof DASHBOARD_CONFIG.logoUploadEndpoint === "string" && DASHBOARD_CONFIG.logoUploadEndpoint.trim()
    ? DASHBOARD_CONFIG.logoUploadEndpoint.trim()
    : "upload-logo.php";
const SAVE_TEMPLATE_ENDPOINT =
  typeof DASHBOARD_CONFIG.saveTemplateEndpoint === "string" && DASHBOARD_CONFIG.saveTemplateEndpoint.trim()
    ? DASHBOARD_CONFIG.saveTemplateEndpoint.trim()
    : "";
const TEMPLATE_SLUG =
  typeof DASHBOARD_CONFIG.templateSlug === "string" ? DASHBOARD_CONFIG.templateSlug.trim() : "";
const IS_ADMIN = DASHBOARD_CONFIG.isAdmin === true;
const CSRF_TOKEN =
  typeof DASHBOARD_CONFIG.csrfToken === "string" ? DASHBOARD_CONFIG.csrfToken : "";
const MAX_LOGO_FILE_SIZE = 3 * 1024 * 1024;
const AUTO_SAVE_DEBOUNCE_MS = 700;

const dom = {
  templateFileInput: document.getElementById("template-file-input"),
  logoFileInput: document.getElementById("logo-file-input"),
  loadCurrentTemplateBtn: document.getElementById("load-current-template-btn"),
  downloadTemplateBtn: document.getElementById("download-template-btn"),
  copyTemplateBtn: document.getElementById("copy-template-btn"),
  statusBox: document.getElementById("status-box") || {
    textContent: "",
    classList: {
      remove() { },
      add() { },
    },
  },
  templateStateBadge: document.getElementById("template-state-badge") || { textContent: "" },
  templateFileName: document.getElementById("template-file-name"),
  templateModeLabel: document.getElementById("template-mode-label"),
  form: document.getElementById("customizer-form"),
  previewLogo: document.getElementById("preview-logo") || { src: "", alt: "" },
  previewBanner: document.getElementById("preview-banner") || { textContent: "" },
  previewRoot: document.getElementById("theme-preview"),
  previewFrame: document.getElementById("xml-visual-preview-frame"),
  openPreviewBtnFab: document.getElementById("open-preview-btn-fab"),
  previewCode: document.getElementById("xml-preview-code"),
  previewLines: document.getElementById("xml-preview-lines"),
  previewStatus: document.getElementById("xml-preview-status"),
  logoSourceUploadBtn: document.getElementById("logo-source-upload-btn"),
  logoSourceUrlBtn: document.getElementById("logo-source-url-btn"),
  logoUploadPanel: document.getElementById("logo-upload-panel"),
  logoUrlPanel: document.getElementById("logo-url-panel"),
  logoUploadTitle: document.getElementById("logo-upload-title"),
  logoUploadSubtitle: document.getElementById("logo-upload-subtitle"),
  logoUrlInput: document.getElementById("logo-url-input"),
  logoAltInput: document.getElementById("logo-alt-input"),
  apiKeyInput: document.getElementById("api-key-input"),
  keyProviderUrlInput: document.getElementById("key-provider-url-input"),
  seoTitleInput: document.getElementById("seo-title-input"),
  seoDescInput: document.getElementById("seo-desc-input"),
  seoHeaderInput: document.getElementById("seo-header-input"),
  seoLanguageInput: document.getElementById("seo-language-mode-input"),
  seoLanguageButtons: Array.from(document.querySelectorAll("[data-seo-language-switch]")),
  uploadProgressOverlay: document.getElementById("upload-progress-overlay"),
  uploadProgressCard: document.getElementById("upload-progress-card"),
  uploadProgressBar: document.getElementById("upload-progress-bar"),
  uploadProgressPercent: document.getElementById("upload-progress-percent"),
  uploadProgressFileName: document.getElementById("upload-progress-filename"),
  uploadProgressTitle: document.getElementById("upload-progress-title"),
  uploadProgressStatus: document.getElementById("upload-progress-status"),
  uploadProgressRing: document.getElementById("upload-progress-ring"),
};
const AD_EDITING_ENABLED = SLOT_CONFIG.some(({ inputId }) => !!document.getElementById(inputId));

const state = {
  xml: "",
  fileName: "",
  previewXml: "",
  previewRequestId: 0,
  autoSaveTimer: null,
  pendingAutoSaveXml: "",
  lastAutoSavedXml: "",
  autoSaveRequestId: 0,
  hasUserInteracted: false,
  logoSourceMode: "upload",
  detectedMode: "قالب غير محمّل",
};

function normalizeSeoLanguageMode(value) {
  const normalized = String(value || "")
    .trim()
    .toLowerCase();

  if (normalized === "ar" || normalized === "en") {
    return normalized;
  }

  return "auto";
}

function setSeoLanguageMode(mode) {
  const normalizedMode = normalizeSeoLanguageMode(mode);

  if (dom.seoLanguageInput) {
    dom.seoLanguageInput.value = normalizedMode;
  }

  dom.seoLanguageButtons.forEach((button) => {
    const buttonMode = normalizeSeoLanguageMode(
      button.getAttribute("data-seo-language-switch") || "auto"
    );
    const isActive = buttonMode === normalizedMode;

    button.classList.toggle("bg-white", isActive);
    button.classList.toggle("text-blue-900", isActive);
    button.classList.toggle("shadow-sm", isActive);
    button.classList.toggle("text-slate-500", !isActive);
    button.classList.toggle("hover:text-blue-900", !isActive);
  });
}

bootstrapCustomizer();

function toggleUploadOverlay(visible, options = {}) {
  if (!dom.uploadProgressOverlay || !dom.uploadProgressCard) return;

  if (visible) {
    if (options.title) dom.uploadProgressTitle.textContent = options.title;
    if (options.filename) dom.uploadProgressFileName.textContent = options.filename;
    if (options.status) dom.uploadProgressStatus.textContent = options.status;

    updateUploadProgress(0);

    dom.uploadProgressOverlay.classList.remove("opacity-0", "pointer-events-none");
    dom.uploadProgressCard.classList.remove("scale-95");
    dom.uploadProgressCard.classList.add("scale-100");

    if (dom.uploadProgressRing) dom.uploadProgressRing.classList.add("opacity-100");
  } else {
    dom.uploadProgressOverlay.classList.add("opacity-0", "pointer-events-none");
    dom.uploadProgressCard.classList.remove("scale-100");
    dom.uploadProgressCard.classList.add("scale-95");

    if (dom.uploadProgressRing) dom.uploadProgressRing.classList.remove("opacity-100");

    setTimeout(() => {
      updateUploadProgress(0);
    }, 300);
  }
}

function updateUploadProgress(percent) {
  const p = Math.min(100, Math.max(0, percent));
  if (dom.uploadProgressBar) dom.uploadProgressBar.style.width = `${p}%`;
  if (dom.uploadProgressPercent) dom.uploadProgressPercent.textContent = `${Math.round(p)}%`;
}

function syncPreviewLineScroll() {
  if (!dom.previewCode || !dom.previewLines) {
    return;
  }

  const scrollTop = typeof dom.previewCode.scrollTop === "number" ? dom.previewCode.scrollTop : 0;
  dom.previewLines.scrollTop = scrollTop;
}

function bootstrapCustomizer() {
  if (!dom.form) {
    return;
  }

  if (dom.templateFileInput) {
    dom.templateFileInput.addEventListener("change", handleTemplateFileSelection);
  }
  if (dom.logoFileInput) {
    dom.logoFileInput.addEventListener("change", handleLogoImageSelection);
  }
  if (dom.loadCurrentTemplateBtn) {
    dom.loadCurrentTemplateBtn.addEventListener("click", loadTemplateFromCurrentFile);
  }
  if (dom.downloadTemplateBtn) {
    dom.downloadTemplateBtn.addEventListener("click", exportCustomizedTemplate);
  }
  if (dom.copyTemplateBtn) {
    dom.copyTemplateBtn.addEventListener("click", copyCustomizedTemplate);
  }
  dom.form.addEventListener("input", () => {
    state.hasUserInteracted = true;
    updatePreviewFromForm();
  });
  if (dom.openPreviewBtnFab) {
    dom.openPreviewBtnFab.addEventListener("click", openPreviewInNewPage);
  }
  if (dom.logoSourceUploadBtn) {
    dom.logoSourceUploadBtn.addEventListener("click", () => setLogoSourceMode("upload"));
  }
  if (dom.logoSourceUrlBtn) {
    dom.logoSourceUrlBtn.addEventListener("click", () => setLogoSourceMode("url"));
  }
  dom.seoLanguageButtons.forEach((button) => {
    button.addEventListener("click", () => {
      state.hasUserInteracted = true;
      setSeoLanguageMode(button.getAttribute("data-seo-language-switch") || "auto");
      updatePreviewFromForm();
    });
  });
  if (dom.logoUrlInput) {
    dom.logoUrlInput.addEventListener("focus", () => setLogoSourceMode("url"));
    dom.logoUrlInput.addEventListener("input", () => {
      setLogoSourceMode("url");
      updateLogoUploadPrompt("");
    });
  }

  if (dom.previewCode && dom.previewLines) {
    dom.previewCode.addEventListener("scroll", syncPreviewLineScroll);
  }

  applySettingsToForm(DEFAULT_SETTINGS);
  updatePreviewFromForm();

  if (INITIAL_TEMPLATE_XML.trim()) {
    setLoadedTemplate(INITIAL_TEMPLATE_XML, CURRENT_TEMPLATE_FILE_NAME);
    return;
  }

  if (DASHBOARD_CONFIG.autoLoadCurrentTemplate !== false) {
    loadTemplateFromCurrentFile();
  }
}

function openPreviewInNewPage() {
  if (typeof state.xml !== "string" || !state.xml.trim()) {
    setStatus("Ø­Ù…Ù‘Ù„ Ù…Ù„Ù XML Ø£ÙˆÙ„Ø§Ù‹ Ù‚Ø¨Ù„ ÙØªØ­ Ø§Ù„Ù…Ø¹Ø§ÙŠÙ†Ø© Ø§Ù„Ù…Ù†ÙØµÙ„Ø©.", "error");
    return;
  }

  const settings = readSettingsFromForm();
  const previewXml = state.previewXml && state.previewXml.trim()
    ? state.previewXml
    : buildCanonicalTemplateXml(settings);

  const targetName = `blogePreview${Date.now()}`;
  const previewWindow = window.open("about:blank", targetName);

  if (!previewWindow) {
    setStatus("ØªØ¹Ø°Ø± ÙØªØ­ ØµÙØ­Ø© Ø§Ù„Ù…Ø¹Ø§ÙŠÙ†Ø©. ØªØ£ÙƒØ¯ Ù…Ù† Ø¹Ø¯Ù… Ø­Ø¸Ø± Ø§Ù„Ù†ÙˆØ§ÙØ° Ø§Ù„Ù…Ù†Ø¨Ø«Ù‚Ø©.", "error");
    return;
  }

  const form = document.createElement("form");
  form.method = "POST";
  form.action = PREVIEW_PAGE_ENDPOINT;
  form.target = targetName;
  form.style.display = "none";

  const xmlField = document.createElement("input");
  xmlField.type = "hidden";
  xmlField.name = "xml";
  xmlField.value = previewXml;

  const slugField = document.createElement("input");
  slugField.type = "hidden";
  slugField.name = "slug";
  slugField.value = new URLSearchParams(window.location.search).get("slug") || "";

  form.appendChild(xmlField);
  form.appendChild(slugField);
  document.body.appendChild(form);
  form.submit();
  form.remove();
}

async function handleTemplateFileSelection(event) {
  const file = event.target.files && event.target.files[0];
  if (!file) {
    return;
  }

  toggleUploadOverlay(true, {
    title: "جاري معالجة الملف",
    filename: file.name,
    status: "قراءة البيانات"
  });

  try {
    // Simulate some work for very fast local files so the user sees the progress bar
    let progress = 0;
    const interval = setInterval(() => {
      progress += Math.random() * 30;
      if (progress >= 90) {
        clearInterval(interval);
      } else {
        updateUploadProgress(progress);
      }
    }, 100);

    const xmlText = await file.text();

    clearInterval(interval);
    updateUploadProgress(100);

    setTimeout(() => {
      toggleUploadOverlay(false);
      setLoadedTemplate(xmlText, file.name);
    }, 400);
  } catch (error) {
    toggleUploadOverlay(false);
    setStatus("تعذر قراءة ملف XML. تأكد من أن الملف سليم ثم حاول مرة أخرى.", "error");
  }
}

async function handleLogoImageSelection(event) {
  const file = event.target.files && event.target.files[0];
  if (!file) {
    return;
  }

  if (file.size > MAX_LOGO_FILE_SIZE) {
    if (dom.logoFileInput) {
      dom.logoFileInput.value = "";
    }
    setStatus("The logo must be smaller than 3 MB.", "error");
    return;
  }

  try {
    setLogoSourceMode("upload");
    setLogoUploadBusy(true);
    const previousLogoUrl = dom.logoUrlInput ? dom.logoUrlInput.value.trim() : "";
    const uploadResult = await uploadLogoFile(file, previousLogoUrl);
    dom.logoUrlInput.value = uploadResult.url;
    if (!dom.logoAltInput.value.trim()) {
      dom.logoAltInput.value = file.name.replace(/\.[^.]+$/, "");
    }
    updateLogoUploadPrompt(uploadResult.fileName || file.name);
    state.hasUserInteracted = true;
    updatePreviewFromForm();
    setLogoUploadBusy(false);
    if (dom.logoFileInput) {
      dom.logoFileInput.value = "";
    }
    return setStatus("The logo was uploaded and saved in the project folder.", "success");
    setStatus("تم تحميل صورة الشعار داخل النموذج. سيتم تضمينها داخل ملف XML عند التصدير.", "success");
  } catch (error) {
    updateLogoUploadPrompt("");
    setLogoUploadBusy(false);
    if (dom.logoFileInput) {
      dom.logoFileInput.value = "";
    }
    return setStatus(error instanceof Error ? error.message : "Unable to upload the logo file.", "error");
    setStatus("تعذر قراءة صورة الشعار. جرّب صورة أخرى.", "error");
  }
}

async function loadTemplateFromCurrentFile() {
  if (INITIAL_TEMPLATE_XML.trim()) {
    setLoadedTemplate(INITIAL_TEMPLATE_XML, CURRENT_TEMPLATE_FILE_NAME);
    return;
  }

  setStatus(`أحاول تحميل الملف ${CURRENT_TEMPLATE_FILE_NAME} المرتبط بـ ${CURRENT_TEMPLATE_LABEL}...`, "default");

  toggleUploadOverlay(true, {
    title: "جاري تحميل القالب",
    filename: CURRENT_TEMPLATE_FILE_NAME,
    status: "جاري التنزيل"
  });

  try {
    const xhr = new XMLHttpRequest();
    xhr.open("GET", CURRENT_TEMPLATE_PATH, true);
    xhr.responseType = "text";

    const result = await new Promise((resolve, reject) => {
      xhr.onprogress = (event) => {
        if (event.lengthComputable) {
          updateUploadProgress((event.loaded / event.total) * 100);
        }
      };
      xhr.onload = () => {
        if (xhr.status >= 200 && xhr.status < 300) {
          resolve(xhr.responseText);
        } else {
          reject(new Error("Template fetch failed"));
        }
      };
      xhr.onerror = () => reject(new Error("Network error"));
      xhr.send();
    });

    updateUploadProgress(100);
    setTimeout(() => {
      toggleUploadOverlay(false);
      setLoadedTemplate(result, CURRENT_TEMPLATE_FILE_NAME);
    }, 400);
  } catch (error) {
    toggleUploadOverlay(false);
    setStatus(
      `تعذر تحميل ${CURRENT_TEMPLATE_FILE_NAME} تلقائيًا. افتح الصفحة عبر localhost/XAMPP أو ارفع الملف يدويًا.`,
      "error"
    );
  }
}

function setLoadedTemplate(xmlText, fileName) {
  if (typeof xmlText !== "string" || !xmlText.trim()) {
    setStatus("الملف فارغ أو غير صالح.", "error");
    return;
  }

  state.xml = xmlText;
  state.fileName = fileName || "blogger-template.xml";
  state.hasUserInteracted = false;
  clearAdminAutoSave();
  state.lastAutoSavedXml = "";

  const extracted = extractSettingsFromTemplate(xmlText);
  applySettingsToForm(extracted.settings);
  updatePreviewFromForm();

  state.detectedMode = extracted.modeLabel;

  dom.templateStateBadge.textContent = "تم التحميل";
  if (dom.templateFileName) {
    dom.templateFileName.textContent = state.fileName;
  }
  if (dom.templateModeLabel) {
    dom.templateModeLabel.textContent = extracted.modeLabel;
  }
  if (dom.downloadTemplateBtn) {
    dom.downloadTemplateBtn.disabled = false;
  }
  if (dom.copyTemplateBtn) {
    dom.copyTemplateBtn.disabled = false;
  }

  setStatus(extracted.message, "success");
}

function extractSettingsFromTemplate(xmlText) {
  const settings = cloneDefaultSettings();
  const embeddedConfig = extractEmbeddedCustomizerConfig(xmlText);
  const directConfig = extractDirectCustomizerConfig(xmlText);

  if (embeddedConfig) {
    mergeSettings(settings, embeddedConfig);
  }
  if (directConfig) {
    mergeSettings(settings, directConfig);
  }

  settings.colors.headerColor = extractColorValue(
    xmlText,
    VARIABLE_NAME_MAP.headerColor,
    settings.colors.headerColor
  );
  settings.colors.accentColor = extractColorValue(
    xmlText,
    VARIABLE_NAME_MAP.accentColor,
    settings.colors.accentColor
  );
  settings.colors.pageBgColor = extractColorValue(
    xmlText,
    VARIABLE_NAME_MAP.pageBgColor,
    settings.colors.pageBgColor
  );
  settings.colors.surfaceBgColor = extractColorValue(
    xmlText,
    VARIABLE_NAME_MAP.surfaceBgColor,
    settings.colors.surfaceBgColor
  );
  settings.colors.textMainColor = extractColorValue(
    xmlText,
    VARIABLE_NAME_MAP.textMainColor,
    settings.colors.textMainColor
  );

  const logoTag = extractTagByClass(xmlText, "img", "logo-img");
  if (logoTag) {
    settings.logoUrl = extractAttributeValue(logoTag, "src") || settings.logoUrl;
    settings.logoAlt = extractAttributeValue(logoTag, "alt") || settings.logoAlt;
  }

  if (!settings.seo.title) {
    const titleMatch = xmlText.match(/<title>([\s\S]*?)<\/title>/i);
    if (titleMatch) {
      const rawTitle = titleMatch[1].trim();
      if (!/<data:/i.test(rawTitle) && !/&lt;data:/i.test(rawTitle)) {
        settings.seo.title = decodeHtmlEntities(rawTitle);
      }
    }
  }

  if (!settings.seo.description) {
    const descTagPattern = /<meta\b[^>]*(?:name=["']description["'][^>]*content=(["'])([\s\S]*?)\1|content=(["'])([\s\S]*?)\3[^>]*name=["']description["'])[^>]*>/i;
    const descMatch = xmlText.match(descTagPattern);
    if (descMatch) {
      const content = descMatch[2] || descMatch[4];
      if (content) {
        settings.seo.description = decodeHtmlEntities(content).trim();
      }
    }
  }

  settings.seo.languageMode = extractSeoLanguageModeFromTemplate(xmlText, settings.seo.languageMode);

  const detectedApiKey = extractApiKeyFromTemplate(xmlText);
  if (detectedApiKey) {
    settings.apiKey = detectedApiKey;
  }

  const detectedKeyProviderUrl = extractKeyProviderUrlFromTemplate(xmlText);
  if (detectedKeyProviderUrl) {
    settings.keyProviderUrl = detectedKeyProviderUrl;
  }

  let modeLabel = "قالب Blogger عادي";
  let message =
    "تم تحميل القالب واستخراج الألوان والشعار الحالية. يمكنك الآن تعديل القيم ثم تنزيل XML جديد.";

  if (embeddedConfig) {
    modeLabel = "قالب معدل مسبقًا عبر الأداة";
    message =
      "تم العثور على إعدادات محفوظة مسبقًا داخل القالب، لذلك تمت استعادة الشعار والألوان وأكواد الإعلانات.";
  } else if (/(<b:widget\b[^>]*id=['"]HTML[1-4]['"])/i.test(xmlText) || /Header1/i.test(xmlText)) {
    modeLabel = "قالب يعتمد على عناصر Layout";
    message =
      "تم تحميل قالب يعتمد على عناصر Blogger القديمة. عند التصدير ستتم إزالة عناصر الشعار والإعلانات من Layout وتثبيتها داخل القالب.";
  }

  return { settings, modeLabel, message };
}

function extractEmbeddedCustomizerConfig(xmlText) {
  const configMatch = xmlText.match(
    /<script\b[^>]*id=(["'])bloge-customizer-config\1[^>]*>([\s\S]*?)<\/script>/i
  );

  if (!configMatch) {
    return null;
  }

  try {
    return JSON.parse(configMatch[2]);
  } catch (error) {
    return null;
  }
}

function extractDirectCustomizerConfig(xmlText) {
  const config = {};
  const ads = extractAdSettingsFromTemplate(xmlText);
  const seoHeader = extractSeoHeaderFromTemplate(xmlText);

  if (Object.keys(ads).length > 0) {
    config.ads = ads;
  }

  if (typeof seoHeader === "string") {
    config.seo = {
      header: seoHeader,
    };
  }

  return config;
}

function extractAdSettingsFromTemplate(xmlText) {
  return SLOT_CONFIG.reduce((ads, slotConfig) => {
    const snippet = extractFixedAdContent(xmlText, slotConfig);
    if (snippet !== null) {
      ads[slotConfig.slot] = snippet;
    }
    return ads;
  }, {});
}

function extractFixedAdContent(xmlText, slotConfig) {
  const markerPattern = new RegExp(
    `<!-- BLOGE_CUSTOMIZER_${escapeRegExp(slotConfig.markerKey)}_START -->([\\s\\S]*?)<!-- BLOGE_CUSTOMIZER_${escapeRegExp(slotConfig.markerKey)}_END -->`,
    "i"
  );
  const markerMatch = String(xmlText || "").match(markerPattern);
  const adBlock = markerMatch ? markerMatch[1] : "";

  if (!adBlock) {
    return null;
  }

  const contentPattern = new RegExp(
    `<div\\b[^>]*data-bloge-fixed-ad=(["'])${escapeRegExp(slotConfig.slot)}\\1[^>]*>([\\s\\S]*?)<\\/div>\\s*<p\\b[^>]*class=(["'])ad-space-placeholder\\3[^>]*>`,
    "i"
  );
  const contentMatch = adBlock.match(contentPattern);
  if (!contentMatch) {
    return "";
  }

  return unindentMultilineText(contentMatch[2]).trim();
}

function extractSeoHeaderFromTemplate(xmlText) {
  return extractMarkedTemplateSegment(
    xmlText,
    "<!-- BLOGE_CUSTOMIZER_SEO_HEADER_START -->",
    "<!-- BLOGE_CUSTOMIZER_SEO_HEADER_END -->"
  );
}

function extractMarkedTemplateSegment(xmlText, startMarker, endMarker) {
  const source = String(xmlText || "");
  const startIndex = source.indexOf(startMarker);

  if (startIndex === -1) {
    return null;
  }

  const contentStart = startIndex + startMarker.length;
  const endIndex = source.indexOf(endMarker, contentStart);

  if (endIndex === -1) {
    return null;
  }

  return source.slice(contentStart, endIndex).trim();
}

function unindentMultilineText(value) {
  const rawText = String(value || "").replace(/^\s*\n/, "").replace(/\n\s*$/, "");
  if (!rawText) {
    return "";
  }

  const lines = rawText.split(/\r?\n/);
  const indents = lines
    .filter((line) => line.trim())
    .map((line) => {
      const match = line.match(/^\s*/);
      return match ? match[0].length : 0;
    });

  const smallestIndent = indents.length ? Math.min(...indents) : 0;
  return lines.map((line) => line.slice(smallestIndent)).join("\n");
}

function extractTagByClass(xmlText, tagName, className) {
  const pattern = new RegExp(
    `<${tagName}\\b[^>]*class=(["'])[^"']*\\b${escapeRegExp(className)}\\b[^"']*\\1[^>]*>`,
    "i"
  );
  const match = xmlText.match(pattern);
  return match ? match[0] : "";
}

function extractAttributeValue(tagText, attributeName) {
  if (!tagText) {
    return "";
  }

  const pattern = new RegExp(`${escapeRegExp(attributeName)}=(["'])(.*?)\\1`, "i");
  const match = tagText.match(pattern);
  return match ? decodeHtmlEntities(match[2]) : "";
}

function extractColorValue(xmlText, variableName, fallback) {
  const pattern = new RegExp(
    `<Variable\\b[^>]*name=(["'])${escapeRegExp(variableName)}\\1[^>]*value=(["'])(.*?)\\2[^>]*\\/?>`,
    "i"
  );
  const match = xmlText.match(pattern);
  const color = match ? decodeHtmlEntities(match[3]).trim() : "";
  return /^#[0-9a-f]{6}$/i.test(color) ? color : fallback;
}

function extractSeoLanguageModeFromTemplate(xmlText, fallback = DEFAULT_SETTINGS.seo.languageMode) {
  const embeddedModePattern =
    /<meta\b[^>]*name=(["'])bloge-page-language-mode\1[^>]*content=(["'])(.*?)\2[^>]*\/?>/i;
  const embeddedModeMatch = xmlText.match(embeddedModePattern);
  if (embeddedModeMatch && embeddedModeMatch[3]) {
    return normalizeSeoLanguageMode(decodeHtmlEntities(embeddedModeMatch[3]));
  }

  const htmlTagMatch = xmlText.match(/<html\b([^>]*)>/i);
  if (!htmlTagMatch) {
    return normalizeSeoLanguageMode(fallback);
  }

  const htmlTag = htmlTagMatch[0];
  const langValue = extractAttributeValue(htmlTag, "lang");
  const dirValue = extractAttributeValue(htmlTag, "dir");

  if (langValue === "ar" || dirValue === "rtl") {
    return "ar";
  }

  if (langValue === "en" || dirValue === "ltr") {
    return "en";
  }

  return normalizeSeoLanguageMode(fallback);
}

function applySettingsToForm(settings) {
  dom.logoUrlInput.value = settings.logoUrl || "";
  dom.logoAltInput.value = settings.logoAlt || "";
  if (dom.apiKeyInput) {
    dom.apiKeyInput.value = settings.apiKey || "";
  }
  if (dom.keyProviderUrlInput) {
    dom.keyProviderUrlInput.value = settings.keyProviderUrl || "";
  }
  setLogoSourceMode("upload");
  updateLogoUploadPrompt(extractLogoFileLabel(settings.logoUrl));

  Object.entries(COLOR_FIELD_MAP).forEach(([key, fieldId]) => {
    const field = document.getElementById(fieldId);
    if (field) {
      field.value = settings.colors[key] || DEFAULT_SETTINGS.colors[key];
    }
  });

  if (dom.seoTitleInput) dom.seoTitleInput.value = settings.seo?.title || "";
  if (dom.seoDescInput) dom.seoDescInput.value = settings.seo?.description || "";
  if (dom.seoHeaderInput) dom.seoHeaderInput.value = settings.seo?.header || "";
  setSeoLanguageMode(settings.seo?.languageMode || DEFAULT_SETTINGS.seo.languageMode);

  if (AD_EDITING_ENABLED) {
    SLOT_CONFIG.forEach(({ slot, inputId }) => {
      const field = document.getElementById(inputId);
      if (field) {
        field.value = settings.ads[slot] || "";
      }
    });
  }
}

function readSettingsFromForm() {
  const settings = cloneDefaultSettings();

  settings.logoUrl = dom.logoUrlInput.value.trim() || DEFAULT_SETTINGS.logoUrl;
  settings.logoAlt = dom.logoAltInput.value.trim() || DEFAULT_SETTINGS.logoAlt;
  settings.apiKey = dom.apiKeyInput ? dom.apiKeyInput.value.trim() : "";
  settings.keyProviderUrl = dom.keyProviderUrlInput ? dom.keyProviderUrlInput.value.trim() : "";

  settings.seo = {
    title: dom.seoTitleInput ? dom.seoTitleInput.value.trim() : "",
    description: dom.seoDescInput ? dom.seoDescInput.value.trim() : "",
    header: dom.seoHeaderInput ? dom.seoHeaderInput.value.trim() : "",
    languageMode: normalizeSeoLanguageMode(
      dom.seoLanguageInput ? dom.seoLanguageInput.value : DEFAULT_SETTINGS.seo.languageMode
    ),
  };

  Object.entries(COLOR_FIELD_MAP).forEach(([key, fieldId]) => {
    const field = document.getElementById(fieldId);
    settings.colors[key] = normalizeHexColor(field ? field.value : "", DEFAULT_SETTINGS.colors[key]);
  });

  if (AD_EDITING_ENABLED) {
    SLOT_CONFIG.forEach(({ slot, inputId }) => {
      const field = document.getElementById(inputId);
      settings.ads[slot] = normalizeAdSnippet(field ? field.value : "");
    });
  }

  return settings;
}

function setLogoSourceMode(mode) {
  const normalizedMode = mode === "upload" ? "upload" : "url";
  state.logoSourceMode = normalizedMode;

  if (dom.logoSourceUploadBtn) {
    dom.logoSourceUploadBtn.classList.toggle("bg-white", normalizedMode === "upload");
    dom.logoSourceUploadBtn.classList.toggle("text-primary", normalizedMode === "upload");
    dom.logoSourceUploadBtn.classList.toggle("shadow-sm", normalizedMode === "upload");
    dom.logoSourceUploadBtn.classList.toggle("text-slate-500", normalizedMode !== "upload");
    dom.logoSourceUploadBtn.classList.toggle("hover:text-primary", normalizedMode !== "upload");
  }

  if (dom.logoSourceUrlBtn) {
    dom.logoSourceUrlBtn.classList.toggle("bg-white", normalizedMode === "url");
    dom.logoSourceUrlBtn.classList.toggle("text-primary", normalizedMode === "url");
    dom.logoSourceUrlBtn.classList.toggle("shadow-sm", normalizedMode === "url");
    dom.logoSourceUrlBtn.classList.toggle("text-slate-500", normalizedMode !== "url");
    dom.logoSourceUrlBtn.classList.toggle("hover:text-primary", normalizedMode !== "url");
  }

  if (dom.logoUploadPanel) {
    dom.logoUploadPanel.classList.toggle("hidden", normalizedMode !== "upload");
  }

  if (dom.logoUrlPanel) {
    dom.logoUrlPanel.classList.toggle("hidden", normalizedMode !== "url");
  }
}

function detectLogoSourceMode(logoUrl) {
  const normalizedUrl = typeof logoUrl === "string" ? logoUrl.trim().toLowerCase() : "";

  if (
    normalizedUrl.startsWith("data:image/") ||
    normalizedUrl.includes("/uploads/logos/") ||
    normalizedUrl.includes("\\uploads\\logos\\") ||
    normalizedUrl.startsWith("uploads/logos/")
  ) {
    return "upload";
  }

  return "url";
}

function updateLogoUploadPrompt(fileLabel) {
  if (dom.logoUploadTitle) {
    dom.logoUploadTitle.textContent = fileLabel ? "Logo Uploaded" : "Choose Logo File";
  }

  if (dom.logoUploadSubtitle) {
    dom.logoUploadSubtitle.textContent = fileLabel
      ? String(fileLabel)
      : "Upload PNG, JPG, WEBP, or GIF (max 3 MB)";
  }
}

function extractLogoFileLabel(logoUrl) {
  const rawUrl = typeof logoUrl === "string" ? logoUrl.trim() : "";
  if (!rawUrl) {
    return "";
  }

  if (detectLogoSourceMode(rawUrl) !== "upload") {
    return "";
  }

  const normalizedUrl = rawUrl.split("?")[0];
  const segments = normalizedUrl.split(/[\\/]/).filter(Boolean);
  const lastSegment = segments[segments.length - 1] || "";

  if (!lastSegment || /^https?:$/i.test(lastSegment)) {
    return "";
  }

  return decodeURIComponent(lastSegment);
}

function setLogoUploadBusy(isBusy) {
  if (dom.logoFileInput) {
    dom.logoFileInput.disabled = isBusy;
  }
  if (dom.logoSourceUploadBtn) {
    dom.logoSourceUploadBtn.disabled = isBusy;
  }
  if (dom.logoSourceUrlBtn) {
    dom.logoSourceUrlBtn.disabled = isBusy;
  }

  if (isBusy) {
    updateLogoUploadPrompt("Uploading...");
  }
}

async function uploadLogoFile(file, previousLogoUrl = "") {
  if (!(file instanceof File)) {
    throw new Error("Please choose a valid logo file.");
  }

  if (!CSRF_TOKEN) {
    throw new Error("The upload token is missing. Refresh the page and try again.");
  }

  toggleUploadOverlay(true, {
    title: "جاري رفع الشعار",
    filename: file.name,
    status: "بدء"
  });

  return new Promise((resolve, reject) => {
    const formData = new FormData();
    formData.append("csrf_token", CSRF_TOKEN);
    formData.append("logo", file);
    formData.append("previous_logo_url", typeof previousLogoUrl === "string" ? previousLogoUrl : "");

    const xhr = new XMLHttpRequest();
    xhr.open("POST", LOGO_UPLOAD_ENDPOINT, true);
    xhr.withCredentials = true;

    xhr.upload.onprogress = (event) => {
      if (event.lengthComputable) {
        const percent = (event.loaded / event.total) * 100;
        updateUploadProgress(percent);
        if (dom.uploadProgressStatus) {
          dom.uploadProgressStatus.textContent = percent < 100 ? "جاري الرفع" : "جاري المعالجة";
        }
      }
    };

    xhr.onload = () => {
      toggleUploadOverlay(false);
      let payload = null;
      try {
        payload = JSON.parse(xhr.responseText);
      } catch (e) {
        payload = null;
      }

      if (xhr.status >= 200 && xhr.status < 300 && payload && payload.success === true) {
        resolve(payload);
      } else {
        const errorMsg = payload && payload.message ? payload.message : "Unable to upload the logo file.";
        reject(new Error(errorMsg));
      }
    };

    xhr.onerror = () => {
      toggleUploadOverlay(false);
      reject(new Error("Network error occurred during upload."));
    };

    xhr.onabort = () => {
      toggleUploadOverlay(false);
      reject(new Error("Upload aborted."));
    };

    xhr.send(formData);
  });
}

function updatePreviewFromForm() {
  const settings = readSettingsFromForm();

  if (dom.previewLogo) dom.previewLogo.src = settings.logoUrl || DEFAULT_SETTINGS.logoUrl;
  if (dom.previewLogo) dom.previewLogo.alt = settings.logoAlt || DEFAULT_SETTINGS.logoAlt;
  if (dom.previewBanner) {
    dom.previewBanner.textContent = summarizeAdSnippet(settings.ads.top, "Top Banner");
  }

  if (dom.previewRoot) {
    dom.previewRoot.style.setProperty("--preview-header", settings.colors.headerColor);
    dom.previewRoot.style.setProperty("--preview-accent", settings.colors.accentColor);
    dom.previewRoot.style.setProperty("--preview-surface", settings.colors.surfaceBgColor);
    dom.previewRoot.style.background = `linear-gradient(180deg, ${applyAlpha(
      settings.colors.surfaceBgColor,
      0.96
    )}, ${applyAlpha(settings.colors.pageBgColor, 0.96)})`;
    dom.previewRoot.style.color = settings.colors.textMainColor;
  }
  syncCustomizerThemeMeta(settings.colors.headerColor);

  if (AD_EDITING_ENABLED) {
    SLOT_CONFIG.forEach(({ slot, summaryId, emptyLabel }) => {
      const summaryNode = document.getElementById(summaryId);
      if (!summaryNode) {
        return;
      }

      summaryNode.textContent = summarizeAdSnippet(settings.ads[slot], emptyLabel);
    });
  }

  renderXmlPreview(settings);
}

function renderXmlPreview(settings) {
  if (!dom.previewFrame) {
    return;
  }

  const hasXml = typeof state.xml === "string" && state.xml.trim().length > 0;
  const previewXml = hasXml
    ? buildCanonicalTemplateXml(settings)
    : "";
  state.previewXml = previewXml;
  const validation = hasXml ? validateXmlString(previewXml) : { valid: true, message: "" };

  if (dom.previewStatus) {
    dom.previewStatus.textContent = !hasXml ? "Waiting" : validation.valid ? "Rendering" : "Preview Error";
    dom.previewStatus.className = !hasXml
      ? "px-3 py-1 rounded-full bg-amber-50 text-amber-600 text-[10px] font-bold uppercase tracking-widest"
      : validation.valid
        ? "px-3 py-1 rounded-full bg-sky-50 text-sky-700 text-[10px] font-bold uppercase tracking-widest"
        : "px-3 py-1 rounded-full bg-red-50 text-red-700 text-[10px] font-bold uppercase tracking-widest";
  }

  if (!hasXml) {
    clearAdminAutoSave();
    dom.previewFrame.srcdoc = buildVisualPreviewFallback(false, "");
    return;
  }

  if (!validation.valid) {
    clearAdminAutoSave();
    dom.previewFrame.srcdoc = buildVisualPreviewFallback(true, validation.message);
    return;
  }

  scheduleAdminAutoSave(previewXml);

  const requestId = state.previewRequestId + 1;
  state.previewRequestId = requestId;

  if (dom.previewStatus) {
    dom.previewStatus.textContent = "PREVIEW READY";
    dom.previewStatus.className = "px-3 py-1 rounded-full bg-amber-50 text-amber-600 text-[10px] font-bold uppercase tracking-widest";
  }

  requestServerVisualPreview(previewXml)
    .then((html) => {
      if (requestId !== state.previewRequestId) {
        return;
      }

      dom.previewFrame.srcdoc = html;

      if (dom.previewStatus) {
        dom.previewStatus.textContent = "PREVIEW READY";
        dom.previewStatus.className = "px-3 py-1 rounded-full bg-amber-50 text-amber-600 text-[10px] font-bold uppercase tracking-widest";
      }
    })
    .catch(() => {
      if (requestId !== state.previewRequestId) {
        return;
      }

      dom.previewFrame.srcdoc = buildVisualPreviewFallback(true, "Unable to render the original template preview.");

      if (dom.previewStatus) {
        dom.previewStatus.textContent = "Preview Error";
        dom.previewStatus.className = "px-3 py-1 rounded-full bg-red-50 text-red-700 text-[10px] font-bold uppercase tracking-widest";
      }
    });
}

function clearAdminAutoSave() {
  if (state.autoSaveTimer) {
    window.clearTimeout(state.autoSaveTimer);
    state.autoSaveTimer = null;
  }
  state.pendingAutoSaveXml = "";
}

function scheduleAdminAutoSave(previewXml) {
  if (!IS_ADMIN || !SAVE_TEMPLATE_ENDPOINT || !TEMPLATE_SLUG || !CSRF_TOKEN || !state.hasUserInteracted) {
    return;
  }

  const normalizedXml = typeof previewXml === "string" ? previewXml.trim() : "";
  if (!normalizedXml || normalizedXml === state.lastAutoSavedXml) {
    return;
  }

  state.pendingAutoSaveXml = normalizedXml;

  if (state.autoSaveTimer) {
    window.clearTimeout(state.autoSaveTimer);
  }

  state.autoSaveTimer = window.setTimeout(() => {
    void flushAdminAutoSave();
  }, AUTO_SAVE_DEBOUNCE_MS);
}

async function flushAdminAutoSave() {
  state.autoSaveTimer = null;
  const xmlToSave = state.pendingAutoSaveXml;
  if (!xmlToSave) {
    return;
  }

  state.pendingAutoSaveXml = "";
  const requestId = state.autoSaveRequestId + 1;
  state.autoSaveRequestId = requestId;

  try {
    const response = await fetch(SAVE_TEMPLATE_ENDPOINT, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      credentials: "same-origin",
      body: JSON.stringify({
        slug: TEMPLATE_SLUG,
        xml: xmlToSave,
        csrf_token: CSRF_TOKEN,
      }),
    });

    let payload = null;
    try {
      payload = await response.json();
    } catch (_error) {
      payload = null;
    }

    if (!response.ok || !payload || payload.success !== true) {
      throw new Error(
        payload && typeof payload.message === "string" && payload.message.trim()
          ? payload.message.trim()
          : "Unable to save template changes."
      );
    }

    if (requestId !== state.autoSaveRequestId) {
      return;
    }

    state.lastAutoSavedXml = xmlToSave;
    state.xml = xmlToSave;
    if (dom.templateModeLabel) {
      dom.templateModeLabel.textContent = "Synced";
    }
  } catch (error) {
    if (requestId !== state.autoSaveRequestId) {
      return;
    }

    setStatus(error instanceof Error ? error.message : "Unable to save template changes.", "error");
  }
}

function ensureXmlDeclaration(transformedXml, sourceXml) {
  const sourceText = String(sourceXml || "");
  const transformedText = String(transformedXml || "").replace(/^\uFEFF/, "");
  const declarationMatch = sourceText.match(/^\s*(<\?xml[\s\S]*?\?>)/i);
  const declaration = declarationMatch
    ? declarationMatch[1].trim()
    : '<?xml version="1.0" encoding="UTF-8" ?>';
  const normalizedBody = transformedText.replace(/^\s*<\?xml[\s\S]*?\?>\s*/i, "").trimStart();

  return `${declaration}\n${normalizedBody}`;
}

function buildCanonicalTemplateXml(settings) {
  return ensureXmlDeclaration(transformTemplate(state.xml, settings), state.xml);
}

async function requestServerVisualPreview(previewXml) {
  const response = await fetch(PREVIEW_RENDER_ENDPOINT, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
    },
    credentials: "same-origin",
    body: JSON.stringify({ xml: previewXml }),
  });

  const payload = await response.json();
  if (!response.ok || !payload || payload.ok !== true || typeof payload.html !== "string") {
    throw new Error(payload && payload.message ? payload.message : "Preview render failed");
  }

  return payload.html;
}

function buildVisualPreviewDocument(xmlText, settings) {
  const previewSkin = extractPreviewSkinCss(xmlText);
  const previewFonts = extractPreviewFontLinks(xmlText);
  const previewBody = extractPreviewBodyMarkup(xmlText);
  const pageBgColor = normalizeHexColor(settings.colors.pageBgColor, DEFAULT_SETTINGS.colors.pageBgColor);
  const previewSupportCss = `
html, body {
  margin: 0;
  min-height: 100%;
}
body.preview-render {
  background: ${pageBgColor};
}
.preview-widget-placeholder {
  margin: 18px auto;
  padding: 18px 20px;
  max-width: min(92%, 960px);
  border: 1px dashed rgba(23, 22, 79, 0.16);
  background: rgba(255, 255, 255, 0.82);
  color: #51607a;
  border-radius: 16px;
  text-align: center;
  font-weight: 700;
}
.preview-badge-logo {
  width: 24px;
  height: 24px;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 10px;
  font-weight: 800;
  color: #fff;
  background: linear-gradient(135deg, var(--primary-purple, #30204d), var(--primary-green, #b42478));
  flex: 0 0 auto;
}
.preview-inline-ad-label {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 96px;
  min-height: 38px;
  padding: 8px 14px;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.14);
  color: #fff;
  font-weight: 700;
}
a {
  cursor: default;
}
`;
  let lang = 'ar';
  let dir = 'rtl';
  if (settings && settings.seo && settings.seo.languageMode) {
    if (settings.seo.languageMode === 'en') {
      lang = 'en';
      dir = 'ltr';
    } else if (settings.seo.languageMode === 'ar') {
      lang = 'ar';
      dir = 'rtl';
    } else {
      lang = (navigator.language || navigator.userLanguage || '').toLowerCase().startsWith('ar') ? 'ar' : 'en';
      dir = lang === 'ar' ? 'rtl' : 'ltr';
    }
  } else {
    lang = (navigator.language || navigator.userLanguage || '').toLowerCase().startsWith('ar') ? 'ar' : 'en';
    dir = lang === 'ar' ? 'rtl' : 'ltr';
  }

  return `<!DOCTYPE html>
<html lang="${lang}" dir="${dir}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  ${previewFonts}
  <style>${previewSkin}</style>
  <style>${previewSupportCss}</style>
</head>
<body class="${previewBody.bodyClass} preview-render">
${previewBody.html}
</body>
</html>`;
}

function buildVisualPreviewFallback(hasXml, message) {
  const isAr = (navigator.language || navigator.userLanguage || '').toLowerCase().startsWith('ar');
  const lang = isAr ? 'ar' : 'en';
  const dir = isAr ? 'rtl' : 'ltr';

  if (!hasXml) {
    return `<!DOCTYPE html>
<html lang="${lang}" dir="${dir}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    html, body {
      margin: 0;
      width: 100%;
      height: 100%;
      background: #f7f5fc;
    }
  </style>
</head>
<body></body>
</html>`;
  }

  const title = hasXml ? "تعذر إنشاء معاينة مرئية لهذا القالب." : "قم بتحميل ملف XML لعرض المعاينة هنا.";
  const details = hasXml && message ? message : "سيظهر الشكل النهائي هنا بعد تحميل القالب.";

  return `<!DOCTYPE html>
<html lang="${lang}" dir="${dir}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { margin:0; font-family: Arial, sans-serif; background:#f7f5fc; color:#17164f; }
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
      <h1>${escapeHtmlForPreview(title)}</h1>
      <p>${escapeHtmlForPreview(details)}</p>
    </div>
  </div>
</body>
</html>`;
}

function extractPreviewSkinCss(xmlText) {
  const skinMatch = String(xmlText || "").match(/<b:skin><!\[CDATA\[([\s\S]*?)\]\]><\/b:skin>/i);
  const rawSkin = skinMatch ? skinMatch[1] : "";

  return rawSkin
    .replace(/<Variable\b[^>]*\/>\s*/gi, "")
    .replace(/<Group\b[^>]*\/>\s*/gi, "")
    .trim();
}

function extractPreviewFontLinks(xmlText) {
  const linkMatches = String(xmlText || "").match(/<link\b[^>]*href=['"][^'"]*fonts\.googleapis[^'"]*['"][^>]*\/?>/gi);
  return linkMatches ? linkMatches.join("\n") : "";
}

function extractPreviewBodyMarkup(xmlText) {
  const bodyMatch = String(xmlText || "").match(/<body\b([^>]*)>([\s\S]*?)<\/body>/i);
  const bodyAttributes = bodyMatch ? bodyMatch[1] : "";
  const bodyClassMatch = bodyAttributes.match(/\bclass=(["'])(.*?)\1/i);
  const bodyClass = bodyClassMatch ? bodyClassMatch[2] : "";
  let bodyHtml = bodyMatch ? bodyMatch[2] : "";

  bodyHtml = sanitizePreviewMarkup(bodyHtml);

  const wrapper = document.createElement("div");
  wrapper.innerHTML = bodyHtml;
  hydratePreviewMarkup(wrapper);

  return {
    bodyClass,
    html: wrapper.innerHTML,
  };
}

function sanitizePreviewMarkup(markup) {
  let output = String(markup || "");

  output = output.replace(/<script\b[\s\S]*?<\/script>/gi, "");
  output = output.replace(/<style\b[\s\S]*?<\/style>/gi, "");
  output = output.replace(/<b:include\b[^>]*\/>/gi, "");
  output = output.replace(/<b:section\b[^>]*>/gi, "");
  output = output.replace(/<\/b:section>/gi, "");
  output = output.replace(/<b:includable\b[^>]*>[\s\S]*?<\/b:includable>/gi, "");
  output = output.replace(/<b:widget\b([^>]*)\/>/gi, (_match, attrs) => createPreviewWidgetPlaceholder(attrs));
  output = output.replace(/<b:widget\b([^>]*)>[\s\S]*?<\/b:widget>/gi, (_match, attrs) => createPreviewWidgetPlaceholder(attrs));
  output = output.replace(/<data:[^>]+\/>/gi, "");
  output = output.replace(/\sexpr:href=(["'])(.*?)\1/gi, ' href="#"');
  output = output.replace(/\sexpr:src=(["'])(.*?)\1/gi, ' src=""');
  output = output.replace(/\sexpr:[\w:-]+=(["'])(.*?)\1/gi, "");
  output = expandNonVoidSelfClosingTags(output);

  const wrapper = document.createElement("div");
  wrapper.innerHTML = output;

  wrapper.querySelectorAll("*").forEach((element) => {
    Array.from(element.attributes).forEach((attribute) => {
      if (/^on/i.test(attribute.name)) {
        element.removeAttribute(attribute.name);
      }
    });
  });

  return wrapper.innerHTML;
}

function createPreviewWidgetPlaceholder(rawAttributes) {
  const idMatch = String(rawAttributes || "").match(/\bid=(["'])(.*?)\1/i);
  const titleMatch = String(rawAttributes || "").match(/\btitle=(["'])(.*?)\1/i);
  const label = decodeHtmlEntities(titleMatch ? titleMatch[2] : idMatch ? idMatch[2] : "Widget");

  return `<div class="preview-widget-placeholder">${escapeHtmlForPreview(label)}</div>`;
}

function expandNonVoidSelfClosingTags(markup) {
  const voidTagNames = new Set([
    "area", "base", "br", "col", "embed", "hr", "img", "input",
    "link", "meta", "param", "source", "track", "wbr"
  ]);

  return String(markup).replace(/<([A-Za-z][\w:-]*)(\b[^<>]*?)\/>/g, (fullMatch, tagName, rawAttrs = "") => {
    const normalizedTagName = String(tagName).toLowerCase();
    if (normalizedTagName.includes(":") || voidTagNames.has(normalizedTagName)) {
      return fullMatch;
    }

    return `<${tagName}${rawAttrs}></${tagName}>`;
  });
}

function hydratePreviewMarkup(wrapper) {
  const leagues = wrapper.querySelector("#leagues-container");
  if (leagues) {
    leagues.innerHTML = [
      ["PL", "الدوري الإنجليزي الممتاز"],
      ["LL", "الدوري الإسباني"],
      ["CL", "دوري أبطال أوروبا"],
      ["SA", "الدوري السعودي"],
      ["FR", "الدوري الفرنسي"],
    ].map(([shortName, title]) => `
      <li>
        <a href="#">
          <span class="preview-badge-logo">${shortName}</span>
          <span>${escapeHtmlForPreview(title)}</span>
        </a>
      </li>
    `).join("");
  }

  const matches = wrapper.querySelector("#matches-container");
  if (matches) {
    matches.innerHTML = createPreviewMatchesMarkup();
  }

  const latestNews = wrapper.querySelector("#latest-news-container");
  if (latestNews) {
    latestNews.innerHTML = createPreviewNewsGridMarkup();
  }

  const matchHero = wrapper.querySelector("#match-hero");
  if (matchHero) {
    matchHero.innerHTML = createPreviewMatchHeroMarkup();
  }

  const broadcast = wrapper.querySelector("#broadcast-container");
  if (broadcast) {
    broadcast.innerHTML = createPreviewBroadcastMarkup();
  }

  const articleContent = wrapper.querySelector("#article-content");
  if (articleContent) {
    articleContent.innerHTML = createPreviewArticleMarkup();
  }

  const newsArticle = wrapper.querySelector("#news-article");
  if (newsArticle) {
    newsArticle.innerHTML = createPreviewNewsArticleMarkup();
  }

  const blogDefault = wrapper.querySelector(".bloge-default-page");
  if (blogDefault) {
    blogDefault.innerHTML = `<div class="preview-widget-placeholder">معاينة محتوى المدونة الافتراضي</div>`;
  }

  const themeToggleButton = wrapper.querySelector("#theme-toggle-btn");
  if (themeToggleButton) {
    themeToggleButton.innerHTML = "☼";
    themeToggleButton.setAttribute("title", "Theme Preview");
  }

  wrapper.querySelectorAll("a").forEach((anchor) => {
    anchor.setAttribute("href", "#");
  });
}

function createPreviewMatchesMarkup() {
  const sampleMatches = [
    {
      right: { name: "Editorial United", badge: "EU", start: "#30204d", end: "#b42478" },
      left: { name: "Narrative City", badge: "NC", start: "#1b4e85", end: "#5d8bd6" },
      center: "2 - 1",
      status: "مباشر",
      live: true,
    },
    {
      right: { name: "Portfolio Club", badge: "PC", start: "#7b3fe4", end: "#b18cff" },
      left: { name: "Creative FC", badge: "CF", start: "#0f7a44", end: "#38c980" },
      center: "21:00",
      status: "اليوم",
      live: false,
    },
    {
      right: { name: "Retail Core", badge: "RC", start: "#d84557", end: "#ff8a8a" },
      left: { name: "Global Schema", badge: "GS", start: "#0f1622", end: "#43516a" },
      center: "18:30",
      status: "قريباً",
      live: false,
    },
  ];

  return sampleMatches
    .map((match, index) => `
      <div class="match-card" data-match-id="${index + 1}">
        <div class="team team-right">
          <img class="team-img" src="${buildPreviewLogoDataUri(match.right.badge, match.right.start, match.right.end)}" alt="${escapeHtmlForPreview(match.right.name)}">
          <div class="team-name">${escapeHtmlForPreview(match.right.name)}</div>
        </div>
        <div class="match-center">
          <div class="match-badge ${match.live ? "live" : ""}">${escapeHtmlForPreview(match.status)}</div>
          <div class="match-time"><span class="${match.live ? "score-live" : "score"}">${escapeHtmlForPreview((document.documentElement.dir === 'rtl' && match.center.includes(' - ')) ? match.center.split(' - ').reverse().join(' - ') : match.center)}</span></div>
        </div>
        <div class="team team-left">
          <div class="team-name">${escapeHtmlForPreview(match.left.name)}</div>
          <img class="team-img" src="${buildPreviewLogoDataUri(match.left.badge, match.left.start, match.left.end)}" alt="${escapeHtmlForPreview(match.left.name)}">
        </div>
      </div>
    `)
    .join("");
}

function createPreviewNewsGridMarkup() {
  const sampleNews = [
    "تخصيص الشعار والألوان أصبح متزامناً مباشرة مع القالب",
    "معاينة حيّة للمحتوى بعد التعديل قبل تصدير ملف XML",
    "تهيئة مساحات الإعلانات داخل التصميم بنفس شكل القالب",
    "تجربة عرض أسرع للمستخدم النهائي على جميع الأجهزة",
  ];

  return sampleNews
    .map((title, index) => `
      <article class="news-card" data-news-id="${index + 1}">
        <a class="news-card-link" href="#">
          <img class="news-card-image" src="${buildPreviewArtworkDataUri(`NEWS ${index + 1}`, index)}" alt="${escapeHtmlForPreview(title)}">
          <div class="news-card-content">
            <h3 class="news-card-title">${escapeHtmlForPreview(title)}</h3>
          </div>
        </a>
      </article>
    `)
    .join("");
}

function createPreviewMatchHeroMarkup() {
  return `
    <div class="match-hero-stage">
      <div class="hero-teams">
        <div class="hero-team">
          <img src="${buildPreviewLogoDataUri("EN", "#30204d", "#b42478")}" alt="Editorial Narrative">
          <h2>Editorial Narrative</h2>
        </div>
        <div class="hero-versus">
          <span class="hero-score-value">${(document.documentElement.dir === 'rtl') ? "1 - 2" : "2 - 1"}</span>
          <small>LIVE PREVIEW</small>
        </div>
        <div class="hero-team">
          <img src="${buildPreviewLogoDataUri("VP", "#1b4e85", "#5d8bd6")}" alt="Visual Portfolio">
          <h2>Visual Portfolio</h2>
        </div>
      </div>
    </div>
  `;
}

function createPreviewBroadcastMarkup() {
  return `
    <div class="broadcast-placeholder">
      <div class="broadcast-monitor">
        <svg class="broadcast-monitor-svg" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <rect x="12" y="18" width="72" height="46" rx="10" fill="#141926"/>
          <rect x="18" y="24" width="60" height="34" rx="7" fill="#1d2333"/>
          <path d="M41 35.5V46.5L54 41L41 35.5Z" fill="#A98BFF"/>
          <rect x="30" y="70" width="36" height="6" rx="3" fill="#2A3146"/>
        </svg>
      </div>
      <p>منطقة عرض مرئية للبث أو الفيديو داخل القالب بعد التخصيص.</p>
      <span class="preview-inline-ad-label">Preview</span>
    </div>
  `;
}

function createPreviewArticleMarkup() {
  return `
    <p>هذه معاينة مرئية للمحتوى الذي سيظهر داخل القالب بعد تطبيق الألوان والشعار ومساحات الإعلانات على ملف XML.</p>
    <p>يمكنك تعديل القيم من الجهة اليسرى، وستتحدث المعاينة مباشرة بنفس البنية العامة للقالب بدل عرض الكود الخام.</p>
    <p>عند التصدير، سيتم إنشاء ملف XML النهائي بنفس الإعدادات الحالية الجاهزة للرفع إلى Blogger.</p>
  `;
}

function createPreviewNewsArticleMarkup() {
  return `
    <div class="news-article-head">
      <time datetime="2026-04-07">7 أبريل 2026</time>
      <h1>المعاينة المرئية أصبحت تعرض شكل القالب بدل كود XML</h1>
    </div>
    <div class="news-article-media">
      <img src="${buildPreviewArtworkDataUri("XML", 6)}" alt="XML Preview">
    </div>
    <div class="ad-space news-inline-ad">
      <p class="ad-space-placeholder">مساحة إعلانية</p>
    </div>
    <div class="news-article-body">
      <p>تم تجهيز هذه المنطقة لتوضيح كيف سيبدو خبر أو مقال داخل القالب بعد تطبيق نفس إعدادات التخصيص الحالية.</p>
      <p>الهدف من المعاينة هو إظهار الشكل النهائي للمستخدم بشكل مباشر، مع الحفاظ على ملف XML الحقيقي للتصدير في الخلفية.</p>
    </div>
  `;
}

function buildPreviewLogoDataUri(label, startColor, endColor) {
  const safeLabel = escapeHtmlForPreview(label).slice(0, 3);
  const svg = `
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 88 88">
      <defs>
        <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
          <stop stop-color="${startColor}" offset="0%"/>
          <stop stop-color="${endColor}" offset="100%"/>
        </linearGradient>
      </defs>
      <circle cx="44" cy="44" r="40" fill="url(#g)"/>
      <text x="44" y="50" text-anchor="middle" font-size="24" font-family="Arial, sans-serif" font-weight="700" fill="#ffffff">${safeLabel}</text>
    </svg>
  `;

  return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
}

function buildPreviewArtworkDataUri(label, seed) {
  const palettes = [
    ["#30204d", "#b42478"],
    ["#1b4e85", "#5d8bd6"],
    ["#7b3fe4", "#b18cff"],
    ["#0f7a44", "#38c980"],
    ["#d84557", "#ff8a8a"],
    ["#0f1622", "#43516a"],
  ];
  const [startColor, endColor] = palettes[seed % palettes.length];
  const safeLabel = escapeHtmlForPreview(label);
  const svg = `
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360">
      <defs>
        <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
          <stop stop-color="${startColor}" offset="0%"/>
          <stop stop-color="${endColor}" offset="100%"/>
        </linearGradient>
      </defs>
      <rect width="640" height="360" rx="28" fill="url(#bg)"/>
      <circle cx="92" cy="76" r="54" fill="rgba(255,255,255,0.12)"/>
      <circle cx="560" cy="294" r="84" fill="rgba(255,255,255,0.08)"/>
      <text x="48" y="294" font-size="48" font-family="Arial, sans-serif" font-weight="700" fill="#ffffff">${safeLabel}</text>
    </svg>
  `;

  return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
}

function escapeHtmlForPreview(value) {
  return String(value)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function syncCustomizerThemeMeta(headerColor) {
  const themeColor = normalizeHexColor(headerColor, DEFAULT_SETTINGS.colors.headerColor);

  THEME_META_NAMES.forEach((metaName) => {
    let metaTag = document.querySelector(`meta[name="${metaName}"]`);

    if (!metaTag) {
      metaTag = document.createElement("meta");
      metaTag.setAttribute("name", metaName);
      document.head.appendChild(metaTag);
    }

    metaTag.setAttribute("content", themeColor);
  });
}

function summarizeAdSnippet(snippet, emptyLabel) {
  const trimmed = typeof snippet === "string" ? snippet.trim() : "";
  if (!trimmed) {
    return emptyLabel;
  }

  if (/<script/i.test(trimmed)) {
    return "يحتوي JavaScript";
  }

  if (/<iframe/i.test(trimmed)) {
    return "يحتوي iframe";
  }

  if (/<img/i.test(trimmed)) {
    return "يحتوي صورة";
  }

  return trimmed.replace(/\s+/g, " ").slice(0, 34);
}

function normalizeAdSnippet(snippet) {
  const rawValue = typeof snippet === "string" ? snippet.trim() : "";
  if (!rawValue) {
    return "";
  }

  const normalizedLines = rawValue
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => normalizeAdLine(line))
    .filter(Boolean);

  return normalizeMarkupForXml(normalizedLines.join("\n"));
}

function normalizeAdLine(line) {
  const trimmed = String(line).trim();
  if (!trimmed) {
    return "";
  }

  if (/[<>]/.test(trimmed)) {
    return trimmed;
  }

  if (!isUrlLike(trimmed)) {
    return trimmed;
  }

  if (looksLikeScriptUrl(trimmed)) {
    return `<script src="${escapeHtmlAttributeForMarkup(trimmed)}"></script>`;
  }

  if (looksLikeImageUrl(trimmed)) {
    return `<img src="${escapeHtmlAttributeForMarkup(
      trimmed
    )}" alt="Ad Image" style="width:100%;height:auto;display:block;">`;
  }

  return `<a href="${escapeHtmlAttributeForMarkup(
    trimmed
  )}" target="_blank" rel="noopener sponsored">زيارة الإعلان</a>`;
}

function normalizeMarkupForXml(markup) {
  let normalized = String(markup || "").trim();
  if (!normalized) {
    return "";
  }

  normalized = escapeAmpersandsInQuotedAttributes(normalized);
  normalized = selfCloseVoidTags(normalized);
  return normalized;
}

function escapeAmpersandsInQuotedAttributes(markup) {
  return String(markup).replace(
    /([A-Za-z_][\w:.-]*)=(['"])([\s\S]*?)\2/g,
    (_match, attributeName, quote, rawValue) => {
      const escapedValue = escapeXmlAttributeValuePreservingEntities(rawValue, quote);
      return `${attributeName}=${quote}${escapedValue}${quote}`;
    }
  );
}

function escapeXmlAttributeValuePreservingEntities(value, quote) {
  let escaped = String(value).replace(
    /&(?!(?:[A-Za-z][A-Za-z0-9]+|#\d+|#x[0-9A-Fa-f]+);)/g,
    "&amp;"
  );

  if (quote === '"') {
    escaped = escaped.replace(/"/g, "&quot;");
  }

  if (quote === "'") {
    escaped = escaped.replace(/'/g, "&apos;");
  }

  return escaped.replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

function selfCloseVoidTags(markup) {
  const voidTagNames = new Set([
    "area",
    "base",
    "br",
    "col",
    "embed",
    "hr",
    "img",
    "input",
    "link",
    "meta",
    "param",
    "source",
    "track",
    "wbr",
  ]);

  return String(markup).replace(/<([A-Za-z][\w:-]*)(\b[^<>]*?)?>/g, (fullMatch, tagName, rawAttrs = "") => {
    const normalizedTagName = tagName.toLowerCase();
    if (!voidTagNames.has(normalizedTagName)) {
      return fullMatch;
    }

    if (/\/>$/.test(fullMatch)) {
      return fullMatch;
    }

    return `<${tagName}${rawAttrs} />`;
  });
}

function isUrlLike(value) {
  return /^https?:\/\/\S+$/i.test(String(value).trim());
}

function looksLikeScriptUrl(value) {
  return /\.js(\?|#|$)/i.test(value) || /javascript/i.test(value);
}

function looksLikeImageUrl(value) {
  return (
    /\.(png|jpe?g|gif|webp|svg|bmp|avif)(\?|#|$)/i.test(value) ||
    /\/image\//i.test(value) ||
    /image[-_]/i.test(value)
  );
}

function exportCustomizedTemplate() {
  if (!state.xml) {
    setStatus("ارفع قالب XML أولًا قبل التنزيل.", "error");
    return;
  }

  const settings = readSettingsFromForm();
  const transformedXml = state.previewXml && state.previewXml.trim()
    ? state.previewXml
    : buildCanonicalTemplateXml(settings);
  const validation = validateXmlString(transformedXml);

  if (!validation.valid) {
    setStatus(
      `تم إيقاف التنزيل لأن الملف الناتج غير صالح XML. ${validation.message}`,
      "error"
    );
    return;
  }

  const outputFileName = buildOutputFileName(state.fileName);

  downloadTextFile(transformedXml, outputFileName, "application/xml;charset=utf-8");

  setStatus(
    "تم إنشاء ملف XML جديد. ارفعه الآن من Blogger > Theme > Restore. لن تظهر لك عناصر Header1 و HTML1..HTML4 القديمة داخل Layout في النسخة المصدّرة.",
    "success"
  );
}

function copyCustomizedTemplate() {
  if (!state.xml) {
    setStatus("ارفع قالب XML أولًا قبل النسخ.", "error");
    return;
  }

  const settings = readSettingsFromForm();
  const transformedXml = state.previewXml && state.previewXml.trim()
    ? state.previewXml
    : buildCanonicalTemplateXml(settings);
  const validation = validateXmlString(transformedXml);

  if (!validation.valid) {
    setStatus(
      `تم إيقاف النسخ لأن الملف الناتج غير صالح XML. ${validation.message}`,
      "error"
    );
    return;
  }

  navigator.clipboard.writeText(transformedXml).then(() => {
    setStatus("تم نسخ محتوى الإعدادات (JSON) جاهزاً. اذهب والصقه الآن.", "success");

    // Visual feedback for the button
    if (dom.copyTemplateBtn) {
      const originalInner = dom.copyTemplateBtn.innerHTML;
      dom.copyTemplateBtn.innerHTML = `
        <span class="text-xs">Copied</span>
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
      `;
      dom.copyTemplateBtn.classList.remove('bg-indigo-50', 'text-indigo-700', 'border-indigo-100');
      dom.copyTemplateBtn.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');

      setTimeout(() => {
        dom.copyTemplateBtn.innerHTML = originalInner;
        dom.copyTemplateBtn.classList.add('bg-indigo-50', 'text-indigo-700', 'border-indigo-100');
        dom.copyTemplateBtn.classList.remove('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
      }, 2000);
    }
  }).catch(() => {
    setStatus("تعذر نسخ المحتوى للذاكرة المؤقتة. قد يكون غير مسموح من قبل المتصفح.", "error");
  });
}




function transformTemplate(xmlText, settings, options = {}) {
  const exportSettings = normalizeSettingsForExport(settings);
  const isPreviewMode = options && options.mode === "preview";
  let output = xmlText.replace(/^\uFEFF/, "");
  output = output.replace(/^\s*<\?xml[\s\S]*?\?>\s*/i, "");
  output = stripInjectedCustomizerBlocks(output);

  output = updateSeoSettings(output, exportSettings.seo);
  output = updatePageLanguageSettings(output, exportSettings.seo);
  output = updateApiSettings(output, exportSettings.apiKey, exportSettings.keyProviderUrl);
  output = patchTemplateRuntimeScripts(output);
  output = replaceLogoArea(output, exportSettings);

  if (AD_EDITING_ENABLED) {
    SLOT_CONFIG.forEach((slotConfig) => {
      output = replaceAdBlock(output, slotConfig, exportSettings.ads[slotConfig.slot] || "");
    });
  }

  output = updateVariableValues(output, exportSettings.colors);
  output = updateRootCssColorVariables(output, exportSettings.colors);
  output = repairFlattenedDarkPalette(output);
  output = updateThemeMetaValues(output, exportSettings.colors.headerColor);
  if (!isPreviewMode) {
    output = upsertCustomizerStyleBlock(output, exportSettings.colors);
  }

  return output;
}

function normalizeSettingsForExport(settings) {
  const normalizedSettings = cloneDefaultSettings();
  mergeSettings(normalizedSettings, settings);

  if (AD_EDITING_ENABLED) {
    SLOT_CONFIG.forEach(({ slot }) => {
      normalizedSettings.ads[slot] = normalizeAdSnippet(normalizedSettings.ads[slot] || "");
    });
  }

  return normalizedSettings;
}

function stripInjectedCustomizerBlocks(xmlText) {
  let output = xmlText;

  output = output.replace(
    /\s*<!-- BLOGE_CUSTOMIZER_CONFIG_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_CONFIG_END -->\s*/gi,
    "\n"
  );
  output = output.replace(
    /\s*<!-- BLOGE_CUSTOMIZER_RUNTIME_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_RUNTIME_END -->\s*/gi,
    "\n"
  );
  output = output.replace(
    /\s*<script\b[^>]*id=(["'])bloge-customizer-config\1[^>]*>[\s\S]*?<\/script>\s*/gi,
    "\n"
  );
  output = output.replace(
    /\/\* BLOGE_CUSTOMIZER_FIXED_STYLE_START \*\/[\s\S]*?\/\* BLOGE_CUSTOMIZER_FIXED_STYLE_END \*\//gi,
    ""
  );
  output = output.replace(
    /\s*<!-- BLOGE_CUSTOMIZER_SEO_HEADER_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_HEADER_END -->\s*/gi,
    "\n"
  );
  output = output.replace(
    /\s*<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_END -->\s*/gi,
    "\n"
  );
  output = output.replace(
    /\s*<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_END -->\s*/gi,
    "\n"
  );

  return output;
}

function updateSeoSettings(xmlText, seoSettings) {
  let output = xmlText;

  if (seoSettings && seoSettings.header && seoSettings.header.trim() !== "") {
    const headerInjection = [
      "<!-- BLOGE_CUSTOMIZER_SEO_HEADER_START -->",
      seoSettings.header,
      "<!-- BLOGE_CUSTOMIZER_SEO_HEADER_END -->"
    ].join("\n");

    if (/<\/head>/i.test(output)) {
      output = output.replace(/<\/head>/i, `${headerInjection}\n</head>`);
    } else if (/<body/i.test(output)) {
      output = output.replace(/(<body)/i, `${headerInjection}\n$1`);
    }
  }

  if (seoSettings && seoSettings.title && seoSettings.title.trim() !== "") {
    if (/<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->/i.test(output)) {
      output = output.replace(/<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->/i, `<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START --><title>${escapeHtmlForPreview(seoSettings.title)}</title><!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->`);
    } else {
      if (/<title>[\s\S]*?<\/title>/i.test(output)) {
        output = output.replace(/(<title>[\s\S]*?<\/title>)/i, `<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START --><title>${escapeHtmlForPreview(seoSettings.title)}</title><!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->\n<!-- ORIGINAL_TITLE: $1 -->`);
      } else if (/<\/head>/i.test(output)) {
        output = output.replace(/<\/head>/i, `<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START --><title>${escapeHtmlForPreview(seoSettings.title)}</title><!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->\n</head>`);
      }
    }
  } else {
    // Restore original if clearing
    if (/<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->\n<!-- ORIGINAL_TITLE:\s*(<title>[\s\S]*?<\/title>)\s*-->/i.test(output)) {
      output = output.replace(/<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->\n<!-- ORIGINAL_TITLE:\s*(<title>[\s\S]*?<\/title>)\s*-->/i, "$1");
    } else {
      output = output.replace(/<!-- BLOGE_CUSTOMIZER_SEO_TITLE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_TITLE_END -->\n?/i, "");
    }
  }

  if (seoSettings && seoSettings.description && seoSettings.description.trim() !== "") {
    if (/<!-- BLOGE_CUSTOMIZER_SEO_DESC_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->/i.test(output)) {
      output = output.replace(/<!-- BLOGE_CUSTOMIZER_SEO_DESC_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->/i, `<!-- BLOGE_CUSTOMIZER_SEO_DESC_START --><meta name="description" content="${escapeXmlAttribute(seoSettings.description)}" /><!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->`);
    } else {
      if (/<meta\b[^>]*name=["']description["'][^>]*>/i.test(output)) {
        output = output.replace(/(<meta\b[^>]*name=["']description["'][^>]*>)/i, `<!-- BLOGE_CUSTOMIZER_SEO_DESC_START --><meta name="description" content="${escapeXmlAttribute(seoSettings.description)}" /><!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->\n<!-- ORIGINAL_DESC: $1 -->`);
      } else if (/<\/head>/i.test(output)) {
        output = output.replace(/<\/head>/i, `<!-- BLOGE_CUSTOMIZER_SEO_DESC_START --><meta name="description" content="${escapeXmlAttribute(seoSettings.description)}" /><!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->\n</head>`);
      }
    }
  } else {
    // Restore original or remove
    if (/<!-- BLOGE_CUSTOMIZER_SEO_DESC_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->\n<!-- ORIGINAL_DESC:\s*(<meta\b[^>]*name=["']description["'][^>]*>)\s*-->/i.test(output)) {
      output = output.replace(/<!-- BLOGE_CUSTOMIZER_SEO_DESC_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->\n<!-- ORIGINAL_DESC:\s*(<meta\b[^>]*name=["']description["'][^>]*>)\s*-->/i, "$1");
    } else {
      output = output.replace(/<!-- BLOGE_CUSTOMIZER_SEO_DESC_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_SEO_DESC_END -->\n?/i, "");
    }
  }

  return output;
}

function updatePageLanguageSettings(xmlText, seoSettings) {
  const languageMode = normalizeSeoLanguageMode(
    seoSettings && seoSettings.languageMode
      ? seoSettings.languageMode
      : DEFAULT_SETTINGS.seo.languageMode
  );
  let output = updateHtmlLanguageAttributes(xmlText, languageMode);

  const metaBlock = [
    "<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_START -->",
    `<meta name="bloge-page-language-mode" content="${escapeXmlAttribute(languageMode)}" />`,
    "<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_END -->",
  ].join("");

  if (/<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_END -->/i.test(output)) {
    output = output.replace(
      /<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_META_END -->/i,
      metaBlock
    );
  } else if (/<\/head>/i.test(output)) {
    output = output.replace(/<\/head>/i, `${metaBlock}\n</head>`);
  }

  const scriptBlock = buildPageLanguageRuntimeBlock(languageMode);
  if (/<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_END -->/i.test(output)) {
    output = output.replace(
      /<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_END -->/i,
      scriptBlock
    );
  } else if (/<\/head>/i.test(output)) {
    output = output.replace(/<\/head>/i, `${scriptBlock}\n</head>`);
  } else if (/<\/body>/i.test(output)) {
    output = output.replace(/<\/body>/i, `${scriptBlock}\n</body>`);
  }

  return output;
}

function updateHtmlLanguageAttributes(xmlText, languageMode) {
  let resolvedLanguage;
  if (languageMode === "auto") {
    resolvedLanguage = (navigator.language || navigator.userLanguage || '').toLowerCase().startsWith('ar') ? 'ar' : 'en';
  } else {
    resolvedLanguage = languageMode === "en" ? "en" : "ar";
  }
  const fallbackDirection = resolvedLanguage === "ar" ? "rtl" : "ltr";

  if (!/<html\b/i.test(xmlText)) {
    return xmlText;
  }

  return xmlText.replace(/<html\b[^>]*>/i, (htmlTag) => {
    let updatedTag = replaceAttributeInTag(htmlTag, "lang", resolvedLanguage);
    updatedTag = replaceAttributeInTag(updatedTag, "dir", fallbackDirection);
    return updatedTag;
  });
}

function buildPageLanguageRuntimeBlock(languageMode) {
  const normalizedMode = normalizeSeoLanguageMode(languageMode);
  const runtimeTemplate = String.raw`(function () {
  var mode = "__LANGUAGE_MODE__";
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

  window.__blogeDict = Object.assign({}, window.__blogeDict || {}, {
    "الدوري الإنجليزي الممتاز": "Premier League",
    "الدوري الإسباني": "La Liga",
    "الدوري الإيطالي": "Serie A",
    "الدوري الألماني": "Bundesliga",
    "الدوري الفرنسي": "Ligue 1",
    "دوري أبطال أوروبا": "UEFA Champions League",
    "الدوري الأوروبي": "UEFA Europa League",
    "الدوري الأمريكي لكرة القدم": "Major League Soccer (MLS)",
    "الدوري السعودي للمحترفين": "Saudi Pro League",
    "دوري روشن السعودي": "Saudi Pro League",
    "الدوري المصري الممتاز": "Egyptian Premier League",
    "البطولة الإحترافية إنوي": "Botola Pro",
    "كأس العالم": "World Cup",
    "كأس أمم أفريقيا": "Africa Cup of Nations",
    "كأس آسيا": "AFC Asian Cup",
    "دوري أبطال أفريقيا": "CAF Champions League",
    "دوري أبطال آسيا": "AFC Champions League",
    "جارية الآن": "Live Now",
    "انتهت": "Finished",
    "تأجلت": "Postponed",
    "لم تبدأ بعد": "Not Started",
    "مجدولة": "Scheduled",
    "لا توجد مباريات في هذا اليوم": "No matches available on this day",
    "لم يتم تحديد الملعب": "Stadium not specified",
    "غير محدد": "Not specified",
    "لم يتم تحديد الحكم": "Referee not specified",
    "لم يتم تحديد القنوات": "Channels not specified",
    "لم يتم تحديد القناة": "Channel not specified",
    "البث المباشر سيتوفر عند بداية المباراة": "The live stream will be available when the match starts",
    "البطولة": "League",
    "أهم الدوريات": "Top Leagues",
    "خبر رياضي": "Sports News",
    "الفريق الأول": "Home Team",
    "الفريق الثاني": "Away Team"
  });
  if (!Array.isArray(window.__blogeLangHandlers)) {
    window.__blogeLangHandlers = [];
  }
  window.__blogeGetLang = function() {
    var root = document.documentElement;
    if (root) {
      var explicitLanguage = root.getAttribute("data-bloge-page-language") || root.getAttribute("lang");
      if (explicitLanguage) {
        return explicitLanguage === "en" ? "en" : "ar";
      }
    }
    return resolveLanguage();
  };
  window.__blogeRegisterLangRefresh = function(handler) {
    if (typeof handler !== "function") {
      return;
    }
    if (window.__blogeLangHandlers.indexOf(handler) === -1) {
      window.__blogeLangHandlers.push(handler);
    }
  };
  window.__blogeDispatchLangRefresh = function(language) {
    var handlers = Array.isArray(window.__blogeLangHandlers) ? window.__blogeLangHandlers.slice() : [];
    handlers.forEach(function(handler) {
      try {
        handler(language || window.__blogeGetLang());
      } catch (error) {}
    });
  };
  function pickLocalizedFieldValue(obj, field, language) {
    if (!obj || !field) {
      return "";
    }

    var candidateKeys = language === "en"
      ? [field + "_en", field, field + "_ar"]
      : [field + "_ar", field, field + "_en"];

    for (var index = 0; index < candidateKeys.length; index += 1) {
      var key = candidateKeys[index];
      if (!Object.prototype.hasOwnProperty.call(obj, key)) {
        continue;
      }

      var candidateValue = obj[key];
      if (candidateValue === undefined || candidateValue === null) {
        continue;
      }

      if (typeof candidateValue === "string") {
        if (candidateValue.trim() !== "") {
          return candidateValue;
        }
        continue;
      }

      if (typeof candidateValue === "number" || typeof candidateValue === "boolean") {
        return candidateValue;
      }

      if (Array.isArray(candidateValue)) {
        var listValue = candidateValue
          .map(function(entry) {
            if (entry === undefined || entry === null) {
              return "";
            }
            if (typeof entry === "string") {
              return entry.trim();
            }
            if (typeof entry === "object") {
              return String(entry.name || entry.title || entry.value || "").trim();
            }
            return String(entry).trim();
          })
          .filter(Boolean)
          .join("، ");

        if (listValue) {
          return listValue;
        }

        continue;
      }

      if (typeof candidateValue === "object") {
        var objectValue = String(
          candidateValue.name || candidateValue.title || candidateValue.value || ""
        ).trim();

        if (objectValue) {
          return objectValue;
        }
      }
    }

    return "";
  }

  window.__rf = function(obj, field) {
    if (!obj || !field) {
      return "";
    }

    var language = window.__blogeGetLang();
    var value = pickLocalizedFieldValue(obj, field, language);

    if (language !== "ar") {
      var normalizedValue = normalizeText(value);
      if (normalizedValue && window.__blogeDict[normalizedValue]) {
        return window.__blogeDict[normalizedValue];
      }
    }

    return value;
  };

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

  function dispatchLanguageRefresh(language) {
    if (typeof window.__blogeDispatchLangRefresh === "function") {
      window.__blogeDispatchLangRefresh(language);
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
          "html[data-bloge-page-language='en'] .site-footer-right { text-align: left; }",
          "html[data-bloge-page-language='en'] .match-card { direction: ltr; }",
          "html[data-bloge-page-language='en'] .match-card .team-right { order: 1; }",
          "html[data-bloge-page-language='en'] .match-card .match-center { order: 2; }",
          "html[data-bloge-page-language='en'] .match-card .team-left { order: 3; }",
          "html[data-bloge-page-language='en'] .hero-teams { direction: ltr; }",
          "html[data-bloge-page-language='en'] .hero-team-home { order: 1; }",
          "html[data-bloge-page-language='en'] .hero-versus { order: 2; }",
          "html[data-bloge-page-language='en'] .hero-team-away { order: 3; }",
          "html[data-bloge-page-language='en'] .site-header { direction: ltr; }",
          "html[data-bloge-page-language='en'] .main-nav { direction: ltr; }",
          "html[data-bloge-page-language='en'] .main-nav ul { direction: ltr; }",
          "html[data-bloge-page-language='en'] .mobile-nav-menu { direction: ltr; text-align: left; }",
          "html[data-bloge-page-language='en'] .leagues-sidebar { direction: ltr; }",
          "html[data-bloge-page-language='en'] .leagues-sidebar ul { direction: ltr; }",
          "html[data-bloge-page-language='en'] .news-grid { direction: ltr; }",
          "html[data-bloge-page-language='en'] .match-facts-table th { text-align: left; }",
          "html[data-bloge-page-language='en'] .match-facts-table td { text-align: left; }",
          "html[data-bloge-page-language='en'] .broadcast-placeholder { direction: ltr; }"
        ].join("\n");

    if (document.body) {
      document.body.style.direction = isArabic ? "rtl" : "ltr";
    }

    window.__blogeResolvedLanguage = language;
    window.__blogePageLanguageMode = mode;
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
      dispatchLanguageRefresh(lang);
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
})();`;
  const runtimeSource = runtimeTemplate
    .replace("__LANGUAGE_MODE__", normalizedMode);

  const base64Source = typeof btoa === "function"
    ? btoa(unescape(encodeURIComponent(runtimeSource)))
    : runtimeSource.replace(/]]>/g, "]]\\x3E");

  const scriptContent = typeof btoa === "function"
    ? "window.eval(decodeURIComponent(escape(window.atob(\"" + base64Source + "\"))));"
    : runtimeSource;

  const scriptTag = typeof btoa === "function"
    ? "<script type='text/javascript'>" + scriptContent + "</script>"
    : "<script type='text/javascript'><![CDATA[" + scriptContent + "]]></script>";

  return [
    "<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_START -->",
    scriptTag,
    "<!-- BLOGE_CUSTOMIZER_PAGE_LANGUAGE_END -->",
  ].join("\n");
}

function replaceLogoArea(xmlText, settings) {
  const replacement = buildFixedLogoMarkup(settings);
  const markerPattern = /<!-- BLOGE_CUSTOMIZER_LOGO_START -->[\s\S]*?<!-- BLOGE_CUSTOMIZER_LOGO_END -->/i;

  if (markerPattern.test(xmlText)) {
    return xmlText.replace(markerPattern, replacement);
  }

  const logoAreaPattern = /<div\b[^>]*class=(["'])[^"']*\blogo-area\b[^"']*\1[^>]*>[\s\S]*?<\/div>/i;

  if (logoAreaPattern.test(xmlText)) {
    return xmlText.replace(logoAreaPattern, replacement);
  }

  return xmlText;
}

function resolveLogoUrl(logoUrl) {
  if (!logoUrl) return logoUrl;
  if (/^https?:\/\//i.test(logoUrl)) return logoUrl;
  return window.location.origin + (logoUrl.startsWith('/') ? '' : '/') + logoUrl;
}

function buildFixedLogoMarkup(settings) {
  const fullLogoUrl = resolveLogoUrl(settings.logoUrl);
  return [
    "<!-- BLOGE_CUSTOMIZER_LOGO_START -->",
    "        <div class='logo-area'>",
    "          <a class='logo-wrapper' expr:href='data:blog.homepageUrl' aria-label='Back to homepage'>",
    `            <img src='${escapeXmlAttribute(fullLogoUrl)}' alt='${escapeXmlAttribute(
      settings.logoAlt
    )}' class='logo-img'/>`,
    "          </a>",
    "        </div>",
    "<!-- BLOGE_CUSTOMIZER_LOGO_END -->",
  ].join("\n");
}

function replaceAdBlock(xmlText, slotConfig, snippet) {
  const markedRange = findMarkedBlockRange(xmlText, slotConfig.markerKey);
  if (markedRange) {
    return (
      xmlText.slice(0, markedRange.start) +
      buildFixedAdMarkup(slotConfig, markedRange.openingTag, snippet) +
      xmlText.slice(markedRange.end)
    );
  }

  const widgetIndex = findWidgetIndex(xmlText, slotConfig.widgetId);
  if (widgetIndex === -1) {
    return xmlText;
  }

  const adSpaceBlock = findAdSpaceBlockAroundIndex(xmlText, widgetIndex);
  if (!adSpaceBlock) {
    return xmlText;
  }

  return (
    xmlText.slice(0, adSpaceBlock.start) +
    buildFixedAdMarkup(slotConfig, adSpaceBlock.openingTag, snippet) +
    xmlText.slice(adSpaceBlock.end)
  );
}

function buildFixedAdMarkup(slotConfig, openingTag, snippet) {
  const staticAdMarkup = buildInlineAdMarkup(snippet);
  const hasConfiguredContent = typeof snippet === "string" && snippet.trim().length > 0;
  const openTag = decorateAdSpaceOpeningTag(
    openingTag || "<div class='ad-space'>",
    hasConfiguredContent
  );

  return [
    `<!-- BLOGE_CUSTOMIZER_${slotConfig.markerKey}_START -->`,
    openTag,
    `      <div class='bloge-fixed-ad-content' data-bloge-fixed-ad='${slotConfig.slot}' data-bloge-static-ad='${staticAdMarkup ? "true" : "false"
    }'>${staticAdMarkup ? `\n${indentMultilineText(staticAdMarkup, "        ")}\n      ` : ""
    }</div>`,
    "      <p class='ad-space-placeholder'>Ad Space</p>",
    "    </div>",
    `<!-- BLOGE_CUSTOMIZER_${slotConfig.markerKey}_END -->`,
  ].join("\n");
}

function decorateAdSpaceOpeningTag(openTag, hasContent) {
  const stateClass = hasContent ? "bloge-ad-has-content" : "bloge-ad-empty";
  const classPattern = /class=(["'])(.*?)\1/i;

  if (!classPattern.test(openTag)) {
    return openTag.replace(/^<div\b/i, `<div class='ad-space ${stateClass}'`);
  }

  return openTag.replace(classPattern, (_match, quote, classValue) => {
    const classSet = new Set(classValue.split(/\s+/).filter(Boolean));
    classSet.delete("bloge-ad-has-content");
    classSet.delete("bloge-ad-empty");
    classSet.add(stateClass);
    return `class=${quote}${Array.from(classSet).join(" ")}${quote}`;
  });
}

function findMarkedBlockRange(xmlText, markerKey) {
  const startMarker = `<!-- BLOGE_CUSTOMIZER_${markerKey}_START -->`;
  const endMarker = `<!-- BLOGE_CUSTOMIZER_${markerKey}_END -->`;
  const start = xmlText.indexOf(startMarker);

  if (start === -1) {
    return null;
  }

  const endMarkerIndex = xmlText.indexOf(endMarker, start);
  if (endMarkerIndex === -1) {
    return null;
  }

  const end = endMarkerIndex + endMarker.length;
  const block = xmlText.slice(start, end);
  const openingTagMatch = block.match(/<div\b[^>]*class=(["'])[^"']*\bad-space\b[^"']*\1[^>]*>/i);

  return {
    start,
    end,
    openingTag: openingTagMatch ? openingTagMatch[0] : null,
  };
}

function findWidgetIndex(xmlText, widgetId) {
  const widgetPattern = new RegExp(
    `<b:widget\\b[^>]*id=(["'])${escapeRegExp(widgetId)}\\1`,
    "i"
  );
  const match = widgetPattern.exec(xmlText);
  return match ? match.index : -1;
}

function findAdSpaceBlockAroundIndex(xmlText, searchIndex) {
  const openingPattern = /<div\b[^>]*class=(["'])[^"']*\bad-space\b[^"']*\1[^>]*>/gi;
  let lastOpeningMatch = null;
  let match;

  while ((match = openingPattern.exec(xmlText))) {
    if (match.index > searchIndex) {
      break;
    }
    lastOpeningMatch = match;
  }

  if (!lastOpeningMatch) {
    return null;
  }

  const end = findMatchingDivEnd(xmlText, lastOpeningMatch.index);
  if (end === -1 || end < searchIndex) {
    return null;
  }

  return {
    start: lastOpeningMatch.index,
    end,
    openingTag: lastOpeningMatch[0],
  };
}

function findMatchingDivEnd(xmlText, openingIndex) {
  const divTagPattern = /<\/?div\b[^>]*>/gi;
  divTagPattern.lastIndex = openingIndex;

  let depth = 0;
  let started = false;
  let match;

  while ((match = divTagPattern.exec(xmlText))) {
    const tagText = match[0];
    const isClosing = /^<\//.test(tagText);

    if (!started) {
      started = true;
      depth = 1;
      continue;
    }

    depth += isClosing ? -1 : 1;

    if (depth === 0) {
      return match.index + tagText.length;
    }
  }

  return -1;
}

function buildInlineAdMarkup(snippet) {
  const trimmed = typeof snippet === "string" ? snippet.trim() : "";
  if (!trimmed) {
    return "";
  }

  const normalizedMarkup = normalizeMarkupForXml(trimmed);

  if (typeof DOMParser === "undefined") {
    return normalizedMarkup;
  }

  try {
    const parser = new DOMParser();
    const wrapped = `<root xmlns='http://www.w3.org/1999/xhtml'>${normalizedMarkup}</root>`;
    const xmlDocument = parser.parseFromString(wrapped, "application/xml");
    const parserError = xmlDocument.querySelector("parsererror");
    return parserError ? "" : normalizedMarkup;
  } catch (error) {
    return "";
  }
}

function updateVariableValues(xmlText, colors) {
  let output = xmlText;

  Object.entries(VARIABLE_NAME_MAP).forEach(([colorKey, variableName]) => {
    const colorValue = normalizeHexColor(colors[colorKey], DEFAULT_SETTINGS.colors[colorKey]);
    output = replaceVariableValue(output, variableName, colorValue);
  });

  return output;
}

function updateRootCssColorVariables(xmlText, colors) {
  const headerColor = normalizeHexColor(colors.headerColor, DEFAULT_SETTINGS.colors.headerColor);
  const accentColor = normalizeHexColor(colors.accentColor, DEFAULT_SETTINGS.colors.accentColor);
  const pageBgColor = normalizeHexColor(colors.pageBgColor, DEFAULT_SETTINGS.colors.pageBgColor);
  const surfaceBgColor = normalizeHexColor(
    colors.surfaceBgColor,
    DEFAULT_SETTINGS.colors.surfaceBgColor
  );
  const textMainColor = normalizeHexColor(
    colors.textMainColor,
    DEFAULT_SETTINGS.colors.textMainColor
  );

  const replacements = {
    "--primary-purple": headerColor,
    "--primary-green": accentColor,
    "--bg-color": pageBgColor,
    "--card-bg": surfaceBgColor,
    "--ad-bg-1": surfaceBgColor,
    "--ad-bg-2": surfaceBgColor,
    "--surface-bg": surfaceBgColor,
    "--match-card-bg": surfaceBgColor,
    "--match-card-hover-bg": surfaceBgColor,
    "--text-dark": textMainColor,
    "--text-color": textMainColor,
    "--text-main": textMainColor,
    "--news-title-color": textMainColor,
    "--news-heading-color": textMainColor,
    "--section-title-color": textMainColor,
    "--article-text-color": textMainColor,
  };

  return xmlText.replace(
    /<b:skin><!\[CDATA\[([\s\S]*?)\]\]><\/b:skin>/i,
    (_match, skinContent) => {
      const updatedSkinContent = replaceCssPropertiesInLightRootBlock(skinContent, replacements);
      return `<b:skin><![CDATA[${updatedSkinContent}]]></b:skin>`;
    }
  );
}

function replaceCssPropertiesInLightRootBlock(skinContent, replacements) {
  const rootBlockPattern = /:root\s*\{[\s\S]*?\}/i;
  const rootBlockMatch = String(skinContent || "").match(rootBlockPattern);

  if (!rootBlockMatch) {
    return skinContent;
  }

  let updatedRootBlock = rootBlockMatch[0];
  Object.entries(replacements).forEach(([propertyName, propertyValue]) => {
    updatedRootBlock = replaceCssCustomPropertyValueInBlock(
      updatedRootBlock,
      propertyName,
      propertyValue
    );
  });

  return skinContent.replace(rootBlockPattern, updatedRootBlock);
}

function replaceCssCustomPropertyValueInBlock(blockText, propertyName, propertyValue) {
  const propertyPattern = new RegExp(
    `(${escapeRegExp(propertyName)}\\s*:\\s*)([^;\\n]+)(;)`,
    "i"
  );

  return blockText.replace(propertyPattern, `$1${propertyValue}$3`);
}

function repairFlattenedDarkPalette(xmlText) {
  const darkBlockPattern = /html\[data-theme=['"]dark['"]\],\s*body\.dark-theme\s*\{[\s\S]*?\}/i;
  const darkBlockMatch = String(xmlText || "").match(darkBlockPattern);

  if (!darkBlockMatch) {
    return xmlText;
  }

  const darkBlock = darkBlockMatch[0];
  const appearsFlattened =
    /--bg-color\s*:\s*#(?:eee(?:eee)?|fff(?:fff)?|f7f5fc)\b/i.test(darkBlock) &&
    /--news-card-bg\s*:\s*#(?:1a2636|151f2d|0f1622)\b/i.test(darkBlock);

  if (!appearsFlattened) {
    return xmlText;
  }

  const correctedDarkPalette = {
    "--bg-color": "#0f1622",
    "--card-bg": "#1a2636",
    "--text-dark": "#e6edf7",
    "--text-color": "#e6edf7",
    "--ad-bg-1": "#1a2636",
    "--ad-bg-2": "#24364b",
    "--surface-bg": "#1a2636",
    "--match-card-bg": "#1a2636",
    "--match-card-hover-bg": "#24364b",
    "--text-main": "#e6edf7",
    "--news-title-color": "#f3f7fd",
    "--news-heading-color": "#f3f7fd",
    "--section-title-color": "#f3f7fd",
    "--article-text-color": "#d6e0ef",
  };

  let repairedDarkBlock = darkBlock;
  Object.entries(correctedDarkPalette).forEach(([propertyName, propertyValue]) => {
    repairedDarkBlock = replaceCssCustomPropertyValueInBlock(
      repairedDarkBlock,
      propertyName,
      propertyValue
    );
  });

  return xmlText.replace(darkBlockPattern, repairedDarkBlock);
}

function updateThemeMetaValues(xmlText, headerColor) {
  const themeColor = normalizeHexColor(headerColor, DEFAULT_SETTINGS.colors.headerColor);

  return THEME_META_NAMES.reduce((output, metaName) => {
    return upsertThemeMetaTag(output, metaName, themeColor);
  }, xmlText);
}

function upsertThemeMetaTag(xmlText, metaName, metaContent) {
  const tagPattern = new RegExp(
    `<meta\\b[^>]*name=(["'])${escapeRegExp(metaName)}\\1[^>]*\\/?>`,
    "i"
  );

  if (tagPattern.test(xmlText)) {
    return xmlText.replace(tagPattern, (tagText) => {
      return replaceAttributeInTag(tagText, "content", metaContent);
    });
  }

  if (/<\/head>/i.test(xmlText)) {
    return xmlText.replace(
      /<\/head>/i,
      `    <meta content='${escapeXmlAttribute(metaContent)}' name='${escapeXmlAttribute(
        metaName
      )}'/>\n  </head>`
    );
  }

  return xmlText;
}

function replaceVariableValue(xmlText, variableName, colorValue) {
  const tagPattern = new RegExp(
    `<Variable\\b[^>]*name=(["'])${escapeRegExp(variableName)}\\1[^>]*\\/?>`,
    "i"
  );

  if (!tagPattern.test(xmlText)) {
    return xmlText;
  }

  return xmlText.replace(tagPattern, (tagText) => {
    let updatedTag = tagText;
    updatedTag = replaceAttributeInTag(updatedTag, "default", colorValue);
    updatedTag = replaceAttributeInTag(updatedTag, "value", colorValue);
    return updatedTag;
  });
}

function replaceAttributeInTag(tagText, attributeName, newValue) {
  const attrPattern = new RegExp(`(${escapeRegExp(attributeName)}=)(["'])(.*?)\\2`, "i");

  if (attrPattern.test(tagText)) {
    return tagText.replace(attrPattern, `$1"${escapeXmlAttribute(newValue)
      }"`);
  }

  return tagText.replace(/\/?>$/, ` ${attributeName}="${escapeXmlAttribute(newValue)}"$&`);
}

function upsertCustomizerStyleBlock(xmlText, colors) {
  const styleBlock = buildCustomizerStyleBlock(colors);
  const skinPattern = /<b:skin><!\[CDATA\[([\s\S]*?)\]\]><\/b:skin>/i;

  if (!skinPattern.test(xmlText)) {
    return xmlText;
  }

  return xmlText.replace(skinPattern, (_match, skinContent) => {
    const normalizedSkin = skinContent.replace(/\s+$/, "");
    return `<b:skin><![CDATA[${normalizedSkin}\n\n${styleBlock}\n]]></b:skin>`;
  });
}

function buildCustomizerStyleBlock(colors) {
  const headerColor = normalizeHexColor(colors.headerColor, DEFAULT_SETTINGS.colors.headerColor);
  const accentColor = normalizeHexColor(colors.accentColor, DEFAULT_SETTINGS.colors.accentColor);
  const pageBgColor = normalizeHexColor(colors.pageBgColor, DEFAULT_SETTINGS.colors.pageBgColor);
  const surfaceBgColor = normalizeHexColor(
    colors.surfaceBgColor,
    DEFAULT_SETTINGS.colors.surfaceBgColor
  );
  const textMainColor = normalizeHexColor(
    colors.textMainColor,
    DEFAULT_SETTINGS.colors.textMainColor
  );

  return [
    "/* BLOGE_CUSTOMIZER_FIXED_STYLE_START */",
    ":root {",
    `  --primary-purple: ${headerColor};`,
    `  --primary-green: ${accentColor};`,
    `  --bg-color: ${pageBgColor};`,
    `  --card-bg: ${surfaceBgColor};`,
    `  --ad-bg-1: ${surfaceBgColor};`,
    `  --ad-bg-2: ${surfaceBgColor};`,
    `  --surface-bg: ${surfaceBgColor};`,
    `  --match-card-bg: ${surfaceBgColor};`,
    `  --match-card-hover-bg: ${surfaceBgColor};`,
    `  --text-dark: ${textMainColor};`,
    `  --text-color: ${textMainColor};`,
    `  --text-main: ${textMainColor};`,
    `  --news-title-color: ${textMainColor};`,
    `  --news-heading-color: ${textMainColor};`,
    `  --section-title-color: ${textMainColor};`,
    `  --article-text-color: ${textMainColor};`,
    "}",
    ".bloge-fixed-ad-content {",
    "  position: relative !important;",
    "  width: 100%; !important",
    "  max-width: 100%; !important",
    "  min-height: 0; !important",
    "  max-height: 200px !important;",
    "  background: transparent !important;",
    "  align-items: center !important;",
    "  justify-content: center !important;",
    "  border: 0 !important;",
    "  padding: 0 !important;",
    "  color: inherit !important;",
    "  text-align: initial !important;",
    "  box-shadow: none !important;",
    "}",
    ".ad-space.bloge-ad-has-content {",
    "  background: transparent !important;",
    "  border: 0 !important;",
    "  padding: 0 !important;",
    "  min-height: 0 !important;",
    "  color: inherit !important;",
    "  text-align: initial !important;",
    "  box-shadow: none !important;",
    "}",
    ".ad-space.bloge-ad-has-content .ad-space-placeholder {",
    "  display: none !important;",
    "}",
    ".bloge-fixed-ad-content > * {",
    "  max-width: 100%;",
    "  max-height: 200px !important;",
    "}",
    ".bloge-fixed-ad-content img,",
    ".bloge-fixed-ad-content iframe,",
    ".bloge-fixed-ad-content ins,",
    ".bloge-fixed-ad-content object,",
    ".bloge-fixed-ad-content embed {",
    "  max-width: 100%;",
    "  max-height: 200px !important;",
    "}",
    ".bloge-fixed-ad-content .adsbygoogle {",
    "  display: block;",
    "}",
    "/* BLOGE_CUSTOMIZER_FIXED_STYLE_END */",
  ].join("\n");
}

function cloneDefaultSettings() {
  return {
    logoUrl: DEFAULT_SETTINGS.logoUrl,
    logoAlt: DEFAULT_SETTINGS.logoAlt,
    apiKey: DEFAULT_SETTINGS.apiKey,
    keyProviderUrl: DEFAULT_SETTINGS.keyProviderUrl,
    colors: { ...DEFAULT_SETTINGS.colors },
    ads: { ...DEFAULT_SETTINGS.ads },
    seo: { ...DEFAULT_SETTINGS.seo },
  };
}

function mergeSettings(target, source) {
  if (!source || typeof source !== "object") {
    return target;
  }

  if (typeof source.logoUrl === "string") {
    target.logoUrl = source.logoUrl;
  }

  if (typeof source.logoAlt === "string") {
    target.logoAlt = source.logoAlt;
  }

  if (typeof source.apiKey === "string") {
    target.apiKey = source.apiKey;
  }

  if (typeof source.key === "string") {
    target.apiKey = source.key;
  }

  if (typeof source.keyProviderUrl === "string") {
    target.keyProviderUrl = source.keyProviderUrl;
  }

  if (typeof source.keyProvider === "string") {
    target.keyProviderUrl = source.keyProvider;
  }

  if (typeof source.apiBaseUrl === "string") {
    target.keyProviderUrl = source.apiBaseUrl;
  }

  if (typeof source.pageLanguageMode === "string") {
    target.seo.languageMode = normalizeSeoLanguageMode(source.pageLanguageMode);
  }

  if (source.logo && typeof source.logo === "object") {
    if (typeof source.logo.src === "string") {
      target.logoUrl = source.logo.src;
    }
    if (typeof source.logo.alt === "string") {
      target.logoAlt = source.logo.alt;
    }
  }

  if (source.colors && typeof source.colors === "object") {
    Object.keys(target.colors).forEach((key) => {
      if (typeof source.colors[key] === "string") {
        target.colors[key] = source.colors[key];
      }
    });
  }

  if (source.ads && typeof source.ads === "object") {
    Object.keys(target.ads).forEach((key) => {
      if (typeof source.ads[key] === "string") {
        target.ads[key] = source.ads[key];
      }
    });
  }

  if (source.seo && typeof source.seo === "object") {
    if (!target.seo) target.seo = { title: "", description: "", header: "", languageMode: "auto" };
    if (typeof source.seo.title === "string") target.seo.title = source.seo.title;
    if (typeof source.seo.description === "string") target.seo.description = source.seo.description;
    if (typeof source.seo.header === "string") target.seo.header = source.seo.header;
    if (typeof source.seo.language === "string") {
      target.seo.languageMode = normalizeSeoLanguageMode(source.seo.language);
    }
    if (typeof source.seo.languageMode === "string") {
      target.seo.languageMode = normalizeSeoLanguageMode(source.seo.languageMode);
    }
  }

  return target;
}

function extractApiKeyFromTemplate(xmlText) {
  return extractFromTemplateScripts(xmlText, extractApiKeyFromScriptSource);
}

function extractKeyProviderUrlFromTemplate(xmlText) {
  return extractFromTemplateScripts(xmlText, extractKeyProviderUrlFromScriptSource);
}

function extractFromTemplateScripts(xmlText, extractor) {
  const directValue = extractor(xmlText);
  if (directValue) {
    return directValue;
  }

  const base64Pattern = /window\.atob\((["'])([A-Za-z0-9+/=]+)\1\)/gi;
  let payloadMatch = base64Pattern.exec(xmlText);

  while (payloadMatch) {
    const decodedScript = decodeBase64Unicode(payloadMatch[2]);
    const extractedValue = extractor(decodedScript);

    if (extractedValue) {
      return extractedValue;
    }

    payloadMatch = base64Pattern.exec(xmlText);
  }

  return "";
}

function extractApiKeyFromScriptSource(scriptSource) {
  return extractScriptConstantValue(scriptSource, ["API_KEY"]);
}

function extractKeyProviderUrlFromScriptSource(scriptSource) {
  return extractScriptConstantValue(scriptSource, KEY_PROVIDER_VARIABLE_NAMES);
}

function extractScriptConstantValue(scriptSource, variableNames) {
  if (typeof scriptSource !== "string" || !scriptSource.trim()) {
    return "";
  }

  for (const variableName of variableNames) {
    const variablePattern = new RegExp(
      `(?:const|let|var)\\s+${escapeRegExp(variableName)}\\s*=\\s*(["'])([\\s\\S]*?)\\1\\s*;?`,
      "i"
    );
    const variableMatch = scriptSource.match(variablePattern);
    if (variableMatch) {
      return variableMatch[2].trim();
    }
  }

  return "";
}

function updateApiSettings(xmlText, apiKey, keyProviderUrl) {
  const normalizedApiKey = typeof apiKey === "string" ? apiKey.trim() : "";
  const normalizedProviderUrl = typeof keyProviderUrl === "string" ? keyProviderUrl.trim() : "";
  if (!normalizedApiKey && !normalizedProviderUrl) {
    return xmlText;
  }

  const base64Pattern = /window\.atob\((["'])([A-Za-z0-9+/=]+)\1\)/gi;
  let updatedXml = xmlText.replace(base64Pattern, (fullMatch, quote, encodedPayload) => {
    const decodedScript = decodeBase64Unicode(encodedPayload);
    const updatedScript = replaceApiSettingsInScriptSource(
      decodedScript,
      normalizedApiKey,
      normalizedProviderUrl
    );

    if (!updatedScript || updatedScript === decodedScript) {
      return fullMatch;
    }

    const reEncodedPayload = encodeBase64Unicode(updatedScript);
    if (!reEncodedPayload) {
      return fullMatch;
    }

    return `window.atob(${quote}${reEncodedPayload}${quote})`;
  });

  updatedXml = replaceApiSettingsInScriptSource(updatedXml, normalizedApiKey, normalizedProviderUrl);
  return updatedXml;
}

function patchTemplateRuntimeScripts(xmlText) {
  const base64Pattern =
    /window\.eval\(\s*decodeURIComponent\(\s*escape\(\s*window\.atob\((["'])([A-Za-z0-9+/=]+)\1\)\s*\)\s*\)\s*\);?/gi;

  let updatedXml = String(xmlText || "").replace(
    base64Pattern,
    (fullMatch, quote, encodedPayload) => {
      const decodedScript = decodeBase64Unicode(encodedPayload);
      if (!decodedScript) {
        return fullMatch;
      }

      const patchedScript = patchDecodedTemplateRuntimeScript(decodedScript);
      if (!patchedScript || patchedScript === decodedScript) {
        return fullMatch;
      }

      const reEncodedPayload = encodeBase64Unicode(patchedScript);
      if (!reEncodedPayload) {
        return fullMatch;
      }

      return `window.eval(decodeURIComponent(escape(window.atob(${quote}${reEncodedPayload}${quote}))));`;
    }
  );

  updatedXml = patchDecodedTemplateRuntimeScript(updatedXml);
  return updatedXml;
}

function patchDecodedTemplateRuntimeScript(scriptSource) {
  let updatedScript = String(scriptSource || "");
  updatedScript = patchHomeTemplateRuntimeScript(updatedScript);
  updatedScript = patchMatchTemplateRuntimeScript(updatedScript);
  updatedScript = patchNewsTemplateRuntimeScript(updatedScript);
  return updatedScript;
}

function patchHomeTemplateRuntimeScript(scriptSource) {
  if (
    !scriptSource.includes("fetchMatches") &&
    !scriptSource.includes("renderMatches")
  ) {
    return scriptSource;
  }

  let updatedScript = injectLanguageRefreshRegistration(
    scriptSource,
    'if (window.__blogeRegisterLangRefresh) window.__blogeRegisterLangRefresh(function () { if (typeof fetchMatches === "function") fetchMatches(0); if (typeof fetchLatestNews === "function") fetchLatestNews(); if (typeof fetchLeagues === "function") fetchLeagues(); });'
  );

  const replacements = [
    [
      'statusBadge = \'<div class="match-badge live">جارية الآن</div>\';',
      'statusBadge = \'<div class="match-badge live">\' + (typeof __rf === "function" ? __rf({s:"جارية الآن"},"s") : "جارية الآن") + \'</div>\';',
    ],
    [
      'statusBadge = \'<div class="match-badge finished">انتهت</div>\';',
      'statusBadge = \'<div class="match-badge finished">\' + (typeof __rf === "function" ? __rf({s:"انتهت"},"s") : "انتهت") + \'</div>\';',
    ],
    [
      'statusBadge = \'<div class="match-badge postponed">تأجلت</div>\';',
      'statusBadge = \'<div class="match-badge postponed">\' + (typeof __rf === "function" ? __rf({s:"تأجلت"},"s") : "تأجلت") + \'</div>\';',
    ],
    [
      'statusBadge = \'<div class="match-badge not-started">لم تبدأ بعد</div>\';',
      'statusBadge = \'<div class="match-badge not-started">\' + (typeof __rf === "function" ? __rf({s:"لم تبدأ بعد"},"s") : "لم تبدأ بعد") + \'</div>\';',
    ],
    [
      'statusBadge = \'<div class="match-badge not-started">مجدولة</div>\';',
      'statusBadge = \'<div class="match-badge not-started">\' + (typeof __rf === "function" ? __rf({s:"مجدولة"},"s") : "مجدولة") + \'</div>\';',
    ],
    [
      'matchesContainer.innerHTML = `<div class="no-matches">لا توجد مباريات في هذا اليوم (${dateStr})</div>`;',
      'matchesContainer.innerHTML = `<div class="no-matches">${typeof __rf === "function" ? __rf({s:"لا توجد مباريات في هذا اليوم"},"s") : "لا توجد مباريات في هذا اليوم"} (${dateStr})</div>`;',
    ],
    [
      '<span class="team-name">${match.home_team}</span>',
      '<span class="team-name">${__rf(match, "home_team")}</span>',
    ],
    [
      '<span class="team-name">${match.away_team}</span>',
      '<span class="team-name">${__rf(match, "away_team")}</span>',
    ],
    [
      'alt="${match.home_team}"',
      'alt="${__rf(match, "home_team")}"',
    ],
    [
      'alt="${match.away_team}"',
      'alt="${__rf(match, "away_team")}"',
    ],
    [
      'timeText = `<span class="score-live">${homeScore} - ${awayScore}</span>`;',
      'timeText = `<span class="score-live" dir="ltr">${__leftScore} - ${__rightScore}</span>`;',
    ],
    [
      'timeText = `<span class="score">${homeScore}</span> - <span class="score">${awayScore}</span>`;',
      'timeText = `<span class="score-wrap" dir="ltr"><span class="score">${__leftScore}</span> - <span class="score">${__rightScore}</span></span>`;',
    ],
    [
      'const leagueName = match.league_name || match.match_details?.league_name || "";',
      'const leagueName = __rf(match, "league_name") || (match.match_details ? __rf(match.match_details, "league_name") : "") || "";',
    ],
    [
      'const title = item.title || item.title_en || "خبر رياضي";',
      'const title = __rf(item, "title") || "خبر رياضي";',
    ],
    [
      'const summary = stripHtml(item.body || "").trim();',
      'const summary = stripHtml(__rf(item, "body") || "").trim();',
    ],
    [
      'const name = league.name_ar || league.name || league.name_en || "دوري";',
      'const name = __rf(league, "name") || "دوري";',
    ],
    [
      'const text = summary.length > 0 ? truncate(summary, 70) : truncate(title, 70);',
      'const text = truncate(summary || title, 70);',
    ],
    [
      'const name = String(match.league_name || "").trim();',
      'const name = String(__rf(match, "league_name") || "").trim();',
    ],
  ];

  replacements.forEach(([searchValue, replacementValue]) => {
    updatedScript = updatedScript.replace(searchValue, replacementValue);
  });

  // Inject __isRtl / __leftScore / __rightScore block before score usage if not already present
  if (!updatedScript.includes('const __isRtl')) {
    updatedScript = updatedScript.replace(
      /const isLiveStatus = isLiveMatchStatus\(status\);/,
      'const isLiveStatus = isLiveMatchStatus(status);\n      const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;\n      const __leftScore = __isRtl ? awayScore : homeScore;\n      const __rightScore = __isRtl ? homeScore : awayScore;'
    );
  }

  // Normalize any existing score patterns to use __leftScore/__rightScore
  updatedScript = updatedScript.replace(
    /timeText = `<span class="score-live"[^>]*>\$\{(?:awayScore|homeScore)\} - \$\{(?:homeScore|awayScore)\}<\/span>`;/g,
    'timeText = `<span class="score-live" dir="ltr">${__leftScore} - ${__rightScore}</span>`;'
  );
  updatedScript = updatedScript.replace(
    /timeText = `<span class="score-live" dir="ltr">\$\{(?:awayScore|homeScore)\} - \$\{(?:homeScore|awayScore)\}<\/span>`;/g,
    'timeText = `<span class="score-live" dir="ltr">${__leftScore} - ${__rightScore}</span>`;'
  );
  updatedScript = updatedScript.replace(
    /timeText = `<span class="score">\$\{(?:awayScore|homeScore)\}<\/span> - <span class="score">\$\{(?:homeScore|awayScore)\}<\/span>`;/g,
    'timeText = `<span class="score-wrap" dir="ltr"><span class="score">${__leftScore}</span> - <span class="score">${__rightScore}</span></span>`;'
  );
  updatedScript = updatedScript.replace(
    /timeText = `<span class="score-wrap" dir="ltr"><span class="score">\$\{(?:awayScore|homeScore)\}<\/span> - <span class="score">\$\{(?:homeScore|awayScore)\}<\/span><\/span>`;/g,
    'timeText = `<span class="score-wrap" dir="ltr"><span class="score">${__leftScore}</span> - <span class="score">${__rightScore}</span></span>`;'
  );
  // Clean up any old window.__blogeGetLang-based score patterns
  updatedScript = updatedScript.replace(
    /timeText = `<span class="score-live">\$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? awayScore : homeScore\)\} - \$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? homeScore : awayScore\)\}<\/span>`;/g,
    'timeText = `<span class="score-live" dir="ltr">${__leftScore} - ${__rightScore}</span>`;'
  );
  updatedScript = updatedScript.replace(
    /timeText = `<span class="score">\$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? awayScore : homeScore\)\}<\/span> - <span class="score">\$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? homeScore : awayScore\)\}<\/span>`;/g,
    'timeText = `<span class="score-wrap" dir="ltr"><span class="score">${__leftScore}</span> - <span class="score">${__rightScore}</span></span>`;'
  );

  return updatedScript;
}

function patchMatchTemplateRuntimeScript(scriptSource) {
  if (
    !scriptSource.includes("loadMatchDetails") &&
    !scriptSource.includes("renderHero")
  ) {
    return scriptSource;
  }

  let updatedScript = injectLanguageRefreshRegistration(
    scriptSource,
    'if (window.__blogeRegisterLangRefresh) window.__blogeRegisterLangRefresh(function () { if (typeof loadMatchDetails === "function" && typeof matchId !== "undefined" && matchId) loadMatchDetails(matchId); });'
  );

  updatedScript = updatedScript.replace(
    'return new Intl.DateTimeFormat("ar", {',
    'return new Intl.DateTimeFormat(window.__blogeGetLang && window.__blogeGetLang() === "en" ? "en" : "ar", {'
  );
  updatedScript = updatedScript.replace(
    /(?:const lang = typeof window\.__blogeGetLang === "function" \? window\.__blogeGetLang\(\) : "ar";\s*)?const tableRows = \[\s*\{ label:[^\]]+\];/su,
    `const lang = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() : "ar";
    const tableRows = [
      { label: lang === "en" ? "League" : "البطولة", value: leagueName },
      { label: lang === "en" ? "Channel" : "اسم القناة", value: primaryChannel },
      { label: lang === "en" ? "Match Date" : "تاريخ المباراة", value: matchDate },
      { label: lang === "en" ? "Kickoff Time" : "توقيت المباراة", value: matchTime },
      { label: lang === "en" ? "Referee" : "الحكم", value: refereeText },
      { label: lang === "en" ? "Stadium" : "الملعب", value: stadium },
      { label: lang === "en" ? "Result" : "نتيجة المباراة", value: scoreLine },
    ];`
  );
  updatedScript = updatedScript.replace(
    /articleContent\.innerHTML = \\?`[\s\S]*?^\s*\\?`;/mu,
    `articleContent.innerHTML = \`
      \${lang === "en" ? \`
      <p>
        All eyes are on the upcoming clash between \${__rf(match, "home_team")} and \${__rf(match, "away_team")} in the \${leagueName} competitions.
        The match will be held at \${stadium}, with kickoff scheduled for \${matchTime} on \${matchDate}.
      </p>
      <p>
        Regarding organizational details, the available data indicates that the match will be officiated by \${refereeText}.
        As for TV broadcasting, the currently available channels are \${channelsText}. This content is built based on the API details.
      </p>
      <p>
        On this page, you will find a dedicated space for the live stream once available, along with a quick summary of the match.
      </p>
      <div class="match-facts-box">
        <div class="match-facts-title">Match Card: \${__rf(match, "home_team")} vs \${__rf(match, "away_team")}</div>
      \` : \`
      <p>
        تتجه الأنظار إلى مواجهة تجمع بين \${match.home_team} و \${match.away_team} ضمن منافسات \${leagueName}، في لقاء
        ينتظر أن يحظى باهتمام كبير من المتابعين. تقام المباراة على ملعب \${stadium}، بينما حدد موعد الانطلاق عند
        \${matchTime} يوم \${matchDate}.
      </p>
      <p>
        على مستوى التفاصيل التنظيمية، تشير البيانات المتوفرة إلى أن إدارة اللقاء ستكون بقيادة \${refereeText}.
        أما بخصوص النقل التلفزيوني، فالقنوات المتاحة حاليًا هي \${channelsText}. تم بناء هذا المحتوى اعتمادًا على
        تفاصيل المباراة القادمة من الـ API حتى تكون الصفحة مرتبطة مباشرة ببيانات اللقاء نفسه.
      </p>
      <p>
        ستجد في هذه الصفحة مساحة مخصصة للبث المباشر متى توفر الإطار الخاص به، إلى جانب ملخص معلوماتي سريع يساعد
        الزائر على معرفة أبرز عناصر المباراة دون تشتيت. وإذا لم يكن البث متاحًا بعد، تبقى معلومات الموعد والملعب
        والقنوات والحكم جاهزة للعرض بشكل واضح ومتناسق مع تصميم الموقع.
      </p>
      <div class="match-facts-box">
        <div class="match-facts-title">بطاقة المباراة \${match.home_team} Vs \${match.away_team}</div>
      \`}
        <div class="match-facts-table-wrap">
          <table class="match-facts-table">
            <tbody>
              \${tableRows
        .map(
          (row) => \`
                    <tr>
                      <th>\${row.label}</th>
                      <td>\${row.value}</td>
                    </tr>
                  \`
        )
        .join("")}
            </tbody>
          </table>
        </div>
      </div>
    \`;`
  );
  updatedScript = updatedScript.replace(
    /function extractChannels\(match\) \{[\s\S]*?return \[\.\.\.new Set\(channelList\.filter\(Boolean\)\)\];\s*\}/,
    `function extractChannels(match) {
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
            channelList.push(commentatorName ? \`\${channelName} - \${commentatorName}\` : channelName);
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
              channelList.push(commentatorName ? \`\${nestedName} - \${commentatorName}\` : nestedName);
            }
            return;
          }

          const normalizedName = String(name || "").trim();
          const normalizedInfo = String(info || "").trim();
          if (normalizedName && normalizedInfo) {
            channelList.push(\`\${normalizedName} - \${normalizedInfo}\`);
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
  }`
  );
  updatedScript = updatedScript.replace(
    /function extractReferees\(match\) \{[\s\S]*?return names\.length \? names\.slice\(0, 3\) : \[String\(directValue\)\.slice\(0, 80\)\];\s*\}/,
    `function extractReferees(match) {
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

        return refereeType ? \`\${refereeType}: \${refereeName}\` : refereeName;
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
  }`
  );
  updatedScript = updatedScript.replace(
    /function safeJsonParse\(value\) \{\s*if \(!value \|\| typeof value !== "string"\) \{\s*return null;\s*\}\s*try \{\s*return JSON\.parse\(value\);\s*\} catch \(error\) \{\s*return null;\s*\}\s*\}/,
    `function safeJsonParse(value) {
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
  }`
  );

  const replacements = [
    [
      'const leagueName = details.league_name || match.league_name || "البطولة";',
      'const leagueName = __rf(details, "league_name") || __rf(match, "league_name") || "---";',
    ],
    [
      'details.stadium || details.stadium_name || match.stadium_name || "لم يتم تحديد الملعب";',
      '__rf(details, "stadium") || __rf(details, "stadium_name") || __rf(match, "stadium_name") || "---";',
    ],
    [
      'details.match_time ||\n        details.details_match_time ||\n        match.details_match_time ||\n        match.match_time ||\n        "غير محدد"',
      'details.match_time ||\n        details.details_match_time ||\n        match.details_match_time ||\n        match.match_time ||\n        "---"',
    ],
    [
      'const refereeText = referees.length ? referees.join("، ") : "لم يتم تحديد الحكم";',
      'const refereeText = (function(){ if (!referees.length) return "---"; var raw = referees[0] || ""; var parts = raw.split(/[،,]/); var first = parts[0].trim(); first = first.replace(/^(main\\s+referee|referee|match\\s+official|حكم\\s*(الساحة|ساحة)?)[:\\s-]*/i, "").trim(); return first || "---"; })();',
    ],
    [
      'const channelsText = channels.length ? channels.join("، ") : "لم يتم تحديد القنوات";',
      'const channelsText = channels.length ? channels.join("، ") : "---";',
    ],
    [
      'const scoreLine = `${match.home_team} <span class="match-score-ltr" dir="ltr">${score.home ?? "-"} - ${score.away ?? "-"}</span> ${match.away_team}`;',
      'const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;\n    const scoreLine = `${__rf(match, "home_team")} <span class="match-score-ltr" dir="ltr">${__isRtl ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl ? (score.home ?? "-") : (score.away ?? "-")}</span> ${__rf(match, "away_team")}`;',
    ],
    [
      'const primaryChannel = channels.length ? channels[0] : "لم يتم تحديد القناة";',
      'const primaryChannel = channels.length ? channels[0] : "---";',
    ],
    [
      'articleTitle.textContent = `مشاهدة مباراة ${match.home_team} و ${match.away_team} بث مباشر`;',
      'articleTitle.textContent = lang === "en" ? `Watch ${__rf(match, "home_team")} vs ${__rf(match, "away_team")} Live Stream` : `مشاهدة مباراة ${match.home_team} و ${match.away_team} بث مباشر`;',
    ],
    [
      '<h2>${match.home_team || "الفريق الأول"}</h2>',
      '<h2>${__rf(match, "home_team") || "الفريق الأول"}</h2>',
    ],
    [
      '<h2>${match.away_team || "الفريق الثاني"}</h2>',
      '<h2>${__rf(match, "away_team") || "الفريق الثاني"}</h2>',
    ],
    [
      'alt="${match.home_team}"',
      'alt="${__rf(match, "home_team")}"',
    ],
    [
      'alt="${match.away_team}"',
      'alt="${__rf(match, "away_team")}"',
    ],
    [
      'primary: `${score.home ?? "-"} - ${score.away ?? "-"}`,',
      'primary: (function(){ var __isRtl2 = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true; return `${__isRtl2 ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl2 ? (score.home ?? "-") : (score.away ?? "-")}`; })(),',
    ],
    [
      'const homeTeam = String(match.home_team || "الفريق الأول").trim();',
      'const homeTeam = String(__rf(match, "home_team") || "الفريق الأول").trim();',
    ],
    [
      'const awayTeam = String(match.away_team || "الفريق الثاني").trim();',
      'const awayTeam = String(__rf(match, "away_team") || "الفريق الثاني").trim();',
    ],
    [
      'const leagueName = String(details.league_name || match.league_name || "أهم الدوريات").trim();',
      'const leagueName = String(__rf(details, "league_name") || __rf(match, "league_name") || "أهم الدوريات").trim();',
    ],
  ];

  replacements.forEach(([searchValue, replacementValue]) => {
    updatedScript = updatedScript.replace(searchValue, replacementValue);
  });

  // Clean up any existing __blogeDict fallbacks to use "---" instead
  updatedScript = updatedScript.replace(
    /\(typeof __blogeDict !== "undefined" \? __blogeDict\["البطولة"\] : "البطولة"\)/g,
    '"---"'
  );
  updatedScript = updatedScript.replace(
    /\(typeof __blogeDict !== "undefined" \? __blogeDict\["لم يتم تحديد الملعب"\] : "لم يتم تحديد الملعب"\)/g,
    '"---"'
  );
  updatedScript = updatedScript.replace(
    /\(typeof __blogeDict !== "undefined" \? __blogeDict\["غير محدد"\] : "غير محدد"\)/g,
    '"---"'
  );
  updatedScript = updatedScript.replace(
    /\(typeof __blogeDict !== "undefined" \? __blogeDict\["لم يتم تحديد الحكم"\] : "لم يتم تحديد الحكم"\)/g,
    '"---"'
  );
  updatedScript = updatedScript.replace(
    /\(typeof __blogeDict !== "undefined" \? __blogeDict\["لم يتم تحديد القنوات"\] : "لم يتم تحديد القنوات"\)/g,
    '"---"'
  );
  updatedScript = updatedScript.replace(
    /\(typeof __blogeDict !== "undefined" \? __blogeDict\["لم يتم تحديد القناة"\] : "لم يتم تحديد القناة"\)/g,
    '"---"'
  );

  // Clean up any old scoreLine patterns to use __isRtl
  updatedScript = updatedScript.replace(
    /const scoreLine = `\$\{__rf\(match, "home_team"\)\} <span class="match-score-ltr" dir="ltr">\$\{score\.home \?\? "-"\} - \$\{score\.away \?\? "-"\}<\/span> \$\{__rf\(match, "away_team"\)\}`;/g,
    'const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;\n    const scoreLine = `${__rf(match, "home_team")} <span class="match-score-ltr" dir="ltr">${__isRtl ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl ? (score.home ?? "-") : (score.away ?? "-")}</span> ${__rf(match, "away_team")}`;'
  );
  updatedScript = updatedScript.replace(
    /const scoreLine = `\$\{__rf\(match, "home_team"\)\} <span class="match-score-ltr" dir="ltr">\$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? score\.away : score\.home\) \?\? "-"\} - \$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? score\.home : score\.away\) \?\? "-"\}<\/span> \$\{__rf\(match, "away_team"\)\}`;/g,
    'const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;\n    const scoreLine = `${__rf(match, "home_team")} <span class="match-score-ltr" dir="ltr">${__isRtl ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl ? (score.home ?? "-") : (score.away ?? "-")}</span> ${__rf(match, "away_team")}`;'
  );
  updatedScript = updatedScript.replace(
    /const scoreLine = `\$\{__rf\(match, "away_team"\)\} <span class="match-score-ltr" dir="ltr">\$\{score\.away \?\? "-"\} - \$\{score\.home \?\? "-"\}<\/span> \$\{__rf\(match, "home_team"\)\}`;/g,
    'const __isRtl = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true;\n    const scoreLine = `${__rf(match, "home_team")} <span class="match-score-ltr" dir="ltr">${__isRtl ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl ? (score.home ?? "-") : (score.away ?? "-")}</span> ${__rf(match, "away_team")}`;'
  );
  // Match the inline-flex spans primary score pattern from the original template
  updatedScript = updatedScript.replace(
    /primary: `<span[^>]*style="[^"]*display:\s*inline-flex[^"]*"[^>]*><span>\$\{score\.home \?\? "-"\}<\/span><span>-<\/span><span>\$\{score\.away \?\? "-"\}<\/span><\/span>`,/g,
    'primary: (function(){ var __isRtl2 = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true; return `${__isRtl2 ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl2 ? (score.home ?? "-") : (score.away ?? "-")}`; })(),'
  );
  // Match simple primary score patterns
  updatedScript = updatedScript.replace(
    /primary: `\$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? score\.away : score\.home\) \?\? "-"\} - \$\{\(window\.__blogeGetLang && window\.__blogeGetLang\(\) === "ar" \? score\.home : score\.away\) \?\? "-"\}`,/g,
    'primary: (function(){ var __isRtl2 = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true; return `${__isRtl2 ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl2 ? (score.home ?? "-") : (score.away ?? "-")}`; })(),'
  );
  updatedScript = updatedScript.replace(
    /primary: `\$\{score\.away \?\? "-"\} - \$\{score\.home \?\? "-"\}`,/g,
    'primary: (function(){ var __isRtl2 = typeof window.__blogeGetLang === "function" ? window.__blogeGetLang() === "ar" : true; return `${__isRtl2 ? (score.away ?? "-") : (score.home ?? "-")} - ${__isRtl2 ? (score.home ?? "-") : (score.away ?? "-")}`; })(),'
  );
  updatedScript = updatedScript.replace(
    /heroContainer\.innerHTML = \\?`[\s\S]*?match-hero-stage[\s\S]*?hero-teams[\s\S]*?hero-team[\s\S]*?hero-versus[\s\S]*?hero-team[\s\S]*?\\?`;/g,
    `heroContainer.innerHTML = \`
      <div class="match-hero-stage">
        <div class="hero-teams">
          <div class="hero-team hero-team-home">
            <img src="\${match.home_logo || "https://via.placeholder.com/90"}" alt="\${__rf(match, "home_team")}" width="98" height="98" decoding="async" onerror="this.src='https://via.placeholder.com/90'">
            <h2>\${__rf(match, "home_team") || "Home Team"}</h2>
          </div>

          <div class="hero-versus">
            \${centerMarkup}
          </div>

          <div class="hero-team hero-team-away">
            <img src="\${match.away_logo || "https://via.placeholder.com/90"}" alt="\${__rf(match, "away_team")}" width="98" height="98" decoding="async" onerror="this.src='https://via.placeholder.com/90'">
            <h2>\${__rf(match, "away_team") || "Away Team"}</h2>
          </div>
        </div>
      </div>
    \`;`
  );

  return updatedScript;
}

function patchNewsTemplateRuntimeScript(scriptSource) {
  if (
    !scriptSource.includes("fetchNewsDetails") &&
    !scriptSource.includes("renderNews")
  ) {
    return scriptSource;
  }

  let updatedScript = injectLanguageRefreshRegistration(
    scriptSource,
    'if (window.__blogeRegisterLangRefresh) window.__blogeRegisterLangRefresh(function () { if (typeof fetchNewsDetails === "function" && typeof newsId !== "undefined" && newsId) fetchNewsDetails(newsId); });'
  );
  updatedScript = updatedScript.replace(
    'return new Intl.DateTimeFormat("ar", {',
    'return new Intl.DateTimeFormat(window.__blogeGetLang && window.__blogeGetLang() === "en" ? "en" : "ar", {'
  );

  const replacements = [
    [
      'const title = news.title || news.title_en || "تفاصيل الخبر";',
      'const title = __rf(news, "title") || "تفاصيل الخبر";',
    ],
    [
      'const bodyHtml = sanitizeBody(news.body || news.body_en || "<p>لا يوجد محتوى متاح لهذا الخبر.</p>");',
      'const bodyHtml = sanitizeBody(__rf(news, "body") || "<p>لا يوجد محتوى متاح لهذا الخبر.</p>");',
    ],
    [
      'const title = String(news.title || news.title_en || "تفاصيل الخبر").trim();',
      'const title = String(__rf(news, "title") || "تفاصيل الخبر").trim();',
    ],
    [
      'const rawBody = stripHtml(news.body || news.body_en || "").trim();',
      'const rawBody = stripHtml(__rf(news, "body") || "").trim();',
    ],
    [
      'const byTitle = slugifyForUrl(news.title || news.title_en || "");',
      'const byTitle = slugifyForUrl(__rf(news, "title") || "");',
    ],
    [
      'const byBody = slugifyForUrl(stripHtml(news.body || news.body_en || ""));',
      'const byBody = slugifyForUrl(stripHtml(__rf(news, "body") || ""));',
    ],
    [
      'inLanguage: "ar",',
      'inLanguage: window.__blogeGetLang && window.__blogeGetLang() === "en" ? "en" : "ar",',
    ],
  ];

  replacements.forEach(([searchValue, replacementValue]) => {
    updatedScript = updatedScript.replace(searchValue, replacementValue);
  });

  return updatedScript;
}

function injectLanguageRefreshRegistration(scriptSource, registrationStatement) {
  const normalizedStatement = String(registrationStatement || "").trim();
  if (!normalizedStatement || scriptSource.includes(normalizedStatement)) {
    return scriptSource;
  }

  const domReadyPattern =
    /(document\.addEventListener\(\s*["']DOMContentLoaded["']\s*,\s*(?:\(\)\s*=>\s*\{|function\s*\(\)\s*\{))/;

  if (domReadyPattern.test(scriptSource)) {
    return scriptSource.replace(domReadyPattern, `$1\n${normalizedStatement}`);
  }

  return `${normalizedStatement}\n${scriptSource}`;
}

function replaceApiSettingsInScriptSource(scriptSource, apiKey, keyProviderUrl) {
  if (typeof scriptSource !== "string" || !scriptSource.trim()) {
    return scriptSource;
  }

  let updatedScript = scriptSource;

  if (apiKey) {
    updatedScript = replaceScriptConstantValue(updatedScript, ["API_KEY"], apiKey);
  }

  if (keyProviderUrl) {
    updatedScript = replaceScriptConstantValue(
      updatedScript,
      KEY_PROVIDER_VARIABLE_NAMES,
      keyProviderUrl
    );
  }

  return updatedScript;
}

function replaceScriptConstantValue(scriptSource, variableNames, value) {
  const normalizedValue = typeof value === "string" ? value.trim() : "";
  if (!normalizedValue) {
    return scriptSource;
  }

  let updatedScript = scriptSource;
  variableNames.forEach((variableName) => {
    const variablePattern = new RegExp(
      `((?:const|let|var)\\s+${escapeRegExp(variableName)}\\s*=\\s*)(["'])([\\s\\S]*?)\\2(\\s*;?)`,
      "gi"
    );

    updatedScript = updatedScript.replace(
      variablePattern,
      (_match, prefix, quote, _value, suffix) =>
        `${prefix}${quote}${escapeJavaScriptString(normalizedValue, quote)}${quote}${suffix || ";"}`
    );
  });

  return updatedScript;
}

function decodeBase64Unicode(value) {
  try {
    return decodeURIComponent(escape(window.atob(String(value))));
  } catch (_error) {
    return "";
  }
}

function encodeBase64Unicode(value) {
  try {
    return window.btoa(unescape(encodeURIComponent(String(value))));
  } catch (_error) {
    return "";
  }
}

function escapeJavaScriptString(value, quote) {
  return String(value)
    .replace(/\\/g, "\\\\")
    .replace(/\r/g, "\\r")
    .replace(/\n/g, "\\n")
    .replace(quote === "'" ? /'/g : /"/g, `\\${quote}`);
}

function normalizeHexColor(colorValue, fallback) {
  const trimmed = typeof colorValue === "string" ? colorValue.trim() : "";
  return /^#[0-9a-f]{6}$/i.test(trimmed) ? trimmed.toLowerCase() : fallback;
}

function setStatus(message, type) {
  dom.statusBox.textContent = message;
  dom.statusBox.classList.remove("is-error", "is-success");

  if (type === "error") {
    dom.statusBox.classList.add("is-error");
    return;
  }

  if (type === "success") {
    dom.statusBox.classList.add("is-success");
  }
}

function buildOutputFileName(fileName) {
  const baseName = fileName ? fileName.replace(/\.xml$/i, "") : "blogger-template";
  return `${baseName}-customized.xml`;
}

function downloadTextFile(content, fileName, mimeType) {
  const blob = new Blob([content], { type: mimeType });
  const objectUrl = URL.createObjectURL(blob);
  const anchor = document.createElement("a");

  anchor.href = objectUrl;
  anchor.download = fileName;
  document.body.appendChild(anchor);
  anchor.click();
  anchor.remove();

  setTimeout(() => {
    URL.revokeObjectURL(objectUrl);
  }, 1500);
}

function indentMultilineText(text, indent) {
  return String(text)
    .split(/\r?\n/)
    .map((line) => `${indent}${line}`)
    .join("\n");
}

function validateXmlString(xmlText) {
  if (typeof DOMParser === "undefined") {
    return { valid: true, message: "" };
  }

  try {
    const parser = new DOMParser();
    const xmlDocument = parser.parseFromString(xmlText, "application/xml");
    const parserError = xmlDocument.querySelector("parsererror");

    if (!parserError) {
      return { valid: true, message: "" };
    }

    const compactMessage = parserError.textContent.replace(/\s+/g, " ").trim();
    return {
      valid: false,
      message: compactMessage || "حدث خطأ غير معروف أثناء تحليل XML.",
    };
  } catch (error) {
    return {
      valid: false,
      message: "تعذر التحقق من XML داخل المتصفح.",
    };
  }
}

function escapeRegExp(value) {
  return String(value).replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}

function escapeXmlAttribute(value) {
  return String(value)
    .replace(/&/g, "&amp;")
    .replace(/'/g, "&apos;")
    .replace(/"/g, "&quot;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;");
}

function escapeHtmlAttributeForMarkup(value) {
  return String(value)
    .replace(/&/g, "&amp;")
    .replace(/"/g, "&quot;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;");
}

function decodeHtmlEntities(value) {
  const textarea = document.createElement("textarea");
  textarea.innerHTML = value;
  return textarea.value;
}

function applyAlpha(hexColor, opacity) {
  const normalized = normalizeHexColor(hexColor, "#ffffff");
  const red = Number.parseInt(normalized.slice(1, 3), 16);
  const green = Number.parseInt(normalized.slice(3, 5), 16);
  const blue = Number.parseInt(normalized.slice(5, 7), 16);
  return `rgba(${red}, ${green}, ${blue}, ${opacity})`;
}
