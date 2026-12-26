import { draft, failure, send } from './drafts';

const describe = ({ value, status }) => ({ absent: 'absent', excused: 'absent justifié' })[status] ?? (value || 'vide');
const same = (a, b) => (a.value ?? '') === (b.value ?? '') && a.status === b.status;
const isScore = (text) => /^\d{1,2}([.,]\d{1,2})?$/.test(text) && Number(text.replace(',', '.')) <= 20;

/* Grade sheet of a teacher. The server stays the judge: this only helps typing and keeps a draft. */
export default (page) => {
    const store = draft(page.draftName);

    return {
        rows: page.rows,
        version: page.version,
        errors: {},
        conflicts: {},
        notice: '',
        message: '',
        busy: false,

        init() {
            const kept = store.read();
            if (!kept) return;

            const differences = Object.entries(kept.rows).filter(([id, row]) => this.rows[id] && !same(row, this.rows[id]));
            if (differences.length === 0) { store.clear(); return; }

            if (kept.version === this.version) {
                differences.forEach(([id, row]) => { this.rows[id] = row; });
                this.notice = 'Brouillon repris depuis ce téléphone. Il n’est pas encore enregistré.';
                return;
            }

            // The server wins; the draft is shown line by line so nothing typed is lost.
            differences.forEach(([id, row]) => { this.conflicts[id] = describe(row); });
            this.notice = 'Les notes ont changé sur le serveur depuis votre brouillon. La version du serveur est affichée.';
        },

        get filled() {
            return Object.values(this.rows).filter((row) => row.status !== '' || (row.value ?? '').trim() !== '').length;
        },

        typed(id) {
            delete this.errors[id];
            this.keep();
        },

        check(id) {
            const value = (this.rows[id].value ?? '').trim();
            if (value !== '' && !isScore(value)) this.errors[id] = 'Note entre 0 et 20, avec deux décimales au plus.';
        },

        mark(id, status, checked) {
            this.rows[id].status = checked ? status : '';
            if (checked) this.rows[id].value = '';
            this.typed(id);
        },

        keep() {
            this.message = '';
            if (!store.save({ version: this.version, rows: this.rows })) this.message = 'Ce téléphone refuse de garder un brouillon : enregistrez souvent.';
        },

        next(field) {
            const fields = [...this.$root.querySelectorAll('input[data-score]:not(:disabled)')];
            const following = fields[fields.indexOf(field) + 1];
            if (!following) { field.blur(); return; }
            // Selected, so that typing replaces the old mark; centred, so that the save bar never hides it.
            following.focus({ preventScroll: true });
            following.select();
            following.scrollIntoView({ block: 'center' });
        },

        async save() {
            this.busy = true;
            const response = await send(page.url, { version: this.version, rows: this.rows });
            this.busy = false;

            if (response.ok) {
                this.version = response.data.version;
                this.errors = {};
                this.conflicts = {};
                this.notice = '';
                this.message = 'Notes enregistrées.';
                store.clear();
                return true;
            }

            this.errors = {};
            Object.entries(response.data.errors ?? {}).forEach(([field, messages]) => {
                const line = field.match(/^rows\.(\d+)/);
                if (line) this.errors[line[1]] = messages[0];
            });
            this.message = failure(response);
            return false;
        },

        async submit() {
            if (!window.confirm('Envoyer ces notes à la validation ? Vous ne pourrez plus les modifier.')) return;
            if (await this.save()) this.$refs.send.submit();
        },
    };
};
