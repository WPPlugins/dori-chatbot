import { createChatButton } from "../chatButton.js";
import { createPopupMessage } from "../popupMessage.js";

import { customizedStyle } from "../../styles.js";
import { injectStyles } from "../../utils/domUtils.js";

export function createNoSharingIdButton(customization = {
  theme: 'light',
  theme_color: '#1b5556',
  position: {
    align: 'right',
    side_spacing: 20,
    bottom_spacing: 20,
  }
}) {
 
  // Inject Styles
  injectStyles(customizedStyle(customization));

  const chatButton = createChatButton(customization, undefined, undefined, 'avatarSrc');

  document.body.appendChild(chatButton);
  
  // Add click handler to show error message
  chatButton.addEventListener('click', () => {
    const errorPopup = createPopupMessage(
      "Chat widget is not configured properly. Please set up a valid sharing ID.",
      "Error"
    );
    document.body.appendChild(errorPopup);
    errorPopup.classList.add('show');
    
    // Hide the popup after 5 seconds
    setTimeout(() => {
      errorPopup.classList.remove('show');
      setTimeout(() => errorPopup.remove(), 300);
    }, 5000);
  });

  return chatButton;
}
