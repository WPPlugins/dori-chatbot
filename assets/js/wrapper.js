import { script } from "./src/script.js";

(async function () {
  // Initialize Sentry before other operations
  const sharingId = chatbotData.sharingID;
  const sentrySrc = chatbotData.pluginUrl + "/assets/js/bundle.tracing.min.js";
  const markdownSrc = chatbotData.pluginUrl + "/assets/js/marked.min.js";
  const avatarSrc =
    chatbotData.pluginUrl + "/assets/images/placeholder_avatar.png";
  await script(sharingId, sentrySrc, markdownSrc, avatarSrc);
})();
