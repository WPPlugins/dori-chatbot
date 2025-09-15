export const markDownParser = (src) => {
  return new Promise((resolve, reject) => {
    // Check if marked is already available (e.g., bundled with webpack)
    if (typeof marked !== "undefined") {
      console.log("Marked.js is already available.");
      resolve();
      return;
    }

    // If no src provided and marked is not available, reject
    if (!src) {
      const error = new Error("No marked.js source provided and marked is not available");
      reject(error);
      return;
    }

    const markdownScript = document.createElement("script");
    markdownScript.src = src;

    // Add timeout to prevent hanging
    const timeout = setTimeout(() => {
      const error = new Error(`Timeout loading marked.js from ${src} after 10 seconds`);
      error.name = "MarkdownScriptTimeoutError";
      error.scriptSrc = src;
      
      if (window.Sentry && window.Sentry.captureException) {
        Sentry.captureException(error, {
          extra: {
            context: "Loading marked.js - timeout",
            scriptSrc: src,
            timeout: 10000,
          },
        });
      }
      reject(error);
    }, 10000); // 10 second timeout

    markdownScript.onload = () => {
      clearTimeout(timeout);
      console.log("Marked.js has been loaded.");
      resolve(); // Resolve the promise when script is loaded
    };

    markdownScript.onerror = (event) => {
      clearTimeout(timeout);
      
      // Create a proper Error object instead of passing the Event object
      const error = new Error(`Failed to load marked.js from ${src}`);
      error.name = "MarkdownScriptLoadError";
      
      // Add additional context to the error
      error.scriptSrc = src;
      error.originalEvent = event;
      
      if (window.Sentry && window.Sentry.captureException) {
        Sentry.captureException(error, {
          extra: {
            context: "Loading marked.js",
            scriptSrc: src,
            eventType: event.type,
            eventTarget: event.target?.tagName || "unknown",
          },
        });
      }
      reject(error); // Reject the promise if script fails to load
    };

    document.head.appendChild(markdownScript);
  });
};
