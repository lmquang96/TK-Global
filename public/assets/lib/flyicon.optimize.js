/**
 * TK Global Publisher Fly Icon
 * Mobile only.
 */
(function () {
  'use strict';

  const MINUTE = 60_000;
  const HOUR = 60 * MINUTE;
  const MOBILE_BREAKPOINT = 768;
  const CACHE_TTL = HOUR;
  const FETCH_TIMEOUT = 10_000;
  const CONTAINER_ID = 'pvoucher-live-container';

  const API_URL = 'https://pub.tkglobal.asia/api/common/get-urls-by-id';
  const API_TOKEN = 'MTcxNjY5NjAwMDBfVDdFUFBVSzJNNFVGTTZITU1UV1dQVEVVRUk3T0tQT1M';

  const memory = new Map();
  const failedWrites = new Set();

  let pending = false;

  // ============================
  // Configuration
  // ============================

  function number(value, fallback, min, max) {
    if (typeof value !== 'number' && (typeof value !== 'string' || !value.trim())) {
      return fallback;
    }

    const parsed = Number(value);

    return Number.isFinite(parsed) ? Math.min(max, Math.max(min, parsed)) : fallback;
  }

  function readConfig() {
    const affiliateId = typeof window.pAffiliateId === 'string' ? window.pAffiliateId.trim() : '';

    if (!affiliateId) {
      return null;
    }

    return {
      affiliateId,

      width: number(window.pWidthMobileScreen, 100, 1, 1000),

      position: number(window.iconPosition, 50, 0, 100),

      side: window.iconXAxis === 'left' ? 'left' : 'right',

      closeOpensLink: window.pIncludeCloseMobile === undefined ? true : window.pIncludeCloseMobile === true,

      followLink: window.iconFollowLink === true,

      restTime: number(window.pLoopTimeHours, 60, 0, Number.MAX_SAFE_INTEGER / HOUR) * HOUR,

      sleep: number(window.pSleepMinutes, 0, 0, 2147483647 / MINUTE) * MINUTE,

      delay: number(window.pDelayMinutes, 0, 0, 2147483647 / MINUTE) * MINUTE,

      prefix: 'tkglobal:flyicon:' + affiliateId + ':'
    };
  }

  // ============================
  // Storage
  // ============================

  function readStorage(key) {
    if (failedWrites.has(key)) {
      return memory.get(key) || null;
    }

    try {
      const raw = window.localStorage.getItem(key);

      return raw === null ? null : JSON.parse(raw);
    } catch (_) {
      return memory.get(key) || null;
    }
  }

  function writeStorage(key, value) {
    memory.set(key, value);

    try {
      window.localStorage.setItem(key, JSON.stringify(value));

      failedWrites.delete(key);
    } catch (_) {
      // Fallback if localStorage is unavailable.
      failedWrites.add(key);
    }
  }

  // ============================
  // URL validation
  // ============================

  function safeUrl(value) {
    if (typeof value !== 'string' || !value.trim()) {
      return null;
    }

    try {
      const url = new URL(value.trim());

      if (url.protocol !== 'https:' || !url.hostname || url.username || url.password) {
        return null;
      }

      return url.href;
    } catch (_) {
      return null;
    }
  }

  // ============================
  // Prepare API data
  // ============================

  function prepareData(data, followLink) {
    if (!data || !Array.isArray(data.urls) || !Array.isArray(data.flyBanner)) {
      return null;
    }

    const urls = data.urls.map(safeUrl);
    const banners = data.flyBanner.map(safeUrl);

    if (followLink) {
      // Preserve the relationship between a URL and its banner.
      const pairs = urls
        .map((url, i) => ({
          url,
          banner: banners[i]
        }))
        .filter(pair => pair.url && pair.banner);

      return pairs.length
        ? {
            urls: pairs.map(pair => pair.url),
            banners: pairs.map(pair => pair.banner)
          }
        : null;
    }

    const validUrls = urls.filter(Boolean);
    const validBanners = banners.filter(Boolean);

    return validUrls.length && validBanners.length
      ? {
          urls: validUrls,
          banners: validBanners
        }
      : null;
  }

  // ============================
  // Fetch API and cache
  // ============================

  async function getData(config) {
    const key = config.prefix + 'cache';
    const cache = readStorage(key);
    const now = Date.now();

    // Number.isFinite() được sử dụng để kiểm tra một giá trị có phải là số hữu hạn hợp lệ hay không, tức là loại bỏ các trường hợp NaN, Infinity và -Infinity.

    if (cache && Number.isFinite(cache.loadedAt) && cache.loadedAt <= now && now - cache.loadedAt < CACHE_TTL) {
      const data = prepareData(cache.data, config.followLink);

      if (data) {
        return data;
      }
    }

    const endpoint = new URL(API_URL);

    endpoint.searchParams.set('token', API_TOKEN);
    endpoint.searchParams.set('affId', config.affiliateId);

    // AbortController được sử dụng để chủ động hủy một request đang được thực hiện bởi fetch()
    // Khác với axios hay Laravel HTTP Client, fetch() không có sẵn tham số timeout để cấu hình trực tiếp.
    // đảm bảo rằng khi API gặp sự cố như server quá tải, DNS chậm hoặc mất kết nối, script sẽ không giữ request ở trạng thái chờ quá lâu.

    const controller = new AbortController();

    const timer = setTimeout(() => controller.abort(), FETCH_TIMEOUT);

    try {
      const response = await fetch(endpoint.href, {
        signal: controller.signal,
        credentials: 'omit'
      });

      if (!response.ok) {
        return null;
      }

      const json = await response.json();

      if (!json || json.status !== 'success') {
        return null;
      }

      const data = prepareData(json.response, config.followLink);

      if (!data) {
        return null;
      }

      // Preserve original array alignment in cache.
      writeStorage(key, {
        loadedAt: Date.now(),
        data: {
          urls: json.response.urls,
          flyBanner: json.response.flyBanner
        }
      });

      return data;
    } finally {
      clearTimeout(timer);
    }
  }

  // ============================
  // Lifecycle
  // ============================

  function getState(config) {
    const state = readStorage(config.prefix + 'state');

    return {
      index: state && Number.isSafeInteger(state.index) && state.index >= 0 ? state.index : -1,

      endedAt:
        state && Number.isFinite(state.endedAt) && state.endedAt > 0 && state.endedAt <= Date.now() ? state.endedAt : 0
    };
  }

  function isResting(state, config, now = Date.now()) {
    return state.endedAt > 0 && now - state.endedAt < config.restTime;
  }

  function nextIndex(state, length) {
    return state.index >= 0 && state.index < length - 1 ? state.index + 1 : 0;
  }

  // ============================
  // Create DOM elements safely
  // ============================

  function createIcon(config, bannerUrl) {
    const container = document.createElement('div');

    container.id = CONTAINER_ID;

    Object.assign(container.style, {
      position: 'fixed',
      top: config.position + '%',
      transform: 'translateY(-50%)'
    });

    container.style[config.side] = '8px';

    // Wrapper
    const wrapper = document.createElement('div');

    wrapper.style.position = 'relative';

    // Close button
    const close = document.createElement('div');

    close.id = 'pvoucher-live-close';
    close.textContent = '✖';

    close.setAttribute('role', 'button');
    close.setAttribute('aria-label', 'Close');
    close.tabIndex = 0;

    Object.assign(close.style, {
      position: 'absolute',
      top: '-20px',
      right: '0',
      backgroundColor: '#ffffff',
      border: '1px solid #bbbbbb',
      width: 'fit-content',
      display: 'inline',
      borderRadius: '50%',
      padding: '3px 6px',
      fontSize: '12px',
      fontWeight: '600',
      cursor: 'pointer',
      lineHeight: 'initial'
    });

    // Icon
    const icon = document.createElement('div');

    icon.id = 'pvoucher-live-icon';

    icon.setAttribute('role', 'button');
    icon.setAttribute('aria-label', 'Open offer');
    icon.tabIndex = 0;

    Object.assign(icon.style, {
      width: config.width + 'px',
      cursor: 'pointer',
      transform: 'rotate(0deg)'
    });

    // Image
    const image = document.createElement('img');

    image.alt = '';
    image.style.width = '100%';

    // Assign validated URL directly to DOM property.
    // No HTML string interpolation.
    image.src = bannerUrl;

    // Build DOM structure.
    icon.appendChild(image);

    wrapper.appendChild(close);
    wrapper.appendChild(icon);

    container.appendChild(wrapper);

    return {
      container,
      close,
      icon,
      image
    };
  }

  // ============================
  // Click and keyboard events
  // ============================

  function onActivate(element, action) {
    element.addEventListener('click', action);

    element.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();

        if (!event.repeat) {
          action();
        }
      }
    });
  }

  // ============================
  // Animation
  // ============================

  function startAnimation(icon, container) {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return () => {};
    }

    let stopped = false;
    let frameId;
    let timerId;
    let startedAt = null;

    function animate(timestamp) {
      if (stopped || !container.isConnected || container.style.display === 'none') {
        return;
      }

      if (startedAt === null) {
        startedAt = timestamp;
      }

      const progress = Math.min((timestamp - startedAt) / 1000, 1);

      const angle = Math.sin(progress * 4 * Math.PI) * 15 * (1 - progress);

      icon.style.transform = 'rotate(' + angle + 'deg)';

      if (progress < 1) {
        frameId = requestAnimationFrame(animate);
      } else {
        icon.style.transform = 'rotate(0deg)';

        timerId = setTimeout(() => {
          startedAt = null;
          frameId = requestAnimationFrame(animate);
        }, 1000);
      }
    }

    frameId = requestAnimationFrame(animate);

    return function stop() {
      stopped = true;

      cancelAnimationFrame(frameId);
      clearTimeout(timerId);

      icon.style.transform = 'rotate(0deg)';
    };
  }

  // ============================
  // Render and handle interaction
  // ============================

  function mount(config, data) {
    const state = getState(config);

    if (isResting(state, config) || document.getElementById(CONTAINER_ID)) {
      return;
    }

    let bannerIndex = config.followLink
      ? nextIndex(state, data.urls.length)
      : Math.floor(Math.random() * data.banners.length);

    const { container, close, icon, image } = createIcon(config, data.banners[bannerIndex]);

    let closeOpensLink = config.closeOpensLink;
    let hidden = false;
    let stopAnimation = () => {};

    function hide() {
      hidden = true;

      container.style.display = 'none';

      stopAnimation();
    }

    function openOffer(fromClose) {
      if (hidden) {
        return;
      }

      const now = Date.now();
      const current = getState(config);

      if (isResting(current, config, now)) {
        if (fromClose) {
          hide();
        }

        return;
      }

      const index = config.followLink ? bannerIndex : nextIndex(current, data.urls.length);

      const url = safeUrl(data.urls[index]);

      if (!url) {
        return;
      }

      // Open synchronously inside user interaction.
      window.open(url, '_blank', 'noopener,noreferrer');

      const last = index === data.urls.length - 1;

      writeStorage(config.prefix + 'state', {
        index,
        endedAt: last ? now : 0
      });

      closeOpensLink = false;

      if (last) {
        hide();
      } else if (config.followLink) {
        bannerIndex = index + 1;

        image.src = data.banners[bannerIndex];
      }
    }

    onActivate(icon, () => {
      openOffer(false);
    });

    onActivate(close, () => {
      if (closeOpensLink) {
        openOffer(true);
      } else {
        hide();
      }
    });

    image.addEventListener('error', hide);

    document.body.appendChild(container);

    stopAnimation = startAnimation(icon, container);
  }

  // ============================
  // Public handler
  // ============================

  window.flyHander = async function flyHander() {
    // Mobile only. Prevent duplicate initialization.
    if (window.innerWidth >= MOBILE_BREAKPOINT || pending || document.getElementById(CONTAINER_ID)) {
      return false;
    }

    const config = readConfig();

    if (!config) {
      return false;
    }

    pending = true;

    try {
      const cache = readStorage(config.prefix + 'cache');

      const delay = cache ? config.delay : config.sleep;

      await new Promise(resolve => {
        setTimeout(resolve, delay);
      });

      if (
        !document.body ||
        window.innerWidth >= MOBILE_BREAKPOINT ||
        document.getElementById(CONTAINER_ID) ||
        isResting(getState(config), config)
      ) {
        return false;
      }

      const data = await getData(config);

      if (data && document.body && window.innerWidth < MOBILE_BREAKPOINT) {
        mount(config, data);
      }
    } catch (_) {
      // Do not disrupt the publisher website
      // if the API or network fails.
      return false;
    } finally {
      pending = false;
    }
  };
})();
