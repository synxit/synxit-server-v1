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
