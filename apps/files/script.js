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
              id: 4,
            },
            "test.mp4": {
              id: 1,
              file: true,
              size: 168,
            },
          },
          file: false,
        },
        test1: {
          _content: {
            "test.mp4": {
              id: 1,
              size: 168,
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

  synxit("#synxit-file-app-main-list").showLoader();
  async function load_file_vfsc(file, key, size) {
    const aesKey = await importAESCryptoKey(key);
    var x = [];
    for (let i = 0; i < size; i++) {
      var chunk = (await get_file_data_chunk(file, i))["data"];
      for (let k = 0; k < chunk.length; k++) {
        x.push(chunk[k]);
      }
    }

    var fileURI = "";
    var fileType = "";
    decryptFileChunks(x, aesKey, (c, p, f) => {
      fileURI += c;
      if (p === 0) {
        fileType = c;
        console.log(fileType);
      }
      console.log(Math.round(((p + 1) / f) * 100) + "%");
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
      }
    });
  }
  load_file_vfsc(
    current_file_list["id"],
    "26cc700396b6260a6024450b765c0c6c10efb9c7f3b049e60b5f0cfc7bb42754",
    current_file_list["size"]
  );
}

update_file_top_bar(parent_folder_path);

function synxitFileAppCreateMenu() {
  if (
    document.querySelector("#synxit-file-app-create-menu").style.display ==
    "block"
  ) {
    synxit("#synxit-file-app-create-menu").setStyle("display", "none");
  } else {
    synxit("#synxit-file-app-create-menu").setStyle("display", "block");
  }
}

function hideFileAppMenu(e) {
  if (
    !e.target.matches("#synxit-file-app-create-menu-btn") &&
    !document.querySelector("#synxit-file-app-create-menu").contains(e.target)
  ) {
    synxit("#synxit-file-app-create-menu").setStyle("display", "none");
  }
}

window.addEventListener("click", hideFileAppMenu);
document
  .querySelector("#synxit-file-app-create-menu-btn")
  .addEventListener("click", synxitFileAppCreateMenu);

window.addEventListener("beforeunload", function (e) {
  document
    .querySelector("#synxit-file-app-create-menu-btn")
    .removeEventListener("click", synxitFileAppCreateMenu);
  window.removeEventListener("click", hideFileAppMenu);
});
