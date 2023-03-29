// Test Data

var test = [
  {
    envelope: {
      body: {
        cipher:
          "Lj31V8i4wa/le17UjOqRZQYLvK3U+zStreiFrQKmWImIKmpruYbrJMdRwPWsHA==",
        iv: "1343ffc95e8fe25e445d1c4d",
      },
      head: {
        encrypted: true,
        meta: {
          cipher:
            "wciYHn7drk5t32JqZ6Bhifn6AyeHoandtJNpORxlLj1ZcRVOUURBanjrq/u5ETLb7IyesLgtbiG05obR9uF4DmJGixWpsHAFa0HJOgg7lfMIzg==",
          iv: "26b8c7e413de093ed2ea5d91",
        },
        msgid: "HDeh0qfs80",
        nosynxit:
          "If you can read this message, your client does not support the synxit protocol, for further information read the documentation",
        version: 1,
      },
    },
  },
];

var options = {
  icon: true,
  contextMenu: true,
  contextMenuHandler: [
    {
      text: "{__synxit_translate_chat_report_message}",
      click: (e) => {
        console.log(e);
      },
    },
    {
      text: "{__synxit_translate_chat_cite}",
      click: (e) => {
        console.log(e);
      },
    },
    {
      text: "{__synxit_translate_chat_msg_raw_data}",
      click: (e) => {
        console.log(e.closest(".synxit-chat-message").dataset.rawdata);
      },
    },
  ],
  key: "26cc700396b6260a6024450b765c0c6c10efb9c7f3b049e60b5f0cfc7bb42754", // test Key
};

synxit("#liste").createChat(test, options);
//alert(synxit("textarea").countLines());
//alert(convert_url("https://my.yss.de/dddd'onload=alert(1)"));
document
  .querySelector(".synxit-chat-msg-box>#msg-input")
  .addEventListener("keyup", function msg_box_keyup(e) {
    if (e.keyCode == 13 && e.ctrlKey) {
      message_sended;
    } else {
      if (countLines() <= 1.5) {
        document
          .querySelector(".synxit-chat-main-page")
          .classList.remove("multiline");
      } else {
        document
          .querySelector(".synxit-chat-main-page")
          .classList.add("multiline");
      }
    }
  });
function countLines() {
  var el = document.querySelector(".synxit-chat-msg-box>#msg-input");
  var divHeight = el.scrollHeight;
  var lineHeight = "24";
  var lines = divHeight / lineHeight;
  console.log(lines);
  return lines;
}

var current_user = "tester";
async function send_message(message_text) {
  var timestamp = Math.floor(new Date().getTime() / 1000);
  var meta = {
    timestamp: timestamp,
    sender: current_user,
    type: "synxit.message",
  };
  var body = {
    cite: null,
    message: message_text,
  };
  var message = {
    envelope: {
      head: {
        meta: JSON.parse(
          await encryptAes(
            JSON.stringify(meta),
            await importAESCryptoKey(options.key)
          )
        ),
        nosynxit:
          "If you can read this message, your client does not support the synxit protocol, for further information read the documentation",
        encrypted: true,
        version: 1,
        msgid: "dfdifijasfjaij",
      },
      body: JSON.parse(
        await encryptAes(
          JSON.stringify(body),
          await importAESCryptoKey(options.key)
        )
      ),
    },
  };
  console.log(JSON.stringify(message));
}
// test msg creation
send_message("@tester");

registerBackgroundService("app", 3000, () => {
  console.log("test");
});

console.debug("[synxit] [chats] end of file");
