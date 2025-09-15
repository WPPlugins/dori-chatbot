import { state } from "../state/state.js";
import { domElements } from "../utils/DOMElements.js";

export const createReplyComponent = (product) => {
  const newComponentHTML = `
    <div id="dori-chat-header-new" style="display: flex; align-items: center; padding: 10px; background-color: var(--dori-creamy); border-bottom: 1px solid var(--dori-product-border); justify-content: space-between;">
    
    <!-- Close Button -->
    <button id="dori-close-chat-header" aria-label="Close" style="background: none; border: none; color: rgb(102, 102, 102); font-size: 16px; cursor: pointer;">×</button>

    <!-- Left Section: Image and Title -->
    <div style="display: flex; align-items: center;">
    <h3 style="font-size: 16px; font-weight: bold; color: rgb(45, 55, 72); margin: 0;">${product.name}</h3>
    <img src="${product.image}" alt="Product Image" style="width: 40px; height: 40px; border-radius: 50%; margin-right: 10px;">
    </div>
    </div>
  `;

  // Create a new div element and insert the HTML
  const newComponent = document.createElement("div");
  newComponent.innerHTML = newComponentHTML;

  // Get the reference to the #dori-chat-input-container
  const chatInputContainer = domElements.chatInputContainer;

  // Insert the new component above the #dori-chat-input-container
  chatInputContainer.parentNode.insertBefore(newComponent, chatInputContainer);

  // Add event listener to the close button of the new component
  const closeButton = newComponent.querySelector("#dori-close-chat-header");
  closeButton.addEventListener("click", () => {
    newComponent.style.display = "none"; // Hide the new component
    state.repliedProduct = null; // Reset the replied product in the state
  });
};
