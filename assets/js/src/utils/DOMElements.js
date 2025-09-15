
class DOMElements {
    constructor() {
        this.root = null;
    }

    // Set the shadow root reference
    setShadowRoot(shadowRoot) {
        this.root = shadowRoot;
    }

    // Chat Container
    get container() {
        return this.root.getElementById('dori-chat-widget-container');
    }

    get productLoadingDots() {
        return this.root.querySelector('.dori-products-loading-dots');
    }
  
    // Chat Box
    get chatBox() {
        return this.root.getElementById('dori-chat-box');
    }
  
    // Chat Button
    get chatButton() {
        return this.root.getElementById('dori-chat-button');
    }
  
    // Chat Messages Container
    get messagesContainer() {
        return this.root.getElementById('dori-chat-box-messages');
    }
  
    // Input Elements
    get chatInput() {
        return this.root.getElementById('dori-chat-input');
    }
  
    get chatInputContainer() {
        return this.root.getElementById('dori-chat-input-container');
    }
  
    get sendButton() {
        return this.root.getElementById('dori-send-button');
    }
  
    // Header Elements
    get chatHeader() {
        return this.root.getElementById('dori-chat-header');
    }
  
    get closeButton() {
        return this.root.getElementById('dori-close-chat');
    }
  
    // Popup Message
    get popupMessage() {
        return this.root.querySelector('.dori-popup-message');
    }
  
    get closePopupButton() {
        return this.root.getElementById('dori-close-popup-message');
    }
  
    // Product Related Elements
    get productHeader() {
        return this.root.getElementById('dori-chat-header-new');
    }
  
    get closeProductHeader() {
        return this.root.getElementById('dori-close-chat-header');
    }
  
    // Footer
    get poweredBy() {
        return this.root.getElementById('dori-powered-by');
    }
  
    // Helper Methods
    getAllProductCards() {
        return this.root.querySelectorAll('.product-card');
    }
  
    getSuggestedReplies() {
        return this.root.querySelectorAll('.suggested-reply');
    }
  
    // Error Message
    get errorMessage() {
        return this.root.querySelector('.dori-error-message');
    }
  
    // Utility Methods
    isElementVisible(elementId) {
        const element = this.root.getElementById(elementId);
        return element ? getComputedStyle(element).display !== 'none' : false;
    }
  
    createElement(type, id = '', className = '') {
        const element = document.createElement(type);
        if (id) element.id = id;
        if (className) element.className = className;
        return element;
    }
  
    appendToBody(element) {
        document.body.appendChild(element);
    }
  
    removeElement(element) {
        element?.remove();
    }
  
    hideElement(element) {
        if (element) element.style.display = 'none';
    }
  
    showElement(element) {
        if (element) element.style.display = 'flex';
    }
  
    addClass(element, className) {
        element?.classList.add(className);
    }
  
    removeClass(element, className) {
        element?.classList.remove(className);
    }
  
    setStyle(element, styles) {
        if (element) {
            Object.assign(element.style, styles);
        }
    }
  
    addEventListener(element, event, handler) {
        element?.addEventListener(event, handler);
    }
}

// Create a singleton instance
export const domElements = new DOMElements();