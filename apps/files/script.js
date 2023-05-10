async function app() {
  // get current path
  const currentpath = hash.split("#/files")[1];
  update_file_list(currentpath);

  /**
   * SYNXIT CREATE FILE APP MENU
   */

  window.addEventListener("click", hideFileAppMenu);
  document.querySelector("#synxit-file-app-create-menu-btn").addEventListener("click", synxitFileAppCreateMenu);

  window.addEventListener("beforeunload", function (e) {
    document.querySelector("#synxit-file-app-create-menu-btn").removeEventListener("click", synxitFileAppCreateMenu);
    window.removeEventListener("click", hideFileAppMenu);
  });

  /**
   * SYNXIT FILE UPLOAD
   */

  document.querySelector("input[type=file]").addEventListener("change", async (e) =>
    uploadFilesToFileChunks(e, await importAESCryptoKey("26cc700396b6260a6024450b765c0c6c10efb9c7f3b049e60b5f0cfc7bb42754"), async (x) => {
      const file_id = Date.now();
      await delete_file(file_id);
      var c = [];
      var k = 0;
      for (let i = 0; i < x.length; i++) {
        c.push(x[i]);
        if (c.length == 100) {
          await upload_file_data_chunk(file_id, k, c);
          c = [];
          k++;
        }
      }
      if (c !== []) {
        await upload_file_data_chunk(file_id, k, c);
        c = [];
        k++;
      }

      file_uploaded;
    })
  );
}
app();
