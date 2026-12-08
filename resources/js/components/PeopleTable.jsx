import { personLabel } from '../family';

export default function PeopleTable({ people, deletingId, onEdit, onDelete }) {
    const peopleById = new Map(people.map((person) => [person.id, person]));

    return (
        <div className="overflow-x-auto rounded border border-gray-200 bg-white">
            <table className="w-full text-left text-sm">
                <thead className="bg-gray-100 text-gray-600">
                    <tr>
                        <th className="px-3 py-2 font-medium">Name</th>
                        <th className="px-3 py-2 font-medium">Birth year</th>
                        <th className="px-3 py-2 font-medium">Parent</th>
                        <th className="px-3 py-2"><span className="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-gray-200">
                    {people.map((person) => {
                        const parent = peopleById.get(person.parent_id);

                        return (
                            <tr key={person.id}>
                                <td className="px-3 py-2">{person.first_name} {person.last_name}</td>
                                <td className="px-3 py-2">{person.birth_year ?? <span className="text-gray-400">–</span>}</td>
                                <td className="px-3 py-2">{parent ? personLabel(parent) : <span className="text-gray-400">–</span>}</td>
                                <td className="px-3 py-2">
                                    <div className="flex justify-end gap-3">
                                        <button type="button" onClick={() => onEdit(person)} className="text-blue-700 hover:underline">
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => onDelete(person)}
                                            disabled={deletingId === person.id}
                                            className="text-red-700 hover:underline disabled:text-gray-400"
                                        >
                                            {deletingId === person.id ? 'Deleting…' : 'Delete'}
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
