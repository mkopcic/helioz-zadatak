import { useState } from 'react';
import { deletePerson } from '../api';
import { childrenByParentId, personLabel } from '../family';
import { usePeople } from '../usePeople';
import Alert from './Alert';
import ConfirmDialog from './ConfirmDialog';
import FamilyTree from './FamilyTree';
import MermaidDiagram from './MermaidDiagram';
import PeopleTable from './PeopleTable';
import PersonForm from './PersonForm';

const views = [
    { id: 'list', label: 'List' },
    { id: 'tree', label: 'Family tree' },
];

const links = [
    { href: '/docs/api', label: 'API docs' },
    { href: '/api/people', label: 'JSON' },
    { href: '/log-viewer', label: 'Logs' },
];

export default function App() {
    const { people, isLoading, error, reload } = usePeople();
    const [view, setView] = useState('list');
    // null = form closed, { person: null } = adding, { person } = editing.
    const [formState, setFormState] = useState(null);
    const [personToDelete, setPersonToDelete] = useState(null);
    const [deletingId, setDeletingId] = useState(null);
    const [deleteError, setDeleteError] = useState(null);

    const isFirstLoad = isLoading && people.length === 0;
    const childCountToDelete = personToDelete ? childrenByParentId(people).get(personToDelete.id)?.length ?? 0 : 0;

    function handleSaved() {
        setFormState(null);
        reload();
    }

    async function handleDeleteConfirmed() {
        const person = personToDelete;

        setPersonToDelete(null);
        setDeletingId(person.id);
        setDeleteError(null);

        try {
            await deletePerson(person.id);
        } catch (deleteFailure) {
            // 404: someone else already deleted this person, which is the outcome the user asked for.
            if (deleteFailure.status !== 404) {
                setDeleteError(`Could not delete ${personLabel(person)}: ${deleteFailure.message}`);
            }
        } finally {
            if (formState?.person?.id === person.id) {
                setFormState(null);
            }

            setDeletingId(null);
            reload();
        }
    }

    return (
        <div className="mx-auto flex max-w-5xl flex-col gap-6 px-4 py-8 sm:px-6">
            <header className="flex flex-wrap items-end justify-between gap-4 border-b border-gray-200 pb-5">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Genealogy</h1>
                    <p className="text-sm text-gray-600">People and their parent–child relationships.</p>
                </div>
                <nav aria-label="Developer links" className="flex flex-wrap gap-2">
                    {links.map((link) => (
                        <a key={link.href} href={link.href} target="_blank" rel="noreferrer" className="btn btn-secondary">
                            {link.label}
                            {/* U+FE0E keeps the arrow as text; without it Windows draws an emoji. */}
                            <span aria-hidden="true" className="text-gray-400">{'↗︎'}</span>
                            <span className="sr-only">(opens in a new tab)</span>
                        </a>
                    ))}
                </nav>
            </header>

            {formState && (
                <PersonForm
                    key={formState.person?.id ?? 'new'}
                    person={formState.person}
                    people={people}
                    onSaved={handleSaved}
                    onCancel={() => setFormState(null)}
                />
            )}

            <section aria-labelledby="people-heading" className="flex flex-col gap-3">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap items-center gap-3">
                        <h2 id="people-heading" className="text-lg font-semibold">
                            People {!isFirstLoad && !error && <span className="font-normal text-gray-500">({people.length})</span>}
                        </h2>
                        <div role="group" aria-label="View" className="inline-flex rounded-md border border-gray-300 bg-white p-0.5 text-sm">
                            {views.map((option) => (
                                <button
                                    key={option.id}
                                    type="button"
                                    aria-pressed={view === option.id}
                                    onClick={() => setView(option.id)}
                                    className={`rounded px-3 py-1 font-medium ${view === option.id ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100'}`}
                                >
                                    {option.label}
                                </button>
                            ))}
                        </div>
                    </div>
                    <div className="flex items-center gap-3">
                        {isLoading && !isFirstLoad && <span role="status" className="text-sm text-gray-500">Refreshing…</span>}
                        <button type="button" onClick={() => setFormState({ person: null })} className="btn btn-primary">
                            Add person
                        </button>
                    </div>
                </div>

                {deleteError && <Alert>{deleteError}</Alert>}

                {error ? (
                    <Alert>
                        Could not load people: {error.message}{' '}
                        <button type="button" onClick={reload} className="font-medium underline">Try again</button>
                    </Alert>
                ) : isFirstLoad ? (
                    <p role="status" className="card px-4 py-6 text-center text-sm text-gray-500">Loading people…</p>
                ) : people.length === 0 ? (
                    <div className="card flex flex-col items-center gap-3 px-4 py-10 text-center">
                        <p className="text-sm text-gray-600">No people yet. Add the first one to start the family tree.</p>
                        <button type="button" onClick={() => setFormState({ person: null })} className="btn btn-primary">
                            Add person
                        </button>
                    </div>
                ) : view === 'tree' ? (
                    <>
                        <FamilyTree people={people} />
                        <MermaidDiagram people={people} />
                    </>
                ) : (
                    <PeopleTable
                        people={people}
                        deletingId={deletingId}
                        onEdit={(person) => setFormState({ person })}
                        onDelete={setPersonToDelete}
                    />
                )}
            </section>

            {personToDelete && (
                <ConfirmDialog
                    key={personToDelete.id}
                    title={`Delete ${personLabel(personToDelete)}?`}
                    confirmLabel="Delete"
                    onConfirm={handleDeleteConfirmed}
                    onCancel={() => setPersonToDelete(null)}
                >
                    <p>This cannot be undone.</p>
                    {childCountToDelete > 0 && (
                        <p className="mt-2">
                            {childCountToDelete === 1 ? 'Their child' : `Their ${childCountToDelete} children`} will be
                            kept, without a parent.
                        </p>
                    )}
                </ConfirmDialog>
            )}
        </div>
    );
}
