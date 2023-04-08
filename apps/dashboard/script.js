var test = [
  {
    icon: "/static/img/folder.svg",
    text: "Erster Ordner",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Dokumente",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "test",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Erster Ordner",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Dokumente",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "test",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Erster Ordner",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Dokumente",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "test",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Erster Ordner",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Dokumente",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "test",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Erster Ordner",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Dokumente",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "test",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Erster Ordner",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "Dokumente",
    click: () => {
      synxit(true).createModal("test");
    },
  },
  {
    icon: "/static/img/folder.svg",
    text: "test",
    click: () => {
      synxit(true).createModal("test");
    },
  },
];

var options = {
  icon: true,
  contextMenu: false,
  contextMenuHandler: [],
};
synxit("#ulist").clear();
synxit("#ulist").createList(test, options);
function update_dashboard_greeting() {
  var hours = new Date().getHours();
  var message =
    hours < 12
      ? "{__synxit_translate_good_morning}"
      : hours < 18
      ? "{__synxit_translate_good_afternoon}"
      : "{__synxit_translate_good_evening}";
  document.getElementById("dashboard-pre-greeting").innerText = message;
}
registerBackgroundService("app", 60 * 1000, update_dashboard_greeting);
