import { createTemplateLoader } from "../load-templates.js";
import { setRelativeTime } from "../relative-time.js";
import { createNotificationToasts } from "../notification-toast/index.js";

const $ = window.jQuery;
const loadTemplates = createTemplateLoader(new URL("./template.html", import.meta.url));

export function createPersonalAlerts({ apiBaseUrl, getAuthHeaders, mountButton }) {
  var panel;
  var alertStream;
  const toasts = createNotificationToasts();

  function pauseAlertStream() {
    alertStream?.controller?.abort();
    clearTimeout(alertStream?.retry);
  }

  function stopPersonalAlertStream() {
    pauseAlertStream();
    alertStream = null;
  }

  $(window)
    .on("pagehide", pauseAlertStream)
    .on("pageshow", function (event) {
      if (event.originalEvent?.persisted && alertStream)
        connectAlertStream(alertStream);
    });

  function connectAlertStream(stream) {
    var controller = new AbortController();
    stream.controller = controller;

    function requestJson(path, headers) {
      var request = $.ajax({
        url: stream.baseUrl + path,
        headers: headers,
        dataType: "json",
      });
      var abort = function () { request.abort(); };
      controller.signal.addEventListener("abort", abort, { once: true });
      request.always(function () {
        controller.signal.removeEventListener("abort", abort);
      });
      if (controller.signal.aborted) abort();
      return request;
    }

    async function listen() {
      var headers = stream.getAuthHeaders();
      if (!headers.Authorization || controller.signal.aborted) return;

      try {
        var { body: connection } = await requestJson("/event", headers);
        var response = await fetch(connection.url, {
          headers: { Authorization: "Bearer " + connection.ticket },
          signal: controller.signal,
        });
        var contentType = response.headers.get("Content-Type") || "";
        if (
          response.ok &&
          contentType.startsWith("text/event-stream") &&
          response.body
        ) {
          requestJson("/event/state", headers)
            .then(function ({ body }) {
              var id = body?.data?.latestAlertId;
              if (
                !controller.signal.aborted &&
                Number.isSafeInteger(id) &&
                id > 0
              )
                stream.showBadge(id);
            })
            .catch(function () {});

          await readAlertStream(response.body, stream);
        } else {
          await response.body?.cancel();
        }
      } catch (error) {
        if ([401, 403, 404].includes(error?.status)) return;
      }
      if (!controller.signal.aborted)
        stream.retry = setTimeout(listen, 3000);
    }

    listen();
  }

  async function readAlertStream(body, stream) {
    var reader = body.getReader();
    var decoder = new TextDecoder();
    var buffer = "";
    var eventName = "";
    var data = [];

    try {
      while (true) {
        var { value, done } = await reader.read();
        if (done || stream !== alertStream) break;
        buffer += decoder.decode(value, { stream: true });

        var lineEnd;
        while ((lineEnd = buffer.indexOf("\n")) !== -1) {
          var line = buffer.slice(0, lineEnd).replace(/\r$/, "");
          buffer = buffer.slice(lineEnd + 1);
          if (line === "") {
            if (
              data.length &&
              (eventName === "alert.unread" ||
                eventName === "alert.created")
            ) {
              var alert = JSON.parse(data.join("\n"));
              var id =
                eventName === "alert.unread"
                  ? alert.latestAlertId
                  : alert.id;
              if (Number.isSafeInteger(id) && id > 0) {
                stream.showBadge(id);
                if (eventName === "alert.created") stream.showToast(alert);
              }
            }
            eventName = "";
            data = [];
          } else if (line.startsWith("event:")) {
            eventName = line.slice(6).trimStart();
          } else if (line.startsWith("data:")) {
            data.push(line.slice(5).replace(/^ /, ""));
          }
        }
      }
    } finally {
      reader.releaseLock();
    }
  }

  function createPanel(cloneTemplate) {
    const $dialog = cloneTemplate("personalAlertDialogTemplate").appendTo("body");
    const dialog = $dialog.get(0);
    const $scroll = $dialog.find("[data-alert-scroll]");
    const $list = $dialog.find("[data-alert-list]");
    const $status = $dialog.find("[data-alert-status]");
    const $error = $dialog.find("[data-alert-error]");
    const $retry = $dialog.find("[data-alert-retry]");
    const $filters = $dialog.find("[data-alert-filter]");
    const $markAll = $dialog.find("[data-alert-mark-all]");
    const end = $dialog.find("[data-alert-end]").get(0);
    const actions = new Map([
      ["board.comment", "내 게시글에 댓글을 남겼습니다."],
      ["comment.reply", "내 댓글에 답글을 남겼습니다."],
      ["board.like", "내 게시글을 좋아합니다."],
      ["comment.like", "내 댓글을 좋아합니다."],
    ]);
    let active;

    function positionDialog() {
      if (!active || !dialog.open) return;

      const anchor = active.$anchor.get(0).getBoundingClientRect();
      const viewport = window.visualViewport;
      const viewportLeft = viewport?.offsetLeft ?? 0;
      const viewportTop = viewport?.offsetTop ?? 0;
      const viewportWidth = viewport?.width ?? $(window).width();
      const viewportHeight = viewport?.height ?? $(window).height();
      const margin = 16;
      const top = Math.max(viewportTop + margin, anchor.bottom + 8);

      $dialog.css({
        "--alert-top": top + "px",
        "--alert-max-width": Math.max(0, viewportWidth - margin * 2) + "px",
        "--alert-max-height": Math.max(0, viewportTop + viewportHeight - top - margin) + "px",
      });

      const width = $dialog.outerWidth();
      const minLeft = viewportLeft + margin;
      const maxLeft = viewportLeft + viewportWidth - width - margin;
      const left = Math.max(minLeft, Math.min(anchor.right - width, maxLeft));
      $dialog.css("--alert-left", left + "px");
    }

    $(window).on("resize scroll", positionDialog);
    $(window.visualViewport).on("resize scroll", positionDialog);

    const observer = new IntersectionObserver((entries) => {
      if (active && entries.some((entry) => entry.isIntersecting)) loadPage(active);
    }, { root: $scroll.get(0) });

    function request(state, path, method = "GET") {
      return $.ajax({
        url: state.baseUrl + path,
        method,
        headers: getAuthHeaders(),
        dataType: "json",
      });
    }

    function updateStatus(state) {
      $status.text($list.children().length
        ? ""
        : state.filter === "unread" ? "읽지 않은 알림이 없습니다." : "받은 알림이 없습니다.");
    }

    function renderAlert(alert, state) {
      const $item = cloneTemplate("personalAlertItemTemplate");
      const $readContent = $item.find("[data-alert-content]");
      const canOpenBoard = Number.isInteger(alert.boardId) && alert.boardId > 0;
      let unread = !alert.isRead && !state.readIds.has(alert.id);
      let $content = $readContent;

      if (canOpenBoard || unread) {
        $content = $(canOpenBoard ? "<a>" : "<button>", {
          class: $readContent.attr("class"),
          "data-alert-content": "",
        }).addClass("cursor-pointer hover:bg-[#242b2f]").append($readContent.contents());
        $readContent.replaceWith($content);
      }

      if (canOpenBoard) {
        const query = new URLSearchParams({ id: alert.boardId });
        if (alert.communityId) query.set("communityId", alert.communityId);
        $content.attr("href", "board.html?" + query);
      } else if (unread) {
        $content.attr("type", "button");
      }

      const email = alert.actorEmail || "";
      $content.find("[data-alert-actor]").attr("title", email)
        .text(email);
      $content.find("[data-alert-message]").text(actions.get(alert.type) || alert.message || "새 알림이 있습니다.");
      $content.find("[data-alert-preview]").text(alert.preview || "").prop("hidden", !alert.preview);
      setRelativeTime($content.find("time").text(alert.createdAt || "").get(0), alert.createdAt);
      const $indicator = $content.find("[data-alert-indicator]").prop("hidden", !unread);
      $item.attr("data-unread", String(unread));

      if (unread) {
        $content.on("click", async function (event) {
          if (!unread) return;
          const followNow = canOpenBoard && (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey);
          if (!followNow) event.preventDefault();
          if ($content.attr("aria-disabled")) return;

          $content.attr("aria-disabled", "true");
          $error.empty();
          try {
            await request(state, "/event/read?id=" + alert.id, "PATCH");
            state.readIds.add(alert.id);
            state.refreshBadge();
            unread = false;

            if (active === state && dialog.open) {
              const hadFocus = $content.is(":focus");
              if (state.filter === "unread") {
                $item.remove();
                if (hadFocus) $filters.filter('[aria-pressed="true"]').trigger("focus");
                updateStatus(state);
              } else {
                $item.attr("data-unread", "false");
                $indicator.prop("hidden", true);
                if (!canOpenBoard) {
                  $content.replaceWith($readContent.append($content.contents()));
                  if (hadFocus) $readContent.attr("tabindex", -1).trigger("focus");
                }
              }
            }
          } catch {
            if (active === state) $error.text("알림을 읽음 처리하지 못했습니다. 다시 눌러 주세요.");
          } finally {
            $content.removeAttr("aria-disabled");
          }

          if (canOpenBoard && !followNow && active === state && dialog.open) {
            window.location.assign($content.attr("href"));
          }
        });
      }
      return $item;
    }

    async function loadPage(state) {
      if (state.pageRequest || !state.hasMore || !dialog.open) return;
      observer.unobserve(end);
      $retry.prop("hidden", true);


      const unreadOnly = state.filter === "unread";
      const query = new URLSearchParams({ limit: "5" });
      if (state.cursor !== null) query.set("cursor", state.cursor);
      const pageRequest = request(state, unreadOnly ? "/event/read" : "/event/alerts?" + query);
      state.pageRequest = pageRequest;

      try {
        const { body } = await pageRequest;
        if (active !== state || state.pageRequest !== pageRequest) return;
        const alerts = unreadOnly ? body : body.alerts;
        for (const alert of alerts) {
          if (unreadOnly && state.readIds.has(alert.id)) continue;
          $list.append(renderAlert(alert, state));
        }
        state.cursor = unreadOnly ? null : body.nextCursor;
        state.hasMore = state.cursor !== null;
        updateStatus(state);
        if (state.hasMore) observer.observe(end);
      } catch {
        if (active !== state || state.pageRequest !== pageRequest) return;
        $status.text("알림을 불러오지 못했습니다.");
        $retry.prop("hidden", false);
      } finally {
        if (state.pageRequest === pageRequest) state.pageRequest = null;
      }
    }

    function abortPage(state) {
      const pageRequest = state?.pageRequest;
      if (state) state.pageRequest = null;
      pageRequest?.abort();
      observer.disconnect();
    }

    function showFilter(state, filter) {
      abortPage(state);
      state.filter = filter;
      state.cursor = null;
      state.hasMore = true;
      $filters.each(function () {
        const $filter = $(this);
        $filter.attr("aria-pressed", String($filter.attr("data-alert-filter") === filter));
      });
      $list.empty();
      $scroll.scrollTop(0);
      loadPage(state);
    }

    $filters.on("click", function () {
      const filter = $(this).attr("data-alert-filter");
      if (active && active.filter !== filter) {
        $error.empty();
        showFilter(active, filter);
      }
    });

    $markAll.on("click", async function () {
      const state = active;
      if (!state || $markAll.prop("disabled")) return;
      $markAll.prop("disabled", true);
      $error.empty();

      try {
        const { body } = await request(state, "/event/read/all", "PATCH");
        state.acknowledgeAlerts(body.throughId);
        if (active === state) showFilter(state, state.filter);
      } catch {
        if (active === state) $error.text("모두 읽음 처리하지 못했습니다.");
      } finally {
        if (active === state) $markAll.prop("disabled", false);
      }
    });

    $retry.on("click", function () {
      if (active) loadPage(active);
    });

    function clear() {
      abortPage(active);
      active = null;
    }

    $dialog.on("click", function (event) {
      if (event.target === dialog) dialog.close();
    }).on("close", function () {
      if (!dialog.open) clear();
    });

    return {
      close() {
        clear();
        if (dialog.open) dialog.close();
      },
      open($anchor, baseUrl, acknowledgeAlerts, refreshBadge) {
        if (dialog.open) return;
        clear();
        active = { $anchor, baseUrl, acknowledgeAlerts, refreshBadge, readIds: new Set() };
        $markAll.prop("disabled", false);
        $error.empty();
        dialog.showModal();
        positionDialog();
        showFilter(active, "all");
      },
    };
  }

  function createButton(baseUrl, cloneTemplate) {
    var readThroughId = 0;
    var newestBadgeId = 0;
    let badgeRevision = 0;
    const toastedIds = new Set();
    var $button = cloneTemplate("personalAlertButtonTemplate");
    var $badge = $button.find("[data-alert-badge]");

    function setBadge(visible) {
      $badge.prop("hidden", !visible);
      $button.attr(
        "aria-label",
        visible ? "내 알림, 새 알림 있음" : "내 알림",
      );
    }

    function acknowledgeAlerts(id) {
      if (alertStream !== stream) return;
      badgeRevision++;
      if (id !== null) readThroughId = Math.max(readThroughId, id);
      if (newestBadgeId <= readThroughId) setBadge(false);
    }

    async function refreshBadge() {
      if (alertStream !== stream) return;
      const revision = ++badgeRevision;
      try {
        const { body } = await $.ajax({
          url: baseUrl + "/event/state",
          headers: getAuthHeaders(),
          dataType: "json",
        });
        if (alertStream !== stream || revision !== badgeRevision) return;
        newestBadgeId = body?.data?.latestAlertId ?? 0;
        setBadge(newestBadgeId > readThroughId);
      } catch {
        // Keep the current badge until the next successful synchronization.
      }
    }

    $button.on("click", function () {
      panel ??= createPanel(cloneTemplate);
      panel.open($button, baseUrl, acknowledgeAlerts, refreshBadge);
    });

    stopPersonalAlertStream();
    const stream = {
      baseUrl: baseUrl,
      getAuthHeaders: getAuthHeaders,
      showBadge: function (id) {
        if (id <= readThroughId || id <= newestBadgeId) return;
        badgeRevision++;
        newestBadgeId = id;
        setBadge(true);
      },
      showToast({ id, message }) {
        if (toastedIds.has(id)) return;
        toastedIds.add(id);
        if (toastedIds.size > 100) toastedIds.delete(toastedIds.values().next().value);
        toasts.show(message);
      },
    };
    alertStream = stream;
    connectAlertStream(stream);
    return $button;
  }

  let revision = 0;
  let $button;

  return {
    async render(signedIn) {
      const renderId = ++revision;
      stopPersonalAlertStream();
      toasts.clear();
      panel?.close();
      $button?.remove();
      $button = null;
      if (!signedIn) return;

      try {
        const cloneTemplate = await loadTemplates();
        if (renderId !== revision) return;
        $button = createButton(apiBaseUrl, cloneTemplate);
        mountButton($button);
      } catch (error) {
        if (renderId === revision) console.error("개인 알림을 불러오지 못했습니다.", error);
      }
    },
  };
}
