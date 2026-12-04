import { createTemplateLoader } from "../load-templates.js";

const loadTemplates = createTemplateLoader(new URL("./template.html", import.meta.url));

export function createAccountMenu({ $header, $status, $actions, onLogout }) {
  let revision = 0;

  return {
    async render(user) {
      const renderId = ++revision;
      $header.find('[data-dynamic-auth="account"], [data-dynamic-auth="logout"]').remove();
      $actions.empty();

      if (user) {
        $status.text((user.email || "로그인 회원") + (user.role ? " (" + user.role + ")" : ""));
        $actions.removeClass("grid-cols-2").addClass("grid-cols-1");
      } else {
        $status.text("비로그인 상태 · 글 읽기가 가능합니다.");
        $actions.removeClass("grid-cols-1").addClass("grid-cols-2");
      }

      if (!user && !$actions.length) return;

      try {
        const cloneTemplate = await loadTemplates();
        if (renderId !== revision) return;

        if (user) {
          const $menu = cloneTemplate("headerLoggedInTemplate");
          const email = user.email || "계정";
          const isAdmin = user.role === "admin";
          $menu.filter('[data-dynamic-auth="account"]').attr("title", email);
          $menu.find("[data-account-email]")
            .text(isAdmin ? "관리자" : email)
            .toggleClass("text-orange-600", isAdmin);
          if (isAdmin) {
            $menu.find("[data-admin-crown]").removeClass("hidden").addClass("block");
          }
          $menu.filter('[data-dynamic-auth="logout"]').on("click", onLogout);
          $header.append($menu);

          if ($actions.length) {
            $actions.append(cloneTemplate("userActionsLoggedInTemplate").on("click", onLogout));
          }
        } else {
          $actions.append(cloneTemplate("userActionsGuestTemplate"));
        }
      } catch (error) {
        if (renderId !== revision) return;
        console.error("계정 메뉴를 불러오지 못했습니다.", error);
      }
    },
  };
}
