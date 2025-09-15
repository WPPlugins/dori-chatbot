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
    showLess: "Show Less",
    showSimilarProductsTo: "Show similar products to {name}",
    showSimilarProductCommand: "Show similar product to {id}",
    showMoreResults: "Show more of current results",
    paymentRequired: "Hi 😊<br>This business's Dori AI assistant is currently inactive because their subscription has ended.<br>If you have any questions, please contact them directly.<br>We hope to be back with you soon!",
    rateLimitError: "You have exceeded the rate limit. Please wait at least 24 hours before trying again."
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
    showLess: "کمتر",
    showSimilarProductsTo: "باز داری مشابه {name}",
    showSimilarProductCommand: "باز داری مشابه {id}",
    showMoreResults: "بازم داری؟",
    paymentRequired: "سلام 😊<br>هوش مصنوعیِ موریِ این کسب و کار فعلاً غیرفعاله چون اشتراک‌شون تموم شده.<br>اگه سوالی دارین، لطفاً مستقیماً باشون تماس بگیرین.",
    rateLimitError: "شما بیش از حد مجاز درخواست ارسال کرده‌اید. لطفاً حداقل ۲۴ ساعت صبر کنید و دوباره تلاش کنید."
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