import { buildFamilyTree } from '../family';

/**
 * Indented hierarchy of all people, built from the current list on every render.
 */
export default function FamilyTree({ people }) {
    const roots = buildFamilyTree(people);

    return (
        <section aria-labelledby="tree-heading" className="card p-5">
            <h3 id="tree-heading" className="mb-3 font-semibold">Family tree</h3>
            <TreeLevel nodes={roots} />
        </section>
    );
}

function TreeLevel({ nodes, isNested = false }) {
    return (
        <ul className={isNested ? 'ml-2 border-l border-gray-300 pl-4' : 'flex flex-col gap-3 text-sm'}>
            {nodes.map(({ person, children }) => (
                <li key={person.id} className="py-0.5">
                    <span className={isNested ? 'relative before:absolute before:top-1/2 before:-left-4 before:w-3 before:border-t before:border-gray-300' : 'font-medium'}>
                        {person.first_name} {person.last_name}
                        {person.birth_year && <span className="ml-1.5 text-gray-500 tabular-nums">({person.birth_year})</span>}
                    </span>
                    {children.length > 0 && <TreeLevel nodes={children} isNested />}
                </li>
            ))}
        </ul>
    );
}
