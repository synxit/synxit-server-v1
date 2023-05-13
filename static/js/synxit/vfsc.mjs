import { makeRequest } from "./utils.mjs";

/**
 * Delte a file from the vfsc and the server
 * @param {string} path
 * @param {Object} [vfscParam]
 * @returns {boolean}
 */
export async function vfscDelteFile(path, vfscParam = undefined) {
  var vfsc = await getVFSC(vfscParam);
  const pathArray = path2array(path);

  delete_file_vfsc(vfsc, pathArray);
  await delete_file(getFile(vfsc, pathArray)["id"]);
  return (await setVFSC(vfsc))["success"];
}

/**
 * Get file meta from vfsc
 * @param {string} path
 * @param {Object} [vfscParam]
 * @returns {Object}
 */
export async function vfscGetFile(path, vfscParam = undefined) {
  const vfsc = await getVFSC(vfscParam);
  const pathArray = path2array(path);

  function get_path(obj, [prop, ...rest]) {
    if (!rest.length) {
      return obj[prop];
    } else {
      return get_path(obj[prop], rest);
    }
  }

  return get_path(vfsc, pathArray);
}

/**
 * Get an list of the content of a folder
 * @param {string} path
 * @param {Object} [vfscParam]
 * @returns {Array}
 */
export async function vfscListContent(path, vfscParam = undefined) {
  const vfsc = await getVFSC(vfscParam);
  const pathArray = path2array(path);

  function get_path(obj, [prop, ...rest]) {
    if (!rest.length) {
      return obj[prop];
    } else {
      return get_path(obj[prop], rest);
    }
  }
  if (path.startsWith("/")) {
    pathArray.pop();
  }
  var returnArray = [];
  var keys = Object.keys(get_path(vfsc, pathArray));
  for (let i = 0; i < keys.length; i++) {
    returnArray.push({
      name: keys[i],
      file: await isFile(path + keys[i], vfsc),
    });
  }
  return returnArray;
}

/**
 * Check if path a file or a folder
 * @param {string} path
 * @param {Object} [vfscParam]
 * @returns {boolean}
 */
async function isFile(path, vfscParam = undefined) {
  const vfsc = await getVFSC(vfscParam);
  const pathArray = path2array(path);

  function get_path(obj, [prop, ...rest]) {
    if (!rest.length) {
      return obj[prop];
    } else {
      return get_path(obj[prop], rest);
    }
  }

  if (get_path(vfsc, pathArray)["file"]) {
    return true;
  } else {
    return false;
  }
}

/**
 * Get the vfsc from the server
 * @param {Object} vfscParam
 * @returns
 */
async function getVFSC(vfscParam = undefined) {
  if (vfscParam != undefined) {
    return vfscParam;
  } else {
    var data = JSON.stringify({
      function: "get_vfsc",
    });
    return (await makeRequest("/api/files", data))["data"];
  }
}

/**
 * Set the vfsc on the server
 * @param {Object} vfsc
 * @returns
 */
async function setVFSC(vfsc) {
  var data = JSON.stringify({
    function: "update_vfsc",
    data: {
      vfsc: vfsc,
    },
  });
  return await makeRequest("/api/files", data);
}

/**
 *
 * @param {string} path
 * @returns {Array}
 */
function path2array(path) {
  var pathArray = path.split("/");
  if (path.startsWith("/")) {
    pathArray.shift();
  }
  var x = ["_content"];
  for (let i = 0; i < pathArray.length - 1; i++) {
    x.push(pathArray[i]);
    x.push("_content");
  }
  x.push(pathArray[pathArray.length - 1]);
  return x;
}
