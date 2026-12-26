import { draft, failure, send } from './drafts';

const NEXT = { present: 'absent', absent: 'late', late: 'present' };
const LABELS = { present: 'Présent', absent: 'Absent', late: 'En retard' };
const TONES = { present: 'status-good', absent: 'status-bad', late: 'status-warn' };

/** Roll call: everybody is present until tapped. Nothing is sent before the teacher confirms. */
export default (data) => {
    const store = draft(data.key);

    return {
        marks: { ...data.marks },
        restored: false,
        sending: false,
        sent: false,
        message: '',

        init() {
            const saved = store.read();
            if (!saved) return;
            // A student who left the group since the draft was written is dropped.
            this.marks = Object.fromEntries(Object.entries(saved).filter(([id]) => data.students.includes(Number(id))));
            this.restored = true;
        },

        state(id) { return this.marks[id] ?? 'present'; },
        label(id) { return LABELS[this.state(id)]; },
        tone(id) { return TONES[this.state(id)]; },

        count(state) { return Object.values(this.marks).filter((mark) => mark === state).length; },
        summary() { return `${data.students.length} étudiant(s) : ${this.count('absent')} absent(s), ${this.count('late')} en retard.`; },

        toggle(id) {
            const next = NEXT[this.state(id)];
            if (next === 'present') delete this.marks[id];
            else this.marks[id] = next;
            this.sent = false;
            this.message = store.save(this.marks) ? '' : 'Le brouillon ne peut pas être gardé sur ce téléphone.';
        },

        async submit() {
            if (!window.confirm(`Envoyer l’appel ? ${this.summary()}`)) return;
            this.sending = true;
            const response = await send(data.url, { ...data.call, marks: this.marks });
            this.sending = false;
            this.sent = response.ok;

            if (response.ok) {
                store.clear();
                this.restored = false;
                this.message = response.data.message;
            } else {
                store.save(this.marks);
                this.message = failure(response);
            }
        },
    };
};
