import { state } from "../state/state.js";
import { callStreamingApi } from "../api.js";
import { domElements } from "./DOMElements.js";

// Append Message to Chat
export function appendMessage(
  sender,
  content,
  bot_image,
  avatarSrc
) {
  const { messagesContainer: chatMessages } = domElements;
  try {
    const messageWrapper = document.createElement("div");
    messageWrapper.classList.add("dori-message-wrapper");

    const messageElement = document.createElement("div");
    messageElement.classList.add("dori-message");
    if (sender === "user") {
      messageWrapper.classList.add("dori-user-message-wrapper");
      messageElement.classList.add("dori-user-message");
    } else if (sender === "bot") {
      messageWrapper.classList.add("dori-bot-message-wrapper");
      messageElement.classList.add("dori-bot-message");

      // Create avatar image
      const avatar = document.createElement("img");
      avatar.classList.add("dori-avatar");
      avatar.src = bot_image || avatarSrc;
      avatar.alt = "Bot Avatar";

      messageWrapper.appendChild(avatar);
    } else if (sender === "system") {
      messageElement.classList.add("dori-system-message");
    }

    // Check if we have a repliedProduct and add a similar header component
    if (state.repliedProduct) {
      const productHeader = document.createElement("div");
      productHeader.classList.add("dori-chat-header-new");
      productHeader.style.display = "flex";
      productHeader.style.alignItems = "center";
      productHeader.style.padding = "10px";
      productHeader.style.backgroundColor = "var(--dori-creamy)";
      productHeader.style.border = "1px solid var(--dori-product-border)";
      productHeader.style.borderRadius = "10px";
      productHeader.style.boxShadow = "0px 4px 8px rgba(0, 0, 0, 0.1)"; // Adding the box shadow

      // Left Section: Image and Title
      const leftSection = document.createElement("div");
      leftSection.style.display = "flex";
      leftSection.style.gap = "5px";
      leftSection.style.alignItems = "center";

      const productImage = document.createElement("img");
      productImage.src = state.repliedProduct.image;
      productImage.alt = "Product Image";
      productImage.style.width = "40px";
      productImage.style.height = "40px";
      productImage.style.borderRadius = "50%";

      const productTitle = document.createElement("h3");
      productTitle.style.fontSize = "16px";
      productTitle.style.fontWeight = "bold";
      productTitle.style.color = "rgb(45, 55, 72)";
      productTitle.style.margin = "0";
      productTitle.textContent = state.repliedProduct.name;

      leftSection.appendChild(productImage);
      leftSection.appendChild(productTitle);

      productHeader.appendChild(leftSection);
      // Add the product header above the message
      messageElement.insertBefore(productHeader, messageElement.firstChild);
    }
    messageWrapper.appendChild(messageElement);
    // Check if marked.js is loaded and append the content without overwriting the header
    if (typeof marked !== "undefined") {
      try {
        const htmlContent = marked.parse(content);
        messageElement.innerHTML += htmlContent; // Append content after the product header
      } catch (error) {
        if (window.Sentry && window.Sentry.captureException) {
          Sentry.captureException(error, {
            extra: {
              context: "Markdown parsing",
              content,
            },
          });
        }
        messageElement.textContent += content; // Fallback to plain text
      }
    } else {
      // In case marked.js is not available, append the plain content
      messageElement.textContent += content;
    }
    chatMessages.appendChild(messageWrapper);
    chatMessages.scrollTop = chatMessages.scrollHeight;

    return messageElement;
  } catch (error) {
    console.error("Error in appendMessage:", error);
  }
}

// Remove Last Three Messages (previous bot message + user message + current bot response)
export function removeLastSystemMessage(chatMessages) {
  const allMessages = chatMessages.querySelectorAll(".dori-message-wrapper");
  
  // Remove the last three messages (previous bot + user's message + current bot's response)
  for (let i = 0; i < 3 && allMessages.length > 0; i++) {
    const lastMessage = allMessages[allMessages.length - 1 - i];
    if (lastMessage) {
      if (lastMessage.parentNode === chatMessages) {
        chatMessages.removeChild(lastMessage);
      } else {
        lastMessage.remove();
      }
    }
  }
}


// Remove Last Bot Message
export function removeLastBotMessage(chatMessages) {
  const messages = chatMessages.querySelectorAll(".dori-bot-message-wrapper");
  if (messages.length > 0) {
    const lastMessage = messages[messages.length - 1];
    if (lastMessage.parentNode === chatMessages) {
      chatMessages.removeChild(lastMessage);
    } else {
      lastMessage.remove();
    }
  }
}
// Close Chat Function
export function closeChat(customization) {
  const { chatBox, chatButton, container } = domElements;
  chatBox.classList.remove("show");
  if (customization.appearance === "sidebar") {
    chatButton.style.right = "0";
    chatButton.innerHTML = chatButton.dataset.chatIcon;
    chatButton.classList.add("chat-mode");
    chatButton.setAttribute("aria-label", "Open chat");
  }
  setTimeout(() => {
    chatBox.style.display = "none";
    chatBox.style.pointerEvents = "none";
    container.style.pointerEvents = "none";
    if (customization.appearance === "sidebar") {
      document.body.style.overflow = "";
    }
  }, 300);
  chatBox.setAttribute("aria-hidden", "true");
}

// Open Chat Function
export function openChat(
  customization,
  botData,
  uiText,
  avatarSrc
) {
  const { chatBox, chatButton, container, messagesContainer: chatMessages } = domElements;
  container.style.pointerEvents = "auto";
  chatBox.style.pointerEvents = "auto";
  chatBox.style.display = "flex";
  requestAnimationFrame(() => {
    chatBox.classList.add("show");
    if (customization.appearance === "sidebar") {
      chatButton.style.right = "400px";
      chatButton.innerHTML = chatButton.dataset.arrowIcon;
      chatButton.classList.remove("chat-mode");
      chatButton.setAttribute("aria-label", "Close chat");
    }
  });
  chatBox.setAttribute("aria-hidden", "false");

  // Handle positioning based on appearance mode
  document.body.style.overflow = "hidden"; // Prevent body scroll when sidebar is open
  if (chatMessages.childElementCount === 0) {
    appendMessage(
      "bot",
      botData.wellcomeMessage,
      botData.bot_image,
      avatarSrc
    );
    if (botData.suggestedReply) {
      try {
        // Try to parse as JSON in case it's a stringified array
        const replies = JSON.parse(botData.suggestedReply);

        // If it's an array, display multiple suggested replies
        if (Array.isArray(replies)) {
          replies.forEach((reply) => {
            createSuggestedReplyElement(
              reply,
              botData,
              uiText,
              avatarSrc
            );
          });
        }
      } catch (e) {
        // If parsing fails, treat it as a single reply string
        createSuggestedReplyElement(
          botData.suggestedReply,
          botData,
          uiText,
          avatarSrc
        );
      }

      chatMessages.scrollTop = chatMessages.scrollHeight;
    }
  }
}

function createSuggestedReplyElement(replyText, botData, uiText, avatarSrc) {
  const { messagesContainer: chatMessages } = domElements;
  const suggestedReplyElement = document.createElement("div");
  suggestedReplyElement.id = "dori-suggested-reply";
  suggestedReplyElement.textContent = replyText;
  suggestedReplyElement.addEventListener("click", () => {
    appendMessage(
      "user",
      replyText,
      botData.bot_image,
      avatarSrc
    );
    const allSuggestions = chatMessages.querySelectorAll(
      "#dori-suggested-reply"
    );
    allSuggestions.forEach((suggestion) => {
      suggestion.style.display = "none";
    });
    callStreamingApi(replyText, botData, uiText);
  });
  chatMessages.appendChild(suggestedReplyElement);
}
