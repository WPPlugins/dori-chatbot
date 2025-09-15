import { createProductListInHTML } from "./components/productList.js";
import { state } from "./state/state.js";
import { removeLastSystemMessage, appendMessage, removeLastBotMessage } from "./utils/chatUtils.js";
import { urls } from "./utils/urls.js";
import { domElements } from "./utils/DOMElements.js";
import { createLoadingDots } from "./components/loadingDots.js"; // Add this import at the top

// Send Message Function
export function sendMessage(botData, uiText) {
  const {
    chatInput,
    sendButton,
    messagesContainer: chatMessages,
  } = domElements;
  const message = chatInput.value.trim();
  if (message) {
    appendMessage("user", message, botData.bot_image);
    chatInput.value = "";

    // Hide all suggested replies when user sends a manual message
    const allSuggestions = chatMessages.querySelectorAll(
      "#dori-suggested-reply"
    );
    allSuggestions.forEach((suggestion) => {
      suggestion.style.display = "none";
    });

    // Disable button after sending
    sendButton.disabled = true;
    callStreamingApi(message, botData, uiText);
  }
}

// Call API Function with Streaming
export async function callStreamingApi(message, botData, uiText) {
  const { messagesContainer: chatMessages, sendButton } = domElements;

  // Set request in progress
  state.isRequestInProgress = true;
  sendButton.disabled = true;

  // Chat Functionality
  const API_URL = botData.route + urls.streamChat;
  const ASSISTANT_ID = botData.assistant_id;
  const simpleCallStreamingAPI = async (newMessage) =>
    await callStreamingApi(newMessage, botData, uiText);
  try {
    if (state.repliedProduct) {
      message =
        `this message is replied to product with id ${state.repliedProduct.id}:` +
        message;
    }
    domElements.closeProductHeader?.click();
    state.repliedProduct = null;
    const delay = 1000; // Delay in milliseconds
    const retryCount = 3; // Number of retries
    const simpleAppendMessage = (sender, newMessage) =>
      appendMessage(sender, newMessage, botData.bot_image);
    const loadingMessage = appendMessage(
      "bot",
      '<div class="dori-loading-dots"><span></span><span></span><span></span></div>',
      botData.bot_image
    );
    for (let attempt = 1; attempt <= 3; attempt++) {
      try {
        sendButton.disabled = true;

        const requestBody = {
          assistant_id: ASSISTANT_ID,
          thread_id: state.threadId,
          src: window.location.href,
          message: message,
        };

        // Remove undefined properties
        Object.keys(requestBody).forEach(
          (key) => requestBody[key] === undefined && delete requestBody[key]
        );

        const queryParams = new URLSearchParams({
          assistant_id: ASSISTANT_ID,
        }).toString();
        const url = `${API_URL}?${queryParams}`;

        const response = await fetch(url, {
          method: "POST",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
          },
          body: JSON.stringify(
            attempt === 1
              ? requestBody
              : { ...requestBody, is_retry_attempt: true }
          ),
        });

        // Handle 429 error specifically
        if (response.status === 429) {
          removeLastSystemMessage(chatMessages);
          appendMessage(
            "bot",
            `${
              uiText.rateLimitError ||
              "You have exceeded the rate limit. Please wait at least 24 hours before trying again."
            }`,
            botData.bot_image
          );
          return;
        }

        if (response.status === 402) {
          removeLastSystemMessage(chatMessages);
          appendMessage(
            "bot",
            `${
              uiText.paymentRequired ||
              `Hi 😊<br>
            This business's Dori AI assistant is currently inactive because their subscription has ended.<br>
            If you have any questions, please contact them directly.<br>
            We hope to be back with you soon!`
            }`,
            botData.bot_image
          );
          return;
        }

        if (!response.body) {
          throw new Error("ReadableStream not supported in this environment.");
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder("utf-8");
        let doneReading = false;
        let buffer = ""; // Buffer to accumulate incoming data
        let currentBotMessage = null; // Reference to the current bot message
        let fullMessage = ""; // Variable to store the full message

        while (!doneReading) {
          const { value, done } = await reader.read();
          doneReading = done;
          if (value) {
            const decoded = decoder.decode(value, { stream: true });
            buffer += decoded;

            let boundary = buffer.indexOf("}{");
            while (boundary !== -1) {
              const jsonString = buffer.slice(0, boundary + 1); // Include the first '}'
              buffer = buffer.slice(boundary + 1); // Remove parsed part

              try {
                const parsed = JSON.parse(jsonString);
                domElements.productLoadingDots?.remove();
                if (parsed.thread_id) {
                  state.threadId = parsed.thread_id;
                } else if (parsed.text) {
                  fullMessage += parsed.text; // Accumulate the full message
                  if (!currentBotMessage) {
                    // Update the loading message instead of creating a new one
                    const loadingElement =
                      loadingMessage.querySelector(".dori-loading-dots");
                    if (loadingElement) {
                      loadingElement.remove();
                    }
                    loadingMessage.innerHTML = fullMessage;
                    currentBotMessage = loadingMessage;
                  } else {
                    updateLastAssistantMessage(fullMessage, chatMessages);
                  }
                } else if (parsed.wait) {
                  createLoadingDots();
                } else if (parsed.products) {
                  appendProducts(
                    parsed.products,
                    botData,
                    simpleCallStreamingAPI,
                    simpleAppendMessage
                  );
                }
              } catch (err) {
                console.error("Failed to parse JSON:", err);
              }

              boundary = buffer.indexOf("}{");
            }

            // Attempt to parse the remaining buffer if it ends with '}'
            if (buffer.endsWith("}")) {
              try {
                const parsed = JSON.parse(buffer);
                domElements.productLoadingDots?.remove();
                if (parsed.thread_id) {
                  state.threadId = parsed.thread_id;
                } else if (parsed.text) {
                  fullMessage += parsed.text; // Accumulate the full message
                  if (!currentBotMessage) {
                    // Update the loading message instead of creating a new one
                    const loadingElement =
                      loadingMessage.querySelector(".dori-loading-dots");
                    if (loadingElement) {
                      loadingElement.remove();
                    }
                    loadingMessage.innerHTML = fullMessage;
                    currentBotMessage = loadingMessage;
                  } else {
                    updateLastAssistantMessage(fullMessage, chatMessages);
                  }
                } else if (parsed.wait) {
                  createLoadingDots();
                } else if (parsed.products) {
                  appendProducts(
                    parsed.products,
                    botData,
                    simpleCallStreamingAPI,
                    simpleAppendMessage
                  );
                }
                buffer = "";
              } catch (err) {
                console.error("Failed to parse JSON:", err);
                // Keep the buffer for the next read if parsing fails
              }
            }
          }
        }

        // Don't remove the loading message anymore since we reused it
        currentBotMessage = null; // Reset for the next message
        break;
      } catch (error) {
        if (attempt < retryCount) {
          loadingMessage.innerHTML =
            '<div class="dori-loading-dots"><span></span><span></span><span></span></div>';
          await new Promise((resolve) => setTimeout(resolve, delay * attempt)); // **Exponential backoff**
        } else {
          loadingMessage.textContent = uiText.error;
        }
      }
    }
  } catch (error) {
    console.error("Error:", error);
    // Capture error in Sentry
    if (window.Sentry && window.Sentry.captureException) {
      Sentry.captureException(error, {
        extra: {
          message,
          threadId: state.threadId,
          assistantId: ASSISTANT_ID,
        },
      });
    }
    state.threadId = null;
    const loadingMessageElement =
      chatMessages.querySelector(".dori-loading-dots");
    if (loadingMessageElement) {
      loadingMessageElement.closest(".dori-message-wrapper").remove();
    }
    appendMessage("system", uiText.error, botData.bot_image);
  } finally {
    // Reset request state
    state.isRequestInProgress = false;
    sendButton.disabled = false;
  }
}

// Append Products to Chat
function appendProducts(
  products,
  botData,
  simpleCallStreamingAPI,
  simpleAppendMessage
) {
  const { messagesContainer: chatMessages } = domElements;
  const productContainer = createProductListInHTML(
    products,
    botData,
    simpleCallStreamingAPI,
    simpleAppendMessage
  );
  chatMessages.appendChild(productContainer);
  chatMessages.scrollTop = chatMessages.scrollHeight;
}

function updateLastAssistantMessage(newContent, chatMessages) {
  const messages = chatMessages.querySelectorAll(".dori-bot-message");
  if (messages.length === 0) return;

  const lastMessage = messages[messages.length - 1];

  if (typeof marked !== "undefined") {
    const parsedContent = marked.parse(newContent);
    lastMessage.innerHTML = parsedContent;
  } else {
    lastMessage.textContent = newContent;
  }

  chatMessages.scrollTop = chatMessages.scrollHeight;
}
