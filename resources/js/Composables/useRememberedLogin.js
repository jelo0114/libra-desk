import { onMounted } from 'vue';

const USERNAME_KEY = 'libra_desk.remembered_username';
const PREFERENCE_KEY = 'libra_desk.remember_me';

export function persistRememberedLogin(username, remember) {
    if (!remember) {
        window.localStorage.removeItem(USERNAME_KEY);
        window.localStorage.removeItem(PREFERENCE_KEY);
        return;
    }

    window.localStorage.setItem(USERNAME_KEY, username);
    window.localStorage.setItem(PREFERENCE_KEY, 'true');
}

export function useRememberedLogin(form) {
    const clearRememberedLogin = () => {
        persistRememberedLogin('', false);
    };

    const rememberLogin = () => {
        persistRememberedLogin(form.username, form.remember);
    };

    const onRememberChange = () => {
        if (!form.remember) clearRememberedLogin();
    };

    onMounted(() => {
        if (window.localStorage.getItem(PREFERENCE_KEY) !== 'true') {
            clearRememberedLogin();
            return;
        }

        form.username = window.localStorage.getItem(USERNAME_KEY) || '';
        form.remember = true;
    });

    return { rememberLogin, onRememberChange };
}
