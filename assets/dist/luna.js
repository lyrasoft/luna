import { useHttpClient, addGlobalValidator, __, prepareAlpine, useMacro, useUnicorn } from "@windwalker-io/unicorn-next";
import AOS from "aos";
import "./chunks/usePageBuilderUtilities.js";
async function useAccountCheck() {
  const { get } = await useHttpClient();
  await addGlobalValidator("account_check", async (account, input, options) => {
    const field = options.field || "username";
    const res = await get(
      "@account_check",
      { params: { field, value: account } }
    );
    if (res.data.data.exists) {
      return res.data.data.message || __("luna.message.user.account.exists");
    }
    return "";
  });
}
function useAOS(options = {}) {
  import("aos/dist/aos.css");
  AOS.init(options);
}
function useCaptcha() {
  return import("./chunks/captcha.js");
}
async function useLangDropdown() {
  await prepareAlpine(async (Alpine) => {
    const bs = await import("bootstrap");
    const Menu = "Dropdown" in bs ? bs.Dropdown : bs.Menu;
    Alpine.data("LangDropdown", (options) => ({
      options,
      dropdown: null,
      items: [],
      loaded: false,
      init() {
        this.dropdown = Menu.getOrCreateInstance(
          // @ts-ignore
          this.$el,
          {
            autoClose: true
          }
        );
      },
      async buttonClicked(e) {
        if (this.loaded) {
          return;
        }
        const options2 = this.options;
        const { get } = await useHttpClient();
        let res = await get(
          options2.ajaxUrl,
          {
            params: {
              id: options2.id,
              type: options2.type,
              table: options2.table,
              idName: options2.idName,
              langField: options2.langField,
              routeName: options2.routeName
            }
          }
        );
        this.items = res.data.data;
        this.loaded = true;
      }
    }));
  });
}
function useLocaleSwitch() {
  return import("./chunks/locale-switch.js");
}
function useSrp() {
  return import("./chunks/srp.js");
}
async function usePageBuilder(rootContainer = "page-builder-app") {
  import("./chunks/page-builder.js");
}
function createLuna() {
  return {
    install(app) {
      const $luna = {
        useAccountCheck,
        useCaptcha,
        useLangDropdown,
        useLocaleSwitch,
        useAOS
      };
      useMacro("$luna", $luna, { skipExisting: true });
    }
  };
}
function useLuna() {
  const u = useUnicorn();
  u.use(createLuna());
}
export {
  createLuna,
  useAOS,
  useAccountCheck,
  useCaptcha,
  useLangDropdown,
  useLocaleSwitch,
  useLuna,
  usePageBuilder,
  useSrp
};
//# sourceMappingURL=luna.js.map
