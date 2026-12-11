const THEME_STORAGE_KEY = "bloge-theme";

function getSavedTheme() {
  try {
    const saved = localStorage.getItem(THEME_STORAGE_KEY);
    if (saved === "dark" || saved === "light") {
      return saved;
    }
  } catch (error) {
    // Ignore storage failures and fallback to system setting.
  }

  const prefersDark =
    window.matchMedia &&
    window.matchMedia("(prefers-color-scheme: dark)").matches;

  return prefersDark ? "dark" : "light";
}

function applyTheme(isDark) {
  document.body.classList.toggle("dark-theme", Boolean(isDark));
}

function persistTheme(isDark) {
  try {
    localStorage.setItem(THEME_STORAGE_KEY, isDark ? "dark" : "light");
  } catch (error) {
    // Ignore storage failures silently.
  }
}

function initThemeToggle() {
  const themeToggleBtn = document.getElementById("theme-toggle-btn");
  let isDarkIcon = getSavedTheme() === "dark";
  applyTheme(isDarkIcon);

  const sunIcon = `
    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <path d="M7.28451 10.3333C7.10026 10.8546 7 11.4156 7 12C7 14.7614 9.23858 17 12 17C14.7614 17 17 14.7614 17 12C17 9.23858 14.7614 7 12 7C11.4156 7 10.8546 7.10026 10.3333 7.28451" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M12 2V4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M12 20V22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M4 12L2 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M22 12L20 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M19.7778 4.22266L17.5558 6.25424" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M4.22217 4.22266L6.44418 6.25424" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M6.44434 17.5557L4.22211 19.7779" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
      <path d="M19.7778 19.7773L17.5558 17.5551" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
    </svg>
  `;

  const moonIcon = `
    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <path d="M13.5 8H16.5L13.5 11H16.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
      <path d="M18 2H22L18 6H22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
      <path d="M21.0672 11.8568L20.4253 11.469L21.0672 11.8568ZM12.1432 2.93276L11.7553 2.29085V2.29085L12.1432 2.93276ZM7.37554 20.013C7.017 19.8056 6.5582 19.9281 6.3508 20.2866C6.14339 20.6452 6.26591 21.104 6.62446 21.3114L7.37554 20.013ZM2.68862 17.3755C2.89602 17.7341 3.35482 17.8566 3.71337 17.6492C4.07191 17.4418 4.19443 16.983 3.98703 16.6245L2.68862 17.3755ZM21.25 12C21.25 17.1086 17.1086 21.25 12 21.25V22.75C17.9371 22.75 22.75 17.9371 22.75 12H21.25ZM2.75 12C2.75 6.89137 6.89137 2.75 12 2.75V1.25C6.06294 1.25 1.25 6.06294 1.25 12H2.75ZM15.5 14.25C12.3244 14.25 9.75 11.6756 9.75 8.5H8.25C8.25 12.5041 11.4959 15.75 15.5 15.75V14.25ZM20.4253 11.469C19.4172 13.1373 17.5882 14.25 15.5 14.25V15.75C18.1349 15.75 20.4407 14.3439 21.7092 12.2447L20.4253 11.469ZM9.75 8.5C9.75 6.41182 10.8627 4.5828 12.531 3.57467L11.7553 2.29085C9.65609 3.5593 8.25 5.86509 8.25 8.5H9.75ZM12 2.75C11.9115 2.75 11.8077 2.71008 11.7324 2.63168C11.6686 2.56527 11.6538 2.50244 11.6503 2.47703C11.6461 2.44587 11.6482 2.35557 11.7553 2.29085L12.531 3.57467C13.0342 3.27065 13.196 2.71398 13.1368 2.27627C13.0754 1.82126 12.7166 1.25 12 1.25V2.75ZM21.7092 12.2447C21.6444 12.3518 21.5541 12.3539 21.523 12.3497C21.4976 12.3462 21.4347 12.3314 21.3683 12.2676C21.2899 12.1923 21.25 12.0885 21.25 12H22.75C22.75 11.2834 22.1787 10.9246 21.7237 10.8632C21.286 10.804 20.7293 10.9658 20.4253 11.469L21.7092 12.2447ZM12 21.25C10.3139 21.25 8.73533 20.7996 7.37554 20.013L6.62446 21.3114C8.2064 22.2265 10.0432 22.75 12 22.75V21.25ZM3.98703 16.6245C3.20043 15.2647 2.75 13.6861 2.75 12H1.25C1.25 13.9568 1.77351 15.7936 2.68862 17.3755L3.98703 16.6245Z" fill="currentColor"></path>
    </svg>
  `;

  if (!themeToggleBtn) {
    return;
  }

  const renderIcon = () => {
    themeToggleBtn.innerHTML = isDarkIcon ? moonIcon : sunIcon;
    themeToggleBtn.setAttribute("aria-pressed", String(isDarkIcon));
  };

  renderIcon();
  themeToggleBtn.addEventListener("click", () => {
    isDarkIcon = !isDarkIcon;
    applyTheme(isDarkIcon);
    persistTheme(isDarkIcon);
    renderIcon();
  });

  initMobileMenuToggle();

  function initMobileMenuToggle() {
    const mobileMenuBtn = document.getElementById("mobile-menu-btn");
    const mobileNavMenu = document.getElementById("mobile-nav-menu");

    if (!mobileMenuBtn || !mobileNavMenu || mobileMenuBtn.dataset.menuBound === "true") {
      return;
    }

    // Move drawer to body so it sits above overlay regardless of header stacking context.
    if (mobileNavMenu.parentElement !== document.body) {
      document.body.appendChild(mobileNavMenu);
    }

    let menuOverlay = document.getElementById("mobile-menu-overlay");
    if (!menuOverlay) {
      menuOverlay = document.createElement("div");
      menuOverlay.id = "mobile-menu-overlay";
      menuOverlay.className = "mobile-menu-overlay";
      document.body.appendChild(menuOverlay);
    }

    let closeBtn = mobileNavMenu.querySelector(".mobile-nav-close");
    if (!closeBtn) {
      closeBtn = document.createElement("button");
      closeBtn.type = "button";
      closeBtn.className = "mobile-nav-close";
      closeBtn.setAttribute("aria-label", "إغلاق القائمة");
      closeBtn.textContent = "×";
      mobileNavMenu.prepend(closeBtn);
    }

    mobileMenuBtn.dataset.menuBound = "true";
    mobileMenuBtn.setAttribute("aria-expanded", "false");

    const setMenuState = (isOpen) => {
      mobileNavMenu.classList.toggle("active", isOpen);
      menuOverlay.classList.toggle("active", isOpen);
      document.body.classList.toggle("mobile-menu-open", isOpen);
      mobileMenuBtn.setAttribute("aria-expanded", String(isOpen));
    };

    mobileMenuBtn.addEventListener("click", (event) => {
      event.stopPropagation();
      const isOpen = !mobileNavMenu.classList.contains("active");
      setMenuState(isOpen);
    });

    closeBtn.addEventListener("click", () => {
      setMenuState(false);
    });

    menuOverlay.addEventListener("click", () => {
      setMenuState(false);
    });

    mobileNavMenu.addEventListener("click", (event) => {
      const link = event.target.closest("a");
      if (!link) {
        return;
      }

      setMenuState(false);
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && mobileNavMenu.classList.contains("active")) {
        setMenuState(false);
      }
    });
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initThemeToggle);
} else {
  initThemeToggle();
}
