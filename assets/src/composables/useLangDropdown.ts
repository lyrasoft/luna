import { prepareAlpine, useHttpClient } from '@windwalker-io/unicorn-next';

export async function useLangDropdown() {
  await prepareAlpine(async (Alpine) => {
    const bs: any = await import('bootstrap');
    const Menu: any = 'Dropdown' in bs ? bs.Dropdown : bs.Menu;

    Alpine.data('LangDropdown', (options: any) => ({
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
        ) as any;
      },
      async buttonClicked(e: Event): Promise<any> {
        if (this.loaded) {
          return;
        }

        const options = this.options as any;

        const { get } = await useHttpClient();

        let res = await get(
          options.ajaxUrl,
          {
            params: {
              id: options.id,
              type: options.type,
              table: options.table,
              idName: options.idName,
              langField: options.langField,
              routeName: options.routeName,
            }
          }
        );

        this.items = res.data.data;

        this.loaded = true;
      }
    }));
  });

  // selectAll('[data-langdropdown]', (el) => {
  //   el.removeAttribute('x-ignore');
  // });
  //
  // initAlpineComponent('data-langdropdown');

  // document.addEventListener('alpine:init', async () => {
  //
  // });
}

