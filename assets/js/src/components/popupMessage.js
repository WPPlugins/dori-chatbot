export const createPopupMessage = (wellcomeMessage, message) => {
  // Create popup message element
  const popupMessage = document.createElement("div");
  popupMessage.className = "dori-popup-message";
  const closePopupButton = document.createElement("button");
  closePopupButton.id = "dori-close-popup-message";
  closePopupButton.setAttribute("aria-label", "Close Popup Message");
  closePopupButton.style.color = window.innerWidth > 768 ? "#666" : "white";
  closePopupButton.innerHTML = "&times;";

  popupMessage.textContent =
    wellcomeMessage || message || "Hello! What are you looking for?";

  popupMessage.appendChild(closePopupButton);

  closePopupButton.addEventListener("click", () => {
    popupMessage.classList.remove("show");
  });

  return popupMessage;
};
