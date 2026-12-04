export function createTemplateLoader(url) {
  const $ = window.jQuery;
  let pending;
  return function loadTemplates() {
    if (!pending) {
      pending = (async () => {
        const markup = await $.ajax({ url: url.href, dataType: "html" });
        const $templates = $($.parseHTML(markup)).filter("template");
        return function cloneTemplate(id) {
          const $template = $templates.filter("#" + id);
          const $content = $($template.prop("content")).children();
          if (!$content.length) throw new Error("Missing template: " + id);
          // Import into the page document before jQuery moves any nested elements.
          return $($content.get().map((node) => document.importNode(node, true)));
        };
      })().catch((error) => {
        pending = null;
        throw error;
      });
    }
    return pending;
  };
}
