import { cloneElement, useEffect, useRef, useState } from 'react';
import { createPerson, updatePerson } from '../api';
import { personLabel, selfAndDescendantIds } from '../family';
import Alert from './Alert';

const emptyValues = { first_name: '', last_name: '', birth_year: '', parent_id: '' };

/** Field order, used to focus the first field the API rejected. */
const fieldNames = ['first_name', 'last_name', 'birth_year', 'parent_id'];

function toFormValues(person) {
    if (!person) {
        return emptyValues;
    }

    return {
        first_name: person.first_name,
        last_name: person.last_name,
        birth_year: person.birth_year === null ? '' : String(person.birth_year),
        parent_id: person.parent_id ?? '',
    };
}

/**
 * The birth year is sent as typed (not converted with Number()), so "19x0" reaches the API and comes
 * back as a validation error instead of being silently dropped.
 */
function toPayload(values) {
    const birthYear = values.birth_year.trim();

    return {
        first_name: values.first_name,
        last_name: values.last_name,
        birth_year: birthYear === '' ? null : birthYear,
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
    const formRef = useRef(null);

    // A person cannot be their own parent or a descendant's child (the API checks this too).
    const excludedIds = person ? selfAndDescendantIds(people, person.id) : new Set();
    const parentOptions = people.filter((candidate) => !excludedIds.has(candidate.id));

    // After a rejected save, move focus to the first field with an error.
    useEffect(() => {
        const firstInvalidField = fieldNames.find((field) => fieldErrors[field]);

        if (firstInvalidField) {
            formRef.current.elements.namedItem(firstInvalidField)?.focus();
        }
    }, [fieldErrors]);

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

    function handleKeyDown(event) {
        if (event.key === 'Escape' && !isSaving) {
            onCancel();
        }
    }

    const hasFieldErrors = Object.keys(fieldErrors).length > 0;

    return (
        <form
            ref={formRef}
            onSubmit={handleSubmit}
            onKeyDown={handleKeyDown}
            noValidate
            aria-labelledby="person-form-heading"
            className="card flex flex-col gap-4 p-5"
        >
            <h2 id="person-form-heading" className="text-lg font-semibold">
                {person ? `Edit ${personLabel(person)}` : 'Add person'}
            </h2>

            {formError && <Alert>{formError}</Alert>}
            {hasFieldErrors && <Alert>Please correct the highlighted fields.</Alert>}

            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="First name" name="first_name" error={fieldErrors.first_name}>
                    <input
                        value={values.first_name}
                        onChange={(event) => setValue('first_name', event.target.value)}
                        maxLength={100}
                        autoComplete="off"
                        required
                        autoFocus
                    />
                </Field>
                <Field label="Last name" name="last_name" error={fieldErrors.last_name}>
                    <input
                        value={values.last_name}
                        onChange={(event) => setValue('last_name', event.target.value)}
                        maxLength={100}
                        autoComplete="off"
                        required
                    />
                </Field>
                <Field label="Birth year" optional hint="For example 1950." name="birth_year" error={fieldErrors.birth_year}>
                    <input
                        value={values.birth_year}
                        onChange={(event) => setValue('birth_year', event.target.value)}
                        inputMode="numeric"
                        maxLength={4}
                        autoComplete="off"
                    />
                </Field>
                <Field
                    label="Parent"
                    optional
                    hint={person ? 'This person and their descendants are not listed (that would create a cycle).' : null}
                    name="parent_id"
                    error={fieldErrors.parent_id}
                >
                    <select value={values.parent_id} onChange={(event) => setValue('parent_id', event.target.value)}>
                        <option value="">No parent</option>
                        {parentOptions.map((candidate) => (
                            <option key={candidate.id} value={candidate.id}>{personLabel(candidate)}</option>
                        ))}
                    </select>
                </Field>
            </div>

            <div className="flex gap-2">
                <button type="submit" disabled={isSaving} className="btn btn-primary">
                    {isSaving ? 'Saving…' : 'Save'}
                </button>
                <button type="button" onClick={onCancel} disabled={isSaving} className="btn btn-secondary">
                    Cancel
                </button>
            </div>
        </form>
    );
}

/**
 * Label, control, hint and validation messages for one field. The control gets its id, name,
 * classes and ARIA attributes here, so the messages are announced with the field.
 */
function Field({ label, optional = false, hint = null, name, error, children }) {
    const hintId = hint ? `${name}-hint` : null;
    const errorId = error ? `${name}-error` : null;
    const control = cloneElement(children, {
        id: name,
        name,
        className: 'field-control',
        'aria-invalid': error ? true : undefined,
        'aria-describedby': [errorId, hintId].filter(Boolean).join(' ') || undefined,
    });

    return (
        <div className="flex flex-col gap-1 text-sm">
            <label htmlFor={name} className="font-medium text-gray-800">
                {label} {optional && <span className="font-normal text-gray-500">(optional)</span>}
            </label>
            {control}
            {error && <p id={errorId} className="text-red-700">{error.join(' ')}</p>}
            {hint && <p id={hintId} className="text-gray-500">{hint}</p>}
        </div>
    );
}
