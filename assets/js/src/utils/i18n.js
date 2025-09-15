const translations = {
  en: {
    chatWithUs: "Chat with us",
    inputPlaceholder: "Type your message...",
    buttonText: "Send",
    typing: "typing...",
    error: "Something went wrong",
    popupMessage: "How can I help you?",
    poweredBy: "Powered by",
    askAboutThis: "Ask About This",
    viewSimilar: "See similar",
    showMore: "Show More",
    showSimilarProductsTo: "Show similar products to {name}",
    showSimilarProductCommand: "Show similar product to {id}",
    showMoreResults: "Show more of current results"
  },
  fa: {
    chatWithUs: "گفتگو با ما",
    inputPlaceholder: "هر چی می‌خوای بپرس...",
    buttonText: "ارسال",
    typing: "در حال تایپ...",
    error: "یه مشکلی پیش اومد. دوباره تلاش کن.",
    popupMessage: "چطور میتونم کمکتون کنم؟",
    poweredBy: "قدرت گرفته از",
    askAboutThis: "در مورد این بپرس",
    viewSimilar: "مشابه اینو بده",
    showMore: "بیشتر",
    showSimilarProductsTo: "باز داری مشابه {name}",
    showSimilarProductCommand: "باز داری مشابه {id}",
    showMoreResults: "بازم داری؟"
  }
};

export const getLanguageConfig = (country) => {
  const isIran = country === "iran";
  return {
    isRTL: isIran,
    lang: isIran ? "fa" : "en",
    translations: translations[isIran ? "fa" : "en"]
  };
}; 