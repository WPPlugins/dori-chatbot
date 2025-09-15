import { state } from "../state/state.js";
import { urls } from "../utils/urls.js";
import { addUTMToChatWidgetUrl } from "../utils/utm.js";
import { createReplyComponent } from "./replyComponent.js";
import { getLanguageConfig } from "../utils/i18n.js";

// Helper functions
function formatPrice(price, currency, isRTL) {
  const formattedPrice = Number(price)
    .toFixed(0)
    .replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  return isRTL ? `${formattedPrice} ${currency}` : `${currency} ${formattedPrice}`;
}

function createProductCard(product, index, botData) {
  // Get language configuration based on country
  const langConfig = getLanguageConfig(botData.country);
  const translations = langConfig.translations;
  
  // Check if description needs truncation (assuming more than 100 characters needs truncation)
  const needsTruncation = product.description.length > 100;
  const truncatedDescription = needsTruncation ? product.description.substring(0, 100) : product.description;
  
  return `
    <div class="product-card" data-product-index='${index}' style="border: 1px solid var(--dori-product-border); background: var(--dori-product-bg); border-radius: 8px; box-shadow: rgba(60, 64, 67, 0.3) 0px 1px 2px 0px, rgba(60, 64, 67, 0.15) 0px 1px 3px 1px; padding: 16px; display: flex; flex-direction: column;">
      <div style="position: relative; display: flex; gap: 16px;">
        <a href="${addUTMToChatWidgetUrl(product.url)}" target="_blank" rel="noopener noreferrer" style="position: relative; display: inline-block;">
          <img src="${product.image}" alt="${product.name}" style="object-fit: cover; width: 60px; height: 60px; border-radius: 8px;">
          <svg style="position: absolute; top: 2px; right: 2px; background-color: var(--dori-primary-color); color: white; padding: 2px; border-radius: 3px;" width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <g id="Interface / External_Link">
              <path id="Vector" d="M10.0002 5H8.2002C7.08009 5 6.51962 5 6.0918 5.21799C5.71547 5.40973 5.40973 5.71547 5.21799 6.0918C5 6.51962 5 7.08009 5 8.2002V15.8002C5 16.9203 5 17.4801 5.21799 17.9079C5.40973 18.2842 5.71547 18.5905 6.0918 18.7822C6.5192 19 7.07899 19 8.19691 19H15.8031C16.921 19 17.48 19 17.9074 18.7822C18.2837 18.5905 18.5905 18.2839 18.7822 17.9076C19 17.4802 19 16.921 19 15.8031V14M20 9V4M20 4H15M20 4L13 11" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
          </svg>
        </a>

        <div style="display: flex; flex-direction: column; justify-content: space-between; gap: 8px; flex-grow: 1;">
          <div style="font-size: 16px; font-weight: 600; color: var(--dori-text-color); overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; direction: ${botData.texts.isRTL ? "rtl" : "ltr"}">${product.name}</div>
          <div style="font-size: 14px; color: var(--dori-primary-color); direction: ${botData.texts.isRTL ? "rtl" : "ltr"}">
            ${formatPrice(product.price, botData.currency, botData.texts.isRTL)}
          </div>
        </div>
      </div>

      <div style="margin-top: 8px;">
        <div class="product-description" style="font-size: 14px; color: var(--dori-text-color); direction: ${botData.texts.isRTL ? "rtl" : "ltr"}">
          ${needsTruncation 
            ? truncatedDescription + '... <span class="expand-description-btn" style="color: var(--dori-primary-color); cursor: pointer; text-decoration: underline; font-size: 12px;">' + (translations.showMore || 'Show more') + '</span>'
            : product.description}
        </div>
      </div>

      <div style="display: flex; gap: 8px; margin-top: 16px; justify-content: center;">
        <button id="ask-about-this" data-id='${product.id}' style="background: transparent; color: var(--dori-primary-color); border: 1px solid var(--dori-primary-color); padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">${translations.askAboutThis}</button>
        <button id="view-similar" data-id='${product.id}' style="background: transparent; color: var(--dori-primary-color); border: 1px solid var(--dori-primary-color); padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">${translations.viewSimilar}</button>
      </div>
    </div>
  `;
}

async function trackProductClick(product, botData) {
  const API_URL = botData.route + urls.searchProductLog;
  const requestBody = {
    log: {
      assistant_id: botData.assistant_id,
      thread_id: state.threadId,
      created_at: new Date().toISOString(),
      selected_item_id: product.id,
      tool_call_id: product.tool_call_id,
    },
  };

  try {
    await fetch(API_URL, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
      body: JSON.stringify(requestBody),
    });
  } catch (error) {
    console.error("Error tracking product click:", error);
  }
}

function handleExpandCollapseDescription(event, products, botData) {
  const expandBtn = event.target.closest('.expand-description-btn');
  if (expandBtn) {
    const productCard = expandBtn.closest('.product-card');
    if (!productCard) return true;
    const index = productCard.getAttribute('data-product-index');
    const currentProduct = products[index];
    const descriptionElement = productCard.querySelector('.product-description');
    if (!descriptionElement) {
      console.warn('Description element not found');
      return true;
    }
    const translations = getLanguageConfig(botData.country).translations;
    if (descriptionElement.textContent.includes('...')) {
      // Expand the description
      descriptionElement.textContent = currentProduct.description;
      expandBtn.textContent = translations.showLess || 'Show less';
    } else {
      // Collapse the description
      const truncatedDescription = currentProduct.description.length > 100 
        ? currentProduct.description.substring(0, 100) + '...' 
        : currentProduct.description;
      descriptionElement.textContent = truncatedDescription;
      expandBtn.textContent = translations.showMore || 'Show more';
    }
    return true;
  }
  return false;
}

export function createProductListInHTML(products, botData, simpleCallStreamingAPI, simpleAppendMessage) {
  try {
    // Remove existing show more button
    const existingShowMoreButton = document.querySelector("#show-more-button");
    existingShowMoreButton?.remove();

    const productHTML = products.length > 0 ? `
      <div style="background: var(--dori-message-bg-bot); padding: 16px; border-top: 1px solid var(--dori-product-border);">
        <div id="product-list" style="display: flex; flex-direction: column; gap: 16px;">
          ${products.map((product, index) => createProductCard(product, index, botData)).join("")}
          <button id="show-more-button" style="background-color: var(--dori-primary-color); color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; align-self: center;">${getLanguageConfig(botData.country).translations.showMore}</button>
        </div>
      </div>
    ` : '';


    const container = document.createElement("div");
    container.style.width = "100%";
    container.style.margin = "12px 0";
    container.innerHTML = productHTML;

    container.addEventListener("click", async (event) => {
      try {
        // Use the new handler for expand/collapse
        if (handleExpandCollapseDescription(event, products, botData)) return;

        const target = event.target;
        const productCard = target.closest(".product-card");
        if (!productCard) return;

        const index = productCard.getAttribute("data-product-index");
        const currentProduct = products[index];

        if (target.id === "view-similar") {
          const translations = getLanguageConfig(botData.country).translations;
          const message = translations.showSimilarProductsTo.replace('{name}', currentProduct.name);
          simpleAppendMessage("user", message);
          simpleCallStreamingAPI(translations.showSimilarProductCommand.replace('{id}', currentProduct.id));
        } else if (target.id === "ask-about-this") {
          state.repliedProduct = currentProduct;
          createReplyComponent(currentProduct);
        } else if (target.closest("a")) {
          await trackProductClick(currentProduct, botData);
        }
      } catch (error) {
        console.error('Error in product list click handler:', error);
      }
    });

    const showMoreButton = container.querySelector("#show-more-button");
    if (showMoreButton) {
      showMoreButton.addEventListener("click", () => {
        const translations = getLanguageConfig(botData.country).translations;
        const message = translations.showMoreResults;
        simpleAppendMessage("user", message);
        simpleCallStreamingAPI(message);
      });
    }

    return container;
  } catch (error) {
    console.error("Error generating product list:", error);
    return "";
  }
}