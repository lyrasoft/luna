// Ambient module declarations. Must not contain top-level import/export,
// otherwise `declare module` becomes an augmentation instead of a declaration.
declare module '*.scss' {
  const content: { [className: string]: string };
  export default content;
}

declare module '*.scss?inline' {
  const content: string;
  export default content;
}

declare module '*.css' {
  const content: string;
  export default content;
}

declare module '*.css?inline' {
  const content: string;
  export default content;
}

declare module '*.vue' {
  import { defineComponent } from 'vue';
  const component: ReturnType<typeof defineComponent>;
  export default component;
}

declare module 'codemirror/lib/codemirror.js' {
  const CodeMirror: any;
  export default CodeMirror;
}

declare module 'codemirror/mode/*' {
  const mode: any;
  export default mode;
}
