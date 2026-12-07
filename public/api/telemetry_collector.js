/**
 * ============================================================================
 * Project     : endure_lead_vault
 * File        : public/api/telemetry_collector.js
 * Version     : 1.0
 * Author      : ENDURE (@iendure)
 * Website     : https://endure.digital
 * GitHub      : https://github.com/iendure
 * YouTube     : https://www.youtube.com/@endure.digital
 * Description : Zero-dependency browser telemetry & multi-layer storage helper
 *               (Cookie, localStorage, sessionStorage, IndexedDB) for
 *               QuantumCMS static sites sending POST payloads to capture.php.
 * ============================================================================
 */
(function (global) {
  "use strict";

  const DB_NAME = "endure_vault_db_v1";
  const DB_STORE = "telemetry";
  const NAV_KEY = "endure_nav_history_v1";
  const UID_KEY = "endure_visitor_uid_v1";
  const UNLOCK_KEY = "endure_unlocked_books_v1";
  const MAX_ITEMS = 25;

  function nowIso() {
    return new Date().toISOString();
  }

  function genUid() {
    if (global.crypto && typeof global.crypto.randomUUID === "function") {
      return "v_" + global.crypto.randomUUID().replace(/-/g, "");
    }
    return "v_" + Math.random().toString(36).slice(2) + Date.now().toString(36);
  }

  function rootDomain() {
    const host = (global.location && global.location.hostname) ? global.location.hostname.toLowerCase() : "";
    const parts = host.split(".").filter(Boolean);
    if (parts.length >= 2) {
      return "." + parts.slice(-2).join(".");
    }
    return "";
  }

  function readCookie(name) {
    try {
      const target = encodeURIComponent(name) + "=";
      const chunks = (document.cookie || "").split(";");
      for (let i = 0; i < chunks.length; i++) {
        const c = chunks[i].trim();
        if (c.indexOf(target) === 0) {
          return decodeURIComponent(c.slice(target.length));
        }
      }
    } catch (_) {}
    return null;
  }

  function writeCookie(name, value, maxAgeSec) {
    try {
      const encoded = encodeURIComponent(value);
      if (encoded.length > 3500) return false;
      const dom = rootDomain();
      const domAttr = dom ? "; domain=" + dom : "";
      const secAttr = (global.location && global.location.protocol === "https:") ? "; Secure" : "";
      document.cookie =
        encodeURIComponent(name) +
        "=" +
        encoded +
        "; path=/; max-age=" +
        String(maxAgeSec || 15552000) +
        "; SameSite=Lax" +
        domAttr +
        secAttr;
      return true;
    } catch (_) {
      return false;
    }
  }

  function safeStorageGet(store, key) {
    try {
      if (!store) return null;
      return store.getItem(key);
    } catch (_) {
      return null;
    }
  }

  function safeStorageSet(store, key, val) {
    try {
      if (!store) return false;
      store.setItem(key, val);
      return true;
    } catch (_) {
      return false;
    }
  }

  function openIdb() {
    return new Promise((resolve) => {
      try {
        if (!global.indexedDB) return resolve(null);
        const req = global.indexedDB.open(DB_NAME, 1);
        req.onupgradeneeded = function (ev) {
          const db = ev.target.result;
          if (!db.objectStoreNames.contains(DB_STORE)) {
            db.createObjectStore(DB_STORE, { keyPath: "k" });
          }
        };
        req.onsuccess = function () { resolve(req.result); };
        req.onerror = function () { resolve(null); };
      } catch (_) {
        resolve(null);
      }
    });
  }

  async function idbGet(key) {
    const db = await openIdb();
    if (!db) return null;
    return new Promise((resolve) => {
      try {
        const tx = db.transaction(DB_STORE, "readonly");
        const st = tx.objectStore(DB_STORE);
        const req = st.get(key);
        req.onsuccess = function () { resolve(req.result ? req.result.v : null); };
        req.onerror = function () { resolve(null); };
      } catch (_) {
        resolve(null);
      }
    });
  }

  async function idbSet(key, val) {
    const db = await openIdb();
    if (!db) return false;
    return new Promise((resolve) => {
      try {
        const tx = db.transaction(DB_STORE, "readwrite");
        const st = tx.objectStore(DB_STORE);
        st.put({ k: key, v: val });
        tx.oncomplete = function () { resolve(true); };
        tx.onerror = function () { resolve(false); };
      } catch (_) {
        resolve(false);
      }
    });
  }

  function inferMetaFromPath(pathname) {
    const p = pathname || "/";
    let vertical = "";
    let kind = "";
    let lang = "";

    const langMatch = p.match(/^\/([a-z]{2,3})(?:\/|$)/i);
    if (langMatch) lang = langMatch[1].toLowerCase();

    const vertMatch = p.match(/\/topics\/vertical\/([a-z0-9_-]+)/i) || p.match(/\/learn\/([a-z0-9_-]+)/i);
    if (vertMatch) vertical = vertMatch[1].toLowerCase();

    const kindMatch = p.match(/\/topics\/kind\/([a-z0-9_-]+)/i);
    if (kindMatch) {
      kind = kindMatch[1].toLowerCase();
    } else if (/\/dictionary\/definition\//i.test(p)) {
      kind = "definition";
    } else if (/\/learn\//i.test(p)) {
      kind = "pillar";
    } else if (/\/library\//i.test(p)) {
      kind = "library";
    }

    return { vertical, kind, lang };
  }

  function parseArrayJson(raw) {
    if (!raw) return [];
    try {
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed : [];
    } catch (_) {
      return [];
    }
  }

  function parseObjectJson(raw) {
    if (!raw) return {};
    try {
      const parsed = JSON.parse(raw);
      return (parsed && typeof parsed === "object" && !Array.isArray(parsed)) ? parsed : {};
    } catch (_) {
      return {};
    }
  }

  function mergeHistory(arrays) {
    const merged = [];
    const seen = new Set();
    for (let a = 0; a < arrays.length; a++) {
      const list = arrays[a] || [];
      for (let i = 0; i < list.length; i++) {
        const item = list[i];
        if (!item || typeof item !== "object") continue;
        const host = String(item.host || "").slice(0, 255);
        const path = String(item.path || "/").slice(0, 512);
        const ts = String(item.ts || nowIso()).slice(0, 64);
        const key = host + "|" + path + "|" + ts.slice(0, 16);
        if (seen.has(key)) continue;
        seen.add(key);
        merged.push({
          host: host,
          path: path,
          vertical: String(item.vertical || "").slice(0, 64),
          kind: String(item.kind || "").slice(0, 64),
          lang: String(item.lang || "").slice(0, 12),
          origin: String(item.origin || "cookie").slice(0, 24),
          ts: ts
        });
      }
    }
    merged.sort((x, y) => String(x.ts).localeCompare(String(y.ts)));
    return merged.slice(-MAX_ITEMS);
  }

  async function recordPageVisit() {
    const loc = global.location || {};
    const host = (loc.hostname || "").toLowerCase();
    const path = loc.pathname || "/";
    const inferred = inferMetaFromPath(path);

    let uid = readCookie(UID_KEY) || safeStorageGet(global.localStorage, UID_KEY) || safeStorageGet(global.sessionStorage, UID_KEY) || (await idbGet(UID_KEY));
    if (!uid) uid = genUid();

    writeCookie(UID_KEY, uid, 31536000);
    safeStorageSet(global.localStorage, UID_KEY, uid);
    safeStorageSet(global.sessionStorage, UID_KEY, uid);
    await idbSet(UID_KEY, uid);

    const existing = mergeHistory([
      parseArrayJson(readCookie(NAV_KEY)),
      parseArrayJson(safeStorageGet(global.localStorage, NAV_KEY)),
      parseArrayJson(safeStorageGet(global.sessionStorage, NAV_KEY)),
      await idbGet(NAV_KEY)
    ]);

    const currentVisit = {
      host: host,
      path: path,
      vertical: inferred.vertical,
      kind: inferred.kind,
      lang: inferred.lang,
      origin: "localStorage",
      ts: nowIso()
    };

    const updated = mergeHistory([existing, [currentVisit]]);
    const serialized = JSON.stringify(updated);

    writeCookie(NAV_KEY, serialized, 15552000);
    safeStorageSet(global.localStorage, NAV_KEY, serialized);
    safeStorageSet(global.sessionStorage, NAV_KEY, serialized);
    await idbSet(NAV_KEY, updated);

    return { uid: uid, history: updated };
  }

  function getUtmParams() {
    const out = { source: "", medium: "", campaign: "", term: "", content: "" };
    try {
      const params = new URLSearchParams(global.location.search || "");
      ["source", "medium", "campaign", "term", "content"].forEach((k) => {
        const v = params.get("utm_" + k);
        if (v) out[k] = v.slice(0, 128);
      });
    } catch (_) {}
    return out;
  }

  function markBookUnlocked(bookSlug, hashedSlug) {
    if (!bookSlug || !hashedSlug) return;
    const map = parseObjectJson(safeStorageGet(global.localStorage, UNLOCK_KEY) || readCookie(UNLOCK_KEY));
    map[bookSlug] = hashedSlug;
    const raw = JSON.stringify(map);
    safeStorageSet(global.localStorage, UNLOCK_KEY, raw);
    writeCookie(UNLOCK_KEY, raw, 31536000);
  }

  function getUnlockedSlug(bookSlug) {
    const map = parseObjectJson(safeStorageGet(global.localStorage, UNLOCK_KEY) || readCookie(UNLOCK_KEY));
    return map[bookSlug] || null;
  }

  async function submitLeadForm(options) {
    const endpointUrl = options.endpointUrl;
    const formEl = options.formEl || null;
    const bookMeta = options.bookMeta || {};
    const renderedAt = options.renderedAt || Date.now();
    const signature = options.signature || "";
    const nonce = options.nonce || "";

    const cookieHist = parseArrayJson(readCookie(NAV_KEY)).map((x) => Object.assign({}, x, { origin: "cookie" }));
    const lsHist = parseArrayJson(safeStorageGet(global.localStorage, NAV_KEY)).map((x) => Object.assign({}, x, { origin: "localStorage" }));
    const ssHist = parseArrayJson(safeStorageGet(global.sessionStorage, NAV_KEY)).map((x) => Object.assign({}, x, { origin: "sessionStorage" }));
    const idbRaw = await idbGet(NAV_KEY);
    const idbHist = (Array.isArray(idbRaw) ? idbRaw : []).map((x) => Object.assign({}, x, { origin: "indexedDB" }));

    const mergedHist = mergeHistory([cookieHist, lsHist, ssHist, idbHist]);
    const uid = readCookie(UID_KEY) || safeStorageGet(global.localStorage, UID_KEY) || (await idbGet(UID_KEY)) || genUid();

    let email = options.email || "";
    let honeypot = options.honeypot || "";
    if (formEl) {
      const emailInput = formEl.querySelector('input[type="email"], input[name="email"]');
      const hpInput = formEl.querySelector('input[name="website_url"], input[name="hp_field"]');
      if (emailInput && !email) email = String(emailInput.value || "").trim();
      if (hpInput && !honeypot) honeypot = String(hpInput.value || "");
    }

    const payload = {
      email: email,
      website_url: honeypot,
      book_slug: String(bookMeta.book_slug || ""),
      book_title: String(bookMeta.book_title || ""),
      book_lang: String(bookMeta.book_lang || "und"),
      book_type: String(bookMeta.book_type || "non-fiction"),
      book_genres: Array.isArray(bookMeta.book_genres) ? bookMeta.book_genres.slice(0, 3) : [],
      source_url: (global.location && global.location.href) ? global.location.href : "",
      visitor_uid: uid,
      rendered_at: renderedAt,
      nonce: nonce,
      signature: signature,
      utm: getUtmParams(),
      telemetry: {
        cookie: cookieHist.length > 0 || Boolean(readCookie(UID_KEY)),
        localStorage: lsHist.length > 0 || Boolean(safeStorageGet(global.localStorage, UID_KEY)),
        sessionStorage: ssHist.length > 0 || Boolean(safeStorageGet(global.sessionStorage, UID_KEY)),
        indexedDB: idbHist.length > 0 || Boolean(await idbGet(UID_KEY)),
        navigation_history: mergedHist
      }
    };

    const res = await fetch(endpointUrl, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (res.ok && data && data.ok && data.unlocked && data.hashed_slug && payload.book_slug) {
      markBookUnlocked(payload.book_slug, data.hashed_slug);
    }
    return { status: res.status, data: data };
  }

  recordPageVisit();

  global.EndureTelemetry = {
    recordPageVisit: recordPageVisit,
    submitLeadForm: submitLeadForm,
    getUnlockedSlug: getUnlockedSlug,
    markBookUnlocked: markBookUnlocked
  };
})(window);
