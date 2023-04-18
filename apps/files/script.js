var test = [
  {
    icon: "/static/img/folder.svg",
    text: "Erster Ordner",
    click: () => {
      synxit(true).createModal("Test ordner: Event");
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
      text: "Löschen",
      click: (e) => {
        console.log(e);
      },
    },
    {
      text: "Kopieren",
      click: (e) => {
        console.log(e);
      },
    },
    {
      text: "Details",
      click: (e) => {
        console.log(e);
      },
    },
  ],
};

synxit("#synxit-file-app-main-list").createList(test, options);

update_file_top_bar(currentpath);
