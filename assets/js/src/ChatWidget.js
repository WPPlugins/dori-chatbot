import { createChatBox } from "./components/chatBox.js";
import { createChatButton } from "./components/chatButton.js";
import { createChatHeader } from "./components/chatHeader.js";
import { createChatInput } from "./components/chatInput.js";
import { createChatInputContainer } from "./components/chatInputConatiner.js";
import { createChatMessages } from "./components/chatMessages.js";
import { createCloseButton } from "./components/closeButton.js";
import { createContainer } from "./components/container.js";
import { createPopupMessage } from "./components/popupMessage.js";
import { createPoweredBy } from "./components/poweredBy.js";
import { createSendButton } from "./components/sendButton.js";

import { buttonStyles, customizedStyle, messageStyles } from "./styles.js";
import { addViewportMeta, injectStyles } from "./utils/domUtils.js";
import { markDownParser } from "./utils/markDownParser.js";

import { sendMessage } from "./api.js";
import { getLanguageConfig } from "./utils/i18n.js";

export async function initChatWidget(botData, markdownSrc, avatarSrc) {
  addViewportMeta();

  // Load marked.js for Markdown parsing
  await markDownParser(markdownSrc);

  const customization = botData.customization || {
    appearance: "sidebar",
    theme: "light",
    theme_color: "#1b5556",
    position: {
      align: "right",
      side_spacing: 20,
      bottom_spacing: 20,
    },
  };

  // Get language configuration based on country
  const langConfig = getLanguageConfig(botData.country);
  const isRTL = langConfig.isRTL;
  
  // Use translations from language config
  const uiText = {
    ...langConfig.translations,
    isRTL: isRTL
  };

  // Inject Styles
  injectStyles(customizedStyle(customization));

  // Add styles for different button states
  injectStyles(buttonStyles);

  // Handle RTL text direction for messages
  injectStyles(messageStyles(isRTL));

  // Create popup message element
  const popupMessage = createPopupMessage(
    botData.wellcomeMessage,
    uiText.popupMessage
  );

  const chatBox = createChatBox(customization);
  const container = createContainer(isRTL, customization);
  const chatMessages = createChatMessages();
  const sendButton = createSendButton(isRTL, uiText.buttonText);
  const chatButton = createChatButton(customization, botData, uiText, avatarSrc);
  const poweredBy = createPoweredBy(customization, botData);
  const chatInputContainer = createChatInputContainer();
  const chatInput = createChatInput(uiText.inputPlaceholder);
  const chatHeader = createChatHeader(uiText.chatWithUs);
  const closeButton = createCloseButton(customization);

  chatInputContainer.appendChild(chatInput);
  chatInputContainer.appendChild(sendButton);
  chatHeader.appendChild(closeButton);

  chatBox.appendChild(chatHeader);
  chatBox.appendChild(chatMessages);
  chatBox.appendChild(poweredBy);
  chatBox.appendChild(chatInputContainer);

  container.appendChild(chatBox);

  document.body.appendChild(container);
  document.body.appendChild(chatButton);
  document.body.appendChild(popupMessage);

  // Add initial load animation with delay
  requestAnimationFrame(() => {
    setTimeout(() => {
      chatButton.classList.add("initial-load");
      setTimeout(() => {
        chatButton.classList.remove("initial-load");
        // Show popup message after initial animation only if chat hasn't been opened yet
        setTimeout(() => {
          if (
            !chatBox.classList.contains("show") &&
            !sessionStorage.getItem("chatInteracted")
          ) {
            popupMessage.classList.add("show");
          }
        }, 5000); // Show popup 5 seconds after initial animation
      }, 4000);
    }, 3000);
  });

  sendButton.addEventListener("click", () => sendMessage(botData, uiText));
  
  chatInput.addEventListener("keypress", (e) => {
    if (e.key === "Enter") {
      sendMessage(botData, uiText);
    }
  });

  // Expose scrollCarousel globally
  window.scrollCarousel = function (container, distance) {
    const carousel = container.querySelector(".dori-product-carousel");
    carousel.scrollBy({ left: distance, behavior: "smooth" });
  };

  // Add touch event handlers to prevent page scroll when scrolling chat
  chatMessages.addEventListener(
    "touchmove",
    function (e) {
      e.stopPropagation();
    },
    { passive: true }
  );

  // Prevent body scroll when chat is open on mobile
  function toggleBodyScroll(disable) {
    if (disable) {
      document.body.style.overflow = "hidden";
      document.body.style.position = "fixed";
      document.body.style.width = "100%";
    } else {
      document.body.style.overflow = "";
      document.body.style.position = "";
      document.body.style.width = "";
    }
  }

  // Handle resize events
  window.addEventListener("resize", function () {
    if (window.innerWidth > 480) {
      toggleBodyScroll(false);
    } else if (chatBox.classList.contains("show")) {
      toggleBodyScroll(true);
    }
  });
}
