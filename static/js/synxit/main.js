import { makeRequest } from "./utils.mjs";
import { telemetry } from "./telemetry.mjs";
import { initUI } from "./ui.mjs";
import { init as filesInit, main as filesMain } from "./files.mjs";

var _BackgroundServices = {
  currentApp: [],
  global: [],
};

var _SessionData = {};

window.addEventListener("load", async () => {
  const session_data = await makeRequest("/api/session");
  if (session_data["success"]) {
    _SessionData = session_data["data"];
  }
  initUI();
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
  init();
});

window.addEventListener("hashchange", init);
var currentApp = "";
async function init() {
  var hash = window.location.hash;
  _BackgroundServices.currentApp.forEach((id) => {
    clearInterval(id);
  });
  _BackgroundServices.currentApp = [];
  if (hash == "#/chats") {
    currentApp = "chats";
  } else if (hash.startsWith("#/files")) {
    if (currentApp != "files") {
      telemetry("client", "debug", "Loading files app");
      await loadAppHTML("files");
      filesInit();
    }
    telemetry("client", "debug", "Running file app main function");
    currentApp = "files";
    filesMain(hash);
  } else if (hash.startsWith("#/@")) {
    currentApp = "profile";
  } else if (hash == "#/passwords") {
    currentApp = "passwords";
  } else {
    currentApp = "home";
  }
}

function loadAppHTML(app) {
  return new Promise(function (resolve) {
    let resURL = "apps/" + app + "/index.html";
    const xhr = new XMLHttpRequest();
    xhr.open("GET", resURL, true);
    xhr.send();
    xhr.onload = function () {
      document.querySelector("#synxit-page-content").innerHTML = xhr.response;
      render_function_classes();
      resolve(true);
    };
  });
}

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
