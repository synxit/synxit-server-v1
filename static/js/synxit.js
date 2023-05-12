function synxit(a) {
  var about = {};
  if (a) {
    if (window === this) {
      return new synxit(a);
    }
    if (a instanceof Element) {
      this.element = a;
    } else {
      this.element = document.querySelector(a);
    }
    return this;
  } else {
    return about;
  }
}
synxit.prototype.select = function (a) {
  b = this.element.querySelector(a);
  if (b !== null) {
    this.element = b;
    return this;
  } else {
    return false;
  }
};

synxit.prototype.setStyle = function (a, b) {
  this.element.style[a] = b;
  return this;
};

synxit.prototype.setText = function (a) {
  this.element.innerText = a;
  return this;
};

synxit.prototype.createList = function (a, options) {
  var list_element = document.createElement("div");
  list_element.classList.add("synxit-list-container");

  a.forEach((element) => {
    b = document.createElement("div");
    b.classList.add("synxit-list-box");

    if (options.icon) {
      list_icon = document.createElement("img");
      list_icon.classList.add("synxit-list-icon");
      list_icon.src = element.icon;
      list_icon.loading = "lazy";
      b.appendChild(list_icon);
    }

    list_text = document.createElement("div");
    list_text.classList.add("synxit-list-text");
    list_text.innerText = element.text;
    b.appendChild(list_text);

    if (options.contextMenu) {
      list_context_btn = document.createElement("img");
      list_context_btn.classList.add("synxit-list-context-btn");
      list_context_btn.src = "/static/img/menu.svg";
      list_context_btn.loading = "lazy";
      list_context_btn.addEventListener("click", (e) => {
        e.preventDefault();
        synxit(list_context_btn).addOptionMenu(options.contextMenuHandler, e.target);
      });
      b.appendChild(list_context_btn);
      synxit(b).addContextMenu(options.contextMenuHandler);
    }

    b.addEventListener("click", (ev) => {
      if (!ev.target.matches(".synxit-list-context-btn")) {
        element.click(ev);
      }
    });

    list_element.appendChild(b);
  });

  this.element = this.element.appendChild(list_element);
  return this;
};

synxit.prototype.createChat = function (a, options) {
  if (this.element.contains(this.element.querySelector(".synxit-chat-container"))) {
    var chat_element = this.element.querySelector(".synxit-chat-container");
  } else {
    var chat_element = document.createElement("div");
    chat_element.classList.add("synxit-chat-container");
  }
  a.forEach((message) => {
    var frame = document.createElement("div");
    async function d_message(message) {
      message["envelope"]["head"]["meta"] = JSON.parse(await decryptAes(JSON.stringify(message["envelope"]["head"]["meta"]), await importAESCryptoKey(options.key)));
      message["envelope"]["body"] = JSON.parse(await decryptAes(JSON.stringify(message["envelope"]["body"]), await importAESCryptoKey(options.key)));
      return message;
    }
    d_message(message).then((element) => {
      if (element.envelope.head.meta.type == "synxit.message") {
        var b = document.createElement("div");
        b.classList.add("synxit-chat-message");
        b.dataset.hash = element.envelope.msgid;

        if (element.envelope.body.cite !== null) {
          var cite_row = document.createElement("div");
          cite_row.classList.add("synxit-chat-message-cite-row");

          var cite_from = document.createElement("div");
          cite_from.classList.add("cite-sender");
          cite_from.innerText = element.envelope.head.meta.sender + " schrieb am " + "1. Dezember";
          cite_row.appendChild(cite_from);

          var cite_content = document.createElement("div");
          cite_content.classList.add("cite-content");
          decryptAes(element.cite.content, options.key).then((r) => {
            cite_content.innerText = r;
          });
          cite_row.appendChild(cite_content);

          b.appendChild(cite_row);
        }

        sender_row = document.createElement("div");
        sender_row.classList.add("synxit-chat-message-sender-row");

        sender_user_img = document.createElement("img");
        sender_user_img.classList.add("synxit-chat-message-sender-row-user-img");
        sender_user_img.src = "/avatar/" + element.envelope.head.meta.sender;
        sender_user_img.loading = "lazy";
        sender_row.appendChild(sender_user_img);

        sender_user_name = document.createElement("div");
        sender_user_name.classList.add("synxit-chat-message-sender-row-user-name");
        sender_user_name.innerText = element.envelope.head.meta.sender;
        sender_row.appendChild(sender_user_name);

        if (element.sender == "moderator") {
          sender_user_role = document.createElement("img");
          sender_user_role.classList.add("synxit-chat-message-sender-row-user-role");
          sender_user_role.src = "/static/img/chat_moderator.svg";
          sender_user_role.loading = "lazy";
          sender_row.appendChild(sender_user_role);
        }

        b.appendChild(sender_row);

        var list_text = document.createElement("div");
        list_text.classList.add("synxit-chat-message-body");
        list_text.innerHTML = render_message(element.envelope.body.message);

        b.appendChild(list_text);
        b.dataset.rawdata = JSON.stringify(message);

        if (options.contextMenu) {
          synxit(b).addContextMenu(options.contextMenuHandler);
        }

        frame.appendChild(b);
      } else {
        element.type;
        b = document.createElement("div");
        b.classList.add("synxit-chat-message-event");
        b.dataset.hash = element.hash;
        b.innerText = element.added_by + " hat " + element.added_user + " hinzugefügt";

        frame.appendChild(b);
      }
    });
    chat_element.appendChild(frame);
  });

  this.element = this.element.appendChild(chat_element);
  return this;
};

function render_message(text) {
  let reg_url = /((?:https?|ftp):\/\/[a-zA-Z0-9][\w+\d+&@\-#\/%?=~_|!:,.;+]*)/gim;
  let reg_www = /(?<!\/)(www\.[a-zA-Z0-9][\w+\d+&@\-#\/%?=~_|!:,.;+]*)/gim;
  let reg_user = /\B@[a-z0-9_.-]+/gi;

  text = text.replace(/</g, "&lt;");
  text = text.replace(/>/g, "&gt;");

  var match_www = text.match(reg_www);
  var match_url = text.match(reg_url);
  var match_user = text.match(reg_user);
  if (match_www != null) {
    match_www.forEach((e) => {
      text = text.replace(e, '<div class="tooltip"><a href="https://' + e + '">' + e + '</a><span class="tooltiptext">' + e + "</span></div>");
    });
  }

  if (match_url != null) {
    match_url.forEach((e) => {
      text = text.replace(e, '<div class="tooltip"><a href="https://' + e + '">' + e + '</a><span class="tooltiptext">' + e + "</span></div>");
    });
  }

  if (match_user != null) {
    match_user.forEach((e) => {
      text = text.replace(
        e,
        '<div class="tooltip"><b><a class="mention-container"  href="#/' +
          e +
          '">' +
          e +
          '</a></b><div class="tooltiptext" style="display: flex;"><img style="heigth: 80px; width: 80px;" src="/avatar/' +
          e.replace("@", "") +
          '"><span style="font-size: 20px">' +
          e.replace("@", "") +
          "</span></div></div>"
      );
    });
  }
  return text;
}

synxit.prototype.createModal = function (a, template = document.createElement("div")) {
  var modal_element = document.createElement("div");
  var modal_topBar = document.createElement("div");
  var modal_title = document.createElement("div");
  var modal_close_btn = document.createElement("img");
  var modal_background = document.createElement("div");
  var modal_box = document.createElement("div");
  var modal_body = document.createElement("div");
  modal_close_btn.src = "/static/img/close.svg";
  modal_close_btn.loading = "lazy";
  function modal_close() {
    document.body.removeChild(modal_element);
  }
  modal_background.addEventListener("click", (e) => {
    modal_close();
  });
  modal_close_btn.addEventListener("click", (e) => {
    modal_close();
  });
  modal_topBar.classList.add("synxit-modal-topbar");
  modal_close_btn.classList.add("synxit-modal-close-btn");
  modal_background.classList.add("synxit-modal-background");
  modal_element.classList.add("synxit-modal-container");
  modal_box.classList.add("synxit-modal-box");
  modal_title.classList.add("synxit-modal-title");
  modal_title.innerText = a;
  modal_body.classList.add("synxit-modal-box-body");
  modal_body.appendChild(template.cloneNode(true));
  modal_topBar.appendChild(modal_title);
  modal_topBar.appendChild(modal_close_btn);
  modal_element.appendChild(modal_background);
  modal_box.appendChild(modal_topBar);
  modal_box.appendChild(modal_body);
  modal_element.appendChild(modal_box);
  this.element = document.body.appendChild(modal_element);
  return this;
};

synxit.prototype.addContextMenu = function (a = []) {
  this.element.addEventListener("contextmenu", (ev) => {
    var removeElement = document.querySelectorAll(".synxit-context-menu.synxit-auto-create");
    removeElement.forEach((e) => {
      document.body.removeChild(e);
    });
    var popup_element = document.createElement("div");
    popup_element.classList.add("synxit-context-menu");
    popup_element.classList.add("synxit-auto-create");
    function popup_close() {
      document.body.removeChild(popup_element);
    }
    a.forEach((element) => {
      b = document.createElement("div");
      b.classList.add("synxit-menu-option");
      b.innerText = element.text;
      b.addEventListener("click", (e) => {
        element.click(ev.target);
        popup_close();
      });
      popup_element.appendChild(b);
    });

    this.element = document.body.appendChild(popup_element);
    window.addEventListener("click", function close() {
      if (!popup_element.contains(ev.target)) {
        if (document.body.contains(popup_element)) {
          popup_close();
          window.removeEventListener("click", close);
        }
      }
    });
    ev.preventDefault();
    var posX = ev.x;
    var posY = ev.y;
    var wwi = window.innerWidth;
    var hwi = window.innerHeight;
    var ofh = popup_element.offsetHeight;
    var ofw = popup_element.offsetWidth;
    if (hwi - ofh > posY) {
      popup_element.style.top = posY + "px";
    } else {
      popup_element.style.top = posY - ofh + "px";
    }
    if (wwi - ofw > posX) {
      popup_element.style.left = posX + "px";
    } else {
      popup_element.style.left = posX - ofw + "px";
    }
  });
  return this;
};

synxit.prototype.addOptionMenu = function (a = [], target_element) {
  var removeElement = document.querySelectorAll(".synxit-context-menu.synxit-auto-create");
  removeElement.forEach((e) => {
    document.body.removeChild(e);
  });
  var popup_element = document.createElement("div");
  popup_element.classList.add("synxit-context-menu");
  popup_element.classList.add("synxit-auto-create");
  function popup_close() {
    document.body.removeChild(popup_element);
  }
  a.forEach((element) => {
    b = document.createElement("div");
    b.classList.add("synxit-menu-option");
    b.innerText = element.text;
    b.addEventListener("click", (e) => {
      element.click(target_element);
      popup_close();
    });
    popup_element.appendChild(b);
  });

  this.element = document.body.appendChild(popup_element);
  window.addEventListener("mousedown", function close(e) {
    if (!popup_element.contains(e.target)) {
      if (document.body.contains(popup_element)) {
        popup_close();
        window.removeEventListener("click", close);
      }
    }
  });
  function real_height(element) {
    var top = 0,
      left = 0;
    do {
      top += element.offsetTop || 0;
      left += element.offsetLeft || 0;
      element = element.offsetParent;
    } while (element);

    return {
      top: top,
      left: left,
    };
  }

  var pos = real_height(target_element);
  var posX = pos.left + target_element.offsetWidth;
  var posY = pos.top + target_element.offsetHeight;
  var wwi = window.innerWidth;
  var hwi = window.innerHeight;
  var ofh = popup_element.offsetHeight;
  var ofw = popup_element.offsetWidth;
  if (hwi - ofh > posY) {
    popup_element.style.top = posY + "px";
  } else {
    popup_element.style.top = posY - ofh + "px";
  }
  if (wwi - ofw > posX) {
    popup_element.style.left = posX - 20 + "px";
  } else {
    popup_element.style.left = posX - ofw - 20 + "px";
  }
  return this;
};

function list_file_vfsc(path_tree, path) {
  if (path.length == 0) {
    return path_tree;
  }
  function get_path(obj, [prop, ...rest]) {
    if (!rest.length) {
      return obj[prop];
    } else {
      return get_path(obj[prop], rest);
    }
  }
  var x = ["_content"];
  for (let i = 0; i < path.length - 1; i++) {
    x.push(path[i]);
    x.push("_content");
  }
  x.push(path[path.length - 1]);
  return get_path(path_tree, x);
}

function delete_file_vfsc(path_tree, path) {
  if (path.length == 0) {
    return path_tree;
  }
  function delete_path(obj, [prop, ...rest]) {
    if (!rest.length) {
      delete obj[prop];
      return true;
    } else {
      return delete_path(obj[prop], rest);
    }
  }
  var x = ["_content"];
  for (let i = 0; i < path.length - 1; i++) {
    x.push(path[i]);
    x.push("_content");
  }
  x.push(path[path.length - 1]);
  return delete_path(path_tree, x);
}

function add_file_vfsc(path_tree, path) {
  if (path.length == 0) {
    return path_tree;
  }
  function add_path(obj, [prop, ...rest], name, id, size) {
    if (!rest.length) {
      obj[prop][name] = {
        file: true,
        id: id,
        size: size,
      };
      return true;
    } else {
      return add_path(obj[prop], rest, name, id, size);
    }
  }
  var x = ["_content"];
  for (let i = 0; i < path.length - 1; i++) {
    x.push(path[i]);
    x.push("_content");
  }
  x.push(path[path.length - 1]);
  return add_path(path_tree, x);
}

function get_file_vfsc(path_tree, path) {
  if (path.length == 0) {
    return path_tree;
  }
  function get_path(obj, [prop, ...rest]) {
    if (!rest.length) {
      return obj[prop];
    } else {
      return get_path(obj[prop], rest);
    }
  }
  var x = ["_content"];
  for (let i = 0; i < path.length - 1; i++) {
    x.push(path[i]);
    x.push("_content");
  }
  x.push(path[path.length - 1]);
  return get_path(path_tree, x);
}

function synxitFileAppCreateMenu() {
  if (document.querySelector("#synxit-file-app-create-menu").style.display == "block") {
    synxit("#synxit-file-app-create-menu").setStyle("display", "none");
  } else {
    synxit("#synxit-file-app-create-menu").setStyle("display", "block");
  }
}

function hideFileAppMenu(e) {
  if (!e.target.matches("#synxit-file-app-create-menu-btn") && !document.querySelector("#synxit-file-app-create-menu").contains(e.target)) {
    synxit("#synxit-file-app-create-menu").setStyle("display", "none");
  }
}

synxit.prototype.showNotification = function (title, type, content, callback, timeout) {
  function native(t, msg, icon = "/static/img/icon.svg") {
    if (!("Notification" in window)) {
      alert("This browser does not support desktop notification");
    } else if (Notification.permission === "granted") {
      var notification = new Notification(t, {
        body: msg,
        icon: icon,
        vibrate: [200, 100, 200],
      });
    } else if (Notification.permission !== "denied") {
      Notification.requestPermission().then(function (permission) {
        if (permission === "granted") {
          var notification = new Notification(t, {
            body: msg,
            icon: icon,
            vibrate: [200, 100, 200],
          });
        }
      });
    }
  }
  if (!document.hasFocus()) {
    native(title, content);
  } else {
  }
};
synxit.prototype.clear = function () {
  this.element.innerText = "";
  return this;
};

synxit.prototype.classAdd = function (c) {
  this.element.classList.add(c);
  return this;
};

synxit.prototype.classRm = function (c) {
  this.element.classList.remove(c);
  return this;
};

synxit.prototype.parent = function () {
  this.element = this.element.parentNode;
  return this;
};
setTimeout(() => {
  synxit(true).showNotification("Hallo", "null", "Dies ist ein test");
}, 1000);
_BackgroundServices = {
  currentApp: [],
  global: [],
};

_SessionData = {};

synxit.prototype.showLoader = function () {
  const outer = document.createElement("div");
  outer.classList.add("spin-container");
  const inner1 = document.createElement("div");
  const inner2 = document.createElement("div");
  outer.append(inner1);
  outer.append(inner2);
  this.element.append(outer);
  return this;
};

_BackgroundProgresses = [];

function registerBackgroundService(type, delay, f) {
  if (type == "app") {
    _BackgroundServices.currentApp.push(setInterval(f, delay));
  } else if (type == "global") {
    _BackgroundServices.global.push(setInterval(f, delay));
  }
  f();
}

function update_file_top_bar(path) {
  var topbar_path = document.getElementById("file-top-bar-path");
  topbar_path.innerHTML = "";
  function add_separator() {
    var separator = document.createElement("img");
    separator.src = "/static/img/sub_dir.svg";
    separator.draggable = false;
    topbar_path.append(separator);
  }
  var link = "#/files/";
  const path_parts = path.split("/");
  path_parts.forEach((e) => {
    if (e !== "") {
      link += e.replace("%20", " ") + "/";
      add_separator();
      var link_el = document.createElement("a");
      link_el.href = link;
      link_el.innerText = e.replace("%20", " ");
      topbar_path.append(link_el);
    }
  });
}

synxit.prototype.init = function () {
  console.debug("[synxit]: init start");
  var v = Date.now();
  hash = window.location.hash;
  _BackgroundServices.currentApp.forEach((id) => {
    clearInterval(id);
  });
  _BackgroundServices.currentApp = [];
  console.debug("hash: " + hash);
  if (hash == "#/chats") {
    let resURL = "apps/chats/index.html";
    const xhr = new XMLHttpRequest();
    xhr.open("GET", resURL, true);
    xhr.send();
    xhr.onload = function () {
      document.querySelector("#synxit-page-content").innerHTML = xhr.response;
      include("/apps/chats/script.js");
      render_function_classes();
    };
  } else if (hash.startsWith("#/files")) {
    let resURL = "/apps/files/index.html";
    const xhr = new XMLHttpRequest();
    xhr.open("GET", resURL, true);
    xhr.send();
    xhr.onload = function () {
      document.querySelector("#synxit-page-content").innerHTML = xhr.response;
      include("/apps/files/script.js");
      render_function_classes();
    };
  } else if (hash.startsWith("#/@")) {
    let resURL = "apps/profile/index.html";
    const xhr = new XMLHttpRequest();
    xhr.open("GET", resURL, true);
    xhr.send();
    xhr.onload = function () {
      document.querySelector("#synxit-page-content").innerHTML = xhr.response;
      include("apps/profile/script.js");
      render_function_classes();
    };
  } else if (hash == "#/passwords") {
    let resURL = "/apps/passwords/index.html";
    const xhr = new XMLHttpRequest();
    xhr.open("GET", resURL, true);
    xhr.send();
    xhr.onload = function () {
      document.querySelector("#synxit-page-content").innerHTML = xhr.response;
      include("/apps/passwords/script.js");
      render_function_classes();
    };
  } else {
    let resURL = "apps/dashboard/index.html";
    const xhr = new XMLHttpRequest();
    xhr.open("GET", resURL, true);
    xhr.send();
    xhr.onload = function () {
      document.querySelector("#synxit-page-content").innerHTML = xhr.response;
      include("apps/dashboard/script.js");
      render_function_classes();
    };
  }
  console.debug("[synxit]: init finish");
};

function render_function_classes() {
  document.querySelectorAll(".user-display-name-data-value-me").forEach((e) => {
    e.innerText = _SessionData["user"]["displayName"];
  });

  document.querySelectorAll(".user-status-data-value-me").forEach((e) => {
    e.innerText = _SessionData["user"]["statusIcon"];
  });
  document.querySelectorAll(".user-avatar-data-value-me").forEach((e) => {
    e.src = "/avatar/" + _SessionData["user"]["id"];
  });
}

function include(scriptUrl) {
  var xhr = new XMLHttpRequest();
  xhr.open("GET", scriptUrl);
  xhr.onreadystatechange = function () {
    if (xhr.status == 200 && xhr.readyState == 4) {
      eval(xhr.responseText);
    }
  };
  xhr.send();
}
if (window.location.pathname === "/") {
  window.addEventListener("hashchange", () => {
    synxit(true).init();
  });

  window.addEventListener("load", async () => {
    const session_data = await makeRequest("/api/session");
    if (session_data["success"]) {
      _SessionData = session_data["data"];
    }
    window.addEventListener("click", (e) => {
      if (!e.target.matches("#header-user-avatar") && !document.querySelector("#synxit-header-menu").contains(e.target)) {
        synxit("#synxit-header-menu").setStyle("display", "none");
      }
    });
    document.querySelector("#header-user-avatar").addEventListener("click", (e) => {
      if (document.querySelector("#synxit-header-menu").style.display == "block") {
        synxit("#synxit-header-menu").setStyle("display", "none");
      } else {
        synxit("#synxit-header-menu").setStyle("display", "block");
      }
    });
    document.querySelector("#header-menu-status-btn").addEventListener("click", (e) => {
      synxit(true).createModal("Status Setzen", document.getElementById("synxit-set-status-template"));
      synxit("#synxit-header-menu").setStyle("display", "none");
    });
    document.querySelector("#header-menu-settings-btn").addEventListener("click", (e) => {
      show_settings();
      synxit("#synxit-header-menu").setStyle("display", "none");
    });
    document.querySelector("#header-search").addEventListener("click", (e) => {
      if (document.querySelector("#synxit-search-menu").style.display == "block") {
        synxit("#synxit-search-menu").setStyle("display", "none");
      } else {
        synxit("#synxit-search-menu").setStyle("display", "block");
      }
    });
    document.querySelector("#synxit-menu-logout").addEventListener("click", (e) => {
      window.location.href = "/?logout";
    });
    window.addEventListener("click", (e) => {
      if (!e.target.matches("#header-search") && !document.querySelector("#synxit-search-menu").contains(e.target)) {
        synxit("#synxit-search-menu").setStyle("display", "none");
      }
    });

    // For tabbing for checkboxes with labels
    document.querySelectorAll("label").forEach((x) => {
      x.addEventListener(
        "keypress",
        function (evt) {
          if (evt.key === " ") {
            document.getElementById(x.htmlFor).checked = !document.getElementById(x.htmlFor).checked;
          }
        },
        false
      );
    });

    render_function_classes();
    synxit(true).init();
  });
}

function show_settings() {
  synxit(true).createModal("Einstellungen", document.getElementById("synxit-settings-template"));
}

const encode = (data) => {
  const encoder = new TextEncoder();
  return encoder.encode(data);
};

const decode = (bytestream) => {
  const decoder = new TextDecoder();
  return decoder.decode(bytestream);
};

const pack = (buffer) => {
  var r = "";
  var a = new Uint8Array(buffer);
  for (let i = 0; i < a.length; i++) {
    r += String.fromCharCode(a[i]);
  }
  return window.btoa(r);
};

const unpack = (packed) => {
  const string = window.atob(packed);
  const buffer = new ArrayBuffer(string.length);
  const bufferView = new Uint8Array(buffer);
  for (let i = 0; i < string.length; i++) {
    bufferView[i] = string.charCodeAt(i);
  }
  return buffer;
};

function hex2buf(hex) {
  var typedArray = new Uint8Array(
    hex.match(/[\da-f]{2}/gi).map(function (h) {
      return parseInt(h, 16);
    })
  );
  return typedArray.buffer;
}

function buf2hex(buffer) {
  return [...new Uint8Array(buffer)].map((x) => x.toString(16).padStart(2, "0")).join("");
}

const generateIv = () => {
  return window.crypto.getRandomValues(new Uint8Array(12));
};

async function generateKeyMaterial(password) {
  return await window.crypto.subtle.importKey("raw", encode(password), "PBKDF2", false, ["deriveBits", "deriveKey"]);
}

async function exportPBKDF2(plaintext, password) {
  const salt = window.crypto.getRandomValues(new Uint8Array(16));
  const keyMaterial = await generateKeyMaterial(password);
  const key = await window.crypto.subtle.deriveKey(
    {
      name: "PBKDF2",
      salt: salt,
      iterations: 100000,
      hash: "SHA-256",
    },
    keyMaterial,
    { name: "AES-GCM", length: 256 },
    true,
    ["encrypt", "decrypt"]
  );
  var enc = JSON.parse(await encryptAes(plaintext, key));
  enc.salt = buf2hex(salt);
  return enc;
}
async function exportJwkCryptoKey(key) {
  return await window.crypto.subtle.exportKey("jwk", key);
}

async function importJwkCryptoKey(jwk, name, ops) {
  return await window.crypto.subtle.importKey(
    "jwk",
    jwk,
    {
      name: name,
      namedCurve: "P-521",
    },
    true,
    ops
  );
}
async function importPBKDF2(encrypted, password) {
  var salt = JSON.parse(encrypted)["salt"];
  const keyMaterial = await generateKeyMaterial(password);
  const key = await window.crypto.subtle.deriveKey(
    {
      name: "PBKDF2",
      salt: hex2buf(salt),
      iterations: 100000,
      hash: "SHA-256",
    },
    keyMaterial,
    { name: "AES-GCM", length: 256 },
    true,
    ["encrypt", "decrypt"]
  );
  delete key;
  return await decryptAes(encrypted, key);
}

async function generateKeyMaterial(password) {
  return await window.crypto.subtle.importKey("raw", encode(password), "PBKDF2", false, ["deriveBits", "deriveKey"]);
}

async function importAESCryptoKey(x) {
  return await window.crypto.subtle.importKey("raw", hex2buf(x), "AES-GCM", false, ["encrypt", "decrypt"]);
}

function random_key() {
  return buf2hex(window.crypto.getRandomValues(new Uint8Array(32)));
}
const key = random_key();

const encryptAes = async (data, key) => {
  if (!key instanceof CryptoKey) {
    key = await importAESCryptoKey(key);
  }
  const encoded = encode(data);
  const iv = generateIv();
  const cipher = await window.crypto.subtle.encrypt(
    {
      name: "AES-GCM",
      iv: iv,
    },
    key,
    encoded
  );
  return JSON.stringify({ cipher: pack(cipher), iv: buf2hex(iv) });
};

const decryptAes = async (data, key) => {
  data = JSON.parse(data);
  if (!key instanceof CryptoKey) {
    key = await importAESCryptoKey(key);
  }
  const encoded = await window.crypto.subtle.decrypt(
    {
      name: "AES-GCM",
      iv: hex2buf(data["iv"]),
    },
    key,
    unpack(data["cipher"])
  );

  return decode(encoded);
};

function deriveSecretKey(privateKey, publicKey) {
  return window.crypto.subtle.deriveKey(
    {
      name: "ECDH",
      public: publicKey,
    },
    privateKey,
    {
      name: "AES-GCM",
      length: 256,
    },
    false,
    ["encrypt", "decrypt"]
  );
}

function downloadURI(uri, name) {
  var link = document.createElement("a");
  link.download = name;
  link.href = uri;
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  delete link;
}

function chunkSubstr(str, size) {
  const numChunks = Math.ceil(str.length / size);
  const chunks = new Array(numChunks);

  for (let i = 0, o = 0; i < numChunks; ++i, o += size) {
    chunks[i] = str.substr(o, size);
  }

  return chunks;
}

function uploadFilesToFileChunks(e, aesKey, callback) {
  // Get a reference to the file
  const file = e.target.files[0];

  // Encode the file using the FileReader API
  const reader = new FileReader();
  reader.onloadend = async () => {
    // Use a regex to remove data url part
    const resultSplit = reader.result.split(",");
    const base64String = resultSplit[1];
    const fileChunks = chunkSubstr(base64String, 1024 * 8);
    var r = [];
    r.push(JSON.parse(await encryptAes(resultSplit[0], aesKey)));
    for (let i = 0; i < fileChunks.length; i++) {
      r.push(JSON.parse(await encryptAes(fileChunks[i], aesKey)));
    }
    callback(r);
  };
  reader.readAsDataURL(file);
}

async function decryptFileChunks(c, aesKey, callback) {
  callback((await decryptAes(JSON.stringify(c[0]), aesKey)) + ",", 0, c.length);
  for (let i = 1; i < c.length; i++) {
    callback(await decryptAes(JSON.stringify(c[i]), aesKey), i, c.length);
  }
}

async function upload_file_data_chunk(file, chunk, content) {
  let url = "/api/files";
  var data = JSON.stringify({
    function: "upload_file_chunk",
    data: {
      file: file,
      chunk: chunk,
      content: content,
    },
  });
  return await makeRequest(url, data);
}

async function delete_file(file) {
  let url = "/api/files";
  var data = JSON.stringify({
    function: "delete_file",
    data: {
      file: file,
    },
  });
  return await makeRequest(url, data);
}

async function get_file_data_chunk(file, chunk) {
  let url = "/api/files";
  var data = JSON.stringify({
    function: "get_file_chunk",
    data: {
      file: file,
      chunk: chunk,
    },
  });
  return await makeRequest(url, data);
}
function makeRequest(url, data) {
  return new Promise(function (resolve, reject) {
    let xhr = new XMLHttpRequest();
    xhr.open("POST", url);
    xhr.onload = function () {
      if (this.status >= 200 && this.status < 300) {
        resolve(JSON.parse(xhr.response));
      } else {
        reject({
          status: this.status,
          statusText: xhr.statusText,
        });
      }
    };
    xhr.onerror = function () {
      reject({
        status: this.status,
        statusText: xhr.statusText,
      });
    };
    xhr.send(data);
  });
}

async function update_file_list(currentpath) {
  var path = currentpath.split("/");
  path.shift();
  if (currentpath.endsWith("/")) {
    path.pop();
  }
  // get current file list
  var current_file_list = list_file_vfsc((await getVFSC())["data"], path);

  if (!current_file_list.file) {
    if (!currentpath.endsWith("/")) {
      window.location.hash = window.location.hash + "/";
    }
    current_file_list = current_file_list["_content"];
    var flist = [];
    const array_keys = Object.keys(current_file_list);

    for (let i = 0; i < array_keys.length; i++) {
      const element = current_file_list[array_keys[i]];
      if (element["file"]) {
        var icon = "/static/img/file.svg";
      } else {
        var icon = "/static/img/folder.svg";
      }
      flist.push({
        text: array_keys[i],
        icon: icon,
        click: () => {
          if (element["file"]) {
            var link = "#/files" + currentpath + array_keys[i];
          } else {
            var link = "#/files" + currentpath + array_keys[i] + "/";
          }
          window.location.hash = link;
        },
      });
    }

    //Right Click Menu Options
    var options = {
      icon: true,
      contextMenu: true,
      contextMenuHandler: [
        {
          text: "Löschen", //Delete
          click: (e) => {
            console.log(e);
          },
        },
        {
          text: "Kopieren", //Copy
          click: (e) => {
            console.log(e);
          },
        },
        {
          text: "Details", //Details
          click: (e) => {
            console.log(currentpath + e.innerText);
          },
        },
      ],
    };

    synxit("#synxit-file-app-main-list").createList(flist, options);

    var parent_folder_path = currentpath;
  } else {
    // Code for File Top Bar
    var parent_folder_path = currentpath.split("/");
    parent_folder_path.pop();
    parent_folder_path = parent_folder_path.join("/");

    load_file_vfsc(current_file_list["id"], "26cc700396b6260a6024450b765c0c6c10efb9c7f3b049e60b5f0cfc7bb42754", current_file_list["size"]);
  }
  update_file_top_bar(parent_folder_path);
}

async function getVFSC() {
  var data = JSON.stringify({
    function: "get_vfsc",
  });
  return await makeRequest("/api/files", data);
}

async function setVFSC(vfsc) {
  var data = JSON.stringify({
    function: "update_vfsc",
    data: {
      vfsc: vfsc,
    },
  });
  return await makeRequest("/api/files", data);
}

async function load_file_vfsc(file, key, size) {
  const aesKey = await importAESCryptoKey(key);
  var x = [];
  for (let i = 0; i < size; i++) {
    var chunk = await get_file_data_chunk(file, i);
    if (chunk.success) {
      if (i == 0) {
        synxit("#synxit-file-app-main-list").showLoader();
      }
      for (let k = 0; k < chunk["data"].length; k++) {
        x.push(chunk["data"][k]);
      }
    } else {
      telemetry("server", "error", "file chunk not found, abort file chunk loading [file: " + file + ", chunk_id: " + i + "] ");
      return false;
    }
  }
  telemetry("client", "success", "Downloaded all chunks successfully");

  var fileURI = "";
  var fileType = "";
  decryptFileChunks(x, aesKey, (c, p, f) => {
    fileURI += c;
    if (p === 0) {
      fileType = c;
    }
    if (p + 1 === f) {
      if (fileType.startsWith("data:video/")) {
        document.getElementById("synxit-file-app-main-list").innerHTML =
          '<video style="width: calc(100% - 40px); height: calc(100% - 40px); padding: 15px 20px; object-fit: contain" controls id="file-view-element"></video>';
        document.getElementById("file-view-element").src = fileURI;
      } else if (fileType.startsWith("data:image/")) {
        document.getElementById("synxit-file-app-main-list").innerHTML =
          '<img style="width: calc(100% - 40px); height: calc(100% - 40px); padding: 15px 20px; object-fit: contain" id="file-view-element" />';
        document.getElementById("file-view-element").src = fileURI;
      }
      telemetry("client", "success", "All Chunks decrypted");
    }
  });
}
function time_ago(time) {
  switch (typeof time) {
    case "number":
      break;
    case "string":
      time = +new Date(time);
      break;
    case "object":
      if (time.constructor === Date) time = time.getTime();
      break;
    default:
      time = +new Date();
  }
  var time_formats = [
    [60, "seconds", 1], // 60
    [120, "1 minute ago", "1 minute from now"], // 60*2
    [3600, "minutes", 60], // 60*60, 60
    [7200, "1 hour ago", "1 hour from now"], // 60*60*2
    [86400, "hours", 3600], // 60*60*24, 60*60
    [172800, "Yesterday", "Tomorrow"], // 60*60*24*2
    [604800, "days", 86400], // 60*60*24*7, 60*60*24
    [1209600, "Last week", "Next week"], // 60*60*24*7*4*2
    [2419200, "weeks", 604800], // 60*60*24*7*4, 60*60*24*7
    [4838400, "Last month", "Next month"], // 60*60*24*7*4*2
    [29030400, "months", 2419200], // 60*60*24*7*4*12, 60*60*24*7*4
    [58060800, "Last year", "Next year"], // 60*60*24*7*4*12*2
    [2903040000, "years", 29030400], // 60*60*24*7*4*12*100, 60*60*24*7*4*12
    [5806080000, "Last century", "Next century"], // 60*60*24*7*4*12*100*2
    [58060800000, "centuries", 2903040000], // 60*60*24*7*4*12*100*20, 60*60*24*7*4*12*100
  ];
  var seconds = (+new Date() - time) / 1000,
    token = "ago",
    list_choice = 1;

  if (seconds == 0) {
    return "Just now";
  }
  if (seconds < 0) {
    seconds = Math.abs(seconds);
    token = "from now";
    list_choice = 2;
  }
  var i = 0,
    format;
  while ((format = time_formats[i++]))
    if (seconds < format[0]) {
      if (typeof format[2] == "string") return format[list_choice];
      else return Math.floor(seconds / format[2]) + " " + format[1] + " " + token;
    }
  return time;
}

function telemetry(from, type, message) {
  if (from == "server") {
    f = "SERVER";
  } else {
    f = "CLIENT";
  }
  if (type == "success") {
    console.log("%c[" + f + "]%c[SUCCESS]%c " + message, "color: #4488FF;  font-weight: bold;", "color: #44FF44;  font-weight: bold;", "color: unset");
  } else if (type == "error") {
    console.log("%c[" + f + "]%c[ ERROR ]%c " + message, "color: #4488FF;  font-weight: bold;", "color: #FF0000;  font-weight: bold;", "color: unset");
  } else if (type == "debug") {
    console.log("%c[" + f + "]%c[ DEBUG ]%c " + message, "color: #4488FF;  font-weight: bold;", "color: #888;  font-weight: bold;", "color: unset");
  }
}

window.addEventListener("keydown", function (e) {
  if (e.code === "KeyF" && e.ctrlKey) {
    e.preventDefault();
    if (document.querySelector("#synxit-search-menu").style.display == "block") {
      synxit("#synxit-search-menu").setStyle("display", "none");
    } else {
      synxit("#synxit-search-menu").setStyle("display", "block");
      document.getElementById("synxit-search-menu-input").focus();
    }
  } else if (e.code === "KeyM" && e.ctrlKey) {
    e.preventDefault();
    if (document.querySelector("#synxit-header-menu").style.display == "block") {
      synxit("#synxit-header-menu").setStyle("display", "none");
    } else {
      synxit("#synxit-header-menu").setStyle("display", "block");
      document.querySelector("#header-menu-status-btn").focus();
    }
  }
});

async function sha512(data) {
  const dataUint8 = new TextEncoder().encode(data);
  const hashBuffer = await crypto.subtle.digest("SHA-512", dataUint8);
  const hashArray = Array.from(new Uint8Array(hashBuffer));
  const hashHex = hashArray.map((b) => b.toString(16).padStart(2, "0")).join("");
  return hashHex;
}
