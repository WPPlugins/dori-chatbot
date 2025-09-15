import { state } from '../state/state.js';

class DOMElements {
    // Chat Container
    get container() {
      return document.getElementById('dori-chat-widget-container');
    }
  
    // Chat Box
    get chatBox() {
      return document.getElementById('dori-chat-box');
    }
  
    // Chat Button
    get chatButton() {
      return document.getElementById('dori-chat-button');
    }
  
    // Chat Messages Container
    get messagesContainer() {
      return document.getElementById('dori-chat-box-messages');
    }
  
    // Input Elements
    get chatInput() {
      return document.getElementById('dori-chat-input');
    }
  
    get chatInputContainer() {
      return document.getElementById('dori-chat-input-container');
    }
  
    get sendButton() {
      return document.getElementById('dori-send-button');
    }
  
    // Header Elements
    get chatHeader() {
      return document.getElementById('dori-chat-header');
    }
  
    get closeButton() {
      return document.getElementById('dori-close-chat');
    }
  
    // Popup Message
    get popupMessage() {
      return document.querySelector('.dori-popup-message');
    }
  
    get closePopupButton() {
      return document.getElementById('dori-close-popup-message');
    }
  
    // Product Related Elements
    get productHeader() {
      return document.getElementById('dori-chat-header-new');
    }
  
    get closeProductHeader() {
      return document.getElementById('dori-close-chat-header');
    }
  
    // Footer
    get poweredBy() {
      return document.getElementById('dori-powered-by');
    }
  
    // Helper Methods
    getAllProductCards() {
      return document.querySelectorAll('.product-card');
    }
  
    getSuggestedReplies() {
      return document.querySelectorAll('.suggested-reply');
    }
  
    // Error Message
    get errorMessage() {
      return document.querySelector('.dori-error-message');
    }
  
    // Utility Methods
    isElementVisible(elementId) {
      const element = document.getElementById(elementId);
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