const events = new EventTarget();

export const EventBus = {
    on(name, callback) {
        const listener = event => callback(...event.detail);
        events.addEventListener(name, listener);
        return () => events.removeEventListener(name, listener);
    },

    emit(name, ...args) {
        events.dispatchEvent(new CustomEvent(name, { detail: args }));
    },
};
