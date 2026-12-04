import { reactive } from 'vue';

const state = reactive({ text: '', kind: 'ok', id: 0 });
let timer;

export function toast(text, kind = 'ok', ms = 2200) {
    state.text = text;
    state.kind = kind;
    state.id++;
    clearTimeout(timer);
    timer = setTimeout(() => (state.text = ''), ms);
}

export function useToastState() {
    return state;
}
