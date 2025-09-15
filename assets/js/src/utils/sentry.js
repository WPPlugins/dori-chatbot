// Add Sentry initialization at the start of the IIFE
export async function initSentry(src) {
  const script = document.createElement("script");
  script.src = src;
  script.crossOrigin = "anonymous";

  script.onload = () => {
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

    window.addEventListener('error', function(event) {
      console.log('error 111111', event);
      if (
        event.filename &&
        (event.filename.includes("dori-chat-widget") ||
          event.filename.includes("dori-chatbot"))
      ) {
        Sentry.captureException(event.error, {
          extra: {
            message: event.message,
            source: event.filename,
            lineno: event.lineno,
            colno: event.colno,
          },
        });
      }
    }, true);

    window.addEventListener('unhandledrejection', function(event) {
      console.log('unhandledrejection', event);
      const stack = event.reason?.stack || '';
      if (
        stack.includes("dori-chat-widget") ||
        stack.includes("dori-chatbot")
      ) {
        Sentry.captureException(event.reason, {
          extra: {
            type: "unhandled_promise_rejection",
            promise: event.promise,
          },
        });
      }
    }, true);
  };

  script.onerror = (error) => {
    console.error("Failed to load Sentry:", error);
  };

  document.head.appendChild(script);
}
