import { buildFamilyTree, personLabel } from '../family';

/**
 * Indented hierarchy of all people, built from the current list on every render.
 */
export default function FamilyTree({ people }) {
    const roots = buildFamilyTree(people);

    return (
        <div className="rounded border border-gray-200 bg-white p-4 text-sm">
            <TreeLevel nodes={roots} />
        </div>
    );
}

function TreeLevel({ nodes, isNested = false }) {
    return (
        <ul className={isNested ? 'ml-2 border-l border-gray-300 pl-4' : 'flex flex-col gap-3'}>
            {nodes.map(({ person, children }) => (
                <li key={person.id} className="py-0.5">
                    <span className={isNested ? 'relative before:absolute before:top-1/2 before:-left-4 before:w-3 before:border-t before:border-gray-300' : 'font-medium'}>
                        {personLabel(person)}
                    </span>
                    {children.length > 0 && <TreeLevel nodes={children} isNested />}
                </li>
            ))}
        </ul>
    );
}
