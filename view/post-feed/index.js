import { createTemplateLoader } from "../load-templates.js";

const loadTemplates = createTemplateLoader(new URL("./template.html", import.meta.url));

function resolveImageUrl(path, apiBaseUrl) {
  if (/^(https?:\/\/|data:|blob:)/i.test(path)) return path;
  const baseUrl = apiBaseUrl.replace(/\/index\.php\/?$/i, "").replace(/\/+$/, "");
  const filePath = String(path).replace(/^\/+/, "");
  return baseUrl ? baseUrl + "/" + filePath : filePath;
}

export function createPostFeed({
  $container, $status, $end, apiBaseUrl, getAuthHeaders, getUser, getCommunities,
  onCommunities, onVisit, onPasswordCancel, setRelativeTime,
}) {
  const $ = window.jQuery;
  const end = $end.get(0);
  const postIds = new Set();
  let query;
  let nextCursor = null;
  let activeRequest = null;

  const observer = new IntersectionObserver((entries) => {
    if (!activeRequest && nextCursor !== null && entries.some((entry) => entry.isIntersecting)) {
      loadPage(query, true);
    }
  }, { rootMargin: "0px 0px 240px 0px" });

  function renderPosts(posts, append, communityId, cloneTemplate) {
    if (!append) postIds.clear();
    if (!posts.length && !append) {
      $container.text("등록된 게시글이 없습니다.");
      return;
    }

    const communities = getCommunities();
    const cards = [];
    for (const post of posts) {
      if (postIds.has(post.id)) continue;
      postIds.add(post.id);
      const $card = cloneTemplate("postTemplate");
      const community = communities.find((item) => item.title === post.community_type);
      const targetCommunityId = community ? community.id : communityId;
      const color = post.colorCode || community?.color_code || "#273033";
      const isSecret = Boolean(post.isSecret || community?.is_secret);

      $card.find("[data-category]").text(post.community_type || "일반").css("background-color", color);
      if (isSecret) $card.find("[data-secret]").removeClass("hidden");
      setRelativeTime($card.find("[data-date]").get(0), post.createdAt);

      const params = new URLSearchParams({ id: post.id, communityId: targetCommunityId });
      $card.find("[data-link]").attr("href", "board.html?" + params).on("click", function (event) {
        if (isSecret && !getUser()) {
          event.preventDefault();
          alert("로그인 해주세요.");
          return;
        }
        onVisit(post, targetCommunityId, color);
      });

      $card.find("[data-title]").text(post.title || "");
      $card.find("[data-excerpt]").text(post.content || "");

      const $image = $card.find("[data-image]");
      const path = Array.isArray(post.images) ? post.images[0] : null;
      if (post.isMasked || !path) {
        $image.remove();
      } else {
        const resolvedImageUrl = resolveImageUrl(path, apiBaseUrl);
        $image.one("error", function () {
          console.warn("[게시글 이미지 로드 실패]", { postId: post.id, rawImage: path, resolvedImageUrl });
          $(this).remove();
        }).attr("src", resolvedImageUrl);
      }

      $card.find("[data-votes]").text("좋아요 " + Number(post.likeCount || 0));
      $card.find("[data-comments]").text("댓글 " + Number(post.commentCount || 0));
      $card.find("[data-author]").text(post.email || (post.userId ? "회원 #" + post.userId : ""));
      cards.push($card.get(0));
    }

    if (!append) $container.empty();
    $container.append(cards);
  }

  async function loadPage(filters, append, overridePassword) {
    observer.unobserve(end);
    $status.text("");
    $container.attr("aria-busy", "true");

    const { communityId, sort, search } = filters;
    const storageKey = "community.password." + communityId;
    const password = overridePassword ?? sessionStorage.getItem(storageKey);
    const headers = getAuthHeaders();
    if (password !== null) headers["Comunity-Password"] = password;

    const params = new URLSearchParams({ communityId });
    if (sort !== "latest") params.set("sort", sort);
    if (search) params.set("search", search);
    if (append) params.set("cursor", nextCursor);

    const request = $.ajax({
      url: apiBaseUrl + "/boards?" + params,
      type: "GET",
      headers,
      dataType: "json",
    });
    activeRequest = request;
    let loaded = false;
    let retryPassword;

    try {
      const response = await request;
      if (activeRequest !== request) return;
      if (overridePassword != null) sessionStorage.setItem(storageKey, overridePassword);
      const body = response?.body || {};
      if (!append && Array.isArray(body.community)) onCommunities(body.community);

      const cloneTemplate = await loadTemplates();
      if (activeRequest !== request) return;
      renderPosts(Array.isArray(body.boards) ? body.boards : [], append, communityId, cloneTemplate);
      nextCursor = body.nextCursor ?? null;
      loaded = true;
    } catch (error) {
      if (activeRequest !== request || error?.statusText === "abort") return;
      const statusCode = Number(error?.status || 0);
      const passwordRequired = getUser()?.role !== "admin" &&
        (statusCode === 403 || (overridePassword !== undefined && statusCode === 0 && !(error instanceof Error)));
      if (passwordRequired) {
        sessionStorage.removeItem(storageKey);
        retryPassword = prompt(overridePassword === undefined
          ? "비밀 게시판 비밀번호를 입력하세요."
          : "비밀번호가 틀렸습니다. 다시 입력하세요.");
        if (retryPassword === null) onPasswordCancel();
      } else {
        if (!append) $container.empty();
        $status.text("게시글을 불러오지 못했습니다.");
        if (error instanceof Error) console.error(error);
      }
    } finally {
      if (activeRequest === request) {
        activeRequest = null;
        $container.removeAttr("aria-busy");
        if (loaded && nextCursor !== null) observer.observe(end);
      }
    }

    if (query === filters && retryPassword != null) {
      return loadPage(filters, append, retryPassword);
    }
  }

  return {
    load(filters) {
      activeRequest?.abort();
      query = filters;
      nextCursor = null;
      return loadPage(filters, false);
    },
  };
}
