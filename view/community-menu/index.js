import { createTemplateLoader } from "../load-templates.js";

const loadTemplates = createTemplateLoader(new URL("./template.html", import.meta.url));

export function createCommunityMenu({ $container, $search, $clearButton, onSelect }) {
  const $ = window.jQuery;
  let communities = [];
  let active = 0;
  let revision = 0;

  function select(id) {
    active = id;
    $container.find("[data-board-id]").each(function () {
      const $button = $(this);
      const selected = Number($button.attr("data-board-id")) === active;
      $button
        .toggleClass("bg-[#22282a] text-white", selected)
        .toggleClass("text-[#cbd5d9]", !selected)
        .attr("aria-current", selected ? "true" : null);
    });
  }

  function showMessage(message) {
    $container.empty().append(
      $("<p>").addClass("px-3 py-4 text-center text-xs text-[#8ea0a9]").text(message),
    );
  }

  async function render() {
    const renderId = ++revision;
    const query = String($search.val() || "").trim().toLowerCase();
    $clearButton.toggleClass("hidden", !query);

    const boardList = query
      ? communities.filter((community) => String(community.title || "").toLowerCase().includes(query))
      : [{ id: 0, title: "전체", is_secret: false }, ...communities];

    if (!boardList.length) {
      showMessage("일치하는 게시판이 없습니다.");
      return;
    }

    try {
      const cloneTemplate = await loadTemplates();
      if (renderId !== revision) return;
      const entries = [];
      for (const community of boardList) {
        const $entry = cloneTemplate("boardItemTemplate");
        $entry.find("[data-title]").text(community.title || "");
        if (community.is_secret) $entry.find("[data-secret]").removeClass("hidden");
        $entry.attr("data-board-id", community.id);
        entries.push($entry.get(0));
      }
      $container.empty().append(entries);
      select(active);
    } catch (error) {
      if (renderId !== revision) return;
      showMessage("게시판 메뉴를 불러오지 못했습니다.");
      console.error(error);
    }
  }

  $container.on("click", "[data-board-id]", function () {
    onSelect(Number($(this).attr("data-board-id")));
  });
  $search.on("input", render);
  $clearButton.on("click", function () {
    $search.val("").trigger("focus");
    render();
  });

  return {
    select,
    update(rows, id) {
      communities = rows;
      active = id;
      return render();
    },
  };
}
