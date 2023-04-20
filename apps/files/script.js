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
        console.log(currentpath + e.innerText);
      },
    },
  ],
};

const path_tree = {
  _content: {
    tester: {
      _content: {
        test: {
          _content: {
            "test.txt": {
              file: true,
              id: 1,
            },
            "test.mp4": {
              id: 4,
              file: true,
            },
          },
          file: false,
        },
        test1: {
          _content: {
            "test.mp4": {
              id: 2,
              file: true,
            },
          },
          file: false,
        },
        "test2.ext": {
          file: true,
          id: 3,
        },
      },
      file: false,
    },
  },
};

const currentpath = hash.split("#/files")[1];

var path = currentpath.split("/");
path.shift();
if (currentpath.endsWith("/")) {
  path.pop();
}
var current_file_list = list_file_vfsc(path_tree, path);
if (!current_file_list.file) {
  if (!currentpath.endsWith("/")) {
    window.location.hash = window.location.hash + "/";
  }
  delete_file_vfsc(path_tree, ["tester", "test", "test.txt"]);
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

  synxit("#synxit-file-app-main-list").createList(flist, options);

  var parent_folder_path = currentpath;
} else {
  console.log("file open " + current_file_list["id"]);
  var parent_folder_path = currentpath.split("/");
  parent_folder_path.pop();
  parent_folder_path = parent_folder_path.join("/");
}

update_file_top_bar(parent_folder_path);
