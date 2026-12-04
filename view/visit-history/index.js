import { createTemplateLoader } from "../load-templates.js";

const loadTemplates = createTemplateLoader(new URL("./template.html", import.meta.url));
const storagePrefix = "community.visitHistory.";
const maxItems = 10;
const defaultColor = "#222a2e";

export function createVisitHistory({ $container, $sidebar, $sidebarEmpty, $clearButton, getUser }) {
  const $ = window.jQuery;
  let revision = 0;

  function storageKey() {
    const user = getUser();
    if (user?.id != null) return storagePrefix + String(user.id);
    if (user?.email) return storagePrefix + ".email:" + String(user.email).toLowerCase();
    return storagePrefix + ".guest";
  }

  function read() {
    try {
      const rows = JSON.parse(localStorage.getItem(storageKey()));
      return Array.isArray(rows) ? rows : [];
    } catch {
      return [];
    }
  }

  async function render() {
    const renderId = ++revision;
    const rows = read();
    $container.empty();
    $sidebar.empty();
    $clearButton.toggleClass("hidden", !rows.length);
    $sidebarEmpty.prop("hidden", rows.length > 0);

    try {
      const cloneTemplate = await loadTemplates();
      if (renderId !== revision) return;
      if (!rows.length) {
        $container.append(cloneTemplate("historyEmptyTemplate").text("아직 방문한 게시글이 없습니다."));
        return;
      }

      rows.forEach((item, index) => {
        const params = new URLSearchParams({ id: Number(item?.id || 0) });
        const communityId = Number(item?.communityId || 0);
        if (communityId) params.set("communityId", communityId);
        const href = "board.html?" + params;
        const community = item?.community || "일반";
        const title = item?.title || "제목 없음";
        const $card = cloneTemplate("historyCardTemplate");
        $card.find("[data-history-link]").attr("href", href);
        $card.find("[data-history-community]").text(community).css("background-color", item?.communityColor || defaultColor);
        $card.find("[data-history-author]").text(item?.author || "익명");
        $card.find("[data-history-title]").text(title);
        $card.find("[data-history-summary]").text(item?.summary || "본문 내용 없음");
        $container.append($card);

        if (index < 5) {
          const $link = $("<a>", {
            href,
            class: "flex min-h-11 min-w-0 items-center gap-2 rounded-lg px-3 hover:bg-mist-800",
          });
          $link.append(
            $("<span>", { class: "w-20 shrink-0 truncate text-xs text-[#9baab1]", text: community }),
            $("<span>", { class: "min-w-0 truncate text-sm font-bold text-white", text: title }),
          );
          $sidebar.append($("<li>").append($link));
        }
      });
    } catch (error) {
      if (renderId !== revision) return;
      $container.text("최근 본 게시글을 불러오지 못했습니다.");
      console.error(error);
    }
  }

  function record(post, communityId, color) {
    if (!post?.id) return;
    const summary = String(post.content || "").replace(/\s+/g, " ").trim();
    const entry = {
      id: Number(post.id),
      communityId: Number(communityId || 0),
      community: post.community_type || "일반",
      communityColor: color || defaultColor,
      title: post.title || "제목 없음",
      author: post.email || (post.userId ? "회원 #" + post.userId : "익명"),
      summary: summary.length > 60 ? summary.slice(0, 60) + "..." : summary || "본문 내용 없음",
      visitedAt: Date.now(),
    };
    const rows = read().filter((item) => Number(item?.id) !== entry.id);
    rows.unshift(entry);
    try {
      localStorage.setItem(storageKey(), JSON.stringify(rows.slice(0, maxItems)));
    } catch (error) {
      console.warn("최근 본 게시글을 저장하지 못했습니다.", error);
    }
    render();
  }

  $clearButton.on("click", function () {
    try {
      localStorage.removeItem(storageKey());
    } catch (error) {
      console.warn("최근 본 게시글을 삭제하지 못했습니다.", error);
    }
    render();
  });

  return { render, record };
}
