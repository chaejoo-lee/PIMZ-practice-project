import { createTemplateLoader } from "../load-templates.js";

const loadTemplates = createTemplateLoader(new URL("./template.html", import.meta.url));
const siteCommunityId = 1;

export function createNotices({ $trigger, apiBaseUrl, getAuthHeaders, communityId }) {
  const $ = window.jQuery;
  let active = communityId;
  let panel;
  let opening = false;
  let $loadError;
  let count = null;
  let countRequests = null;
  const $buttonCount = $trigger.find("[data-notice-count]");

  function requestNotices(params) {
    const headers = getAuthHeaders();
    const password = sessionStorage.getItem("community.password." + params.get("communityId"));
    if (password !== null) headers["Comunity-Password"] = password;

    return $.ajax({
      url: apiBaseUrl + "/boards/notices?" + params,
      type: "GET",
      headers,
      dataType: "json",
      cache: false,
    });
  }

  function hasCommunityNotices() {
    return active > 0 && active !== siteCommunityId;
  }

  function showCount(total) {
    count = total;
    const label = total === null ? "" : total + "개";
    $buttonCount.text(label).prop("hidden", total === null);
    panel?.setCount(label);
  }

  function clearCount() {
    const requests = countRequests;
    countRequests = null;
    requests?.forEach((request) => request.abort());
    showCount(null);
  }

  async function refreshCount() {
    countRequests?.forEach((request) => request.abort());
    const ids = hasCommunityNotices() ? [siteCommunityId, active] : [siteCommunityId];
    const requests = ids.map((id) => requestNotices(new URLSearchParams({ communityId: id, countOnly: "1" })));
    countRequests = requests;

    try {
      const responses = await Promise.all(requests);
      if (countRequests !== requests) return;
      const totals = responses.map((response) => response.body?.totalCount);
      if (!totals.every((total) => Number.isSafeInteger(total) && total >= 0)) {
        showCount(null);
        return;
      }
      showCount(totals.reduce((sum, total) => sum + total, 0));
    } catch {
      if (countRequests === requests) showCount(null);
    } finally {
      if (countRequests === requests) countRequests = null;
    }
  }

  function mount(cloneTemplate) {
    const $dialog = cloneTemplate("noticeDialogTemplate").appendTo("body");
    const dialog = $dialog.get(0);
    const $community = $dialog.find("#communityNotices");
    const $dialogCount = $dialog.find("[data-notice-count]");
    const communityEnd = $community.find("#communityNoticesEnd").get(0);
    const site = createList($dialog.find("#siteNotices"), siteCommunityId);
    let community = createList($community, active);
    const observer = new IntersectionObserver((entries) => {
      if (dialog.open && community.nextCursor !== null && entries.some((entry) => entry.isIntersecting)) {
        loadPage(community);
      }
    }, { root: $dialog.find("#noticeList").get(0) });

    function createList($section, id) {
      return {
        id,
        $items: $section.find("[data-notice-items]"),
        $status: $section.find("[data-notice-status]"),
        request: null,
        loaded: false,
        nextCursor: null,
      };
    }

    function clear(list) {
      list.request?.abort();
      list.request = null;
      list.nextCursor = null;
      list.loaded = false;
      list.$items.empty();
      list.$status.empty();
    }

    function observe() {
      if (dialog.open && community.nextCursor !== null) observer.observe(communityEnd);
    }

    async function loadPage(list) {
      if (list.request) return;
      const isCommunity = list !== site;
      if (isCommunity) observer.unobserve(communityEnd);
      list.$status.text("공지를 불러오는 중입니다.");

      const params = new URLSearchParams({ communityId: list.id, limit: isCommunity ? 5 : 3 });
      if (list.nextCursor !== null) params.set("cursor", list.nextCursor);
      const request = requestNotices(params);
      list.request = request;
      try {
        const { body } = await request;
        if (list.request !== request) return;
        for (const notice of body.notices) {
          const $item = cloneTemplate("noticeItemTemplate");
          const link = new URLSearchParams({ id: notice.id, communityId: list.id });
          $item.attr("href", "board.html?" + link);
          $item.find("[data-notice-title]").text(notice.title);
          $item.find("[data-notice-content]").text(notice.content);
          list.$items.append($item);
        }
        list.$status.text(!list.loaded && !body.notices.length ? "등록된 공지가 없습니다." : "");
        list.loaded = true;
        list.nextCursor = isCommunity ? (body.nextCursor ?? null) : null;
        if (isCommunity) observe();
      } catch (error) {
        if (list.request === request && error?.statusText !== "abort") {
          list.$status.text("공지를 불러오지 못했습니다.");
        }
      } finally {
        if (list.request === request) list.request = null;
      }
    }

    function refresh() {
      if (!site.loaded) loadPage(site);
      if (hasCommunityNotices()) {
        if (!community.loaded) loadPage(community);
        else observe();
      }
    }

    $dialog.on("click", (event) => {
      if (event.target === dialog) dialog.close();
    });
    $dialog.on("close", () => observer.unobserve(communityEnd));
    $community.prop("hidden", !hasCommunityNotices());

    return {
      setCount(label) {
        $dialogCount.text(label).prop("hidden", !label);
      },
      open() {
        if (!dialog.open) dialog.showModal();
        refresh();
      },
      select() {
        observer.unobserve(communityEnd);
        clear(community);
        community = createList($community, active);
        $community.prop("hidden", !hasCommunityNotices());
        if (dialog.open) refresh();
      },
      reset() {
        observer.unobserve(communityEnd);
        clear(site);
        clear(community);
        if (dialog.open) refresh();
      },
    };
  }

  $trigger.on("click", async () => {
    if (opening) return;
    opening = true;
    try {
      if (!panel) panel = mount(await loadTemplates());
      panel.setCount(count === null ? "" : count + "개");
      refreshCount();
      $loadError?.remove();
      $loadError = null;
      panel.open();
    } catch (error) {
      if (!$loadError) {
        $loadError = $("<p>", { role: "status", text: "공지를 불러오지 못했습니다." });
        $trigger.after($loadError);
      }
      console.error(error);
    } finally {
      opening = false;
    }
  });

  return {
    refreshCount,
    select(id) {
      if (active === id) return;
      active = id;
      clearCount();
      panel?.select();
    },
    reset() {
      clearCount();
      panel?.reset();
    },
  };
}
