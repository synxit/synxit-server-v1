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

function update_file_top_bar(path) {
  var topbar_path = document.getElementById("file-top-bar-path");
  topbar_path.innerHTML = "";
  function add_separator() {
    var separator = document.createElement("img");
    separator.src = "/static/img/sub_dir.svg";
    separator.draggable = false;
    topbar_path.append(separator);
  }
  const path_parts = path.split("/");
  path_parts.forEach((e) => {
    if (e !== "") {
      add_separator();
      var folder = document.createElement("div");
      folder.innerText = e.replace("%20", " ");
      topbar_path.append(folder);
    }
  });
}

update_file_top_bar("/virtual/dummy%20Folder/test");
