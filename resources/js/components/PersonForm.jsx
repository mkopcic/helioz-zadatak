import { useState } from 'react';
import { createPerson, updatePerson } from '../api';
import { personLabel, selfAndDescendantIds } from '../family';
import Alert from './Alert';

const emptyValues = { first_name: '', last_name: '', birth_year: '', parent_id: '' };

function toFormValues(person) {
    if (!person) {
        return emptyValues;
    }

    return {
        first_name: person.first_name,
        last_name: person.last_name,
        birth_year: person.birth_year ?? '',
        parent_id: person.parent_id ?? '',
    };
}

function toPayload(values) {
    return {
        first_name: values.first_name,
        last_name: values.last_name,
        birth_year: values.birth_year === '' ? null : Number(values.birth_year),
        parent_id: values.parent_id === '' ? null : Number(values.parent_id),
    };
}

/**
 * Add or edit a person. `person` is null when adding.
 */
export default function PersonForm({ person, people, onSaved, onCancel }) {
    const [values, setValues] = useState(() => toFormValues(person));
    const [fieldErrors, setFieldErrors] = useState({});
    const [formError, setFormError] = useState(null);
    const [isSaving, setIsSaving] = useState(false);

    // A person cannot be their own parent or a descendant's child (the API checks this too).
    const excludedIds = person ? selfAndDescendantIds(people, person.id) : new Set();
    const parentOptions = people.filter((candidate) => !excludedIds.has(candidate.id));

    function setValue(field, value) {
        setValues((current) => ({ ...current, [field]: value }));
    }

    async function handleSubmit(event) {
        event.preventDefault();
        setIsSaving(true);
        setFieldErrors({});
        setFormError(null);

        try {
            const payload = toPayload(values);
            await (person ? updatePerson(person.id, payload) : createPerson(payload));
            onSaved();
        } catch (saveError) {
            if (saveError.status === 422) {
                setFieldErrors(saveError.errors);
            } else {
                setFormError(saveError.message);
            }
        } finally {
            setIsSaving(false);
        }
    }

    return (
        <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4 rounded border border-gray-200 bg-white p-4">
            <h2 className="text-lg font-semibold">{person ? `Edit ${personLabel(person)}` : 'Add person'}</h2>

            {formError && <Alert>{formError}</Alert>}

            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="First name" name="first_name" error={fieldErrors.first_name}>
                    <input
                        id="first_name"
                        value={values.first_name}
                        onChange={(event) => setValue('first_name', event.target.value)}
                        maxLength={100}
                        required
                    />
                </Field>
                <Field label="Last name" name="last_name" error={fieldErrors.last_name}>
                    <input
                        id="last_name"
                        value={values.last_name}
                        onChange={(event) => setValue('last_name', event.target.value)}
                        maxLength={100}
                        required
                    />
                </Field>
                <Field label="Birth year (optional)" name="birth_year" error={fieldErrors.birth_year}>
                    <input
                        id="birth_year"
                        type="number"
                        value={values.birth_year}
                        onChange={(event) => setValue('birth_year', event.target.value)}
                        min={1}
                        max={new Date().getFullYear()}
                    />
                </Field>
                <Field label="Parent (optional)" name="parent_id" error={fieldErrors.parent_id}>
                    <select id="parent_id" value={values.parent_id} onChange={(event) => setValue('parent_id', event.target.value)}>
                        <option value="">No parent</option>
                        {parentOptions.map((candidate) => (
                            <option key={candidate.id} value={candidate.id}>{personLabel(candidate)}</option>
                        ))}
                    </select>
                </Field>
            </div>

            <div className="flex gap-3">
                <button
                    type="submit"
                    disabled={isSaving}
                    className="rounded bg-blue-700 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-800 disabled:bg-gray-400"
                >
                    {isSaving ? 'Saving…' : 'Save'}
                </button>
                <button type="button" onClick={onCancel} className="rounded px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>
            </div>
        </form>
    );
}

/**
 * Label, control and validation messages for one field. The control's classes are applied here.
 */
function Field({ label, name, error, children }) {
    return (
        <div className="flex flex-col gap-1 text-sm [&_input]:rounded [&_input]:border [&_input]:border-gray-300 [&_input]:px-2 [&_input]:py-1.5 [&_select]:rounded [&_select]:border [&_select]:border-gray-300 [&_select]:px-2 [&_select]:py-1.5">
            <label htmlFor={name} className="font-medium">{label}</label>
            {children}
            {error && <p className="text-red-700">{error.join(' ')}</p>}
        </div>
    );
}
