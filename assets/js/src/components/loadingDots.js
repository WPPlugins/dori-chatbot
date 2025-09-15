import { domElements } from "../utils/DOMElements.js";

export const createLoadingDots = ({
  size = "8px",
  padding = "4px",
  backgroundColor = "var(--dori-primary-color)",
} = {}) => {
  const { messagesContainer: parentElement, messagesContainer: chatMessages, root } = domElements;

  // Create container
  const container = document.createElement("div");
  container.className = "dori-products-loading-dots";
  container.style.padding = padding;
  container.style.display = "flex";
  container.style.gap = "8px";
  container.style.justifyContent = "center"; 
  container.style.marginTop = "10px";

  // Create keyframe animation and append it to shadow root
  const styleSheet = document.createElement("style");
  styleSheet.textContent = `
    @keyframes waveDot {
      0%, 100% { 
        transform: translateY(0);
        opacity: 0.3;
      }
      25% { 
        transform: translateY(-8px);
        opacity: 1;
      }
      75% { 
        transform: translateY(8px);
        opacity: 0.3;
      }
    }
  `;
  
  // Append style to shadow root instead of document.head
  root.appendChild(styleSheet);

  // Create three dots
  for (let i = 0; i < 3; i++) {
    const dot = document.createElement("div");
    dot.style.width = size;
    dot.style.height = size;
    dot.style.borderRadius = "50%";
    dot.style.backgroundColor = backgroundColor;
    dot.style.animation = "waveDot 1.2s ease-in-out infinite";
    dot.style.animationDelay = `${i * 0.2}s`;

    container.appendChild(dot);
  }

  // Append to parent element
  parentElement.appendChild(container);
  chatMessages.scrollTop = chatMessages.scrollHeight;

  return {
    remove: () => container.remove(),
    hide: () => (container.style.display = "none"),
    show: () => (container.style.display = "flex"),
  };
};
