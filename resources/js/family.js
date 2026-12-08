/**
 * Pure helpers for people and their parent–child relationships.
 */

/** "Ana Horvat (1950)", or "Ana Horvat" when the birth year is unknown. */
export function personLabel(person) {
    const name = `${person.first_name} ${person.last_name}`;

    return person.birth_year ? `${name} (${person.birth_year})` : name;
}

/** Map of parent id → children (roots are under the key `null`). */
export function childrenByParentId(people) {
    const map = new Map();

    for (const person of people) {
        const parentId = person.parent_id ?? null;
        map.set(parentId, [...(map.get(parentId) ?? []), person]);
    }

    return map;
}

/** Siblings oldest first; unknown birth years last, then by name. */
function compareSiblings(a, b) {
    if (a.birth_year !== b.birth_year) {
        return (a.birth_year ?? Infinity) - (b.birth_year ?? Infinity);
    }

    return personLabel(a).localeCompare(personLabel(b));
}

/**
 * Nested tree built from the flat list: roots are people without a parent.
 *
 * @returns {{ person: object, children: Array }[]}
 */
export function buildFamilyTree(people) {
    const children = childrenByParentId(people);
    const toNode = (person) => ({
        person,
        children: [...(children.get(person.id) ?? [])].sort(compareSiblings).map(toNode),
    });

    return [...(children.get(null) ?? [])].sort(compareSiblings).map(toNode);
}

/**
 * Escapes text for a quoted Mermaid label. Characters that end the label or start markup or an
 * entity (" # < > & `) become Mermaid entity codes (#34;); everything else, diacritics included,
 * stays as is.
 */
export function escapeMermaidLabel(text) {
    return text.replace(/["#<>&`]/g, (character) => `#${character.codePointAt(0)};`);
}

/**
 * Mermaid flowchart of all people: one node per person keyed by id (p1, p2, …), the name as
 * an escaped label, and an edge from each parent to their child.
 */
export function toMermaid(people) {
    const nodes = [];
    const edges = [];

    // Walk the tree so nodes appear in the same order as in the indented hierarchy.
    const visit = ({ person, children }) => {
        nodes.push(`    p${person.id}["${escapeMermaidLabel(personLabel(person))}"]`);

        for (const child of children) {
            edges.push(`    p${person.id} --> p${child.person.id}`);
            visit(child);
        }
    };
    buildFamilyTree(people).forEach(visit);

    return ['flowchart TD', ...nodes, ...edges].join('\n');
}

/**
 * Ids of the person and all of their descendants: none of them can become the person's parent.
 * Only a UX aid for the parent selector; the API enforces the rule.
 */
export function selfAndDescendantIds(people, personId) {
    const children = childrenByParentId(people);
    const ids = new Set();
    const queue = [personId];

    while (queue.length > 0) {
        const id = queue.shift();

        if (ids.has(id)) {
            continue;
        }

        ids.add(id);
        queue.push(...(children.get(id) ?? []).map((child) => child.id));
    }

    return ids;
}
