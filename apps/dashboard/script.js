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
  contextMenu: true,
  contextMenuHandler: [
    {
      text: "{__synxit_translate_delete}",
      click: (e) => {
        console.log(e);
      },
    },
    {
      text: "{__synxit_translate_copy}",
      click: (e) => {
        console.log(e);
      },
    },
  ],
};
synxit("#ulist").clear();
synxit("#ulist").createList(test, options);
