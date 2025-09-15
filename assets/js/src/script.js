import { initChatWidget } from "./ChatWidget.js";
import { initSentry } from "./utils/sentry.js";
import { fetchBotDataBySharingID } from "./utils/apiUtils.js";
import { createNoSharingIdButton } from "./components/noSharingId/createNoSharingIdButton.js";

// Helper function to validate sharing ID
const isValidSharingId = (sharingId) => {
  return sharingId && 
         typeof sharingId === 'string' && 
         sharingId !== "undefined" && 
         sharingId !== "null" && 
         sharingId.trim() !== "" &&
         sharingId.length > 0;
};

const isWidgetDisabled = (botData) => {
  return botData.is_widget_enabled === false;
};

// Function to add viewport meta tag dynamically
const addViewportMeta = () => {
  // Check if meta tag already exists
  const existingMeta = document.querySelector('meta[name="viewport"]');
  if (!existingMeta) {
    // Create new meta tag if none exists
    const meta = document.createElement('meta');
    meta.name = 'viewport';
    meta.content = 'width=device-width, initial-scale=1, interactive-widget=resizes-content';
    document.head.appendChild(meta);
    console.log("Viewport meta tag added successfully");
  } else {
    // Add interactive-widget=resizes-content to existing content if not present
    if (!existingMeta.content.includes('interactive-widget=resizes-content')) {
      existingMeta.content += ', interactive-widget=resizes-content';
      console.log("interactive-widget=resizes-content added to existing viewport meta tag");
    } else {
      console.log("interactive-widget=resizes-content already present in viewport meta tag");
    }
  }
};

export const script = async (sharingId, sentrySrc, markdownSrc, avatarSrc) => {
  // Add viewport meta tag for mobile optimization
  addViewportMeta();
  
  // Initialize Sentry before other operations
  try {
    await initSentry(sentrySrc);
    console.log("Sentry initialized successfully");
  } catch (error) {
    console.warn("Failed to initialize Sentry, continuing without error tracking:", error);
    // Create a dummy Sentry object to prevent errors
    window.Sentry = {
      captureException: (error) => {
        console.error("Sentry not available, logging error:", error);
      }
    };
  }

  try {
    console.log("Validating sharing ID:", sharingId);
    console.log("Sharing ID validation result:", isValidSharingId(sharingId));
    
    if (!isValidSharingId(sharingId)) {
      console.warn("Invalid or missing sharing ID:", sharingId);
      // If no valid sharing ID, show error button
      createNoSharingIdButton();
      return;
    }

    const botData = await fetchBotDataBySharingID(sharingId);
    botData.data.sharing_id = sharingId;
    if (botData.error) {
      errorMessage.innerHTML = botData.error;
    } else if (botData.data) {
      if(!isWidgetDisabled(botData.data)) {
        await initChatWidget(botData.data, markdownSrc, avatarSrc);
      }
    } else {
      errorMessage.innerHTML = "No data found";
    }
  } catch (error) {
    console.error("Error fetching bot data:", error);
    if (window.Sentry && window.Sentry.captureException) {
      Sentry.captureException(error);
    }
  }
};
