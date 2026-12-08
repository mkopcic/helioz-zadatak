import { personLabel } from '../family';

export default function PeopleTable({ people, deletingId, onEdit, onDelete }) {
    const peopleById = new Map(people.map((person) => [person.id, person]));

    return (
        <div className="card overflow-x-auto">
            <table className="w-full text-left text-sm">
                <caption className="sr-only">All people, sorted by last name</caption>
                <thead className="border-b border-gray-200 bg-gray-50 text-gray-600">
                    <tr>
                        <th scope="col" className="px-3 py-2.5 sm:px-4 font-medium">Name</th>
                        <th scope="col" className="px-3 py-2.5 sm:px-4 font-medium">Birth year</th>
                        <th scope="col" className="px-3 py-2.5 sm:px-4 font-medium">Parent</th>
                        <th scope="col" className="px-3 py-2.5 sm:px-4"><span className="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-gray-100">
                    {people.map((person) => {
                        const parent = peopleById.get(person.parent_id);
                        const name = `${person.first_name} ${person.last_name}`;
                        const isDeleting = deletingId === person.id;

                        return (
                            <tr key={person.id} className="hover:bg-gray-50">
                                <th scope="row" className="px-3 py-2.5 sm:px-4 font-medium">{name}</th>
                                <td className="px-3 py-2.5 sm:px-4 tabular-nums">{person.birth_year ?? <Missing label="Unknown" />}</td>
                                <td className="px-3 py-2.5 sm:px-4 text-gray-700">{parent ? personLabel(parent) : <Missing label="No parent" />}</td>
                                <td className="px-3 py-2.5 sm:px-4">
                                    <div className="flex flex-col items-end gap-1 sm:flex-row sm:justify-end sm:gap-2">
                                        <button
                                            type="button"
                                            onClick={() => onEdit(person)}
                                            aria-label={`Edit ${name}`}
                                            className="btn-link text-emerald-800"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => onDelete(person)}
                                            disabled={isDeleting}
                                            aria-label={`Delete ${name}`}
                                            className="btn-link text-red-700"
                                        >
                                            {isDeleting ? 'Deleting…' : 'Delete'}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}

function Missing({ label }) {
    return (
        <>
            <span aria-hidden="true" className="text-gray-400">–</span>
            <span className="sr-only">{label}</span>
        </>
    );
}
