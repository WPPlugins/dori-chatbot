import { createChatButton } from "../chatButton.js";
import { createPopupMessage } from "../popupMessage.js";

import { customizedStyle } from "../../styles.js";
import { domElements } from "../../utils/DOMElements.js";

export function createNoSharingIdButton(customization = {
  theme: 'light',
  theme_color: '#1b5556',
  position: {
    align: 'right',
    side_spacing: 20,
    bottom_spacing: 20,
  }
}) {
  // Create root container and shadow DOM
  const rootContainer = document.createElement('div');
  rootContainer.id = 'dori-error-widget-root';
  rootContainer.style.display = 'block';
  const shadow = rootContainer.attachShadow({ mode: 'open' });

  // Create and append styles to shadow DOM
  const styleElement = document.createElement('style');
  styleElement.textContent = customizedStyle(customization);
  shadow.appendChild(styleElement);

  // Create elements inside shadow DOM
  const chatButton = createChatButton(customization, undefined, undefined, 'avatarSrc' , true);
  
  // Add click handler to show error message
  chatButton.addEventListener('click', () => {
    const errorPopup = createPopupMessage(
      "Chat widget is not configured properly. Please configure and complete WooCommerce integration.",
      "Error"
    );
    
    // Append popup to shadow DOM instead of document.body
    shadow.appendChild(errorPopup);
    errorPopup.classList.add('show');
    
    // Hide the popup after 5 seconds
    setTimeout(() => {
      errorPopup.classList.remove('show');
      setTimeout(() => errorPopup.remove(), 300);
    }, 5000);
  });

  // Append button to shadow DOM
  shadow.appendChild(chatButton);

  domElements.setShadowRoot(shadow);

  // Append root container to document body
  document.body.appendChild(rootContainer);

  return rootContainer; // Return the root container instead of just the button
}
