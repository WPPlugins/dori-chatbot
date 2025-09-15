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
import { addViewportMeta } from "./utils/domUtils.js";
import { markDownParser } from "./utils/markDownParser.js";

import { sendMessage } from "./api.js";
import { domElements } from "./utils/DOMElements.js";
import { getLanguageConfig } from "./utils/i18n.js";
import { state } from "./state/state.js";

export async function initChatWidget(botData, markdownSrc, avatarSrc) {
  addViewportMeta();

  // Load marked.js for Markdown parsing
  await markDownParser(markdownSrc);

  // Create a properly filled customization object with inline defaults
  const customization = {
    appearance: botData.customization?.appearance || "sidebar",
    theme: botData.customization?.theme || "light",
    theme_color: botData.customization?.theme_color || "#1b5556",
    position: {
      align: botData.customization?.position?.align || "right",
      side_spacing: botData.customization?.position?.side_spacing ?? 0,
      bottom_spacing: botData.customization?.position?.bottom_spacing ?? 0,
    },
    mobile: {
      appearance: botData.customization?.mobile?.appearance || "sidebar",
      theme: botData.customization?.mobile?.theme || "light",
      theme_color: botData.customization?.mobile?.theme_color || "#1b5556",
      position: {
        align: botData.customization?.mobile?.position?.align || "right",
        side_spacing: botData.customization?.mobile?.position?.side_spacing ?? 0,
        bottom_spacing: botData.customization?.mobile?.position?.bottom_spacing ?? 0,
      },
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

  // Create root container and attach shadow DOM
  const rootContainer = document.createElement('div');
  rootContainer.id = 'dori-chat-widget-root';
  rootContainer.style.display = 'block';
  const shadow = rootContainer.attachShadow({ mode: 'open' });

  // Create style element for shadow DOM
  const styleElement = document.createElement('style');
  // Combine all styles
  styleElement.textContent = `
    ${customizedStyle(customization)}
    ${buttonStyles}
    ${messageStyles(isRTL)}
  `.replace(/\$\{/g, '\\${'); // Escape template literals in the CSS

  shadow.appendChild(styleElement);

  // Create container for all chat elements
  const container = createContainer(isRTL, customization);
  
  // Create all other elements as before
  const popupMessage = createPopupMessage(
    botData.wellcomeMessage,
    uiText.popupMessage
  );
  const chatBox = createChatBox(customization);
  const chatMessages = createChatMessages();
  const sendButton = createSendButton(isRTL, uiText.buttonText);
  const chatButton = createChatButton(customization, botData, uiText, avatarSrc);
  const poweredBy = createPoweredBy(customization, botData);
  const chatInputContainer = createChatInputContainer();
  const chatInput = createChatInput(uiText.inputPlaceholder);
  const chatHeader = createChatHeader(uiText.chatWithUs);
  const closeButton = createCloseButton(customization);

  // Append elements to container as before
  chatInputContainer.appendChild(chatInput);
  chatInputContainer.appendChild(sendButton);
  chatHeader.appendChild(closeButton);

  chatBox.appendChild(chatHeader);
  chatBox.appendChild(chatMessages);
  if (botData.platform !== "shopify") {
    chatBox.appendChild(poweredBy);
  }
  chatBox.appendChild(chatInputContainer);

  container.appendChild(chatBox);
  container.appendChild(popupMessage);
  container.appendChild(chatButton);

  // Append container to shadow DOM instead of document.body
  shadow.appendChild(container);
  
  // Append root container to document body
  document.body.appendChild(rootContainer);

  // Add after creating shadow DOM
  domElements.setShadowRoot(shadow);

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

  sendButton.addEventListener("click", () => {
    if (!state.isRequestInProgress) {
      sendMessage(botData, uiText);
    }
  });
  
  chatInput.addEventListener("keypress", (e) => {
    if (e.key === "Enter" && !state.isRequestInProgress) {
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
