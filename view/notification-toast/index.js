import { createTemplateLoader } from "../load-templates.js";

const loadTemplates = createTemplateLoader(new URL("./template.html", import.meta.url));
const visibleMs = 3000;
const exitMs = 180;

export function createNotificationToasts() {
  const $ = window.jQuery;
  const $container = $("<div>", {
    class: "pointer-events-none fixed right-[max(1rem,env(safe-area-inset-right))] bottom-[max(1rem,env(safe-area-inset-bottom))] z-60 grid w-[min(24rem,calc(100%-2rem))] gap-2",
    "data-notification-toasts": "",
    "aria-live": "polite",
    "aria-relevant": "additions",
  }).appendTo("body");
  const timers = new Map();
  let revision = 0;

  return {
    async show(message) {
      if (typeof message !== "string" || !message.trim()) return;
      const currentRevision = revision;

      try {
        const cloneTemplate = await loadTemplates();
        if (currentRevision !== revision) return;
        const $toast = cloneTemplate("notificationToastTemplate");
        $toast.find("[data-toast-message]").text(message);
        $container.append($toast);

        timers.set($toast, setTimeout(() => {
          $toast.attr("data-exiting", "true");
          timers.set($toast, setTimeout(() => {
            timers.delete($toast);
            $toast.remove();
          }, exitMs));
        }, visibleMs));
      } catch (error) {
        if (currentRevision === revision) console.error("?? ???? ???? ?????.", error);
      }
    },

    clear() {
      revision++;
      for (const timer of timers.values()) clearTimeout(timer);
      timers.clear();
      $container.empty();
    },
  };
}
