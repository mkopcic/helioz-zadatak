import { useState } from 'react';
import { deletePerson } from '../api';
import { childrenByParentId, personLabel } from '../family';
import { usePeople } from '../usePeople';
import Alert from './Alert';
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
    const [deletingId, setDeletingId] = useState(null);
    const [deleteError, setDeleteError] = useState(null);

    const isFirstLoad = isLoading && people.length === 0;

    function handleSaved() {
        setFormState(null);
        reload();
    }

    async function handleDelete(person) {
        const childCount = childrenByParentId(people).get(person.id)?.length ?? 0;
        const childNote = childCount > 0
            ? `\n\nTheir ${childCount === 1 ? 'child' : `${childCount} children`} will be kept without a parent.`
            : '';

        if (!window.confirm(`Delete ${personLabel(person)}?${childNote}`)) {
            return;
        }

        setDeletingId(person.id);
        setDeleteError(null);

        try {
            await deletePerson(person.id);

            if (formState?.person?.id === person.id) {
                setFormState(null);
            }
        } catch (deleteFailure) {
            setDeleteError(`Could not delete ${personLabel(person)}: ${deleteFailure.message}`);
        } finally {
            setDeletingId(null);
            reload();
        }
    }

    return (
        <div className="mx-auto flex max-w-5xl flex-col gap-6 p-6">
            <header className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold">Genealogy</h1>
                    <p className="text-sm text-gray-600">People and their parent–child relationships.</p>
                </div>
                <nav className="flex gap-4 text-sm">
                    {links.map((link) => (
                        <a key={link.href} href={link.href} target="_blank" rel="noreferrer" className="text-blue-700 hover:underline">
                            {link.label}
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

            <section className="flex flex-col gap-3">
                <div className="flex items-center justify-between gap-4">
                    <div className="flex items-center gap-4">
                        <h2 className="text-lg font-semibold">
                            People {!isFirstLoad && !error && <span className="text-gray-500">({people.length})</span>}
                        </h2>
                        <div className="flex rounded border border-gray-300 text-sm">
                            {views.map((option) => (
                                <button
                                    key={option.id}
                                    type="button"
                                    aria-pressed={view === option.id}
                                    onClick={() => setView(option.id)}
                                    className={`px-3 py-1 ${view === option.id ? 'bg-gray-800 text-white' : 'hover:bg-gray-100'}`}
                                >
                                    {option.label}
                                </button>
                            ))}
                        </div>
                    </div>
                    <div className="flex items-center gap-3">
                        {isLoading && !isFirstLoad && <span className="text-sm text-gray-500">Refreshing…</span>}
                        <button
                            type="button"
                            onClick={() => setFormState({ person: null })}
                            className="rounded bg-blue-700 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-800"
                        >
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
                    <p className="text-gray-500">Loading people…</p>
                ) : people.length === 0 ? (
                    <p className="text-gray-500">No people yet. Add the first one.</p>
                ) : view === 'tree' ? (
                    <>
                        <FamilyTree people={people} />
                        <h3 className="mt-3 font-semibold">Diagram</h3>
                        <MermaidDiagram people={people} />
                    </>
                ) : (
                    <PeopleTable
                        people={people}
                        deletingId={deletingId}
                        onEdit={(person) => setFormState({ person })}
                        onDelete={handleDelete}
                    />
                )}
            </section>
        </div>
    );
}
