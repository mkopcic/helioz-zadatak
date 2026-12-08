import { useEffect, useId, useState } from 'react';
import { toMermaid } from '../family';
import Alert from './Alert';

let mermaidPromise = null;

/** Mermaid is large, so it is loaded only when the diagram is first shown. */
function loadMermaid() {
    mermaidPromise ??= import('mermaid').then(({ default: mermaid }) => {
        mermaid.initialize({
            startOnLoad: false,
            securityLevel: 'strict',
            theme: 'neutral',
            fontFamily: getComputedStyle(document.body).fontFamily,
        });

        return mermaid;
    });

    return mermaidPromise;
}

/**
 * Graphical family tree rendered by Mermaid from the current list of people.
 */
export default function MermaidDiagram({ people }) {
    const definition = toMermaid(people);
    const diagramId = `family-diagram-${useId().replace(/:/g, '')}`;
    const [svg, setSvg] = useState('');
    const [error, setError] = useState(null);

    useEffect(() => {
        let isCurrent = true;

        loadMermaid()
            .then((mermaid) => mermaid.render(diagramId, definition))
            .then((result) => {
                if (isCurrent) {
                    setSvg(result.svg);
                    setError(null);
                }
            })
            .catch((renderError) => {
                if (isCurrent) {
                    setError(renderError);
                }
            });

        return () => {
            isCurrent = false;
        };
    }, [definition, diagramId]);

    return (
        <section aria-labelledby="diagram-heading" className="card p-5">
            <h3 id="diagram-heading" className="font-semibold">Diagram</h3>
            <p className="mb-3 text-sm text-gray-500">Arrows point from parent to child.</p>
            {error ? (
                <Alert>Could not draw the diagram: {error.message}</Alert>
            ) : svg ? (
                // Mermaid's "strict" security level sanitizes the SVG it returns.
                <div className="overflow-x-auto" dangerouslySetInnerHTML={{ __html: svg }} />
            ) : (
                <p role="status" className="text-sm text-gray-500">Drawing diagram…</p>
            )}
        </section>
    );
}
