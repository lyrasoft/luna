import { UnicornApp } from '@windwalker-io/unicorn-next';
import { AddonDefine } from '~luna/types/page-builder';

declare module 'vue' {
  interface ComponentCustomProperties {
    $trigger: typeof UnicornApp.prototype.trigger;
    $debug: boolean;
    addonProp: (prop: keyof AddonDefine, type: string) => any;
  }
}
