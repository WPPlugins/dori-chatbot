// Common Sentry initialization logic
function initializeSentry() {
  Sentry.init({
    dsn: "https://0a4a8f2e7d5218cbc7c850d400ad3cba@sentry.hamravesh.com/7582",
    integrations: [new Sentry.BrowserTracing()],
    tracesSampleRate: 0.05,
    sampleRate: 0.1,
    beforeSend(event) {
      console.log('beforeSend', event);
      const isWidgetError = event.exception?.values?.some(exception => {
        const stacktrace = exception?.stacktrace?.frames || [];
        return stacktrace.some(
          (frame) =>
            frame.filename?.includes("dori-chat-widget") ||
            frame.filename?.includes("dori-chatbot")
        );
      });
      console.log('isWidgetError', isWidgetError);
      return isWidgetError ? event : null;
    },
  });
}
// Add Sentry initialization at the start of the IIFE
export async function initSentry(src) {
  return new Promise((resolve, reject) => {
    // Check if Sentry is already available (e.g., bundled with webpack)
    if (typeof Sentry !== "undefined" && Sentry.init) {
      console.log("Sentry is already available.");
      initializeSentry();
      resolve();
      return;
    }

    // If no src provided and Sentry is not available, reject
    if (!src) {
      const error = new Error("No Sentry source provided and Sentry is not available");
      reject(error);
      return;
    }

    const script = document.createElement("script");
    script.src = src;
    script.crossOrigin = "anonymous";

    // Add timeout to prevent hanging
    const timeout = setTimeout(() => {
      const error = new Error(`Timeout loading Sentry from ${src} after 10 seconds`);
      error.name = "SentryScriptTimeoutError";
      error.scriptSrc = src;
      
      console.error("Failed to load Sentry - timeout:", error);
      reject(error);
    }, 10000); // 10 second timeout

    script.onload = () => {
      clearTimeout(timeout);
      initializeSentry();
      resolve(); // Resolve the promise when Sentry is initialized
    };

    script.onerror = (event) => {
      clearTimeout(timeout);
      
      // Create a proper Error object for Sentry logging
      const error = new Error(`Failed to load Sentry from ${src}`);
      error.name = "SentryScriptLoadError";
      error.scriptSrc = src;
      error.originalEvent = event;
      
      console.error("Failed to load Sentry:", error);
      
      // Note: We can't use Sentry.captureException here since Sentry isn't loaded yet
      // But we can log the error details for debugging
      console.error("Sentry load error details:", {
        scriptSrc: src,
        eventType: event.type,
        eventTarget: event.target?.tagName || "unknown",
      });
      
      reject(error);
    };

    document.head.appendChild(script);
  });
}
